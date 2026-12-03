<?php
/*
 * Plugin Name: FA Certificates for LearnDash
 * Version: 1.0.0
 * Plugin URI: https://franticape.com/plugins/faeasypdf
 * Description: Professional course certificates for LearnDash with progressive protocol numbers, organisation (employer) data from LearnDash Groups, student birth data, course modules and syllabus. Add-on for Easy WP To PDF.
 * Author: Frantic Ape
 * Author URI: https://franticape.com
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * Text Domain: fa-ld-certificates
 * Domain Path: /languages/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FALDC_VERSION', '1.0.0' );
define( 'FALDC_FILE', __FILE__ );
define( 'FALDC_DIR', plugin_dir_path( __FILE__ ) );
define( 'FALDC_URL', plugin_dir_url( __FILE__ ) );

require_once FALDC_DIR . 'includes/class-faldc-protocols.php';

register_activation_hook( __FILE__, array( 'FALDC_Protocols', 'install' ) );

add_action( 'plugins_loaded', 'faldc_boot', 20 );

/**
 * Boots the add-on when Easy WP To PDF and LearnDash are active.
 */
function faldc_boot() {

	load_plugin_textdomain( 'fa-ld-certificates', false, dirname( plugin_basename( FALDC_FILE ) ) . '/languages' );

	$missing = array();

	if ( ! function_exists( 'faeasypdf_get_mpdf' ) ) {
		$missing[] = 'Easy WP To PDF 3.0+';
	}
	if ( ! defined( 'LEARNDASH_VERSION' ) ) {
		$missing[] = 'LearnDash LMS';
	}

	if ( $missing ) {
		add_action(
			'admin_notices',
			function () use ( $missing ) {
				echo '<div class="notice notice-error"><p>';
				/* translators: %s: list of missing plugins */
				printf( esc_html__( 'FA Certificates for LearnDash needs: %s.', 'fa-ld-certificates' ), esc_html( implode( ', ', $missing ) ) );
				echo '</p></div>';
			}
		);
		return;
	}

	require_once FALDC_DIR . 'includes/faldc-functions.php';
	require_once FALDC_DIR . 'includes/class-faldc-fields.php';
	require_once FALDC_DIR . 'includes/class-faldc-certificate.php';

	FALDC_Protocols::init();
	FALDC_Fields::init();
	FALDC_Certificate::init();

	if ( is_admin() ) {
		require_once FALDC_DIR . 'includes/class-faldc-admin.php';
		FALDC_Admin::init();
	}
}
