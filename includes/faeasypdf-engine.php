<?php
/**
 * PDF engine: a small public API around mPDF that other plugins and add-ons can use.
 *
 * Example:
 *   $mpdf = faeasypdf_get_mpdf( array( 'format' => 'A4-L', 'margin_top' => 0 ) );
 *   $mpdf->WriteHTML( $html );
 *   $mpdf->Output( 'file.pdf', 'I' );
 *
 * Or in one call:
 *   faeasypdf_render_pdf( $html, array( 'filename' => 'file.pdf', 'dest' => 'I' ) );
 *
 * @since 3.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the mPDF autoloader once.
 *
 * @return bool True when mPDF is available.
 */
function faeasypdf_load_mpdf() {

	if ( class_exists( '\Mpdf\Mpdf' ) ) {
		return true;
	}

	$autoload = FAEASYPDF_PLUGIN_DIR . 'vendor/autoload.php';

	if ( file_exists( $autoload ) ) {
		require_once $autoload;
	}

	return class_exists( '\Mpdf\Mpdf' );
}

/**
 * Fonts bundled with the plugin, in mPDF fontdata format.
 * Inter and Plus Jakarta Sans are released under the SIL Open Font License 1.1.
 *
 * @return array
 */
function faeasypdf_bundled_fonts() {

	return apply_filters(
		'faeasypdf_bundled_fonts',
		array(
			'inter'   => array(
				'R' => 'Inter-Regular.ttf',
				'B' => 'Inter-SemiBold.ttf',
			),
			'jakarta' => array(
				'R' => 'PlusJakartaSans-Bold.ttf',
				'B' => 'PlusJakartaSans-ExtraBold.ttf',
			),
		)
	);
}

/**
 * Default temporary directory for mPDF (inside uploads, so it is writable).
 *
 * @return string
 */
function faeasypdf_temp_dir() {

	$dir = '';

	if ( function_exists( 'wp_upload_dir' ) ) {
		$upload = wp_upload_dir();
		if ( empty( $upload['error'] ) ) {
			$dir = trailingslashit( $upload['basedir'] ) . 'faeasypdf-tmp';
		}
	}

	if ( ! $dir ) {
		$dir = FAEASYPDF_PLUGIN_DIR . 'tmp';
	}

	if ( ! is_dir( $dir ) ) {
		if ( function_exists( 'wp_mkdir_p' ) ) {
			wp_mkdir_p( $dir );
		} else {
			@mkdir( $dir, 0755, true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
	}

	return apply_filters( 'faeasypdf_mpdf_temp_dir', $dir );
}

/**
 * Creates a configured mPDF instance.
 *
 * @param array $config mPDF configuration overrides (format, margins, default_font...).
 * @return \Mpdf\Mpdf|WP_Error
 */
function faeasypdf_get_mpdf( $config = array() ) {

	if ( ! faeasypdf_load_mpdf() ) {
		return new WP_Error( 'faeasypdf_no_mpdf', __( 'mPDF library not found. Run composer install in the plugin folder.', 'faeasypdf' ) );
	}

	$default_config      = ( new \Mpdf\Config\ConfigVariables() )->getDefaults();
	$default_font_config = ( new \Mpdf\Config\FontVariables() )->getDefaults();

	$font_dirs   = $default_config['fontDir'];
	$font_dirs[] = FAEASYPDF_PLUGIN_DIR . 'assets/fonts';

	$config = array_merge(
		array(
			'tempDir'  => faeasypdf_temp_dir(),
			'format'   => 'A4',
			'fontDir'  => apply_filters( 'faeasypdf_mpdf_font_dir', $font_dirs ),
			'fontdata' => apply_filters( 'faeasypdf_mpdf_font_data', array_merge( $default_font_config['fontdata'], faeasypdf_bundled_fonts() ) ),
		),
		$config
	);

	try {
		return new \Mpdf\Mpdf( apply_filters( 'faeasypdf_engine_config', $config ) );
	} catch ( \Exception $e ) {
		return new WP_Error( 'faeasypdf_mpdf_error', $e->getMessage() );
	}
}

/**
 * Renders HTML to PDF.
 *
 * @param string|array $html HTML string, or an array of HTML chunks written in order.
 * @param array        $args {
 *     @type array  $config   mPDF config overrides.
 *     @type string $filename File name (default document.pdf).
 *     @type string $dest     mPDF destination: I (inline), D (download), S (return string), F (file path in $filename).
 *     @type string $title    PDF title metadata.
 *     @type string $author   PDF author metadata.
 * }
 * @return string|true|WP_Error PDF string when dest is S, true otherwise.
 */
function faeasypdf_render_pdf( $html, $args = array() ) {

	$args = wp_parse_args(
		$args,
		array(
			'config'   => array(),
			'filename' => 'document.pdf',
			'dest'     => 'I',
			'title'    => '',
			'author'   => function_exists( 'get_bloginfo' ) ? get_bloginfo( 'name' ) : '',
		)
	);

	$mpdf = faeasypdf_get_mpdf( $args['config'] );

	if ( is_wp_error( $mpdf ) ) {
		return $mpdf;
	}

	try {
		foreach ( (array) $html as $chunk ) {
			$mpdf->WriteHTML( $chunk );
		}

		if ( $args['title'] ) {
			$mpdf->SetTitle( $args['title'] );
		}
		if ( $args['author'] ) {
			$mpdf->SetAuthor( $args['author'] );
		}

		$out = $mpdf->Output( $args['filename'], $args['dest'] );
	} catch ( \Exception $e ) {
		return new WP_Error( 'faeasypdf_mpdf_error', $e->getMessage() );
	}

	return 'S' === $args['dest'] ? $out : true;
}
