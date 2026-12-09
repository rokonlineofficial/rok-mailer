<?php
/**
 * Central configuration — the SINGLE SOURCE OF TRUTH for the colour palette.
 *
 * Change a value in Rok_Mail_Config::colors() and the whole admin UI
 * (and the HTML test email) updates. Each key becomes a CSS custom property:
 * 'primary_light' => --rm-primary-light. The stylesheet itself contains no hex codes.
 *
 * Child themes / other plugins may also override colours with the
 * `rok_mail_colors` filter.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Config {

	const CAPABILITY = 'manage_options';

	private static $cache = null;

	/**
	 * The global colour palette.
	 *
	 * @return array<string,string>
	 */
	public static function colors() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$colors = array(
			// Primary brand: orange (buttons, active tabs, charts, highlights).
			'primary'              => '#ff762e',
			'primary_light'        => '#ff9a5c',
			'primary_dark'         => '#c2410c',
			'primary_tint'         => '#fff3eb',
			'primary_tint_strong'  => '#ffe3d1',

			// Secondary brand: navy (header, headings, links, text on orange).
			'secondary'            => '#0b2b58',
			'secondary_light'      => '#1e4a86',
			'secondary_dark'       => '#071c3b',
			'secondary_tint'       => '#eef3fa',
			'secondary_tint_strong' => '#dce6f4',

			// Neutrals.
			'text'                 => '#10213f',
			'text_muted'           => '#5b6b85',
			'border'               => '#e3e9f2',
			'surface'              => '#ffffff',
			'background'           => '#f6f8fc',

			// Status colours.
			'success'              => '#16a34a',
			'success_tint'         => '#dcfce7',
			'danger'               => '#dc2626',
			'danger_tint'          => '#fee2e2',
		);

		$colors = apply_filters( 'rok_mail_colors', $colors );

		$clean = array();
		foreach ( (array) $colors as $key => $value ) {
			$hex = sanitize_hex_color( $value );
			if ( $hex ) {
				$clean[ sanitize_key( $key ) ] = $hex;
			}
		}

		self::$cache = $clean;
		return self::$cache;
	}

	/**
	 * Get a single colour (used by PHP-rendered output such as the test email).
	 */
	public static function color( $key, $fallback = '#000000' ) {
		$colors = self::colors();
		return isset( $colors[ $key ] ) ? $colors[ $key ] : $fallback;
	}

	/**
	 * Build the :root block of CSS custom properties.
	 */
	public static function root_css() {
		$css = ':root{';
		foreach ( self::colors() as $key => $hex ) {
			$css .= '--rm-' . str_replace( '_', '-', $key ) . ':' . $hex . ';';
		}
		return $css . '}';
	}
}
