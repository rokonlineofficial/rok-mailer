<?php
/**
 * Settings (panes: General, Connections, Email Log, Smart Routing, Alerts, Email Controls, Misc).
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$all       = Rok_Mail_Settings::all(); // Raw (secrets still encrypted).
$general   = Rok_Mail_Settings::get( 'general' );
$backup    = Rok_Mail_Settings::get( 'backup' );
$google    = Rok_Mail_Settings::get( 'google' );
$microsoft = Rok_Mail_Settings::get( 'microsoft' );
$routing   = Rok_Mail_Settings::get( 'routing' );
$alerts    = Rok_Mail_Settings::get( 'alerts' );
$controls  = Rok_Mail_Settings::get( 'controls' );
$choices   = Rok_Mail_Settings::connection_choices();
$extras    = $all['connections'];

$g_connected  = Rok_Mail_Google::is_connected();
$ms_connected = Rok_Mail_Microsoft::is_connected();

$panes = array(
	'general'     => __( 'General', 'rok-mail' ),
	'connections' => __( 'Connections', 'rok-mail' ),
	'log'         => __( 'Email Log', 'rok-mail' ),
	'routing'     => __( 'Smart Routing', 'rok-mail' ),
	'alerts'      => __( 'Alerts', 'rok-mail' ),
	'controls'    => __( 'Email Controls', 'rok-mail' ),
	'misc'        => __( 'Misc', 'rok-mail' ),
);

/**
 * Checkbox row with an optional explanation.
 */
$rm_check = static function ( $name, $value, $label, $desc = '' ) {
	printf(
		'<label class="rm-check rm-check-block"><input type="checkbox" name="%1$s" value="1" %2$s> <span><strong>%3$s</strong>%4$s</span></label>',
		esc_attr( $name ),
		checked( ! empty( $value ), true, false ),
		esc_html( $label ),
		'' !== $desc ? '<small>' . esc_html( $desc ) . '</small>' : ''
	);
};

/**
 * One additional connection (also used for the hidden "add" template).
 */
$rm_render_connection = static function ( $id, $conn, $saved ) {
	$rm_conn   = $conn;
	$rm_saved  = $saved;
	$rm_prefix = 'rok_mail[connections][' . $id . ']';
	$rm_pid    = 'rm-' . $id . '-';
	$rm_lock   = '';
	?>
	<div class="rm-repeat-item" data-rm-item>
		<div class="rm-repeat-head">
			<input type="text" class="regular-text" name="<?php echo esc_attr( $rm_prefix ); ?>[name]" value="<?php echo esc_attr( isset( $conn['name'] ) ? $conn['name'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Connection name, e.g. Marketing emails', 'rok-mail' ); ?>" maxlength="60">
			<button type="button" class="button rm-btn-danger" data-rm-remove><?php esc_html_e( 'Remove', 'rok-mail' ); ?></button>
		</div>
		<?php include ROK_MAIL_PATH . 'admin/views/partial-connection.php'; ?>
	</div>
	<?php
};

$rm_field_labels = array(
	'subject'    => __( 'Subject', 'rok-mail' ),
	'to'         => __( 'Recipient (To)', 'rok-mail' ),
	'from_email' => __( 'From email', 'rok-mail' ),
	'from_name'  => __( 'From name', 'rok-mail' ),
	'body'       => __( 'Message body', 'rok-mail' ),
	'source'     => __( 'Sent by (plugin:slug)', 'rok-mail' ),
);
$rm_op_labels    = array(
	'contains'     => __( 'contains', 'rok-mail' ),
	'not_contains' => __( 'does not contain', 'rok-mail' ),
	'equals'       => __( 'equals', 'rok-mail' ),
	'not_equals'   => __( 'does not equal', 'rok-mail' ),
	'starts'       => __( 'starts with', 'rok-mail' ),
	'ends'         => __( 'ends with', 'rok-mail' ),
);

/**
 * One routing rule row (also used for the hidden "add" template).
 */
$rm_render_rule = static function ( $key, $rule ) use ( $rm_field_labels, $rm_op_labels, $choices ) {
	$cond = isset( $rule['conditions'][0] ) ? $rule['conditions'][0] : array(
		'field' => 'subject',
		'op'    => 'contains',
		'value' => '',
	);
	$name = 'rok_mail[routing][rules][' . $key . ']';
	?>
	<div class="rm-repeat-item rm-rule" data-rm-item>
		<span class="rm-rule-word"><?php esc_html_e( 'If', 'rok-mail' ); ?></span>
		<select name="<?php echo esc_attr( $name ); ?>[field]">
			<?php foreach ( $rm_field_labels as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $cond['field'], $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<select name="<?php echo esc_attr( $name ); ?>[op]">
			<?php foreach ( $rm_op_labels as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $cond['op'], $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="text" name="<?php echo esc_attr( $name ); ?>[value]" value="<?php echo esc_attr( $cond['value'] ); ?>" placeholder="<?php esc_attr_e( 'text to look for', 'rok-mail' ); ?>">
		<span class="rm-rule-word"><?php esc_html_e( 'send through', 'rok-mail' ); ?></span>
		<select name="<?php echo esc_attr( $name ); ?>[connection]">
			<?php foreach ( $choices as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( isset( $rule['connection'] ) ? $rule['connection'] : '', $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="button" class="button rm-btn-danger" data-rm-remove><?php esc_html_e( 'Remove', 'rok-mail' ); ?></button>
	</div>
	<?php
};
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rm-form" id="rm-settings-form" autocomplete="off">
	<input type="hidden" name="action" value="rok_mail_save_settings">
	<?php wp_nonce_field( 'rok_mail_save_settings' ); ?>
	<input type="hidden" name="rok_pane" id="rm-pane-field" value="general">
	<input type="hidden" name="rok_mail[connections_present]" value="1">
	<input type="hidden" name="rok_mail[routing_present]" value="1">
	<input type="hidden" name="rok_mail[alerts_present]" value="1">
	<input type="hidden" name="rok_mail[controls_present]" value="1">

	<nav class="rm-subtabs" aria-label="<?php esc_attr_e( 'Settings sections', 'rok-mail' ); ?>">
		<?php foreach ( $panes as $pane_id => $pane_label ) : ?>
			<button type="button" class="rm-subtab <?php echo 'general' === $pane_id ? 'is-active' : ''; ?>" data-rm-pane="<?php echo esc_attr( $pane_id ); ?>"><?php echo esc_html( $pane_label ); ?></button>
		<?php endforeach; ?>
	</nav>

	<!-- ============================================================ GENERAL -->
	<section class="rm-pane" data-rm-pane-id="general">
		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Sender identity', 'rok-mail' ); ?></h2></div>
			<div class="rm-row">
				<div class="rm-field">
					<label for="rm-from-email"><?php esc_html_e( 'From Email', 'rok-mail' ); ?></label>
					<?php Rok_Mail_Admin::input( 'general', 'from_email', 'rok_mail[general][from_email]', 'rm-from-email', $general['from_email'], 'email', 'placeholder="hello@yourdomain.com"' ); ?>
				</div>
				<div class="rm-field">
					<label for="rm-from-name"><?php esc_html_e( 'From Name', 'rok-mail' ); ?></label>
					<?php Rok_Mail_Admin::input( 'general', 'from_name', 'rok_mail[general][from_name]', 'rm-from-name', $general['from_name'], 'text', 'placeholder="' . esc_attr( get_bloginfo( 'name' ) ) . '"' ); ?>
				</div>
			</div>
			<?php $rm_check( 'rok_mail[general][force_from_email]', $general['force_from_email'], __( 'Force From Email', 'rok-mail' ), __( 'Use this address for every email, ignoring what other plugins set. The original address is kept as Reply-To.', 'rok-mail' ) ); ?>
			<?php $rm_check( 'rok_mail[general][force_from_name]', $general['force_from_name'], __( 'Force From Name', 'rok-mail' ), __( 'Use this name for every email, ignoring what other plugins set.', 'rok-mail' ) ); ?>
			<?php $rm_check( 'rok_mail[general][return_path]', $general['return_path'], __( 'Return Path', 'rok-mail' ), __( 'Send bounce messages to the From address (SMTP mailers). If unchecked, bounces may be lost.', 'rok-mail' ) ); ?>
		</div>

		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Mailer', 'rok-mail' ); ?></h2></div>
			<?php
			$rm_conn   = Rok_Mail_Settings::get( 'primary' );
			$rm_saved  = $all['primary'];
			$rm_prefix = 'rok_mail[primary]';
			$rm_pid    = 'rm-primary-';
			$rm_lock   = 'primary';
			include ROK_MAIL_PATH . 'admin/views/partial-connection.php';
			?>
		</div>

		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Backup connection', 'rok-mail' ); ?> <span class="rm-badge rm-badge-primary"><?php esc_html_e( 'Failover', 'rok-mail' ); ?></span></h2></div>
			<?php $rm_check( 'rok_mail[backup][enabled]', ! empty( $backup['enabled'] ), __( 'Enable failover', 'rok-mail' ), __( 'If the main mailer fails, the email is automatically sent through this connection so leads are not lost.', 'rok-mail' ) ); ?>
			<?php
			$rm_conn   = $backup;
			$rm_saved  = $all['backup'];
			$rm_prefix = 'rok_mail[backup]';
			$rm_pid    = 'rm-backup-';
			$rm_lock   = 'backup';
			include ROK_MAIL_PATH . 'admin/views/partial-connection.php';
			?>
		</div>
	</section>

	<!-- ============================================================ CONNECTIONS -->
	<section class="rm-pane" data-rm-pane-id="connections" hidden>
		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Additional connections', 'rok-mail' ); ?> <span class="rm-badge rm-badge-primary"><?php echo esc_html( sprintf( /* translators: %d: max connections */ __( 'up to %d', 'rok-mail' ), Rok_Mail_Settings::MAX_CONNECTIONS ) ); ?></span></h2></div>
			<p><?php esc_html_e( 'Add more providers and use them in Smart Routing rules, for example one provider for WooCommerce receipts and another for marketing mail. Save, then create the rules in the Smart Routing tab.', 'rok-mail' ); ?></p>
			<div id="rm-connection-list" class="rm-repeat-list">
				<?php
				foreach ( $extras as $rm_id => $rm_extra ) {
					$rm_render_connection( $rm_id, Rok_Mail_Settings::get_connection( $rm_id ), $rm_extra );
				}
				?>
			</div>
			<p><button type="button" class="button rm-btn-primary" data-rm-add="connection"><?php esc_html_e( '+ Add connection', 'rok-mail' ); ?></button></p>
			<template id="rm-tpl-connection">
				<?php
				$rm_render_connection(
					'__ID__',
					array_merge( Rok_Mail_Settings::connection_defaults(), array( 'name' => '' ) ),
					array()
				);
				?>
			</template>
		</div>

		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Google (Gmail API) credentials', 'rok-mail' ); ?>
				<span class="rm-badge <?php echo $g_connected ? 'rm-badge-success' : 'rm-badge-muted'; ?>"><?php echo $g_connected ? esc_html__( 'Connected', 'rok-mail' ) : esc_html__( 'Not connected', 'rok-mail' ); ?></span></h2></div>
			<ol class="rm-ol">
				<li><?php esc_html_e( 'In Google Cloud Console create a project and enable the Gmail API.', 'rok-mail' ); ?></li>
				<li><?php esc_html_e( 'Create OAuth credentials of type "Web application" and add the redirect URI below.', 'rok-mail' ); ?></li>
				<li><?php esc_html_e( 'Paste the Client ID and Secret, save, then click Connect with Google.', 'rok-mail' ); ?></li>
			</ol>
			<div class="rm-field">
				<label for="rm-redirect"><?php esc_html_e( 'Authorized redirect URI', 'rok-mail' ); ?></label>
				<div class="rm-copy">
					<input type="text" id="rm-redirect" class="large-text" readonly value="<?php echo esc_attr( Rok_Mail_Google::redirect_uri() ); ?>">
					<button type="button" class="button" data-rm-copy="#rm-redirect"><?php esc_html_e( 'Copy', 'rok-mail' ); ?></button>
				</div>
			</div>
			<div class="rm-row">
				<div class="rm-field">
					<label for="rm-g-id"><?php esc_html_e( 'Client ID', 'rok-mail' ); ?></label>
					<?php Rok_Mail_Admin::input( 'google', 'client_id', 'rok_mail[google][client_id]', 'rm-g-id', $google['client_id'], 'text', 'autocomplete="off"' ); ?>
				</div>
				<div class="rm-field">
					<label for="rm-g-secret"><?php esc_html_e( 'Client Secret', 'rok-mail' ); ?></label>
					<?php Rok_Mail_Admin::secret_input( 'google', 'client_secret', 'rok_mail[google][client_secret]', 'rm-g-secret' ); ?>
				</div>
			</div>
			<p>
				<?php if ( Rok_Mail_Google::has_credentials() ) : ?>
					<a class="button rm-btn-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rok_mail_google_connect' ), 'rok_mail_google_connect' ) ); ?>"><?php echo $g_connected ? esc_html__( 'Reconnect with Google', 'rok-mail' ) : esc_html__( 'Connect with Google', 'rok-mail' ); ?></a>
					<?php if ( $g_connected && ! Rok_Mail_Settings::is_locked( 'google', 'refresh_token' ) ) : ?>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rok_mail_google_disconnect' ), 'rok_mail_google_disconnect' ) ); ?>"><?php esc_html_e( 'Disconnect', 'rok-mail' ); ?></a>
					<?php endif; ?>
				<?php else : ?>
					<span class="description"><?php esc_html_e( 'Save your Client ID and Secret first, then the Connect button appears.', 'rok-mail' ); ?></span>
				<?php endif; ?>
			</p>
			<p class="description"><?php esc_html_e( 'Gmail API sends as the authorised Google account. Your From Email must be that account or one of its verified "Send mail as" aliases.', 'rok-mail' ); ?></p>
		</div>

		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Microsoft 365 / Outlook credentials', 'rok-mail' ); ?>
				<span class="rm-badge <?php echo $ms_connected ? 'rm-badge-success' : 'rm-badge-muted'; ?>"><?php echo $ms_connected ? esc_html__( 'Connected', 'rok-mail' ) : esc_html__( 'Not connected', 'rok-mail' ); ?></span></h2></div>
			<ol class="rm-ol">
				<li><?php esc_html_e( 'In the Azure portal open App registrations → New registration (Web) and add the redirect URI below.', 'rok-mail' ); ?></li>
				<li><?php esc_html_e( 'Under API permissions add Microsoft Graph → Delegated → Mail.Send (and offline_access).', 'rok-mail' ); ?></li>
				<li><?php esc_html_e( 'Create a client secret, paste the Application (client) ID and the secret here, save, then click Connect with Microsoft.', 'rok-mail' ); ?></li>
			</ol>
			<div class="rm-field">
				<label for="rm-ms-redirect"><?php esc_html_e( 'Redirect URI', 'rok-mail' ); ?></label>
				<div class="rm-copy">
					<input type="text" id="rm-ms-redirect" class="large-text" readonly value="<?php echo esc_attr( Rok_Mail_Microsoft::redirect_uri() ); ?>">
					<button type="button" class="button" data-rm-copy="#rm-ms-redirect"><?php esc_html_e( 'Copy', 'rok-mail' ); ?></button>
				</div>
			</div>
			<div class="rm-row">
				<div class="rm-field">
					<label for="rm-ms-id"><?php esc_html_e( 'Application (client) ID', 'rok-mail' ); ?></label>
					<?php Rok_Mail_Admin::input( 'microsoft', 'client_id', 'rok_mail[microsoft][client_id]', 'rm-ms-id', $microsoft['client_id'], 'text', 'autocomplete="off"' ); ?>
				</div>
				<div class="rm-field">
					<label for="rm-ms-secret"><?php esc_html_e( 'Client Secret', 'rok-mail' ); ?></label>
					<?php Rok_Mail_Admin::secret_input( 'microsoft', 'client_secret', 'rok_mail[microsoft][client_secret]', 'rm-ms-secret' ); ?>
				</div>
				<div class="rm-field">
					<label for="rm-ms-tenant"><?php esc_html_e( 'Tenant', 'rok-mail' ); ?></label>
					<input type="text" id="rm-ms-tenant" name="rok_mail[microsoft][tenant]" value="<?php echo esc_attr( $microsoft['tenant'] ); ?>" class="regular-text" placeholder="common">
					<p class="description"><?php esc_html_e( '"common" works for work and personal accounts, or enter your tenant ID.', 'rok-mail' ); ?></p>
				</div>
			</div>
			<p>
				<?php if ( Rok_Mail_Microsoft::has_credentials() ) : ?>
					<a class="button rm-btn-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rok_mail_ms_connect' ), 'rok_mail_ms_connect' ) ); ?>"><?php echo $ms_connected ? esc_html__( 'Reconnect with Microsoft', 'rok-mail' ) : esc_html__( 'Connect with Microsoft', 'rok-mail' ); ?></a>
					<?php if ( $ms_connected && ! Rok_Mail_Settings::is_locked( 'microsoft', 'refresh_token' ) ) : ?>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rok_mail_ms_disconnect' ), 'rok_mail_ms_disconnect' ) ); ?>"><?php esc_html_e( 'Disconnect', 'rok-mail' ); ?></a>
					<?php endif; ?>
				<?php else : ?>
					<span class="description"><?php esc_html_e( 'Save your Client ID and Secret first, then the Connect button appears.', 'rok-mail' ); ?></span>
				<?php endif; ?>
			</p>
			<p class="description"><?php esc_html_e( 'Emails are sent as the Microsoft account that approved the connection, so use that address as From Email.', 'rok-mail' ); ?></p>
		</div>
	</section>

	<!-- ============================================================ EMAIL LOG -->
	<section class="rm-pane" data-rm-pane-id="log" hidden>
		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Email log', 'rok-mail' ); ?></h2></div>
			<?php $rm_check( 'rok_mail[general][enable_logging]', $general['enable_logging'], __( 'Log every sent and failed email', 'rok-mail' ), __( 'Needed for the Email Logs and Reports pages, resend, tracking and retry.', 'rok-mail' ) ); ?>
			<?php $rm_check( 'rok_mail[general][log_content]', $general['log_content'], __( 'Store the email content', 'rok-mail' ), __( 'Needed to view and resend emails. Turn off if emails contain sensitive data such as password-reset links.', 'rok-mail' ) ); ?>
			<?php $rm_check( 'rok_mail[general][save_attachments]', $general['save_attachments'], __( 'Save attachments', 'rok-mail' ), __( 'Keeps a protected copy of attachments (max 10 MB each) so resend and retry include the files. Uses disk space.', 'rok-mail' ) ); ?>
			<div class="rm-field">
				<label for="rm-retention"><?php esc_html_e( 'Auto-delete logs older than (days, 0 = keep forever)', 'rok-mail' ); ?></label>
				<input type="number" min="0" max="3650" id="rm-retention" name="rok_mail[general][log_retention_days]" value="<?php echo esc_attr( $general['log_retention_days'] ); ?>" class="small-text">
			</div>
		</div>

		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Open & click tracking', 'rok-mail' ); ?></h2></div>
			<?php $rm_check( 'rok_mail[general][track_opens]', $general['track_opens'], __( 'Track email opens', 'rok-mail' ), __( 'Adds an invisible 1x1 image to HTML emails.', 'rok-mail' ) ); ?>
			<?php $rm_check( 'rok_mail[general][track_clicks]', $general['track_clicks'], __( 'Track link clicks', 'rok-mail' ), __( 'Routes links in HTML emails through your site (signed and safe) to count clicks.', 'rok-mail' ) ); ?>
			<p class="description"><?php esc_html_e( 'Tracking needs logging to be on and only works for HTML emails. Depending on your country, you may need to tell recipients (privacy policy / consent).', 'rok-mail' ); ?></p>
		</div>

		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Resend failed emails', 'rok-mail' ); ?></h2></div>
			<?php $rm_check( 'rok_mail[general][auto_retry]', $general['auto_retry'], __( 'Automatically retry failed emails', 'rok-mail' ), __( 'Every 15 minutes Rok Mailer tries again for failed emails from the last 3 days (needs the content to be stored).', 'rok-mail' ) ); ?>
			<div class="rm-field">
				<label for="rm-retry-max"><?php esc_html_e( 'Maximum retries per email', 'rok-mail' ); ?></label>
				<input type="number" min="1" max="10" id="rm-retry-max" name="rok_mail[general][retry_max]" value="<?php echo esc_attr( $general['retry_max'] ); ?>" class="small-text">
			</div>
		</div>
	</section>

	<!-- ============================================================ SMART ROUTING -->
	<section class="rm-pane" data-rm-pane-id="routing" hidden>
		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Smart Routing', 'rok-mail' ); ?></h2></div>
			<?php $rm_check( 'rok_mail[routing][enabled]', $routing['enabled'], __( 'Enable Smart Routing', 'rok-mail' ), __( 'Rules are checked from top to bottom. The first rule that matches decides which connection sends the email. Emails that match no rule use your main mailer.', 'rok-mail' ) ); ?>
			<div id="rm-rule-list" class="rm-repeat-list">
				<?php
				foreach ( (array) $routing['rules'] as $rm_i => $rm_rule ) {
					$rm_render_rule( 'r' . (int) $rm_i, $rm_rule );
				}
				?>
			</div>
			<p><button type="button" class="button rm-btn-primary" data-rm-add="rule"><?php esc_html_e( '+ Add rule', 'rok-mail' ); ?></button></p>
			<template id="rm-tpl-rule">
				<?php $rm_render_rule( '__ID__', array() ); ?>
			</template>
			<p class="description"><?php esc_html_e( 'Tip: "Sent by" looks like plugin:woocommerce, plugin:elementor-pro or core. Add connections first (Connections tab) and save, then pick them here.', 'rok-mail' ); ?></p>
		</div>
	</section>

	<!-- ============================================================ ALERTS -->
	<section class="rm-pane" data-rm-pane-id="alerts" hidden>
		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Failure alerts', 'rok-mail' ); ?></h2></div>
			<?php $rm_check( 'rok_mail[alerts][on_fail]', $alerts['on_fail'], __( 'Alert me when an email fails to send', 'rok-mail' ), __( 'Sent to every channel below. To avoid floods, at most one alert goes out every 5 minutes. Save your settings before using "Send test".', 'rok-mail' ) ); ?>
		</div>

		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Email', 'rok-mail' ); ?></h2></div>
			<?php $rm_check( 'rok_mail[alerts][email_enabled]', $alerts['email_enabled'], __( 'Send alerts by email', 'rok-mail' ) ); ?>
			<div class="rm-field">
				<label for="rm-al-email"><?php esc_html_e( 'Send to (comma separated, up to 5)', 'rok-mail' ); ?></label>
				<input type="text" id="rm-al-email" class="regular-text" name="rok_mail[alerts][email_to]" value="<?php echo esc_attr( $alerts['email_to'] ); ?>" placeholder="you@example.com">
			</div>
			<p><button type="button" class="button" data-rm-alert-test="email"><?php esc_html_e( 'Send test', 'rok-mail' ); ?></button></p>
		</div>

		<?php
		$rm_webhooks = array(
			'slack'   => array( __( 'Slack', 'rok-mail' ), __( 'Incoming Webhook URL', 'rok-mail' ) ),
			'discord' => array( __( 'Discord', 'rok-mail' ), __( 'Webhook URL (Channel → Integrations → Webhooks)', 'rok-mail' ) ),
			'teams'   => array( __( 'Microsoft Teams', 'rok-mail' ), __( 'Incoming Webhook / Workflow URL', 'rok-mail' ) ),
			'webhook' => array( __( 'Custom webhook', 'rok-mail' ), __( 'URL that receives a JSON POST (event, site, subject, to, error …)', 'rok-mail' ) ),
		);
		foreach ( $rm_webhooks as $rm_ch => $rm_info ) :
			?>
			<div class="rm-card">
				<div class="rm-card-head"><h2><?php echo esc_html( $rm_info[0] ); ?></h2></div>
				<?php $rm_check( 'rok_mail[alerts][' . $rm_ch . '_enabled]', $alerts[ $rm_ch . '_enabled' ], sprintf( /* translators: %s: channel name */ __( 'Send alerts to %s', 'rok-mail' ), $rm_info[0] ) ); ?>
				<div class="rm-field">
					<label for="rm-al-<?php echo esc_attr( $rm_ch ); ?>"><?php echo esc_html( $rm_info[1] ); ?></label>
					<?php Rok_Mail_Admin::secret_input( 'alerts', $rm_ch . '_url', 'rok_mail[alerts][' . $rm_ch . '_url]', 'rm-al-' . $rm_ch ); ?>
				</div>
				<p><button type="button" class="button" data-rm-alert-test="<?php echo esc_attr( $rm_ch ); ?>"><?php esc_html_e( 'Send test', 'rok-mail' ); ?></button></p>
			</div>
		<?php endforeach; ?>

		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'SMS (Twilio)', 'rok-mail' ); ?></h2></div>
			<?php $rm_check( 'rok_mail[alerts][twilio_enabled]', $alerts['twilio_enabled'], __( 'Send alerts by SMS', 'rok-mail' ) ); ?>
			<div class="rm-row">
				<div class="rm-field">
					<label for="rm-al-tw-sid"><?php esc_html_e( 'Account SID', 'rok-mail' ); ?></label>
					<input type="text" id="rm-al-tw-sid" class="regular-text" name="rok_mail[alerts][twilio_sid]" value="<?php echo esc_attr( $alerts['twilio_sid'] ); ?>" autocomplete="off">
				</div>
				<div class="rm-field">
					<label for="rm-al-tw-token"><?php esc_html_e( 'Auth Token', 'rok-mail' ); ?></label>
					<?php Rok_Mail_Admin::secret_input( 'alerts', 'twilio_token', 'rok_mail[alerts][twilio_token]', 'rm-al-tw-token' ); ?>
				</div>
			</div>
			<div class="rm-row">
				<div class="rm-field">
					<label for="rm-al-tw-from"><?php esc_html_e( 'From number', 'rok-mail' ); ?></label>
					<input type="text" id="rm-al-tw-from" class="regular-text" name="rok_mail[alerts][twilio_from]" value="<?php echo esc_attr( $alerts['twilio_from'] ); ?>" placeholder="+15551234567">
				</div>
				<div class="rm-field">
					<label for="rm-al-tw-to"><?php esc_html_e( 'Send to number', 'rok-mail' ); ?></label>
					<input type="text" id="rm-al-tw-to" class="regular-text" name="rok_mail[alerts][twilio_to]" value="<?php echo esc_attr( $alerts['twilio_to'] ); ?>" placeholder="+8801700000000">
				</div>
			</div>
			<p><button type="button" class="button" data-rm-alert-test="twilio"><?php esc_html_e( 'Send test', 'rok-mail' ); ?></button></p>
		</div>
	</section>

	<!-- ============================================================ EMAIL CONTROLS -->
	<section class="rm-pane" data-rm-pane-id="controls" hidden>
		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Email controls', 'rok-mail' ); ?></h2></div>
			<p><?php esc_html_e( 'Switch off WordPress notification emails you do not need. Tick an item to STOP that email from being sent.', 'rok-mail' ); ?></p>
			<?php
			$rm_controls = array(
				'disable_new_user_admin'    => array( __( 'New user — notify the admin', 'rok-mail' ), __( 'Email sent to the site admin when someone registers.', 'rok-mail' ) ),
				'disable_new_user_user'     => array( __( 'New user — welcome email to the user', 'rok-mail' ), __( 'The "set your password" email a new user receives.', 'rok-mail' ) ),
				'disable_password_change'   => array( __( 'Password changed — notify the user', 'rok-mail' ), __( 'Email telling a user their password was changed.', 'rok-mail' ) ),
				'disable_email_change'      => array( __( 'Email address changed — notify the user', 'rok-mail' ), __( 'Email telling a user their email address was changed.', 'rok-mail' ) ),
				'disable_comment_author'    => array( __( 'New comment — notify the post author', 'rok-mail' ), __( 'Email to the author of a post when it gets a comment.', 'rok-mail' ) ),
				'disable_comment_moderator' => array( __( 'Comment awaiting moderation — notify the admin', 'rok-mail' ), __( 'Email asking you to approve a comment.', 'rok-mail' ) ),
				'disable_update_core'       => array( __( 'Automatic core updates — result emails', 'rok-mail' ), __( 'Emails about WordPress core automatic updates.', 'rok-mail' ) ),
				'disable_update_plugin'     => array( __( 'Automatic plugin updates — result emails', 'rok-mail' ), __( 'Emails about automatic plugin updates.', 'rok-mail' ) ),
				'disable_update_theme'      => array( __( 'Automatic theme updates — result emails', 'rok-mail' ), __( 'Emails about automatic theme updates.', 'rok-mail' ) ),
			);
			foreach ( $rm_controls as $rm_key => $rm_text ) {
				$rm_check( 'rok_mail[controls][' . $rm_key . ']', $controls[ $rm_key ], $rm_text[0], $rm_text[1] );
			}
			?>
		</div>
	</section>

	<!-- ============================================================ MISC -->
	<section class="rm-pane" data-rm-pane-id="misc" hidden>
		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Miscellaneous', 'rok-mail' ); ?></h2></div>
			<?php $rm_check( 'rok_mail[general][do_not_send]', $general['do_not_send'], __( 'Do not send (staging / testing mode)', 'rok-mail' ), __( 'Stops ALL emails from this site. Use it on staging or while building a site so clients never get test emails.', 'rok-mail' ) ); ?>
			<?php $rm_check( 'rok_mail[general][dashboard_widget]', $general['dashboard_widget'], __( 'Show the email widget on the WordPress dashboard', 'rok-mail' ) ); ?>
			<?php $rm_check( 'rok_mail[general][weekly_summary]', $general['weekly_summary'], __( 'Send a weekly email summary', 'rok-mail' ), __( 'A short report of sent, failed, opened and clicked emails.', 'rok-mail' ) ); ?>
			<div class="rm-field">
				<label for="rm-summary-to"><?php esc_html_e( 'Send the summary to', 'rok-mail' ); ?></label>
				<input type="email" id="rm-summary-to" class="regular-text" name="rok_mail[general][summary_to]" value="<?php echo esc_attr( $general['summary_to'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
			</div>
			<?php $rm_check( 'rok_mail[general][delete_data]', $general['delete_data'], __( 'Delete all settings and logs when the plugin is uninstalled', 'rok-mail' ) ); ?>
		</div>

		<div class="rm-card">
			<div class="rm-card-head"><h2><?php esc_html_e( 'Keep secrets out of the database (wp-config.php)', 'rok-mail' ); ?></h2></div>
			<p><?php esc_html_e( 'Passwords are stored encrypted, but you can also define them as constants. A constant always wins over the saved value and locks the field.', 'rok-mail' ); ?></p>
			<pre class="rm-code">define( 'ROK_MAIL_FROM_EMAIL',           'hello@yourdomain.com' );
define( 'ROK_MAIL_FROM_NAME',            'Your Company' );
// Main connection:
define( 'ROK_MAIL_SMTP_USER',            'you@yourdomain.com' );
define( 'ROK_MAIL_SMTP_PASS',            'your-app-password' );
define( 'ROK_MAIL_API_KEY',              'your-provider-api-key' );
define( 'ROK_MAIL_API_SECRET',           'secret (Mailjet, Amazon SES)' );
// Backup connection:
define( 'ROK_MAIL_BACKUP_SMTP_USER',     '…' );
define( 'ROK_MAIL_BACKUP_SMTP_PASS',     '…' );
define( 'ROK_MAIL_BACKUP_API_KEY',       '…' );
define( 'ROK_MAIL_BACKUP_API_SECRET',    '…' );
// OAuth apps:
define( 'ROK_MAIL_GOOGLE_CLIENT_ID',     '…apps.googleusercontent.com' );
define( 'ROK_MAIL_GOOGLE_CLIENT_SECRET', '…' );
define( 'ROK_MAIL_MS_CLIENT_ID',         '…' );
define( 'ROK_MAIL_MS_CLIENT_SECRET',     '…' );</pre>
		</div>
	</section>

	<p class="submit rm-save-bar"><button type="submit" class="button button-primary rm-btn-primary rm-btn-lg"><?php esc_html_e( 'Save settings', 'rok-mail' ); ?></button></p>
</form>
