<?php
/**
 * Settings storage, mailer registry, constants overrides and connection resolving.
 *
 * Mailer labels here are brand names and are intentionally not translated, so this
 * class can safely be used very early (before translations load).
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Settings {

	const OPTION          = 'rok_mail_settings';
	const MAX_CONNECTIONS = 10;
	const MAX_RULES       = 20;

	private static $cache = null;

	/**
	 * Mailer registry (order = order of the logo cards).
	 *
	 * type: smtp | api | oauth. "fields" lists the credential inputs a mailer needs.
	 */
	public static function mailers() {
		$ses_regions = array();
		foreach ( array( 'us-east-1', 'us-east-2', 'us-west-1', 'us-west-2', 'eu-west-1', 'eu-west-2', 'eu-west-3', 'eu-central-1', 'eu-north-1', 'eu-south-1', 'ap-south-1', 'ap-southeast-1', 'ap-southeast-2', 'ap-northeast-1', 'ap-northeast-2', 'ca-central-1', 'sa-east-1', 'me-south-1', 'af-south-1' ) as $r ) {
			$ses_regions[ $r ] = $r;
		}
		$us_eu = array(
			'us' => 'US',
			'eu' => 'EU',
		);

		return array(
			'sendlayer'     => array(
				'label'    => 'SendLayer',
				'short'    => 'SendLayer',
				'type'     => 'api',
				'logo'     => 'sendlayer.svg',
				'fields'   => array( 'api_key' ),
				'required' => array( 'api_key' ),
			),
			'smtpcom'       => array(
				'label'        => 'SMTP.com',
				'short'        => 'SMTP.com',
				'type'         => 'api',
				'logo'         => 'smtp-com.svg',
				'fields'       => array( 'api_key', 'domain' ),
				'required'     => array( 'api_key', 'domain' ),
				'domain_label' => 'Sender name (channel)',
			),
			'brevo'         => array(
				'label'    => 'Brevo',
				'short'    => 'Brevo API',
				'type'     => 'api',
				'logo'     => 'brevo.svg',
				'fields'   => array( 'api_key' ),
				'required' => array( 'api_key' ),
			),
			'amazonses'     => array(
				'label'        => 'Amazon SES',
				'short'        => 'Amazon SES',
				'type'         => 'api',
				'logo'         => 'aws.svg',
				'fields'       => array( 'api_key', 'api_secret', 'region' ),
				'required'     => array( 'api_key', 'api_secret', 'region' ),
				'key_label'    => 'Access Key ID',
				'secret_label' => 'Secret Access Key',
				'regions'      => $ses_regions,
			),
			'elasticemail'  => array(
				'label'    => 'Elastic Email',
				'short'    => 'Elastic Email',
				'type'     => 'api',
				'logo'     => 'elasticemail.svg',
				'fields'   => array( 'api_key' ),
				'required' => array( 'api_key' ),
			),
			'google_api'    => array(
				'label' => 'Google / Gmail (OAuth)',
				'short' => 'Gmail API (OAuth)',
				'type'  => 'oauth',
				'oauth' => 'google',
				'logo'  => 'google.svg',
			),
			'mailgun'       => array(
				'label'        => 'Mailgun',
				'short'        => 'Mailgun',
				'type'         => 'api',
				'logo'         => 'mailgun.svg',
				'fields'       => array( 'api_key', 'domain', 'region' ),
				'required'     => array( 'api_key', 'domain' ),
				'domain_label' => 'Sending domain',
				'regions'      => $us_eu,
			),
			'mailjet'       => array(
				'label'        => 'Mailjet',
				'short'        => 'Mailjet',
				'type'         => 'api',
				'logo'         => 'mailjet.svg',
				'fields'       => array( 'api_key', 'api_secret' ),
				'required'     => array( 'api_key', 'api_secret' ),
				'key_label'    => 'API Key',
				'secret_label' => 'Secret Key',
			),
			'mailersend'    => array(
				'label'    => 'MailerSend',
				'short'    => 'MailerSend',
				'type'     => 'api',
				'logo'     => 'mailersend.svg',
				'fields'   => array( 'api_key' ),
				'required' => array( 'api_key' ),
			),
			'mandrill'      => array(
				'label'    => 'Mandrill',
				'short'    => 'Mandrill',
				'type'     => 'api',
				'logo'     => 'mandrill.svg',
				'fields'   => array( 'api_key' ),
				'required' => array( 'api_key' ),
			),
			'microsoft_api' => array(
				'label' => 'Microsoft 365 / Outlook (OAuth)',
				'short' => 'Outlook API (OAuth)',
				'type'  => 'oauth',
				'oauth' => 'microsoft',
				'logo'  => 'microsoft.svg',
			),
			'postmark'      => array(
				'label'     => 'Postmark',
				'short'     => 'Postmark',
				'type'      => 'api',
				'logo'      => 'postmark.svg',
				'fields'    => array( 'api_key' ),
				'required'  => array( 'api_key' ),
				'key_label' => 'Server API Token',
			),
			'resend'        => array(
				'label'    => 'Resend',
				'short'    => 'Resend',
				'type'     => 'api',
				'logo'     => 'resend.svg',
				'fields'   => array( 'api_key' ),
				'required' => array( 'api_key' ),
			),
			'sendgrid'      => array(
				'label'    => 'SendGrid',
				'short'    => 'SendGrid',
				'type'     => 'api',
				'logo'     => 'sendgrid.svg',
				'fields'   => array( 'api_key' ),
				'required' => array( 'api_key' ),
			),
			'smtp2go'       => array(
				'label'    => 'SMTP2GO',
				'short'    => 'SMTP2GO',
				'type'     => 'api',
				'logo'     => 'smtp2go.svg',
				'fields'   => array( 'api_key' ),
				'required' => array( 'api_key' ),
			),
			'sparkpost'     => array(
				'label'    => 'SparkPost',
				'short'    => 'SparkPost',
				'type'     => 'api',
				'logo'     => 'sparkpost.svg',
				'fields'   => array( 'api_key', 'region' ),
				'required' => array( 'api_key' ),
				'regions'  => $us_eu,
			),
			'zoho'          => array(
				'label' => 'Zoho Mail',
				'short' => 'Zoho Mail (SMTP)',
				'type'  => 'smtp',
				'logo'  => 'zoho.svg',
				'host'  => 'smtp.zoho.com',
				'port'  => 587,
				'enc'   => 'tls',
				'auth'  => 1,
			),
			'outlook'       => array(
				'label' => 'Outlook (SMTP)',
				'short' => 'Outlook / Microsoft 365 (SMTP)',
				'type'  => 'smtp',
				'logo'  => 'microsoft.svg',
				'host'  => 'smtp.office365.com',
				'port'  => 587,
				'enc'   => 'tls',
				'auth'  => 1,
			),
			'gmail_smtp'    => array(
				'label' => 'Gmail (App Password)',
				'short' => 'Gmail (App Password)',
				'type'  => 'smtp',
				'logo'  => 'google.svg',
				'host'  => 'smtp.gmail.com',
				'port'  => 587,
				'enc'   => 'tls',
				'auth'  => 1,
			),
			'custom'        => array(
				'label' => 'Other SMTP',
				'short' => 'Custom SMTP',
				'type'  => 'smtp',
				'logo'  => 'smtp.svg',
			),
		);
	}

	public static function connection_defaults() {
		return array(
			'mailer'     => '',
			'host'       => '',
			'port'       => 587,
			'encryption' => 'tls',
			'auth'       => 1,
			'user'       => '',
			'pass'       => '',
			'api_key'    => '',
			'api_secret' => '',
			'domain'     => '',
			'region'     => '',
		);
	}

	public static function defaults() {
		return array(
			'general'     => array(
				'from_email'         => '',
				'from_name'          => '',
				'force_from_email'   => 1,
				'force_from_name'    => 1,
				'return_path'        => 1,
				'enable_logging'     => 1,
				'log_content'        => 1,
				'save_attachments'   => 0,
				'track_opens'        => 0,
				'track_clicks'       => 0,
				'log_retention_days' => 90,
				'auto_retry'         => 0,
				'retry_max'          => 3,
				'do_not_send'        => 0,
				'weekly_summary'     => 0,
				'summary_to'         => '',
				'dashboard_widget'   => 1,
				'delete_data'        => 0,
			),
			'primary'     => self::connection_defaults(),
			'backup'      => array_merge( self::connection_defaults(), array( 'enabled' => 0 ) ),
			'connections' => array(),
			'routing'     => array(
				'enabled' => 0,
				'rules'   => array(),
			),
			'google'      => array(
				'client_id'     => '',
				'client_secret' => '',
				'refresh_token' => '',
				'connected_at'  => 0,
			),
			'microsoft'   => array(
				'client_id'     => '',
				'client_secret' => '',
				'tenant'        => 'common',
				'refresh_token' => '',
				'connected_at'  => 0,
			),
			'alerts'      => array(
				'on_fail'         => 0,
				'email_enabled'   => 0,
				'email_to'        => '',
				'slack_enabled'   => 0,
				'slack_url'       => '',
				'discord_enabled' => 0,
				'discord_url'     => '',
				'teams_enabled'   => 0,
				'teams_url'       => '',
				'webhook_enabled' => 0,
				'webhook_url'     => '',
				'twilio_enabled'  => 0,
				'twilio_sid'      => '',
				'twilio_token'    => '',
				'twilio_from'     => '',
				'twilio_to'       => '',
			),
			'controls'    => array(
				'disable_new_user_admin'    => 0,
				'disable_new_user_user'     => 0,
				'disable_password_change'   => 0,
				'disable_email_change'      => 0,
				'disable_comment_author'    => 0,
				'disable_comment_moderator' => 0,
				'disable_update_core'       => 0,
				'disable_update_plugin'     => 0,
				'disable_update_theme'      => 0,
			),
		);
	}

	/**
	 * Fields that are stored encrypted.
	 */
	public static function secret_fields() {
		return array( 'pass', 'api_key', 'api_secret', 'client_secret', 'refresh_token', 'slack_url', 'discord_url', 'teams_url', 'webhook_url', 'twilio_token' );
	}

	/**
	 * Fields a routing rule can test, and the operators it can use.
	 */
	public static function routing_fields() {
		return array( 'subject', 'to', 'from_email', 'from_name', 'body', 'source' );
	}

	public static function routing_operators() {
		return array( 'contains', 'not_contains', 'equals', 'not_equals', 'starts', 'ends' );
	}

	/**
	 * wp-config.php constants that can override stored values (first match wins).
	 */
	private static function constant_map() {
		return array(
			'general.from_email'     => array( 'ROK_MAIL_FROM_EMAIL' ),
			'general.from_name'      => array( 'ROK_MAIL_FROM_NAME' ),
			'primary.user'           => array( 'ROK_MAIL_SMTP_USER' ),
			'primary.pass'           => array( 'ROK_MAIL_SMTP_PASS' ),
			'primary.api_key'        => array( 'ROK_MAIL_API_KEY', 'ROK_MAIL_BREVO_API_KEY' ),
			'primary.api_secret'     => array( 'ROK_MAIL_API_SECRET' ),
			'backup.user'            => array( 'ROK_MAIL_BACKUP_SMTP_USER' ),
			'backup.pass'            => array( 'ROK_MAIL_BACKUP_SMTP_PASS' ),
			'backup.api_key'         => array( 'ROK_MAIL_BACKUP_API_KEY', 'ROK_MAIL_BACKUP_BREVO_API_KEY' ),
			'backup.api_secret'      => array( 'ROK_MAIL_BACKUP_API_SECRET' ),
			'google.client_id'       => array( 'ROK_MAIL_GOOGLE_CLIENT_ID' ),
			'google.client_secret'   => array( 'ROK_MAIL_GOOGLE_CLIENT_SECRET' ),
			'google.refresh_token'   => array( 'ROK_MAIL_GOOGLE_REFRESH_TOKEN' ),
			'microsoft.client_id'    => array( 'ROK_MAIL_MS_CLIENT_ID' ),
			'microsoft.client_secret' => array( 'ROK_MAIL_MS_CLIENT_SECRET' ),
			'microsoft.refresh_token' => array( 'ROK_MAIL_MS_REFRESH_TOKEN' ),
		);
	}

	/**
	 * The constant that currently locks a field (or the first candidate name, for display).
	 */
	public static function constant_name( $section, $field ) {
		$map = self::constant_map();
		$key = $section . '.' . $field;
		if ( ! isset( $map[ $key ] ) ) {
			return null;
		}
		foreach ( $map[ $key ] as $name ) {
			if ( defined( $name ) && '' !== (string) constant( $name ) ) {
				return $name;
			}
		}
		return $map[ $key ][0];
	}

	public static function is_locked( $section, $field ) {
		$name = self::constant_name( $section, $field );
		return $name && defined( $name ) && '' !== (string) constant( $name );
	}

	/**
	 * Raw stored settings (secrets still encrypted).
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved = get_option( self::OPTION, array() );
			if ( ! is_array( $saved ) ) {
				$saved = array();
			}
			$merged = array();
			foreach ( self::defaults() as $section => $values ) {
				$current            = isset( $saved[ $section ] ) && is_array( $saved[ $section ] ) ? $saved[ $section ] : array();
				$merged[ $section ] = wp_parse_args( $current, $values );
			}
			self::$cache = $merged;
		}
		return self::$cache;
	}

	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Decrypt secrets and apply constants to one flat array of fields.
	 */
	private static function unlock( $section, $data ) {
		foreach ( $data as $field => $value ) {
			if ( is_array( $value ) ) {
				continue;
			}
			if ( self::is_locked( $section, $field ) ) {
				$data[ $field ] = (string) constant( self::constant_name( $section, $field ) );
			} elseif ( in_array( $field, self::secret_fields(), true ) ) {
				$data[ $field ] = Rok_Mail_Crypto::decrypt( $value );
			}
		}
		return $data;
	}

	/**
	 * One section with secrets decrypted and constants applied.
	 */
	public static function get( $section ) {
		$all  = self::all();
		$data = isset( $all[ $section ] ) ? $all[ $section ] : array();
		return self::unlock( $section, $data );
	}

	/**
	 * A connection by id: primary, backup or the id of an additional connection.
	 */
	public static function get_connection( $id ) {
		if ( 'primary' === $id || 'backup' === $id ) {
			return self::get( $id );
		}
		$all = self::all();
		if ( ! isset( $all['connections'][ $id ] ) || ! is_array( $all['connections'][ $id ] ) ) {
			return array();
		}
		$data = wp_parse_args( $all['connections'][ $id ], array_merge( self::connection_defaults(), array( 'name' => '' ) ) );
		return self::unlock( 'connections', $data );
	}

	/**
	 * Does a secret exist (stored or via constant)? Used for UI placeholders.
	 */
	public static function has_secret( $section, $field ) {
		if ( self::is_locked( $section, $field ) ) {
			return true;
		}
		$all = self::all();
		return ! empty( $all[ $section ][ $field ] );
	}

	/**
	 * Id => label list of every usable connection (used by Smart Routing).
	 */
	public static function connection_choices() {
		$all     = self::all();
		$mailers = self::mailers();
		$choices = array();

		$p_mailer = $all['primary']['mailer'];
		/* translators: %s: mailer name */
		$choices['primary'] = sprintf( __( 'Primary connection (%s)', 'rok-mail' ), isset( $mailers[ $p_mailer ] ) ? $mailers[ $p_mailer ]['short'] : __( 'not set', 'rok-mail' ) );

		$b_mailer = $all['backup']['mailer'];
		if ( ! empty( $all['backup']['enabled'] ) && isset( $mailers[ $b_mailer ] ) ) {
			/* translators: %s: mailer name */
			$choices['backup'] = sprintf( __( 'Backup connection (%s)', 'rok-mail' ), $mailers[ $b_mailer ]['short'] );
		}

		foreach ( $all['connections'] as $id => $conn ) {
			$mailer = isset( $conn['mailer'] ) ? $conn['mailer'] : '';
			if ( ! isset( $mailers[ $mailer ] ) ) {
				continue;
			}
			$name            = isset( $conn['name'] ) && '' !== $conn['name'] ? $conn['name'] : __( 'Connection', 'rok-mail' );
			$choices[ $id ]  = $name . ' (' . $mailers[ $mailer ]['short'] . ')';
		}
		return $choices;
	}

	/**
	 * Turn a connection id into a ready-to-use connection array, or null if it
	 * is disabled / incomplete.
	 */
	public static function resolve( $id ) {
		$c = self::get_connection( $id );
		if ( ! $c ) {
			return null;
		}
		if ( 'backup' === $id && empty( $c['enabled'] ) ) {
			return null;
		}
		$mailers = self::mailers();
		$mailer  = isset( $c['mailer'] ) ? $c['mailer'] : '';
		if ( ! isset( $mailers[ $mailer ] ) ) {
			return null;
		}
		$def = $mailers[ $mailer ];
		$r   = array(
			'slot'   => $id,
			'mailer' => $mailer,
			'label'  => $def['short'],
			'type'   => $def['type'],
		);
		if ( 'primary' !== $id && 'backup' !== $id && ! empty( $c['name'] ) ) {
			$r['label'] = $c['name'] . ' · ' . $def['short'];
		}

		if ( 'smtp' === $def['type'] ) {
			if ( 'custom' === $mailer ) {
				$r['host'] = $c['host'];
				$r['port'] = (int) $c['port'];
				$r['enc']  = $c['encryption'];
				$r['auth'] = ! empty( $c['auth'] );
			} else {
				$r['host'] = $def['host'];
				$r['port'] = $def['port'];
				$r['enc']  = $def['enc'];
				$r['auth'] = true;
			}
			$r['user'] = $c['user'];
			$r['pass'] = $c['pass'];
			if ( '' === $r['host'] ) {
				return null;
			}
			if ( $r['auth'] && ( '' === $r['user'] || '' === $r['pass'] ) ) {
				return null;
			}
			return $r;
		}

		if ( 'oauth' === $def['type'] ) {
			if ( 'google' === $def['oauth'] && ! Rok_Mail_Google::is_connected() ) {
				return null;
			}
			if ( 'microsoft' === $def['oauth'] && ! Rok_Mail_Microsoft::is_connected() ) {
				return null;
			}
			return $r;
		}

		// API mailers.
		foreach ( $def['required'] as $field ) {
			if ( ! isset( $c[ $field ] ) || '' === $c[ $field ] ) {
				return null;
			}
		}
		$r['api_key']    = $c['api_key'];
		$r['api_secret'] = $c['api_secret'];
		$r['domain']     = $c['domain'];
		$region          = $c['region'];
		if ( ( '' === $region || ! isset( $def['regions'][ $region ] ) ) && ! empty( $def['regions'] ) ) {
			$keys   = array_keys( $def['regions'] );
			$region = $keys[0];
		}
		$r['region'] = $region;
		return $r;
	}

	/* ------------------------------------------------------------------ sanitising */

	private static function sanitize_connection( $c, $base, $lock_section ) {
		$mailers = self::mailers();
		$mailer  = isset( $c['mailer'] ) ? sanitize_key( $c['mailer'] ) : '';
		if ( ! isset( $mailers[ $mailer ] ) ) {
			$mailer = '';
		}
		$base['mailer'] = $mailer;

		$locked = static function ( $field ) use ( $lock_section ) {
			return '' !== $lock_section && Rok_Mail_Settings::is_locked( $lock_section, $field );
		};

		if ( isset( $c['host'] ) ) {
			$host = trim( (string) $c['host'] );
			$host = preg_replace( '#^[a-zA-Z]+://#', '', $host );
			$host = preg_replace( '#[:/].*$#', '', $host ); // Drop ":587" or "/path" if someone pasted them.
			$base['host'] = preg_replace( '/[^a-zA-Z0-9\.\-]/', '', $host );
		}
		if ( isset( $c['port'] ) ) {
			$port         = absint( $c['port'] );
			$base['port'] = ( $port < 1 || $port > 65535 ) ? 587 : $port;
		}
		if ( isset( $c['encryption'] ) ) {
			$enc                = sanitize_key( $c['encryption'] );
			$base['encryption'] = in_array( $enc, array( 'none', 'ssl', 'tls' ), true ) ? $enc : 'tls';
		}
		$base['auth'] = empty( $c['auth'] ) ? 0 : 1;

		if ( isset( $c['user'] ) && ! $locked( 'user' ) ) {
			$base['user'] = sanitize_text_field( $c['user'] );
		}
		if ( isset( $c['pass'] ) && '' !== $c['pass'] && ! $locked( 'pass' ) ) {
			$pass = trim( (string) $c['pass'] );
			if ( 'gmail_smtp' === $mailer ) {
				$pass = preg_replace( '/\s+/', '', $pass ); // Google shows app passwords with spaces.
			}
			$base['pass'] = Rok_Mail_Crypto::encrypt( $pass );
		}
		foreach ( array( 'api_key', 'api_secret' ) as $secret ) {
			if ( isset( $c[ $secret ] ) && '' !== $c[ $secret ] && ! $locked( $secret ) ) {
				$base[ $secret ] = Rok_Mail_Crypto::encrypt( trim( (string) $c[ $secret ] ) );
			}
		}
		if ( isset( $c['domain'] ) ) {
			$base['domain'] = preg_replace( '/[^a-zA-Z0-9\.\-_ ]/', '', trim( (string) $c['domain'] ) );
		}
		if ( isset( $c['region'] ) ) {
			$base['region'] = preg_replace( '/[^a-z0-9\-]/', '', strtolower( (string) $c['region'] ) );
		}
		return $base;
	}

	/**
	 * Validate + sanitise submitted settings. Blank secret fields keep the stored value.
	 */
	public static function sanitize( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$out = self::all();

		// General.
		$g = isset( $raw['general'] ) && is_array( $raw['general'] ) ? $raw['general'] : array();
		if ( ! self::is_locked( 'general', 'from_email' ) ) {
			$out['general']['from_email'] = isset( $g['from_email'] ) ? sanitize_email( $g['from_email'] ) : '';
		}
		if ( ! self::is_locked( 'general', 'from_name' ) ) {
			$out['general']['from_name'] = isset( $g['from_name'] ) ? sanitize_text_field( $g['from_name'] ) : '';
		}
		foreach ( array( 'force_from_email', 'force_from_name', 'return_path', 'enable_logging', 'log_content', 'save_attachments', 'track_opens', 'track_clicks', 'auto_retry', 'do_not_send', 'weekly_summary', 'dashboard_widget', 'delete_data' ) as $flag ) {
			$out['general'][ $flag ] = empty( $g[ $flag ] ) ? 0 : 1;
		}
		$out['general']['log_retention_days'] = isset( $g['log_retention_days'] ) ? min( 3650, absint( $g['log_retention_days'] ) ) : 0;
		$retry                                = isset( $g['retry_max'] ) ? absint( $g['retry_max'] ) : 3;
		$out['general']['retry_max']          = max( 1, min( 10, $retry ) );
		$out['general']['summary_to']         = isset( $g['summary_to'] ) ? sanitize_email( $g['summary_to'] ) : '';

		// Primary + backup.
		foreach ( array( 'primary', 'backup' ) as $slot ) {
			$c            = isset( $raw[ $slot ] ) && is_array( $raw[ $slot ] ) ? $raw[ $slot ] : array();
			$out[ $slot ] = self::sanitize_connection( $c, $out[ $slot ], $slot );
			if ( 'backup' === $slot ) {
				$out['backup']['enabled'] = empty( $c['enabled'] ) ? 0 : 1;
			}
		}

		// Additional connections.
		$extras = array();
		$posted = isset( $raw['connections'] ) && is_array( $raw['connections'] ) ? $raw['connections'] : array();
		foreach ( $posted as $id => $c ) {
			$id = sanitize_key( $id );
			if ( ! is_array( $c ) || ! preg_match( '/^c[a-z0-9]{4,12}$/', $id ) || count( $extras ) >= self::MAX_CONNECTIONS ) {
				continue;
			}
			$base = isset( $out['connections'][ $id ] ) && is_array( $out['connections'][ $id ] )
				? wp_parse_args( $out['connections'][ $id ], array_merge( self::connection_defaults(), array( 'name' => '' ) ) )
				: array_merge( self::connection_defaults(), array( 'name' => '' ) );
			$base         = self::sanitize_connection( $c, $base, '' );
			$name         = isset( $c['name'] ) ? sanitize_text_field( $c['name'] ) : '';
			$base['name'] = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 60 ) : substr( $name, 0, 60 );
			$extras[ $id ] = $base;
		}
		// Only touch the list when the connections form was part of the submission.
		if ( isset( $raw['connections_present'] ) ) {
			$out['connections'] = $extras;
		}

		// Smart routing.
		$r = isset( $raw['routing'] ) && is_array( $raw['routing'] ) ? $raw['routing'] : array();
		if ( isset( $raw['routing_present'] ) ) {
			$out['routing']['enabled'] = empty( $r['enabled'] ) ? 0 : 1;
			$valid                     = array_merge( array( 'primary', 'backup' ), array_keys( $out['connections'] ) );
			$rules                     = array();
			$posted_rules              = isset( $r['rules'] ) && is_array( $r['rules'] ) ? $r['rules'] : array();
			foreach ( $posted_rules as $rule ) {
				if ( ! is_array( $rule ) || count( $rules ) >= self::MAX_RULES ) {
					continue;
				}
				$conn  = isset( $rule['connection'] ) ? sanitize_key( $rule['connection'] ) : '';
				$field = isset( $rule['field'] ) ? sanitize_key( $rule['field'] ) : '';
				$op    = isset( $rule['op'] ) ? sanitize_key( $rule['op'] ) : '';
				$value = isset( $rule['value'] ) ? sanitize_text_field( $rule['value'] ) : '';
				if ( '' === $value || ! in_array( $conn, $valid, true ) || ! in_array( $field, self::routing_fields(), true ) || ! in_array( $op, self::routing_operators(), true ) ) {
					continue;
				}
				$rules[] = array(
					'connection' => $conn,
					'conditions' => array(
						array(
							'field' => $field,
							'op'    => $op,
							'value' => $value,
						),
					),
				);
			}
			$out['routing']['rules'] = $rules;
		}

		// Google + Microsoft OAuth credentials.
		$gg = isset( $raw['google'] ) && is_array( $raw['google'] ) ? $raw['google'] : array();
		if ( isset( $gg['client_id'] ) && ! self::is_locked( 'google', 'client_id' ) ) {
			$new_id = sanitize_text_field( $gg['client_id'] );
			if ( $new_id !== $out['google']['client_id'] ) {
				$out['google']['refresh_token'] = ''; // A different OAuth client makes the old token useless.
				$out['google']['connected_at']  = 0;
			}
			$out['google']['client_id'] = $new_id;
		}
		if ( isset( $gg['client_secret'] ) && '' !== $gg['client_secret'] && ! self::is_locked( 'google', 'client_secret' ) ) {
			$out['google']['client_secret'] = Rok_Mail_Crypto::encrypt( trim( (string) $gg['client_secret'] ) );
		}

		$ms = isset( $raw['microsoft'] ) && is_array( $raw['microsoft'] ) ? $raw['microsoft'] : array();
		if ( isset( $ms['client_id'] ) && ! self::is_locked( 'microsoft', 'client_id' ) ) {
			$new_id = sanitize_text_field( $ms['client_id'] );
			if ( $new_id !== $out['microsoft']['client_id'] ) {
				$out['microsoft']['refresh_token'] = '';
				$out['microsoft']['connected_at']  = 0;
			}
			$out['microsoft']['client_id'] = $new_id;
		}
		if ( isset( $ms['client_secret'] ) && '' !== $ms['client_secret'] && ! self::is_locked( 'microsoft', 'client_secret' ) ) {
			$out['microsoft']['client_secret'] = Rok_Mail_Crypto::encrypt( trim( (string) $ms['client_secret'] ) );
		}
		if ( isset( $ms['tenant'] ) ) {
			$tenant                      = preg_replace( '/[^a-zA-Z0-9\.\-]/', '', trim( (string) $ms['tenant'] ) );
			$out['microsoft']['tenant'] = '' !== $tenant ? $tenant : 'common';
		}

		// Alerts.
		if ( isset( $raw['alerts_present'] ) ) {
			$a = isset( $raw['alerts'] ) && is_array( $raw['alerts'] ) ? $raw['alerts'] : array();
			foreach ( array( 'on_fail', 'email_enabled', 'slack_enabled', 'discord_enabled', 'teams_enabled', 'webhook_enabled', 'twilio_enabled' ) as $flag ) {
				$out['alerts'][ $flag ] = empty( $a[ $flag ] ) ? 0 : 1;
			}
			$emails = array();
			if ( isset( $a['email_to'] ) ) {
				foreach ( explode( ',', (string) $a['email_to'] ) as $email ) {
					$email = sanitize_email( trim( $email ) );
					if ( $email ) {
						$emails[] = $email;
					}
				}
			}
			$out['alerts']['email_to'] = implode( ',', array_slice( $emails, 0, 5 ) );
			foreach ( array( 'slack_url', 'discord_url', 'teams_url', 'webhook_url' ) as $url_field ) {
				if ( isset( $a[ $url_field ] ) && '' !== trim( (string) $a[ $url_field ] ) ) {
					$url = esc_url_raw( trim( (string) $a[ $url_field ] ), array( 'https', 'http' ) );
					if ( $url ) {
						$out['alerts'][ $url_field ] = Rok_Mail_Crypto::encrypt( $url );
					}
				}
			}
			foreach ( array( 'twilio_sid', 'twilio_from', 'twilio_to' ) as $text_field ) {
				if ( isset( $a[ $text_field ] ) ) {
					$out['alerts'][ $text_field ] = preg_replace( '/[^A-Za-z0-9\+]/', '', (string) $a[ $text_field ] );
				}
			}
			if ( isset( $a['twilio_token'] ) && '' !== $a['twilio_token'] ) {
				$out['alerts']['twilio_token'] = Rok_Mail_Crypto::encrypt( trim( (string) $a['twilio_token'] ) );
			}
		}

		// Email controls.
		if ( isset( $raw['controls_present'] ) ) {
			$cc = isset( $raw['controls'] ) && is_array( $raw['controls'] ) ? $raw['controls'] : array();
			foreach ( array_keys( self::defaults()['controls'] ) as $flag ) {
				$out['controls'][ $flag ] = empty( $cc[ $flag ] ) ? 0 : 1;
			}
		}

		return $out;
	}

	public static function save( $data ) {
		update_option( self::OPTION, $data );
		self::flush_cache();
		delete_transient( 'rok_mail_google_token' );
		delete_transient( 'rok_mail_ms_token' );
	}

	/**
	 * Merge fields into one OAuth section (used by the OAuth flows).
	 */
	public static function update_section( $section, $fields ) {
		$all             = self::all();
		$all[ $section ] = array_merge( $all[ $section ], $fields );
		self::save( $all );
	}

	public static function update_google( $fields ) {
		self::update_section( 'google', $fields );
	}

	public static function update_microsoft( $fields ) {
		self::update_section( 'microsoft', $fields );
	}

	/**
	 * Settings that are safe to export (no secrets, no tokens).
	 */
	public static function export() {
		$all = self::all();
		$out = array();
		foreach ( $all as $section => $values ) {
			if ( in_array( $section, array( 'google' ), true ) ) {
				continue;
			}
			if ( 'microsoft' === $section ) {
				$out['microsoft'] = array( 'tenant' => $values['tenant'] );
				continue;
			}
			if ( 'connections' === $section ) {
				$out['connections'] = array();
				foreach ( $values as $id => $conn ) {
					$out['connections'][ $id ] = self::strip_secrets( $conn );
				}
				$out['connections_present'] = 1;
				continue;
			}
			$out[ $section ] = self::strip_secrets( $values );
		}
		unset( $out['general']['delete_data'] );
		$out['routing_present']  = 1;
		$out['alerts_present']   = 1;
		$out['controls_present'] = 1;
		return $out;
	}

	private static function strip_secrets( $values ) {
		foreach ( self::secret_fields() as $field ) {
			unset( $values[ $field ] );
		}
		return $values;
	}

	/**
	 * Names of stored secrets that cannot be decrypted any more (site keys changed).
	 *
	 * @return string[] Human readable locations.
	 */
	public static function broken_secrets() {
		$all    = self::all();
		$broken = array();
		$check  = static function ( $label, $values ) use ( &$broken ) {
			foreach ( Rok_Mail_Settings::secret_fields() as $field ) {
				if ( isset( $values[ $field ] ) && is_string( $values[ $field ] ) && '' !== $values[ $field ] && ! Rok_Mail_Crypto::can_decrypt( $values[ $field ] ) ) {
					$broken[] = $label;
					return;
				}
			}
		};
		$check( 'primary', $all['primary'] );
		$check( 'backup', $all['backup'] );
		foreach ( $all['connections'] as $id => $conn ) {
			$check( 'connection ' . $id, $conn );
		}
		$check( 'google', $all['google'] );
		$check( 'microsoft', $all['microsoft'] );
		$check( 'alerts', $all['alerts'] );
		return $broken;
	}
}
