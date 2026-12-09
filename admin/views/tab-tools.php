<?php
/**
 * Tools: export, import, clear, system info.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wp_version;
$stats = Rok_Mail_Logger::stats();
$info  = array(
	__( 'Rok Mailer version', 'rok-mail' ) => ROK_MAIL_VERSION,
	__( 'WordPress version', 'rok-mail' )  => $wp_version,
	__( 'PHP version', 'rok-mail' )        => PHP_VERSION,
	__( 'OpenSSL (secret encryption)', 'rok-mail' ) => function_exists( 'openssl_encrypt' ) ? __( 'Available', 'rok-mail' ) : __( 'Missing — secrets use basic encoding', 'rok-mail' ),
	__( 'DNS lookups (deliverability check)', 'rok-mail' ) => function_exists( 'dns_get_record' ) ? __( 'Available', 'rok-mail' ) : __( 'Disabled', 'rok-mail' ),
	__( 'Log table', 'rok-mail' )          => Rok_Mail_Logger::table(),
	__( 'Logged emails', 'rok-mail' )      => number_format_i18n( $stats['total'] ),
	__( 'Attachment folder', 'rok-mail' )  => Rok_Mail_Attachments::dir(),
);
?>
<div class="rm-grid rm-grid-2">
	<div class="rm-card">
		<div class="rm-card-head"><h2><?php esc_html_e( 'Export logs', 'rok-mail' ); ?></h2></div>
		<p><?php esc_html_e( 'Download your email log as a CSV file (message content is not included).', 'rok-mail' ); ?></p>
		<p>
			<a class="button rm-btn-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rok_mail_export_logs' ), 'rok_mail_export_logs' ) ); ?>"><?php esc_html_e( 'Export all', 'rok-mail' ); ?></a>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rok_mail_export_logs&status=failed' ), 'rok_mail_export_logs' ) ); ?>"><?php esc_html_e( 'Export failed only', 'rok-mail' ); ?></a>
		</p>
	</div>

	<div class="rm-card">
		<div class="rm-card-head"><h2><?php esc_html_e( 'Clear logs', 'rok-mail' ); ?></h2></div>
		<p><?php esc_html_e( 'Permanently delete every entry in the email log, including any stored attachments. This cannot be undone.', 'rok-mail' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-rm-confirm="<?php esc_attr_e( 'Delete ALL email logs? This cannot be undone.', 'rok-mail' ); ?>">
			<input type="hidden" name="action" value="rok_mail_clear_logs">
			<?php wp_nonce_field( 'rok_mail_clear_logs' ); ?>
			<button type="submit" class="button rm-btn-danger"><?php esc_html_e( 'Delete all logs', 'rok-mail' ); ?></button>
		</form>
	</div>

	<div class="rm-card">
		<div class="rm-card-head"><h2><?php esc_html_e( 'Export settings', 'rok-mail' ); ?></h2></div>
		<p><?php esc_html_e( 'Download your settings as a JSON file to reuse them on another site. Passwords, API keys and tokens are never included.', 'rok-mail' ); ?></p>
		<p><a class="button rm-btn-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rok_mail_export_settings' ), 'rok_mail_export_settings' ) ); ?>"><?php esc_html_e( 'Download settings', 'rok-mail' ); ?></a></p>
	</div>

	<div class="rm-card">
		<div class="rm-card-head"><h2><?php esc_html_e( 'Import settings', 'rok-mail' ); ?></h2></div>
		<p><?php esc_html_e( 'Upload a settings file exported from Rok Mailer. Existing secrets stay as they are; re-enter missing passwords afterwards.', 'rok-mail' ); ?></p>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-rm-confirm="<?php esc_attr_e( 'Import these settings? They will replace your current settings.', 'rok-mail' ); ?>">
			<input type="hidden" name="action" value="rok_mail_import_settings">
			<?php wp_nonce_field( 'rok_mail_import_settings' ); ?>
			<p><input type="file" name="rok_settings_file" accept="application/json,.json" required></p>
			<button type="submit" class="button rm-btn-primary"><?php esc_html_e( 'Import settings', 'rok-mail' ); ?></button>
		</form>
	</div>
</div>

<div class="rm-card">
	<div class="rm-card-head"><h2><?php esc_html_e( 'System info', 'rok-mail' ); ?></h2></div>
	<table class="rm-table rm-table-plain">
		<?php foreach ( $info as $label => $value ) : ?>
			<tr><th><?php echo esc_html( $label ); ?></th><td><?php echo esc_html( $value ); ?></td></tr>
		<?php endforeach; ?>
	</table>
</div>
