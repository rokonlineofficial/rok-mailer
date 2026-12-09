<?php
/**
 * Smart Routing: pick the connection for an email based on rules
 * (subject, recipient, sender, body text or the plugin that sent it).
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Router {

	/**
	 * Choose the connection(s) for an email.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $mail   The stock PHPMailer (recipients/subject already set).
	 * @param string                        $source Detected sender (plugin:slug, theme:slug or core).
	 * @return array{0:?array,1:?array} Primary and backup connection (either may be null).
	 */
	public static function pick( $mail, $source ) {
		$backup  = Rok_Mail_Settings::resolve( 'backup' );
		$routing = Rok_Mail_Settings::get( 'routing' );

		if ( ! empty( $routing['enabled'] ) && ! empty( $routing['rules'] ) && is_array( $routing['rules'] ) ) {
			$to = array();
			foreach ( $mail->getToAddresses() as $addr ) {
				$to[] = $addr[0];
			}
			$data = array(
				'subject'    => (string) $mail->Subject,
				'to'         => implode( ', ', $to ),
				'from_email' => (string) $mail->From,
				'from_name'  => (string) $mail->FromName,
				'body'       => (string) $mail->Body,
				'source'     => (string) $source,
			);

			foreach ( $routing['rules'] as $rule ) {
				if ( empty( $rule['connection'] ) || empty( $rule['conditions'] ) || ! self::matches( $rule['conditions'], $data ) ) {
					continue;
				}
				$chosen = Rok_Mail_Settings::resolve( $rule['connection'] );
				if ( ! $chosen ) {
					continue; // Rule points to a connection that is incomplete — try the next rule.
				}
				// Use the backup as fallback, or the primary connection when no backup exists.
				$fallback = $backup ? $backup : Rok_Mail_Settings::resolve( 'primary' );
				if ( $fallback && $fallback['slot'] === $chosen['slot'] ) {
					$fallback = null;
				}
				return array( $chosen, $fallback );
			}
		}

		return array( Rok_Mail_Settings::resolve( 'primary' ), $backup );
	}

	private static function matches( $conditions, $data ) {
		foreach ( $conditions as $cond ) {
			if ( empty( $cond['field'] ) || ! isset( $data[ $cond['field'] ] ) ) {
				return false;
			}
			if ( ! self::test( $data[ $cond['field'] ], $cond['op'], $cond['value'] ) ) {
				return false;
			}
		}
		return true;
	}

	private static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $text, 'UTF-8' ) : strtolower( (string) $text );
	}

	private static function test( $haystack, $op, $needle ) {
		$haystack = self::lower( $haystack );
		$needle   = self::lower( $needle );
		switch ( $op ) {
			case 'contains':
				return '' !== $needle && false !== strpos( $haystack, $needle );
			case 'not_contains':
				return '' !== $needle && false === strpos( $haystack, $needle );
			case 'equals':
				return $haystack === $needle;
			case 'not_equals':
				return $haystack !== $needle;
			case 'starts':
				return '' !== $needle && 0 === strpos( $haystack, $needle );
			case 'ends':
				return '' !== $needle && substr( $haystack, -strlen( $needle ) ) === $needle;
		}
		return false;
	}
}
