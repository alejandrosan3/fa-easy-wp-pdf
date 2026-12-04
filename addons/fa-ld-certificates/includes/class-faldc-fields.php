<?php
/**
 * Admin fields: organisation on LearnDash groups, certificate data on courses,
 * birth data and organisation override on users.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FALDC_Fields {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_groups', array( __CLASS__, 'save_group' ) );
		add_action( 'save_post_sfwd-courses', array( __CLASS__, 'save_course' ) );

		add_action( 'show_user_profile', array( __CLASS__, 'user_fields' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'user_fields' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_user' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_user' ) );

		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Media picker for logo fields.
	 *
	 * @param string $hook Admin page.
	 */
	public static function assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && false === strpos( (string) $hook, 'faldc' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'faldc-admin', FALDC_URL . 'assets/admin.js', array( 'jquery' ), FALDC_VERSION, true );
	}

	/**
	 * Registers meta boxes.
	 */
	public static function meta_boxes() {
		add_meta_box( 'faldc-group', __( 'Organisation for certificates', 'fa-ld-certificates' ), array( __CLASS__, 'group_box' ), 'groups', 'normal', 'default' );
		add_meta_box( 'faldc-course', __( 'Certificate (FA Certificates)', 'fa-ld-certificates' ), array( __CLASS__, 'course_box' ), 'sfwd-courses', 'normal', 'default' );
	}

	/**
	 * Renders a media (image) field.
	 *
	 * @param string $name  Input name.
	 * @param int    $value Attachment ID.
	 */
	public static function media_field( $name, $value ) {
		$value = (int) $value;
		$src   = $value ? wp_get_attachment_image_url( $value, 'medium' ) : '';
		echo '<div class="faldc-media">';
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		echo '<img src="' . esc_url( (string) $src ) . '" style="max-height:60px;' . ( $src ? '' : 'display:none;' ) . 'vertical-align:middle;margin-right:8px;background:#f0f0f1">';
		echo '<button type="button" class="button faldc-media-pick">' . esc_html__( 'Choose image', 'fa-ld-certificates' ) . '</button> ';
		echo '<button type="button" class="button-link faldc-media-clear">' . esc_html__( 'Remove', 'fa-ld-certificates' ) . '</button>';
		echo '</div>';
	}

	/**
	 * Group (organisation) meta box.
	 *
	 * @param WP_Post $post Group.
	 */
	public static function group_box( $post ) {
		$g = faldc_group_settings( $post->ID );
		wp_nonce_field( 'faldc_group', 'faldc_group_nonce' );
		?>
		<p class="description"><?php esc_html_e( 'Students in this group get these organisation details on their certificates.', 'fa-ld-certificates' ); ?></p>
		<table class="form-table" role="presentation">
			<tr><th><label for="faldc_g_name"><?php esc_html_e( 'Organisation name', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="large-text" id="faldc_g_name" name="faldc_group[name]" value="<?php echo esc_attr( $g['name'] ); ?>"></td></tr>
			<tr><th><label for="faldc_g_address"><?php esc_html_e( 'Address', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="large-text" id="faldc_g_address" name="faldc_group[address]" value="<?php echo esc_attr( $g['address'] ); ?>"></td></tr>
			<tr><th><label for="faldc_g_ateco"><?php esc_html_e( 'ATECO code', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="regular-text" id="faldc_g_ateco" name="faldc_group[ateco]" value="<?php echo esc_attr( $g['ateco'] ); ?>"></td></tr>
			<tr><th><?php esc_html_e( 'Logo', 'fa-ld-certificates' ); ?></th>
				<td><?php self::media_field( 'faldc_group[logo]', $g['logo'] ); ?></td></tr>
			<tr><th><label for="faldc_g_employer"><?php esc_html_e( 'Employer (signature)', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="regular-text" id="faldc_g_employer" name="faldc_group[employer_name]" value="<?php echo esc_attr( $g['employer_name'] ); ?>" placeholder="Gen. Mario Rossi">
					<input type="text" class="regular-text" name="faldc_group[employer_role]" value="<?php echo esc_attr( $g['employer_role'] ); ?>">
					<p class="description"><?php esc_html_e( 'Name and caption of the second signature (e.g. "The employer"). Leave the name empty to print only your signature.', 'fa-ld-certificates' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Employer signature (image)', 'fa-ld-certificates' ); ?></th>
				<td><?php self::media_field( 'faldc_group[employer_signature]', $g['employer_signature'] ); ?></td></tr>
			<tr><th><label for="faldc_g_place"><?php esc_html_e( 'Place of issue', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="regular-text" id="faldc_g_place" name="faldc_group[place]" value="<?php echo esc_attr( $g['place'] ); ?>"></td></tr>
		</table>
		<?php
	}

	/**
	 * Saves group fields.
	 *
	 * @param int $post_id Group ID.
	 */
	public static function save_group( $post_id ) {
		if ( ! isset( $_POST['faldc_group_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['faldc_group_nonce'] ), 'faldc_group' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in   = isset( $_POST['faldc_group'] ) ? (array) wp_unslash( $_POST['faldc_group'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data = array();
		foreach ( array( 'name', 'address', 'ateco', 'employer_name', 'employer_role', 'place' ) as $key ) {
			$data[ $key ] = isset( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : '';
		}
		$data['logo']               = isset( $in['logo'] ) ? absint( $in['logo'] ) : 0;
		$data['employer_signature'] = isset( $in['employer_signature'] ) ? absint( $in['employer_signature'] ) : 0;
		update_post_meta( $post_id, '_faldc_group', $data );
	}

	/**
	 * Course meta box.
	 *
	 * @param WP_Post $post Course.
	 */
	public static function course_box( $post ) {
		$c = faldc_course_settings( $post->ID );
		wp_nonce_field( 'faldc_course', 'faldc_course_nonce' );
		?>
		<table class="form-table" role="presentation">
			<tr><th><?php esc_html_e( 'Certificate', 'fa-ld-certificates' ); ?></th>
				<td><label><input type="checkbox" name="faldc_course[enabled]" value="1" <?php checked( ! empty( $c['enabled'] ) ); ?>> <?php esc_html_e( 'Issue FA certificates and protocol numbers for this course', 'fa-ld-certificates' ); ?></label></td></tr>
			<tr><th><label for="faldc_c_title"><?php esc_html_e( 'Course title on the certificate', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="large-text" id="faldc_c_title" name="faldc_course[title]" value="<?php echo esc_attr( $c['title'] ); ?>" placeholder="<?php echo esc_attr( get_the_title( $post ) ); ?>">
					<p class="description"><?php esc_html_e( 'Leave empty to use the course title.', 'fa-ld-certificates' ); ?></p></td></tr>
			<tr><th><label for="faldc_c_legal"><?php esc_html_e( 'Legal reference', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="large-text" id="faldc_c_legal" name="faldc_course[legal]" value="<?php echo esc_attr( $c['legal'] ); ?>" placeholder="ai sensi dell’art. 37 del D.Lgs. 81/2008 e ss.mm.ii."></td></tr>
			<tr><th><label for="faldc_c_code"><?php esc_html_e( 'Protocol code', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="regular-text" id="faldc_c_code" name="faldc_course[code]" value="<?php echo esc_attr( $c['code'] ); ?>" placeholder="<?php echo esc_attr( (string) faldc_setting( 'default_code' ) ); ?>">
					<p class="description"><?php esc_html_e( 'Replaces {CODE} in the protocol format. Each code has its own numbering.', 'fa-ld-certificates' ); ?></p></td></tr>
			<tr><th><label for="faldc_c_parts"><?php esc_html_e( 'Course modules', 'fa-ld-certificates' ); ?></label></th>
				<td><textarea class="large-text code" rows="4" id="faldc_c_parts" name="faldc_course[parts]" placeholder="Parte generale | 08 – 20 maggio 2026 | 4 | E-learning"><?php echo esc_textarea( $c['parts'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'One module per line: name | dates | hours | delivery. The total is calculated automatically.', 'fa-ld-certificates' ); ?></p></td></tr>
			<tr><th><label for="faldc_c_outcome"><?php esc_html_e( 'Outcome', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="large-text" id="faldc_c_outcome" name="faldc_course[outcome]" value="<?php echo esc_attr( $c['outcome'] ); ?>"></td></tr>
			<tr><th><label for="faldc_c_program"><?php esc_html_e( 'Syllabus (page 2)', 'fa-ld-certificates' ); ?></label></th>
				<td><textarea class="large-text code" rows="10" id="faldc_c_program" name="faldc_course[program]" placeholder="# Parte generale | 4 ore · E-learning&#10;La valutazione dei rischi&#10;Concetto di rischio&#10;# Parte specifica | 8 ore&#10;Gestione emergenze: misure antincendio, evacuazione"><?php echo esc_textarea( $c['program'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'A line starting with # opens a section (# Name | note). Other lines are topics; "Label: text" shows the label in bold. Leave empty for a one-page certificate.', 'fa-ld-certificates' ); ?></p></td></tr>
		</table>
		<?php
		if ( ! empty( $c['enabled'] ) && current_user_can( 'manage_options' ) ) {
			$url = add_query_arg(
				array(
					'faldc_preview' => $post->ID,
					'_wpnonce'      => wp_create_nonce( 'faldc_preview_' . $post->ID ),
				),
				home_url( '/' )
			);
			echo '<p><a class="button" target="_blank" href="' . esc_url( $url ) . '">' . esc_html__( 'Preview certificate (sample data)', 'fa-ld-certificates' ) . '</a></p>';
		}
	}

	/**
	 * Saves course fields.
	 *
	 * @param int $post_id Course ID.
	 */
	public static function save_course( $post_id ) {
		if ( ! isset( $_POST['faldc_course_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['faldc_course_nonce'] ), 'faldc_course' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in   = isset( $_POST['faldc_course'] ) ? (array) wp_unslash( $_POST['faldc_course'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data = array(
			'enabled' => empty( $in['enabled'] ) ? '' : '1',
			'title'   => isset( $in['title'] ) ? sanitize_text_field( $in['title'] ) : '',
			'legal'   => isset( $in['legal'] ) ? sanitize_text_field( $in['legal'] ) : '',
			'code'    => isset( $in['code'] ) ? sanitize_text_field( $in['code'] ) : '',
			'outcome' => isset( $in['outcome'] ) ? sanitize_text_field( $in['outcome'] ) : '',
			'parts'   => isset( $in['parts'] ) ? sanitize_textarea_field( $in['parts'] ) : '',
			'program' => isset( $in['program'] ) ? sanitize_textarea_field( $in['program'] ) : '',
		);
		update_post_meta( $post_id, '_faldc_course', $data );
	}

	/**
	 * User profile fields.
	 *
	 * @param WP_User $user User.
	 */
	public static function user_fields( $user ) {
		if ( ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}
		$groups   = function_exists( 'learndash_get_users_group_ids' ) ? (array) learndash_get_users_group_ids( $user->ID ) : array();
		$override = (int) get_user_meta( $user->ID, 'faldc_group_id', true );
		wp_nonce_field( 'faldc_user', 'faldc_user_nonce' );
		?>
		<h2><?php esc_html_e( 'Certificate details', 'fa-ld-certificates' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr><th><label for="faldc_birth_place"><?php esc_html_e( 'Place of birth', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="text" class="regular-text" id="faldc_birth_place" name="faldc_birth_place" value="<?php echo esc_attr( get_user_meta( $user->ID, 'faldc_birth_place', true ) ); ?>"></td></tr>
			<tr><th><label for="faldc_birth_date"><?php esc_html_e( 'Date of birth', 'fa-ld-certificates' ); ?></label></th>
				<td><input type="date" id="faldc_birth_date" name="faldc_birth_date" value="<?php echo esc_attr( get_user_meta( $user->ID, 'faldc_birth_date', true ) ); ?>"></td></tr>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<tr><th><label for="faldc_group_id"><?php esc_html_e( 'Organisation on certificates', 'fa-ld-certificates' ); ?></label></th>
				<td><select id="faldc_group_id" name="faldc_group_id">
					<option value="0"><?php esc_html_e( 'Automatic (from the student’s groups)', 'fa-ld-certificates' ); ?></option>
					<?php
					$all = get_posts(
						array(
							'post_type'      => 'groups',
							'posts_per_page' => 200,
							'orderby'        => 'title',
							'order'          => 'ASC',
							'post_status'    => array( 'publish', 'draft', 'private' ),
						)
					);
					foreach ( $all as $g ) {
						$label = get_the_title( $g ) . ( in_array( $g->ID, array_map( 'intval', $groups ), true ) ? ' ✓' : '' );
						echo '<option value="' . esc_attr( $g->ID ) . '" ' . selected( $override, $g->ID, false ) . '>' . esc_html( $label ) . '</option>';
					}
					?>
				</select>
				<p class="description"><?php esc_html_e( 'Groups marked ✓ are the student’s groups.', 'fa-ld-certificates' ); ?></p></td></tr>
			<?php endif; ?>
		</table>
		<?php
	}

	/**
	 * Saves user fields.
	 *
	 * @param int $user_id User ID.
	 */
	public static function save_user( $user_id ) {
		if ( ! isset( $_POST['faldc_user_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['faldc_user_nonce'] ), 'faldc_user' ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}
		update_user_meta( $user_id, 'faldc_birth_place', isset( $_POST['faldc_birth_place'] ) ? sanitize_text_field( wp_unslash( $_POST['faldc_birth_place'] ) ) : '' );
		$date = isset( $_POST['faldc_birth_date'] ) ? sanitize_text_field( wp_unslash( $_POST['faldc_birth_date'] ) ) : '';
		update_user_meta( $user_id, 'faldc_birth_date', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '' );
		if ( current_user_can( 'manage_options' ) && isset( $_POST['faldc_group_id'] ) ) {
			update_user_meta( $user_id, 'faldc_group_id', absint( $_POST['faldc_group_id'] ) );
		}
	}
}
