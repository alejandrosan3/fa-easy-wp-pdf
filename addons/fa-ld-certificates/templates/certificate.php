<?php
/**
 * Certificate template (mPDF HTML, A4 landscape).
 *
 * Copy to your theme as faeasypdf/fa-ld-certificate.php to customise it.
 *
 * Available variables:
 *   $d   array  certificate data (see FALDC_Certificate::data()).
 *   $bg1 string path of the first page background (SVG).
 *   $bg2 string path of the following pages background (SVG).
 *
 * @package fa-ld-certificates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$primary = esc_attr( $d['colors']['primary'] );
$accent  = esc_attr( $d['colors']['accent'] );
$org     = $d['org'];
$program = array_filter(
	$d['program'],
	function ( $s ) {
		return ! empty( $s['items'] );
	}
);
$pages   = $program ? 2 : 1;
?>
<html>
<head>
<style>
	body { font-family: inter; color: #3b4a5e; font-size: 9pt; }
	.abs { position: absolute; }
	.j { font-family: jakarta; }
	.lbl { font-size: 6.3pt; letter-spacing: 1.3pt; text-transform: uppercase; color: #7a8799; }
	.navy { color: <?php echo $primary; ?>; }
	.accent { color: <?php echo $accent; ?>; }
	.eyebrow { font-family: jakarta; font-size: 8pt; letter-spacing: 2.5pt; text-transform: uppercase; color: <?php echo $accent; ?>; }
	h1 { font-family: jakarta; font-weight: bold; font-size: 34pt; line-height: 1; color: <?php echo $primary; ?>; margin: 2mm 0 0 0; }
	.sub { font-family: jakarta; font-size: 12pt; color: <?php echo $primary; ?>; margin-top: 1.5mm; }
	.bar { width: 16mm; height: 1.1mm; background: <?php echo $accent; ?>; margin: 5mm 0 0 0; font-size: 1pt; }
	.student { font-family: jakarta; font-size: 24pt; color: <?php echo $primary; ?>; text-transform: uppercase; line-height: 1.1; }
	.course { font-family: jakarta; font-size: 12.5pt; color: <?php echo $primary; ?>; text-transform: uppercase; line-height: 1.2; }
	.small { font-size: 7.8pt; color: #5d6b7e; line-height: 1.45; }
	b, strong { font-weight: bold; color: <?php echo $primary; ?>; }
	table.parts { width: 100%; border-collapse: collapse; margin-top: 11mm; }
	table.parts th { font-size: 6.2pt; letter-spacing: 1.2pt; text-transform: uppercase; color: #7a8799; font-weight: normal; text-align: left; padding: 0 3mm 1.6mm 0; border-bottom: 0.3mm solid #d5dbe4; }
	table.parts td { font-size: 9.4pt; padding: 3.2mm 3mm 3.2mm 0; border-bottom: 0.3mm solid #d5dbe4; vertical-align: top; }
	table.parts td.name, table.parts td.hours { font-family: jakarta; color: <?php echo $primary; ?>; }
	table.parts tr.total td { background: #f3f5f8; border-bottom: none; }
	td.sign-line { border-bottom: 0.3mm solid <?php echo $primary; ?>; height: 14mm; }
	.sign-role { font-size: 5.8pt; letter-spacing: 0.9pt; text-transform: uppercase; color: #7a8799; text-align: center; padding-top: 1.5mm; }
	.sign-name { font-weight: bold; color: <?php echo $primary; ?>; text-align: center; font-size: 8pt; }
	.foot { font-size: 6.3pt; color: #8792a2; }
	.side { color: #ffffff; }
	.claim { font-family: jakarta; font-size: 14pt; line-height: 1.15; text-transform: uppercase; color: #ffffff; }
	.meta { font-size: 6.9pt; line-height: 1.55; color: #d9e0ea; }
	.prog-head { font-family: jakarta; font-size: 11pt; color: <?php echo $primary; ?>; border-bottom: 0.3mm solid #d5dbe4; padding-bottom: 2mm; }
	.prog-note { font-family: jakarta; font-size: 7.5pt; color: <?php echo $accent; ?>; text-transform: uppercase; letter-spacing: 0.5pt; text-align: right; border-bottom: 0.3mm solid #d5dbe4; padding-bottom: 2mm; }
	table.items { width: 100%; border-collapse: collapse; }
	table.items td { font-size: 8.6pt; line-height: 1.35; padding: 1.6mm 0; border-bottom: 0.25mm solid #eef1f5; vertical-align: top; }
	table.items td.n { width: 8mm; font-family: jakarta; font-size: 7pt; color: <?php echo $accent; ?>; padding-top: 1.9mm; }
</style>
</head>
<body>

<!-- ============ PAGE 1 ============ -->
<div class="abs" style="top:0; left:0; width:297mm; height:210mm;"><img src="<?php echo esc_attr( $bg1 ); ?>" style="width:297mm; height:210mm;" /></div>

<div class="abs side" style="top:14mm; left:12mm; width:46mm;">
	<?php if ( $d['issuer']['logo_light'] ) : ?>
		<img src="<?php echo esc_attr( $d['issuer']['logo_light'] ); ?>" style="width:44mm;" />
	<?php else : ?>
		<div class="j" style="font-size:15pt; color:#ffffff;"><?php echo esc_html( $d['issuer']['name'] ); ?></div>
	<?php endif; ?>
</div>

<div class="abs side" style="top:132mm; left:12mm; width:46mm;">
	<?php if ( $d['claim'] ) : ?>
		<div class="claim">
			<?php
			$last = count( $d['claim'] ) - 1;
			foreach ( array_values( $d['claim'] ) as $i => $line ) {
				echo $i === $last ? '<span style="color:#6f9bff;">' . esc_html( $line ) . '</span>' : esc_html( $line ) . '<br />';
			}
			?>
		</div>
		<div style="width:12mm; height:1.1mm; background:<?php echo $accent; ?>; margin:4mm 0; font-size:1pt;">&nbsp;</div>
	<?php endif; ?>
	<div class="meta">
		<strong style="color:#ffffff;"><?php echo esc_html( $d['issuer']['name'] ); ?></strong><br />
		<?php echo implode( '<br />', array_map( 'esc_html', $d['issuer']['lines'] ) ); ?>
	</div>
</div>

<div class="abs" style="top:13mm; left:80mm; width:198mm;">

	<table style="width:100%; border-collapse:collapse;"><tr>
		<?php if ( $org['logo'] ) : ?>
			<td style="width:20mm; vertical-align:middle;"><img src="<?php echo esc_attr( $org['logo'] ); ?>" style="height:16mm;" /></td>
		<?php endif; ?>
		<td style="vertical-align:middle;">
			<?php if ( $org['name'] ) : ?>
				<div class="lbl"><?php esc_html_e( 'Course delivered for', 'fa-ld-certificates' ); ?></div>
				<div class="j navy" style="font-size:10pt; margin-top:0.8mm;"><?php echo esc_html( $org['name'] ); ?></div>
				<div style="font-size:7.6pt; margin-top:0.4mm;">
					<?php
					$bits = array_filter( array( $org['address'], $org['ateco'] ? sprintf( /* translators: %s ATECO code */ __( 'ATECO code %s', 'fa-ld-certificates' ), $org['ateco'] ) : '' ) );
					echo esc_html( implode( ' · ', $bits ) );
					?>
				</div>
			<?php endif; ?>
		</td>
		<?php if ( $d['protocol'] ) : ?>
			<td style="width:8mm;"></td>
			<td style="width:42mm; vertical-align:middle; text-align:right; background:#f3f5f8; border:0.3mm solid #d5dbe4; padding:2mm 3.5mm;">
				<div class="lbl"><?php esc_html_e( 'Prot. no.', 'fa-ld-certificates' ); ?></div>
				<div class="j navy" style="font-size:10.5pt;"><?php echo esc_html( $d['protocol'] ); ?></div>
			</td>
			<td style="width:10mm;"></td>
		<?php endif; ?>
	</tr></table>

	<div class="eyebrow" style="margin-top:6mm;"><?php echo esc_html( $d['eyebrow'] ); ?></div>
	<h1><?php echo esc_html( $d['heading'] ); ?></h1>
	<div class="sub"><?php echo esc_html( $d['subheading'] ); ?></div>
	<div class="bar">&nbsp;</div>
	<div style="height:6mm; font-size:1pt;">&nbsp;</div>

	<table style="width:100%; border-collapse:collapse;"><tr>
		<td style="width:50%; vertical-align:top; padding-right:6mm;">
			<div class="lbl"><?php esc_html_e( 'Awarded to', 'fa-ld-certificates' ); ?></div>
			<div class="student" style="margin-top:1mm;"><?php echo esc_html( $d['student'] ); ?></div>
			<?php if ( $d['birth_place'] || $d['birth_date'] ) : ?>
				<div style="font-size:9pt; margin-top:1.2mm;">
					<?php
					if ( $d['birth_place'] ) {
						echo esc_html__( 'born in', 'fa-ld-certificates' ) . ' <b>' . esc_html( $d['birth_place'] ) . '</b> ';
					}
					if ( $d['birth_date'] ) {
						echo esc_html__( 'on', 'fa-ld-certificates' ) . ' <b>' . esc_html( $d['birth_date'] ) . '</b>';
					}
					?>
				</div>
			<?php endif; ?>
		</td>
		<td style="width:50%; vertical-align:top;">
			<div class="lbl"><?php esc_html_e( 'Issued at the end of the course', 'fa-ld-certificates' ); ?></div>
			<div class="course" style="margin-top:1mm;"><?php echo esc_html( $d['course_title'] ); ?></div>
			<?php if ( $d['legal'] ) : ?>
				<div class="small" style="margin-top:1.2mm;"><?php echo esc_html( $d['legal'] ); ?></div>
			<?php endif; ?>
		</td>
	</tr></table>

	<?php if ( $d['parts'] ) : ?>
		<table class="parts">
			<tr>
				<th style="width:24%;"><?php esc_html_e( 'Module', 'fa-ld-certificates' ); ?></th>
				<th style="width:30%;"><?php esc_html_e( 'Dates', 'fa-ld-certificates' ); ?></th>
				<th style="width:14%;"><?php esc_html_e( 'Duration', 'fa-ld-certificates' ); ?></th>
				<th><?php esc_html_e( 'Delivery', 'fa-ld-certificates' ); ?></th>
			</tr>
			<?php foreach ( $d['parts'] as $part ) : ?>
				<tr>
					<td class="name"><?php echo esc_html( $part['name'] ); ?></td>
					<td><?php echo esc_html( $part['dates'] ); ?></td>
					<td class="hours"><?php echo $part['hours'] ? esc_html( sprintf( /* translators: %s hours */ __( '%s hours', 'fa-ld-certificates' ), faldc_format_hours( $part['hours'] ) ) ) : ''; ?></td>
					<td><?php echo esc_html( $part['delivery'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			<tr class="total">
				<td class="name" style="padding-left:3mm;"><?php esc_html_e( 'Total duration', 'fa-ld-certificates' ); ?></td>
				<td></td>
				<td class="hours"><?php echo $d['total_hours'] ? esc_html( sprintf( /* translators: %s hours */ __( '%s hours', 'fa-ld-certificates' ), faldc_format_hours( $d['total_hours'] ) ) ) : ''; ?></td>
				<td><?php echo esc_html( $d['outcome'] ); ?></td>
			</tr>
		</table>
	<?php elseif ( $d['outcome'] ) : ?>
		<div style="margin-top:8mm; font-size:9pt;"><?php echo esc_html( $d['outcome'] ); ?></div>
	<?php endif; ?>
</div>

<div class="abs" style="top:163mm; left:80mm; width:198mm;">
	<table style="width:100%; border-collapse:collapse;"><tr>
		<td style="vertical-align:bottom; font-size:8.6pt;">
			<?php echo esc_html( $d['issue_place'] ? $d['issue_place'] . ', ' : '' ); ?><b><?php echo esc_html( $d['issue_date'] ); ?></b>
		</td>
		<td style="width:26mm; vertical-align:bottom; padding-right:4mm;">
			<img src="data:image/svg+xml;base64,<?php echo base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" width="23mm" height="23mm" viewBox="0 0 23 23"><circle cx="11.5" cy="11.5" r="11.2" fill="none" stroke="#c5ccd6" stroke-width="0.3" stroke-dasharray="1 0.8"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode ?>" style="width:23mm; height:23mm;" />
		</td>
		<?php if ( $org['employer_name'] ) : ?>
			<td style="width:56mm; vertical-align:bottom; padding-right:6mm; text-align:center;">
				<table style="width:100%; border-collapse:collapse;"><tr><td class="sign-line">&nbsp;</td></tr></table>
				<div class="sign-role"><?php echo esc_html( $org['employer_role'] ); ?></div>
				<div class="sign-name"><?php echo esc_html( $org['employer_name'] ); ?></div>
			</td>
		<?php endif; ?>
		<td style="width:62mm; vertical-align:bottom; text-align:center;">
			<table style="width:100%; border-collapse:collapse;"><tr><td class="sign-line">&nbsp;</td></tr></table>
			<div class="sign-role"><?php echo esc_html( $d['responsible']['role'] ); ?></div>
			<div class="sign-name"><?php echo esc_html( $d['responsible']['name'] ); ?></div>
		</td>
	</tr></table>
</div>

<div class="abs foot" style="top:195.5mm; left:80mm; width:198mm;">
	<table style="width:100%; border-collapse:collapse;"><tr>
		<td class="foot"><?php echo esc_html( trim( $d['issuer']['name'] . '. ' . $d['footer_note'] ) ); ?></td>
		<td class="foot" style="text-align:right; width:20mm;"><?php echo esc_html( sprintf( /* translators: 1: page, 2: pages */ __( 'Page %1$d/%2$d', 'fa-ld-certificates' ), 1, $pages ) ); ?></td>
	</tr></table>
</div>

<?php if ( $program ) : ?>
<!-- ============ PAGE 2: SYLLABUS ============ -->
<pagebreak />
<div class="abs" style="top:0; left:0; width:297mm; height:210mm;"><img src="<?php echo esc_attr( $bg2 ); ?>" style="width:297mm; height:210mm;" /></div>

<?php if ( $d['issuer']['logo_light'] ) : ?>
	<div class="abs" style="top:12mm; left:6mm; width:20mm;"><img src="<?php echo esc_attr( $d['issuer']['logo_light'] ); ?>" style="width:19mm;" /></div>
<?php endif; ?>

<div class="abs" style="top:13mm; left:44mm; width:234mm;">
	<div class="lbl"><?php esc_html_e( 'Annex to the certificate', 'fa-ld-certificates' ); ?></div>
	<div class="j navy" style="font-size:10.5pt; margin-top:0.8mm;">
		<?php echo esc_html( trim( ( $d['protocol'] ? sprintf( /* translators: %s protocol */ __( 'Prot. no. %s', 'fa-ld-certificates' ), $d['protocol'] ) . ' · ' : '' ) . $d['student'] ) ); ?>
	</div>
	<div class="eyebrow" style="margin-top:7mm;"><?php echo esc_html( $d['course_title'] ); ?></div>
	<div class="j navy" style="font-size:20pt; font-weight:bold; margin-top:1.5mm;"><?php esc_html_e( 'Syllabus', 'fa-ld-certificates' ); ?></div>
	<?php if ( $d['legal'] ) : ?>
		<div style="font-size:8.6pt; margin-top:1.5mm;"><?php echo esc_html( sprintf( /* translators: %s legal reference */ __( 'Topics covered during the course, %s.', 'fa-ld-certificates' ), rtrim( $d['legal'], '. ' ) ) ); ?></div>
	<?php endif; ?>

	<table style="width:100%; border-collapse:collapse; margin-top:7mm;"><tr>
		<?php
		$col = 0;
		foreach ( $program as $section ) :
			if ( $col > 0 && 0 === $col % 2 ) {
				echo '</tr><tr>';
			}
			?>
			<td style="width:50%; vertical-align:top; <?php echo 0 === $col % 2 ? 'padding-right:5mm;' : 'padding-left:5mm;'; ?> padding-bottom:6mm;">
				<table style="width:100%; border-collapse:collapse;"><tr>
					<td class="prog-head"><?php echo esc_html( $section['title'] ); ?></td>
					<td class="prog-note"><?php echo esc_html( $section['note'] ); ?></td>
				</tr></table>
				<table class="items">
					<?php foreach ( $section['items'] as $i => $item ) : ?>
						<tr>
							<td class="n"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></td>
							<td><?php echo $item['label'] ? '<b>' . esc_html( $item['label'] ) . ':</b> ' : ''; ?><?php echo esc_html( $item['text'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</table>
			</td>
			<?php
			++$col;
		endforeach;
		if ( 1 === $col % 2 ) {
			echo '<td></td>';
		}
		?>
	</tr></table>
</div>

<div class="abs foot" style="top:195.5mm; left:44mm; width:234mm;">
	<table style="width:100%; border-collapse:collapse;"><tr>
		<td class="foot"><?php echo esc_html( implode( ' · ', array_merge( array( $d['issuer']['name'] ), $d['issuer']['lines'] ) ) ); ?></td>
		<td class="foot" style="text-align:right; width:20mm;"><?php echo esc_html( sprintf( /* translators: 1: page, 2: pages */ __( 'Page %1$d/%2$d', 'fa-ld-certificates' ), 2, $pages ) ); ?></td>
	</tr></table>
</div>
<?php endif; ?>

</body>
</html>
