=== Rok Mailer ===
Contributors: rokonline
Tags: smtp, email, gmail, outlook, sendgrid, mailgun, brevo, amazon ses, email log, deliverability
Requires at least: 5.7
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free, reliable WordPress email delivery: 19 mailers, backup failover, smart routing, email logs with resend, open/click tracking, reports, failure alerts and a deliverability checker.

== Description ==

Rok Mailer replaces PHP mail() so contact-form, WooCommerce and WordPress emails reach the inbox instead of spam. Every feature is free.

= Mailers (pick by logo) =

SendLayer, SMTP.com, Brevo, Amazon SES, Elastic Email, Google / Gmail (OAuth API), Mailgun, Mailjet, MailerSend, Mandrill, Microsoft 365 / Outlook (OAuth API), Postmark, Resend, SendGrid, SMTP2GO, SparkPost, Zoho Mail (SMTP), Outlook (SMTP), Gmail (App Password) and any custom SMTP server (cPanel, domain mail, any host).

= Reliability =

* Backup connection: if the main mailer fails, the email is delivered through the backup automatically.
* Additional connections: save up to 10 extra provider connections.
* Smart Routing: send emails through different connections by subject, recipient, From address, message text or the plugin that sent them.
* Automatic retry of failed emails (every 15 minutes, up to 10 tries).
* Resend a single email, selected emails, or all failed emails from the log.
* Optional protected storage of attachments so resend and retry include the files.

= Email log =

* Logs every sent and failed email with status, mailer, error and the plugin / theme that sent it.
* View the stored message (safe sandboxed preview), download as .eml.
* Search and filter by status, date range and text; bulk delete and bulk resend.
* Open tracking and click tracking for HTML emails.
* Automatic log clean-up (retention days) and CSV export.

= Reports and monitoring =

* Email reports for 7, 30 or 90 days: totals, success rate, opens, clicks, daily chart, top mailers, senders and subjects.
* Weekly summary email.
* Dashboard widget.
* Failure alerts by email, Slack, Discord, Microsoft Teams, SMS (Twilio) or custom webhook, throttled to one alert per 5 minutes.

= Control and deliverability =

* Force From Email / From Name, Return Path, original sender kept as Reply-To.
* Email Controls: switch off nine WordPress notification emails (new user, password change, email change, comment, automatic update emails).
* "Do not send" mode for staging sites.
* Email test (plain or HTML) with plain-language diagnostics and redacted SMTP debug output.
* SPF / DKIM / DMARC live DNS check and an inbox checklist.
* Import / export settings (secrets are never exported).

= Security =

* Passwords, API keys and tokens are encrypted (AES-256 + HMAC) with keys derived from your wp-config.php salts. Optional wp-config.php constants override any secret.
* Capability and nonce checks on every action, signed tracking links, OAuth state validation, protected attachment folder.
* Warns you if saved secrets can no longer be decrypted (for example after changing salts during a migration).

Works with Elementor Forms, Contact Form 7, WPForms, WooCommerce and anything that uses wp_mail().

= Notes =

* Gmail (OAuth) and Microsoft 365 (OAuth) need your own Google / Azure app credentials (guided in the settings).
* Open/click tracking may require recipient consent in some countries.
* Provider logos belong to their respective owners and are used only to identify the services.
* Not included: WordPress multisite network-wide settings, XLSX / PDF log export.

== Installation ==

1. Upload the plugin and activate it.
2. Open Rok Mailer → Settings, click a mailer logo and enter its details.
3. Open Rok Mailer → Email Test and send a test email.

== Changelog ==

= 2.0.0 =
* New: logo-card mailer picker with 19 mailers (SendLayer, SMTP.com, Amazon SES, Elastic Email, Mailgun, Mailjet, MailerSend, Mandrill, Microsoft 365 OAuth, Postmark, Resend, SendGrid, SMTP2GO, SparkPost, Zoho and more).
* New: WordPress sidebar submenu (Dashboard, Settings, Email Test, Email Logs, Email Reports, Deliverability, Tools).
* New: additional connections, Smart Routing, automatic retry, bulk resend, resend all failed.
* New: open/click tracking, saved attachments, sender (plugin) detection, .eml download, date filter.
* New: email reports, weekly summary, dashboard widget.
* New: failure alerts (email, Slack, Discord, Teams, Twilio SMS, webhook).
* New: email controls, do-not-send mode, settings import/export, return path option.
* Fix: resend no longer exposes Bcc recipients; locked wp-config fields are no longer wiped on save; UTF-8 safe log truncation; PHP 8.4 CSV export; host field accepts host:port; clearer error hints.
* Security: separate encryption and MAC keys (old secrets keep working), notice when secrets cannot be decrypted.
* Default log retention for new installs is 90 days.

= 1.0.2 =
* Plugin renamed to Rok Mailer.

= 1.0.1 =
* Admin pages now use the full available width.

= 1.0.0 =
* Initial release.
