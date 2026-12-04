<?php
/**
 * Renders a sample certificate outside WordPress, to check the template quickly.
 *
 * Usage (from the core plugin folder, after composer install):
 *   php addons/fa-ld-certificates/tests/render-sample.php /tmp/sample.pdf [logo-light.png] [org-logo.png] [our-signature.png] [org-signature.png]
 *
 * Only for development: it defines minimal stand-ins for the WordPress functions the template uses.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'FAEASYPDF_PLUGIN_DIR', dirname( __DIR__, 3 ) . '/' );
define( 'FALDC_DIR', dirname( __DIR__ ) . '/' );

class WP_Error {
	public $m;
	public function __construct( $c = '', $m = '' ) { $this->m = $m; }
	public function get_error_message() { return $this->m; }
}
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function __( $s ) { return $s; }
function esc_html__( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_html_e( $s ) { echo htmlspecialchars( $s, ENT_QUOTES ); }
function esc_attr_e( $s ) { echo htmlspecialchars( $s, ENT_QUOTES ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function apply_filters( $tag, $value ) { return $value; }
function trailingslashit( $s ) { return rtrim( $s, '/' ) . '/'; }
function wp_parse_args( $a, $d ) { return array_merge( $d, (array) $a ); }
function get_bloginfo() { return 'Studio Leto'; }
function locate_template() { return ''; }
function number_format_i18n( $n, $d = 0 ) { return number_format( $n, $d, ',', '.' ); }
function sanitize_file_name( $s ) { return preg_replace( '/[^A-Za-z0-9._-]+/', '-', $s ); }
function wp_upload_dir() { return array( 'basedir' => sys_get_temp_dir(), 'error' => false ); }
function wp_mkdir_p( $d ) { return @mkdir( $d, 0755, true ); }
function wp_die( $m ) { fwrite( STDERR, $m . "\n" ); exit( 1 ); }

require FAEASYPDF_PLUGIN_DIR . 'includes/faeasypdf-engine.php';
require FALDC_DIR . 'includes/faldc-functions.php';
require FALDC_DIR . 'includes/class-faldc-certificate.php';

$out        = isset( $argv[1] ) ? $argv[1] : sys_get_temp_dir() . '/faldc-sample.pdf';
$logo_light = isset( $argv[2] ) ? realpath( $argv[2] ) : '';
$org_logo   = isset( $argv[3] ) ? realpath( $argv[3] ) : '';
$sign_ours  = isset( $argv[4] ) ? realpath( $argv[4] ) : '';
$sign_org   = isset( $argv[5] ) ? realpath( $argv[5] ) : '';

$parts = faldc_parse_parts( "Parte generale | 08 – 20 maggio 2026 | 4 | E-learning\nParte specifica | 10 e 11 giugno 2026 | 8 | Videoconferenza sincrona" );
$total = 0;
foreach ( $parts as $p ) {
	$total += $p['hours'];
}

$data = array(
	'heading'      => 'Attestato di frequenza',
	'subheading'   => 'con verifica finale dell’apprendimento',
	'eyebrow'      => 'Formazione · Sicurezza sul lavoro',
	'protocol'     => '2026SL-LAV-052',
	'student'      => 'Mario Rossi',
	'birth_place'  => 'Napoli',
	'birth_date'   => '29/12/1998',
	'course_title' => 'Formazione generale e specifica dei lavoratori',
	'legal'        => 'ai sensi dell’art. 37 del D.Lgs. 81/2008 e ss.mm.ii. e dell’Accordo Stato-Regioni del 17 aprile 2025',
	'parts'        => $parts,
	'total_hours'  => $total,
	'outcome'      => 'Verifica finale dell’apprendimento: superata',
	'program'      => faldc_parse_program(
		"# Parte generale | 4 ore · E-learning\nLa valutazione dei rischi\nConcetto di rischio\nConcetto di danno\nConcetto di prevenzione\nConcetto di protezione\nOrganizzazione della prevenzione aziendale\nDiritti, doveri e sanzioni per i vari soggetti aziendali\nOrgani di vigilanza, di controllo e assistenza nei rapporti con le aziende\n"
		. "# Parte specifica | 8 ore · Videoconferenza\nRischi di natura fisica e strutturale\nRischi ambientali e di igiene\nRischi ergonomici\nRischi infortuni e meccanici: ambienti di lavoro, vie di fuga, attrezzature, infortuni e mancati infortuni\nRischi fisici e microclima: illuminazione, videoterminali, gestione del microclima\nApprofondimenti sui rischi specifici di settore\nGestione emergenze: misure antincendio, evacuazione, primo soccorso\nSegnaletica e procedure: segnaletica di sicurezza, gestione dei DPI\nPsicologia della sicurezza"
	),
	'responsible'  => array( 'name' => 'Ing. Vito Leto', 'role' => 'Il responsabile del progetto formativo', 'sign' => $sign_ours ),
	'issuer'       => array(
		'name'       => 'Studio Leto – Ingegneria',
		'lines'      => array( 'Via Umberto I°, 200 – 98051', 'Barcellona Pozzo di Gotto (ME)', '+39 090 9794433', 'info@studioleto.it · www.studioleto.it' ),
		'logo_light' => $logo_light,
		'logo_dark'  => '',
	),
	'claim'        => array( 'Ingegneria.', 'Sicurezza.', 'Valore per il', 'futuro.' ),
	'footer_note'  => 'Il programma didattico è riportato sul retro. Conservare per eventuali verifiche degli organi di vigilanza.',
	'colors'       => array( 'primary' => '#051b34', 'accent' => '#2563ff' ),
	'issue_date'   => '11/06/2026',
	'issue_place'  => 'Palermo',
	'org'          => array(
		'name'          => 'Comune di Palermo – Comando Polizia Municipale',
		'address'       => 'Via Ugo La Malfa, 72 – 90146 Palermo',
		'ateco'         => '84.24.00',
		'logo'          => $org_logo,
		'employer_name' => 'Gen. Angelo Colucciello',
		'employer_role' => 'Il datore di lavoro',
		'employer_sign' => $sign_org,
	),
);

$html = FALDC_Certificate::html( $data );
file_put_contents( preg_replace( '/\.pdf$/', '.html', $out ), $html );

$res = faeasypdf_render_pdf(
	$html,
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
		),
		'filename' => $out,
		'dest'     => 'F',
	)
);

echo is_wp_error( $res ) ? 'ERROR: ' . $res->get_error_message() . "\n" : "OK {$out}\n";
