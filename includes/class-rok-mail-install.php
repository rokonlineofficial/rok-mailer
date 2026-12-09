<?php
/**
 * Activation, deactivation and DB schema.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Install {

	public static function activate() {
		self::create_tables();

		if ( false === get_option( Rok_Mail_Settings::OPTION ) ) {
			add_option( Rok_Mail_Settings::OPTION, Rok_Mail_Settings::defaults() );
		}
		update_option( 'rok_mail_db_version', ROK_MAIL_DB_VERSION );

		Rok_Mail_Cron::sync();
	}

	public static function deactivate() {
		Rok_Mail_Cron::clear_all();
	}

	/**
	 * Cheap check on every request: only does work when the schema version changes.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'rok_mail_db_version' ) !== ROK_MAIL_DB_VERSION ) {
			self::create_tables();
			update_option( 'rok_mail_db_version', ROK_MAIL_DB_VERSION );
			Rok_Mail_Cron::sync();
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = Rok_Mail_Logger::table();
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at datetime NOT NULL,
  to_email text NOT NULL,
  subject text NOT NULL,
  message longtext NULL,
  headers text NULL,
  mailer varchar(60) NOT NULL DEFAULT '',
  source varchar(100) NOT NULL DEFAULT '',
  status varchar(10) NOT NULL DEFAULT 'sent',
  error_message text NULL,
  attachments text NULL,
  open_count int(10) unsigned NOT NULL DEFAULT 0,
  click_count int(10) unsigned NOT NULL DEFAULT 0,
  first_opened_at datetime NULL,
  retries smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY status (status),
  KEY created_at (created_at)
) {$charset};";

		dbDelta( $sql );
	}
}
