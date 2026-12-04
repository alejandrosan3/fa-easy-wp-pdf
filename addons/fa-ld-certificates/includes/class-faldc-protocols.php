<?php
/**
 * Protocol register: one protocol number per student and course, progressive per series.
 *
 * Format tokens:
 *   {YYYY} year of issue (4 digits)   {YY} year (2 digits)
 *   {CODE} course code (or default code from settings)
 *   {NNN}  progressive number, padded (padding in settings)
 *   {N}    progressive number, not padded
 *
 * The counter is kept per "series", i.e. the format with every token resolved except the number.
 * With {YYYY} in the format the numbering therefore restarts every year, and each course code
 * has its own sequence.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FALDC_Protocols {

	const DB_VERSION = '1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );

		if ( faldc_setting( 'assign_on_completion' ) ) {
			add_action( 'learndash_course_completed', array( __CLASS__, 'on_course_completed' ), 20 );
		}
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'faldc_protocols';
	}

	/**
	 * Creates or updates the table.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				protocol varchar(100) NOT NULL,
				series varchar(100) NOT NULL DEFAULT '',
				seq int(10) unsigned NOT NULL DEFAULT 0,
				user_id bigint(20) unsigned NOT NULL,
				course_id bigint(20) unsigned NOT NULL,
				group_id bigint(20) unsigned NOT NULL DEFAULT 0,
				issued_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL DEFAULT 0,
				note varchar(255) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				UNIQUE KEY protocol (protocol),
				UNIQUE KEY user_course (user_id,course_id),
				KEY series_seq (series,seq)
			) {$charset};"
		);

		update_option( 'faldc_db_version', self::DB_VERSION );
	}

	/**
	 * Installs the table when the plugin was updated without re-activation.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'faldc_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * LearnDash hook: assigns a protocol when a course with certificates enabled is completed.
	 *
	 * @param array $data LearnDash data (user, course, ...).
	 */
	public static function on_course_completed( $data ) {
		$user   = isset( $data['user'] ) ? $data['user'] : null;
		$course = isset( $data['course'] ) ? $data['course'] : null;
		if ( ! $user || ! $course ) {
			return;
		}
		$settings = faldc_course_settings( $course->ID );
		if ( empty( $settings['enabled'] ) ) {
			return;
		}
		self::assign( $user->ID, $course->ID );
	}

	/**
	 * Returns the stored row for a student and course.
	 *
	 * @param int $user_id   User ID.
	 * @param int $course_id Course ID.
	 * @return object|null
	 */
	public static function get( $user_id, $course_id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d AND course_id = %d", $user_id, $course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Returns a row by ID.
	 *
	 * @param int $id Row ID.
	 * @return object|null
	 */
	public static function get_by_id( $id ) {
		global $wpdb;
		$table = self::table();
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Resolves the series (format without the number) for a course and date.
	 *
	 * @param int $course_id Course ID.
	 * @param int $timestamp Issue time.
	 * @return string Format with {NNN}/{N} left in place.
	 */
	public static function series( $course_id, $timestamp ) {
		$format = (string) faldc_setting( 'protocol_format' );
		if ( false === strpos( $format, '{NNN}' ) && false === strpos( $format, '{N}' ) ) {
			$format .= '-{NNN}';
		}
		$course = faldc_course_settings( $course_id );
		$code   = '' !== trim( $course['code'] ) ? trim( $course['code'] ) : (string) faldc_setting( 'default_code' );

		$series = strtr(
			$format,
			array(
				'{YYYY}' => wp_date( 'Y', $timestamp ),
				'{YY}'   => wp_date( 'y', $timestamp ),
				'{CODE}' => $code,
			)
		);

		return apply_filters( 'faldc_protocol_series', $series, $course_id, $timestamp );
	}

	/**
	 * Builds a protocol from a series and a number.
	 *
	 * @param string $series Series.
	 * @param int    $seq    Number.
	 * @return string
	 */
	public static function format( $series, $seq ) {
		$pad = max( 1, (int) faldc_setting( 'protocol_padding' ) );
		return strtr(
			$series,
			array(
				'{NNN}' => str_pad( (string) $seq, $pad, '0', STR_PAD_LEFT ),
				'{N}'   => (string) $seq,
			)
		);
	}

	/**
	 * Returns the existing protocol or assigns the next one.
	 *
	 * @param int    $user_id   User ID.
	 * @param int    $course_id Course ID.
	 * @param string $manual    Optional protocol typed by an admin (used as is).
	 * @param string $note      Optional note.
	 * @return object|WP_Error Row.
	 */
	public static function assign( $user_id, $course_id, $manual = '', $note = '' ) {
		global $wpdb;

		$existing = self::get( $user_id, $course_id );
		if ( $existing ) {
			return $existing;
		}

		$table     = self::table();
		$timestamp = faldc_completed_on( $user_id, $course_id );
		if ( ! $timestamp ) {
			$timestamp = time();
		}
		$group_id = faldc_get_user_group_id( $user_id, $course_id );
		$series   = '';
		$seq      = 0;
		$manual   = trim( (string) $manual );

		$wpdb->query( "SELECT GET_LOCK('faldc_protocols', 10)" );

		if ( '' !== $manual ) {
			$protocol = $manual;
		} else {
			$series   = self::series( $course_id, $timestamp );
			$max      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(seq) FROM {$table} WHERE series = %s", $series ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$start    = (int) apply_filters( 'faldc_protocol_start', 1, $series );
			$seq      = max( $max + 1, $start );
			$protocol = self::format( $series, $seq );
		}

		$ok = $wpdb->insert(
			$table,
			array(
				'protocol'   => $protocol,
				'series'     => $series,
				'seq'        => $seq,
				'user_id'    => $user_id,
				'course_id'  => $course_id,
				'group_id'   => $group_id,
				'issued_at'  => wp_date( 'Y-m-d H:i:s', $timestamp ),
				'created_by' => get_current_user_id(),
				'note'       => substr( (string) $note, 0, 255 ),
			),
			array( '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%d', '%s' )
		);

		$wpdb->query( "SELECT RELEASE_LOCK('faldc_protocols')" );

		if ( ! $ok ) {
			return new WP_Error( 'faldc_protocol_insert', __( 'The protocol could not be saved. It may already be in use.', 'fa-ld-certificates' ) );
		}

		$row = self::get( $user_id, $course_id );

		do_action( 'faldc_protocol_assigned', $row );

		return $row;
	}

	/**
	 * Changes the protocol text of a row (admin correction).
	 *
	 * @param int    $id       Row ID.
	 * @param string $protocol New protocol.
	 * @return bool|WP_Error
	 */
	public static function update_protocol( $id, $protocol ) {
		global $wpdb;
		$protocol = trim( (string) $protocol );
		if ( '' === $protocol ) {
			return new WP_Error( 'faldc_empty', __( 'The protocol cannot be empty.', 'fa-ld-certificates' ) );
		}
		$ok = $wpdb->update( self::table(), array( 'protocol' => $protocol ), array( 'id' => (int) $id ), array( '%s' ), array( '%d' ) );
		if ( false === $ok ) {
			return new WP_Error( 'faldc_protocol_update', __( 'The protocol could not be saved. It may already be in use.', 'fa-ld-certificates' ) );
		}
		return true;
	}

	/**
	 * Deletes a row. The number is not reused unless it was the last of its series.
	 *
	 * @param int $id Row ID.
	 * @return bool
	 */
	public static function delete( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	/**
	 * Lists rows for the admin screen.
	 *
	 * @param array $args search, page, per_page.
	 * @return array { rows, total }
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$args   = wp_parse_args( $args, array( 'search' => '', 'page' => 1, 'per_page' => 50 ) );
		$table  = self::table();
		$where  = '1=1';
		$params = array();

		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$user_ids = get_users(
				array(
					'search'         => '*' . $args['search'] . '*',
					'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
					'fields'         => 'ID',
					'number'         => 200,
				)
			);
			$where    = 'protocol LIKE %s';
			$params[] = $like;
			if ( $user_ids ) {
				$where .= ' OR user_id IN (' . implode( ',', array_map( 'intval', $user_ids ) ) . ')';
			}
		}

		$offset = ( max( 1, (int) $args['page'] ) - 1 ) * (int) $args['per_page'];

		$sql_total = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
		$sql_rows  = "SELECT * FROM {$table} WHERE {$where} ORDER BY issued_at DESC, id DESC LIMIT %d OFFSET %d";

		$total = (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $sql_total, $params ) ) : $wpdb->get_var( $sql_total ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$rows  = $wpdb->get_results( $wpdb->prepare( $sql_rows, array_merge( $params, array( (int) $args['per_page'], $offset ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL

		return array(
			'rows'  => $rows,
			'total' => $total,
		);
	}
}
