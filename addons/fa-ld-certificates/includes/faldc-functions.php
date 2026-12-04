<?php
/**
 * Helpers and settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default settings.
 *
 * @return array
 */
function faldc_default_settings() {
	return array(
		'protocol_format'      => '{YYYY}-{CODE}-{NNN}',
		'protocol_padding'     => 3,
		'default_code'         => 'CERT',
		'assign_on_completion' => 1,
		'replace_ld_link'      => 1,
		'issuer_name'          => get_bloginfo( 'name' ),
		'issuer_lines'         => '',
		'issuer_logo_dark'     => 0,
		'issuer_logo_light'    => 0,
		'claim'                => '',
		'color_primary'        => '#051b34',
		'color_accent'         => '#2563ff',
		'responsible_name'     => '',
		'responsible_role'     => __( 'Training project manager', 'fa-ld-certificates' ),
		'responsible_signature' => 0,
		'default_place'        => '',
		'footer_note'          => __( 'Keep this document for any inspection by the supervisory authorities.', 'fa-ld-certificates' ),
		'heading'              => __( 'Certificate of attendance', 'fa-ld-certificates' ),
		'subheading'           => __( 'with final learning assessment', 'fa-ld-certificates' ),
		'eyebrow'              => __( 'Training · Health and safety at work', 'fa-ld-certificates' ),
	);
}

/**
 * Returns all settings or one value.
 *
 * @param string $key Optional key.
 * @return mixed
 */
function faldc_setting( $key = null ) {
	$settings = wp_parse_args( (array) get_option( 'faldc_settings', array() ), faldc_default_settings() );
	if ( null === $key ) {
		return $settings;
	}
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

/**
 * Course settings, with defaults.
 *
 * @param int $course_id Course ID.
 * @return array
 */
function faldc_course_settings( $course_id ) {
	$defaults = array(
		'enabled'  => '',
		'title'    => '',
		'legal'    => '',
		'code'     => '',
		'parts'    => '',
		'program'  => '',
		'outcome'  => __( 'Final learning assessment: passed', 'fa-ld-certificates' ),
	);
	$saved = get_post_meta( $course_id, '_faldc_course', true );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * Organisation (ente) data stored on a LearnDash group.
 *
 * @param int $group_id Group ID.
 * @return array
 */
function faldc_group_settings( $group_id ) {
	$defaults = array(
		'name'          => '',
		'address'       => '',
		'ateco'         => '',
		'logo'          => 0,
		'employer_name' => '',
		'employer_role' => __( 'The employer', 'fa-ld-certificates' ),
		'employer_signature' => 0,
		'place'         => '',
	);
	$saved = get_post_meta( $group_id, '_faldc_group', true );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * Finds the organisation (LearnDash group) of a student for a course.
 * Order: manual override on the user, then a group that has the course and organisation data,
 * then any group of the user with organisation data.
 *
 * @param int $user_id   User ID.
 * @param int $course_id Course ID.
 * @return int Group ID or 0.
 */
function faldc_get_user_group_id( $user_id, $course_id ) {

	$override = (int) get_user_meta( $user_id, 'faldc_group_id', true );
	if ( $override && 'groups' === get_post_type( $override ) ) {
		return $override;
	}

	if ( ! function_exists( 'learndash_get_users_group_ids' ) ) {
		return 0;
	}

	$group_ids = array_map( 'intval', (array) learndash_get_users_group_ids( $user_id ) );
	$fallback  = 0;

	foreach ( $group_ids as $group_id ) {
		$data = faldc_group_settings( $group_id );
		$has  = '' !== trim( $data['name'] );
		if ( ! $has ) {
			continue;
		}
		if ( ! $fallback ) {
			$fallback = $group_id;
		}
		if ( function_exists( 'learndash_group_enrolled_courses' ) ) {
			$courses = array_map( 'intval', (array) learndash_group_enrolled_courses( $group_id ) );
			if ( in_array( (int) $course_id, $courses, true ) ) {
				return $group_id;
			}
		}
	}

	return (int) apply_filters( 'faldc_user_group_id', $fallback, $user_id, $course_id );
}

/**
 * Completion timestamp of a course for a user (0 if not completed).
 *
 * @param int $user_id   User ID.
 * @param int $course_id Course ID.
 * @return int
 */
function faldc_completed_on( $user_id, $course_id ) {

	$ts = 0;

	if ( function_exists( 'learndash_user_get_course_completed_date' ) ) {
		$ts = (int) learndash_user_get_course_completed_date( $user_id, $course_id );
	}
	if ( ! $ts ) {
		$ts = (int) get_user_meta( $user_id, 'course_completed_' . $course_id, true );
	}
	if ( ! $ts && function_exists( 'learndash_course_completed' ) && learndash_course_completed( $user_id, $course_id ) ) {
		$ts = time();
	}

	return $ts;
}

/**
 * Parses course modules from text lines: "Name | dates | hours | delivery".
 *
 * @param string $text Raw text.
 * @return array
 */
function faldc_parse_parts( $text ) {
	$parts = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$cols    = array_map( 'trim', explode( '|', $line ) );
		$parts[] = array(
			'name'     => isset( $cols[0] ) ? $cols[0] : '',
			'dates'    => isset( $cols[1] ) ? $cols[1] : '',
			'hours'    => isset( $cols[2] ) ? (float) str_replace( ',', '.', $cols[2] ) : 0,
			'delivery' => isset( $cols[3] ) ? $cols[3] : '',
		);
	}
	return $parts;
}

/**
 * Parses the syllabus. Lines starting with "#" open a section ("# Name | note"),
 * other lines are topics; "Label: text" makes the label bold.
 *
 * @param string $text Raw text.
 * @return array
 */
function faldc_parse_program( $text ) {
	$sections = array();
	$current  = null;
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		if ( '#' === $line[0] ) {
			if ( $current ) {
				$sections[] = $current;
			}
			$head    = array_map( 'trim', explode( '|', ltrim( $line, "# \t" ) ) );
			$current = array(
				'title' => $head[0],
				'note'  => isset( $head[1] ) ? $head[1] : '',
				'items' => array(),
			);
			continue;
		}
		if ( ! $current ) {
			$current = array( 'title' => '', 'note' => '', 'items' => array() );
		}
		$line = ltrim( $line, "-•* \t" );
		$item = array( 'label' => '', 'text' => $line );
		if ( preg_match( '/^([^:]{2,60}):\s+(.+)$/u', $line, $m ) ) {
			$item = array( 'label' => $m[1], 'text' => $m[2] );
		}
		$current['items'][] = $item;
	}
	if ( $current ) {
		$sections[] = $current;
	}
	return $sections;
}

/**
 * Formats hours: 4 -> "4", 1.5 -> "1,5".
 *
 * @param float $hours Hours.
 * @return string
 */
function faldc_format_hours( $hours ) {
	$hours = (float) $hours;
	return floor( $hours ) == $hours ? (string) (int) $hours : number_format_i18n( $hours, 1 );
}

/**
 * Local file path for an attachment (mPDF reads files faster than URLs).
 *
 * @param int $attachment_id Attachment ID.
 * @return string
 */
function faldc_attachment_path( $attachment_id ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $attachment_id ) {
		return '';
	}
	$path = get_attached_file( $attachment_id );
	return ( $path && file_exists( $path ) ) ? $path : (string) wp_get_attachment_url( $attachment_id );
}
