<?php
/**
 * Page header (navigation lives in the WordPress sidebar submenu).
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$rm_tabs = Rok_Mail_Admin::tabs();
?>
<div class="wrap rm-wrap">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Rok Mailer', 'rok-mail' ); ?></h1>

	<div class="rm-header">
		<div class="rm-brand">
			<span class="rm-logo" aria-hidden="true"><span class="dashicons dashicons-email-alt"></span></span>
			<div>
				<div class="rm-title"><?php esc_html_e( 'Rok Mailer', 'rok-mail' ); ?> <span class="rm-title-page">/ <?php echo esc_html( $rm_tabs[ $tab ] ); ?></span></div>
				<div class="rm-subtitle"><?php esc_html_e( 'Reliable email delivery for WordPress', 'rok-mail' ); ?> · v<?php echo esc_html( ROK_MAIL_VERSION ); ?></div>
			</div>
		</div>
	</div>

	<?php Rok_Mail_Admin::render_flash(); ?>
