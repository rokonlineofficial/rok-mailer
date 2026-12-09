<?php
/**
 * Deliverability & inbox checklist.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$general   = Rok_Mail_Settings::get( 'general' );
$primary   = Rok_Mail_Settings::get( 'primary' );
$resolved  = Rok_Mail_Settings::resolve( 'primary' );
$backup_ok = (bool) Rok_Mail_Settings::resolve( 'backup' );

$site_host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
$site_domain = preg_replace( '/^www\./i', '', $site_host );
$from_email  = $general['from_email'];
$from_domain = is_email( $from_email ) ? strtolower( substr( strrchr( $from_email, '@' ), 1 ) ) : '';

$free_domains = array( 'gmail.com', 'googlemail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'live.com', 'icloud.com', 'aol.com', 'proton.me', 'protonmail.com' );
$is_free      = $from_domain && in_array( $from_domain, $free_domains, true );

$checks = array();

$checks[] = array(
	$resolved ? 'ok' : 'bad',
	$resolved ? __( 'A mailer is connected — mail no longer goes through PHP mail().', 'rok-mail' ) : __( 'No mailer connected. PHP mail() from shared hosting is the #1 cause of spam-foldered email.', 'rok-mail' ),
);
$checks[] = array(
	$from_domain ? 'ok' : 'bad',
	$from_domain ? __( 'A From Email is configured.', 'rok-mail' ) : __( 'Set a From Email in Settings.', 'rok-mail' ),
);
if ( $from_domain ) {
	$matches = ( $from_domain === $site_domain ) || ( substr( $site_domain, -strlen( $from_domain ) - 1 ) === '.' . $from_domain ) || ( substr( $from_domain, -strlen( $site_domain ) - 1 ) === '.' . $site_domain );
	$checks[] = array(
		$matches ? 'ok' : 'warn',
		$matches
			/* translators: 1: from domain, 2: site domain */
			? sprintf( __( 'From domain (%1$s) matches your site domain (%2$s).', 'rok-mail' ), $from_domain, $site_domain )
			: sprintf( __( 'From domain (%1$s) differs from your site domain (%2$s). That is fine only if your mail provider is authorised for %1$s.', 'rok-mail' ), $from_domain, $site_domain ),
	);
}
if ( $is_free && $resolved && ! in_array( $resolved['mailer'], array( 'gmail_smtp', 'google_api', 'outlook', 'microsoft_api' ), true ) ) {
	$checks[] = array( 'bad', __( 'Your From address is a free-mail address (Gmail, Yahoo, Outlook…) but you are sending through a different service. Gmail/Yahoo reject or spam these (DMARC). Use an address on your own domain.', 'rok-mail' ) );
}
if ( $resolved && 'smtp' === $resolved['type'] && ! empty( $primary['user'] ) && is_email( $primary['user'] ) && is_email( $from_email ) ) {
	$same = strtolower( $primary['user'] ) === strtolower( $from_email );
	$user_domain = strtolower( substr( strrchr( $primary['user'], '@' ), 1 ) );
	if ( $same ) {
		$checks[] = array( 'ok', __( 'From Email equals the SMTP login — the safest setup.', 'rok-mail' ) );
	} elseif ( $user_domain === $from_domain ) {
		$checks[] = array( 'ok', __( 'From Email and SMTP login share the same domain.', 'rok-mail' ) );
	} else {
		$checks[] = array( 'warn', __( 'From Email and SMTP login are on different domains. Providers may rewrite the sender or reject the message.', 'rok-mail' ) );
	}
}
$checks[] = array(
	$backup_ok ? 'ok' : 'warn',
	$backup_ok ? __( 'Backup mailer enabled — failures are retried automatically.', 'rok-mail' ) : __( 'No backup mailer: if your provider has an outage, form leads can be lost. Consider adding one.', 'rok-mail' ),
);
$icons = array( 'ok' => '✓', 'warn' => '!', 'bad' => '✕' );
?>
<div class="rm-card">
	<div class="rm-card-head"><h2><?php esc_html_e( 'Live checks for your site', 'rok-mail' ); ?></h2></div>
	<ul class="rm-checks">
		<?php foreach ( $checks as $check ) : ?>
			<li class="rm-check-item rm-check-<?php echo esc_attr( $check[0] ); ?>"><span class="rm-check-icon"><?php echo esc_html( $icons[ $check[0] ] ); ?></span><span><?php echo esc_html( $check[1] ); ?></span></li>
		<?php endforeach; ?>
	</ul>
</div>

<div class="rm-card">
	<div class="rm-card-head"><h2><?php esc_html_e( 'DNS check (SPF · DKIM · DMARC)', 'rok-mail' ); ?></h2></div>
	<form id="rm-dns-form" class="rm-inline-form">
		<input type="text" id="rm-dns-domain" class="regular-text" value="<?php echo esc_attr( $from_domain ? $from_domain : $site_domain ); ?>" placeholder="yourdomain.com">
		<button type="submit" class="button rm-btn-primary"><?php esc_html_e( 'Run check', 'rok-mail' ); ?></button>
	</form>
	<ul class="rm-checks" id="rm-dns-result" hidden></ul>
	<p class="description"><?php esc_html_e( 'DKIM is checked against common selectors only (google, selector1/2, default, k1, zoho, brevo…). “Not found” can simply mean your provider uses another selector.', 'rok-mail' ); ?></p>
</div>

<div class="rm-card">
	<div class="rm-card-head"><h2><?php esc_html_e( 'Inbox checklist', 'rok-mail' ); ?></h2></div>

	<div class="rm-grid rm-grid-2">
		<div class="rm-tip">
			<h3>1. SPF</h3>
			<p><?php esc_html_e( 'A DNS TXT record on your domain listing the servers allowed to send for it. Keep exactly ONE SPF record and include your provider:', 'rok-mail' ); ?></p>
			<pre class="rm-code">Google Workspace : v=spf1 include:_spf.google.com ~all
Microsoft 365    : v=spf1 include:spf.protection.outlook.com ~all
Brevo            : v=spf1 include:spf.brevo.com ~all
cPanel / host    : v=spf1 +a +mx include:your-host-spf ~all</pre>
		</div>
		<div class="rm-tip">
			<h3>2. DKIM</h3>
			<p><?php esc_html_e( 'A cryptographic signature that proves the message was not altered. Generate the key in your provider (Google Admin → Gmail → Authenticate email, Microsoft 365 Defender → DKIM, Brevo → Domains, cPanel → Email Deliverability) and publish the TXT/CNAME records they give you.', 'rok-mail' ); ?></p>
		</div>
		<div class="rm-tip">
			<h3>3. DMARC</h3>
			<p><?php esc_html_e( 'Tells receivers what to do when SPF/DKIM fail. Start in monitoring mode, then tighten:', 'rok-mail' ); ?></p>
			<pre class="rm-code">Host : _dmarc
Type : TXT
Value: v=DMARC1; p=none; rua=mailto:dmarc@<?php echo esc_html( $site_domain ); ?></pre>
			<p class="description"><?php esc_html_e( 'After a few weeks of clean reports move to p=quarantine, then p=reject.', 'rok-mail' ); ?></p>
		</div>
		<div class="rm-tip">
			<h3><?php esc_html_e( '4. Match From Email with the sending account', 'rok-mail' ); ?></h3>
			<p><?php esc_html_e( 'The From address must belong to the account or domain you authenticate with. Sending “From: you@yourdomain.com” through someone else’s server without authorisation fails DMARC and lands in spam.', 'rok-mail' ); ?></p>
		</div>
		<div class="rm-tip">
			<h3><?php esc_html_e( '5. Avoid free / unverified sender mismatches', 'rok-mail' ); ?></h3>
			<p><?php esc_html_e( 'Never use a visitor’s address, or a gmail.com / yahoo.com address, as From unless you send through that very provider. Enable “Force From Email” — Rok Mailer moves the visitor’s address to Reply-To.', 'rok-mail' ); ?></p>
		</div>
		<div class="rm-tip">
			<h3><?php esc_html_e( '6. Content & reputation', 'rok-mail' ); ?></h3>
			<p><?php esc_html_e( 'Use a clear subject, avoid ALL CAPS and spammy phrases, include a plain-text alternative, keep links to your own domain, and make sure your domain has a valid reverse-DNS / MX. Test your score with mail-tester.com.', 'rok-mail' ); ?></p>
		</div>
	</div>
</div>
