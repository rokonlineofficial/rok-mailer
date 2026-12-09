<?php
/**
 * Email log storage (wp_rok_mail_logs) and reporting queries.
 *
 * @package Rok_Mail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rok_Mail_Logger {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'rok_mail_logs';
	}

	private static function cut( $text, $bytes ) {
		$text = (string) $text;
		if ( strlen( $text ) <= $bytes ) {
			return $text;
		}
		$text = function_exists( 'mb_strcut' ) ? mb_strcut( $text, 0, $bytes, 'UTF-8' ) : substr( $text, 0, $bytes );
		return $text . "\n…[truncated]";
	}

	/**
	 * Insert a log row. Returns the new ID (0 if logging is disabled).
	 */
	public static function insert( $data ) {
		global $wpdb;

		$general = Rok_Mail_Settings::get( 'general' );
		if ( empty( $general['enable_logging'] ) ) {
			return 0;
		}

		$status = isset( $data['status'] ) ? $data['status'] : 'sent';
		if ( ! in_array( $status, array( 'sent', 'failed', 'pending' ), true ) ) {
			$status = 'sent';
		}
		$message = ! empty( $general['log_content'] ) && isset( $data['message'] ) ? self::cut( $data['message'], 262144 ) : '';

		$wpdb->insert(
			self::table(),
			array(
				'created_at'    => current_time( 'mysql' ),
				'to_email'      => isset( $data['to_email'] ) ? (string) $data['to_email'] : '',
				'subject'       => isset( $data['subject'] ) ? (string) $data['subject'] : '',
				'message'       => $message,
				'headers'       => isset( $data['headers'] ) ? (string) $data['headers'] : '',
				'mailer'        => isset( $data['mailer'] ) ? (string) $data['mailer'] : '',
				'source'        => isset( $data['source'] ) ? substr( (string) $data['source'], 0, 100 ) : '',
				'status'        => $status,
				'error_message' => isset( $data['error_message'] ) ? (string) $data['error_message'] : '',
				'attachments'   => isset( $data['attachments'] ) ? (string) $data['attachments'] : '',
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Update status / mailer / error of an existing row.
	 */
	public static function update( $id, $fields ) {
		global $wpdb;
		$allowed = array(
			'status'        => '%s',
			'mailer'        => '%s',
			'error_message' => '%s',
		);
		$data    = array();
		$formats = array();
		foreach ( $allowed as $key => $format ) {
			if ( array_key_exists( $key, $fields ) ) {
				$data[ $key ] = (string) $fields[ $key ];
				$formats[]    = $format;
			}
		}
		if ( ! $data || ! absint( $id ) ) {
			return;
		}
		if ( isset( $data['status'] ) && ! in_array( $data['status'], array( 'sent', 'failed', 'pending' ), true ) ) {
			unset( $data['status'] );
			array_shift( $formats );
		}
		$wpdb->update( self::table(), $data, array( 'id' => absint( $id ) ), $formats, array( '%d' ) );
	}

	public static function bump_retries( $id ) {
		global $wpdb;
		$table = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET retries = retries + 1 WHERE id = %d", absint( $id ) ) ); // phpcs:ignore WordPress.DB
	}

	public static function track_open( $id ) {
		global $wpdb;
		$table = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET open_count = open_count + 1, first_opened_at = IFNULL(first_opened_at, %s) WHERE id = %d", current_time( 'mysql' ), absint( $id ) ) ); // phpcs:ignore WordPress.DB
	}

	public static function track_click( $id ) {
		global $wpdb;
		$table = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET click_count = click_count + 1 WHERE id = %d", absint( $id ) ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Paginated query.
	 */
	public static function query( $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'status'    => '',
				'search'    => '',
				'date_from' => '',
				'date_to'   => '',
				'paged'     => 1,
				'per_page'  => 20,
			)
		);

		$table  = self::table();
		$where  = array( '1=1' );
		$params = array();

		if ( in_array( $args['status'], array( 'sent', 'failed', 'pending' ), true ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}
		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(to_email LIKE %s OR subject LIKE %s OR source LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $args['date_from'] ) ) {
			$where[]  = 'created_at >= %s';
			$params[] = $args['date_from'] . ' 00:00:00';
		}
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $args['date_to'] ) ) {
			$where[]  = 'created_at <= %s';
			$params[] = $args['date_to'] . ' 23:59:59';
		}
		$where_sql = implode( ' AND ', $where );

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total     = $params
			? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) // phpcs:ignore WordPress.DB
			: (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB

		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = ( max( 1, (int) $args['paged'] ) - 1 ) * $per_page;

		$sql   = "SELECT id, created_at, to_email, subject, mailer, source, status, error_message, attachments, open_count, click_count, retries FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$items = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $params, array( $per_page, $offset ) ) ) ); // phpcs:ignore WordPress.DB

		return array(
			'items' => $items ? $items : array(),
			'total' => $total,
		);
	}

	public static function get( $id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ) ); // phpcs:ignore WordPress.DB
	}

	public static function delete( $ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		if ( ! $ids ) {
			return 0;
		}
		$table        = self::table();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		$files = $wpdb->get_col( $wpdb->prepare( "SELECT attachments FROM {$table} WHERE attachments <> '' AND id IN ({$placeholders})", $ids ) ); // phpcs:ignore WordPress.DB
		foreach ( (array) $files as $json ) {
			Rok_Mail_Attachments::delete_files( $json );
		}

		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ({$placeholders})", $ids ) ); // phpcs:ignore WordPress.DB
	}

	public static function clear() {
		global $wpdb;
		$table = self::table();
		Rok_Mail_Attachments::purge_all();
		return (int) $wpdb->query( "TRUNCATE TABLE {$table}" ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Delete logs older than the retention setting (cron).
	 */
	public static function prune() {
		global $wpdb;
		$general = Rok_Mail_Settings::get( 'general' );
		$days    = (int) $general['log_retention_days'];
		if ( $days < 1 ) {
			return;
		}
		$table  = self::table();
		$cutoff = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - $days * DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp

		$files = $wpdb->get_col( $wpdb->prepare( "SELECT attachments FROM {$table} WHERE attachments <> '' AND created_at < %s", $cutoff ) ); // phpcs:ignore WordPress.DB
		foreach ( (array) $files as $json ) {
			Rok_Mail_Attachments::delete_files( $json );
		}
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Totals and 7-day counts.
	 */
	public static function stats() {
		global $wpdb;
		$table = self::table();
		$stats = array(
			'total'     => 0,
			'sent'      => 0,
			'failed'    => 0,
			'sent_7d'   => 0,
			'failed_7d' => 0,
		);

		$rows = $wpdb->get_results( "SELECT status, COUNT(*) AS c FROM {$table} GROUP BY status" ); // phpcs:ignore WordPress.DB
		foreach ( (array) $rows as $row ) {
			if ( 'sent' === $row->status || 'failed' === $row->status ) {
				$stats[ $row->status ] = (int) $row->c;
				$stats['total']       += (int) $row->c;
			}
		}

		$cutoff = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 7 * DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS c FROM {$table} WHERE created_at >= %s GROUP BY status", $cutoff ) ); // phpcs:ignore WordPress.DB
		foreach ( (array) $rows as $row ) {
			if ( 'sent' === $row->status ) {
				$stats['sent_7d'] = (int) $row->c;
			} elseif ( 'failed' === $row->status ) {
				$stats['failed_7d'] = (int) $row->c;
			}
		}
		return $stats;
	}

	/**
	 * Report data for the last N days (daily chart, mailers, sources, subjects).
	 */
	public static function report( $days ) {
		global $wpdb;
		$table = self::table();
		$days  = max( 1, min( 365, (int) $days ) );
		$now   = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
		$start = gmdate( 'Y-m-d', $now - ( $days - 1 ) * DAY_IN_SECONDS ) . ' 00:00:00';

		$out = array(
			'days'       => $days,
			'total'      => 0,
			'sent'       => 0,
			'failed'     => 0,
			'opened'     => 0,
			'clicked'    => 0,
			'daily'      => array(),
			'by_mailer'  => array(),
			'by_source'  => array(),
			'subjects'   => array(),
		);
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$out['daily'][ gmdate( 'Y-m-d', $now - $i * DAY_IN_SECONDS ) ] = array(
				'sent'   => 0,
				'failed' => 0,
			);
		}

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(created_at) AS d, status, COUNT(*) AS c, SUM(open_count > 0) AS o, SUM(click_count > 0) AS k FROM {$table} WHERE created_at >= %s GROUP BY DATE(created_at), status", $start ) ); // phpcs:ignore WordPress.DB
		foreach ( (array) $rows as $row ) {
			if ( 'sent' !== $row->status && 'failed' !== $row->status ) {
				continue;
			}
			$count = (int) $row->c;
			if ( isset( $out['daily'][ $row->d ] ) ) {
				$out['daily'][ $row->d ][ $row->status ] += $count;
			}
			$out['total']        += $count;
			$out[ $row->status ] += $count;
			$out['opened']       += (int) $row->o;
			$out['clicked']      += (int) $row->k;
		}

		$out['by_mailer'] = (array) $wpdb->get_results( $wpdb->prepare( "SELECT mailer AS label, COUNT(*) AS c, SUM(status = 'failed') AS f FROM {$table} WHERE created_at >= %s GROUP BY mailer ORDER BY c DESC LIMIT 10", $start ) ); // phpcs:ignore WordPress.DB
		$out['by_source'] = (array) $wpdb->get_results( $wpdb->prepare( "SELECT source AS label, COUNT(*) AS c, SUM(status = 'failed') AS f FROM {$table} WHERE created_at >= %s GROUP BY source ORDER BY c DESC LIMIT 10", $start ) ); // phpcs:ignore WordPress.DB
		$out['subjects']  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT subject AS label, COUNT(*) AS c, SUM(status = 'failed') AS f FROM {$table} WHERE created_at >= %s GROUP BY subject ORDER BY c DESC LIMIT 5", $start ) ); // phpcs:ignore WordPress.DB

		return $out;
	}

	/**
	 * Failed rows that the retry cron may try again.
	 */
	public static function retry_candidates( $max_retries, $limit = 20 ) {
		global $wpdb;
		$table  = self::table();
		$cutoff = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 3 * DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'failed' AND retries < %d AND message <> '' AND created_at >= %s ORDER BY id ASC LIMIT %d", (int) $max_retries, $cutoff, (int) $limit ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Newest failed rows (for "resend all failed").
	 */
	public static function failed_rows( $limit = 25 ) {
		global $wpdb;
		$table = self::table();
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'failed' AND message <> '' ORDER BY id DESC LIMIT %d", (int) $limit ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Fetch rows in batches for CSV export (avoids loading everything in memory).
	 */
	public static function export_batch( $status, $offset, $limit = 500 ) {
		global $wpdb;
		$table  = self::table();
		$fields = 'created_at, to_email, subject, mailer, source, status, open_count, click_count, error_message';
		if ( in_array( $status, array( 'sent', 'failed' ), true ) ) {
			$sql = $wpdb->prepare( "SELECT {$fields} FROM {$table} WHERE status = %s ORDER BY id ASC LIMIT %d OFFSET %d", $status, $limit, $offset ); // phpcs:ignore WordPress.DB
		} else {
			$sql = $wpdb->prepare( "SELECT {$fields} FROM {$table} ORDER BY id ASC LIMIT %d OFFSET %d", $limit, $offset ); // phpcs:ignore WordPress.DB
		}
		return (array) $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB
	}
}
