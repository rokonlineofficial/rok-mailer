<?php
/**
 * Microsoft 365 / Outlook OAuth 2.0 (Microsoft Graph "sendMail") helper.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Microsoft {

	const SCOPE = 'offline_access https://graph.microsoft.com/Mail.Send';

	public static function redirect_uri() {
		return admin_url( 'admin-post.php?action=rok_mail_ms_callback' );
	}

	private static function endpoint( $path ) {
		$m      = Rok_Mail_Settings::get( 'microsoft' );
		$tenant = isset( $m['tenant'] ) && '' !== $m['tenant'] ? $m['tenant'] : 'common';
		return 'https://login.microsoftonline.com/' . rawurlencode( $tenant ) . '/oauth2/v2.0/' . $path;
	}

	public static function is_connected() {
		$m = Rok_Mail_Settings::get( 'microsoft' );
		return '' !== $m['client_id'] && '' !== $m['client_secret'] && '' !== $m['refresh_token'];
	}

	public static function has_credentials() {
		$m = Rok_Mail_Settings::get( 'microsoft' );
		return '' !== $m['client_id'] && '' !== $m['client_secret'];
	}

	/**
	 * Build the consent-screen URL (and store a one-time state token).
	 */
	public static function auth_url() {
		$m     = Rok_Mail_Settings::get( 'microsoft' );
		$state = wp_generate_password( 32, false, false );
		set_transient( 'rok_mail_ms_state_' . get_current_user_id(), $state, 10 * MINUTE_IN_SECONDS );

		$args = array(
			'client_id'     => $m['client_id'],
			'response_type' => 'code',
			'redirect_uri'  => self::redirect_uri(),
			'response_mode' => 'query',
			'scope'         => self::SCOPE,
			'state'         => $state,
			'prompt'        => 'select_account',
		);
		return self::endpoint( 'authorize' ) . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Exchange the authorisation code for tokens and save the refresh token.
	 *
	 * @return true|WP_Error
	 */
	public static function exchange_code( $code ) {
		$m = Rok_Mail_Settings::get( 'microsoft' );

		$response = wp_remote_post(
			self::endpoint( 'token' ),
			array(
				'timeout' => 20,
				'body'    => array(
					'client_id'     => $m['client_id'],
					'client_secret' => $m['client_secret'],
					'code'          => $code,
					'redirect_uri'  => self::redirect_uri(),
					'grant_type'    => 'authorization_code',
					'scope'         => self::SCOPE,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['refresh_token'] ) ) {
			$msg = isset( $body['error_description'] ) ? $body['error_description'] : __( 'Microsoft did not return a refresh token. Check the app permissions (Mail.Send, offline_access) and try again.', 'rok-mail' );
			return new WP_Error( 'rok_mail_microsoft', $msg );
		}

		Rok_Mail_Settings::update_microsoft(
			array(
				'refresh_token' => Rok_Mail_Crypto::encrypt( $body['refresh_token'] ),
				'connected_at'  => time(),
			)
		);
		if ( ! empty( $body['access_token'] ) ) {
			$expires = isset( $body['expires_in'] ) ? (int) $body['expires_in'] : 3600;
			set_transient( 'rok_mail_ms_token', $body['access_token'], max( 60, $expires - 120 ) );
		}
		return true;
	}

	public static function disconnect() {
		Rok_Mail_Settings::update_microsoft(
			array(
				'refresh_token' => '',
				'connected_at'  => 0,
			)
		);
		delete_transient( 'rok_mail_ms_token' );
	}

	/**
	 * A valid access token (cached; refreshed with the stored refresh token).
	 *
	 * @throws \Exception When Outlook is not connected or Microsoft refuses the refresh.
	 */
	public static function access_token() {
		$cached = get_transient( 'rok_mail_ms_token' );
		if ( $cached ) {
			return $cached;
		}
		$m = Rok_Mail_Settings::get( 'microsoft' );
		if ( '' === $m['refresh_token'] || '' === $m['client_id'] || '' === $m['client_secret'] ) {
			throw new \Exception( __( 'Outlook (OAuth) is not connected. Go to Rok Mailer → Settings → Connections and click “Connect with Microsoft”.', 'rok-mail' ) );
		}

		$response = wp_remote_post(
			self::endpoint( 'token' ),
			array(
				'timeout' => 20,
				'body'    => array(
					'client_id'     => $m['client_id'],
					'client_secret' => $m['client_secret'],
					'refresh_token' => $m['refresh_token'],
					'grant_type'    => 'refresh_token',
					'scope'         => self::SCOPE,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			throw new \Exception( 'Microsoft token request failed: ' . $response->get_error_message() );
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['access_token'] ) ) {
			$error = isset( $body['error'] ) ? $body['error'] : 'unknown_error';
			$msg   = 'Microsoft token error: ' . $error;
			if ( isset( $body['error_description'] ) ) {
				$msg .= ' — ' . strtok( (string) $body['error_description'], "\r\n" );
			}
			throw new \Exception( $msg );
		}
		// Microsoft rotates refresh tokens — keep the newest one.
		if ( ! empty( $body['refresh_token'] ) && $body['refresh_token'] !== $m['refresh_token'] && ! Rok_Mail_Settings::is_locked( 'microsoft', 'refresh_token' ) ) {
			Rok_Mail_Settings::update_microsoft( array( 'refresh_token' => Rok_Mail_Crypto::encrypt( $body['refresh_token'] ) ) );
		}
		$expires = isset( $body['expires_in'] ) ? (int) $body['expires_in'] : 3600;
		set_transient( 'rok_mail_ms_token', $body['access_token'], max( 60, $expires - 120 ) );
		return $body['access_token'];
	}
}
