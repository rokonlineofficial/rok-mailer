<?php
/**
 * Scheduled jobs: log pruning, automatic retry of failed emails and the
 * weekly summary email.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Cron {

	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval
		add_action( 'rok_mail_prune_logs', array( 'Rok_Mail_Logger', 'prune' ) );
		add_action( 'rok_mail_retry_failed', array( __CLASS__, 'retry_failed' ) );
		add_action( 'rok_mail_weekly_summary', array( __CLASS__, 'weekly_summary' ) );
	}

	public static function schedules( $schedules ) {
		if ( ! isset( $schedules['rok_mail_15min'] ) ) {
			$schedules['rok_mail_15min'] = array(
				'interval' => 900,
				'display'  => 'Every 15 minutes (Rok Mailer)',
			);
		}
		return $schedules;
	}

	private static function toggle( $hook, $recurrence, $on ) {
		$next = wp_next_scheduled( $hook );
		if ( $on && ! $next ) {
			wp_schedule_event( time() + 300, $recurrence, $hook );
		} elseif ( ! $on && $next ) {
			wp_clear_scheduled_hook( $hook );
		}
	}

	/**
	 * Make the scheduled events match the current settings.
	 */
	public static function sync() {
		if ( ! has_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) ) ) {
			add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval
		}
		Rok_Mail_Settings::flush_cache();
		$g = Rok_Mail_Settings::get( 'general' );

		self::toggle( 'rok_mail_prune_logs', 'daily', true );
		self::toggle( 'rok_mail_retry_failed', 'rok_mail_15min', ! empty( $g['auto_retry'] ) );
		self::toggle( 'rok_mail_weekly_summary', 'weekly', ! empty( $g['weekly_summary'] ) );
	}

	public static function clear_all() {
		wp_clear_scheduled_hook( 'rok_mail_prune_logs' );
		wp_clear_scheduled_hook( 'rok_mail_retry_failed' );
		wp_clear_scheduled_hook( 'rok_mail_weekly_summary' );
	}

	/**
	 * Retry failed emails that we still have the content for.
	 */
	public static function retry_failed() {
		$g = Rok_Mail_Settings::get( 'general' );
		if ( empty( $g['auto_retry'] ) || ! empty( $g['do_not_send'] ) ) {
			return;
		}
		foreach ( Rok_Mail_Logger::retry_candidates( (int) $g['retry_max'], 20 ) as $row ) {
			if ( $row->attachments && Rok_Mail_Attachments::has_unsaved( $row->attachments ) ) {
				continue; // Never send a mail without the files it originally carried.
			}
			Rok_Mail_Mailer::resend( $row, true );
		}
	}

	/**
	 * Send the weekly summary email.
	 */
	public static function weekly_summary() {
		$g = Rok_Mail_Settings::get( 'general' );
		if ( empty( $g['weekly_summary'] ) ) {
			return;
		}
		$to = is_email( $g['summary_to'] ) ? $g['summary_to'] : get_option( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return;
		}

		$report = Rok_Mail_Logger::report( 7 );
		$site   = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$rate   = $report['total'] > 0 ? round( $report['sent'] / $report['total'] * 100, 1 ) : 0;

		$accent = Rok_Mail_Config::color( 'secondary', '#0b2b58' );
		$text   = Rok_Mail_Config::color( 'text', '#10213f' );
		$muted  = Rok_Mail_Config::color( 'text_muted', '#5b6b85' );
		$border = Rok_Mail_Config::color( 'border', '#e3e9f2' );

		$cell = 'padding:10px 14px;border:1px solid ' . $border . ';font-size:14px;';
		$html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:' . $text . ';">'
			. '<h2 style="color:' . $accent . ';margin:0 0 6px;">' . esc_html__( 'Your weekly email summary', 'rok-mail' ) . '</h2>'
			. '<p style="color:' . $muted . ';margin:0 0 16px;">' . esc_html( $site ) . ' · ' . esc_html__( 'last 7 days', 'rok-mail' ) . '</p>'
			. '<table style="border-collapse:collapse;width:100%;">'
			. '<tr><td style="' . $cell . '">' . esc_html__( 'Emails sent', 'rok-mail' ) . '</td><td style="' . $cell . 'font-weight:bold;">' . (int) $report['sent'] . '</td></tr>'
			. '<tr><td style="' . $cell . '">' . esc_html__( 'Emails failed', 'rok-mail' ) . '</td><td style="' . $cell . 'font-weight:bold;">' . (int) $report['failed'] . '</td></tr>'
			. '<tr><td style="' . $cell . '">' . esc_html__( 'Delivery success rate', 'rok-mail' ) . '</td><td style="' . $cell . 'font-weight:bold;">' . esc_html( $rate ) . '%</td></tr>'
			. '<tr><td style="' . $cell . '">' . esc_html__( 'Opened (tracked)', 'rok-mail' ) . '</td><td style="' . $cell . 'font-weight:bold;">' . (int) $report['opened'] . '</td></tr>'
			. '<tr><td style="' . $cell . '">' . esc_html__( 'Clicked (tracked)', 'rok-mail' ) . '</td><td style="' . $cell . 'font-weight:bold;">' . (int) $report['clicked'] . '</td></tr>'
			. '</table>'
			. '<p style="margin-top:16px;"><a href="' . esc_url( admin_url( 'admin.php?page=rok-mail-reports' ) ) . '" style="color:' . $accent . ';">' . esc_html__( 'Open full reports', 'rok-mail' ) . '</a></p>'
			. '</div>';

		/* translators: %s: site name */
		$subject = sprintf( __( '[%s] Weekly email summary', 'rok-mail' ), $site );
		wp_mail( $to, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}
}
