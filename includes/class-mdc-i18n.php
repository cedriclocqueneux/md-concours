<?php
defined( 'ABSPATH' ) || exit;

/**
 * Translations.
 *
 * Source strings are in English; the French translation ships in languages/.
 * Any French locale (fr_BE, fr_CA, fr_CH…) falls back to fr_FR when it has no file of its own.
 * Other languages: add md-concours-{locale}.mo to wp-content/languages/plugins/ (Loco Translate, Poedit…).
 *
 * Visitors' requests (widget, e-mails) use the language of the page showing the contest,
 * which keeps multilingual sites (Polylang, WPML, TranslatePress) consistent.
 */
class MD_Concours_I18n {

	const DOMAIN = 'md-concours';

	public static function init() {
		add_filter( 'plugin_locale', array( __CLASS__, 'fallback' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'load' ), 1 );
	}

	public static function load() {
		load_plugin_textdomain( self::DOMAIN, false, dirname( plugin_basename( MD_CONCOURS_FILE ) ) . '/languages' );
	}

	/** fr_BE, fr_CA… use the bundled fr_FR file unless a dedicated file exists. */
	public static function fallback( $locale, $domain ) {
		if ( self::DOMAIN !== $domain || 'fr_FR' === $locale || 0 !== strpos( (string) $locale, 'fr_' ) ) {
			return $locale;
		}
		$own = array(
			MD_CONCOURS_DIR . 'languages/' . self::DOMAIN . '-' . $locale . '.mo',
			WP_LANG_DIR . '/plugins/' . self::DOMAIN . '-' . $locale . '.mo',
		);
		foreach ( $own as $file ) {
			if ( file_exists( $file ) ) {
				return $locale;
			}
		}
		return 'fr_FR';
	}

	/** Locale of the current page, sent with the widget's requests. */
	public static function locale() {
		return determine_locale();
	}

	/** BCP 47 tag for JavaScript (fr_FR → fr-FR). */
	public static function js_locale() {
		return str_replace( '_', '-', self::locale() );
	}

	/**
	 * Switches to the locale sent by the widget, if it is installed on the site.
	 *
	 * @param string $locale Locale such as fr_FR.
	 */
	public static function switch_to( $locale ) {
		$locale = (string) $locale;
		if ( '' === $locale || ! preg_match( '/^[a-z]{2,3}(_[A-Z]{2})?(_[a-z0-9]+)?$/', $locale ) || determine_locale() === $locale ) {
			return;
		}
		if ( 'en_US' !== $locale && ! in_array( $locale, get_available_languages(), true ) ) {
			return;
		}
		switch_to_locale( $locale );
	}

	/** Short date and time for admin tables. */
	public static function short_datetime( $ts ) {
		/* translators: PHP date format for short dates with time in admin tables. */
		return wp_date( _x( 'Y-m-d H:i', 'short date and time format', 'md-concours' ), $ts );
	}

	/** Long date and time, from the site settings (Settings → General). */
	public static function long_datetime( $ts ) {
		/* translators: 1: date, 2: time. */
		return sprintf( __( '%1$s at %2$s', 'md-concours' ), wp_date( get_option( 'date_format' ), $ts ), wp_date( get_option( 'time_format' ), $ts ) );
	}
}
