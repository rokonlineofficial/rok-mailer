<?php
/**
 * Dashboard / setup wizard.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$general = Rok_Mail_Settings::get( 'general' );
$primary = Rok_Mail_Settings::resolve( 'primary' );
$backup  = Rok_Mail_Settings::resolve( 'backup' );
$stats   = Rok_Mail_Logger::stats();
$tested  = (int) get_option( 'rok_mail_last_test_ok', 0 );
$from_ok = is_email( $general['from_email'] );
$extras  = count( Rok_Mail_Settings::all()['connections'] );
$routing = Rok_Mail_Settings::get( 'routing' );
$alerts  = Rok_Mail_Settings::get( 'alerts' );

$steps = array(
	array(
		'done'  => (bool) $primary,
		'title' => __( 'Choose a mailer & connect it', 'rok-mail' ),
		'text'  => __( 'Pick one of 19 mailers by its logo: Gmail, Outlook, SendGrid, Mailgun, Brevo, Amazon SES, any SMTP and more.', 'rok-mail' ),
		'url'   => Rok_Mail_Admin::url( 'settings' ),
		'cta'   => __( 'Open settings', 'rok-mail' ),
	),
	array(
		'done'  => $from_ok,
		'title' => __( 'Set a verified From identity', 'rok-mail' ),
		'text'  => __( 'Use an address that belongs to the connected account or domain.', 'rok-mail' ),
		'url'   => Rok_Mail_Admin::url( 'settings' ),
		'cta'   => __( 'Set From email', 'rok-mail' ),
	),
	array(
		'done'  => $tested > 0,
		'title' => __( 'Send a test email', 'rok-mail' ),
		'text'  => __( 'Confirm it reaches your inbox — and see detailed diagnostics if it does not.', 'rok-mail' ),
		'url'   => Rok_Mail_Admin::url( 'test' ),
		'cta'   => __( 'Send test', 'rok-mail' ),
	),
	array(
		'done'  => (bool) $backup,
		'title' => __( 'Add a backup connection', 'rok-mail' ),
		'text'  => __( 'If your main provider has an outage, the backup delivers the email so no lead is lost.', 'rok-mail' ),
		'url'   => Rok_Mail_Admin::url( 'settings' ),
		'cta'   => __( 'Add backup', 'rok-mail' ),
	),
	array(
		'done'  => ! empty( $alerts['on_fail'] ),
		'title' => __( 'Turn on failure alerts', 'rok-mail' ),
		'text'  => __( 'Get told by email, Slack, Discord, Teams, SMS or webhook when an email fails.', 'rok-mail' ),
		'url'   => Rok_Mail_Admin::url( 'settings' ) . '#alerts',
		'cta'   => __( 'Set up alerts', 'rok-mail' ),
	),
	array(
		'done'  => false,
		'title' => __( 'Review the Deliverability checklist', 'rok-mail' ),
		'text'  => __( 'SPF, DKIM and DMARC keep your emails out of spam.', 'rok-mail' ),
		'url'   => Rok_Mail_Admin::url( 'deliverability' ),
		'cta'   => __( 'Open checklist', 'rok-mail' ),
	),
);
$done_count = 0;
foreach ( $steps as $s ) {
	if ( $s['done'] ) {
		$done_count++;
	}
}
?>
<div class="rm-grid rm-grid-4">
	<div class="rm-stat">
		<div class="rm-stat-label"><?php esc_html_e( 'Active mailer', 'rok-mail' ); ?></div>
		<div class="rm-stat-value rm-stat-text"><?php echo $primary ? esc_html( $primary['label'] ) : esc_html__( 'WordPress default', 'rok-mail' ); ?></div>
		<span class="rm-badge <?php echo $primary ? 'rm-badge-success' : 'rm-badge-warning'; ?>"><?php echo $primary ? esc_html__( 'Configured', 'rok-mail' ) : esc_html__( 'Not configured', 'rok-mail' ); ?></span>
	</div>
	<div class="rm-stat">
		<div class="rm-stat-label"><?php esc_html_e( 'Backup mailer', 'rok-mail' ); ?></div>
		<div class="rm-stat-value rm-stat-text"><?php echo $backup ? esc_html( $backup['label'] ) : esc_html__( 'None', 'rok-mail' ); ?></div>
		<span class="rm-badge <?php echo $backup ? 'rm-badge-success' : 'rm-badge-muted'; ?>"><?php echo $backup ? esc_html__( 'Failover on', 'rok-mail' ) : esc_html__( 'Optional', 'rok-mail' ); ?></span>
	</div>
	<div class="rm-stat">
		<div class="rm-stat-label"><?php esc_html_e( 'Sent (last 7 days)', 'rok-mail' ); ?></div>
		<div class="rm-stat-value"><?php echo esc_html( number_format_i18n( $stats['sent_7d'] ) ); ?></div>
		<a href="<?php echo esc_url( Rok_Mail_Admin::url( 'reports' ) ); ?>"><?php esc_html_e( 'View reports', 'rok-mail' ); ?></a>
	</div>
	<div class="rm-stat">
		<div class="rm-stat-label"><?php esc_html_e( 'Failed (last 7 days)', 'rok-mail' ); ?></div>
		<div class="rm-stat-value <?php echo $stats['failed_7d'] ? 'rm-text-danger' : ''; ?>"><?php echo esc_html( number_format_i18n( $stats['failed_7d'] ) ); ?></div>
		<?php if ( $stats['failed_7d'] ) : ?>
			<a href="<?php echo esc_url( Rok_Mail_Admin::url( 'logs', array( 'status' => 'failed' ) ) ); ?>"><?php esc_html_e( 'View failed emails', 'rok-mail' ); ?></a>
		<?php endif; ?>
	</div>
</div>

<?php if ( ! empty( $general['do_not_send'] ) ) : ?>
	<div class="rm-callout rm-callout-primary">
		<strong><?php esc_html_e( '"Do not send" mode is ON.', 'rok-mail' ); ?></strong>
		<?php esc_html_e( 'No email leaves this site until you switch it off under Settings → Misc.', 'rok-mail' ); ?>
	</div>
<?php endif; ?>

<div class="rm-card">
	<div class="rm-card-head">
		<h2><?php esc_html_e( 'Setup checklist', 'rok-mail' ); ?></h2>
		<span class="rm-badge rm-badge-primary"><?php echo esc_html( sprintf( /* translators: 1: done, 2: total */ __( '%1$d of %2$d steps done', 'rok-mail' ), $done_count, count( $steps ) ) ); ?></span>
	</div>
	<ol class="rm-steps">
		<?php foreach ( $steps as $i => $step ) : ?>
			<li class="rm-step <?php echo $step['done'] ? 'is-done' : ''; ?>">
				<span class="rm-step-num"><?php echo $step['done'] ? '✓' : esc_html( $i + 1 ); ?></span>
				<div class="rm-step-body">
					<strong><?php echo esc_html( $step['title'] ); ?></strong>
					<p><?php echo esc_html( $step['text'] ); ?></p>
				</div>
				<a class="button <?php echo $step['done'] ? '' : 'rm-btn-primary'; ?>" href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['cta'] ); ?></a>
			</li>
		<?php endforeach; ?>
	</ol>
</div>

<div class="rm-grid rm-grid-3">
	<div class="rm-card">
		<div class="rm-card-head"><h2><?php esc_html_e( 'Smart routing', 'rok-mail' ); ?></h2></div>
		<p>
			<?php
			echo ! empty( $routing['enabled'] )
				? esc_html( sprintf( /* translators: %d: rule count */ _n( '%d rule is active.', '%d rules are active.', count( (array) $routing['rules'] ), 'rok-mail' ), count( (array) $routing['rules'] ) ) )
				: esc_html__( 'Off. Send different emails through different providers.', 'rok-mail' );
			?>
		</p>
		<a href="<?php echo esc_url( Rok_Mail_Admin::url( 'settings' ) . '#routing' ); ?>"><?php esc_html_e( 'Manage routing', 'rok-mail' ); ?></a>
	</div>
	<div class="rm-card">
		<div class="rm-card-head"><h2><?php esc_html_e( 'Extra connections', 'rok-mail' ); ?></h2></div>
		<p><?php echo esc_html( sprintf( /* translators: %d: number of connections */ _n( '%d additional connection saved.', '%d additional connections saved.', $extras, 'rok-mail' ), $extras ) ); ?></p>
		<a href="<?php echo esc_url( Rok_Mail_Admin::url( 'settings' ) . '#connections' ); ?>"><?php esc_html_e( 'Manage connections', 'rok-mail' ); ?></a>
	</div>
	<div class="rm-card">
		<div class="rm-card-head"><h2><?php esc_html_e( 'Failed emails', 'rok-mail' ); ?></h2></div>
		<p><?php echo ! empty( $general['auto_retry'] ) ? esc_html__( 'Automatic retry is ON.', 'rok-mail' ) : esc_html__( 'Automatic retry is off. You can resend failed emails from the logs.', 'rok-mail' ); ?></p>
		<a href="<?php echo esc_url( Rok_Mail_Admin::url( 'logs', array( 'status' => 'failed' ) ) ); ?>"><?php esc_html_e( 'Open failed emails', 'rok-mail' ); ?></a>
	</div>
</div>

<div class="rm-callout rm-callout-primary">
	<strong><?php esc_html_e( 'Works with your forms.', 'rok-mail' ); ?></strong>
	<?php esc_html_e( 'Rok Mailer hooks into wp_mail(), so Elementor Forms, Contact Form 7, WPForms, WooCommerce and all WordPress emails are delivered through your connection automatically — no extra setup per form.', 'rok-mail' ); ?>
</div>
