<?php
/**
 * Email logs.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Read-only list filters (no state change).
$status    = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$search    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$date_from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$date_to   = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$paged     = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
$per_page  = 20;

$result      = Rok_Mail_Logger::query(
	array(
		'status'    => $status,
		'search'    => $search,
		'date_from' => $date_from,
		'date_to'   => $date_to,
		'paged'     => $paged,
		'per_page'  => $per_page,
	)
);
$total_pages = (int) ceil( $result['total'] / $per_page );
$base_args   = array_filter(
	array(
		'status' => $status,
		's'      => $search,
		'from'   => $date_from,
		'to'     => $date_to,
	)
);
$general     = Rok_Mail_Settings::get( 'general' );
$track_on    = ! empty( $general['track_opens'] ) || ! empty( $general['track_clicks'] );
?>
<div class="rm-card">
	<div class="rm-card-head">
		<h2><?php esc_html_e( 'Email logs', 'rok-mail' ); ?> <span class="rm-badge rm-badge-muted"><?php echo esc_html( number_format_i18n( $result['total'] ) ); ?></span></h2>
		<form method="get" class="rm-filter">
			<input type="hidden" name="page" value="<?php echo esc_attr( Rok_Mail_Admin::page_slug( 'logs' ) ); ?>">
			<select name="status">
				<option value=""><?php esc_html_e( 'All statuses', 'rok-mail' ); ?></option>
				<option value="sent" <?php selected( $status, 'sent' ); ?>><?php esc_html_e( 'Sent', 'rok-mail' ); ?></option>
				<option value="failed" <?php selected( $status, 'failed' ); ?>><?php esc_html_e( 'Failed', 'rok-mail' ); ?></option>
			</select>
			<input type="date" name="from" value="<?php echo esc_attr( $date_from ); ?>" aria-label="<?php esc_attr_e( 'From date', 'rok-mail' ); ?>">
			<input type="date" name="to" value="<?php echo esc_attr( $date_to ); ?>" aria-label="<?php esc_attr_e( 'To date', 'rok-mail' ); ?>">
			<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search recipient, subject or sender', 'rok-mail' ); ?>">
			<button class="button"><?php esc_html_e( 'Filter', 'rok-mail' ); ?></button>
		</form>
	</div>

	<?php if ( empty( $result['items'] ) ) : ?>
		<p class="rm-empty"><?php esc_html_e( 'No emails found.', 'rok-mail' ); ?></p>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="rm-bulk-form">
			<input type="hidden" name="action" value="rok_mail_bulk_logs">
			<?php wp_nonce_field( 'rok_mail_bulk_logs' ); ?>
			<div class="rm-table-wrap">
				<table class="rm-table">
					<thead>
						<tr>
							<th class="rm-col-check"><input type="checkbox" id="rm-check-all" aria-label="<?php esc_attr_e( 'Select all', 'rok-mail' ); ?>"></th>
							<th><?php esc_html_e( 'Date / Time', 'rok-mail' ); ?></th>
							<th><?php esc_html_e( 'To', 'rok-mail' ); ?></th>
							<th><?php esc_html_e( 'Subject', 'rok-mail' ); ?></th>
							<th><?php esc_html_e( 'Mailer', 'rok-mail' ); ?></th>
							<th><?php esc_html_e( 'Sent by', 'rok-mail' ); ?></th>
							<th><?php esc_html_e( 'Status', 'rok-mail' ); ?></th>
							<th><?php esc_html_e( 'Opens / Clicks', 'rok-mail' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'rok-mail' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $result['items'] as $row ) : ?>
						<?php
						$has_files = '' !== (string) $row->attachments;
						$badge     = 'rm-badge-muted';
						$label     = __( 'Pending', 'rok-mail' );
						if ( 'sent' === $row->status ) {
							$badge = 'rm-badge-success';
							$label = __( 'Sent', 'rok-mail' );
						} elseif ( 'failed' === $row->status ) {
							$badge = 'rm-badge-danger';
							$label = __( 'Failed', 'rok-mail' );
						}
						?>
						<tr>
							<td class="rm-col-check"><input type="checkbox" name="log_ids[]" value="<?php echo esc_attr( $row->id ); ?>"></td>
							<td class="rm-nowrap"><?php echo esc_html( $row->created_at ); ?></td>
							<td><?php echo esc_html( $row->to_email ); ?></td>
							<td>
								<?php echo esc_html( wp_trim_words( $row->subject, 10, '…' ) ); ?>
								<?php if ( $has_files ) : ?>
									<span class="dashicons dashicons-paperclip rm-clip" title="<?php esc_attr_e( 'Has attachments', 'rok-mail' ); ?>"></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $row->mailer ); ?></td>
							<td><?php echo esc_html( Rok_Mail_Admin::source_label( $row->source ) ); ?></td>
							<td>
								<span class="rm-badge <?php echo esc_attr( $badge ); ?>"><?php echo esc_html( $label ); ?></span>
								<?php if ( 'failed' === $row->status && $row->error_message ) : ?>
									<div class="rm-error-cell"><?php echo esc_html( wp_trim_words( $row->error_message, 12, '…' ) ); ?></div>
								<?php endif; ?>
								<?php if ( (int) $row->retries > 0 ) : ?>
									<div class="rm-muted-small"><?php echo esc_html( sprintf( /* translators: %d: retry count */ _n( '%d retry', '%d retries', (int) $row->retries, 'rok-mail' ), (int) $row->retries ) ); ?></div>
								<?php endif; ?>
							</td>
							<td class="rm-nowrap">
								<?php if ( $track_on || (int) $row->open_count || (int) $row->click_count ) : ?>
									<?php echo esc_html( (int) $row->open_count . ' / ' . (int) $row->click_count ); ?>
								<?php else : ?>
									—
								<?php endif; ?>
							</td>
							<td class="rm-nowrap">
								<button type="button" class="button button-small" data-rm-view="<?php echo esc_attr( $row->id ); ?>"><?php esc_html_e( 'View', 'rok-mail' ); ?></button>
								<button type="button" class="button button-small" data-rm-resend="<?php echo esc_attr( $row->id ); ?>"><?php esc_html_e( 'Resend', 'rok-mail' ); ?></button>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="rm-bulk-bar">
				<button type="submit" name="rok_bulk" value="resend" class="button rm-btn-primary" data-rm-bulk="<?php esc_attr_e( 'Resend the selected emails?', 'rok-mail' ); ?>"><?php esc_html_e( 'Resend selected', 'rok-mail' ); ?></button>
				<button type="submit" name="rok_bulk" value="delete" class="button" data-rm-bulk="<?php esc_attr_e( 'Delete the selected log entries?', 'rok-mail' ); ?>"><?php esc_html_e( 'Delete selected', 'rok-mail' ); ?></button>
				<span class="description"><?php esc_html_e( 'Up to 25 emails at a time.', 'rok-mail' ); ?></span>
			</p>
		</form>

		<?php if ( $total_pages > 1 ) : ?>
			<div class="rm-pagination">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'      => add_query_arg( 'paged', '%#%', Rok_Mail_Admin::url( 'logs', $base_args ) ),
							'format'    => '',
							'current'   => $paged,
							'total'     => $total_pages,
							'prev_text' => '‹',
							'next_text' => '›',
						)
					)
				);
				?>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rm-retry-form" data-rm-confirm="<?php esc_attr_e( 'Resend every failed email that still has its content stored?', 'rok-mail' ); ?>">
		<input type="hidden" name="action" value="rok_mail_retry_failed">
		<?php wp_nonce_field( 'rok_mail_retry_failed' ); ?>
		<button type="submit" class="button"><?php esc_html_e( 'Resend all failed emails', 'rok-mail' ); ?></button>
		<span class="description"><?php esc_html_e( 'Resends the 25 newest failed emails. Turn on automatic retry under Settings → Email Log.', 'rok-mail' ); ?></span>
	</form>
</div>

<!-- View modal -->
<div class="rm-modal" id="rm-modal" hidden>
	<div class="rm-modal-backdrop" data-rm-close></div>
	<div class="rm-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="rm-modal-title">
		<div class="rm-modal-head">
			<h3 id="rm-modal-title"><?php esc_html_e( 'Email details', 'rok-mail' ); ?></h3>
			<button type="button" class="rm-modal-x" data-rm-close aria-label="<?php esc_attr_e( 'Close', 'rok-mail' ); ?>">&times;</button>
		</div>
		<div class="rm-modal-body">
			<dl class="rm-dl" id="rm-modal-meta"></dl>
			<div id="rm-modal-error" class="rm-callout rm-callout-danger" hidden></div>
			<h4><?php esc_html_e( 'Message', 'rok-mail' ); ?></h4>
			<div id="rm-modal-content"></div>
			<p class="description"><?php esc_html_e( 'Attachments are included when resending only if "Save attachments" was on when the email was sent.', 'rok-mail' ); ?></p>
		</div>
		<div class="rm-modal-foot">
			<button type="button" class="button rm-btn-primary" id="rm-modal-resend"><?php esc_html_e( 'Resend', 'rok-mail' ); ?></button>
			<a class="button" id="rm-modal-eml" href="#" hidden><?php esc_html_e( 'Download .eml', 'rok-mail' ); ?></a>
			<button type="button" class="button" data-rm-close><?php esc_html_e( 'Close', 'rok-mail' ); ?></button>
		</div>
	</div>
</div>
<div class="rm-toast" id="rm-toast" hidden></div>
