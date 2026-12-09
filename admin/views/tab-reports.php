<?php
/**
 * Email reports: totals, daily chart, mailers, senders and top subjects.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$days = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 30; // phpcs:ignore WordPress.Security.NonceVerification
if ( ! in_array( $days, array( 7, 30, 90 ), true ) ) {
	$days = 30;
}
$report = Rok_Mail_Logger::report( $days );
$general = Rok_Mail_Settings::get( 'general' );

$max = 1;
foreach ( $report['daily'] as $day ) {
	$max = max( $max, $day['sent'] + $day['failed'] );
}
$success_rate = $report['total'] > 0 ? round( $report['sent'] / $report['total'] * 100, 1 ) : 0;
$open_rate    = $report['sent'] > 0 ? round( $report['opened'] / $report['sent'] * 100, 1 ) : 0;
$click_rate   = $report['sent'] > 0 ? round( $report['clicked'] / $report['sent'] * 100, 1 ) : 0;
$tracking_on  = ! empty( $general['track_opens'] ) || ! empty( $general['track_clicks'] );
?>
<div class="rm-card">
	<div class="rm-card-head">
		<h2><?php esc_html_e( 'Email reports', 'rok-mail' ); ?></h2>
		<div class="rm-range">
			<?php foreach ( array( 7, 30, 90 ) as $range ) : ?>
				<a class="button <?php echo $range === $days ? 'rm-btn-primary' : ''; ?>" href="<?php echo esc_url( Rok_Mail_Admin::url( 'reports', array( 'days' => $range ) ) ); ?>">
					<?php echo esc_html( sprintf( /* translators: %d: number of days */ __( 'Last %d days', 'rok-mail' ), $range ) ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="rm-grid rm-grid-4">
		<div class="rm-stat">
			<div class="rm-stat-label"><?php esc_html_e( 'Total emails', 'rok-mail' ); ?></div>
			<div class="rm-stat-value"><?php echo esc_html( number_format_i18n( $report['total'] ) ); ?></div>
		</div>
		<div class="rm-stat">
			<div class="rm-stat-label"><?php esc_html_e( 'Delivered to provider', 'rok-mail' ); ?></div>
			<div class="rm-stat-value"><?php echo esc_html( number_format_i18n( $report['sent'] ) ); ?></div>
			<span class="rm-badge rm-badge-success"><?php echo esc_html( $success_rate . '%' ); ?></span>
		</div>
		<div class="rm-stat">
			<div class="rm-stat-label"><?php esc_html_e( 'Failed', 'rok-mail' ); ?></div>
			<div class="rm-stat-value <?php echo $report['failed'] ? 'rm-text-danger' : ''; ?>"><?php echo esc_html( number_format_i18n( $report['failed'] ) ); ?></div>
		</div>
		<div class="rm-stat">
			<div class="rm-stat-label"><?php esc_html_e( 'Opened / clicked', 'rok-mail' ); ?></div>
			<?php if ( $tracking_on || $report['opened'] || $report['clicked'] ) : ?>
				<div class="rm-stat-value"><?php echo esc_html( number_format_i18n( $report['opened'] ) . ' / ' . number_format_i18n( $report['clicked'] ) ); ?></div>
				<span class="rm-badge rm-badge-primary"><?php echo esc_html( $open_rate . '% · ' . $click_rate . '%' ); ?></span>
			<?php else : ?>
				<div class="rm-stat-value">—</div>
				<a href="<?php echo esc_url( Rok_Mail_Admin::url( 'settings' ) . '#log' ); ?>"><?php esc_html_e( 'Turn on tracking', 'rok-mail' ); ?></a>
			<?php endif; ?>
		</div>
	</div>

	<h3 class="rm-subhead"><?php esc_html_e( 'Emails per day', 'rok-mail' ); ?></h3>
	<div class="rm-chart" role="img" aria-label="<?php esc_attr_e( 'Bar chart of emails sent per day', 'rok-mail' ); ?>">
		<?php foreach ( $report['daily'] as $date => $day ) : ?>
			<?php
			$sent_h   = (int) round( $day['sent'] / $max * 100 );
			$failed_h = (int) round( $day['failed'] / $max * 100 );
			/* translators: 1: date, 2: sent count, 3: failed count */
			$title = sprintf( __( '%1$s — %2$d sent, %3$d failed', 'rok-mail' ), $date, $day['sent'], $day['failed'] );
			?>
			<div class="rm-chart-col" title="<?php echo esc_attr( $title ); ?>">
				<div class="rm-chart-stack">
					<span class="rm-bar-failed" style="height:<?php echo (int) $failed_h; ?>%"></span>
					<span class="rm-bar-sent" style="height:<?php echo (int) $sent_h; ?>%"></span>
				</div>
				<div class="rm-chart-label"><?php echo $days <= 30 ? esc_html( substr( $date, 8, 2 ) ) : ''; ?></div>
			</div>
		<?php endforeach; ?>
	</div>
	<p class="rm-legend"><span class="rm-dot rm-dot-sent"></span> <?php esc_html_e( 'Sent', 'rok-mail' ); ?> &nbsp; <span class="rm-dot rm-dot-failed"></span> <?php esc_html_e( 'Failed', 'rok-mail' ); ?></p>
</div>

<div class="rm-grid rm-grid-3">
	<?php
	$tables = array(
		array( __( 'By mailer', 'rok-mail' ), $report['by_mailer'], false ),
		array( __( 'By sender (plugin / theme)', 'rok-mail' ), $report['by_source'], true ),
		array( __( 'Top subjects', 'rok-mail' ), $report['subjects'], false ),
	);
	foreach ( $tables as $table ) :
		?>
		<div class="rm-card">
			<div class="rm-card-head"><h2><?php echo esc_html( $table[0] ); ?></h2></div>
			<?php if ( empty( $table[1] ) ) : ?>
				<p class="rm-empty"><?php esc_html_e( 'No data yet.', 'rok-mail' ); ?></p>
			<?php else : ?>
				<table class="rm-table rm-table-plain">
					<thead><tr><th></th><th><?php esc_html_e( 'Emails', 'rok-mail' ); ?></th><th><?php esc_html_e( 'Failed', 'rok-mail' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $table[1] as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $table[2] ? Rok_Mail_Admin::source_label( $row->label ) : wp_trim_words( '' !== (string) $row->label ? $row->label : '—', 8, '…' ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( (int) $row->c ) ); ?></td>
							<td class="<?php echo (int) $row->f ? 'rm-text-danger' : ''; ?>"><?php echo esc_html( number_format_i18n( (int) $row->f ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
