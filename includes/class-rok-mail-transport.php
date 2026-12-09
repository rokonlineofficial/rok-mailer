<?php
/**
 * API transports (HTTP). SMTP is handled by PHPMailer itself.
 *
 * Every send_* method receives the PHPMailer instance (already pre-processed)
 * and the resolved connection, and throws an Exception on failure.
 * Each provider follows that provider's official "send email" API.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Transport {

	/**
	 * Entry point used by the PHPMailer subclass.
	 */
	public static function send( $mail, $conn ) {
		$method = 'send_' . $conn['mailer'];
		if ( ! method_exists( __CLASS__, $method ) ) {
			throw new \Exception( 'Unknown mailer: ' . $conn['mailer'] );
		}
		self::$method( $mail, $conn );
	}

	/* ------------------------------------------------------------------ shared helpers */

	/**
	 * Provider independent view of the email.
	 */
	private static function message( $mail ) {
		$list = static function ( $addresses ) {
			$out = array();
			foreach ( (array) $addresses as $a ) {
				$out[] = array(
					'email' => $a[0],
					'name'  => isset( $a[1] ) ? (string) $a[1] : '',
				);
			}
			return $out;
		};

		$is_html = 'text/html' === $mail->ContentType;
		$atts    = array();
		foreach ( $mail->getAttachments() as $att ) {
			$content = ! empty( $att[5] ) ? $att[0] : @file_get_contents( $att[0] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			if ( false === $content ) {
				continue;
			}
			$atts[] = array(
				'name'    => '' !== (string) $att[2] ? (string) $att[2] : (string) $att[1],
				'content' => $content,
				'type'    => $att[4] ? (string) $att[4] : 'application/octet-stream',
				'cid'     => isset( $att[7] ) ? (string) $att[7] : '',
				'inline'  => isset( $att[6] ) && 'inline' === $att[6],
			);
		}

		$to  = $list( $mail->getToAddresses() );
		$cc  = $list( $mail->getCcAddresses() );
		$bcc = $list( $mail->getBccAddresses() );
		if ( ! $to ) {
			// Most APIs need at least one "to"; promote the first cc/bcc.
			if ( $cc ) {
				$to = array_splice( $cc, 0, 1 );
			} elseif ( $bcc ) {
				$to = array_splice( $bcc, 0, 1 );
			}
		}

		return array(
			'from_email' => (string) $mail->From,
			'from_name'  => (string) $mail->FromName,
			'to'         => $to,
			'cc'         => $cc,
			'bcc'        => $bcc,
			'reply_to'   => $list( array_values( $mail->getReplyToAddresses() ) ),
			'subject'    => (string) $mail->Subject,
			'is_html'    => $is_html,
			'html'       => $is_html ? (string) $mail->Body : '',
			'text'       => $is_html ? (string) $mail->AltBody : (string) $mail->Body,
			'attachments' => $atts,
		);
	}

	/**
	 * [ {email,name} ] → [ {$email_key: x, $name_key: y} ] (name omitted when empty).
	 */
	private static function map_list( $list, $email_key = 'email', $name_key = 'name' ) {
		$out = array();
		foreach ( $list as $a ) {
			$item = array( $email_key => $a['email'] );
			if ( '' !== $a['name'] ) {
				$item[ $name_key ] = $a['name'];
			}
			$out[] = $item;
		}
		return $out;
	}

	private static function emails( $list ) {
		$out = array();
		foreach ( $list as $a ) {
			$out[] = $a['email'];
		}
		return $out;
	}

	/**
	 * "Name" <email> (or just the email).
	 */
	private static function format_address( $email, $name ) {
		if ( '' === $name ) {
			return $email;
		}
		return '"' . str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $name ) . '" <' . $email . '>';
	}

	private static function format_list( $list ) {
		$out = array();
		foreach ( $list as $a ) {
			$out[] = self::format_address( $a['email'], $a['name'] );
		}
		return $out;
	}

	private static function b64( $content ) {
		return base64_encode( $content ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	/**
	 * POST helper. $body is encoded as JSON unless $json is false.
	 *
	 * @return array wp_remote_post() response.
	 */
	private static function request( $name, $url, $headers, $body, $ok_codes, $json = true ) {
		if ( $json ) {
			$headers = array_merge(
				array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				$headers
			);
			$body = wp_json_encode( $body );
			if ( false === $body ) {
				throw new \Exception( $name . ': the email contains characters that could not be encoded.' );
			}
		}
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 30,
				'headers' => $headers,
				'body'    => $body,
			)
		);
		self::assert_ok( $response, $name, $ok_codes );
		return $response;
	}

	private static function assert_ok( $response, $name, $ok_codes ) {
		if ( is_wp_error( $response ) ) {
			throw new \Exception( $name . ' request failed: ' . $response->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		Rok_Mail_Mailer::add_debug( $name . ' HTTP status: ' . $code );
		if ( in_array( $code, $ok_codes, true ) ) {
			return;
		}
		$body    = json_decode( wp_remote_retrieve_body( $response ), true );
		$message = '';
		if ( is_array( $body ) ) {
			if ( isset( $body['error']['message'] ) ) {
				$message = $body['error']['message'];
			} elseif ( isset( $body['errors'][0]['message'] ) ) {
				$message = $body['errors'][0]['message'];
			} elseif ( isset( $body['message'] ) && is_string( $body['message'] ) ) {
				$message = $body['message'];
			} elseif ( isset( $body['Message'] ) && is_string( $body['Message'] ) ) {
				$message = $body['Message'];
			} elseif ( isset( $body['ErrorMessage'] ) && is_string( $body['ErrorMessage'] ) ) {
				$message = $body['ErrorMessage'];
			} elseif ( isset( $body['error'] ) && is_string( $body['error'] ) ) {
				$message = $body['error'];
			} elseif ( isset( $body['detail'] ) && is_string( $body['detail'] ) ) {
				$message = $body['detail'];
			}
		}
		if ( '' === $message ) {
			$raw     = trim( wp_strip_all_tags( wp_remote_retrieve_body( $response ) ) );
			$message = '' !== $raw ? substr( $raw, 0, 300 ) : 'no details returned';
		}
		throw new \Exception( sprintf( '%s API error (HTTP %d): %s', $name, $code, $message ) );
	}

	/**
	 * Raw RFC 822 message (Bcc header added, because PHPMailer omits it for SMTP).
	 */
	private static function raw_mime( $mail ) {
		$raw = $mail->getSentMIMEMessage();
		$bcc = array();
		foreach ( $mail->getBccAddresses() as $addr ) {
			$bcc[] = $addr[0];
		}
		if ( $bcc ) {
			$raw = 'Bcc: ' . implode( ', ', $bcc ) . "\r\n" . $raw;
		}
		return $raw;
	}

	/**
	 * multipart/form-data body (the Mailgun API only accepts forms).
	 *
	 * @param array $fields [ [name, value], ... ]
	 * @param array $files  [ [field, filename, mime, content], ... ]
	 * @return array [ body, content-type header ]
	 */
	private static function multipart( $fields, $files ) {
		$boundary = 'rokmail' . wp_generate_password( 24, false );
		$body     = '';
		foreach ( $fields as $f ) {
			$body .= '--' . $boundary . "\r\n" . 'Content-Disposition: form-data; name="' . $f[0] . '"' . "\r\n\r\n" . $f[1] . "\r\n";
		}
		foreach ( $files as $f ) {
			$body .= '--' . $boundary . "\r\n" . 'Content-Disposition: form-data; name="' . $f[0] . '"; filename="' . str_replace( array( '"', "\r", "\n" ), '', $f[1] ) . '"' . "\r\n" . 'Content-Type: ' . $f[2] . "\r\n\r\n" . $f[3] . "\r\n";
		}
		$body .= '--' . $boundary . "--\r\n";
		return array( $body, 'multipart/form-data; boundary=' . $boundary );
	}

	/* ------------------------------------------------------------------ Gmail API (OAuth) */

	public static function send_google_api( $mail, $conn ) {
		$token   = Rok_Mail_Google::access_token();
		$encoded = rtrim( strtr( self::b64( self::raw_mime( $mail ) ), '+/', '-_' ), '=' );

		$response = wp_remote_post(
			'https://gmail.googleapis.com/gmail/v1/users/me/messages/send',
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( array( 'raw' => $encoded ) ),
			)
		);
		if ( 401 === (int) wp_remote_retrieve_response_code( $response ) ) {
			delete_transient( 'rok_mail_google_token' );
		}
		self::assert_ok( $response, 'Gmail API', array( 200 ) );
	}

	/* ------------------------------------------------------------------ Microsoft Graph (OAuth) */

	public static function send_microsoft_api( $mail, $conn ) {
		$token = Rok_Mail_Microsoft::access_token();

		$response = wp_remote_post(
			'https://graph.microsoft.com/v1.0/me/sendMail',
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'text/plain',
				),
				'body'    => self::b64( self::raw_mime( $mail ) ),
			)
		);
		if ( 401 === (int) wp_remote_retrieve_response_code( $response ) ) {
			delete_transient( 'rok_mail_ms_token' );
		}
		self::assert_ok( $response, 'Microsoft Graph', array( 202 ) );
	}

	/* ------------------------------------------------------------------ Brevo */

	public static function send_brevo( $mail, $conn ) {
		$m       = self::message( $mail );
		$payload = array(
			'sender'  => array( 'email' => $m['from_email'] ),
			'to'      => self::map_list( $m['to'] ),
			'subject' => $m['subject'],
		);
		if ( '' !== $m['from_name'] ) {
			$payload['sender']['name'] = $m['from_name'];
		}
		if ( $m['cc'] ) {
			$payload['cc'] = self::map_list( $m['cc'] );
		}
		if ( $m['bcc'] ) {
			$payload['bcc'] = self::map_list( $m['bcc'] );
		}
		if ( $m['reply_to'] ) {
			$reply              = self::map_list( $m['reply_to'] );
			$payload['replyTo'] = $reply[0];
		}
		if ( $m['is_html'] ) {
			$payload['htmlContent'] = $m['html'];
			if ( '' !== $m['text'] ) {
				$payload['textContent'] = $m['text'];
			}
		} else {
			$payload['textContent'] = $m['text'];
		}
		$attachments = array();
		foreach ( $m['attachments'] as $a ) {
			$attachments[] = array(
				'name'    => $a['name'],
				'content' => self::b64( $a['content'] ),
			);
		}
		if ( $attachments ) {
			$payload['attachment'] = $attachments;
		}
		self::request( 'Brevo', 'https://api.brevo.com/v3/smtp/email', array( 'api-key' => $conn['api_key'] ), $payload, array( 200, 201, 202 ) );
	}

	/* ------------------------------------------------------------------ SendGrid */

	public static function send_sendgrid( $mail, $conn ) {
		$m = self::message( $mail );

		$personalization = array( 'to' => self::map_list( $m['to'] ) );
		if ( $m['cc'] ) {
			$personalization['cc'] = self::map_list( $m['cc'] );
		}
		if ( $m['bcc'] ) {
			$personalization['bcc'] = self::map_list( $m['bcc'] );
		}

		$content = array();
		if ( '' !== $m['text'] ) {
			$content[] = array(
				'type'  => 'text/plain',
				'value' => $m['text'],
			);
		}
		if ( $m['is_html'] ) {
			$content[] = array(
				'type'  => 'text/html',
				'value' => '' !== $m['html'] ? $m['html'] : ' ',
			);
		}
		if ( ! $content ) {
			$content[] = array(
				'type'  => 'text/plain',
				'value' => ' ',
			);
		}

		$payload = array(
			'personalizations' => array( $personalization ),
			'from'             => self::map_list( array( array( 'email' => $m['from_email'], 'name' => $m['from_name'] ) ) )[0],
			'subject'          => $m['subject'],
			'content'          => $content,
		);
		if ( $m['reply_to'] ) {
			$reply               = self::map_list( $m['reply_to'] );
			$payload['reply_to'] = $reply[0];
		}
		$attachments = array();
		foreach ( $m['attachments'] as $a ) {
			$item = array(
				'content'     => self::b64( $a['content'] ),
				'filename'    => $a['name'],
				'type'        => $a['type'],
				'disposition' => $a['inline'] ? 'inline' : 'attachment',
			);
			if ( $a['inline'] && '' !== $a['cid'] ) {
				$item['content_id'] = $a['cid'];
			}
			$attachments[] = $item;
		}
		if ( $attachments ) {
			$payload['attachments'] = $attachments;
		}
		self::request( 'SendGrid', 'https://api.sendgrid.com/v3/mail/send', array( 'Authorization' => 'Bearer ' . $conn['api_key'] ), $payload, array( 200, 201, 202 ) );
	}

	/* ------------------------------------------------------------------ Mailgun */

	public static function send_mailgun( $mail, $conn ) {
		$m      = self::message( $mail );
		$host   = 'eu' === $conn['region'] ? 'api.eu.mailgun.net' : 'api.mailgun.net';
		$url    = 'https://' . $host . '/v3/' . rawurlencode( $conn['domain'] ) . '/messages';
		$fields = array(
			array( 'from', self::format_address( $m['from_email'], $m['from_name'] ) ),
			array( 'subject', $m['subject'] ),
		);
		foreach ( self::format_list( $m['to'] ) as $addr ) {
			$fields[] = array( 'to', $addr );
		}
		foreach ( self::format_list( $m['cc'] ) as $addr ) {
			$fields[] = array( 'cc', $addr );
		}
		foreach ( self::format_list( $m['bcc'] ) as $addr ) {
			$fields[] = array( 'bcc', $addr );
		}
		if ( $m['reply_to'] ) {
			$fields[] = array( 'h:Reply-To', implode( ', ', self::format_list( $m['reply_to'] ) ) );
		}
		if ( $m['is_html'] ) {
			$fields[] = array( 'html', $m['html'] );
			if ( '' !== $m['text'] ) {
				$fields[] = array( 'text', $m['text'] );
			}
		} else {
			$fields[] = array( 'text', $m['text'] );
		}
		$files = array();
		foreach ( $m['attachments'] as $a ) {
			$files[] = array(
				$a['inline'] ? 'inline' : 'attachment',
				$a['inline'] && '' !== $a['cid'] ? $a['cid'] : $a['name'],
				$a['type'],
				$a['content'],
			);
		}
		$form = self::multipart( $fields, $files );
		self::request(
			'Mailgun',
			$url,
			array(
				'Authorization' => 'Basic ' . self::b64( 'api:' . $conn['api_key'] ),
				'Content-Type'  => $form[1],
			),
			$form[0],
			array( 200 ),
			false
		);
	}

	/* ------------------------------------------------------------------ Postmark */

	public static function send_postmark( $mail, $conn ) {
		$m       = self::message( $mail );
		$payload = array(
			'From'          => self::format_address( $m['from_email'], $m['from_name'] ),
			'To'            => implode( ', ', self::format_list( $m['to'] ) ),
			'Subject'       => $m['subject'],
			'MessageStream' => 'outbound',
		);
		if ( $m['cc'] ) {
			$payload['Cc'] = implode( ', ', self::format_list( $m['cc'] ) );
		}
		if ( $m['bcc'] ) {
			$payload['Bcc'] = implode( ', ', self::format_list( $m['bcc'] ) );
		}
		if ( $m['reply_to'] ) {
			$payload['ReplyTo'] = implode( ', ', self::format_list( $m['reply_to'] ) );
		}
		if ( $m['is_html'] ) {
			$payload['HtmlBody'] = $m['html'];
			if ( '' !== $m['text'] ) {
				$payload['TextBody'] = $m['text'];
			}
		} else {
			$payload['TextBody'] = $m['text'];
		}
		$attachments = array();
		foreach ( $m['attachments'] as $a ) {
			$item = array(
				'Name'        => $a['name'],
				'Content'     => self::b64( $a['content'] ),
				'ContentType' => $a['type'],
			);
			if ( $a['inline'] && '' !== $a['cid'] ) {
				$item['ContentID'] = 'cid:' . $a['cid'];
			}
			$attachments[] = $item;
		}
		if ( $attachments ) {
			$payload['Attachments'] = $attachments;
		}
		self::request( 'Postmark', 'https://api.postmarkapp.com/email', array( 'X-Postmark-Server-Token' => $conn['api_key'] ), $payload, array( 200 ) );
	}

	/* ------------------------------------------------------------------ Resend */

	public static function send_resend( $mail, $conn ) {
		$m       = self::message( $mail );
		$payload = array(
			'from'    => self::format_address( $m['from_email'], $m['from_name'] ),
			'to'      => self::format_list( $m['to'] ),
			'subject' => $m['subject'],
		);
		if ( $m['cc'] ) {
			$payload['cc'] = self::format_list( $m['cc'] );
		}
		if ( $m['bcc'] ) {
			$payload['bcc'] = self::format_list( $m['bcc'] );
		}
		if ( $m['reply_to'] ) {
			$payload['reply_to'] = self::format_list( $m['reply_to'] );
		}
		if ( $m['is_html'] ) {
			$payload['html'] = $m['html'];
			if ( '' !== $m['text'] ) {
				$payload['text'] = $m['text'];
			}
		} else {
			$payload['text'] = $m['text'];
		}
		$attachments = array();
		foreach ( $m['attachments'] as $a ) {
			$attachments[] = array(
				'filename' => $a['name'],
				'content'  => self::b64( $a['content'] ),
			);
		}
		if ( $attachments ) {
			$payload['attachments'] = $attachments;
		}
		self::request( 'Resend', 'https://api.resend.com/emails', array( 'Authorization' => 'Bearer ' . $conn['api_key'] ), $payload, array( 200, 201 ) );
	}

	/* ------------------------------------------------------------------ SMTP2GO */

	public static function send_smtp2go( $mail, $conn ) {
		$m       = self::message( $mail );
		$payload = array(
			'api_key' => $conn['api_key'],
			'sender'  => self::format_address( $m['from_email'], $m['from_name'] ),
			'to'      => self::format_list( $m['to'] ),
			'subject' => $m['subject'],
		);
		if ( $m['cc'] ) {
			$payload['cc'] = self::format_list( $m['cc'] );
		}
		if ( $m['bcc'] ) {
			$payload['bcc'] = self::format_list( $m['bcc'] );
		}
		if ( $m['reply_to'] ) {
			$payload['custom_headers'] = array(
				array(
					'header' => 'Reply-To',
					'value'  => implode( ', ', self::format_list( $m['reply_to'] ) ),
				),
			);
		}
		if ( $m['is_html'] ) {
			$payload['html_body'] = $m['html'];
			if ( '' !== $m['text'] ) {
				$payload['text_body'] = $m['text'];
			}
		} else {
			$payload['text_body'] = $m['text'];
		}
		$attachments = array();
		foreach ( $m['attachments'] as $a ) {
			$attachments[] = array(
				'filename' => $a['name'],
				'fileblob' => self::b64( $a['content'] ),
				'mimetype' => $a['type'],
			);
		}
		if ( $attachments ) {
			$payload['attachments'] = $attachments;
		}
		self::request( 'SMTP2GO', 'https://api.smtp2go.com/v3/email/send', array(), $payload, array( 200 ) );
	}

	/* ------------------------------------------------------------------ Mailjet */

	public static function send_mailjet( $mail, $conn ) {
		$m       = self::message( $mail );
		$message = array(
			'From'    => self::map_list( array( array( 'email' => $m['from_email'], 'name' => $m['from_name'] ) ), 'Email', 'Name' )[0],
			'To'      => self::map_list( $m['to'], 'Email', 'Name' ),
			'Subject' => $m['subject'],
		);
		if ( $m['cc'] ) {
			$message['Cc'] = self::map_list( $m['cc'], 'Email', 'Name' );
		}
		if ( $m['bcc'] ) {
			$message['Bcc'] = self::map_list( $m['bcc'], 'Email', 'Name' );
		}
		if ( $m['reply_to'] ) {
			$reply              = self::map_list( $m['reply_to'], 'Email', 'Name' );
			$message['ReplyTo'] = $reply[0];
		}
		if ( $m['is_html'] ) {
			$message['HTMLPart'] = $m['html'];
			if ( '' !== $m['text'] ) {
				$message['TextPart'] = $m['text'];
			}
		} else {
			$message['TextPart'] = $m['text'];
		}
		$attachments = array();
		$inline      = array();
		foreach ( $m['attachments'] as $a ) {
			$item = array(
				'ContentType'   => $a['type'],
				'Filename'      => $a['name'],
				'Base64Content' => self::b64( $a['content'] ),
			);
			if ( $a['inline'] && '' !== $a['cid'] ) {
				$item['ContentID'] = $a['cid'];
				$inline[]          = $item;
			} else {
				$attachments[] = $item;
			}
		}
		if ( $attachments ) {
			$message['Attachments'] = $attachments;
		}
		if ( $inline ) {
			$message['InlinedAttachments'] = $inline;
		}
		self::request(
			'Mailjet',
			'https://api.mailjet.com/v3.1/send',
			array( 'Authorization' => 'Basic ' . self::b64( $conn['api_key'] . ':' . $conn['api_secret'] ) ),
			array( 'Messages' => array( $message ) ),
			array( 200 )
		);
	}

	/* ------------------------------------------------------------------ MailerSend */

	public static function send_mailersend( $mail, $conn ) {
		$m       = self::message( $mail );
		$payload = array(
			'from'    => self::map_list( array( array( 'email' => $m['from_email'], 'name' => $m['from_name'] ) ) )[0],
			'to'      => self::map_list( $m['to'] ),
			'subject' => $m['subject'],
		);
		if ( $m['cc'] ) {
			$payload['cc'] = self::map_list( $m['cc'] );
		}
		if ( $m['bcc'] ) {
			$payload['bcc'] = self::map_list( $m['bcc'] );
		}
		if ( $m['reply_to'] ) {
			$reply                = self::map_list( $m['reply_to'] );
			$payload['reply_to']  = $reply[0];
		}
		if ( $m['is_html'] ) {
			$payload['html'] = $m['html'];
			$payload['text'] = '' !== $m['text'] ? $m['text'] : wp_strip_all_tags( $m['html'] );
		} else {
			$payload['text'] = $m['text'];
		}
		$attachments = array();
		foreach ( $m['attachments'] as $a ) {
			$item = array(
				'content'     => self::b64( $a['content'] ),
				'filename'    => $a['name'],
				'disposition' => $a['inline'] ? 'inline' : 'attachment',
			);
			if ( $a['inline'] && '' !== $a['cid'] ) {
				$item['id'] = $a['cid'];
			}
			$attachments[] = $item;
		}
		if ( $attachments ) {
			$payload['attachments'] = $attachments;
		}
		self::request( 'MailerSend', 'https://api.mailersend.com/v1/email', array( 'Authorization' => 'Bearer ' . $conn['api_key'] ), $payload, array( 200, 202 ) );
	}

	/* ------------------------------------------------------------------ Mandrill */

	public static function send_mandrill( $mail, $conn ) {
		$m  = self::message( $mail );
		$to = array();
		foreach ( array( 'to' => 'to', 'cc' => 'cc', 'bcc' => 'bcc' ) as $field => $type ) {
			foreach ( $m[ $field ] as $a ) {
				$item = array(
					'email' => $a['email'],
					'type'  => $type,
				);
				if ( '' !== $a['name'] ) {
					$item['name'] = $a['name'];
				}
				$to[] = $item;
			}
		}
		$message = array(
			'subject'    => $m['subject'],
			'from_email' => $m['from_email'],
			'to'         => $to,
		);
		if ( '' !== $m['from_name'] ) {
			$message['from_name'] = $m['from_name'];
		}
		if ( $m['reply_to'] ) {
			$message['headers'] = array( 'Reply-To' => implode( ', ', self::format_list( $m['reply_to'] ) ) );
		}
		if ( $m['is_html'] ) {
			$message['html'] = $m['html'];
			if ( '' !== $m['text'] ) {
				$message['text'] = $m['text'];
			}
		} else {
			$message['text'] = $m['text'];
		}
		$attachments = array();
		$images      = array();
		foreach ( $m['attachments'] as $a ) {
			if ( $a['inline'] && '' !== $a['cid'] ) {
				$images[] = array(
					'type'    => $a['type'],
					'name'    => $a['cid'],
					'content' => self::b64( $a['content'] ),
				);
			} else {
				$attachments[] = array(
					'type'    => $a['type'],
					'name'    => $a['name'],
					'content' => self::b64( $a['content'] ),
				);
			}
		}
		if ( $attachments ) {
			$message['attachments'] = $attachments;
		}
		if ( $images ) {
			$message['images'] = $images;
		}

		$response = self::request(
			'Mandrill',
			'https://mandrillapp.com/api/1.0/messages/send.json',
			array(),
			array(
				'key'     => $conn['api_key'],
				'message' => $message,
			),
			array( 200 )
		);
		// Mandrill answers 200 even for rejected recipients — inspect the result.
		$result = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( is_array( $result ) && isset( $result[0]['status'] ) && in_array( $result[0]['status'], array( 'rejected', 'invalid' ), true ) ) {
			$reason = isset( $result[0]['reject_reason'] ) ? $result[0]['reject_reason'] : $result[0]['status'];
			throw new \Exception( 'Mandrill rejected the email: ' . $reason );
		}
	}

	/* ------------------------------------------------------------------ SparkPost */

	public static function send_sparkpost( $mail, $conn ) {
		$m       = self::message( $mail );
		$host    = 'eu' === $conn['region'] ? 'api.eu.sparkpost.com' : 'api.sparkpost.com';
		$primary = $m['to'] ? $m['to'][0]['email'] : '';

		$recipients = array();
		foreach ( $m['to'] as $a ) {
			$recipients[] = array( 'address' => array( 'email' => $a['email'] ) );
		}
		foreach ( array_merge( $m['cc'], $m['bcc'] ) as $a ) {
			$recipients[] = array(
				'address' => array(
					'email'     => $a['email'],
					'header_to' => $primary,
				),
			);
		}

		$content = array(
			'from'    => array(
				'email' => $m['from_email'],
				'name'  => $m['from_name'],
			),
			'subject' => $m['subject'],
		);
		$headers = array();
		if ( $m['cc'] ) {
			$headers['CC'] = implode( ', ', self::format_list( $m['cc'] ) );
		}
		if ( $m['reply_to'] ) {
			$content['reply_to'] = implode( ', ', self::format_list( $m['reply_to'] ) );
		}
		if ( $headers ) {
			$content['headers'] = $headers;
		}
		if ( $m['is_html'] ) {
			$content['html'] = $m['html'];
			if ( '' !== $m['text'] ) {
				$content['text'] = $m['text'];
			}
		} else {
			$content['text'] = $m['text'];
		}
		$attachments = array();
		$inline      = array();
		foreach ( $m['attachments'] as $a ) {
			if ( $a['inline'] && '' !== $a['cid'] ) {
				$inline[] = array(
					'type' => $a['type'],
					'name' => $a['cid'],
					'data' => self::b64( $a['content'] ),
				);
			} else {
				$attachments[] = array(
					'type' => $a['type'],
					'name' => $a['name'],
					'data' => self::b64( $a['content'] ),
				);
			}
		}
		if ( $attachments ) {
			$content['attachments'] = $attachments;
		}
		if ( $inline ) {
			$content['inline_images'] = $inline;
		}

		self::request(
			'SparkPost',
			'https://' . $host . '/api/v1/transmissions',
			array( 'Authorization' => $conn['api_key'] ),
			array(
				'recipients' => $recipients,
				'content'    => $content,
			),
			array( 200 )
		);
	}

	/* ------------------------------------------------------------------ Elastic Email */

	public static function send_elasticemail( $mail, $conn ) {
		$m          = self::message( $mail );
		$recipients = array( 'To' => self::emails( $m['to'] ) );
		if ( $m['cc'] ) {
			$recipients['CC'] = self::emails( $m['cc'] );
		}
		if ( $m['bcc'] ) {
			$recipients['BCC'] = self::emails( $m['bcc'] );
		}
		$body = array();
		if ( $m['is_html'] ) {
			$body[] = array(
				'ContentType' => 'HTML',
				'Content'     => $m['html'],
				'Charset'     => 'utf-8',
			);
			if ( '' !== $m['text'] ) {
				$body[] = array(
					'ContentType' => 'PlainText',
					'Content'     => $m['text'],
					'Charset'     => 'utf-8',
				);
			}
		} else {
			$body[] = array(
				'ContentType' => 'PlainText',
				'Content'     => $m['text'],
				'Charset'     => 'utf-8',
			);
		}
		$content = array(
			'From'    => self::format_address( $m['from_email'], $m['from_name'] ),
			'Subject' => $m['subject'],
			'Body'    => $body,
		);
		if ( $m['reply_to'] ) {
			$content['ReplyTo'] = implode( ', ', self::format_list( $m['reply_to'] ) );
		}
		$attachments = array();
		foreach ( $m['attachments'] as $a ) {
			$attachments[] = array(
				'BinaryContent' => self::b64( $a['content'] ),
				'Name'          => $a['name'],
				'ContentType'   => $a['type'],
			);
		}
		if ( $attachments ) {
			$content['Attachments'] = $attachments;
		}
		self::request(
			'Elastic Email',
			'https://api.elasticemail.com/v4/emails/transactional',
			array( 'X-ElasticEmail-ApiKey' => $conn['api_key'] ),
			array(
				'Recipients' => $recipients,
				'Content'    => $content,
			),
			array( 200 )
		);
	}

	/* ------------------------------------------------------------------ SendLayer */

	public static function send_sendlayer( $mail, $conn ) {
		$m       = self::message( $mail );
		$payload = array(
			'From'        => self::map_list( array( array( 'email' => $m['from_email'], 'name' => $m['from_name'] ) ) )[0],
			'To'          => self::map_list( $m['to'] ),
			'Subject'     => $m['subject'],
			'ContentType' => $m['is_html'] ? 'HTML' : 'Plain',
		);
		if ( $m['cc'] ) {
			$payload['CC'] = self::map_list( $m['cc'] );
		}
		if ( $m['bcc'] ) {
			$payload['BCC'] = self::map_list( $m['bcc'] );
		}
		if ( $m['reply_to'] ) {
			$payload['ReplyTo'] = self::map_list( $m['reply_to'] );
		}
		if ( $m['is_html'] ) {
			$payload['HTMLContent'] = $m['html'];
			if ( '' !== $m['text'] ) {
				$payload['PlainContent'] = $m['text'];
			}
		} else {
			$payload['PlainContent'] = $m['text'];
		}
		$attachments = array();
		foreach ( $m['attachments'] as $a ) {
			$item = array(
				'Content'     => self::b64( $a['content'] ),
				'Type'        => $a['type'],
				'Filename'    => $a['name'],
				'Disposition' => $a['inline'] ? 'inline' : 'attachment',
			);
			if ( $a['inline'] && '' !== $a['cid'] ) {
				$item['ContentId'] = $a['cid'];
			}
			$attachments[] = $item;
		}
		if ( $attachments ) {
			$payload['Attachments'] = $attachments;
		}
		self::request( 'SendLayer', 'https://console.sendlayer.com/api/v1/email', array( 'Authorization' => 'Bearer ' . $conn['api_key'] ), $payload, array( 200, 201, 202 ) );
	}

	/* ------------------------------------------------------------------ SMTP.com */

	public static function send_smtpcom( $mail, $conn ) {
		$m       = self::message( $mail );
		$parts   = array();
		if ( $m['is_html'] ) {
			if ( '' !== $m['text'] ) {
				$parts[] = array(
					'type'    => 'text/plain',
					'content' => $m['text'],
				);
			}
			$parts[] = array(
				'type'    => 'text/html',
				'content' => $m['html'],
			);
		} else {
			$parts[] = array(
				'type'    => 'text/plain',
				'content' => $m['text'],
			);
		}
		$originator = array(
			'from' => self::map_list( array( array( 'email' => $m['from_email'], 'name' => $m['from_name'] ) ), 'address', 'name' )[0],
		);
		if ( $m['reply_to'] ) {
			$reply                  = self::map_list( $m['reply_to'], 'address', 'name' );
			$originator['reply_to'] = $reply[0];
		}
		$recipients = array( 'to' => self::map_list( $m['to'], 'address', 'name' ) );
		if ( $m['cc'] ) {
			$recipients['cc'] = self::map_list( $m['cc'], 'address', 'name' );
		}
		if ( $m['bcc'] ) {
			$recipients['bcc'] = self::map_list( $m['bcc'], 'address', 'name' );
		}
		$payload = array(
			'channel'    => $conn['domain'],
			'recipients' => $recipients,
			'originator' => $originator,
			'subject'    => $m['subject'],
			'body'       => array( 'parts' => $parts ),
		);
		$attachments = array();
		foreach ( $m['attachments'] as $a ) {
			$attachments[] = array(
				'content'     => self::b64( $a['content'] ),
				'type'        => $a['type'],
				'filename'    => $a['name'],
				'disposition' => $a['inline'] ? 'inline' : 'attachment',
				'encoding'    => 'base64',
			);
		}
		if ( $attachments ) {
			$payload['attachments'] = $attachments;
		}
		self::request( 'SMTP.com', 'https://api.smtp.com/v4/messages', array( 'Authorization' => 'Bearer ' . $conn['api_key'] ), $payload, array( 200, 201, 202 ) );
	}

	/* ------------------------------------------------------------------ Amazon SES (API v2, Signature V4) */

	public static function send_amazonses( $mail, $conn ) {
		$m      = self::message( $mail );
		$region = '' !== $conn['region'] ? $conn['region'] : 'us-east-1';
		$host   = 'email.' . $region . '.amazonaws.com';
		$path   = '/v2/email/outbound-emails';

		$destination = array( 'ToAddresses' => self::emails( $m['to'] ) );
		if ( $m['cc'] ) {
			$destination['CcAddresses'] = self::emails( $m['cc'] );
		}
		if ( $m['bcc'] ) {
			$destination['BccAddresses'] = self::emails( $m['bcc'] );
		}
		$payload = wp_json_encode(
			array(
				'Content'     => array( 'Raw' => array( 'Data' => self::b64( $mail->getSentMIMEMessage() ) ) ),
				'Destination' => $destination,
			)
		);

		$amz_date     = gmdate( 'Ymd\THis\Z' );
		$date         = gmdate( 'Ymd' );
		$signed       = 'content-type;host;x-amz-date';
		$canonical    = "POST\n" . $path . "\n\n"
			. "content-type:application/json\nhost:" . $host . "\nx-amz-date:" . $amz_date . "\n\n"
			. $signed . "\n" . hash( 'sha256', $payload );
		$scope        = $date . '/' . $region . '/ses/aws4_request';
		$string       = "AWS4-HMAC-SHA256\n" . $amz_date . "\n" . $scope . "\n" . hash( 'sha256', $canonical );
		$key          = hash_hmac( 'sha256', $date, 'AWS4' . $conn['api_secret'], true );
		$key          = hash_hmac( 'sha256', $region, $key, true );
		$key          = hash_hmac( 'sha256', 'ses', $key, true );
		$key          = hash_hmac( 'sha256', 'aws4_request', $key, true );
		$signature    = hash_hmac( 'sha256', $string, $key );
		$authorization = 'AWS4-HMAC-SHA256 Credential=' . $conn['api_key'] . '/' . $scope . ', SignedHeaders=' . $signed . ', Signature=' . $signature;

		$response = wp_remote_post(
			'https://' . $host . $path,
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type'  => 'application/json',
					'X-Amz-Date'    => $amz_date,
					'Authorization' => $authorization,
				),
				'body'    => $payload,
			)
		);
		self::assert_ok( $response, 'Amazon SES', array( 200 ) );
	}
}
