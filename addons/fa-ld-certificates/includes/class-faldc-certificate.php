<?php
/**
 * Certificate: data, rendering and download links.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FALDC_Certificate {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_output' ) );
		add_shortcode( 'fa_certificate_link', array( __CLASS__, 'shortcode_link' ) );

		if ( faldc_setting( 'replace_ld_link' ) ) {
			add_filter( 'learndash_course_certificate_link', array( __CLASS__, 'filter_ld_link' ), 20, 3 );
		}
	}

	/**
	 * Download URL for a student's certificate.
	 *
	 * @param int $course_id Course ID.
	 * @param int $user_id   Student ID.
	 * @return string
	 */
	public static function url( $course_id, $user_id ) {
		return add_query_arg(
			array(
				'faldc_certificate' => (int) $course_id,
				'user'              => (int) $user_id,
				'_wpnonce'          => wp_create_nonce( 'faldc_cert_' . (int) $course_id . '_' . (int) $user_id ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Replaces the LearnDash certificate link for courses that use FA certificates.
	 *
	 * @param string $link      Original link.
	 * @param int    $course_id Course ID.
	 * @param int    $user_id   User ID.
	 * @return string
	 */
	public static function filter_ld_link( $link, $course_id = 0, $user_id = 0 ) {
		$course_id = (int) $course_id;
		$user_id   = $user_id ? (int) $user_id : get_current_user_id();
		if ( ! $course_id || ! $user_id ) {
			return $link;
		}
		$settings = faldc_course_settings( $course_id );
		if ( empty( $settings['enabled'] ) || ! faldc_completed_on( $user_id, $course_id ) ) {
			return $link;
		}
		return self::url( $course_id, $user_id );
	}

	/**
	 * [fa_certificate_link course_id="" label=""] shows a download link when the current user completed the course.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_link( $atts ) {
		$atts      = shortcode_atts(
			array(
				'course_id' => 0,
				'label'     => __( 'Download certificate', 'fa-ld-certificates' ),
				'class'     => 'faldc-certificate-link',
			),
			$atts,
			'fa_certificate_link'
		);
		$course_id = $atts['course_id'] ? (int) $atts['course_id'] : (int) get_the_ID();
		$user_id   = get_current_user_id();
		if ( ! $course_id || ! $user_id ) {
			return '';
		}
		$settings = faldc_course_settings( $course_id );
		if ( empty( $settings['enabled'] ) || ! faldc_completed_on( $user_id, $course_id ) ) {
			return '';
		}
		return '<a class="' . esc_attr( $atts['class'] ) . '" href="' . esc_url( self::url( $course_id, $user_id ) ) . '" target="_blank" rel="noopener">' . esc_html( $atts['label'] ) . '</a>';
	}

	/**
	 * Whether the current user may see a student's certificate.
	 *
	 * @param int $user_id Student ID.
	 * @return bool
	 */
	public static function can_view( $user_id ) {
		$current = get_current_user_id();
		if ( ! $current ) {
			return false;
		}
		if ( $current === (int) $user_id || current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( function_exists( 'learndash_is_group_leader_of_user' ) && learndash_is_group_leader_of_user( $current, $user_id ) ) {
			return true;
		}
		return (bool) apply_filters( 'faldc_can_view_certificate', false, $user_id, $current );
	}

	/**
	 * Handles certificate download and admin preview requests.
	 */
	public static function maybe_output() {

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['faldc_preview'] ) ) {
			$course_id = absint( $_GET['faldc_preview'] );
			$nonce     = isset( $_GET['_wpnonce'] ) ? sanitize_key( $_GET['_wpnonce'] ) : '';
			if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( $nonce, 'faldc_preview_' . $course_id ) ) {
				wp_die( esc_html__( 'You are not allowed to view this certificate.', 'fa-ld-certificates' ), 403 );
			}
			self::output( self::sample_data( $course_id ), 'I' );
			exit;
		}

		if ( ! isset( $_GET['faldc_certificate'] ) ) {
			return;
		}

		$course_id = absint( $_GET['faldc_certificate'] );
		$user_id   = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : get_current_user_id();
		$nonce     = isset( $_GET['_wpnonce'] ) ? sanitize_key( $_GET['_wpnonce'] ) : '';
		// phpcs:enable

		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}

		if ( ! wp_verify_nonce( $nonce, 'faldc_cert_' . $course_id . '_' . $user_id ) || ! self::can_view( $user_id ) ) {
			wp_die( esc_html__( 'You are not allowed to view this certificate.', 'fa-ld-certificates' ), 403 );
		}

		$settings = faldc_course_settings( $course_id );
		if ( empty( $settings['enabled'] ) ) {
			wp_die( esc_html__( 'Certificates are not enabled for this course.', 'fa-ld-certificates' ), 404 );
		}

		if ( ! faldc_completed_on( $user_id, $course_id ) ) {
			wp_die( esc_html__( 'The course has not been completed yet.', 'fa-ld-certificates' ), 403 );
		}

		$row = FALDC_Protocols::assign( $user_id, $course_id );
		if ( is_wp_error( $row ) ) {
			wp_die( esc_html( $row->get_error_message() ) );
		}

		self::output( self::data( $user_id, $course_id, $row ), 'I' );
		exit;
	}

	/**
	 * Builds the template data for a real student.
	 *
	 * @param int    $user_id   Student ID.
	 * @param int    $course_id Course ID.
	 * @param object $row       Protocol row.
	 * @return array
	 */
	public static function data( $user_id, $course_id, $row ) {

		$user     = get_userdata( $user_id );
		$course   = faldc_course_settings( $course_id );
		$group_id = $row && $row->group_id ? (int) $row->group_id : faldc_get_user_group_id( $user_id, $course_id );
		$group    = $group_id ? faldc_group_settings( $group_id ) : faldc_group_settings( 0 );

		$name = trim( $user->first_name . ' ' . $user->last_name );
		if ( '' === $name ) {
			$name = $user->display_name;
		}

		$birth_date = (string) get_user_meta( $user_id, 'faldc_birth_date', true );
		$completed  = faldc_completed_on( $user_id, $course_id );

		$data = self::base_data( $course_id );

		$data['protocol']    = $row ? $row->protocol : '';
		$data['student']     = $name;
		$data['birth_place'] = (string) get_user_meta( $user_id, 'faldc_birth_place', true );
		$data['birth_date']  = $birth_date ? wp_date( 'd/m/Y', strtotime( $birth_date . ' 12:00:00' ) ) : '';
		$data['issue_date']  = wp_date( 'd/m/Y', $completed ? $completed : time() );
		$data['org']         = array(
			'name'          => $group['name'],
			'address'       => $group['address'],
			'ateco'         => $group['ateco'],
			'logo'          => faldc_attachment_path( $group['logo'] ),
			'employer_name' => $group['employer_name'],
			'employer_role' => $group['employer_role'],
			'employer_sign' => faldc_attachment_path( $group['employer_signature'] ),
		);
		$data['issue_place'] = '' !== $group['place'] ? $group['place'] : (string) faldc_setting( 'default_place' );

		return apply_filters( 'faldc_certificate_data', $data, $user_id, $course_id, $row );
	}

	/**
	 * Course and issuer data shared by real certificates and previews.
	 *
	 * @param int $course_id Course ID.
	 * @return array
	 */
	public static function base_data( $course_id ) {
		$s      = faldc_setting();
		$course = faldc_course_settings( $course_id );
		$parts  = faldc_parse_parts( $course['parts'] );
		$total  = 0;
		foreach ( $parts as $p ) {
			$total += $p['hours'];
		}

		return array(
			'heading'      => $s['heading'],
			'subheading'   => $s['subheading'],
			'eyebrow'      => $s['eyebrow'],
			'course_title' => '' !== $course['title'] ? $course['title'] : get_the_title( $course_id ),
			'legal'        => $course['legal'],
			'parts'        => $parts,
			'total_hours'  => $total,
			'outcome'      => $course['outcome'],
			'program'      => faldc_parse_program( $course['program'] ),
			'responsible'  => array(
				'name' => $s['responsible_name'],
				'role' => $s['responsible_role'],
				'sign' => faldc_attachment_path( $s['responsible_signature'] ),
			),
			'issuer'       => array(
				'name'       => $s['issuer_name'],
				'lines'      => array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $s['issuer_lines'] ) ) ),
				'logo_light' => faldc_attachment_path( $s['issuer_logo_light'] ),
				'logo_dark'  => faldc_attachment_path( $s['issuer_logo_dark'] ),
			),
			'claim'        => array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $s['claim'] ) ) ),
			'footer_note'  => $s['footer_note'],
			'colors'       => array(
				'primary' => sanitize_hex_color( $s['color_primary'] ) ? $s['color_primary'] : '#051b34',
				'accent'  => sanitize_hex_color( $s['color_accent'] ) ? $s['color_accent'] : '#2563ff',
			),
		);
	}

	/**
	 * Sample data for the admin preview.
	 *
	 * @param int $course_id Course ID.
	 * @return array
	 */
	public static function sample_data( $course_id ) {
		$data                = self::base_data( $course_id );
		$data['protocol']    = FALDC_Protocols::format( FALDC_Protocols::series( $course_id, time() ), 1 );
		$data['student']     = 'Mario Rossi';
		$data['birth_place'] = 'Napoli';
		$data['birth_date']  = '29/12/1998';
		$data['issue_date']  = wp_date( 'd/m/Y' );
		$data['issue_place'] = (string) faldc_setting( 'default_place' );
		$data['org']         = array(
			'name'          => __( 'Sample organisation', 'fa-ld-certificates' ),
			'address'       => 'Via Roma 1 – 00100 Roma',
			'ateco'         => '84.24.00',
			'logo'          => '',
			'employer_name' => 'Nome Cognome',
			'employer_role' => __( 'The employer', 'fa-ld-certificates' ),
			'employer_sign' => '',
		);
		return apply_filters( 'faldc_certificate_sample_data', $data, $course_id );
	}

	/**
	 * Background SVG for the first page (navy panel with diagonal edge) or the second (narrow panel).
	 *
	 * @param array $colors primary, accent.
	 * @param bool  $narrow Narrow panel for following pages.
	 * @return string SVG markup (297 × 210 mm viewBox).
	 */
	public static function background_svg( $colors, $narrow = false ) {
		$p = esc_attr( $colors['primary'] );
		$a = esc_attr( $colors['accent'] );

		// panel: top width / bottom width (mm); accent strip is 2.6 mm wider.
		list( $top, $bottom ) = $narrow ? array( 32, 22 ) : array( 72, 58.3 );
		$at                   = $top + 2.6;
		$ab                   = $bottom + 2.6;
		$frame_left           = $narrow ? 37 : 75;

		return '<svg xmlns="http://www.w3.org/2000/svg" width="297mm" height="210mm" viewBox="0 0 297 210">'
			. '<defs><linearGradient id="g" x1="0" y1="0" x2="0.35" y2="1"><stop offset="0" stop-color="' . $p . '" stop-opacity="0.86"/><stop offset="0.7" stop-color="' . $p . '"/></linearGradient></defs>'
			. '<rect x="0" y="0" width="297" height="210" fill="#ffffff"/>'
			. '<polygon points="0,0 ' . $at . ',0 ' . $ab . ',210 0,210" fill="' . $a . '"/>'
			. '<polygon points="0,0 ' . $top . ',0 ' . $bottom . ',210 0,210" fill="' . $p . '"/>'
			. '<polygon points="0,0 ' . $top . ',0 ' . $bottom . ',210 0,210" fill="url(#g)"/>'
			. '<polyline points="' . $frame_left . ',7 290,7 290,203 ' . $frame_left . ',203" fill="none" stroke="#d5dbe4" stroke-width="0.35"/>'
			. '<polyline points="274,7 290,7 290,23" fill="none" stroke="' . $a . '" stroke-width="1.2"/>'
			. '</svg>';
	}

	/**
	 * Writes a background SVG to the temp dir and returns its path.
	 *
	 * @param array $colors Colors.
	 * @param bool  $narrow Narrow variant.
	 * @return string
	 */
	public static function background_file( $colors, $narrow = false ) {
		$svg  = self::background_svg( $colors, $narrow );
		$file = trailingslashit( faeasypdf_temp_dir() ) . 'faldc-bg-' . md5( $svg ) . '.svg';
		if ( ! file_exists( $file ) ) {
			file_put_contents( $file, $svg ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		return $file;
	}

	/**
	 * Renders the HTML of the certificate.
	 *
	 * @param array $d Data.
	 * @return string
	 */
	public static function html( $d ) {
		$bg1      = self::background_file( $d['colors'], false );
		$bg2      = self::background_file( $d['colors'], true );
		$template = locate_template( array( 'faeasypdf/fa-ld-certificate.php' ) );
		if ( ! $template ) {
			$template = FALDC_DIR . 'templates/certificate.php';
		}
		$template = apply_filters( 'faldc_certificate_template', $template, $d );
		ob_start();
		include $template;
		return ob_get_clean();
	}

	/**
	 * Outputs the PDF.
	 *
	 * @param array  $d    Data.
	 * @param string $dest mPDF destination (I inline, D download, S string).
	 * @return mixed
	 */
	public static function output( $d, $dest = 'I' ) {
		$filename = sanitize_file_name( trim( ( $d['protocol'] ? $d['protocol'] . ' ' : '' ) . $d['student'] ) ) . '.pdf';

		$result = faeasypdf_render_pdf(
			self::html( $d ),
			array(
				'config'   => array(
					'format'        => 'A4-L',
					'margin_left'   => 0,
					'margin_right'  => 0,
					'margin_top'    => 0,
					'margin_bottom' => 0,
					'margin_header' => 0,
					'margin_footer' => 0,
					'default_font'  => 'inter',
					'img_dpi'       => 150,
				),
				'filename' => $filename,
				'dest'     => $dest,
				'title'    => $d['heading'] . ' – ' . $d['student'],
			)
		);

		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}
		return $result;
	}
}
