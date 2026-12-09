<?php
/**
 * Google OAuth 2.0 (Gmail API) helper.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Google {

	const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
	const TOKEN_URL = 'https://oauth2.googleapis.com/token';
	const SCOPE     = 'https://www.googleapis.com/auth/gmail.send';

	public static function redirect_uri() {
		return admin_url( 'admin-post.php?action=rok_mail_google_callback' );
	}

	public static function is_connected() {
		$g = Rok_Mail_Settings::get( 'google' );
		return '' !== $g['client_id'] && '' !== $g['client_secret'] && '' !== $g['refresh_token'];
	}

	public static function has_credentials() {
		$g = Rok_Mail_Settings::get( 'google' );
		return '' !== $g['client_id'] && '' !== $g['client_secret'];
	}

	/**
	 * Build the consent-screen URL (and store a one-time state token).
	 */
	public static function auth_url() {
		$g     = Rok_Mail_Settings::get( 'google' );
		$state = wp_generate_password( 32, false, false );
		set_transient( 'rok_mail_oauth_state_' . get_current_user_id(), $state, 10 * MINUTE_IN_SECONDS );

		$args = array(
			'client_id'     => $g['client_id'],
			'redirect_uri'  => self::redirect_uri(),
			'response_type' => 'code',
			'scope'         => self::SCOPE,
			'access_type'   => 'offline',
			'prompt'        => 'consent', // Always return a refresh token.
			'state'         => $state,
		);
		return self::AUTH_URL . '?' . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
	}

	/**
	 * Exchange the authorisation code for tokens and save the refresh token.
	 *
	 * @return true|WP_Error
	 */
	public static function exchange_code( $code ) {
		$g = Rok_Mail_Settings::get( 'google' );

		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'code'          => $code,
					'client_id'     => $g['client_id'],
					'client_secret' => $g['client_secret'],
					'redirect_uri'  => self::redirect_uri(),
					'grant_type'    => 'authorization_code',
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['refresh_token'] ) ) {
			$msg = isset( $body['error_description'] ) ? $body['error_description'] : __( 'Google did not return a refresh token. Remove Rok Mailer from https://myaccount.google.com/permissions and connect again.', 'rok-mail' );
			return new WP_Error( 'rok_mail_google', $msg );
		}

		Rok_Mail_Settings::update_google(
			array(
				'refresh_token' => Rok_Mail_Crypto::encrypt( $body['refresh_token'] ),
				'connected_at'  => time(),
			)
		);
		if ( ! empty( $body['access_token'] ) ) {
			$expires = isset( $body['expires_in'] ) ? (int) $body['expires_in'] : 3600;
			set_transient( 'rok_mail_google_token', $body['access_token'], max( 60, $expires - 120 ) );
		}
		return true;
	}

	public static function disconnect() {
		Rok_Mail_Settings::update_google(
			array(
				'refresh_token' => '',
				'connected_at'  => 0,
			)
		);
		delete_transient( 'rok_mail_google_token' );
	}

	/**
	 * A valid access token (cached; refreshed with the stored refresh token).
	 *
	 * @throws \Exception When Google is not connected or refuses the refresh.
	 */
	public static function access_token() {
		$cached = get_transient( 'rok_mail_google_token' );
		if ( $cached ) {
			return $cached;
		}
		$g = Rok_Mail_Settings::get( 'google' );
		if ( '' === $g['refresh_token'] || '' === $g['client_id'] || '' === $g['client_secret'] ) {
			throw new \Exception( __( 'Gmail API is not connected. Go to Rok Mailer → Settings → Connections and click “Connect with Google”.', 'rok-mail' ) );
		}

		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'client_id'     => $g['client_id'],
					'client_secret' => $g['client_secret'],
					'refresh_token' => $g['refresh_token'],
					'grant_type'    => 'refresh_token',
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			throw new \Exception( 'Google token request failed: ' . $response->get_error_message() );
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['access_token'] ) ) {
			$error = isset( $body['error'] ) ? $body['error'] : 'unknown_error';
			$msg   = 'Google token error: ' . $error;
			if ( 'invalid_grant' === $error ) {
				$msg .= ' — the authorisation was revoked or expired. If your Google app is in “Testing” status, publish it (“In production”) and reconnect so tokens stop expiring every 7 days.';
			}
			throw new \Exception( $msg );
		}
		$expires = isset( $body['expires_in'] ) ? (int) $body['expires_in'] : 3600;
		set_transient( 'rok_mail_google_token', $body['access_token'], max( 60, $expires - 120 ) );
		return $body['access_token'];
	}
}
