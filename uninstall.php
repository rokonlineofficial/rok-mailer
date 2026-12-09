<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Data is removed only if the admin enabled "Delete all settings and logs on uninstall".
 *
 * @package Rok_Mail
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$rok_mail_settings = get_option( 'rok_mail_settings', array() );

if ( ! empty( $rok_mail_settings['general']['delete_data'] ) ) {
	global $wpdb;
	$rok_mail_table = $wpdb->prefix . 'rok_mail_logs';
	$wpdb->query( "DROP TABLE IF EXISTS {$rok_mail_table}" ); // phpcs:ignore WordPress.DB

	// Saved attachments.
	$rok_mail_uploads = wp_upload_dir( null, false );
	$rok_mail_dir     = trailingslashit( $rok_mail_uploads['basedir'] ) . 'rok-mail-attachments';
	if ( is_dir( $rok_mail_dir ) ) {
		foreach ( (array) glob( $rok_mail_dir . '/{,.}*', GLOB_BRACE ) as $rok_mail_file ) {
			if ( is_file( $rok_mail_file ) ) {
				@unlink( $rok_mail_file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			}
		}
		@rmdir( $rok_mail_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}

	delete_option( 'rok_mail_settings' );
	delete_option( 'rok_mail_db_version' );
	delete_option( 'rok_mail_last_test_ok' );
	delete_transient( 'rok_mail_google_token' );
	delete_transient( 'rok_mail_ms_token' );
	delete_transient( 'rok_mail_alert_lock' );
}

wp_clear_scheduled_hook( 'rok_mail_prune_logs' );
wp_clear_scheduled_hook( 'rok_mail_retry_failed' );
wp_clear_scheduled_hook( 'rok_mail_weekly_summary' );
