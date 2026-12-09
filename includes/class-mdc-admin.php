<?php
defined( 'ABSPATH' ) || exit;

/**
 * Administration : type de contenu « Concours », réglages, participants, tirage au sort, export.
 */
class MD_Concours_Admin {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'add_meta_boxes_' . MD_CONCOURS_CPT, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . MD_CONCOURS_CPT, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'manage_' . MD_CONCOURS_CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . MD_CONCOURS_CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );

		foreach ( array( 'export', 'draw', 'accept', 'refuse', 'pick', 'unwin', 'reset_winners', 'delete_participant', 'test_newsletter', 'geo_download', 'clear_log' ) as $a ) {
			add_action( 'admin_post_mdc_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
	}

	public static function register_cpt() {
		register_post_type(
			MD_CONCOURS_CPT,
			array(
				'labels'        => array(
					'name'               => _x( 'Giveaways', 'post type general name', 'md-concours' ),
					'singular_name'      => _x( 'Giveaway', 'post type singular name', 'md-concours' ),
					'menu_name'          => _x( 'Giveaways', 'admin menu', 'md-concours' ),
					'add_new'            => __( 'New giveaway', 'md-concours' ),
					'add_new_item'       => __( 'New giveaway', 'md-concours' ),
					'edit_item'          => __( 'Edit giveaway', 'md-concours' ),
					'new_item'           => __( 'New giveaway', 'md-concours' ),
					'view_item'          => __( 'View giveaway', 'md-concours' ),
					'search_items'       => __( 'Search giveaways', 'md-concours' ),
					'not_found'          => __( 'No giveaways', 'md-concours' ),
					'not_found_in_trash' => __( 'No giveaways in the trash', 'md-concours' ),
					'all_items'          => __( 'All giveaways', 'md-concours' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'show_in_menu'  => true,
				'show_in_rest'  => false,
				'menu_icon'     => 'dashicons-awards',
				'menu_position' => 26,
				'supports'      => array( 'title', 'editor', 'thumbnail' ),
				'map_meta_cap'  => true,
			)
		);
	}

	private static function can_edit( $contest ) {
		return $contest && MD_Concours_Contest::exists( $contest ) && current_user_can( 'edit_post', $contest );
	}

	/* -------------------------------------------------------------- Menus */

	public static function menu() {
		$parent = 'edit.php?post_type=' . MD_CONCOURS_CPT;
		add_submenu_page( $parent, __( 'Participants', 'md-concours' ), __( 'Participants', 'md-concours' ), 'edit_posts', 'mdc-participants', array( __CLASS__, 'page_participants' ) );
		add_submenu_page( $parent, __( 'General giveaway settings', 'md-concours' ), __( 'Settings', 'md-concours' ), 'manage_options', 'mdc-settings', array( __CLASS__, 'page_settings' ) );
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || MD_CONCOURS_CPT !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'mdc-admin', MD_CONCOURS_URL . 'assets/css/admin.css', array(), MD_CONCOURS_VERSION );

		if ( false !== strpos( $screen->id, 'mdc-participants' ) ) {
			wp_enqueue_script( 'mdc-admin', MD_CONCOURS_URL . 'assets/js/admin.js', array(), MD_CONCOURS_VERSION, true );
		}

		if ( 'post' === $screen->base ) {
			global $post;
			$lists = array();
			foreach ( MD_Concours_Newsletter::providers() as $key => $label ) {
				$lists[ $key ] = array(
					'label'      => $label,
					'configured' => MD_Concours_Newsletter::is_configured( $key ),
					'lists'      => MD_Concours_Newsletter::lists( $key ),
				);
			}
			$types = array();
			foreach ( MD_Concours_Actions::types() as $key => $t ) {
				$types[ $key ] = $t;
			}
			wp_enqueue_media();
			wp_enqueue_script( 'mdc-admin', MD_CONCOURS_URL . 'assets/js/admin.js', array(), MD_CONCOURS_VERSION, true );
			wp_add_inline_script(
				'mdc-admin',
				'window.MDC_ADMIN = ' . wp_json_encode(
					array(
						'types'     => $types,
						'brands'    => MD_Concours_Actions::brands(),
						'actions'   => $post ? MD_Concours_Contest::actions( $post->ID ) : array(),
						'providers' => $lists,
						'consent'   => MD_Concours_Actions::default_consent(),
						'i18n'      => self::js_strings(),
						'rules_tpl' => array(
							'classic'  => MD_Concours_Rules::template( 'classic' ),
							'calendar' => MD_Concours_Rules::template( 'calendar' ),
						),
					)
				) . ';',
				'before'
			);
		}
	}

	/** Texts of the action editor (assets/js/admin.js). */
	private static function js_strings() {
		return array(
			'url'           => __( 'Link address', 'md-concours' ),
			'wait'          => __( 'Delay before it can be confirmed (seconds)', 'md-concours' ),
			'video_url'     => __( 'YouTube video address', 'md-concours' ),
			'video_wait'    => __( 'Minimum viewing time (seconds)', 'md-concours' ),
			'share_url'     => __( 'Address to share', 'md-concours' ),
			'share_help'    => __( 'Empty = giveaway page, with the participant’s referral link.', 'md-concours' ),
			'share_text'    => __( 'Suggested text', 'md-concours' ),
			'max'           => __( 'Maximum number of friends counted', 'md-concours' ),
			'question'      => __( 'Question', 'md-concours' ),
			'min'           => __( 'Minimum answer length (characters)', 'md-concours' ),
			'options'       => __( 'Possible answers (one per line)', 'md-concours' ),
			'multiple'      => __( 'Several answers allowed', 'md-concours' ),
			'provider'      => __( 'Service', 'md-concours' ),
			'list'          => __( 'List / audience', 'md-concours' ),
			'consent'       => __( 'Consent text (box unchecked by default)', 'md-concours' ),
			'doi'           => __( 'Double opt-in: the service sends a confirmation e-mail', 'md-concours' ),
			'template'      => __( 'Brevo double opt-in template ID', 'md-concours' ),
			'template_help' => __( 'Empty = template set in the settings.', 'md-concours' ),
			'redirect'      => __( 'Page shown after confirmation', 'md-concours' ),
			'redirect_help' => __( 'Empty = giveaway page.', 'md-concours' ),
			'one_refer'     => __( 'The giveaway already has a referral action.', 'md-concours' ),
			'no_key'        => __( '(API key missing)', 'md-concours' ),
			'choose_list'   => __( 'Choose a list…', 'md-concours' ),
			'audience_id'   => __( 'Audience ID (e.g. a1b2c3d4e5)', 'md-concours' ),
			'list_id'       => __( 'List ID (e.g. 12)', 'md-concours' ),
			'per_friend'    => __( 'per friend', 'md-concours' ),
			'mandatory_tag' => __( 'required', 'md-concours' ),
			'up'            => __( 'Move up', 'md-concours' ),
			'down'          => __( 'Move down', 'md-concours' ),
			'delete'        => __( 'Delete', 'md-concours' ),
			'confirm_del'   => __( 'Delete this action? Entries already earned with it still count.', 'md-concours' ),
			'title'         => __( 'Displayed title', 'md-concours' ),
			'desc'          => __( 'Explanation text (optional)', 'md-concours' ),
			'points_refer'  => __( 'Entries earned per friend who signs up', 'md-concours' ),
			'points'        => __( 'Entries earned', 'md-concours' ),
			'mandatory'     => __( 'Action required to be drawn', 'md-concours' ),
			'gdpr'          => __( 'GDPR: newsletter sign-up remains a bonus, it cannot be required.', 'md-concours' ),
			'empty'         => __( 'No actions yet. Participants will only be able to sign up.', 'md-concours' ),
			'replace_rules' => __( 'Replace the current rules text with the template?', 'md-concours' ),
			'pdf_title'     => __( 'Giveaway rules (PDF)', 'md-concours' ),
			'pdf_button'    => __( 'Use this file', 'md-concours' ),
			/* translators: %s: country. */
			'remove'        => __( 'Remove %s', 'md-concours' ),
		);
	}

	/* ---------------------------------------------------------- Meta boxes */

	public static function meta_boxes() {
		add_meta_box( 'mdc_settings', __( 'Giveaway settings', 'md-concours' ), array( __CLASS__, 'box_settings' ), MD_CONCOURS_CPT, 'normal', 'high' );
		add_meta_box( 'mdc_rules', __( 'Giveaway rules', 'md-concours' ), array( __CLASS__, 'box_rules' ), MD_CONCOURS_CPT, 'normal', 'low' );
		add_meta_box( 'mdc_actions', __( 'Actions to earn extra chances', 'md-concours' ), array( __CLASS__, 'box_actions' ), MD_CONCOURS_CPT, 'normal', 'default' );
		add_meta_box( 'mdc_shortcode', __( 'Embedding', 'md-concours' ), array( __CLASS__, 'box_shortcode' ), MD_CONCOURS_CPT, 'side', 'high' );
	}

	private static function dt_value( $ts ) {
		return $ts ? wp_date( 'Y-m-d\TH:i', $ts ) : '';
	}

	private static function parse_dt( $v ) {
		$v = trim( (string) $v );
		if ( '' === $v ) {
			return 0;
		}
		$d = date_create_immutable_from_format( 'Y-m-d\TH:i', $v, wp_timezone() );
		return $d ? $d->getTimestamp() : 0;
	}

	public static function box_settings( $post ) {
		$s = MD_Concours_Contest::settings( $post->ID );
		wp_nonce_field( 'mdc_save', 'mdc_nonce' );
		?>
		<p class="description"><?php esc_html_e( 'The title is the prize name and the main text its description. The featured image (right-hand column) is shown under the title of the giveaway.', 'md-concours' ); ?></p>
		<table class="form-table mdc-form-table">
			<tr>
				<th><label for="mdc-mode"><?php esc_html_e( 'Giveaway type', 'md-concours' ); ?></label></th>
				<td>
					<select name="mdc[mode]" id="mdc-mode">
						<option value="classic" <?php selected( $s['mode'], 'classic' ); ?>><?php esc_html_e( 'Classic: one prize draw at the end', 'md-concours' ); ?></option>
						<option value="calendar" <?php selected( $s['mode'], 'calendar' ); ?>><?php esc_html_e( 'Calendar: a prize to win every day', 'md-concours' ); ?></option>
					</select>
					<p class="description mdc-only-calendar"><?php esc_html_e( 'Each day between the start and the end becomes a box. Participants open the box of the day to take part in that day’s draw. Bonus actions count for every day on which they opened a box.', 'md-concours' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="mdc-start"><?php esc_html_e( 'Start', 'md-concours' ); ?></label></th>
				<td><input type="datetime-local" id="mdc-start" name="mdc[start]" value="<?php echo esc_attr( self::dt_value( $s['start'] ) ); ?>"></td>
			</tr>
			<tr>
				<th><label for="mdc-end"><?php esc_html_e( 'End', 'md-concours' ); ?></label></th>
				<td><input type="datetime-local" id="mdc-end" name="mdc[end]" value="<?php echo esc_attr( self::dt_value( $s['end'] ) ); ?>">
				<p class="description"><?php /* translators: %s: site time zone. */ echo esc_html( sprintf( __( 'Site time zone: %s. In calendar mode, set for example December 1 at 00:00 and December 25 at 00:00 for 24 boxes.', 'md-concours' ), wp_timezone_string() ) ); ?></p></td>
			</tr>
			<tr class="mdc-only-calendar">
				<th><label for="mdc-day-prizes"><?php esc_html_e( 'Calendar prizes', 'md-concours' ); ?></label></th>
				<td><textarea id="mdc-day-prizes" name="mdc[day_prizes]" rows="8" class="large-text" placeholder="<?php echo esc_attr( __( 'Day 1: …', 'md-concours' ) . "\n" . __( 'Day 2: …', 'md-concours' ) ); ?>"><?php echo esc_textarea( $s['day_prizes'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'One prize per line, in the order of the days. Line 1 is the first day.', 'md-concours' ); ?></p></td>
			</tr>
			<tr>
				<th><label for="mdc-prize-value"><?php esc_html_e( 'Prize value', 'md-concours' ); ?></label></th>
				<td><input type="text" id="mdc-prize-value" name="mdc[prize_value]" value="<?php echo esc_attr( $s['prize_value'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Value: $199', 'md-concours' ); ?>">
				<p class="description"><?php esc_html_e( 'Shown under the title, next to the dates (🎁). In calendar mode, empty = “8 prizes to win, one per day”.', 'md-concours' ); ?></p></td>
			</tr>
			<tr>
				<th><label for="mdc-winners"><?php esc_html_e( 'Winners per draw', 'md-concours' ); ?></label></th>
				<td><input type="number" min="1" max="100" id="mdc-winners" name="mdc[winners_count]" value="<?php echo esc_attr( $s['winners_count'] ); ?>" class="small-text">
				<label class="mdc-inline"><input type="checkbox" name="mdc[unique_winner]" value="1" <?php checked( $s['unique_winner'] ); ?>> <?php esc_html_e( 'A person can only win once', 'md-concours' ); ?></label></td>
			</tr>
			<tr>
				<th><label for="mdc-base"><?php esc_html_e( 'Entries on sign-up', 'md-concours' ); ?></label></th>
				<td><input type="number" min="1" max="100" id="mdc-base" name="mdc[base_points]" value="<?php echo esc_attr( $s['base_points'] ); ?>" class="small-text">
				<p class="description mdc-only-calendar"><?php esc_html_e( 'In calendar mode: entries earned for each box opened.', 'md-concours' ); ?></p></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Form', 'md-concours' ); ?></th>
				<td>
					<label><input type="checkbox" name="mdc[ask_lastname]" value="1" <?php checked( $s['ask_lastname'] ); ?>> <?php esc_html_e( 'Ask for the last name', 'md-concours' ); ?></label><br>
					<label><input type="checkbox" name="mdc[require_confirm]" value="1" <?php checked( $s['require_confirm'] ); ?>> <?php esc_html_e( 'Require e-mail address confirmation (recommended against cheating)', 'md-concours' ); ?></label>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Countries', 'md-concours' ); ?></th>
				<td><?php self::geo_field( $s ); ?></td>
			</tr>
			<tr>
				<th><label for="mdc-consent"><?php esc_html_e( 'Checkbox', 'md-concours' ); ?></label></th>
				<td><input type="text" id="mdc-consent" name="mdc[consent_label]" value="<?php echo esc_attr( $s['consent_label'] ); ?>" class="large-text"></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Display', 'md-concours' ); ?></th>
				<td>
					<label><input type="checkbox" name="mdc[show_count]" value="1" <?php checked( $s['show_count'] ); ?>> <?php esc_html_e( 'Show the total number of entries', 'md-concours' ); ?></label><br>
					<label><input type="checkbox" name="mdc[show_winners]" value="1" <?php checked( $s['show_winners'] ); ?>> <?php esc_html_e( 'Show the winners (first name and last name initial)', 'md-concours' ); ?></label>
				</td>
			</tr>
			<tr>
				<th><label for="mdc-share"><?php esc_html_e( 'Giveaway page', 'md-concours' ); ?></label></th>
				<td><input type="url" id="mdc-share" name="mdc[share_url]" value="<?php echo esc_attr( $s['share_url'] ); ?>" class="regular-text">
				<p class="description"><?php esc_html_e( 'Address used for shares, referrals and links sent by e-mail. Empty: the page where the giveaway is displayed.', 'md-concours' ); ?></p></td>
			</tr>
		</table>
		<?php
	}

	/** Restriction à certains pays : case, pays choisis (étiquettes), message facultatif. */
	private static function geo_field( $s ) {
		$countries = MD_Concours_Geo::countries();
		$selected  = $s['geo_countries'] ? (array) $s['geo_countries'] : array( 'FR' );
		echo '<label><input type="checkbox" name="mdc[geo_limit]" value="1" id="mdc-geo-limit" ' . checked( $s['geo_limit'], 1, false ) . '> ' . esc_html__( 'Restrict the giveaway to certain countries', 'md-concours' ) . '</label>';
		echo '<div class="mdc-geo" id="mdc-geo"' . ( $s['geo_limit'] ? '' : ' hidden' ) . '>';
		echo '<p class="mdc-geo-chips" id="mdc-geo-chips">';
		foreach ( $selected as $code ) {
			if ( isset( $countries[ $code ] ) ) {
				echo '<span class="mdc-chip">' . esc_html( $countries[ $code ] ) . '<input type="hidden" name="mdc[geo_countries][]" value="' . esc_attr( $code ) . '"><button type="button" class="mdc-chip-x" aria-label="' . /* translators: %s: country. */ esc_attr( sprintf( __( 'Remove %s', 'md-concours' ), $countries[ $code ] ) ) . '">×</button></span>';
			}
		}
		echo '</p><p><select id="mdc-geo-add"><option value="">' . esc_html__( 'Add a country…', 'md-concours' ) . '</option>';
		foreach ( $countries as $code => $name ) {
			echo '<option value="' . esc_attr( $code ) . '">' . esc_html( $name ) . '</option>';
		}
		echo '</select> <button type="button" class="button-link" id="mdc-geo-drom">' . esc_html__( '+ French overseas departments and territories', 'md-concours' ) . '</button></p>';
		echo '<p><label for="mdc-geo-msg">' . esc_html__( 'Message to visitors located elsewhere (optional):', 'md-concours' ) . '</label><br>';
		echo '<textarea id="mdc-geo-msg" name="mdc[geo_message]" rows="2" class="large-text" placeholder="' . esc_attr( MD_Concours_Geo::default_message( count( $selected ) ) ) . '">' . esc_textarea( $s['geo_message'] ) . '</textarea></p>';
		echo '<p class="description">' . esc_html__( 'The country is guessed from the IP address. A visitor who seems to connect from another country sees a clearly visible warning, but can still enter (VPN, travelling…). The guessed country of each participant is shown in the list of participants.', 'md-concours' ) . ' ' . esc_html__( 'Tag:', 'md-concours' ) . ' <code>{countries}</code>.</p>';
		$src = MD_Concours_Geo::source_label();
		if ( ! $src ) {
			$url = add_query_arg( array( 'post_type' => MD_CONCOURS_CPT, 'page' => 'mdc-settings' ), admin_url( 'edit.php' ) ) . '#mdc-geo-settings';
			/* translators: %s: link to the settings. */
			echo '<p class="mdc-warn">' . sprintf( esc_html__( 'No geolocation source is available yet: %s in the settings.', 'md-concours' ), '<a href="' . esc_url( $url ) . '">' . esc_html__( 'download the country database', 'md-concours' ) . '</a>' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
	}

	public static function box_rules( $post ) {
		$s    = MD_Concours_Contest::settings( $post->ID );
		$mode = $s['rules_mode'];
		if ( '' === $mode && $s['rules_url'] ) {
			$mode = 'url';
		}
		$pdf_url = $s['rules_pdf'] ? wp_get_attachment_url( (int) $s['rules_pdf'] ) : '';
		$modes   = array(
			''     => __( 'None', 'md-concours' ),
			'text' => __( 'Text (shown in a dialog)', 'md-concours' ),
			'pdf'  => __( 'PDF file', 'md-concours' ),
			'url'  => __( 'Link to a page', 'md-concours' ),
		);
		echo '<p class="mdc-rules-modes">';
		foreach ( $modes as $k => $label ) {
			echo '<label class="mdc-inline-first"><input type="radio" name="mdc[rules_mode]" value="' . esc_attr( $k ) . '" ' . checked( $mode, $k, false ) . '> ' . esc_html( $label ) . '</label> ';
		}
		echo '</p>';

		echo '<div class="mdc-rules-pane" data-rules="text">';
		echo '<p><button type="button" class="button" id="mdc-rules-template">' . esc_html__( 'Insert the rules template', 'md-concours' ) . '</button> ';
		echo '<span class="description">' . esc_html__( 'Replaces the current text with a template to review and adapt (age, area, deadlines…). This template does not replace legal advice.', 'md-concours' ) . '</span></p>';
		wp_editor(
			$s['rules_text'],
			'mdcrulestext',
			array(
				'textarea_name' => 'mdc[rules_text]',
				'textarea_rows' => 14,
				'media_buttons' => false,
				'teeny'         => true,
			)
		);
		$tags = array();
		foreach ( MD_Concours_Rules::tags() as $tag => $desc ) {
			$tags[] = '<code title="' . esc_attr( $desc ) . '">' . esc_html( $tag ) . '</code>';
		}
		echo '<p class="description">' . esc_html__( 'Tags replaced on display:', 'md-concours' ) . ' ' . implode( ' ', $tags ) . '. ' . esc_html__( 'Organizer, address and contact e-mail are set in Giveaways → Settings.', 'md-concours' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';

		echo '<div class="mdc-rules-pane" data-rules="pdf">';
		echo '<input type="hidden" name="mdc[rules_pdf]" id="mdc-rules-pdf" value="' . (int) $s['rules_pdf'] . '">';
		echo '<p><button type="button" class="button" id="mdc-rules-pdf-btn">' . esc_html__( 'Choose or upload a PDF', 'md-concours' ) . '</button> ';
		echo '<a id="mdc-rules-pdf-name" href="' . esc_url( $pdf_url ) . '" target="_blank" rel="noopener">' . esc_html( $pdf_url ? wp_basename( $pdf_url ) : '' ) . '</a> ';
		echo '<button type="button" class="button-link mdc-danger" id="mdc-rules-pdf-clear"' . ( $pdf_url ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'md-concours' ) . '</button></p>';
		echo '<p class="description">' . esc_html__( 'The PDF opens in a dialog on computers and in a new tab on mobile.', 'md-concours' ) . '</p>';
		echo '</div>';

		echo '<div class="mdc-rules-pane" data-rules="url">';
		echo '<p><input type="url" name="mdc[rules_url]" value="' . esc_attr( $s['rules_url'] ) . '" class="large-text" placeholder="' . esc_attr__( 'https://…/giveaway-rules/', 'md-concours' ) . '"></p>';
		echo '</div>';
	}

	public static function box_actions( $post ) {
		?>
		<p class="description"><?php esc_html_e( 'Each action gives extra entries. Actions on social networks cannot be verified: participants confirm them themselves after opening the link.', 'md-concours' ); ?></p>
		<div id="mdc-builder" class="mdc-builder"></div>
		<div class="mdc-builder-add">
			<select id="mdc-add-type"></select>
			<button type="button" class="button button-secondary" id="mdc-add-btn"><?php esc_html_e( 'Add the action', 'md-concours' ); ?></button>
		</div>
		<input type="hidden" name="mdc_actions_json" id="mdc-actions-json" value="">
		<?php
	}

	public static function box_shortcode( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Save the giveaway to get its embed code.', 'md-concours' ) . '</p>';
			return;
		}
		$code = '[md_concours id="' . (int) $post->ID . '"]';
		echo '<p>' . esc_html__( 'Paste this code into a post or a page (“Shortcode” block):', 'md-concours' ) . '</p>';
		echo '<input type="text" readonly class="widefat mdc-code" value="' . esc_attr( $code ) . '" onfocus="this.select()">';
		$url = add_query_arg( array( 'post_type' => MD_CONCOURS_CPT, 'page' => 'mdc-participants', 'contest' => $post->ID ), admin_url( 'edit.php' ) );
		$t   = MD_Concours_Participants::totals( $post->ID );
		/* translators: 1: number of participants, 2: number of entries. */
		echo '<p>' . sprintf( esc_html__( '%1$s participant(s), %2$s entry(ies)', 'md-concours' ), '<strong>' . (int) $t['participants'] . '</strong>', '<strong>' . (int) $t['entries'] . '</strong>' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Participants and prize draw', 'md-concours' ) . '</a></p>';

		/* Reprise d'un ancien concours RafflePress */
		$rp    = (int) get_post_meta( $post->ID, MD_Concours_RafflePress::META, true );
		$gives = MD_Concours_RafflePress::giveaways();
		echo '<hr><p><label for="mdc-rp"><strong>' . esc_html__( 'Replace a RafflePress giveaway', 'md-concours' ) . '</strong></label></p>';
		if ( $gives ) {
			echo '<select id="mdc-rp" name="mdc[rp_id]" class="widefat"><option value="0">' . esc_html__( '— None —', 'md-concours' ) . '</option>';
			foreach ( $gives as $gid => $gname ) {
				echo '<option value="' . (int) $gid . '" ' . selected( $rp, $gid, false ) . '>' . esc_html( '#' . $gid . ' ' . $gname ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input type="number" min="0" id="mdc-rp" name="mdc[rp_id]" value="' . ( $rp ? (int) $rp : '' ) . '" class="small-text" placeholder="ID">';
		}
		/* translators: %s: RafflePress shortcode. */
		echo '<p class="description">' . sprintf( esc_html__( 'Posts that contain this RafflePress giveaway (%s shortcode or RafflePress block) will show this giveaway instead, once it is published. No need to edit the posts.', 'md-concours' ), '<code>[rafflepress id="…"]</code>' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private static function sanitize_countries( $in ) {
		$list = MD_Concours_Geo::countries();
		$out  = array();
		foreach ( (array) $in as $c ) {
			$c = strtoupper( sanitize_text_field( (string) $c ) );
			if ( isset( $list[ $c ] ) ) {
				$out[ $c ] = $c;
			}
		}
		return array_values( $out );
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['mdc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mdc_nonce'] ) ), 'mdc_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['mdc'] ) && is_array( $_POST['mdc'] ) ? wp_unslash( $_POST['mdc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$consent = isset( $in['consent_label'] ) ? sanitize_text_field( $in['consent_label'] ) : '';
		$s       = array(
			'mode'            => ( isset( $in['mode'] ) && 'calendar' === $in['mode'] ) ? 'calendar' : 'classic',
			'start'           => self::parse_dt( isset( $in['start'] ) ? $in['start'] : '' ),
			'end'             => self::parse_dt( isset( $in['end'] ) ? $in['end'] : '' ),
			'winners_count'   => max( 1, min( 100, (int) ( isset( $in['winners_count'] ) ? $in['winners_count'] : 1 ) ) ),
			'unique_winner'   => empty( $in['unique_winner'] ) ? 0 : 1,
			'base_points'     => max( 1, min( 100, (int) ( isset( $in['base_points'] ) ? $in['base_points'] : 1 ) ) ),
			'require_confirm' => empty( $in['require_confirm'] ) ? 0 : 1,
			'ask_lastname'    => empty( $in['ask_lastname'] ) ? 0 : 1,
			'rules_mode'      => ( isset( $in['rules_mode'] ) && in_array( $in['rules_mode'], array( 'text', 'pdf', 'url' ), true ) ) ? $in['rules_mode'] : '',
			'rules_text'      => isset( $in['rules_text'] ) ? wp_kses_post( $in['rules_text'] ) : '',
			'rules_pdf'       => isset( $in['rules_pdf'] ) ? absint( $in['rules_pdf'] ) : 0,
			'rules_url'       => esc_url_raw( isset( $in['rules_url'] ) ? $in['rules_url'] : '' ),
			'consent_label'   => '' !== $consent ? $consent : MD_Concours_Contest::defaults()['consent_label'],
			'prize_value'     => sanitize_text_field( isset( $in['prize_value'] ) ? $in['prize_value'] : '' ),
			'day_prizes'      => sanitize_textarea_field( isset( $in['day_prizes'] ) ? $in['day_prizes'] : '' ),
			'show_count'      => empty( $in['show_count'] ) ? 0 : 1,
			'show_winners'    => empty( $in['show_winners'] ) ? 0 : 1,
			'share_url'       => esc_url_raw( isset( $in['share_url'] ) ? $in['share_url'] : '' ),
			'geo_limit'       => empty( $in['geo_limit'] ) ? 0 : 1,
			'geo_countries'   => self::sanitize_countries( isset( $in['geo_countries'] ) ? $in['geo_countries'] : array() ),
			'geo_message'     => sanitize_textarea_field( isset( $in['geo_message'] ) ? $in['geo_message'] : '' ),
		);
		if ( ! $s['geo_countries'] ) {
			$s['geo_limit'] = 0; // Aucun pays choisi : pas de restriction.
		}
		update_post_meta( $post_id, '_mdc_settings', wp_slash( $s ) );
		if ( isset( $in['rp_id'] ) ) {
			MD_Concours_RafflePress::set( $post_id, absint( $in['rp_id'] ) );
		}

		if ( isset( $_POST['mdc_actions_json'] ) && '' !== $_POST['mdc_actions_json'] ) {
			$raw = json_decode( wp_unslash( $_POST['mdc_actions_json'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( is_array( $raw ) ) {
				update_post_meta( $post_id, '_mdc_actions', wp_slash( MD_Concours_Actions::sanitize_list( $raw ) ) );
			}
		}
		MD_Concours_Participants::flush( $post_id );
	}

	/* ------------------------------------------------- Liste des concours */

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['mdc_status']       = __( 'Status', 'md-concours' );
				$new['mdc_dates']        = __( 'Dates', 'md-concours' );
				$new['mdc_participants'] = __( 'Participants', 'md-concours' );
				$new['mdc_code']         = __( 'Code', 'md-concours' );
			}
		}
		unset( $new['date'] );
		return $new;
	}

	public static function status_label( $status ) {
		$labels = array(
			'draft'    => __( 'Draft', 'md-concours' ),
			'upcoming' => __( 'Upcoming', 'md-concours' ),
			'running'  => __( 'Running', 'md-concours' ),
			'ended'    => __( 'Ended', 'md-concours' ),
			'missing'  => '—',
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
	}

	public static function column( $col, $id ) {
		$s = MD_Concours_Contest::settings( $id );
		switch ( $col ) {
			case 'mdc_status':
				$st = MD_Concours_Contest::status( $id );
				echo '<span class="mdc-pill mdc-pill--' . esc_attr( $st ) . '">' . esc_html( self::status_label( $st ) ) . '</span>';
				if ( 'calendar' === $s['mode'] ) {
					echo ' <span class="mdc-pill">' . esc_html__( 'Calendar', 'md-concours' ) . '</span>';
				}
				break;
			case 'mdc_dates':
				echo esc_html( ( $s['start'] ? MD_Concours_I18n::short_datetime( $s['start'] ) : '—' ) . ' → ' . ( $s['end'] ? MD_Concours_I18n::short_datetime( $s['end'] ) : '—' ) );
				break;
			case 'mdc_participants':
				$t = MD_Concours_Participants::totals( $id );
				echo (int) $t['participants'];
				break;
			case 'mdc_code':
				echo '<code>[md_concours id="' . (int) $id . '"]</code>';
				break;
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( MD_CONCOURS_CPT === $post->post_type ) {
			$url                      = add_query_arg( array( 'post_type' => MD_CONCOURS_CPT, 'page' => 'mdc-participants', 'contest' => $post->ID ), admin_url( 'edit.php' ) );
			$actions['mdc_particip'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Participants', 'md-concours' ) . '</a>';
		}
		return $actions;
	}

	/* ------------------------------------------------------ Participants */

	private static function page_url( $contest, $extra = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'post_type' => MD_CONCOURS_CPT,
					'page'      => 'mdc-participants',
					'contest'   => $contest,
				),
				$extra
			),
			admin_url( 'edit.php' )
		);
	}

	public static function page_participants() {
		$contest  = isset( $_GET['contest'] ) ? absint( $_GET['contest'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$contests = get_posts(
			array(
				'post_type'   => MD_CONCOURS_CPT,
				'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'numberposts' => 200,
			)
		);
		echo '<div class="wrap mdc-admin"><h1>' . esc_html__( 'Participants', 'md-concours' ) . '</h1>';

		echo '<form method="get" class="mdc-picker"><input type="hidden" name="post_type" value="' . esc_attr( MD_CONCOURS_CPT ) . '"><input type="hidden" name="page" value="mdc-participants">';
		echo '<select name="contest" onchange="this.form.submit()"><option value="">' . esc_html__( 'Choose a giveaway…', 'md-concours' ) . '</option>';
		foreach ( $contests as $c ) {
			echo '<option value="' . (int) $c->ID . '" ' . selected( $contest, $c->ID, false ) . '>' . esc_html( get_the_title( $c ) . ' (' . self::status_label( MD_Concours_Contest::status( $c->ID ) ) . ')' ) . '</option>';
		}
		echo '</select> <noscript><button class="button">' . esc_html__( 'Show', 'md-concours' ) . '</button></noscript></form>';

		if ( ! self::can_edit( $contest ) ) {
			echo '<p>' . esc_html__( 'Choose a giveaway from the list.', 'md-concours' ) . '</p></div>';
			return;
		}

		$s       = MD_Concours_Contest::settings( $contest );
		$totals  = MD_Concours_Participants::totals( $contest );
		$status  = MD_Concours_Contest::status( $contest );
		$rounds  = MD_Concours_Contest::rounds( $contest );
		$winners = MD_Concours_Contest::winners( $contest );

		echo '<div class="mdc-cards">';
		echo '<div class="mdc-card"><span>' . esc_html( self::status_label( $status ) ) . '</span><small>' . esc_html__( 'Status', 'md-concours' ) . '</small></div>';
		echo '<div class="mdc-card"><span>' . (int) $totals['participants'] . '</span><small>' . esc_html__( 'Participants', 'md-concours' ) . '</small></div>';
		echo '<div class="mdc-card"><span>' . (int) $totals['entries'] . '</span><small>' . esc_html__( 'Entries', 'md-concours' ) . '</small></div>';
		if ( 'main' === key( $rounds ) ) {
			echo '<div class="mdc-card"><span>' . count( MD_Concours_Participants::pool( $contest, 'main' ) ) . '</span><small>' . esc_html__( 'Eligible for the draw', 'md-concours' ) . '</small></div>';
		}
		echo '</div>';

		/* Statistiques des actions */
		self::render_stats( $contest, $totals );

		/* Tirage au sort */
		echo '<h2>' . esc_html__( 'Prize draw', 'md-concours' ) . '</h2>';
		if ( 'ended' !== $status && 'classic' === $s['mode'] ) {
			echo '<p class="mdc-warn">' . esc_html__( 'The giveaway is not over: a draw now will not take future entries into account.', 'md-concours' ) . '</p>';
		}
		echo '<p>' . esc_html__( 'The draw suggests a random participant: accept or refuse them. Only accepted winners appear on the giveaway.', 'md-concours' )
			. ( $s['show_winners'] ? '' : ' ' . esc_html__( '(Public display of winners is turned off in the giveaway settings.)', 'md-concours' ) ) . ' ' . esc_html__( 'You can also choose a winner yourself.', 'md-concours' ) . '</p>';
		echo '<table class="widefat striped mdc-rounds"><thead><tr><th>' . esc_html__( 'Draw', 'md-concours' ) . '</th><th>' . esc_html__( 'Eligible', 'md-concours' ) . '</th><th>' . esc_html__( 'Winner(s)', 'md-concours' ) . '</th><th>' . esc_html__( 'Draw or choose', 'md-concours' ) . '</th></tr></thead><tbody>';
		foreach ( $rounds as $round => $label ) {
			self::render_round( $contest, $s, $round, $label, $winners );
		}
		echo '</tbody></table>';
		self::people_datalist( $contest );
		if ( $winners ) {
			$reset = wp_nonce_url( admin_url( 'admin-post.php?action=mdc_reset_winners&contest=' . $contest ), 'mdc_reset_' . $contest );
			echo '<p><a href="' . esc_url( $reset ) . '" class="mdc-danger" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Clear all winners of this giveaway?', 'md-concours' ) ) ) . ')">' . esc_html__( 'Clear all winners', 'md-concours' ) . '</a></p>';
		}
		echo '<p class="description">' . esc_html__( 'Each entry counts as one ticket: the more entries a participant has, the higher their chances of being drawn. Required actions and e-mail confirmation (if required) are taken into account.', 'md-concours' ) . '</p>';

		/* Réponses aux questions et sondages */
		self::render_answers( $contest );

		/* Export */
		$export = wp_nonce_url( admin_url( 'admin-post.php?action=mdc_export&contest=' . $contest ), 'mdc_export_' . $contest );
		echo '<h2>' . esc_html__( 'List of participants', 'md-concours' ) . '</h2>';
		echo '<p><a class="button" href="' . esc_url( $export ) . '">' . esc_html__( 'Export to CSV (Excel)', 'md-concours' ) . '</a></p>';

		$q      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per    = 50;
		list( $rows, $total ) = MD_Concours_Participants::query( $contest, $q, $per, ( $paged - 1 ) * $per );

		echo '<form method="get" class="mdc-search"><input type="hidden" name="post_type" value="' . esc_attr( MD_CONCOURS_CPT ) . '"><input type="hidden" name="page" value="mdc-participants"><input type="hidden" name="contest" value="' . (int) $contest . '">';
		echo '<input type="search" name="s" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr__( 'Name or e-mail', 'md-concours' ) . '"> <button class="button">' . esc_html__( 'Search', 'md-concours' ) . '</button></form>';

		echo '<table class="widefat mdc-ptable"><thead><tr><th>' . esc_html__( 'Participant', 'md-concours' ) . '</th><th>' . esc_html__( 'E-mail', 'md-concours' ) . '</th><th>' . esc_html__( 'Entries', 'md-concours' ) . '</th><th>' . esc_html__( 'Guessed country', 'md-concours' ) . '</th><th>' . esc_html__( 'E-mail confirmed', 'md-concours' ) . '</th><th>' . esc_html__( 'Newsletter', 'md-concours' ) . '</th><th>' . esc_html__( 'Referred', 'md-concours' ) . '</th><th>' . esc_html__( 'Signed up', 'md-concours' ) . '</th><th></th></tr></thead>';
		if ( ! $rows ) {
			echo '<tbody><tr><td colspan="9">' . esc_html__( 'No participants.', 'md-concours' ) . '</td></tr></tbody>';
		}
		$details = self::participant_details( $contest, $rows );
		foreach ( $rows as $r ) {
			$del    = wp_nonce_url( admin_url( 'admin-post.php?action=mdc_delete_participant&contest=' . $contest . '&pid=' . $r->id ), 'mdc_del_' . $contest );
			$d      = isset( $details[ (int) $r->id ] ) ? $details[ (int) $r->id ] : array( 'items' => '', 'summary' => '' );
			$target = 'mdc-did-' . (int) $r->id;
			echo '<tbody class="mdc-p"><tr><td><button type="button" class="button-link mdc-did-toggle" aria-expanded="false" aria-controls="' . esc_attr( $target ) . '" title="' . esc_attr__( 'See what this participant did', 'md-concours' ) . '">' . esc_html( trim( $r->first_name . ' ' . $r->last_name ) ) . ' <span class="mdc-caret" aria-hidden="true">▸</span></button>' . ( MD_Concours_Contest::is_winner( $contest, $r->id ) ? ' 🏆' : '' ) . '</td>';
			echo '<td>' . esc_html( $r->email ) . '</td>';
			echo '<td><button type="button" class="button-link mdc-did-toggle mdc-pts-btn" aria-expanded="false" aria-controls="' . esc_attr( $target ) . '" title="' . esc_attr( $d['summary'] ) . '">' . (int) $r->pts . '</button></td>';
			echo '<td>' . self::country( $contest, $r->country ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<td>' . ( $r->confirmed ? esc_html__( 'Yes', 'md-concours' ) : esc_html__( 'No', 'md-concours' ) ) . '</td>';
			echo '<td>' . ( $r->newsletter ? esc_html__( 'Yes', 'md-concours' ) : '—' ) . '</td>';
			echo '<td>' . ( $r->referred_by ? esc_html__( 'Yes', 'md-concours' ) : '—' ) . '</td>';
			echo '<td>' . esc_html( MD_Concours_I18n::short_datetime( strtotime( $r->created_at . ' UTC' ) ) ) . '</td>';
			echo '<td><a class="mdc-danger" href="' . esc_url( $del ) . '" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Delete this participant and all their entries?', 'md-concours' ) ) ) . ')">' . esc_html__( 'Delete', 'md-concours' ) . '</a></td></tr>';
			echo '<tr class="mdc-did-row" id="' . esc_attr( $target ) . '" hidden><td colspan="9">' . $d['items'] . '</td></tr></tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- construit et échappé dans participant_details().
		}
		echo '</table>';

		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				array(
					'base'    => add_query_arg( 'paged', '%#%', self::page_url( $contest, array( 's' => $q ) ) ),
					'format'  => '',
					'current' => $paged,
					'total'   => $pages,
				)
			);
			echo '</div></div>';
		}
		echo '</div>';
	}

	private static function action_url( $action, $contest, $pid, $round ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=mdc_' . $action . '&contest=' . $contest . '&pid=' . (int) $pid . '&round=' . rawurlencode( $round ) ), 'mdc_' . $action . '_' . $contest );
	}

	/**
	 * Pays supposé d'un participant, signalé s'il est hors de la zone du concours.
	 *
	 * @param bool $short true : rien si le pays est inconnu (à côté d'un nom).
	 */
	private static function country( $contest, $code, $short = false ) {
		if ( ! $code ) {
			return $short ? '' : '<span class="mdc-muted">—</span>';
		}
		$name = esc_html( MD_Concours_Geo::name( $code ) );
		if ( false === MD_Concours_Geo::in_zone( $contest, $code ) ) {
			return '<span class="mdc-out" title="' . esc_attr__( 'Outside the giveaway area (or VPN, travelling…)', 'md-concours' ) . '">⚠ ' . $name . ' · ' . esc_html__( 'outside area', 'md-concours' ) . '</span>';
		}
		return $name;
	}

	private static function person( $p ) {
		$c = isset( $p->country ) ? self::country( $p->contest_id, $p->country, true ) : '';
		return esc_html( trim( $p->first_name . ' ' . $p->last_name ) ) . ' – <a href="mailto:' . esc_attr( $p->email ) . '">' . esc_html( $p->email ) . '</a>' . ( $c ? ' · ' . $c : '' );
	}

	/** Une ligne du tableau des tirages : gagnants acceptés, proposition en attente, tirage et choix manuel. */
	private static function render_round( $contest, $s, $round, $label, $winners ) {
		$rw       = array_filter(
			$winners,
			function ( $w ) use ( $round ) {
				return $w['round'] === $round;
			}
		);
		$accepted = array_filter(
			$rw,
			function ( $w ) {
				return 'accepted' === $w['status'];
			}
		);
		$pending  = array_filter(
			$rw,
			function ( $w ) {
				return 'pending' === $w['status'];
			}
		);
		$pool     = self::draw_pool( $contest, $s, $round, $winners );

		echo '<tr><td><strong>' . esc_html( $label ) . '</strong><br><small>' . /* translators: 1: accepted winners, 2: winners per draw. */ esc_html( sprintf( __( '%1$d / %2$d winner(s) accepted', 'md-concours' ), count( $accepted ), (int) $s['winners_count'] ) ) . '</small></td>';
		echo '<td>' . count( MD_Concours_Participants::pool( $contest, $round ) ) . '</td><td>';
		if ( ! $rw ) {
			echo '—';
		}
		foreach ( $accepted as $w ) {
			$p = MD_Concours_Participants::get( $w['pid'] );
			if ( ! $p ) {
				continue;
			}
			/* translators: %s: date and time. */
			$how = empty( $w['manual'] ) ? __( 'drawn, accepted on %s', 'md-concours' ) : __( 'chosen, accepted on %s', 'md-concours' );
			echo '<div class="mdc-winner">🏆 ' . self::person( $p ) . ' <small>(' . esc_html( sprintf( $how, MD_Concours_I18n::short_datetime( $w['at'] ) ) ) . ')</small> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<a href="' . esc_url( self::action_url( 'unwin', $contest, $p->id, $round ) ) . '" class="mdc-danger" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Remove this winner? They can no longer be drawn for this draw.', 'md-concours' ) ) ) . ')">' . esc_html__( 'Remove', 'md-concours' ) . '</a></div>';
		}
		foreach ( $pending as $w ) {
			$p = MD_Concours_Participants::get( $w['pid'] );
			if ( ! $p ) {
				continue;
			}
			$chance = ! empty( $w['total'] ) ? round( 100 * $w['pts'] / $w['total'], 1 ) : 0;
			echo '<div class="mdc-pending"><strong>' . esc_html__( 'Suggested by the draw:', 'md-concours' ) . '</strong> ' . self::person( $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			/* translators: 1: number of entries, 2: chance in percent. */
			echo '<br><small>' . esc_html( sprintf( __( '%1$d entry(ies), %2$s%% chance', 'md-concours' ), (int) ( isset( $w['pts'] ) ? $w['pts'] : 0 ), number_format_i18n( $chance, 1 ) ) . ', ' . ( $p->confirmed ? __( 'e-mail confirmed', 'md-concours' ) : __( 'e-mail not confirmed', 'md-concours' ) ) ) . '</small>';
			echo '<div class="mdc-pending-actions"><a class="button button-primary" href="' . esc_url( self::action_url( 'accept', $contest, $p->id, $round ) ) . '">' . esc_html__( 'Accept', 'md-concours' ) . '</a> ';
			echo '<a class="button" href="' . esc_url( self::action_url( 'refuse', $contest, $p->id, $round ) ) . '" onclick="return confirm(' . esc_attr( wp_json_encode( __( 'Refuse this participant? They will no longer be suggested for this draw.', 'md-concours' ) ) ) . ')">' . esc_html__( 'Refuse', 'md-concours' ) . '</a></div></div>';
		}
		echo '</td><td>';

		if ( $pending ) {
			echo '<p class="description">' . esc_html__( 'Accept or refuse the suggestion before a new draw.', 'md-concours' ) . '</p>';
		} else {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'mdc_draw_' . $contest );
			echo '<input type="hidden" name="action" value="mdc_draw"><input type="hidden" name="contest" value="' . (int) $contest . '"><input type="hidden" name="round" value="' . esc_attr( $round ) . '">';
			echo '<button class="button button-primary"' . ( $pool ? '' : ' disabled' ) . '>' . esc_html( count( $accepted ) >= (int) $s['winners_count'] ? __( 'Suggest an extra winner', 'md-concours' ) : __( 'Suggest a random winner', 'md-concours' ) ) . '</button>';
			/* translators: %d: number of participants. */
			echo ' <small>' . esc_html( $pool ? sprintf( __( '%d possible participant(s)', 'md-concours' ), count( $pool ) ) : __( 'No more participants to suggest', 'md-concours' ) ) . '</small></form>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="mdc-pick">';
		wp_nonce_field( 'mdc_pick_' . $contest );
		echo '<input type="hidden" name="action" value="mdc_pick"><input type="hidden" name="contest" value="' . (int) $contest . '"><input type="hidden" name="round" value="' . esc_attr( $round ) . '">';
		echo '<input type="email" name="email" list="mdc-people" placeholder="' . esc_attr__( 'Participant’s e-mail', 'md-concours' ) . '" required class="regular-text"> ';
		echo '<button class="button">' . esc_html__( 'Choose as winner', 'md-concours' ) . '</button></form>';
		echo '</td></tr>';
	}

	/** Liste de suggestions pour le choix manuel (participants les plus actifs). */
	private static function people_datalist( $contest ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT p.email, p.first_name, p.last_name, SUM(e.points) AS pts FROM %i p LEFT JOIN %i e ON e.participant_id = p.id WHERE p.contest_id = %d GROUP BY p.id ORDER BY pts DESC LIMIT 1000', MD_Concours_Participants::table(), MD_Concours_Participants::etable(), $contest ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		echo '<datalist id="mdc-people">';
		foreach ( $rows as $r ) {
			echo '<option value="' . esc_attr( $r->email ) . '">' . esc_html( trim( $r->first_name . ' ' . $r->last_name ) . ' (' . (int) $r->pts . ')' ) . '</option>';
		}
		echo '</datalist>';
	}

	/**
	 * Participants qui peuvent encore être proposés pour un tirage : éligibles, ni déjà gagnants
	 * (ou proposés) de ce tirage, ni gagnants d'un autre tirage si « une seule fois », ni refusés.
	 *
	 * @return int[] [ pid => participations ]
	 */
	private static function draw_pool( $contest, $s, $round, $winners ) {
		$pool     = MD_Concours_Participants::pool( $contest, $round );
		$excluded = get_post_meta( $contest, '_mdc_excluded', true );
		foreach ( $winners as $w ) {
			if ( $w['round'] === $round || $s['unique_winner'] ) {
				unset( $pool[ (int) $w['pid'] ] );
			}
		}
		foreach ( is_array( $excluded ) ? $excluded : array() as $x ) {
			if ( $x['round'] === $round ) {
				unset( $pool[ (int) $x['pid'] ] );
			}
		}
		return $pool;
	}

	private static function save_winners( $contest, $winners ) {
		update_post_meta( $contest, '_mdc_winners', array_values( $winners ) );
	}

	private static function exclude( $contest, $pid, $round ) {
		$excluded   = get_post_meta( $contest, '_mdc_excluded', true );
		$excluded   = is_array( $excluded ) ? $excluded : array();
		$excluded[] = array(
			'pid'   => (int) $pid,
			'round' => $round,
		);
		update_post_meta( $contest, '_mdc_excluded', $excluded );
	}

	private static function render_answers( $contest ) {
		global $wpdb;
		$blocks = array();
		foreach ( MD_Concours_Contest::actions( $contest ) as $a ) {
			$kind = MD_Concours_Actions::kind( $a['type'] );
			if ( 'poll' === $kind ) {
				$opts   = MD_Concours_Actions::options( $a );
				$counts = array_fill( 0, count( $opts ), 0 );
				$values = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE contest_id = %d AND action_id = %s', MD_Concours_Participants::etable(), $contest, $a['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
				foreach ( $values as $v ) {
					foreach ( (array) json_decode( $v, true ) as $i ) {
						if ( isset( $counts[ $i ] ) ) {
							++$counts[ $i ];
						}
					}
				}
				$n    = max( 1, count( $values ) );
				$html = '<h3>' . esc_html( $a['question'] ? $a['question'] : $a['title'] ) . ' <small>(' . /* translators: %d: number of answers. */ esc_html( sprintf( _n( '%d answer', '%d answers', count( $values ), 'md-concours' ), count( $values ) ) ) . ')</small></h3><table class="widefat mdc-poll">';
				foreach ( $opts as $i => $o ) {
					$pct   = round( 100 * $counts[ $i ] / $n );
					$html .= '<tr><td>' . esc_html( $o ) . '</td><td class="mdc-bar-cell"><span class="mdc-bar" style="width:' . (int) $pct . '%"></span></td><td>' . (int) $counts[ $i ] . ' (' . (int) $pct . ' %)</td></tr>';
				}
				$blocks[] = $html . '</table>';
			} elseif ( 'question' === $kind ) {
				$count    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE contest_id = %d AND action_id = %s', MD_Concours_Participants::etable(), $contest, $a['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
				$last     = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE contest_id = %d AND action_id = %s ORDER BY id DESC LIMIT 5', MD_Concours_Participants::etable(), $contest, $a['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
				$html     = '<h3>' . esc_html( $a['question'] ? $a['question'] : $a['title'] ) . ' <small>(' . /* translators: %d: number of answers. */ esc_html( sprintf( _n( '%d answer, all in the CSV export', '%d answers, all in the CSV export', $count, 'md-concours' ), $count ) ) . ')</small></h3><ul class="mdc-answers">';
				foreach ( $last as $v ) {
					$html .= '<li>' . esc_html( $v ) . '</li>';
				}
				$blocks[] = $html . '</ul>';
			}
		}
		if ( $blocks ) {
			echo '<h2>' . esc_html__( 'Questions and polls', 'md-concours' ) . '</h2>' . implode( '', $blocks ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/* ------------------------------------------------ Statistiques et détail */

	/** Pourcentage arrondi, sans division par zéro. */
	private static function pct( $n, $total ) {
		return $total ? round( 100 * $n / $total ) : 0;
	}

	/** Barre + « 42 (35 %) ». */
	private static function bar_cell( $n, $total ) {
		$pct = self::pct( $n, $total );
		return '<td class="mdc-bar-cell"><span class="mdc-bar" style="width:' . (int) $pct . '%"></span></td><td class="mdc-num">' . esc_html( number_format_i18n( $n ) ) . ' <small>(' . (int) $pct . ' %)</small></td>';
	}

	/** Indicateurs globaux et statistiques par action. */
	private static function render_stats( $contest, $totals ) {
		global $wpdb;
		$p     = MD_Concours_Participants::table();
		$e     = MD_Concours_Participants::etable();
		$total = (int) $totals['participants'];
		if ( ! $total ) {
			return;
		}
		$g = $wpdb->get_row( $wpdb->prepare( 'SELECT SUM(confirmed) AS confirmed, SUM(newsletter) AS newsletter, SUM(referred_by > 0) AS referred FROM %i WHERE contest_id = %d', $p, $contest ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT action_id, COUNT(DISTINCT participant_id) AS people, COUNT(*) AS n, SUM(points) AS pts FROM %i WHERE contest_id = %d GROUP BY action_id', $e, $contest ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		$by   = array();
		$days = array( 'people' => 0, 'n' => 0 );
		$ref  = $wpdb->get_row( $wpdb->prepare( 'SELECT COUNT(DISTINCT participant_id) AS people, COUNT(*) AS n, COALESCE(SUM(points),0) AS pts FROM %i WHERE contest_id = %d AND action_id LIKE %s', $e, $contest, $wpdb->esc_like( 'refer:' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		foreach ( $rows as $r ) {
			if ( 0 === strpos( $r->action_id, '_day:' ) ) {
				$days['n'] += (int) $r->n;
			} else {
				$by[ $r->action_id ] = $r;
			}
		}
		if ( MD_Concours_Contest::is_calendar( $contest ) ) {
			$days['people'] = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT participant_id) FROM %i WHERE contest_id = %d AND action_id LIKE %s', $e, $contest, $wpdb->esc_like( '_day:' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		}

		echo '<h2>' . esc_html__( 'Statistics', 'md-concours' ) . '</h2>';
		echo '<div class="mdc-cards mdc-cards--stats">';
		$cards = array(
			array( (int) $g->confirmed, __( 'E-mail confirmed', 'md-concours' ) ),
			array( (int) $g->newsletter, __( 'Newsletter', 'md-concours' ) ),
			array( (int) $g->referred, __( 'Came through a friend', 'md-concours' ) ),
		);
		foreach ( $cards as $c ) {
			echo '<div class="mdc-card"><span>' . esc_html( number_format_i18n( $c[0] ) ) . ' <em>' . (int) self::pct( $c[0], $total ) . ' %</em></span><small>' . esc_html( $c[1] ) . '</small></div>';
		}
		echo '<div class="mdc-card"><span>' . esc_html( number_format_i18n( $totals['entries'] / $total, 1 ) ) . '</span><small>' . esc_html__( 'Entries per participant', 'md-concours' ) . '</small></div>';
		echo '</div>';

		echo '<table class="widefat striped mdc-stats-table"><thead><tr><th>' . esc_html__( 'Action', 'md-concours' ) . '</th><th colspan="2">' . esc_html__( 'Participants who did it', 'md-concours' ) . '</th><th>' . esc_html__( 'Entries earned', 'md-concours' ) . '</th></tr></thead><tbody>';
		if ( MD_Concours_Contest::is_calendar( $contest ) ) {
			/* translators: %s: average number of boxes opened. */
			$avg = $days['people'] ? sprintf( __( 'average %s boxes', 'md-concours' ), number_format_i18n( $days['n'] / $days['people'], 1 ) ) : '';
			echo '<tr><td><span class="mdc-badge mdc-badge--sm" style="background:#16a34a">🎄</span> ' . esc_html__( 'Opened at least one box', 'md-concours' ) . ( $avg ? ' <small class="mdc-muted">' . esc_html( $avg ) . '</small>' : '' ) . '</td>' . self::bar_cell( $days['people'], $total ) . '<td class="mdc-num">' . esc_html( number_format_i18n( $days['n'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		$brands = MD_Concours_Actions::brands();
		$types  = MD_Concours_Actions::types();
		foreach ( MD_Concours_Contest::actions( $contest ) as $a ) {
			$t     = isset( $types[ $a['type'] ] ) ? $types[ $a['type'] ] : null;
			$brand = $t && isset( $brands[ $t['brand'] ] ) ? $brands[ $t['brand'] ] : array( '#888', '•' );
			$kind  = MD_Concours_Actions::kind( $a['type'] );
			if ( 'refer' === $kind ) {
				$people = (int) $ref->people;
				/* translators: %d: number of friends. */
				$extra = $ref->n ? ' <small class="mdc-muted">' . esc_html( sprintf( _n( '%d friend signed up', '%d friends signed up', (int) $ref->n, 'md-concours' ), (int) $ref->n ) ) . '</small>' : '';
				$pts   = (int) $ref->pts;
			} else {
				$row    = isset( $by[ $a['id'] ] ) ? $by[ $a['id'] ] : null;
				$people = $row ? (int) $row->people : 0;
				$pts    = $row ? (int) $row->pts : 0;
				$extra  = '';
			}
			$label = '<span class="mdc-badge mdc-badge--sm" style="background:' . esc_attr( $brand[0] ) . '">' . esc_html( $brand[1] ) . '</span> ' . esc_html( $a['title'] ) . ( ! empty( $a['mandatory'] ) ? ' <span class="mdc-tag">' . esc_html__( 'required', 'md-concours' ) . '</span>' : '' ) . $extra;
			echo '<tr><td>' . $label . '</td>' . self::bar_cell( $people, $total ) . '<td class="mdc-num">' . esc_html( number_format_i18n( $pts ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</tbody></table>';
	}

	/**
	 * Ce que chaque participant de la page a fait : [ pid => [ 'items' => html, 'summary' => texte ] ].
	 *
	 * @param object[] $rows Participants affichés.
	 */
	private static function participant_details( $contest, $rows ) {
		global $wpdb;
		if ( ! $rows ) {
			return array();
		}
		$ids     = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
		$in      = implode( ',', array_fill( 0, count( $ids ), '%d' ) ); // Un %d par participant.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $in ne contient que des %d.
		$entries = $wpdb->get_results( $wpdb->prepare( "SELECT participant_id, action_id, points, value, created_at FROM %i WHERE participant_id IN ($in) ORDER BY created_at", array_merge( array( MD_Concours_Participants::etable() ), $ids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $in ne contient que des %d.
		$friends = $wpdb->get_results( $wpdb->prepare( "SELECT referred_by, first_name, last_name FROM %i WHERE referred_by IN ($in) ORDER BY id", array_merge( array( MD_Concours_Participants::table() ), $ids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		$mine    = array();
		foreach ( $entries as $e ) {
			$mine[ (int) $e->participant_id ][ $e->action_id ] = $e;
		}
		$fr = array();
		foreach ( $friends as $f ) {
			$fr[ (int) $f->referred_by ][] = trim( $f->first_name . ' ' . mb_substr( $f->last_name, 0, 1 ) . ( $f->last_name ? '.' : '' ) );
		}
		$actions = MD_Concours_Contest::actions( $contest );
		$out     = array();
		foreach ( $rows as $r ) {
			$pid  = (int) $r->id;
			$done = isset( $mine[ $pid ] ) ? $mine[ $pid ] : array();
			$li   = array();
			$sum  = array();
			$when = function ( $e ) {
				return MD_Concours_I18n::short_datetime( strtotime( $e->created_at . ' UTC' ) );
			};
			$pts  = function ( $n ) {
				return '<span class="mdc-pts">+' . (int) $n . '</span>';
			};
			if ( isset( $done['_base'] ) ) {
				$li[] = '<li class="is-done">✓ ' . esc_html__( 'Sign-up', 'md-concours' ) . ' ' . $pts( $done['_base']->points ) . ' <small>' . esc_html( $when( $done['_base'] ) ) . '</small></li>';
			}
			$days = array();
			foreach ( $done as $aid => $e ) {
				if ( 0 === strpos( $aid, '_day:' ) ) {
					$days[] = wp_date( _x( 'M j', 'short day format', 'md-concours' ), strtotime( substr( $aid, 5 ) . ' 12:00:00' ) );
				}
			}
			if ( $days ) {
				/* translators: 1: number of boxes, 2: list of days. */
				$li[]  = '<li class="is-done">✓ ' . esc_html( sprintf( _n( '%1$d box opened: %2$s', '%1$d boxes opened: %2$s', count( $days ), 'md-concours' ), count( $days ), implode( ', ', $days ) ) ) . '</li>';
				$sum[] = '🎄 ' . count( $days );
			}
			foreach ( $actions as $a ) {
				$kind = MD_Concours_Actions::kind( $a['type'] );
				if ( 'refer' === $kind ) {
					$names = isset( $fr[ $pid ] ) ? $fr[ $pid ] : array();
					$n     = 0;
					foreach ( $done as $aid => $e ) {
						if ( 0 === strpos( $aid, 'refer:' ) ) {
							$n += (int) $e->points;
						}
					}
					if ( $names ) {
						/* translators: %s: list of friends. */
						$li[]  = '<li class="is-done">✓ ' . esc_html( $a['title'] ) . ' ' . ( $n ? $pts( $n ) : '' ) . ' <small>' . esc_html( sprintf( __( 'friends: %s', 'md-concours' ), implode( ', ', $names ) ) ) . '</small></li>';
						$sum[] = $a['title'] . ' (' . count( $names ) . ')';
					} else {
						$li[] = '<li class="is-todo">– ' . esc_html( $a['title'] ) . '</li>';
					}
					continue;
				}
				if ( ! isset( $done[ $a['id'] ] ) ) {
					$li[] = '<li class="is-todo">– ' . esc_html( $a['title'] ) . ( ! empty( $a['mandatory'] ) ? ' <span class="mdc-tag">' . esc_html__( 'required', 'md-concours' ) . '</span>' : '' ) . '</li>';
					continue;
				}
				$e      = $done[ $a['id'] ];
				$detail = '';
				if ( 'question' === $kind && '' !== (string) $e->value ) {
					$detail = '<blockquote>' . esc_html( $e->value ) . '</blockquote>';
				} elseif ( 'poll' === $kind ) {
					$opts = MD_Concours_Actions::options( $a );
					$txt  = array();
					foreach ( (array) json_decode( $e->value, true ) as $i ) {
						if ( isset( $opts[ $i ] ) ) {
							$txt[] = $opts[ $i ];
						}
					}
					$detail = $txt ? ' <em>« ' . esc_html( implode( ' | ', $txt ) ) . ' »</em>' : '';
				}
				$li[]  = '<li class="is-done">✓ ' . esc_html( $a['title'] ) . ' ' . $pts( $e->points ) . ' <small>' . esc_html( $when( $e ) ) . '</small>' . $detail . '</li>';
				$sum[] = $a['title'];
			}
			$meta = array();
			if ( $r->source_url ) {
				$meta[] = esc_html__( 'Signed up from:', 'md-concours' ) . ' <a href="' . esc_url( $r->source_url ) . '" target="_blank" rel="noopener">' . esc_html( wp_parse_url( $r->source_url, PHP_URL_PATH ) ? wp_parse_url( $r->source_url, PHP_URL_PATH ) : $r->source_url ) . '</a>';
			}
			if ( $r->referred_by ) {
				$ref = MD_Concours_Participants::get( $r->referred_by );
				if ( $ref ) {
					$meta[] = esc_html__( 'Invited by:', 'md-concours' ) . ' ' . esc_html( trim( $ref->first_name . ' ' . $ref->last_name ) );
				}
			}
			$out[ $pid ] = array(
				'items'   => '<ul class="mdc-did">' . implode( '', $li ) . '</ul>' . ( $meta ? '<p class="mdc-did-meta">' . implode( ' · ', $meta ) . '</p>' : '' ),
				/* translators: %s: list of actions done. */
				'summary' => $sum ? sprintf( __( 'Done: %s', 'md-concours' ), implode( ', ', $sum ) ) : __( 'No bonus action yet', 'md-concours' ),
			);
		}
		return $out;
	}

	/* --------------------------------------------------- Actions admin-post */

	private static function back( $contest, $msg, $extra = array() ) {
		wp_safe_redirect( self::page_url( $contest, array_merge( array( 'mdc_msg' => $msg ), $extra ) ) );
		exit;
	}

	/** Vérifie le jeton et les droits, et renvoie [ concours, participant, tirage ] pour les liens d'action. */
	private static function round_request( $action ) {
		$contest = isset( $_REQUEST['contest'] ) ? absint( $_REQUEST['contest'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'mdc_' . $action . '_' . $contest );
		if ( ! self::can_edit( $contest ) ) {
			wp_die( esc_html__( 'Access denied.', 'md-concours' ) );
		}
		$round  = isset( $_REQUEST['round'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['round'] ) ) : 'main';
		$rounds = MD_Concours_Contest::rounds( $contest );
		if ( ! isset( $rounds[ $round ] ) ) {
			self::back( $contest, 'badround' );
		}
		$pid = isset( $_REQUEST['pid'] ) ? absint( $_REQUEST['pid'] ) : 0;
		return array( $contest, $pid, $round );
	}

	/** Tire un participant au hasard (pondéré par ses participations) et le propose, sans le valider. */
	public static function handle_draw() {
		list( $contest, , $round ) = self::round_request( 'draw' );
		$s       = MD_Concours_Contest::settings( $contest );
		$winners = MD_Concours_Contest::winners( $contest );
		foreach ( $winners as $w ) {
			if ( $w['round'] === $round && 'pending' === $w['status'] ) {
				self::back( $contest, 'pending' );
			}
		}
		$pool = self::draw_pool( $contest, $s, $round, $winners );
		if ( ! $pool ) {
			self::back( $contest, 'empty' );
		}
		$total  = array_sum( $pool );
		$ticket = random_int( 1, $total );
		foreach ( $pool as $pid => $pts ) {
			$ticket -= $pts;
			if ( $ticket <= 0 ) {
				$winners[] = array(
					'pid'    => $pid,
					'round'  => $round,
					'at'     => time(),
					'status' => 'pending',
					'pts'    => $pts,
					'total'  => $total,
				);
				break;
			}
		}
		self::save_winners( $contest, $winners );
		self::back( $contest, 'proposed' );
	}

	public static function handle_accept() {
		list( $contest, $pid, $round ) = self::round_request( 'accept' );
		$winners = MD_Concours_Contest::winners( $contest );
		$found   = false;
		foreach ( $winners as $i => $w ) {
			if ( (int) $w['pid'] === $pid && $w['round'] === $round && 'pending' === $w['status'] ) {
				$winners[ $i ]['status'] = 'accepted';
				$winners[ $i ]['at']     = time();
				$found                   = true;
			}
		}
		if ( ! $found ) {
			self::back( $contest, 'badround' );
		}
		self::save_winners( $contest, $winners );
		do_action( 'md_concours_winner_accepted', $contest, $pid, $round );
		do_action( 'md_concours_winners_drawn', $contest, $round, MD_Concours_Contest::accepted_winners( $contest ) );
		self::back( $contest, 'accepted' );
	}

	/** Refuser une proposition ou retirer un gagnant : il ne sera plus proposé pour ce tirage. */
	private static function drop( $action, $msg ) {
		list( $contest, $pid, $round ) = self::round_request( $action );
		$winners = array_filter(
			MD_Concours_Contest::winners( $contest ),
			function ( $w ) use ( $pid, $round ) {
				return ! ( (int) $w['pid'] === $pid && $w['round'] === $round );
			}
		);
		self::save_winners( $contest, $winners );
		self::exclude( $contest, $pid, $round );
		self::back( $contest, $msg );
	}

	public static function handle_refuse() {
		self::drop( 'refuse', 'refused' );
	}

	public static function handle_unwin() {
		self::drop( 'unwin', 'unwin' );
	}

	/** Gagnant choisi par l'organisateur : validé directement. */
	public static function handle_pick() {
		list( $contest, , $round ) = self::round_request( 'pick' );
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- jeton vérifié dans round_request().
		$p     = $email ? MD_Concours_Participants::by_email( $contest, $email ) : null;
		if ( ! $p ) {
			self::back( $contest, 'notfound' );
		}
		$winners = MD_Concours_Contest::winners( $contest );
		foreach ( $winners as $i => $w ) {
			if ( (int) $w['pid'] === (int) $p->id && $w['round'] === $round ) {
				if ( 'accepted' === $w['status'] ) {
					self::back( $contest, 'already' );
				}
				unset( $winners[ $i ] ); // Il était proposé : on le valide comme choix manuel.
			}
		}
		$winners[] = array(
			'pid'    => (int) $p->id,
			'round'  => $round,
			'at'     => time(),
			'status' => 'accepted',
			'manual' => 1,
		);
		self::save_winners( $contest, $winners );

		$excluded = get_post_meta( $contest, '_mdc_excluded', true );
		if ( is_array( $excluded ) ) {
			$excluded = array_values(
				array_filter(
					$excluded,
					function ( $x ) use ( $p, $round ) {
						return ! ( (int) $x['pid'] === (int) $p->id && $x['round'] === $round );
					}
				)
			);
			update_post_meta( $contest, '_mdc_excluded', $excluded );
		}
		do_action( 'md_concours_winner_accepted', $contest, (int) $p->id, $round );
		do_action( 'md_concours_winners_drawn', $contest, $round, MD_Concours_Contest::accepted_winners( $contest ) );
		$pool = MD_Concours_Participants::pool( $contest, $round );
		self::back( $contest, isset( $pool[ (int) $p->id ] ) ? 'picked' : 'picked_ineligible' );
	}

	public static function handle_reset_winners() {
		$contest = isset( $_GET['contest'] ) ? absint( $_GET['contest'] ) : 0;
		check_admin_referer( 'mdc_reset_' . $contest );
		if ( ! self::can_edit( $contest ) ) {
			wp_die( esc_html__( 'Access denied.', 'md-concours' ) );
		}
		delete_post_meta( $contest, '_mdc_winners' );
		delete_post_meta( $contest, '_mdc_excluded' );
		self::back( $contest, 'reset' );
	}

	public static function handle_delete_participant() {
		$contest = isset( $_GET['contest'] ) ? absint( $_GET['contest'] ) : 0;
		check_admin_referer( 'mdc_del_' . $contest );
		if ( ! self::can_edit( $contest ) ) {
			wp_die( esc_html__( 'Access denied.', 'md-concours' ) );
		}
		$p = MD_Concours_Participants::get( isset( $_GET['pid'] ) ? absint( $_GET['pid'] ) : 0 );
		if ( $p && (int) $p->contest_id === $contest ) {
			MD_Concours_Participants::delete( $p->id );
		}
		self::back( $contest, 'deleted' );
	}

	private static function csv_cell( $v ) {
		$v = (string) $v;
		// Évite l'injection de formules dans Excel.
		return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) ) ? "'" . $v : $v;
	}

	public static function handle_export() {
		$contest = isset( $_GET['contest'] ) ? absint( $_GET['contest'] ) : 0;
		check_admin_referer( 'mdc_export_' . $contest );
		if ( ! self::can_edit( $contest ) ) {
			wp_die( esc_html__( 'Access denied.', 'md-concours' ) );
		}
		global $wpdb;
		$actions = MD_Concours_Contest::actions( $contest );
		$days    = MD_Concours_Contest::is_calendar( $contest ) ? MD_Concours_Contest::calendar_days( $contest ) : array();
		$pool    = MD_Concours_Contest::is_calendar( $contest ) ? array() : MD_Concours_Participants::pool( $contest, 'main' );
		$win     = array();
		foreach ( MD_Concours_Contest::winners( $contest ) as $w ) {
			$label                    = 'main' !== $w['round'] ? $w['round'] : __( 'yes', 'md-concours' );
			$win[ (int) $w['pid'] ][] = 'pending' === $w['status'] ? $label . ' ' . __( '(suggested, not accepted)', 'md-concours' ) : $label;
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( _x( 'giveaway', 'export file name', 'md-concours' ) ) . '-' . $contest . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		$head = array( 'ID', __( 'First name', 'md-concours' ), __( 'Last name', 'md-concours' ), __( 'E-mail', 'md-concours' ), __( 'Entries', 'md-concours' ), __( 'Guessed country', 'md-concours' ), __( 'E-mail confirmed', 'md-concours' ), __( 'Newsletter', 'md-concours' ), __( 'Eligible', 'md-concours' ), __( 'Winner', 'md-concours' ), __( 'Referred by (ID)', 'md-concours' ), __( 'Friends referred', 'md-concours' ), __( 'Signed up', 'md-concours' ) );
		$yes  = __( 'yes', 'md-concours' );
		$no   = __( 'no', 'md-concours' );
		foreach ( $days as $d ) {
			/* translators: %d: day number. */
			$head[] = sprintf( __( 'Day %d', 'md-concours' ), $d['n'] );
		}
		foreach ( $actions as $a ) {
			$head[] = $a['title'];
		}
		fputcsv( $out, $head, ';' );

		$offset = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE contest_id = %d ORDER BY id LIMIT 500 OFFSET %d', MD_Concours_Participants::table(), $contest, $offset ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
			if ( ! $rows ) {
				break;
			}
			$ids     = array_map( 'intval', wp_list_pluck( $rows, 'id' ) );
			$in      = implode( ',', array_fill( 0, count( $ids ), '%d' ) ); // Un %d par participant.
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $in ne contient que des %d.
			$entries = $wpdb->get_results( $wpdb->prepare( "SELECT participant_id, action_id, points, value FROM %i WHERE participant_id IN ($in)", array_merge( array( MD_Concours_Participants::etable() ), $ids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
			$by      = array();
			foreach ( $entries as $e ) {
				$by[ $e->participant_id ][ $e->action_id ] = $e;
			}
			foreach ( $rows as $r ) {
				$mine    = isset( $by[ $r->id ] ) ? $by[ $r->id ] : array();
				$pts     = 0;
				$friends = 0;
				foreach ( $mine as $aid => $e ) {
					$pts += (int) $e->points;
					if ( 0 === strpos( $aid, 'refer:' ) ) {
						++$friends;
					}
				}
				$eligible = $days ? ( MD_Concours_Participants::is_eligible( $contest, $r ) ? $yes : $no ) : ( isset( $pool[ (int) $r->id ] ) ? $yes : $no );
				$country  = $r->country ? MD_Concours_Geo::name( $r->country ) . ( false === MD_Concours_Geo::in_zone( $contest, $r->country ) ? ' ' . __( '(outside area)', 'md-concours' ) : '' ) : '';
				$line     = array( $r->id, $r->first_name, $r->last_name, $r->email, $pts, $country, $r->confirmed ? $yes : $no, $r->newsletter ? $yes : $no, $eligible, isset( $win[ (int) $r->id ] ) ? implode( ', ', $win[ (int) $r->id ] ) : '', $r->referred_by ? $r->referred_by : '', $friends, MD_Concours_I18n::short_datetime( strtotime( $r->created_at . ' UTC' ) ) );
				foreach ( $days as $d ) {
					$line[] = isset( $mine[ '_day:' . $d['date'] ] ) ? $yes : '';
				}
				foreach ( $actions as $a ) {
					if ( ! isset( $mine[ $a['id'] ] ) ) {
						$line[] = '';
						continue;
					}
					$kind = MD_Concours_Actions::kind( $a['type'] );
					$v    = $mine[ $a['id'] ]->value;
					if ( 'poll' === $kind ) {
						$opts = MD_Concours_Actions::options( $a );
						$txt  = array();
						foreach ( (array) json_decode( $v, true ) as $i ) {
							if ( isset( $opts[ $i ] ) ) {
								$txt[] = $opts[ $i ];
							}
						}
						$line[] = implode( ' | ', $txt );
					} elseif ( 'question' === $kind ) {
						$line[] = $v;
					} else {
						$line[] = $yes;
					}
				}
				fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), $line ), ';' );
			}
			$offset += 500;
		} while ( count( $rows ) === 500 );

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	public static function handle_test_newsletter() {
		check_admin_referer( 'mdc_test_newsletter' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'md-concours' ) );
		}
		$provider = isset( $_GET['provider'] ) ? sanitize_key( $_GET['provider'] ) : 'brevo';
		$lists    = MD_Concours_Newsletter::lists( $provider, true );
		$args     = array(
			'post_type'    => MD_CONCOURS_CPT,
			'page'         => 'mdc-settings',
			'mdc_test'     => $provider,
			'mdc_test_ok'  => $lists ? 1 : 0,
			'mdc_test_n'   => count( $lists ),
		);
		wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ) );
		exit;
	}

	public static function handle_geo_download() {
		check_admin_referer( 'mdc_geo_download' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'md-concours' ) );
		}
		if ( ! empty( $_GET['delete'] ) ) {
			MD_Concours_Geo::delete_db();
			$msg = 'geo_deleted';
		} else {
			$msg = true === MD_Concours_Geo::download() ? 'geo_ok' : 'geo_error';
		}
		wp_safe_redirect( add_query_arg( array( 'post_type' => MD_CONCOURS_CPT, 'page' => 'mdc-settings', 'mdc_msg' => $msg ), admin_url( 'edit.php' ) ) . '#mdc-geo-settings' );
		exit;
	}

	/** Réglages : source de géolocalisation et base locale des pays. */
	private static function geo_settings() {
		$info = MD_Concours_Geo::db_info();
		$link = wp_nonce_url( admin_url( 'admin-post.php?action=mdc_geo_download' ), 'mdc_geo_download' );
		echo '<h2 id="mdc-geo-settings">' . esc_html__( 'Geolocation (giveaways restricted to certain countries)', 'md-concours' ) . '</h2>';
		echo '<table class="form-table"><tr><th>' . esc_html__( 'Source used', 'md-concours' ) . '</th><td>';
		$src = MD_Concours_Geo::source_label();
		if ( 'Cloudflare' === $src ) {
			echo '<p><strong>Cloudflare</strong>: ' . esc_html__( 'your site runs through Cloudflare, which gives the country of each visitor. Nothing else to do.', 'md-concours' ) . '</p>';
		} elseif ( $src && ! $info['ok'] ) {
			echo '<p><strong>' . esc_html( ucfirst( $src ) ) . '</strong>: ' . esc_html__( 'your server gives the country of each visitor.', 'md-concours' ) . '</p>';
		} elseif ( $info['ok'] ) {
			/* translators: 1: database version (YYYY-MM), 2: update date. */
			echo '<p><strong>' . esc_html__( 'Local DB-IP database', 'md-concours' ) . '</strong>, ' . esc_html( sprintf( __( 'version %1$s, updated on %2$s. It updates itself every month.', 'md-concours' ), $info['date'], wp_date( get_option( 'date_format' ), $info['updated'] ) ) ) . '</p>';
		} else {
			echo '<p class="mdc-warn">' . esc_html__( 'No source yet: the participants’ country will remain unknown and no warning will be shown.', 'md-concours' ) . '</p>';
		}
		$ip = MD_Concours_Fraud::ip();
		$me = MD_Concours_Geo::country();
		/* translators: %s: IP address. */
		echo '<p class="description">' . esc_html__( 'Your current connection:', 'md-concours' ) . ' ' . ( $me ? esc_html( MD_Concours_Geo::name( $me ) ) : esc_html__( 'unknown country', 'md-concours' ) ) . ( $ip && ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ? ' ' . esc_html( sprintf( __( '(local or private IP address: %s)', 'md-concours' ), $ip ) ) : '' ) . '.</p>';
		echo '</td></tr><tr><th>' . esc_html__( 'Country database', 'md-concours' ) . '</th><td>';
		if ( $info['ok'] ) {
			echo '<p><a class="button" href="' . esc_url( $link ) . '">' . esc_html__( 'Update now', 'md-concours' ) . '</a> <a class="button-link mdc-danger" href="' . esc_url( add_query_arg( 'delete', 1, $link ) ) . '">' . esc_html__( 'Delete the database', 'md-concours' ) . '</a></p>';
		} else {
			echo '<p><a class="button button-primary" href="' . esc_url( $link ) . '">' . esc_html__( 'Download the country database', 'md-concours' ) . '</a></p>';
		}
		if ( $info['error'] ) {
			echo '<p class="mdc-warn">' . esc_html__( 'Last error:', 'md-concours' ) . ' ' . esc_html( $info['error'] ) . '</p>';
		}
		/* translators: 1: DB-IP link, 2: folder. */
		echo '<p class="description">' . sprintf( esc_html__( 'Free “IP to Country Lite” database by %1$s (CC BY 4.0 licence), a few megabytes, stored in %2$s. Lookups happen on your server: visitors’ IP addresses are sent to no one. Not needed if your site runs through Cloudflare, except for connections that bypass it.', 'md-concours' ), '<a href="https://db-ip.com" target="_blank" rel="noopener">DB-IP.com</a>', '<code>wp-content/uploads/md-concours/</code>' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</td></tr></table>';
	}

	public static function notices() {
		$screen = get_current_screen();
		if ( ! $screen || MD_CONCOURS_CPT !== $screen->post_type || empty( $_GET['mdc_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$msg  = sanitize_key( $_GET['mdc_msg'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$n    = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$text = array(
			'proposed'          => __( 'A participant has been drawn: accept or refuse them.', 'md-concours' ),
			'pending'           => __( 'A suggestion is already waiting for your decision for this draw.', 'md-concours' ),
			'empty'             => __( 'No more eligible participants to suggest for this draw.', 'md-concours' ),
			'accepted'          => __( 'Winner accepted.', 'md-concours' ),
			'refused'           => __( 'Suggestion refused. You can suggest another winner.', 'md-concours' ),
			'picked'            => __( 'Winner chosen and accepted.', 'md-concours' ),
			'picked_ineligible' => __( 'Winner chosen and accepted. Warning: this participant did not meet all the draw conditions (required actions, confirmed e-mail or box of the day).', 'md-concours' ),
			'notfound'          => __( 'No participant in this giveaway with this e-mail address.', 'md-concours' ),
			'already'           => __( 'This participant is already a winner of this draw.', 'md-concours' ),
			'unwin'             => __( 'Winner removed. You can run a new draw.', 'md-concours' ),
			'reset'             => __( 'All winners have been cleared.', 'md-concours' ),
			'deleted'           => __( 'Participant deleted.', 'md-concours' ),
			'badround'          => __( 'Unknown draw.', 'md-concours' ),
			'geo_ok'            => __( 'Country database downloaded.', 'md-concours' ),
			'geo_error'         => __( 'Downloading the country database failed (details in the Geolocation section).', 'md-concours' ),
			'geo_deleted'       => __( 'Country database deleted.', 'md-concours' ),
		);
		if ( isset( $text[ $msg ] ) ) {
			$type = in_array( $msg, array( 'badround', 'pending', 'empty', 'notfound', 'already', 'picked_ineligible', 'geo_error' ), true ) ? 'warning' : ( 'proposed' === $msg ? 'info' : 'success' );
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $text[ $msg ] ) . '</p></div>';
		}
	}

	/* ------------------------------------------------------------ Réglages */

	public static function register_settings() {
		register_setting(
			'mdc_settings',
			MD_Concours_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'MD_Concours_Settings', 'sanitize' ),
			)
		);
	}

	/** Saved key shown as dots and its last 5 characters, never in full. */
	private static function mask_key( $key ) {
		$key = (string) $key;
		return str_repeat( '•', 8 ) . ( strlen( $key ) > 12 ? substr( $key, -5 ) : '' );
	}

	public static function handle_clear_log() {
		check_admin_referer( 'mdc_clear_log' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Access denied.', 'md-concours' ) );
		}
		delete_option( 'mdc_newsletter_log' );
		wp_safe_redirect( add_query_arg( array( 'post_type' => MD_CONCOURS_CPT, 'page' => 'mdc-settings' ), admin_url( 'edit.php' ) ) );
		exit;
	}

	private static function key_field( $provider, $label, $help ) {
		$const   = MD_Concours_Newsletter::key_constant( $provider );
		$saved   = MD_Concours_Settings::get( $provider . '_key' );
		$name    = MD_Concours_Settings::OPTION . '[' . $provider . '_key]';
		echo '<tr><th><label for="mdc-' . esc_attr( $provider ) . '-key">' . esc_html( $label ) . '</label></th><td>';
		if ( $const ) {
			/* translators: 1: wp-config.php, 2: constant name. */
			echo '<p>' . sprintf( esc_html__( 'Key defined in %1$s (%2$s).', 'md-concours' ), '<code>wp-config.php</code>', '<code>' . esc_html( $const ) . '</code>' ) . ' <code class="mdc-key-mask">' . esc_html( self::mask_key( constant( $const ) ) ) . '</code></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			if ( $saved ) {
				/* translators: %s: masked key, e.g. ••••••••abcde. */
				echo '<p class="mdc-key-saved">✓ ' . sprintf( esc_html__( 'Key saved: %s', 'md-concours' ), '<code class="mdc-key-mask">' . esc_html( self::mask_key( $saved ) ) . '</code>' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '<input type="password" autocomplete="new-password" id="mdc-' . esc_attr( $provider ) . '-key" name="' . esc_attr( $name ) . '" value="" class="regular-text" placeholder="' . ( $saved ? esc_attr__( 'Paste a new key to replace it', 'md-concours' ) : '' ) . '">';
			if ( $saved ) {
				echo ' <label><input type="checkbox" name="' . esc_attr( MD_Concours_Settings::OPTION . '[' . $provider . '_key_clear]' ) . '" value="1"> ' . esc_html__( 'Clear the key', 'md-concours' ) . '</label>';
			}
		}
		echo '<p class="description">' . wp_kses_post( $help ) . '</p>';
		if ( MD_Concours_Newsletter::is_configured( $provider ) ) {
			$test = wp_nonce_url( admin_url( 'admin-post.php?action=mdc_test_newsletter&provider=' . $provider ), 'mdc_test_newsletter' );
			echo '<p><a class="button" href="' . esc_url( $test ) . '">' . esc_html__( 'Test the connection', 'md-concours' ) . '</a></p>';
		}
		echo '</td></tr>';
	}

	public static function page_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = MD_Concours_Settings::all();
		$o = MD_Concours_Settings::OPTION;
		echo '<div class="wrap mdc-admin"><h1>' . esc_html__( 'General giveaway settings', 'md-concours' ) . '</h1>';

		if ( isset( $_GET['mdc_test'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$prov  = sanitize_key( $_GET['mdc_test'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$ok    = ! empty( $_GET['mdc_test_ok'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$label = isset( MD_Concours_Newsletter::providers()[ $prov ] ) ? MD_Concours_Newsletter::providers()[ $prov ] : $prov;
			if ( $ok ) {
				/* translators: 1: service name, 2: number of lists. */
				echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Connected to %1$s: %2$d list(s) found.', 'md-concours' ), $label, ( isset( $_GET['mdc_test_n'] ) ? absint( $_GET['mdc_test_n'] ) : 0 ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			} else {
				/* translators: %s: service name. */
				echo '<div class="notice notice-error"><p>' . esc_html( sprintf( __( 'Cannot connect to %s, or no lists. See the log at the bottom of the page.', 'md-concours' ), $label ) ) . '</p></div>';
			}
		}

		echo '<form method="post" action="options.php">';
		settings_fields( 'mdc_settings' );
		?>
		<h2><?php esc_html_e( 'Appearance', 'md-concours' ); ?></h2>
		<table class="form-table">
			<tr><th><label for="mdc-accent"><?php esc_html_e( 'Main color', 'md-concours' ); ?></label></th>
			<td><input type="color" id="mdc-accent" name="<?php echo esc_attr( $o ); ?>[accent_color]" value="<?php echo esc_attr( $s['accent_color'] ); ?>">
			<p class="description"><?php esc_html_e( 'Buttons and highlighted elements of the widget. Everything else uses the theme’s font and colors.', 'md-concours' ); ?></p></td></tr>
		</table>

		<h2><?php esc_html_e( 'Organizer', 'md-concours' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Used in the rules, with the tags {organizer}, {address}, {company_id} and {contact_email}.', 'md-concours' ); ?></p>
		<table class="form-table">
			<tr><th><label for="mdc-org-name"><?php esc_html_e( 'Name', 'md-concours' ); ?></label></th>
			<td><input type="text" id="mdc-org-name" name="<?php echo esc_attr( $o ); ?>[org_name]" value="<?php echo esc_attr( $s['org_name'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></td></tr>
			<tr><th><label for="mdc-org-id"><?php esc_html_e( 'Legal status and company number', 'md-concours' ); ?></label></th>
			<td><input type="text" id="mdc-org-id" name="<?php echo esc_attr( $o ); ?>[org_id]" value="<?php echo esc_attr( $s['org_id'] ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'Ltd, company number …', 'md-concours' ); ?>">
			<p class="description"><?php esc_html_e( 'For an individual or a non-profit, enter for example “non-profit association”, or leave the sentence to adapt in the rules.', 'md-concours' ); ?></p></td></tr>
			<tr><th><label for="mdc-org-address"><?php esc_html_e( 'Address', 'md-concours' ); ?></label></th>
			<td><input type="text" id="mdc-org-address" name="<?php echo esc_attr( $o ); ?>[org_address]" value="<?php echo esc_attr( $s['org_address'] ); ?>" class="large-text"></td></tr>
			<tr><th><label for="mdc-org-email"><?php esc_html_e( 'Contact e-mail', 'md-concours' ); ?></label></th>
			<td><input type="email" id="mdc-org-email" name="<?php echo esc_attr( $o ); ?>[org_email]" value="<?php echo esc_attr( $s['org_email'] ); ?>" class="regular-text">
			<p class="description"><?php esc_html_e( 'For complaints and personal data requests.', 'md-concours' ); ?></p></td></tr>
		</table>

		<h2><?php esc_html_e( 'Winners', 'md-concours' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Used in the rules, with the tags {reply_delay} and {politeness} (already included in the rules template). Changes apply at once to every giveaway whose rules use these tags.', 'md-concours' ); ?></p>
		<table class="form-table">
			<tr><th><label for="mdc-reply-delay"><?php esc_html_e( 'Time to reply', 'md-concours' ); ?></label></th>
			<td><input type="number" min="1" max="365" id="mdc-reply-delay" name="<?php echo esc_attr( $o ); ?>[reply_delay]" value="<?php echo esc_attr( $s['reply_delay'] ); ?>" class="small-text">
				<select name="<?php echo esc_attr( $o ); ?>[reply_unit]" aria-label="<?php esc_attr_e( 'Unit', 'md-concours' ); ?>">
					<option value="days" <?php selected( $s['reply_unit'], 'days' ); ?>><?php esc_html_e( 'days', 'md-concours' ); ?></option>
					<option value="hours" <?php selected( $s['reply_unit'], 'hours' ); ?>><?php esc_html_e( 'hours', 'md-concours' ); ?></option>
				</select>
			<p class="description"><?php esc_html_e( 'Time the winner has to reply to the e-mail announcing their win and give their postal address. After that, another participant is drawn. A few days is common; avoid less than 48 hours, as many people do not check their e-mail every day.', 'md-concours' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Politeness clause', 'md-concours' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[politeness]" value="1" <?php checked( $s['politeness'] ); ?>> <?php esc_html_e( 'Require a hello and a thank you in the winner’s reply', 'md-concours' ); ?></label>
			<p class="description"><?php esc_html_e( 'Some participants enter dozens of giveaways a day and reply with nothing but their address, sometimes copied and pasted. With this option, the rules state that the winner’s reply must include a greeting and a word of thanks, otherwise the prize goes to another participant. It rewards those who are genuinely happy to win, and reminds everyone that a giveaway takes time (and often money) to organize. The criterion is simple and easy to check: there is a hello and a thank you, or there is not. You do not have to judge the tone.', 'md-concours' ); ?></p>
			<p class="description"><?php esc_html_e( 'Tip: in your e-mail to the winner, add a link to the rules and ask them to reply “as set out in the rules”.', 'md-concours' ); ?></p></td></tr>
		</table>

		<h2>Brevo</h2>
		<table class="form-table">
			<?php self::key_field( 'brevo', __( 'API key', 'md-concours' ), esc_html__( 'Brevo → Settings → SMTP & API → API keys. You can also define it in wp-config.php:', 'md-concours' ) . ' <code>define( \'MD_CONCOURS_BREVO_API_KEY\', \'…\' );</code>' ); ?>
			<tr><th><?php esc_html_e( 'Attributes', 'md-concours' ); ?></th><td>
				<label><?php esc_html_e( 'First name', 'md-concours' ); ?> <input type="text" name="<?php echo esc_attr( $o ); ?>[brevo_attr_first]" value="<?php echo esc_attr( $s['brevo_attr_first'] ); ?>" class="small-text mdc-attr"></label>
				<label><?php esc_html_e( 'Last name', 'md-concours' ); ?> <input type="text" name="<?php echo esc_attr( $o ); ?>[brevo_attr_last]" value="<?php echo esc_attr( $s['brevo_attr_last'] ); ?>" class="small-text mdc-attr"></label>
				<p class="description"><?php esc_html_e( 'Names of the contact attributes in Brevo (FIRSTNAME / LASTNAME, or PRENOM / NOM on a French account). Empty = not sent.', 'md-concours' ); ?></p>
			</td></tr>
			<tr><th><label for="mdc-doi"><?php esc_html_e( 'Double opt-in template', 'md-concours' ); ?></label></th>
			<td><input type="number" min="0" id="mdc-doi" name="<?php echo esc_attr( $o ); ?>[brevo_doi_template]" value="<?php echo esc_attr( $s['brevo_doi_template'] ); ?>" class="small-text">
			<p class="description"><?php /* translators: %s: Brevo link tag. */ printf( esc_html__( 'ID of the Brevo template used by default when a newsletter action uses double opt-in. The template must contain the %s link.', 'md-concours' ), '<code>{{ doubleoptin }}</code>' ); ?></p></td></tr>
		</table>

		<h2>Mailchimp</h2>
		<table class="form-table">
			<?php self::key_field( 'mailchimp', __( 'API key', 'md-concours' ), esc_html__( 'Mailchimp → Profile → Extras → API keys. The key ends with the data center (-us21…). Or in wp-config.php:', 'md-concours' ) . ' <code>define( \'MD_CONCOURS_MAILCHIMP_API_KEY\', \'…\' );</code>' ); ?>
			<tr><th><?php esc_html_e( 'Merge fields', 'md-concours' ); ?></th><td>
				<label><?php esc_html_e( 'First name', 'md-concours' ); ?> <input type="text" name="<?php echo esc_attr( $o ); ?>[mailchimp_attr_first]" value="<?php echo esc_attr( $s['mailchimp_attr_first'] ); ?>" class="small-text mdc-attr"></label>
				<label><?php esc_html_e( 'Last name', 'md-concours' ); ?> <input type="text" name="<?php echo esc_attr( $o ); ?>[mailchimp_attr_last]" value="<?php echo esc_attr( $s['mailchimp_attr_last'] ); ?>" class="small-text mdc-attr"></label>
				<p class="description"><?php esc_html_e( 'FNAME / LNAME by default. With double opt-in, Mailchimp sends the audience’s confirmation e-mail.', 'md-concours' ); ?></p>
			</td></tr>
		</table>

		<h2><?php esc_html_e( 'Anti-cheating', 'md-concours' ); ?></h2>
		<table class="form-table">
			<tr><th><label for="mdc-ip"><?php esc_html_e( 'Sign-ups per connection', 'md-concours' ); ?></label></th>
			<td><input type="number" min="0" id="mdc-ip" name="<?php echo esc_attr( $o ); ?>[ip_limit]" value="<?php echo esc_attr( $s['ip_limit'] ); ?>" class="small-text"> <?php esc_html_e( 'per hour and per giveaway (0 = no limit)', 'md-concours' ); ?>
			<p class="description"><?php esc_html_e( 'IP addresses are never stored in clear text.', 'md-concours' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Disposable e-mails', 'md-concours' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[block_disposable]" value="1" <?php checked( $s['block_disposable'] ); ?>> <?php esc_html_e( 'Refuse temporary addresses (Yopmail, Mailinator, 10 Minute Mail…)', 'md-concours' ); ?></label></td></tr>
		</table>

		<h2><?php esc_html_e( 'Personal data', 'md-concours' ); ?></h2>
		<table class="form-table">
			<tr><th><label for="mdc-ret"><?php esc_html_e( 'Retention', 'md-concours' ); ?></label></th>
			<td><input type="number" min="0" id="mdc-ret" name="<?php echo esc_attr( $o ); ?>[retention_months]" value="<?php echo esc_attr( $s['retention_months'] ); ?>" class="small-text"> <?php esc_html_e( 'months after the end of the giveaway (0 = keep)', 'md-concours' ); ?>
			<p class="description"><?php esc_html_e( 'Participants are then deleted automatically. Newsletter subscribers stay in Brevo or Mailchimp.', 'md-concours' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Uninstall', 'md-concours' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $o ); ?>[delete_on_uninstall]" value="1" <?php checked( $s['delete_on_uninstall'] ); ?>> <?php esc_html_e( 'Delete giveaways, participants and settings when the plugin is deleted', 'md-concours' ); ?></label></td></tr>
		</table>
		<?php
		submit_button();
		echo '</form>';

		self::geo_settings();

		$log = get_option( 'mdc_newsletter_log', array() );
		if ( $log ) {
			echo '<h2>' . esc_html__( 'Newsletter error log', 'md-concours' ) . '</h2><table class="widefat striped"><tbody>';
			foreach ( $log as $l ) {
				echo '<tr><td>' . esc_html( MD_Concours_I18n::short_datetime( $l['t'] ) ) . '</td><td>' . esc_html( $l['p'] ) . '</td><td>' . esc_html( $l['m'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
			$clear = wp_nonce_url( admin_url( 'admin-post.php?action=mdc_clear_log' ), 'mdc_clear_log' );
			echo '<p><a class="button" href="' . esc_url( $clear ) . '">' . esc_html__( 'Clear the log', 'md-concours' ) . '</a></p>';
		}
		echo '</div>';
	}
}
