<?php
/**
 * Plugin Name:       Rok Mailer
 * Plugin URI:        https://github.com/your-account/rok-mail
 * Description:       Reliable, free email delivery for WordPress with 19 mailers (Gmail, Outlook, SendGrid, Mailgun, Brevo, Amazon SES, SMTP and more), backup failover, smart routing, email logs with resend, open/click tracking, reports, alerts and a deliverability checker.
 * Version:           2.0.0
 * Requires at least: 5.7
 * Requires PHP:      7.4
 * Author:            Rok Online
 * Author URI:        https://rokonline.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rok-mail
 * Domain Path:       /languages
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ROK_MAIL_VERSION', '2.0.0' );
define( 'ROK_MAIL_DB_VERSION', '2.0.0' );
define( 'ROK_MAIL_FILE', __FILE__ );
define( 'ROK_MAIL_PATH', plugin_dir_path( __FILE__ ) );
define( 'ROK_MAIL_URL', plugin_dir_url( __FILE__ ) );
define( 'ROK_MAIL_BASENAME', plugin_basename( __FILE__ ) );

// Core classes (loaded up-front so the activation hook can use them).
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-config.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-crypto.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-settings.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-attachments.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-logger.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-cron.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-install.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-license.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-google.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-microsoft.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-transport.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-router.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-tracking.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-alerts.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-controls.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail-mailer.php';
require_once ROK_MAIL_PATH . 'includes/class-rok-mail.php';

if ( is_admin() ) {
	require_once ROK_MAIL_PATH . 'admin/class-rok-mail-admin.php';
}

register_activation_hook( __FILE__, array( 'Rok_Mail_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Rok_Mail_Install', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'Rok_Mail', 'instance' ) );

/**
 * Cache-bust the admin CSS/JS by file time, so a changed stylesheet or script is
 * always fetched fresh (browser, LiteSpeed, hosting CDN).
 */
foreach ( array( 'style_loader_src', 'script_loader_src' ) as $rok_mail_hook ) {
	add_filter(
		$rok_mail_hook,
		static function ( $src, $handle ) {
			if ( 'rok-mail-admin' !== $handle ) {
				return $src;
			}
			$file = 'style_loader_src' === current_filter() ? 'assets/css/rok-mail-admin.css' : 'assets/js/rok-mail-admin.js';
			$time = @filemtime( ROK_MAIL_PATH . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return $time ? add_query_arg( 'rm', $time, $src ) : $src;
		},
		10,
		2
	);
}
