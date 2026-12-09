<?php
defined( 'ABSPATH' ) || exit;

/**
 * Affichage public : code court [md_concours id="…"].
 * Les fichiers CSS/JS ne sont chargés que sur les pages qui contiennent un concours.
 */
class MD_Concours_Front {

	public static function init() {
		add_shortcode( 'md_concours', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
	}

	public static function register_assets() {
		if ( wp_script_is( 'mdc-front', 'registered' ) ) {
			return;
		}
		wp_register_style( 'mdc-front', MD_CONCOURS_URL . 'assets/css/front.css', array(), MD_CONCOURS_VERSION );
		wp_register_script( 'mdc-front', MD_CONCOURS_URL . 'assets/js/front.js', array(), MD_CONCOURS_VERSION, true );
		wp_add_inline_script(
			'mdc-front',
			'window.MDC_FRONT = ' . wp_json_encode( array( 'api' => esc_url_raw( rest_url( MD_Concours_Rest::NS ) ) ) ) . ';',
			'before'
		);
	}

	public static function maybe_enqueue() {
		self::register_assets();
		if ( is_singular() ) {
			$post = get_post();
			if ( $post && ( has_shortcode( $post->post_content, 'md_concours' ) || MD_Concours_RafflePress::content_has_contest( $post->post_content ) ) ) {
				self::enqueue();
			}
		}
	}

	public static function enqueue() {
		self::register_assets();
		wp_enqueue_style( 'mdc-front' );
		wp_enqueue_script( 'mdc-front' );
	}

	public static function dates_label( $s ) {
		$fmt = array( 'MD_Concours_I18n', 'long_datetime' );
		if ( $s['start'] && $s['end'] ) {
			/* translators: 1: start date and time, 2: end date and time. */
			return sprintf( __( 'From %1$s to %2$s', 'md-concours' ), $fmt( $s['start'] ), $fmt( $s['end'] ) );
		}
		if ( $s['end'] ) {
			/* translators: %s: end date and time. */
			return sprintf( __( 'Until %s', 'md-concours' ), $fmt( $s['end'] ) );
		}
		if ( $s['start'] ) {
			/* translators: %s: start date and time. */
			return sprintf( __( 'Starting %s', 'md-concours' ), $fmt( $s['start'] ) );
		}
		return '';
	}

	/** Text of the 🎁 chip: the prize value, or for a calendar “8 prizes to win, one per day”. */
	public static function prize_label( $id, $s ) {
		if ( '' !== trim( (string) $s['prize_value'] ) ) {
			return $s['prize_value'];
		}
		if ( 'calendar' !== $s['mode'] ) {
			return '';
		}
		$n = count( MD_Concours_Contest::calendar_days( $id ) );
		/* translators: %d: number of days / prizes. */
		return $n ? sprintf( _n( '%d prize to win, one per day', '%d prizes to win, one per day', $n, 'md-concours' ), $n ) : '';
	}

	/** Plural forms for the widget: JavaScript picks one with Intl.PluralRules. */
	private static function plural( $noop ) {
		return array(
			'one'   => translate_nooped_plural( $noop, 1, 'md-concours' ),
			'other' => translate_nooped_plural( $noop, 2, 'md-concours' ),
		);
	}

	/** Texts of the widget, in the language of the page. %s / %d / %1$s are replaced by the script. */
	public static function strings() {
		return array(
			'error'          => __( 'Something went wrong. Please try again.', 'md-concours' ),
			'offline'        => __( 'Cannot connect. Check your Internet connection.', 'md-concours' ),
			/* translators: 1: days, 2: hours, 3: minutes (countdown). */
			'duration'       => __( '%1$s d %2$s h %3$s min', 'md-concours' ),
			/* translators: 1: days, 2: hours (short countdown on small screens). */
			'duration_short' => __( '%1$s d %2$s h', 'md-concours' ),
			'confirmed'      => __( 'Thank you, your e-mail address is confirmed!', 'md-concours' ),
			'welcome_back'   => __( 'Welcome back! Here are your entries.', 'md-concours' ),
			'rules'          => __( 'Contest rules', 'md-concours' ),
			'open_pdf'       => __( 'Open the PDF', 'md-concours' ),
			'close'          => __( 'Close', 'md-concours' ),
			'before_start'   => __( 'Until the start', 'md-concours' ),
			'time_left'      => __( 'Time left', 'md-concours' ),
			'open'           => __( 'Open', 'md-concours' ),
			'contest'        => __( 'Giveaway', 'md-concours' ),
			'ended'          => __( 'Ended', 'md-concours' ),
			'draft'          => __( 'This giveaway is not published yet: entries are disabled.', 'md-concours' ),
			'upcoming'       => __( 'The giveaway has not started yet. Come back soon!', 'md-concours' ),
			/* translators: %s: allowed countries. */
			'geo_title'      => __( '⚠️ Restricted giveaway: %s', 'md-concours' ),
			/* translators: %s: visitor's apparent country. */
			'geo_small'      => __( 'Your connection seems to come from this country: %s. If you do live in the giveaway area (VPN, travelling abroad…), you can enter as usual.', 'md-concours' ),
			'thanks_all'     => __( 'The giveaway is over. Thank you to all participants!', 'md-concours' ),
			/* translators: %s: first name. */
			'you_won'        => __( 'Congratulations %s, you are one of the winners! We will contact you by e-mail.', 'md-concours' ),
			/* translators: %s: number of entries, e.g. "3 entries". */
			'you_had'        => __( 'You had %s.', 'md-concours' ),
			'winners'        => __( 'The winners', 'md-concours' ),
			'winner'         => __( 'The winner', 'md-concours' ),
			/* translators: %s: first name. */
			'hello_in'       => __( 'Hello %s, you are in!', 'md-concours' ),
			/* translators: %s: number of entries, e.g. "3 entries". */
			'you_have'       => __( 'You have %s.', 'md-concours' ),
			'more_cal'       => __( 'Come back every day to open the box of the day, and earn extra chances with the actions below.', 'md-concours' ),
			'more'           => __( 'Earn extra chances with the actions below.', 'md-concours' ),
			'need_confirm'   => __( 'Confirm your e-mail address with the link we just sent you: without confirmation, you cannot be drawn as a winner.', 'md-concours' ),
			'need_mandatory' => __( 'You still have required actions to complete to take part in the draw.', 'md-concours' ),
			'not_you'        => __( 'Not you?', 'md-concours' ),
			'switch'         => __( 'Change participant', 'md-concours' ),
			'enter'          => __( 'Enter', 'md-concours' ),
			'read_rules'     => __( 'Read the rules', 'md-concours' ),
			'intro_cal'      => __( 'Sign up to open the box of the day, then come back every day to try your luck.', 'md-concours' ),
			/* translators: %s: number of entries, e.g. "1 entry". */
			'intro'          => __( 'Sign up to get %s, then earn extra chances.', 'md-concours' ),
			'err_first'      => __( 'Enter your first name.', 'md-concours' ),
			'err_last'       => __( 'Enter your last name.', 'md-concours' ),
			'err_email'      => __( 'Invalid e-mail address.', 'md-concours' ),
			'err_consent'    => __( 'You must accept the rules to enter.', 'md-concours' ),
			'sending'        => __( 'Sending…', 'md-concours' ),
			'saved_confirm'  => __( 'Entry saved! Check your inbox to confirm it.', 'md-concours' ),
			'saved'          => __( 'Entry saved! Now earn extra chances.', 'md-concours' ),
			'first_name'     => __( 'First name', 'md-concours' ),
			'last_name'      => __( 'Last name', 'md-concours' ),
			'email'          => __( 'E-mail address', 'md-concours' ),
			'honeypot'       => __( 'Do not fill in', 'md-concours' ),
			'surprise'       => __( '🔒 Surprise', 'md-concours' ),
			'in_day'         => __( '✓ You are in', 'md-concours' ),
			'open_box'       => __( 'Open the box', 'md-concours' ),
			'box_opened'     => __( 'Box opened: you are in today’s draw!', 'md-concours' ),
			'signup_to_open' => __( 'Sign up to open', 'md-concours' ),
			'calendar'       => __( 'The calendar', 'md-concours' ),
			'today'          => __( 'Today', 'md-concours' ),
			/* translators: 1: boxes opened, 2: total boxes. */
			'opened_count'   => __( '%1$d / %2$d boxes opened', 'md-concours' ),
			'extra'          => __( 'Earn extra chances', 'md-concours' ),
			'extra_locked'   => __( 'Extra chances after signing up', 'md-concours' ),
			/* translators: %d: entries per referred friend. */
			'per_friend'     => __( '+%d / friend', 'md-concours' ),
			'required'       => __( 'Required', 'md-concours' ),
			/* translators: %s: number of entries, e.g. "+2 entries". */
			'thanks_points'  => __( '+%s: thank you!', 'md-concours' ),
			'validate'       => __( 'Confirm', 'md-concours' ),
			/* translators: %d: seconds left. */
			'validate_wait'  => __( 'Confirm (%d s)', 'md-concours' ),
			'hint_video'     => __( 'Play the video to be able to confirm.', 'md-concours' ),
			'hint_link'      => __( 'Open the link to be able to confirm.', 'md-concours' ),
			'watched'        => __( 'I watched the video', 'md-concours' ),
			'done'           => __( 'Done!', 'md-concours' ),
			/* translators: 1: giveaway title, 2: referral link. */
			'share_body'     => __( 'I entered the “%1$s” giveaway. Try your luck too: %2$s', 'md-concours' ),
			'copy'           => __( 'Copy the link', 'md-concours' ),
			'copied'         => __( 'Link copied ✓', 'md-concours' ),
			/* translators: 1: number of entries, e.g. "3 entries", 2: maximum number of friends. */
			'refer_text'     => __( 'Share your personal link: you earn %1$s for each friend who enters (up to %2$d friends).', 'md-concours' ),
			/* translators: %s: giveaway title. */
			'mail_subject'   => __( 'Giveaway: %s', 'md-concours' ),
			'by_email'       => __( 'Send by e-mail', 'md-concours' ),
			/* translators: 1: friends signed up, 2: maximum. */
			'friends'        => __( 'Friends signed up: %1$d / %2$d', 'md-concours' ),
			'too_short'      => __( 'Your answer is too short.', 'md-concours' ),
			'choose'         => __( 'Choose an answer.', 'md-concours' ),
			'tick_box'       => __( 'Tick the box to confirm your sign-up.', 'md-concours' ),
			/* translators: %s: number of entries. */
			'entries'        => self::plural( _n_noop( '%s entry', '%s entries', 'md-concours' ) ),
		);
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'md_concours' );
		$id   = (int) $atts['id'];
		$post = get_post( $id );
		if ( ! $post || MD_CONCOURS_CPT !== $post->post_type ) {
			/* translators: %d: contest ID. */
			return current_user_can( 'edit_posts' ) ? '<p><em>[md_concours] ' . esc_html( sprintf( __( 'giveaway not found (ID %d).', 'md-concours' ), $id ) ) . '</em></p>' : '';
		}
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $id ) ) {
			return '';
		}
		self::enqueue();

		$s       = MD_Concours_Contest::settings( $id );
		$actions = array_values( array_filter( array_map( array( 'MD_Concours_Actions', 'public_data' ), MD_Concours_Contest::actions( $id ) ) ) );
		$is_cal  = 'calendar' === $s['mode'];
		$cfg     = array(
			'id'           => $id,
			'title'        => get_the_title( $id ),
			'mode'         => $s['mode'],
			'share_url'    => $s['share_url'],
			'ask_lastname' => (int) $s['ask_lastname'],
			'consent'      => $s['consent_label'],
			'rules'        => MD_Concours_Rules::get( $id ),
			'base_points'  => (int) $s['base_points'],
			'actions'      => $actions,
			'brands'       => MD_Concours_Actions::brands(),
			'days'         => $is_cal ? MD_Concours_Contest::calendar_days( $id ) : array(),
			'locale'       => MD_Concours_I18n::locale(),
			'lang'         => MD_Concours_I18n::js_locale(),
			'i18n'         => self::strings(),
		);
		$cfg     = apply_filters( 'md_concours_front_config', $cfg, $id );
		$accent  = MD_Concours_Settings::get( 'accent_color' );

		ob_start();
		include MD_CONCOURS_DIR . 'templates/widget.php';
		return ob_get_clean();
	}
}
