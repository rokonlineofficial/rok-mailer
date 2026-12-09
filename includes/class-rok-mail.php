<?php
/**
 * Plugin bootstrap.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Rok_Mail {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		Rok_Mail_Install::maybe_upgrade();

		add_action( 'init', array( $this, 'load_textdomain' ) );

		Rok_Mail_Cron::init();
		Rok_Mail_Tracking::init();

		new Rok_Mail_Mailer();
		new Rok_Mail_Controls();

		if ( is_admin() ) {
			new Rok_Mail_Admin();
		}
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'rok-mail', false, dirname( ROK_MAIL_BASENAME ) . '/languages' );
	}
}
