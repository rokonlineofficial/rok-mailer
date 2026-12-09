<?php
/**
 * Email controls: switch off WordPress' automatic notification emails.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Controls {

	/**
	 * Each control: settings key => array( filter name, return value ).
	 */
	public static function map() {
		return array(
			'disable_new_user_admin'    => array( 'wp_send_new_user_notification_to_admin', false ),
			'disable_new_user_user'     => array( 'wp_send_new_user_notification_to_user', false ),
			'disable_password_change'   => array( 'send_password_change_email', false ),
			'disable_email_change'      => array( 'send_email_change_email', false ),
			'disable_comment_author'    => array( 'notify_post_author', false ),
			'disable_comment_moderator' => array( 'notify_moderator', false ),
			'disable_update_core'       => array( 'auto_core_update_send_email', false ),
			'disable_update_plugin'     => array( 'auto_plugin_update_send_email', false ),
			'disable_update_theme'      => array( 'auto_theme_update_send_email', false ),
		);
	}

	public function __construct() {
		$controls = Rok_Mail_Settings::get( 'controls' );
		foreach ( self::map() as $key => $def ) {
			if ( ! empty( $controls[ $key ] ) ) {
				add_filter( $def[0], $def[1] ? '__return_true' : '__return_false', 99 );
			}
		}
	}
}
