<?php
/**
 * Email test tab.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$current = wp_get_current_user();
$primary = Rok_Mail_Settings::resolve( 'primary' );
?>
<div class="rm-card">
	<div class="rm-card-head"><h2><?php esc_html_e( 'Send a test email', 'rok-mail' ); ?></h2></div>

	<?php if ( ! $primary ) : ?>
		<div class="rm-callout rm-callout-primary">
			<?php esc_html_e( 'No Rok Mailer connection is configured yet, so a test will use the WordPress default mailer.', 'rok-mail' ); ?>
			<a href="<?php echo esc_url( Rok_Mail_Admin::url( 'settings' ) ); ?>"><?php esc_html_e( 'Configure a mailer', 'rok-mail' ); ?></a>
		</div>
	<?php endif; ?>

	<form id="rm-test-form" class="rm-form">
		<div class="rm-field">
			<label for="rm-test-to"><?php esc_html_e( 'Send to', 'rok-mail' ); ?></label>
			<input type="email" id="rm-test-to" class="regular-text" required value="<?php echo esc_attr( $current->user_email ); ?>">
		</div>
		<label class="rm-check"><input type="checkbox" id="rm-test-html" checked> <?php esc_html_e( 'Send as a styled HTML email', 'rok-mail' ); ?></label>
		<p><button type="submit" class="button button-primary rm-btn-primary rm-btn-lg" id="rm-test-btn"><?php esc_html_e( 'Send test email', 'rok-mail' ); ?></button></p>
	</form>

	<div id="rm-test-result" class="rm-result" hidden>
		<div class="rm-result-msg"></div>
		<ul class="rm-result-hints"></ul>
		<details class="rm-result-debug" hidden>
			<summary><?php esc_html_e( 'Technical diagnostics (credentials are hidden)', 'rok-mail' ); ?></summary>
			<pre class="rm-code"></pre>
		</details>
	</div>
</div>
