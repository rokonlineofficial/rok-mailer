<?php
/**
 * Hooks into wp_mail() / phpmailer_init.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Mailer {

	public static $last_error     = '';
	public static $last_used      = '';
	public static $debug_output   = '';
	public static $capture_debug  = false;
	public static $reuse_log_id   = 0;
	private static $original_from = '';

	public function __construct() {
		add_filter( 'pre_wp_mail', array( $this, 'maybe_block' ), 10, 2 );
		add_filter( 'wp_mail_from', array( $this, 'filter_from_email' ), 9999 );
		add_filter( 'wp_mail_from_name', array( $this, 'filter_from_name' ), 9999 );
		add_action( 'phpmailer_init', array( $this, 'init' ), 9999 );
		add_action( 'wp_mail_failed', array( $this, 'capture_failure' ) );
	}

	public static function add_debug( $line ) {
		if ( ! self::$capture_debug ) {
			return;
		}
		$line = trim( (string) $line );
		// Never expose base64-encoded credentials in diagnostics.
		if ( preg_match( '/^CLIENT -> SERVER:\s*[A-Za-z0-9+\/=]{12,}$/', $line ) ) {
			$line = 'CLIENT -> SERVER: [credentials hidden]';
		}
		self::$debug_output .= $line . "\n";
	}

	public function capture_failure( $error ) {
		if ( is_wp_error( $error ) ) {
			self::$last_error = $error->get_error_message();
		}
	}

	/**
	 * "Do not send" (staging) mode: stop every email before it is built.
	 */
	public function maybe_block( $return, $atts ) {
		$g = Rok_Mail_Settings::get( 'general' );
		if ( ! empty( $g['do_not_send'] ) ) {
			self::$last_error = __( 'Rok Mailer is in "Do not send" mode, so no email was sent.', 'rok-mail' );
			return false;
		}
		return $return;
	}

	public function filter_from_email( $email ) {
		$g      = Rok_Mail_Settings::get( 'general' );
		$wanted = $g['from_email'];
		if ( ! is_email( $wanted ) ) {
			return $email;
		}
		if ( ! empty( $g['force_from_email'] ) ) {
			if ( strtolower( $email ) !== strtolower( $wanted ) ) {
				self::$original_from = $email;
			}
			return $wanted;
		}
		// Not forced: only replace WordPress' default wordpress@domain address.
		if ( 0 === stripos( $email, 'wordpress@' ) ) {
			return $wanted;
		}
		return $email;
	}

	public function filter_from_name( $name ) {
		$g = Rok_Mail_Settings::get( 'general' );
		if ( '' === $g['from_name'] ) {
			return $name;
		}
		if ( ! empty( $g['force_from_name'] ) || 'WordPress' === $name ) {
			return $g['from_name'];
		}
		return $name;
	}

	/**
	 * Which plugin / theme / core triggered wp_mail()?
	 *
	 * @return string "plugin:slug", "theme:slug", "mu-plugin:slug" or "core".
	 */
	public static function detect_source() {
		$trace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 40 ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		$own   = wp_normalize_path( ROK_MAIL_PATH );
		$roots = array(
			'plugin'    => wp_normalize_path( WP_PLUGIN_DIR ),
			'mu-plugin' => wp_normalize_path( WPMU_PLUGIN_DIR ),
			'theme'     => wp_normalize_path( get_theme_root() ),
		);
		foreach ( $trace as $frame ) {
			if ( empty( $frame['file'] ) ) {
				continue;
			}
			$file = wp_normalize_path( $frame['file'] );
			if ( 0 === strpos( $file, $own ) ) {
				continue;
			}
			foreach ( $roots as $type => $root ) {
				if ( 0 === strpos( $file, $root . '/' ) ) {
					$rel  = substr( $file, strlen( $root ) + 1 );
					$slug = strtok( $rel, '/' );
					$slug = preg_replace( '/\.php$/', '', (string) $slug );
					return $type . ':' . sanitize_key( $slug );
				}
			}
		}
		return 'core';
	}

	/**
	 * phpmailer_init — swap in our PHPMailer subclass.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Passed by reference.
	 */
	public function init( &$phpmailer ) {
		$source = self::detect_source();
		$route  = Rok_Mail_Router::pick( $phpmailer, $source );
		$primary = $route[0];
		if ( ! $primary ) {
			self::$original_from = '';
			return; // Not configured → leave WordPress defaults untouched.
		}
		$backup = $route[1];

		require_once ROK_MAIL_PATH . 'includes/class-rok-mail-phpmailer.php';

		if ( $phpmailer instanceof Rok_Mail_PHPMailer ) {
			$new = $phpmailer; // wp_mail() re-uses the global object between calls.
		} else {
			$new = new Rok_Mail_PHPMailer( true );
			Rok_Mail_PHPMailer::copy_state( $phpmailer, $new );
		}
		$new->rok_configure( $primary, $backup, $source );

		// Return-Path (bounce address) = From address, for SMTP connections.
		$g = Rok_Mail_Settings::get( 'general' );
		if ( ! empty( $g['return_path'] ) && 'smtp' === $primary['type'] && '' === (string) $new->Sender && is_email( $new->From ) ) {
			$new->Sender = $new->From;
		}

		// If we forced a different From address, keep the original reachable via Reply-To.
		$original            = self::$original_from;
		self::$original_from = '';
		if ( $original && is_email( $original ) && 0 !== stripos( $original, 'wordpress@' ) && ! $new->getReplyToAddresses() ) {
			try {
				$new->addReplyTo( $original );
			} catch ( \Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
				// Invalid address — ignore.
			}
		}

		$phpmailer = $new;
	}

	/**
	 * Resend a logged email through wp_mail().
	 *
	 * @param object $row    Log row.
	 * @param bool   $reuse  Update the original log row instead of creating a new one.
	 * @return true|WP_Error
	 */
	public static function resend( $row, $reuse = false ) {
		if ( '' === (string) $row->message ) {
			return new WP_Error( 'rok_mail_no_content', __( 'This email was logged without its content, so it cannot be resent.', 'rok-mail' ) );
		}

		$to = array();
		foreach ( explode( ',', (string) $row->to_email ) as $address ) {
			$address = trim( $address );
			if ( is_email( $address ) ) {
				$to[] = $address;
			}
		}
		$headers = array();
		foreach ( explode( "\n", (string) $row->headers ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$headers[] = $line;
			}
		}
		$attachments = Rok_Mail_Attachments::paths( $row->attachments );

		self::$last_error   = '';
		self::$reuse_log_id = $reuse ? (int) $row->id : 0;
		$ok                 = wp_mail( $to, $row->subject, $row->message, $headers, $attachments );
		self::$reuse_log_id = 0;
		if ( $reuse ) {
			Rok_Mail_Logger::bump_retries( $row->id );
		}

		if ( $ok ) {
			return true;
		}
		return new WP_Error( 'rok_mail_resend', '' !== self::$last_error ? self::$last_error : __( 'Resend failed.', 'rok-mail' ) );
	}
}
