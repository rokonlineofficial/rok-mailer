<?php
/**
 * Admin UI: menu, assets, form handlers and AJAX endpoints.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Admin {

	const SLUG = 'rok-mail';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_widget' ) );
		add_action( 'admin_init', array( 'Rok_Mail_Cron', 'sync' ) );
		add_filter( 'plugin_action_links_' . ROK_MAIL_BASENAME, array( $this, 'action_links' ) );

		$posts = array(
			'rok_mail_save_settings'     => 'handle_save_settings',
			'rok_mail_google_connect'    => 'handle_google_connect',
			'rok_mail_google_callback'   => 'handle_google_callback',
			'rok_mail_google_disconnect' => 'handle_google_disconnect',
			'rok_mail_ms_connect'        => 'handle_ms_connect',
			'rok_mail_ms_callback'       => 'handle_ms_callback',
			'rok_mail_ms_disconnect'     => 'handle_ms_disconnect',
			'rok_mail_export_logs'       => 'handle_export_logs',
			'rok_mail_clear_logs'        => 'handle_clear_logs',
			'rok_mail_delete_logs'       => 'handle_delete_logs',
			'rok_mail_bulk_logs'         => 'handle_bulk_logs',
			'rok_mail_retry_failed'      => 'handle_retry_failed',
			'rok_mail_log_eml'           => 'handle_log_eml',
			'rok_mail_export_settings'   => 'handle_export_settings',
			'rok_mail_import_settings'   => 'handle_import_settings',
		);
		foreach ( $posts as $action => $method ) {
			add_action( 'admin_post_' . $action, array( $this, $method ) );
		}

		$ajax = array(
			'rok_mail_send_test'  => 'ajax_send_test',
			'rok_mail_log_view'   => 'ajax_log_view',
			'rok_mail_log_resend' => 'ajax_log_resend',
			'rok_mail_dns_check'  => 'ajax_dns_check',
			'rok_mail_alert_test' => 'ajax_alert_test',
		);
		foreach ( $ajax as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( $this, $method ) );
		}
	}

	/* ------------------------------------------------------------------ menu / assets */

	public static function tabs() {
		return array(
			'dashboard'      => __( 'Dashboard', 'rok-mail' ),
			'settings'       => __( 'Settings', 'rok-mail' ),
			'test'           => __( 'Email Test', 'rok-mail' ),
			'logs'           => __( 'Email Logs', 'rok-mail' ),
			'reports'        => __( 'Email Reports', 'rok-mail' ),
			'deliverability' => __( 'Deliverability', 'rok-mail' ),
			'tools'          => __( 'Tools', 'rok-mail' ),
		);
	}

	/**
	 * Menu slug of a tab (the dashboard owns the top-level slug).
	 */
	public static function page_slug( $tab ) {
		return 'dashboard' === $tab ? self::SLUG : self::SLUG . '-' . $tab;
	}

	public static function tab_from_page( $page ) {
		if ( self::SLUG === $page ) {
			return 'dashboard';
		}
		$tab  = preg_replace( '/^' . preg_quote( self::SLUG . '-', '/' ) . '/', '', (string) $page );
		$tabs = self::tabs();
		return isset( $tabs[ $tab ] ) ? $tab : 'dashboard';
	}

	public static function url( $tab = 'dashboard', $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::page_slug( $tab ) ), $args ), admin_url( 'admin.php' ) );
	}

	public function register_menu() {
		add_menu_page(
			__( 'Rok Mailer', 'rok-mail' ),
			__( 'Rok Mailer', 'rok-mail' ),
			Rok_Mail_Config::CAPABILITY,
			self::SLUG,
			array( $this, 'render_page' ),
			'dashicons-email-alt',
			76
		);
		foreach ( self::tabs() as $tab => $label ) {
			add_submenu_page(
				self::SLUG,
				/* translators: %s: page name */
				sprintf( __( 'Rok Mailer — %s', 'rok-mail' ), $label ),
				$label,
				Rok_Mail_Config::CAPABILITY,
				self::page_slug( $tab ),
				array( $this, 'render_page' )
			);
		}
	}

	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'rok-mail' ) . '</a>' );
		return $links;
	}

	private static function is_plugin_screen() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return 0 === strpos( $page, self::SLUG );
	}

	public function enqueue( $hook ) {
		if ( ! self::is_plugin_screen() ) {
			return;
		}
		wp_enqueue_style( 'rok-mail-admin', ROK_MAIL_URL . 'assets/css/rok-mail-admin.css', array(), ROK_MAIL_VERSION . '.' . (int) @filemtime( ROK_MAIL_PATH . 'assets/css/rok-mail-admin.css' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- file time busts browser/CDN caches.
		wp_add_inline_style( 'rok-mail-admin', Rok_Mail_Config::root_css() ); // Palette from the single PHP source.

		wp_enqueue_script( 'rok-mail-admin', ROK_MAIL_URL . 'assets/js/rok-mail-admin.js', array(), ROK_MAIL_VERSION . '.' . (int) @filemtime( ROK_MAIL_PATH . 'assets/js/rok-mail-admin.js' ), true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		wp_localize_script(
			'rok-mail-admin',
			'rokMail',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'rok_mail_admin' ),
				'i18n'    => array(
					'sending'        => __( 'Sending…', 'rok-mail' ),
					'working'        => __( 'Working…', 'rok-mail' ),
					'copied'         => __( 'Copied!', 'rok-mail' ),
					'error'          => __( 'Something went wrong. Please try again.', 'rok-mail' ),
					'confirmResend'  => __( 'Resend this email now?', 'rok-mail' ),
					'resent'         => __( 'Email resent successfully.', 'rok-mail' ),
					'found'          => __( 'Found', 'rok-mail' ),
					'missing'        => __( 'Not found', 'rok-mail' ),
					'checking'       => __( 'Checking DNS…', 'rok-mail' ),
					'alertSent'      => __( 'Test alert sent.', 'rok-mail' ),
					'selectLogs'     => __( 'Select at least one email first.', 'rok-mail' ),
					'confirmBulk'    => __( 'Apply this action to the selected emails?', 'rok-mail' ),
					'labelDate'      => __( 'Date', 'rok-mail' ),
					'labelTo'        => __( 'To', 'rok-mail' ),
					'labelSubject'   => __( 'Subject', 'rok-mail' ),
					'labelMailer'    => __( 'Mailer', 'rok-mail' ),
					'labelSource'    => __( 'Sent by', 'rok-mail' ),
					'labelStatus'    => __( 'Status', 'rok-mail' ),
					'labelTracking'  => __( 'Tracking', 'rok-mail' ),
					'labelFiles'     => __( 'Attachments', 'rok-mail' ),
					'labelError'     => __( 'Error', 'rok-mail' ),
					'labelHeaders'   => __( 'Headers', 'rok-mail' ),
					'opens'          => __( 'opens', 'rok-mail' ),
					'clicks'         => __( 'clicks', 'rok-mail' ),
					'notStored'      => __( 'not stored', 'rok-mail' ),
					'noContent'      => __( '(content was not stored)', 'rok-mail' ),
					'removeRow'      => __( 'Remove', 'rok-mail' ),
				),
			)
		);
	}

	public function render_page() {
		if ( ! current_user_can( Rok_Mail_Config::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'rok-mail' ), '', array( 'response' => 403 ) );
		}
		$tabs = self::tabs();
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : self::SLUG; // phpcs:ignore WordPress.Security.NonceVerification
		$tab  = self::tab_from_page( $page );
		include ROK_MAIL_PATH . 'admin/views/partial-header.php';
		include ROK_MAIL_PATH . 'admin/views/tab-' . $tab . '.php';
		echo '</div>'; // .rm-wrap
	}

	/* ------------------------------------------------------------------ notices + dashboard widget */

	public function notices() {
		if ( ! current_user_can( Rok_Mail_Config::CAPABILITY ) ) {
			return;
		}
		$broken = Rok_Mail_Settings::broken_secrets();
		if ( $broken ) {
			printf(
				'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
				esc_html__( 'Rok Mailer:', 'rok-mail' ),
				esc_html__( 'Saved passwords / API keys can no longer be read (the WordPress security keys in wp-config.php changed, e.g. after a migration). Email is being sent with the default WordPress mailer until you re-enter them.', 'rok-mail' ),
				esc_url( self::url( 'settings' ) ),
				esc_html__( 'Open settings', 'rok-mail' )
			);
		}
		$g = Rok_Mail_Settings::get( 'general' );
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! empty( $g['do_not_send'] ) && ( self::is_plugin_screen() || ( $screen && 'dashboard' === $screen->base ) ) ) {
			printf(
				'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
				esc_html__( 'Rok Mailer:', 'rok-mail' ),
				esc_html__( '"Do not send" mode is ON — no email leaves this site.', 'rok-mail' ),
				esc_url( self::url( 'settings' ) . '#misc' ),
				esc_html__( 'Turn it off', 'rok-mail' )
			);
		}
	}

	public function register_widget() {
		$g = Rok_Mail_Settings::get( 'general' );
		if ( empty( $g['dashboard_widget'] ) || ! current_user_can( Rok_Mail_Config::CAPABILITY ) ) {
			return;
		}
		wp_add_dashboard_widget( 'rok_mail_dashboard_widget', __( 'Rok Mailer — email delivery', 'rok-mail' ), array( $this, 'render_widget' ) );
	}

	public function render_widget() {
		$r      = Rok_Mail_Logger::report( 7 );
		$primary   = Rok_Mail_Config::color( 'primary' );
		$secondary = Rok_Mail_Config::color( 'secondary' );
		$danger = Rok_Mail_Config::color( 'danger' );
		$muted  = Rok_Mail_Config::color( 'text_muted' );
		$max    = 1;
		foreach ( $r['daily'] as $day ) {
			$max = max( $max, $day['sent'] + $day['failed'] );
		}
		echo '<div style="display:flex;gap:18px;margin-bottom:12px;">';
		printf( '<div><div style="font-size:24px;font-weight:600;color:%1$s;">%2$d</div><div style="color:%3$s;">%4$s</div></div>', esc_attr( $secondary ), (int) $r['sent'], esc_attr( $muted ), esc_html__( 'sent (7 days)', 'rok-mail' ) );
		printf( '<div><div style="font-size:24px;font-weight:600;color:%1$s;">%2$d</div><div style="color:%3$s;">%4$s</div></div>', esc_attr( $r['failed'] ? $danger : $muted ), (int) $r['failed'], esc_attr( $muted ), esc_html__( 'failed', 'rok-mail' ) );
		echo '</div>';
		echo '<div style="display:flex;align-items:flex-end;gap:4px;height:60px;">';
		foreach ( $r['daily'] as $date => $day ) {
			$h = (int) round( ( ( $day['sent'] + $day['failed'] ) / $max ) * 56 );
			printf(
				'<div title="%1$s: %2$d" style="flex:1;height:%3$dpx;min-height:2px;background:%4$s;border-radius:3px 3px 0 0;"></div>',
				esc_attr( $date ),
				(int) ( $day['sent'] + $day['failed'] ),
				(int) $h,
				esc_attr( $day['failed'] ? $danger : $primary )
			);
		}
		echo '</div>';
		printf( '<p style="margin:12px 0 0;"><a href="%1$s">%2$s</a> · <a href="%3$s">%4$s</a></p>', esc_url( self::url( 'reports' ) ), esc_html__( 'Full report', 'rok-mail' ), esc_url( self::url( 'logs' ) ), esc_html__( 'Email logs', 'rok-mail' ) );
	}

	/* ------------------------------------------------------------------ flash notices */

	public static function flash( $type, $message ) {
		set_transient( 'rok_mail_flash_' . get_current_user_id(), array( $type, $message ), 120 );
	}

	public static function render_flash() {
		$key   = 'rok_mail_flash_' . get_current_user_id();
		$flash = get_transient( $key );
		if ( $flash ) {
			delete_transient( $key );
			printf( '<div class="rm-notice rm-notice-%1$s"><p>%2$s</p></div>', esc_attr( $flash[0] ), esc_html( $flash[1] ) );
		}
	}

	/* ------------------------------------------------------------------ view helpers */

	/**
	 * Human label for a log "source" value.
	 */
	public static function source_label( $source ) {
		$source = (string) $source;
		if ( '' === $source ) {
			return '—';
		}
		if ( 'core' === $source ) {
			return __( 'WordPress core', 'rok-mail' );
		}
		$parts = explode( ':', $source, 2 );
		if ( 2 === count( $parts ) ) {
			$types = array(
				'plugin'    => __( 'Plugin', 'rok-mail' ),
				'mu-plugin' => __( 'MU plugin', 'rok-mail' ),
				'theme'     => __( 'Theme', 'rok-mail' ),
			);
			return ( isset( $types[ $parts[0] ] ) ? $types[ $parts[0] ] : $parts[0] ) . ': ' . $parts[1];
		}
		return $source;
	}

	/**
	 * Short setup help for each mailer (shown under the logo cards).
	 */
	public static function mailer_help( $mailer ) {
		$help = array(
			'sendlayer'     => __( 'Create an API key in SendLayer → Settings → API Keys. Verify your domain (SPF/DKIM) in SendLayer first.', 'rok-mail' ),
			'smtpcom'       => __( 'Paste the API key from your SMTP.com dashboard and the name of your Sender (channel) in the account.', 'rok-mail' ),
			'brevo'         => __( 'Brevo → SMTP & API → API Keys. Works even when your host blocks SMTP ports. The From Email must be a verified sender in Brevo.', 'rok-mail' ),
			'amazonses'     => __( 'Create an IAM user allowed to send mail with SES and paste its Access Key ID and Secret. Choose the region where your domain is verified. New SES accounts start in sandbox mode.', 'rok-mail' ),
			'elasticemail'  => __( 'Elastic Email → Settings → Manage API Keys. Create a key with the "Send Email" permission.', 'rok-mail' ),
			'mailgun'       => __( 'Use your Private API key and the sending domain verified in Mailgun. Choose EU only if the domain was created in Mailgun\'s EU region.', 'rok-mail' ),
			'mailjet'       => __( 'Mailjet → Account → REST API: copy the API Key and Secret Key. Validate your sender address or domain first.', 'rok-mail' ),
			'mailersend'    => __( 'MailerSend → Domains → create an API token with email access. Verify your domain first.', 'rok-mail' ),
			'mandrill'      => __( 'Mandrill (Mailchimp Transactional) → Settings → API Keys. Needs a Mailchimp Transactional plan.', 'rok-mail' ),
			'postmark'      => __( 'Use the Server API Token (Servers → API Tokens). The From address needs a verified Sender Signature or domain.', 'rok-mail' ),
			'resend'        => __( 'Resend → API Keys. The domain of your From Email must be verified in Resend.', 'rok-mail' ),
			'sendgrid'      => __( 'SendGrid → Settings → API Keys with "Mail Send" permission. Authenticate your domain or a single sender.', 'rok-mail' ),
			'smtp2go'       => __( 'SMTP2GO → Settings → API Keys. Verify your sender domain or address.', 'rok-mail' ),
			'sparkpost'     => __( 'SparkPost → API Keys (Transmissions read/write). Choose EU if your account is on the EU service. Verify your sending domain.', 'rok-mail' ),
			'zoho'          => __( 'Use your Zoho mailbox address and an Application-Specific Password (Zoho Accounts → Security). For EU or India accounts choose "Other SMTP" with smtp.zoho.eu / smtp.zoho.in.', 'rok-mail' ),
			'outlook'       => __( 'Microsoft 365 SMTP needs SMTP AUTH enabled for the mailbox, and Microsoft is phasing out basic authentication. Prefer the Microsoft 365 / Outlook (OAuth) card if you can.', 'rok-mail' ),
			'gmail_smtp'    => __( 'Turn on 2-Step Verification and create an App Password at myaccount.google.com/apppasswords. Use that 16-character password here.', 'rok-mail' ),
			'custom'        => __( 'Works with cPanel / webmail / domain mail and any SMTP provider. Port 587 normally uses TLS, port 465 uses SSL.', 'rok-mail' ),
			'google_api'    => __( 'Sends through the Gmail API over HTTPS (works when SMTP ports are blocked). Set up your Google OAuth credentials in Settings → Connections.', 'rok-mail' ),
			'microsoft_api' => __( 'Sends through Microsoft Graph over HTTPS. Set up your Microsoft app credentials in Settings → Connections.', 'rok-mail' ),
		);
		return isset( $help[ $mailer ] ) ? $help[ $mailer ] : '';
	}

	/**
	 * Text-like input that respects wp-config.php constants.
	 */
	public static function input( $section, $field, $name, $id, $value, $type = 'text', $attrs = '' ) {
		if ( '' !== $section && Rok_Mail_Settings::is_locked( $section, $field ) ) {
			printf(
				'<input type="%1$s" class="regular-text" value="%2$s" disabled data-rm-locked="1"> <p class="description">%3$s</p>',
				esc_attr( $type ),
				esc_attr( 'password' === $type ? '••••••••' : $value ),
				wp_kses(
					sprintf(
						/* translators: %s: constant name */
						__( 'Defined in wp-config.php as %s', 'rok-mail' ),
						'<code>' . esc_html( Rok_Mail_Settings::constant_name( $section, $field ) ) . '</code>'
					),
					array( 'code' => array() )
				)
			);
			return;
		}
		printf(
			'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text" %5$s>',
			esc_attr( $type ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $value ),
			$attrs // phpcs:ignore WordPress.Security.EscapeOutput -- static attribute strings only.
		);
	}

	/**
	 * Masked secret input (never prints the stored secret).
	 *
	 * @param bool|null $has Whether a secret is already stored (null = look it up in $section).
	 */
	public static function secret_input( $section, $field, $name, $id, $has = null ) {
		if ( '' !== $section && Rok_Mail_Settings::is_locked( $section, $field ) ) {
			self::input( $section, $field, $name, $id, '', 'password' );
			return;
		}
		if ( null === $has ) {
			$has = Rok_Mail_Settings::has_secret( $section, $field );
		}
		printf(
			'<input type="password" id="%1$s" name="%2$s" value="" class="regular-text" autocomplete="new-password" placeholder="%3$s">',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $has ? __( '•••••••• saved — leave blank to keep', 'rok-mail' ) : '' )
		);
	}

	/* ------------------------------------------------------------------ guards */

	private function authorize_post( $nonce_action ) {
		if ( ! current_user_can( Rok_Mail_Config::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'rok-mail' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce_action );
	}

	private function authorize_ajax() {
		check_ajax_referer( 'rok_mail_admin', 'nonce' );
		if ( ! current_user_can( Rok_Mail_Config::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'rok-mail' ) ), 403 );
		}
	}

	private function redirect( $tab, $args = array(), $fragment = '' ) {
		wp_safe_redirect( self::url( $tab, $args ) . ( '' !== $fragment ? '#' . $fragment : '' ) );
		exit;
	}

	/* ------------------------------------------------------------------ settings */

	public function handle_save_settings() {
		$this->authorize_post( 'rok_mail_save_settings' );

		$raw = isset( $_POST['rok_mail'] ) ? wp_unslash( $_POST['rok_mail'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised field-by-field in Rok_Mail_Settings::sanitize().
		Rok_Mail_Settings::save( Rok_Mail_Settings::sanitize( $raw ) );
		Rok_Mail_Cron::sync();

		$pane = isset( $_POST['rok_pane'] ) ? sanitize_key( wp_unslash( $_POST['rok_pane'] ) ) : '';
		self::flash( 'success', __( 'Settings saved.', 'rok-mail' ) );
		$this->redirect( 'settings', array(), $pane );
	}

	/* ------------------------------------------------------------------ OAuth (Google + Microsoft) */

	public function handle_google_connect() {
		$this->authorize_post( 'rok_mail_google_connect' );
		if ( ! Rok_Mail_Google::has_credentials() ) {
			self::flash( 'error', __( 'Save your Google Client ID and Client Secret first.', 'rok-mail' ) );
			$this->redirect( 'settings', array(), 'connections' );
		}
		wp_redirect( Rok_Mail_Google::auth_url() ); // phpcs:ignore WordPress.Security.SafeRedirect -- external Google consent URL.
		exit;
	}

	public function handle_google_callback() {
		$this->oauth_callback( 'google' );
	}

	public function handle_google_disconnect() {
		$this->authorize_post( 'rok_mail_google_disconnect' );
		Rok_Mail_Google::disconnect();
		self::flash( 'success', __( 'Google account disconnected.', 'rok-mail' ) );
		$this->redirect( 'settings', array(), 'connections' );
	}

	public function handle_ms_connect() {
		$this->authorize_post( 'rok_mail_ms_connect' );
		if ( ! Rok_Mail_Microsoft::has_credentials() ) {
			self::flash( 'error', __( 'Save your Microsoft Application (client) ID and Client Secret first.', 'rok-mail' ) );
			$this->redirect( 'settings', array(), 'connections' );
		}
		wp_redirect( Rok_Mail_Microsoft::auth_url() ); // phpcs:ignore WordPress.Security.SafeRedirect -- external Microsoft consent URL.
		exit;
	}

	public function handle_ms_callback() {
		$this->oauth_callback( 'microsoft' );
	}

	public function handle_ms_disconnect() {
		$this->authorize_post( 'rok_mail_ms_disconnect' );
		Rok_Mail_Microsoft::disconnect();
		self::flash( 'success', __( 'Microsoft account disconnected.', 'rok-mail' ) );
		$this->redirect( 'settings', array(), 'connections' );
	}

	/**
	 * Shared OAuth redirect handler.
	 *
	 * @param string $provider google|microsoft.
	 */
	private function oauth_callback( $provider ) {
		if ( ! current_user_can( Rok_Mail_Config::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'rok-mail' ), '', array( 'response' => 403 ) );
		}
		$name = 'google' === $provider ? 'Google' : 'Microsoft';
		// The one-time "state" token below is this request's CSRF protection (the provider redirects here, so a WP nonce is not possible).
		$state_key = 'google' === $provider ? 'rok_mail_oauth_state_' . get_current_user_id() : 'rok_mail_ms_state_' . get_current_user_id();
		$saved     = get_transient( $state_key );
		delete_transient( $state_key );
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

		if ( ! $saved || ! hash_equals( (string) $saved, $state ) ) {
			/* translators: %s: provider name */
			self::flash( 'error', sprintf( __( '%s authorisation failed: invalid or expired state. Please try again.', 'rok-mail' ), $name ) );
			$this->redirect( 'settings', array(), 'connections' );
		}
		if ( isset( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			/* translators: 1: provider name, 2: error code */
			self::flash( 'error', sprintf( __( '%1$s returned an error: %2$s', 'rok-mail' ), $name, sanitize_text_field( wp_unslash( $_GET['error'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
			$this->redirect( 'settings', array(), 'connections' );
		}
		$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $code ) {
			/* translators: %s: provider name */
			self::flash( 'error', sprintf( __( '%s did not return an authorisation code.', 'rok-mail' ), $name ) );
			$this->redirect( 'settings', array(), 'connections' );
		}

		$result = 'google' === $provider ? Rok_Mail_Google::exchange_code( $code ) : Rok_Mail_Microsoft::exchange_code( $code );
		if ( is_wp_error( $result ) ) {
			self::flash( 'error', $result->get_error_message() );
		} else {
			/* translators: %s: provider name */
			self::flash( 'success', sprintf( __( '%s account connected. Choose its logo as your mailer and send a test email.', 'rok-mail' ), $name ) );
		}
		$this->redirect( 'settings', array(), 'connections' );
	}

	/* ------------------------------------------------------------------ logs / tools */

	public function handle_export_logs() {
		$this->authorize_post( 'rok_mail_export_logs' );

		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- verified above.

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="rok-mailer-logs-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- UTF-8 BOM for Excel.
		fputcsv( $out, array( 'Date', 'To', 'Subject', 'Mailer', 'Sent by', 'Status', 'Opens', 'Clicks', 'Error' ), ',', '"', '\\' ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		$offset = 0;
		do {
			$rows = Rok_Mail_Logger::export_batch( $status, $offset );
			foreach ( $rows as $row ) {
				fputcsv( $out, array_map( array( $this, 'csv_safe' ), array_values( $row ) ), ',', '"', '\\' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
			$offset += 500;
		} while ( count( $rows ) === 500 );

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/**
	 * Neutralise spreadsheet formula injection.
	 */
	private function csv_safe( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}
		return $value;
	}

	public function handle_clear_logs() {
		$this->authorize_post( 'rok_mail_clear_logs' );
		Rok_Mail_Logger::clear();
		self::flash( 'success', __( 'All email logs were deleted.', 'rok-mail' ) );
		$this->redirect( 'tools' );
	}

	public function handle_delete_logs() {
		$this->authorize_post( 'rok_mail_delete_logs' );
		$ids   = isset( $_POST['log_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['log_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$count = Rok_Mail_Logger::delete( $ids );
		/* translators: %d: number of deleted log entries */
		self::flash( 'success', sprintf( _n( '%d log entry deleted.', '%d log entries deleted.', $count, 'rok-mail' ), $count ) );
		$this->redirect( 'logs' );
	}

	/**
	 * Bulk action on the log list: delete or resend.
	 */
	public function handle_bulk_logs() {
		$this->authorize_post( 'rok_mail_bulk_logs' );
		$ids  = isset( $_POST['log_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['log_ids'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$bulk = isset( $_POST['rok_bulk'] ) ? sanitize_key( wp_unslash( $_POST['rok_bulk'] ) ) : '';
		$ids  = array_slice( array_filter( $ids ), 0, 25 );

		if ( ! $ids ) {
			self::flash( 'error', __( 'Select at least one email first.', 'rok-mail' ) );
			$this->redirect( 'logs' );
		}

		if ( 'delete' === $bulk ) {
			$count = Rok_Mail_Logger::delete( $ids );
			/* translators: %d: number of deleted log entries */
			self::flash( 'success', sprintf( _n( '%d log entry deleted.', '%d log entries deleted.', $count, 'rok-mail' ), $count ) );
			$this->redirect( 'logs' );
		}

		if ( 'resend' === $bulk ) {
			list( $ok, $failed ) = $this->resend_many( $ids );
			/* translators: 1: number resent, 2: number failed */
			self::flash( $failed ? 'error' : 'success', sprintf( __( 'Resent %1$d email(s); %2$d could not be resent.', 'rok-mail' ), $ok, $failed ) );
			$this->redirect( 'logs' );
		}

		$this->redirect( 'logs' );
	}

	/**
	 * Resend the newest failed emails in one go.
	 */
	public function handle_retry_failed() {
		$this->authorize_post( 'rok_mail_retry_failed' );
		$ids = array();
		foreach ( Rok_Mail_Logger::failed_rows( 25 ) as $row ) {
			$ids[] = (int) $row->id;
		}
		if ( ! $ids ) {
			self::flash( 'success', __( 'There are no failed emails to resend.', 'rok-mail' ) );
			$this->redirect( 'logs' );
		}
		list( $ok, $failed, $skipped ) = $this->resend_many( $ids, true, true );
		/* translators: 1: resent count, 2: failed count, 3: skipped count */
		self::flash( $failed ? 'error' : 'success', sprintf( __( 'Resent %1$d failed email(s); %2$d still failing; %3$d skipped (attachments were not stored).', 'rok-mail' ), $ok, $failed, $skipped ) );
		$this->redirect( 'logs' );
	}

	/**
	 * @return int[] Resent, failed, skipped.
	 */
	private function resend_many( $ids, $reuse = false, $skip_unsaved = false ) {
		$ok      = 0;
		$failed  = 0;
		$skipped = 0;
		foreach ( $ids as $id ) {
			$row = Rok_Mail_Logger::get( $id );
			if ( ! $row ) {
				continue;
			}
			if ( $skip_unsaved && $row->attachments && Rok_Mail_Attachments::has_unsaved( $row->attachments ) ) {
				++$skipped;
				continue;
			}
			if ( true === Rok_Mail_Mailer::resend( $row, $reuse ) ) {
				++$ok;
			} else {
				++$failed;
			}
		}
		return array( $ok, $failed, $skipped );
	}

	/**
	 * Download one logged email as an .eml file.
	 */
	public function handle_log_eml() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! current_user_can( Rok_Mail_Config::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'rok-mail' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'rok_mail_eml_' . $id );
		$row = Rok_Mail_Logger::get( $id );
		if ( ! $row ) {
			wp_die( esc_html__( 'Log entry not found.', 'rok-mail' ) );
		}

		$is_html = false !== stripos( (string) $row->headers, 'text/html' );
		$lines   = array(
			'Date: ' . gmdate( 'r', strtotime( $row->created_at ) ),
			'To: ' . $row->to_email,
			'Subject: =?UTF-8?B?' . base64_encode( (string) $row->subject ) . '?=', // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			'MIME-Version: 1.0',
			'Content-Type: ' . ( $is_html ? 'text/html' : 'text/plain' ) . '; charset=UTF-8',
		);
		foreach ( explode( "\n", (string) $row->headers ) as $header ) {
			$header = trim( $header );
			if ( '' !== $header && 0 !== stripos( $header, 'content-type:' ) && ! preg_match( '/[\r\n]/', $header ) ) {
				$lines[] = $header;
			}
		}
		$eml = implode( "\r\n", $lines ) . "\r\n\r\n" . (string) $row->message;

		nocache_headers();
		header( 'Content-Type: message/rfc822' );
		header( 'Content-Disposition: attachment; filename="email-' . (int) $row->id . '.eml"' );
		echo $eml; // phpcs:ignore WordPress.Security.EscapeOutput -- raw file download.
		exit;
	}

	/* ------------------------------------------------------------------ settings import / export */

	public function handle_export_settings() {
		$this->authorize_post( 'rok_mail_export_settings' );
		$payload = array(
			'plugin'   => 'rok-mailer',
			'version'  => ROK_MAIL_VERSION,
			'exported' => gmdate( 'c' ),
			'note'     => 'Passwords, API keys and tokens are NOT included. Re-enter them after importing.',
			'settings' => Rok_Mail_Settings::export(),
		);
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="rok-mailer-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON download.
		exit;
	}

	public function handle_import_settings() {
		$this->authorize_post( 'rok_mail_import_settings' );

		$file = isset( $_FILES['rok_settings_file'] ) ? $_FILES['rok_settings_file'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification
		if ( ! $file || ! isset( $file['tmp_name'], $file['size'], $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::flash( 'error', __( 'Choose a settings file to import.', 'rok-mail' ) );
			$this->redirect( 'tools' );
		}
		if ( (int) $file['size'] > 512000 ) {
			self::flash( 'error', __( 'That file is too large to be a Rok Mailer settings file.', 'rok-mail' ) );
			$this->redirect( 'tools' );
		}
		$data = json_decode( (string) file_get_contents( $file['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || empty( $data['plugin'] ) || 'rok-mailer' !== $data['plugin'] || empty( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			self::flash( 'error', __( 'This is not a valid Rok Mailer settings file.', 'rok-mail' ) );
			$this->redirect( 'tools' );
		}

		Rok_Mail_Settings::save( Rok_Mail_Settings::sanitize( $data['settings'] ) );
		Rok_Mail_Cron::sync();
		self::flash( 'success', __( 'Settings imported. Passwords and API keys are never exported, so re-enter them under Settings.', 'rok-mail' ) );
		$this->redirect( 'settings' );
	}

	/* ------------------------------------------------------------------ AJAX */

	public function ajax_send_test() {
		$this->authorize_ajax();

		$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		if ( ! is_email( $to ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'rok-mail' ) ) );
		}
		$g = Rok_Mail_Settings::get( 'general' );
		if ( ! empty( $g['do_not_send'] ) ) {
			wp_send_json_error( array( 'message' => __( '"Do not send" mode is ON, so no email can be sent. Turn it off under Settings → Misc.', 'rok-mail' ) ) );
		}
		$html = ! empty( $_POST['html'] );

		Rok_Mail_Mailer::$capture_debug = true;
		Rok_Mail_Mailer::$debug_output  = '';
		Rok_Mail_Mailer::$last_error    = '';
		Rok_Mail_Mailer::$last_used     = '';

		$subject = sprintf(
			/* translators: %s: site name */
			__( 'Rok Mailer test from %s', 'rok-mail' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);
		if ( $html ) {
			$message = self::test_email_html();
			$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		} else {
			$message = __( "Congratulations! Rok Mailer is sending email from your site.\n\nIf you can read this in your inbox, your connection works.", 'rok-mail' );
			$headers = array();
		}

		$ok = wp_mail( $to, $subject, $message, $headers );

		$configured = '' !== Rok_Mail_Mailer::$last_used;
		$debug = trim( Rok_Mail_Mailer::$debug_output );
		Rok_Mail_Mailer::$capture_debug = false;

		if ( $ok ) {
			update_option( 'rok_mail_last_test_ok', time(), false );
			$msg = $configured
				/* translators: 1: recipient email, 2: mailer name */
				? sprintf( __( 'Success! Test email accepted for %1$s via %2$s. Check the inbox (and spam folder).', 'rok-mail' ), $to, Rok_Mail_Mailer::$last_used )
				: __( 'The email was sent with the WordPress default mailer because no Rok Mailer connection is configured yet.', 'rok-mail' );
			wp_send_json_success(
				array(
					'message' => $msg,
					'debug'   => $debug,
				)
			);
		}

		$error = Rok_Mail_Mailer::$last_error ? Rok_Mail_Mailer::$last_error : __( 'Unknown error — wp_mail() returned false.', 'rok-mail' );
		wp_send_json_error(
			array(
				'message' => $error,
				'hints'   => self::diagnose( $error ),
				'debug'   => $debug,
			)
		);
	}

	/**
	 * Map common error strings to human help.
	 */
	public static function diagnose( $error ) {
		$e     = strtolower( $error );
		$hints = array();
		if ( false !== strpos( $e, 'could not authenticate' ) || false !== strpos( $e, 'username and password not accepted' ) || false !== strpos( $e, '535' ) || false !== strpos( $e, 'authentication' ) ) {
			$hints[] = __( 'Authentication failed: re-check the username and password. Gmail needs an App Password (2-Step Verification must be on); Microsoft 365 needs SMTP AUTH enabled for the mailbox (Microsoft is phasing out basic auth — if it keeps failing use the OAuth card or another mailer).', 'rok-mail' );
		}
		if ( false !== strpos( $e, 'http 401' ) || false !== strpos( $e, 'http 403' ) || false !== strpos( $e, 'unauthorized' ) || false !== strpos( $e, 'invalid api' ) || false !== strpos( $e, 'api key' ) ) {
			$hints[] = __( 'The provider rejected the API credentials. Re-enter the API key (create a fresh one if needed) and make sure it has permission to send email.', 'rok-mail' );
		}
		if ( false !== strpos( $e, 'failed to connect' ) || false !== strpos( $e, 'timed out' ) || false !== strpos( $e, 'could not connect' ) || false !== strpos( $e, 'connection' ) ) {
			$hints[] = __( 'The server could not reach the mail host. Your hosting may block outgoing SMTP ports. Try port 587 (TLS), 465 (SSL) or 2525 — or pick an API mailer (Brevo, SendGrid, Mailgun, Gmail API …), which use HTTPS and are not blocked.', 'rok-mail' );
		}
		if ( false !== strpos( $e, 'invalid_grant' ) ) {
			$hints[] = __( 'The authorisation was revoked or expired. Publish your OAuth app (“In production”), then click Disconnect and Connect again.', 'rok-mail' );
		}
		if ( false !== strpos( $e, 'sender' ) || false !== strpos( $e, 'not valid' ) || false !== strpos( $e, 'not verified' ) || false !== strpos( $e, 'from address' ) || false !== strpos( $e, 'unverified' ) ) {
			$hints[] = __( 'The sender address was rejected. Use a From Email that belongs to the connected account (or a verified sender / domain at your provider).', 'rok-mail' );
		}
		if ( false !== strpos( $e, 'ssl' ) || false !== strpos( $e, 'tls' ) || false !== strpos( $e, 'certificate' ) ) {
			$hints[] = __( 'Encryption mismatch: port 465 normally uses SSL, ports 587/2525 use TLS (STARTTLS).', 'rok-mail' );
		}
		return $hints;
	}

	public static function test_email_html() {
		$p    = esc_attr( Rok_Mail_Config::color( 'secondary' ) );
		$o    = esc_attr( Rok_Mail_Config::color( 'primary' ) );
		$pt   = esc_attr( Rok_Mail_Config::color( 'secondary_tint' ) );
		$ot   = esc_attr( Rok_Mail_Config::color( 'primary_tint' ) );
		$tx   = esc_attr( Rok_Mail_Config::color( 'text' ) );
		$sf   = esc_attr( Rok_Mail_Config::color( 'surface' ) );
		$bd   = esc_attr( Rok_Mail_Config::color( 'border' ) );
		$site = esc_html( get_bloginfo( 'name' ) );

		return '<div style="background:' . $pt . ';padding:32px;font-family:Arial,Helvetica,sans-serif;color:' . $tx . ';">'
			. '<div style="max-width:520px;margin:0 auto;background:' . $sf . ';border-radius:12px;overflow:hidden;border:1px solid ' . $bd . ';">'
			. '<div style="background:' . $p . ';padding:20px 28px;color:' . $sf . ';font-size:20px;font-weight:bold;">Rok Mailer <span style="color:' . $o . ';">&#9679;</span></div>'
			. '<div style="padding:28px;">'
			. '<h2 style="margin:0 0 12px;color:' . $p . ';">' . esc_html__( 'It works!', 'rok-mail' ) . '</h2>'
			. '<p style="line-height:1.6;margin:0 0 16px;">' . sprintf( /* translators: %s: site name */ esc_html__( 'This is a test email sent from %s. If you can read this in your inbox, your Rok Mailer connection is working.', 'rok-mail' ), '<strong>' . $site . '</strong>' ) . '</p>'
			. '<p style="background:' . $ot . ';border-left:4px solid ' . $o . ';padding:12px 16px;margin:0;font-size:14px;">' . esc_html__( 'Tip: if this landed in spam, open the Deliverability page and check SPF, DKIM and DMARC.', 'rok-mail' ) . '</p>'
			. '</div></div></div>';
	}

	public function ajax_log_view() {
		$this->authorize_ajax();
		$row = Rok_Mail_Logger::get( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		if ( ! $row ) {
			wp_send_json_error( array( 'message' => __( 'Log entry not found.', 'rok-mail' ) ) );
		}
		$files = array();
		foreach ( Rok_Mail_Attachments::items( $row->attachments ) as $item ) {
			$files[] = array(
				'name'   => isset( $item['name'] ) ? (string) $item['name'] : '',
				'size'   => isset( $item['size'] ) ? size_format( (int) $item['size'] ) : '',
				'stored' => ! empty( $item['file'] ),
			);
		}
		wp_send_json_success(
			array(
				'id'       => (int) $row->id,
				'date'     => $row->created_at,
				'to'       => $row->to_email,
				'subject'  => $row->subject,
				'mailer'   => $row->mailer,
				'source'   => self::source_label( $row->source ),
				'status'   => $row->status,
				'error'    => $row->error_message,
				'headers'  => $row->headers,
				'message'  => $row->message,
				'opens'    => (int) $row->open_count,
				'clicks'   => (int) $row->click_count,
				'retries'  => (int) $row->retries,
				'files'    => $files,
				'eml_url'  => wp_nonce_url( admin_url( 'admin-post.php?action=rok_mail_log_eml&id=' . (int) $row->id ), 'rok_mail_eml_' . (int) $row->id ),
				'is_html'  => false !== stripos( (string) $row->headers, 'text/html' ),
			)
		);
	}

	public function ajax_log_resend() {
		$this->authorize_ajax();
		$row = Rok_Mail_Logger::get( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		if ( ! $row ) {
			wp_send_json_error( array( 'message' => __( 'Log entry not found.', 'rok-mail' ) ) );
		}
		$result = Rok_Mail_Mailer::resend( $row, false );
		if ( true === $result ) {
			wp_send_json_success( array( 'message' => __( 'Email resent successfully.', 'rok-mail' ) ) );
		}
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}

	public function ajax_alert_test() {
		$this->authorize_ajax();
		$channel = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : '';
		$result  = Rok_Mail_Alerts::send_test( $channel );
		if ( true === $result ) {
			wp_send_json_success( array( 'message' => __( 'Test alert sent.', 'rok-mail' ) ) );
		}
		wp_send_json_error( array( 'message' => $result ) );
	}

	public function ajax_dns_check() {
		$this->authorize_ajax();
		$domain = isset( $_POST['domain'] ) ? strtolower( trim( sanitize_text_field( wp_unslash( $_POST['domain'] ) ) ) ) : '';
		if ( ! preg_match( '/^(?:[a-z0-9](?:[a-z0-9\-]*[a-z0-9])?\.)+[a-z]{2,}$/', $domain ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid domain, e.g. example.com', 'rok-mail' ) ) );
		}
		if ( ! function_exists( 'dns_get_record' ) ) {
			wp_send_json_error( array( 'message' => __( 'DNS lookups are disabled on this server.', 'rok-mail' ) ) );
		}

		$txt = static function ( $host ) {
			$records = @dns_get_record( $host, DNS_TXT ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$out     = array();
			foreach ( (array) $records as $r ) {
				if ( isset( $r['txt'] ) ) {
					$out[] = $r['txt'];
				}
			}
			return $out;
		};

		$spf = '';
		foreach ( $txt( $domain ) as $t ) {
			if ( 0 === stripos( $t, 'v=spf1' ) ) {
				$spf = $t;
				break;
			}
		}
		$dmarc = '';
		foreach ( $txt( '_dmarc.' . $domain ) as $t ) {
			if ( 0 === stripos( $t, 'v=dmarc1' ) ) {
				$dmarc = $t;
				break;
			}
		}
		$dkim = array();
		foreach ( array( 'google', 'default', 'selector1', 'selector2', 'k1', 'mail', 's1', 's2', 'zoho', 'brevo1', 'brevo2', 'mandrill', 'smtp', 'resend', 'pm' ) as $selector ) {
			$host    = $selector . '._domainkey.' . $domain;
			$records = @dns_get_record( $host, DNS_TXT | DNS_CNAME ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( ! empty( $records ) ) {
				$dkim[] = $selector;
			}
		}

		wp_send_json_success(
			array(
				'domain' => $domain,
				'spf'    => $spf,
				'dmarc'  => $dmarc,
				'dkim'   => $dkim,
			)
		);
	}
}
