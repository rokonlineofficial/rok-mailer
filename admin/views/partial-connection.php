<?php
/**
 * One connection block: logo-card mailer picker + the fields of the chosen mailer.
 *
 * Expects:
 *  $rm_conn   array   Connection values (secrets decrypted / constants applied).
 *  $rm_saved  array   Raw stored values (used to show "saved" placeholders).
 *  $rm_prefix string  Form field prefix, e.g. rok_mail[primary].
 *  $rm_pid    string  Unique id prefix for inputs.
 *  $rm_lock   string  Settings section used for wp-config constants ('primary'|'backup') or ''.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rm_mailers  = Rok_Mail_Settings::mailers();
$rm_selected = isset( $rm_conn['mailer'] ) ? $rm_conn['mailer'] : '';
$rm_img      = ROK_MAIL_URL . 'assets/images/mailers/';

/**
 * Is a secret already stored for this field?
 */
$rm_has = static function ( $field ) use ( $rm_lock, $rm_saved ) {
	if ( '' !== $rm_lock ) {
		return Rok_Mail_Settings::has_secret( $rm_lock, $field );
	}
	return ! empty( $rm_saved[ $field ] );
};
?>
<div class="rm-slot" data-rm-slot>

	<div class="rm-mailer-grid" role="radiogroup" aria-label="<?php esc_attr_e( 'Mailer', 'rok-mail' ); ?>">
		<?php
		$rm_cards = array_merge(
			array(
				'' => array(
					'label' => __( 'Default (none)', 'rok-mail' ),
					'short' => __( 'Default (none)', 'rok-mail' ),
					'logo'  => 'php.svg',
				),
			),
			$rm_mailers
		);
		foreach ( $rm_cards as $rm_key => $rm_def ) :
			$rm_card_id = $rm_pid . 'mailer-' . ( '' === $rm_key ? 'none' : $rm_key );
			?>
			<label class="rm-mailer-card <?php echo (string) $rm_key === (string) $rm_selected ? 'is-selected' : ''; ?>" for="<?php echo esc_attr( $rm_card_id ); ?>">
				<span class="rm-mailer-logo"><img src="<?php echo esc_url( $rm_img . $rm_def['logo'] ); ?>" alt="" loading="lazy"></span>
				<span class="rm-mailer-pick">
					<input type="radio" class="rm-mailer-radio" id="<?php echo esc_attr( $rm_card_id ); ?>" name="<?php echo esc_attr( $rm_prefix ); ?>[mailer]" value="<?php echo esc_attr( $rm_key ); ?>" <?php checked( (string) $rm_key, (string) $rm_selected ); ?>>
					<span class="rm-mailer-name"><?php echo esc_html( $rm_def['label'] ); ?></span>
				</span>
			</label>
		<?php endforeach; ?>
	</div>

	<!-- Default (none) -->
	<div class="rm-panel rm-callout rm-callout-primary" data-rm-show="none" hidden>
		<?php esc_html_e( 'No mailer selected: WordPress will keep using its default PHP mail(), which often lands in spam on shared hosting. Pick a mailer above.', 'rok-mail' ); ?>
	</div>

	<?php foreach ( $rm_mailers as $rm_key => $rm_def ) : ?>
		<?php $rm_fid = $rm_pid . $rm_key . '-'; ?>
		<div class="rm-panel" data-rm-show="<?php echo esc_attr( $rm_key ); ?>" hidden>
			<div class="rm-callout">
				<strong><?php echo esc_html( $rm_def['label'] ); ?></strong>
				<p><?php echo esc_html( Rok_Mail_Admin::mailer_help( $rm_key ) ); ?></p>
			</div>

			<?php if ( 'api' === $rm_def['type'] ) : ?>
				<?php foreach ( $rm_def['fields'] as $rm_field ) : ?>
					<div class="rm-field">
						<?php if ( 'api_key' === $rm_field ) : ?>
							<label for="<?php echo esc_attr( $rm_fid ); ?>api_key"><?php echo esc_html( isset( $rm_def['key_label'] ) ? $rm_def['key_label'] : __( 'API Key', 'rok-mail' ) ); ?></label>
							<?php Rok_Mail_Admin::secret_input( $rm_lock, 'api_key', $rm_prefix . '[api_key]', $rm_fid . 'api_key', $rm_has( 'api_key' ) ); ?>
						<?php elseif ( 'api_secret' === $rm_field ) : ?>
							<label for="<?php echo esc_attr( $rm_fid ); ?>api_secret"><?php echo esc_html( isset( $rm_def['secret_label'] ) ? $rm_def['secret_label'] : __( 'Secret', 'rok-mail' ) ); ?></label>
							<?php Rok_Mail_Admin::secret_input( $rm_lock, 'api_secret', $rm_prefix . '[api_secret]', $rm_fid . 'api_secret', $rm_has( 'api_secret' ) ); ?>
						<?php elseif ( 'domain' === $rm_field ) : ?>
							<label for="<?php echo esc_attr( $rm_fid ); ?>domain"><?php echo esc_html( isset( $rm_def['domain_label'] ) ? $rm_def['domain_label'] : __( 'Domain', 'rok-mail' ) ); ?></label>
							<?php Rok_Mail_Admin::input( '', 'domain', $rm_prefix . '[domain]', $rm_fid . 'domain', $rm_conn['domain'], 'text', 'autocomplete="off"' ); ?>
						<?php elseif ( 'region' === $rm_field ) : ?>
							<label for="<?php echo esc_attr( $rm_fid ); ?>region"><?php esc_html_e( 'Region', 'rok-mail' ); ?></label>
							<select id="<?php echo esc_attr( $rm_fid ); ?>region" name="<?php echo esc_attr( $rm_prefix ); ?>[region]">
								<?php foreach ( $rm_def['regions'] as $rm_region => $rm_region_label ) : ?>
									<option value="<?php echo esc_attr( $rm_region ); ?>" <?php selected( $rm_conn['region'], $rm_region ); ?>><?php echo esc_html( $rm_region_label ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

			<?php elseif ( 'oauth' === $rm_def['type'] ) : ?>
				<?php $rm_connected = 'google' === $rm_def['oauth'] ? Rok_Mail_Google::is_connected() : Rok_Mail_Microsoft::is_connected(); ?>
				<p>
					<span class="rm-badge <?php echo $rm_connected ? 'rm-badge-success' : 'rm-badge-warning'; ?>"><?php echo $rm_connected ? esc_html__( 'Account connected', 'rok-mail' ) : esc_html__( 'Not connected yet', 'rok-mail' ); ?></span>
					<button type="button" class="button" data-rm-goto="connections"><?php esc_html_e( 'Open connection setup', 'rok-mail' ); ?></button>
				</p>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<!-- Shared SMTP credentials -->
	<div class="rm-panel" data-rm-show="gmail_smtp outlook zoho custom" hidden>
		<div class="rm-row">
			<div class="rm-field">
				<label for="<?php echo esc_attr( $rm_pid ); ?>user"><?php esc_html_e( 'Username / email', 'rok-mail' ); ?></label>
				<?php Rok_Mail_Admin::input( $rm_lock, 'user', $rm_prefix . '[user]', $rm_pid . 'user', $rm_conn['user'], 'text', 'autocomplete="off"' ); ?>
			</div>
			<div class="rm-field">
				<label for="<?php echo esc_attr( $rm_pid ); ?>pass"><?php esc_html_e( 'Password / app password', 'rok-mail' ); ?></label>
				<?php Rok_Mail_Admin::secret_input( $rm_lock, 'pass', $rm_prefix . '[pass]', $rm_pid . 'pass', $rm_has( 'pass' ) ); ?>
			</div>
		</div>
	</div>

	<!-- Custom SMTP server -->
	<div class="rm-panel" data-rm-show="custom" hidden>
		<div class="rm-row">
			<div class="rm-field">
				<label for="<?php echo esc_attr( $rm_pid ); ?>host"><?php esc_html_e( 'SMTP host', 'rok-mail' ); ?></label>
				<input type="text" id="<?php echo esc_attr( $rm_pid ); ?>host" name="<?php echo esc_attr( $rm_prefix ); ?>[host]" value="<?php echo esc_attr( $rm_conn['host'] ); ?>" class="regular-text" placeholder="mail.yourdomain.com" autocomplete="off">
			</div>
			<div class="rm-field">
				<label for="<?php echo esc_attr( $rm_pid ); ?>port"><?php esc_html_e( 'Port', 'rok-mail' ); ?></label>
				<input type="number" id="<?php echo esc_attr( $rm_pid ); ?>port" name="<?php echo esc_attr( $rm_prefix ); ?>[port]" value="<?php echo esc_attr( $rm_conn['port'] ); ?>" class="small-text" min="1" max="65535">
			</div>
			<div class="rm-field">
				<label for="<?php echo esc_attr( $rm_pid ); ?>encryption"><?php esc_html_e( 'Encryption', 'rok-mail' ); ?></label>
				<select id="<?php echo esc_attr( $rm_pid ); ?>encryption" name="<?php echo esc_attr( $rm_prefix ); ?>[encryption]">
					<option value="tls" <?php selected( $rm_conn['encryption'], 'tls' ); ?>>TLS (STARTTLS) — 587</option>
					<option value="ssl" <?php selected( $rm_conn['encryption'], 'ssl' ); ?>>SSL — 465</option>
					<option value="none" <?php selected( $rm_conn['encryption'], 'none' ); ?>><?php esc_html_e( 'None (not recommended)', 'rok-mail' ); ?></option>
				</select>
			</div>
		</div>
		<label class="rm-check"><input type="checkbox" name="<?php echo esc_attr( $rm_prefix ); ?>[auth]" value="1" <?php checked( ! empty( $rm_conn['auth'] ) ); ?>> <?php esc_html_e( 'Use SMTP authentication (username + password)', 'rok-mail' ); ?></label>
	</div>
</div>
