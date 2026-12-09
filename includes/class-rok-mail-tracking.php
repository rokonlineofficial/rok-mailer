<?php
/**
 * Open and click tracking for HTML emails.
 *
 * An invisible 1x1 image records opens; links are routed through the site
 * (signed, so the redirect endpoint can never be abused as an open redirect).
 * Privacy note: depending on your country tracking may need recipient consent.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Tracking {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_handle' ), 1 );
	}

	private static function sign( $payload ) {
		return substr( hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) ), 0, 24 );
	}

	private static function b64u_encode( $text ) {
		return rtrim( strtr( base64_encode( $text ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	private static function b64u_decode( $text ) {
		$decoded = base64_decode( strtr( $text, '-_', '+/' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		return false === $decoded ? '' : $decoded;
	}

	/**
	 * Add the tracking pixel and/or rewrite links.
	 */
	public static function inject( $html, $id, $opens, $clicks ) {
		$id = (int) $id;

		if ( $clicks ) {
			$html = preg_replace_callback(
				'/<a\s([^>]*?)href\s*=\s*(["\'])(https?:\/\/[^"\']+)\2/i',
				static function ( $m ) use ( $id ) {
					$url = html_entity_decode( $m[3], ENT_QUOTES );
					if ( false !== strpos( $url, 'rok_mail_track=' ) ) {
						return $m[0];
					}
					$tracked = add_query_arg(
						array(
							'rok_mail_track' => 'click',
							'i'              => $id,
							'u'              => Rok_Mail_Tracking::url_token( $url ),
							't'              => Rok_Mail_Tracking::click_signature( $id, $url ),
						),
						home_url( '/' )
					);
					return '<a ' . $m[1] . 'href=' . $m[2] . esc_attr( $tracked ) . $m[2];
				},
				$html
			);
		}

		if ( $opens ) {
			$pixel_url = add_query_arg(
				array(
					'rok_mail_track' => 'open',
					'i'              => $id,
					't'              => self::sign( 'o|' . $id ),
				),
				home_url( '/' )
			);
			$pixel = '<img src="' . esc_attr( $pixel_url ) . '" width="1" height="1" alt="" style="display:none!important;width:1px;height:1px;border:0;">';
			if ( preg_match( '/<\/body>/i', $html ) ) {
				$html = preg_replace( '/<\/body>/i', $pixel . '</body>', $html, 1 );
			} else {
				$html .= $pixel;
			}
		}
		return $html;
	}

	public static function url_token( $url ) {
		return self::b64u_encode( $url );
	}

	public static function click_signature( $id, $url ) {
		return self::sign( 'c|' . (int) $id . '|' . $url );
	}

	/**
	 * Front-end endpoint for ?rok_mail_track=open|click.
	 */
	public static function maybe_handle() {
		if ( empty( $_GET['rok_mail_track'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$type = sanitize_key( wp_unslash( $_GET['rok_mail_track'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$id   = isset( $_GET['i'] ) ? absint( $_GET['i'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$sig  = isset( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		if ( 'open' === $type ) {
			if ( $id && hash_equals( self::sign( 'o|' . $id ), $sig ) ) {
				Rok_Mail_Logger::track_open( $id );
			}
			nocache_headers();
			header( 'Content-Type: image/gif' );
			echo base64_decode( 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions, WordPress.Security.EscapeOutput
			exit;
		}

		if ( 'click' === $type ) {
			$token = isset( $_GET['u'] ) ? sanitize_text_field( wp_unslash( $_GET['u'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			$url   = self::b64u_decode( $token );
			if ( $id && '' !== $url && hash_equals( self::click_signature( $id, $url ), $sig ) ) {
				Rok_Mail_Logger::track_click( $id );
				wp_redirect( esc_url_raw( $url ) ); // phpcs:ignore WordPress.Security.SafeRedirect
				exit;
			}
			wp_die( esc_html__( 'This link is not valid.', 'rok-mail' ), '', array( 'response' => 400 ) );
		}
	}
}
