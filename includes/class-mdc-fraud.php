<?php
defined( 'ABSPATH' ) || exit;

/**
 * Protections de base contre la triche.
 */
class MD_Concours_Fraud {

	public static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/**
		 * Derrière un proxy (Cloudflare…), renvoyer ici la vraie IP du visiteur.
		 * Exemple : add_filter( 'md_concours_client_ip', fn() => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '' );
		 */
		return (string) apply_filters( 'md_concours_client_ip', $ip );
	}

	/** L'IP n'est jamais stockée en clair. */
	public static function ip_hash() {
		$ip = self::ip();
		return $ip ? substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 ) : '';
	}

	public static function disposable_domains() {
		return apply_filters(
			'md_concours_disposable_domains',
			array(
				'yopmail.com', 'yopmail.fr', 'yopmail.net', 'jetable.org', 'mailinator.com', 'guerrillamail.com', 'guerrillamail.net',
				'guerrillamail.org', 'sharklasers.com', 'grr.la', '10minutemail.com', '10minutemail.net', 'temp-mail.org', 'tempmail.com',
				'tempmail.net', 'tempr.email', 'trashmail.com', 'trashmail.fr', 'trashmail.de', 'dispostable.com', 'maildrop.cc',
				'getnada.com', 'nada.email', 'mohmal.com', 'emailondeck.com', 'throwawaymail.com', 'fakeinbox.com', 'mailnesia.com',
				'mintemail.com', 'mytemp.email', 'spambox.us', 'spamgourmet.com', 'mailcatch.com', 'moakt.com', 'tempail.com',
				'burnermail.io', 'mail-temp.com', 'cool.fr.nf', 'jetable.fr.nf', 'nospam.ze.tc', 'nomail.xl.cx', 'mega.zik.dj',
				'speed.1s.fr', 'courriel.fr.nf', 'moncourrier.fr.nf', 'monemail.fr.nf', 'monmail.fr.nf', 'mailtemp.net', 'tmpmail.org',
				'tmpmail.net', 'discard.email', 'inboxkitten.com', 'emailfake.com', 'luxusmail.org', 'minuteinbox.com',
			)
		);
	}

	public static function is_disposable( $email ) {
		$domain = strtolower( substr( strrchr( (string) $email, '@' ), 1 ) );
		return $domain && in_array( $domain, self::disposable_domains(), true );
	}

	private static function rate_key( $contest_id ) {
		return 'mdc_rl_' . md5( $contest_id . '|' . self::ip_hash() );
	}

	/** Limite le nombre d'inscriptions par connexion et par heure. */
	public static function rate_ok( $contest_id ) {
		$max = (int) MD_Concours_Settings::get( 'ip_limit' );
		if ( $max <= 0 || '' === self::ip_hash() ) {
			return true;
		}
		return (int) get_transient( self::rate_key( $contest_id ) ) < $max;
	}

	public static function rate_hit( $contest_id ) {
		$key = self::rate_key( $contest_id );
		set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );
	}
}
