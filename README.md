# Rok Mailer

Free, reliable WordPress email delivery by [Rok Online](https://rokonline.com/).
Replaces PHP `mail()` with a real mail provider, so contact-form, WooCommerce and WordPress emails reach the inbox instead of spam.

---

## Features

### 19 mailers, chosen by logo

| Type | Mailers |
|------|---------|
| **API** (HTTPS, works when SMTP ports are blocked) | SendLayer, SMTP.com, Brevo, Amazon SES, Elastic Email, Mailgun, Mailjet, MailerSend, Mandrill, Postmark, Resend, SendGrid, SMTP2GO, SparkPost |
| **OAuth API** | Google / Gmail, Microsoft 365 / Outlook |
| **SMTP** | Gmail (App Password), Outlook (SMTP), Zoho Mail, any custom SMTP server |

### Reliability

- **Backup connection**: automatic failover when the main mailer fails
- **Additional connections**: up to 10 extra provider connections
- **Smart Routing**: route by subject, recipient, From email/name, message text or sending plugin (`plugin:woocommerce`, `core`, ...)
- **Automatic retry** of failed emails (15-minute cron, max retries configurable)
- **Resend** one email, selected emails or all failed emails
- **Saved attachments** (protected folder) so resend and retry include the files

### Email log

- Status, mailer, error message and **sender detection** (plugin / theme / core)
- Safe sandboxed message preview and **.eml download**
- Search and filter by status and date range; bulk delete and bulk resend
- **Open and click tracking** (signed links, HTML emails)
- Retention (auto-delete) and CSV export

### Reports and alerts

- **Email reports**: 7/30/90 days, success rate, opens/clicks, daily chart, top mailers, senders and subjects
- **Weekly summary email** and **dashboard widget**
- **Failure alerts**: email, Slack, Discord, Microsoft Teams, SMS (Twilio), custom webhook (throttled to 1 per 5 minutes)

### Control and deliverability

- Force From Email / Name, Return Path, original sender kept as Reply-To
- **Email Controls**: disable 9 WordPress notification emails
- **Do not send** mode for staging sites
- Email test (plain/HTML) with diagnostics and redacted debug output
- SPF / DKIM / DMARC live DNS check and inbox checklist
- Settings **import / export** (secrets are never exported)

### Security

- AES-256-CBC + HMAC encryption of secrets (separate keys; v1 secrets still readable)
- Optional `wp-config.php` constants override stored secrets
- Capability and nonce checks, OAuth `state`, signed tracking links, protected attachment folder
- Admin notice when stored secrets can no longer be decrypted (for example, salts changed in a migration)

---

## Installation

1. Download the latest **`rok-mailer.zip`** from the [Releases page](https://github.com/rokonlineofficial/rok-mailer/releases/latest).
2. In WordPress go to **Plugins → Add New → Upload Plugin**, upload the zip and activate it.
3. Open **Rok Mailer → Settings**, click a mailer logo and enter its details.
4. Open **Rok Mailer → Email Test** and send a test email.

**Requirements:** WordPress 5.7+, PHP 7.4+ (OpenSSL recommended).

---

## wp-config.php constants

Keep secrets out of the database (a constant always wins over the saved value):

```php
define( 'ROK_MAIL_FROM_EMAIL', 'hello@yourdomain.com' );
define( 'ROK_MAIL_FROM_NAME', 'Your Company' );

// Main connection
define( 'ROK_MAIL_SMTP_USER', '...' );
define( 'ROK_MAIL_SMTP_PASS', '...' );
define( 'ROK_MAIL_API_KEY', '...' );
define( 'ROK_MAIL_API_SECRET', '...' );

// Backup connection
define( 'ROK_MAIL_BACKUP_SMTP_USER', '...' );
define( 'ROK_MAIL_BACKUP_SMTP_PASS', '...' );
define( 'ROK_MAIL_BACKUP_API_KEY', '...' );
define( 'ROK_MAIL_BACKUP_API_SECRET', '...' );

// OAuth apps
define( 'ROK_MAIL_GOOGLE_CLIENT_ID', '...' );
define( 'ROK_MAIL_GOOGLE_CLIENT_SECRET', '...' );
define( 'ROK_MAIL_MS_CLIENT_ID', '...' );
define( 'ROK_MAIL_MS_CLIENT_SECRET', '...' );
```

---

## Notes

- Gmail and Microsoft OAuth need your own Google / Azure app (guided in **Settings → Connections**).
- Open/click tracking may require recipient consent, depending on your country.
- Provider logos belong to their respective owners and are used only to identify the services.
- All code uses the unique `rok_mail_` / `Rok_Mail_` / `ROK_MAIL_` / `rm-` prefixes to avoid conflicts with other plugins.

## Not included

- WordPress multisite network-wide settings
- XLSX / PDF log export
- Zoho Mail is SMTP-based (no Zoho API)

---

Made by [Rok Online](https://rokonline.com/)
