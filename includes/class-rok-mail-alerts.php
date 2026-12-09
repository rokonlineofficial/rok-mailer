<?php
/**
 * Failure alerts: email, Slack, Discord, Microsoft Teams, SMS (Twilio) and webhook.
 * Alerts are throttled to one every five minutes so a mail outage can never flood you.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Alerts {

	private static $busy = false;

	/**
	 * Called by the mailer when an email finally failed.
	 */
	public static function failure( $subject, $to, $error, $mailer ) {
		if ( self::$busy ) {
			return; // Never alert about the alert itself.
		}
		$a = Rok_Mail_Settings::get( 'alerts' );
		if ( empty( $a['on_fail'] ) ) {
			return;
		}
		if ( get_transient( 'rok_mail_alert_lock' ) ) {
			return;
		}
		set_transient( 'rok_mail_alert_lock', 1, 5 * MINUTE_IN_SECONDS );

		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$text = sprintf(
			/* translators: 1: site name, 2: email subject, 3: recipient, 4: error message */
			__( '[%1$s] Email failed to send. Subject: "%2$s" · To: %3$s · Error: %4$s', 'rok-mail' ),
			$site,
			$subject,
			$to,
			$error
		);
		$event = array(
			'event'   => 'email_failed',
			'site'    => $site,
			'url'     => home_url(),
			'subject' => (string) $subject,
			'to'      => (string) $to,
			'mailer'  => (string) $mailer,
			'error'   => (string) $error,
			'time'    => gmdate( 'c' ),
		);

		self::$busy = true;
		self::dispatch( $a, $text, $event, false );
		self::$busy = false;
	}

	/**
	 * Send a test alert to one channel (blocking, returns true or an error string).
	 */
	public static function send_test( $channel ) {
		$a    = Rok_Mail_Settings::get( 'alerts' );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name */
		$text  = sprintf( __( '[%s] This is a test alert from Rok Mailer. Failure alerts are working.', 'rok-mail' ), $site );
		$event = array(
			'event' => 'test_alert',
			'site'  => $site,
			'url'   => home_url(),
			'time'  => gmdate( 'c' ),
		);

		// Only the requested channel, even if it is not enabled yet.
		$only = array_merge(
			array_fill_keys( array( 'email_enabled', 'slack_enabled', 'discord_enabled', 'teams_enabled', 'webhook_enabled', 'twilio_enabled' ), 0 ),
			$a
		);
		$key  = $channel . '_enabled';
		if ( ! isset( $only[ $key ] ) ) {
			return __( 'Unknown alert channel.', 'rok-mail' );
		}
		foreach ( array( 'email_enabled', 'slack_enabled', 'discord_enabled', 'teams_enabled', 'webhook_enabled', 'twilio_enabled' ) as $flag ) {
			$only[ $flag ] = $flag === $key ? 1 : 0;
		}

		self::$busy = true;
		$errors     = self::dispatch( $only, $text, $event, true );
		self::$busy = false;

		return $errors ? implode( ' | ', $errors ) : true;
	}

	/**
	 * Push the alert to every enabled channel.
	 *
	 * @return string[] Error messages (only collected in blocking mode).
	 */
	private static function dispatch( $a, $text, $event, $blocking ) {
		$errors = array();

		if ( ! empty( $a['email_enabled'] ) && '' !== $a['email_to'] ) {
			$recipients = array_filter( array_map( 'trim', explode( ',', $a['email_to'] ) ), 'is_email' );
			if ( $recipients ) {
				/* translators: %s: site name */
				$subject = sprintf( __( '[%s] Email delivery alert', 'rok-mail' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
				if ( ! wp_mail( $recipients, $subject, $text ) ) {
					$errors[] = 'Email: ' . ( '' !== Rok_Mail_Mailer::$last_error ? Rok_Mail_Mailer::$last_error : 'could not send' );
				}
			}
		}

		$json_channels = array(
			'slack'   => array( 'slack_url', array( 'text' => $text ) ),
			'discord' => array( 'discord_url', array( 'content' => function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 1900 ) : substr( $text, 0, 1900 ) ) ),
			'teams'   => array( 'teams_url', array( 'text' => $text ) ),
			'webhook' => array( 'webhook_url', $event ),
		);
		foreach ( $json_channels as $name => $def ) {
			if ( empty( $a[ $name . '_enabled' ] ) || empty( $a[ $def[0] ] ) ) {
				continue;
			}
			$response = wp_remote_post(
				$a[ $def[0] ],
				array(
					'timeout'  => 10,
					'blocking' => $blocking,
					'headers'  => array( 'Content-Type' => 'application/json' ),
					'body'     => wp_json_encode( $def[1] ),
				)
			);
			if ( $blocking ) {
				$error = self::response_error( $response );
				if ( $error ) {
					$errors[] = ucfirst( $name ) . ': ' . $error;
				}
			}
		}

		if ( ! empty( $a['twilio_enabled'] ) && '' !== $a['twilio_sid'] && '' !== $a['twilio_token'] && '' !== $a['twilio_from'] && '' !== $a['twilio_to'] ) {
			$response = wp_remote_post(
				'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode( $a['twilio_sid'] ) . '/Messages.json',
				array(
					'timeout'  => 10,
					'blocking' => $blocking,
					'headers'  => array( 'Authorization' => 'Basic ' . base64_encode( $a['twilio_sid'] . ':' . $a['twilio_token'] ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
					'body'     => array(
						'From' => $a['twilio_from'],
						'To'   => $a['twilio_to'],
						'Body' => function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 300 ) : substr( $text, 0, 300 ),
					),
				)
			);
			if ( $blocking ) {
				$error = self::response_error( $response );
				if ( $error ) {
					$errors[] = 'Twilio: ' . $error;
				}
			}
		}

		return $errors;
	}

	private static function response_error( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response->get_error_message();
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 200 && $code < 300 ) {
			return '';
		}
		return 'HTTP ' . $code;
	}
}
