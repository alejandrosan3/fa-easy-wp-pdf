<?php
/**
 * Admin screens: protocol register and settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FALDC_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 99 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_faldc_add_protocol', array( __CLASS__, 'handle_add' ) );
		add_action( 'admin_post_faldc_edit_protocol', array( __CLASS__, 'handle_edit' ) );
		add_action( 'admin_post_faldc_delete_protocol', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_faldc_export', array( __CLASS__, 'handle_export' ) );
	}

	/**
	 * Menu entries under LearnDash (or Tools when the LearnDash menu is missing).
	 */
	public static function menu() {
		global $admin_page_hooks;
		$parent = isset( $admin_page_hooks['learndash-lms'] ) ? 'learndash-lms' : 'tools.php';

		add_submenu_page( $parent, __( 'Certificate protocols', 'fa-ld-certificates' ), __( 'Protocols', 'fa-ld-certificates' ), 'manage_options', 'faldc-protocols', array( __CLASS__, 'page_protocols' ) );
		add_submenu_page( $parent, __( 'FA Certificates settings', 'fa-ld-certificates' ), __( 'FA Certificates', 'fa-ld-certificates' ), 'manage_options', 'faldc-settings', array( __CLASS__, 'page_settings' ) );
	}

	/**
	 * Settings registration.
	 */
	public static function register_settings() {
		register_setting(
			'faldc_settings',
			'faldc_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitizes settings.
	 *
	 * @param array $in Input.
	 * @return array
	 */
	public static function sanitize_settings( $in ) {
		$in  = (array) $in;
		$out = array();
		foreach ( array( 'protocol_format', 'default_code', 'issuer_name', 'responsible_name', 'responsible_role', 'default_place', 'footer_note', 'heading', 'subheading', 'eyebrow' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : '';
		}
		foreach ( array( 'issuer_lines', 'claim' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) ? sanitize_textarea_field( $in[ $key ] ) : '';
		}
		foreach ( array( 'issuer_logo_dark', 'issuer_logo_light', 'responsible_signature' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) ? absint( $in[ $key ] ) : 0;
		}
		foreach ( array( 'color_primary', 'color_accent' ) as $key ) {
			$color       = isset( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $color ? $color : faldc_default_settings()[ $key ];
		}
		$out['protocol_padding']     = isset( $in['protocol_padding'] ) ? max( 1, min( 8, absint( $in['protocol_padding'] ) ) ) : 3;
		$out['assign_on_completion'] = empty( $in['assign_on_completion'] ) ? 0 : 1;
		$out['replace_ld_link']      = empty( $in['replace_ld_link'] ) ? 0 : 1;
		if ( '' === $out['protocol_format'] ) {
			$out['protocol_format'] = faldc_default_settings()['protocol_format'];
		}
		return $out;
	}

	/**
	 * Settings page.
	 */
	public static function page_settings() {
		$s = faldc_setting();
		$f = function ( $key ) {
			return 'faldc_settings[' . $key . ']';
		};
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'FA Certificates for LearnDash', 'fa-ld-certificates' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'faldc_settings' ); ?>

				<h2><?php esc_html_e( 'Protocol numbers', 'fa-ld-certificates' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><label for="faldc_format"><?php esc_html_e( 'Format', 'fa-ld-certificates' ); ?></label></th>
						<td><input type="text" class="regular-text code" id="faldc_format" name="<?php echo esc_attr( $f( 'protocol_format' ) ); ?>" value="<?php echo esc_attr( $s['protocol_format'] ); ?>">
							<p class="description"><?php echo esc_html__( 'Tokens: {YYYY} year, {YY} short year, {CODE} course code, {NNN} padded number, {N} number. Example: {YYYY}SL-{CODE}-{NNN} gives 2026SL-LAV-052. Numbering restarts for every different prefix, so with {YYYY} it restarts every year.', 'fa-ld-certificates' ); ?></p></td></tr>
					<tr><th><label for="faldc_pad"><?php esc_html_e( 'Digits of {NNN}', 'fa-ld-certificates' ); ?></label></th>
						<td><input type="number" min="1" max="8" id="faldc_pad" name="<?php echo esc_attr( $f( 'protocol_padding' ) ); ?>" value="<?php echo esc_attr( $s['protocol_padding'] ); ?>"></td></tr>
					<tr><th><label for="faldc_code"><?php esc_html_e( 'Default course code', 'fa-ld-certificates' ); ?></label></th>
						<td><input type="text" class="regular-text" id="faldc_code" name="<?php echo esc_attr( $f( 'default_code' ) ); ?>" value="<?php echo esc_attr( $s['default_code'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Automation', 'fa-ld-certificates' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $f( 'assign_on_completion' ) ); ?>" value="1" <?php checked( $s['assign_on_completion'] ); ?>> <?php esc_html_e( 'Assign the protocol when a student completes the course', 'fa-ld-certificates' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $f( 'replace_ld_link' ) ); ?>" value="1" <?php checked( $s['replace_ld_link'] ); ?>> <?php esc_html_e( 'Replace the LearnDash certificate link with the FA certificate', 'fa-ld-certificates' ); ?></label>
							<p class="description"><?php esc_html_e( 'LearnDash shows its certificate link only when a LearnDash certificate is assigned to the course. You can always use the shortcode [fa_certificate_link].', 'fa-ld-certificates' ); ?></p></td></tr>
				</table>

				<h2><?php esc_html_e( 'Issuer', 'fa-ld-certificates' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><label for="faldc_iname"><?php esc_html_e( 'Name', 'fa-ld-certificates' ); ?></label></th>
						<td><input type="text" class="regular-text" id="faldc_iname" name="<?php echo esc_attr( $f( 'issuer_name' ) ); ?>" value="<?php echo esc_attr( $s['issuer_name'] ); ?>"></td></tr>
					<tr><th><label for="faldc_ilines"><?php esc_html_e( 'Address and contacts', 'fa-ld-certificates' ); ?></label></th>
						<td><textarea class="large-text" rows="4" id="faldc_ilines" name="<?php echo esc_attr( $f( 'issuer_lines' ) ); ?>"><?php echo esc_textarea( $s['issuer_lines'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'One line per row.', 'fa-ld-certificates' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Logo for the dark panel (white)', 'fa-ld-certificates' ); ?></th>
						<td><?php FALDC_Fields::media_field( $f( 'issuer_logo_light' ), $s['issuer_logo_light'] ); ?></td></tr>
					<tr><th><label for="faldc_claim"><?php esc_html_e( 'Claim', 'fa-ld-certificates' ); ?></label></th>
						<td><textarea class="regular-text" rows="4" id="faldc_claim" name="<?php echo esc_attr( $f( 'claim' ) ); ?>"><?php echo esc_textarea( $s['claim'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'One line per row; the last line uses the light accent colour.', 'fa-ld-certificates' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Colours', 'fa-ld-certificates' ); ?></th>
						<td><input type="text" class="small-text code" name="<?php echo esc_attr( $f( 'color_primary' ) ); ?>" value="<?php echo esc_attr( $s['color_primary'] ); ?>"> <?php esc_html_e( 'primary', 'fa-ld-certificates' ); ?>
							&nbsp; <input type="text" class="small-text code" name="<?php echo esc_attr( $f( 'color_accent' ) ); ?>" value="<?php echo esc_attr( $s['color_accent'] ); ?>"> <?php esc_html_e( 'accent', 'fa-ld-certificates' ); ?></td></tr>
					<tr><th><label for="faldc_rname"><?php esc_html_e( 'Training manager (signature)', 'fa-ld-certificates' ); ?></label></th>
						<td><input type="text" class="regular-text" id="faldc_rname" name="<?php echo esc_attr( $f( 'responsible_name' ) ); ?>" value="<?php echo esc_attr( $s['responsible_name'] ); ?>">
							<input type="text" class="regular-text" name="<?php echo esc_attr( $f( 'responsible_role' ) ); ?>" value="<?php echo esc_attr( $s['responsible_role'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Training manager signature (image)', 'fa-ld-certificates' ); ?></th>
						<td><?php FALDC_Fields::media_field( $f( 'responsible_signature' ), $s['responsible_signature'] ); ?>
							<p class="description"><?php esc_html_e( 'Transparent PNG, printed above the signature line on every certificate.', 'fa-ld-certificates' ); ?></p></td></tr>
					<tr><th><label for="faldc_place"><?php esc_html_e( 'Default place of issue', 'fa-ld-certificates' ); ?></label></th>
						<td><input type="text" class="regular-text" id="faldc_place" name="<?php echo esc_attr( $f( 'default_place' ) ); ?>" value="<?php echo esc_attr( $s['default_place'] ); ?>">
							<p class="description"><?php esc_html_e( 'Used when the student’s organisation has no place of issue.', 'fa-ld-certificates' ); ?></p></td></tr>
				</table>

				<h2><?php esc_html_e( 'Texts', 'fa-ld-certificates' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					foreach ( array(
						'eyebrow'     => __( 'Eyebrow', 'fa-ld-certificates' ),
						'heading'     => __( 'Title', 'fa-ld-certificates' ),
						'subheading'  => __( 'Subtitle', 'fa-ld-certificates' ),
						'footer_note' => __( 'Footer note', 'fa-ld-certificates' ),
					) as $key => $label ) {
						echo '<tr><th>' . esc_html( $label ) . '</th><td><input type="text" class="large-text" name="' . esc_attr( $f( $key ) ) . '" value="' . esc_attr( $s[ $key ] ) . '"></td></tr>';
					}
					?>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Protocol register page.
	 */
	public static function page_protocols() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$msg    = isset( $_GET['faldc_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['faldc_msg'] ) ) : '';
		$edit   = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		// phpcs:enable
		$per    = 50;
		$result = FALDC_Protocols::query(
			array(
				'search'   => $search,
				'page'     => $paged,
				'per_page' => $per,
			)
		);
		$courses = get_posts(
			array(
				'post_type'      => 'sfwd-courses',
				'posts_per_page' => 300,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'post_status'    => array( 'publish', 'draft', 'private' ),
			)
		);
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Certificate protocols', 'fa-ld-certificates' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=faldc_export' ), 'faldc_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'fa-ld-certificates' ); ?></a>
			<hr class="wp-header-end">

			<?php if ( $msg ) : ?>
				<div class="notice notice-info is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Generate a protocol', 'fa-ld-certificates' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="faldc_add_protocol">
				<?php wp_nonce_field( 'faldc_add_protocol' ); ?>
				<input type="text" name="user" placeholder="<?php esc_attr_e( 'Student ID, username or email', 'fa-ld-certificates' ); ?>" class="regular-text" required>
				<select name="course_id" required>
					<option value=""><?php esc_html_e( 'Course…', 'fa-ld-certificates' ); ?></option>
					<?php foreach ( $courses as $c ) : ?>
						<option value="<?php echo esc_attr( $c->ID ); ?>"><?php echo esc_html( get_the_title( $c ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" name="protocol" placeholder="<?php esc_attr_e( 'Protocol (empty = next number)', 'fa-ld-certificates' ); ?>" class="regular-text">
				<input type="text" name="note" placeholder="<?php esc_attr_e( 'Note', 'fa-ld-certificates' ); ?>">
				<?php submit_button( __( 'Generate', 'fa-ld-certificates' ), 'secondary', 'submit', false ); ?>
			</form>

			<form method="get" style="margin:16px 0;">
				<input type="hidden" name="page" value="faldc-protocols">
				<?php if ( isset( $_GET['post_type'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
					<input type="hidden" name="post_type" value="<?php echo esc_attr( sanitize_key( $_GET['post_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>">
				<?php endif; ?>
				<p class="search-box"><input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Protocol, name or email', 'fa-ld-certificates' ); ?>"> <?php submit_button( __( 'Search', 'fa-ld-certificates' ), '', '', false ); ?></p>
			</form>

			<table class="widefat striped">
				<thead><tr>
					<th><?php esc_html_e( 'Protocol', 'fa-ld-certificates' ); ?></th>
					<th><?php esc_html_e( 'Student', 'fa-ld-certificates' ); ?></th>
					<th><?php esc_html_e( 'Course', 'fa-ld-certificates' ); ?></th>
					<th><?php esc_html_e( 'Organisation', 'fa-ld-certificates' ); ?></th>
					<th><?php esc_html_e( 'Issued', 'fa-ld-certificates' ); ?></th>
					<th><?php esc_html_e( 'Note', 'fa-ld-certificates' ); ?></th>
					<th></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $result['rows'] ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'No protocols yet.', 'fa-ld-certificates' ); ?></td></tr>
				<?php endif; ?>
				<?php
				foreach ( $result['rows'] as $row ) :
					$user  = get_userdata( $row->user_id );
					$group = $row->group_id ? faldc_group_settings( $row->group_id ) : null;
					?>
					<tr>
						<td>
							<?php if ( $edit === (int) $row->id ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:4px;">
									<input type="hidden" name="action" value="faldc_edit_protocol">
									<input type="hidden" name="id" value="<?php echo esc_attr( $row->id ); ?>">
									<?php wp_nonce_field( 'faldc_edit_protocol_' . $row->id ); ?>
									<input type="text" name="protocol" value="<?php echo esc_attr( $row->protocol ); ?>">
									<button class="button button-primary"><?php esc_html_e( 'Save', 'fa-ld-certificates' ); ?></button>
								</form>
							<?php else : ?>
								<strong><?php echo esc_html( $row->protocol ); ?></strong>
							<?php endif; ?>
						</td>
						<td><?php echo $user ? '<a href="' . esc_url( get_edit_user_link( $user->ID ) ) . '">' . esc_html( trim( $user->first_name . ' ' . $user->last_name ) ? trim( $user->first_name . ' ' . $user->last_name ) : $user->display_name ) . '</a>' : '#' . esc_html( $row->user_id ); ?></td>
						<td><?php echo esc_html( get_the_title( $row->course_id ) ); ?></td>
						<td><?php echo $group ? esc_html( $group['name'] ? $group['name'] : get_the_title( $row->group_id ) ) : '—'; ?></td>
						<td><?php echo esc_html( mysql2date( 'd/m/Y', $row->issued_at ) ); ?></td>
						<td><?php echo esc_html( $row->note ); ?></td>
						<td style="white-space:nowrap;">
							<a href="<?php echo esc_url( FALDC_Certificate::url( $row->course_id, $row->user_id ) ); ?>" target="_blank">PDF</a> |
							<a href="<?php echo esc_url( add_query_arg( 'edit', $row->id ) ); ?>"><?php esc_html_e( 'Edit', 'fa-ld-certificates' ); ?></a> |
							<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=faldc_delete_protocol&id=' . $row->id ), 'faldc_delete_protocol_' . $row->id ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this protocol? The number will not be reused unless it is the last one of its series.', 'fa-ld-certificates' ) ); ?>');" style="color:#b32d2e;"><?php esc_html_e( 'Delete', 'fa-ld-certificates' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php
			$pages = (int) ceil( $result['total'] / $per );
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $paged,
							'total'   => $pages,
						)
					)
				);
				echo '</div></div>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * Redirects back to the register with a message.
	 *
	 * @param string $msg Message.
	 */
	private static function back( $msg ) {
		$url = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=faldc-protocols' );
		$url = remove_query_arg( array( 'edit', 'faldc_msg' ), $url );
		wp_safe_redirect( add_query_arg( 'faldc_msg', rawurlencode( $msg ), $url ) );
		exit;
	}

	/**
	 * Manual protocol generation.
	 */
	public static function handle_add() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( 'faldc_add_protocol' );

		$who       = isset( $_POST['user'] ) ? sanitize_text_field( wp_unslash( $_POST['user'] ) ) : '';
		$course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
		$manual    = isset( $_POST['protocol'] ) ? sanitize_text_field( wp_unslash( $_POST['protocol'] ) ) : '';
		$note      = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';

		$user = is_numeric( $who ) ? get_userdata( (int) $who ) : ( is_email( $who ) ? get_user_by( 'email', $who ) : get_user_by( 'login', $who ) );

		if ( ! $user || ! $course_id ) {
			self::back( __( 'Student or course not found.', 'fa-ld-certificates' ) );
		}

		$existing = FALDC_Protocols::get( $user->ID, $course_id );
		if ( $existing ) {
			/* translators: %s protocol */
			self::back( sprintf( __( 'This student already has protocol %s for this course.', 'fa-ld-certificates' ), $existing->protocol ) );
		}

		$row = FALDC_Protocols::assign( $user->ID, $course_id, $manual, $note );
		if ( is_wp_error( $row ) ) {
			self::back( $row->get_error_message() );
		}
		/* translators: %s protocol */
		self::back( sprintf( __( 'Protocol %s generated.', 'fa-ld-certificates' ), $row->protocol ) );
	}

	/**
	 * Protocol correction.
	 */
	public static function handle_edit() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( 'faldc_edit_protocol_' . $id );
		$protocol = isset( $_POST['protocol'] ) ? sanitize_text_field( wp_unslash( $_POST['protocol'] ) ) : '';
		$res      = FALDC_Protocols::update_protocol( $id, $protocol );
		self::back( is_wp_error( $res ) ? $res->get_error_message() : __( 'Protocol saved.', 'fa-ld-certificates' ) );
	}

	/**
	 * Protocol deletion.
	 */
	public static function handle_delete() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( 'faldc_delete_protocol_' . $id );
		FALDC_Protocols::delete( $id );
		self::back( __( 'Protocol deleted.', 'fa-ld-certificates' ) );
	}

	/**
	 * CSV export of the register.
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( '', 403 );
		}
		check_admin_referer( 'faldc_export' );

		$result = FALDC_Protocols::query( array( 'per_page' => 100000 ) );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=protocolli-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $out, array( 'protocol', 'first_name', 'last_name', 'email', 'course', 'organisation', 'issued_at', 'note' ), ';' );
		foreach ( $result['rows'] as $row ) {
			$user  = get_userdata( $row->user_id );
			$group = $row->group_id ? faldc_group_settings( $row->group_id ) : array( 'name' => '' );
			fputcsv(
				$out,
				array(
					$row->protocol,
					$user ? $user->first_name : '',
					$user ? $user->last_name : '',
					$user ? $user->user_email : '',
					get_the_title( $row->course_id ),
					$group['name'],
					$row->issued_at,
					$row->note,
				),
				';'
			);
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
