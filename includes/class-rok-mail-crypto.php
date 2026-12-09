<?php
/**
 * Encryption helper for secrets stored in the database.
 *
 * Format "enc2:" uses AES-256-CBC with separate encryption and HMAC keys.
 * Format "enc1:" (v1.x) is still readable so upgrades keep working.
 * Keys are derived from the site's AUTH_KEY / SECURE_AUTH_KEY, so database
 * leaks alone do not expose the secrets.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Crypto {

	private static function material() {
		$material  = defined( 'AUTH_KEY' ) ? AUTH_KEY : '';
		$material .= defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '';
		return $material . 'rok-mail';
	}

	private static function legacy_key() {
		return hash( 'sha256', self::material(), true );
	}

	private static function enc_key() {
		return hash( 'sha256', 'enc|' . self::material(), true );
	}

	private static function mac_key() {
		return hash( 'sha256', 'mac|' . self::material(), true );
	}

	public static function encrypt( $plain ) {
		$plain = (string) $plain;
		if ( '' === $plain ) {
			return '';
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'b64:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		}
		$iv     = random_bytes( 16 );
		$cipher = openssl_encrypt( $plain, 'aes-256-cbc', self::enc_key(), OPENSSL_RAW_DATA, $iv );
		if ( false === $cipher ) {
			return 'b64:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		}
		$mac = hash_hmac( 'sha256', $iv . $cipher, self::mac_key(), true );
		return 'enc2:' . base64_encode( $iv . $mac . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	public static function decrypt( $stored ) {
		$stored = (string) $stored;
		if ( '' === $stored ) {
			return '';
		}
		if ( 0 === strpos( $stored, 'b64:' ) ) {
			$plain = base64_decode( substr( $stored, 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			return false === $plain ? '' : $plain;
		}
		if ( 0 === strpos( $stored, 'enc2:' ) ) {
			return self::open( substr( $stored, 5 ), self::enc_key(), self::mac_key() );
		}
		if ( 0 === strpos( $stored, 'enc1:' ) ) {
			$key = self::legacy_key();
			return self::open( substr( $stored, 5 ), $key, $key );
		}
		return '';
	}

	/**
	 * True when a stored secret can be read back (false = site keys changed).
	 */
	public static function can_decrypt( $stored ) {
		$stored = (string) $stored;
		return '' === $stored || '' !== self::decrypt( $stored );
	}

	private static function open( $encoded, $enc_key, $mac_key ) {
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$raw = base64_decode( $encoded, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		if ( false === $raw || strlen( $raw ) < 49 ) {
			return '';
		}
		$iv     = substr( $raw, 0, 16 );
		$mac    = substr( $raw, 16, 32 );
		$cipher = substr( $raw, 48 );
		if ( ! hash_equals( hash_hmac( 'sha256', $iv . $cipher, $mac_key, true ), $mac ) ) {
			return '';
		}
		$plain = openssl_decrypt( $cipher, 'aes-256-cbc', $enc_key, OPENSSL_RAW_DATA, $iv );
		return false === $plain ? '' : $plain;
	}
}
