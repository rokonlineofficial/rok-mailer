<?php
/**
 * PHPMailer subclass that routes the final "send" step through the
 * configured mailer, handles failover, writes the email log, injects
 * open/click tracking and fires failure alerts.
 *
 * This file is only loaded from inside the phpmailer_init hook, i.e.
 * after WordPress has loaded PHPMailer.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Rok_Mail_PHPMailer extends PHPMailer {

	protected $rok_primary = null;
	protected $rok_backup  = null;
	protected $rok_source  = '';
	protected $rok_log_id  = 0;
	protected $rok_reuse   = 0;

	/**
	 * Copy every (even protected) property of the stock PHPMailer instance.
	 */
	public static function copy_state( $from, $to ) {
		$ref = new ReflectionClass( 'PHPMailer\PHPMailer\PHPMailer' );
		foreach ( $ref->getProperties() as $prop ) {
			if ( $prop->isStatic() ) {
				continue;
			}
			$prop->setAccessible( true );
			if ( method_exists( $prop, 'isInitialized' ) && ! $prop->isInitialized( $from ) ) {
				continue;
			}
			$prop->setValue( $to, $prop->getValue( $from ) );
		}
	}

	public function rok_configure( $primary, $backup, $source = '' ) {
		$this->rok_primary = $primary;
		$this->rok_backup  = $backup;
		$this->rok_source  = (string) $source;
		// preSend() must build SMTP-style headers (To:, Subject:) for every transport.
		$this->Mailer = 'smtp';
	}

	/* ------------------------------------------------------------------ pre-send: log row + tracking */

	public function preSend() {
		$this->rok_log_id = 0;
		$this->rok_reuse  = 0;
		$this->rok_start_log();

		try {
			$ok = parent::preSend();
		} catch ( \Exception $e ) {
			$this->rok_finish( 'failed', $this->rok_label(), $e->getMessage(), false );
			throw $e;
		}
		if ( ! $ok ) {
			$this->rok_finish( 'failed', $this->rok_label(), $this->ErrorInfo ? $this->ErrorInfo : 'The email could not be prepared.', false );
		}
		return $ok;
	}

	protected function rok_start_log() {
		$general = Rok_Mail_Settings::get( 'general' );
		$reuse   = (int) Rok_Mail_Mailer::$reuse_log_id;
		Rok_Mail_Mailer::$reuse_log_id = 0; // Consume it so it never leaks into the next email.

		if ( $reuse > 0 ) {
			$this->rok_reuse  = $reuse;
			$this->rok_log_id = $reuse;
			Rok_Mail_Logger::update( $reuse, array( 'status' => 'pending' ) );
		} elseif ( ! empty( $general['enable_logging'] ) ) {
			$to = array();
			foreach ( $this->getToAddresses() as $addr ) {
				$to[] = $addr[0];
			}
			$this->rok_log_id = Rok_Mail_Logger::insert(
				array(
					'to_email'      => implode( ', ', $to ),
					'subject'       => $this->Subject,
					'message'       => $this->Body,
					'headers'       => $this->rok_headers_string(),
					'mailer'        => $this->rok_label(),
					'source'        => $this->rok_source,
					'status'        => 'pending',
					'error_message' => '',
					'attachments'   => Rok_Mail_Attachments::capture( $this, ! empty( $general['save_attachments'] ) ),
				)
			);
		}

		// Tracking works on HTML emails and needs the log row id.
		if ( $this->rok_log_id && 'text/html' === $this->ContentType && ( ! empty( $general['track_opens'] ) || ! empty( $general['track_clicks'] ) ) ) {
			$this->Body = Rok_Mail_Tracking::inject( $this->Body, $this->rok_log_id, ! empty( $general['track_opens'] ), ! empty( $general['track_clicks'] ) );
		}
	}

	protected function rok_label() {
		$label = $this->rok_primary ? $this->rok_primary['label'] : '';
		if ( $this->rok_backup ) {
			$label .= ' + backup';
		}
		return $label;
	}

	/**
	 * Final status of the email: update the log row and (for real failures) alert.
	 */
	protected function rok_finish( $status, $label, $error, $alert ) {
		if ( $this->rok_log_id ) {
			Rok_Mail_Logger::update(
				$this->rok_log_id,
				array(
					'status'        => $status,
					'mailer'        => $label,
					'error_message' => $error,
				)
			);
		}
		if ( 'failed' === $status && $alert && ! $this->rok_reuse ) {
			$to = array();
			foreach ( $this->getToAddresses() as $addr ) {
				$to[] = $addr[0];
			}
			Rok_Mail_Alerts::failure( $this->Subject, implode( ', ', $to ), $error, $label );
		}
	}

	/* ------------------------------------------------------------------ send */

	/**
	 * Final delivery step: primary → (optional) backup → log.
	 */
	public function postSend() {
		$attempts = array( $this->rok_primary );
		if ( $this->rok_backup ) {
			$attempts[] = $this->rok_backup;
		}

		$errors = array();
		foreach ( $attempts as $index => $conn ) {
			try {
				Rok_Mail_Mailer::add_debug( '--- Trying ' . $conn['label'] . ( $index ? ' (backup)' : '' ) . ' ---' );
				$this->rok_dispatch( $conn );

				Rok_Mail_Mailer::$last_used = $conn['label'] . ( $index ? ' (backup)' : '' );
				$note = '';
				if ( $errors ) {
					$note = sprintf( 'Primary failed, delivered via backup. Primary error: %s', implode( ' | ', $errors ) );
				} elseif ( $this->rok_reuse ) {
					$note = 'Delivered on retry.';
				}
				$this->rok_finish( 'sent', Rok_Mail_Mailer::$last_used, $note, false );
				return true;
			} catch ( \Exception $e ) {
				$errors[] = $conn['label'] . ': ' . $e->getMessage();
				Rok_Mail_Mailer::add_debug( 'FAILED: ' . $e->getMessage() );
			}
		}

		$error_text = implode( ' | ', $errors );
		$this->rok_finish( 'failed', $this->rok_label(), $error_text, true );
		throw new Exception( $error_text );
	}

	protected function rok_dispatch( $conn ) {
		if ( 'smtp' === $conn['type'] ) {
			$this->smtpClose();
			$this->Mailer        = 'smtp';
			$this->Host          = $conn['host'];
			$this->Port          = (int) $conn['port'];
			$this->SMTPAuth      = ! empty( $conn['auth'] );
			$this->Username      = isset( $conn['user'] ) ? $conn['user'] : '';
			$this->Password      = isset( $conn['pass'] ) ? $conn['pass'] : '';
			$this->Timeout       = 20;
			$this->SMTPKeepAlive = false;
			$this->SMTPSecure    = '';
			$this->SMTPAutoTLS   = false;
			if ( 'ssl' === $conn['enc'] ) {
				$this->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
			} elseif ( 'tls' === $conn['enc'] ) {
				$this->SMTPSecure  = PHPMailer::ENCRYPTION_STARTTLS;
				$this->SMTPAutoTLS = true;
			}

			if ( Rok_Mail_Mailer::$capture_debug ) {
				$this->SMTPDebug   = 2;
				$this->Debugoutput = static function ( $str ) {
					Rok_Mail_Mailer::add_debug( $str );
				};
			} else {
				$this->SMTPDebug = 0;
			}

			if ( ! parent::postSend() ) {
				throw new Exception( $this->ErrorInfo ? $this->ErrorInfo : 'SMTP send failed.' );
			}
			return;
		}

		Rok_Mail_Transport::send( $this, $conn );
	}

	protected function rok_headers_string() {
		$lines = array();
		if ( 'text/html' === $this->ContentType ) {
			$lines[] = 'Content-Type: text/html; charset=' . $this->CharSet;
		}
		foreach ( $this->getReplyToAddresses() as $addr ) {
			$lines[] = 'Reply-To: ' . $addr[0];
		}
		foreach ( $this->getCcAddresses() as $addr ) {
			$lines[] = 'Cc: ' . $addr[0];
		}
		foreach ( $this->getBccAddresses() as $addr ) {
			$lines[] = 'Bcc: ' . $addr[0];
		}
		return implode( "\n", $lines );
	}
}
