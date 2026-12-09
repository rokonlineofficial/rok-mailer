<?php
/**
 * Optional storage of email attachments next to the log entry, so a failed
 * email can be resent (manually or automatically) together with its files.
 *
 * Files live in uploads/rok-mail-attachments/ under random names and the
 * folder is protected with .htaccess + an empty index file.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Attachments {

	const MAX_BYTES = 10485760; // 10 MB per file.

	public static function dir() {
		$uploads = wp_upload_dir( null, false );
		return trailingslashit( $uploads['basedir'] ) . 'rok-mail-attachments';
	}

	private static function ensure_dir() {
		$dir = self::dir();
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		if ( is_dir( $dir ) ) {
			$htaccess = $dir . '/.htaccess';
			if ( ! file_exists( $htaccess ) ) {
				file_put_contents( $htaccess, "Deny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
			$index = $dir . '/index.html';
			if ( ! file_exists( $index ) ) {
				file_put_contents( $index, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
		}
		return $dir;
	}

	/**
	 * Describe (and optionally store) the attachments of a PHPMailer instance.
	 *
	 * @return string JSON list, or '' when there are no attachments.
	 */
	public static function capture( $mail, $save ) {
		$items = array();
		foreach ( $mail->getAttachments() as $att ) {
			$name = '' !== (string) $att[2] ? $att[2] : $att[1];
			$item = array(
				'name' => (string) $name,
				'type' => (string) $att[4],
				'size' => 0,
				'file' => '',
			);
			if ( $save ) {
				$content = ! empty( $att[5] ) ? $att[0] : @file_get_contents( $att[0] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
				if ( false !== $content ) {
					$item['size'] = strlen( $content );
					if ( $item['size'] <= self::MAX_BYTES ) {
						$dir = self::ensure_dir();
						$key = wp_generate_password( 16, false ) . '-' . sanitize_file_name( $name );
						if ( is_dir( $dir ) && false !== file_put_contents( $dir . '/' . $key, $content, LOCK_EX ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
							$item['file'] = $key;
						}
					}
				}
			}
			$items[] = $item;
		}
		return $items ? wp_json_encode( $items ) : '';
	}

	public static function items( $json ) {
		$items = json_decode( (string) $json, true );
		return is_array( $items ) ? $items : array();
	}

	/**
	 * Stored files as name => absolute path (only files that still exist).
	 */
	public static function paths( $json ) {
		$out = array();
		$dir = self::dir();
		foreach ( self::items( $json ) as $item ) {
			if ( empty( $item['file'] ) ) {
				continue;
			}
			$path = $dir . '/' . basename( $item['file'] );
			if ( ! is_readable( $path ) ) {
				continue;
			}
			$name = isset( $item['name'] ) && '' !== $item['name'] ? $item['name'] : basename( $item['file'] );
			while ( isset( $out[ $name ] ) ) {
				$name = '_' . $name;
			}
			$out[ $name ] = $path;
		}
		return $out;
	}

	/**
	 * Did the original email have attachments that we did not keep?
	 */
	public static function has_unsaved( $json ) {
		foreach ( self::items( $json ) as $item ) {
			if ( empty( $item['file'] ) || ! is_readable( self::dir() . '/' . basename( $item['file'] ) ) ) {
				return true;
			}
		}
		return false;
	}

	public static function delete_files( $json ) {
		$dir = self::dir();
		foreach ( self::items( $json ) as $item ) {
			if ( ! empty( $item['file'] ) ) {
				$path = $dir . '/' . basename( $item['file'] );
				if ( is_file( $path ) ) {
					@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
				}
			}
		}
	}

	/**
	 * Remove the whole attachment folder (used by "clear logs" and uninstall).
	 */
	public static function purge_all() {
		$dir = self::dir();
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( (array) glob( $dir . '/*' ) as $file ) {
			if ( is_file( $file ) && 'index.html' !== basename( $file ) ) {
				@unlink( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			}
		}
	}
}
