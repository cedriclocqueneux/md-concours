<?php
defined( 'ABSPATH' ) || exit;

/**
 * Catalogue des actions bonus et nettoyage de leur configuration.
 *
 * Chaque type d'action appartient à une « famille » (kind) qui décide de son fonctionnement :
 *  - visit      : ouvrir un lien, puis valider après un délai
 *  - video      : regarder une vidéo YouTube intégrée pendant un temps minimum
 *  - share      : partager sur un réseau (avec le lien de parrainage du participant)
 *  - refer      : parrainage, validé automatiquement à chaque ami inscrit
 *  - question   : réponse libre
 *  - poll       : sondage à choix unique ou multiple
 *  - newsletter : inscription Brevo ou Mailchimp (jamais obligatoire, RGPD)
 */
class MD_Concours_Actions {

	private static function t( $label, $kind, $brand, $cta, $title ) {
		return compact( 'label', 'kind', 'brand', 'cta', 'title' );
	}

	public static function types() {
		return apply_filters(
			'md_concours_action_types',
			array(
				'fb_visit'         => self::t( __( 'Visit a Facebook page', 'md-concours' ), 'visit', 'facebook', __( 'Visit the page', 'md-concours' ), __( 'Visit our Facebook page', 'md-concours' ) ),
				'fb_like'          => self::t( __( 'Like a Facebook page', 'md-concours' ), 'visit', 'facebook', __( 'Open the page', 'md-concours' ), __( 'Like our Facebook page', 'md-concours' ) ),
				'fb_post'          => self::t( __( 'View a Facebook post', 'md-concours' ), 'visit', 'facebook', __( 'View the post', 'md-concours' ), __( 'Check out our Facebook post', 'md-concours' ) ),
				'fb_share'         => self::t( __( 'Share on Facebook', 'md-concours' ), 'share', 'facebook', __( 'Share on Facebook', 'md-concours' ), __( 'Share the giveaway on Facebook', 'md-concours' ) ),
				'x_follow'         => self::t( __( 'Follow us on X', 'md-concours' ), 'visit', 'x', __( 'Open our X account', 'md-concours' ), __( 'Follow us on X', 'md-concours' ) ),
				'x_tweet'          => self::t( __( 'Post a message on X', 'md-concours' ), 'share', 'x', __( 'Post on X', 'md-concours' ), __( 'Tell your followers about the giveaway on X', 'md-concours' ) ),
				'ig_visit'         => self::t( __( 'Visit our Instagram page', 'md-concours' ), 'visit', 'instagram', __( 'Open Instagram', 'md-concours' ), __( 'Visit our Instagram account', 'md-concours' ) ),
				'ig_post'          => self::t( __( 'View an Instagram post', 'md-concours' ), 'visit', 'instagram', __( 'View the post', 'md-concours' ), __( 'Check out our Instagram post', 'md-concours' ) ),
				'yt_visit'         => self::t( __( 'Visit our YouTube channel', 'md-concours' ), 'visit', 'youtube', __( 'Open the channel', 'md-concours' ), __( 'Visit our YouTube channel', 'md-concours' ) ),
				'yt_video'         => self::t( __( 'Watch a YouTube video', 'md-concours' ), 'video', 'youtube', __( 'Play the video', 'md-concours' ), __( 'Watch our video', 'md-concours' ) ),
				'tiktok_follow'    => self::t( __( 'Follow us on TikTok', 'md-concours' ), 'visit', 'tiktok', __( 'Open TikTok', 'md-concours' ), __( 'Follow us on TikTok', 'md-concours' ) ),
				'tiktok_video'     => self::t( __( 'Watch a TikTok video', 'md-concours' ), 'visit', 'tiktok', __( 'Watch the video', 'md-concours' ), __( 'Watch our TikTok video', 'md-concours' ) ),
				'pinterest_follow' => self::t( __( 'Follow us on Pinterest', 'md-concours' ), 'visit', 'pinterest', __( 'Open Pinterest', 'md-concours' ), __( 'Follow us on Pinterest', 'md-concours' ) ),
				'linkedin_follow'  => self::t( __( 'Follow us on LinkedIn', 'md-concours' ), 'visit', 'linkedin', __( 'Open LinkedIn', 'md-concours' ), __( 'Follow us on LinkedIn', 'md-concours' ) ),
				'linkedin_share'   => self::t( __( 'Share on LinkedIn', 'md-concours' ), 'share', 'linkedin', __( 'Share on LinkedIn', 'md-concours' ), __( 'Share the giveaway on LinkedIn', 'md-concours' ) ),
				'trustpilot'       => self::t( __( 'Leave a review on Trustpilot', 'md-concours' ), 'visit', 'trustpilot', __( 'Open Trustpilot', 'md-concours' ), __( 'Review us on Trustpilot', 'md-concours' ) ),
				'visit_page'       => self::t( __( 'Visit a page', 'md-concours' ), 'visit', 'web', __( 'Open the page', 'md-concours' ), __( 'Visit this page', 'md-concours' ) ),
				'refer'            => self::t( __( 'Invite a friend (referral)', 'md-concours' ), 'refer', 'friend', '', __( 'Invite your friends', 'md-concours' ) ),
				'question'         => self::t( __( 'Answer a question', 'md-concours' ), 'question', 'question', __( 'Submit my answer', 'md-concours' ), __( 'Answer the question', 'md-concours' ) ),
				'poll'             => self::t( __( 'Poll', 'md-concours' ), 'poll', 'poll', __( 'Submit', 'md-concours' ), __( 'Give us your opinion', 'md-concours' ) ),
				'newsletter'       => self::t( __( 'Newsletter sign-up (Brevo or Mailchimp)', 'md-concours' ), 'newsletter', 'newsletter', __( 'Sign me up', 'md-concours' ), __( 'Subscribe to our newsletter', 'md-concours' ) ),
			)
		);
	}

	/** Couleur et pictogramme texte de chaque marque. */
	public static function brands() {
		return apply_filters(
			'md_concours_brands',
			array(
				'facebook'   => array( '#1877f2', 'f' ),
				'x'          => array( '#000000', 'X' ),
				'instagram'  => array( '#d62976', 'IG' ),
				'youtube'    => array( '#ff0000', '▶' ),
				'tiktok'     => array( '#111111', '♪' ),
				'pinterest'  => array( '#e60023', 'P' ),
				'linkedin'   => array( '#0a66c2', 'in' ),
				'trustpilot' => array( '#00b67a', '★' ),
				'web'        => array( '#0e7490', '↗' ),
				'friend'     => array( '#16a34a', '+' ),
				'question'   => array( '#7c3aed', '?' ),
				'poll'       => array( '#0891b2', '%' ),
				'newsletter' => array( '#ea580c', '@' ),
			)
		);
	}

	public static function kind( $type ) {
		$types = self::types();
		return isset( $types[ $type ] ) ? $types[ $type ]['kind'] : '';
	}

	public static function default_consent() {
		return sprintf(
			/* translators: %s: site name. */
			__( 'I agree to receive the %s newsletter. I can unsubscribe at any time.', 'md-concours' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);
	}

	private static function int( $v, $min, $max ) {
		return max( $min, min( $max, (int) $v ) );
	}

	public static function new_id() {
		return 'a' . strtolower( wp_generate_password( 8, false ) );
	}

	/**
	 * Nettoie la liste d'actions envoyée par l'éditeur d'actions de l'admin.
	 */
	public static function sanitize_list( $raw ) {
		$types = self::types();
		$out   = array();
		$seen  = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( $raw as $a ) {
			if ( ! is_array( $a ) || empty( $a['type'] ) || ! isset( $types[ $a['type'] ] ) ) {
				continue;
			}
			$type = $a['type'];
			$kind = $types[ $type ]['kind'];
			$id   = ( isset( $a['id'] ) && preg_match( '/^a[a-z0-9]{4,16}$/', $a['id'] ) ) ? $a['id'] : self::new_id();
			while ( isset( $seen[ $id ] ) ) {
				$id = self::new_id();
			}
			$seen[ $id ] = true;

			$title = isset( $a['title'] ) ? sanitize_text_field( $a['title'] ) : '';
			$item  = array(
				'id'        => $id,
				'type'      => $type,
				'title'     => '' !== $title ? $title : $types[ $type ]['title'],
				'desc'      => isset( $a['desc'] ) ? sanitize_textarea_field( $a['desc'] ) : '',
				'points'    => self::int( isset( $a['points'] ) ? $a['points'] : 1, 1, 100 ),
				'mandatory' => ( in_array( $kind, array( 'refer', 'newsletter' ), true ) || empty( $a['mandatory'] ) ) ? 0 : 1,
			);

			switch ( $kind ) {
				case 'visit':
					$item['url']  = esc_url_raw( isset( $a['url'] ) ? $a['url'] : '' );
					$item['wait'] = self::int( isset( $a['wait'] ) ? $a['wait'] : 5, 0, 120 );
					break;
				case 'video':
					$item['url']  = esc_url_raw( isset( $a['url'] ) ? $a['url'] : '' );
					$item['wait'] = self::int( isset( $a['wait'] ) ? $a['wait'] : 30, 0, 900 );
					break;
				case 'share':
					$item['url']  = esc_url_raw( isset( $a['url'] ) ? $a['url'] : '' );
					$item['text'] = sanitize_textarea_field( isset( $a['text'] ) ? $a['text'] : '' );
					break;
				case 'refer':
					$item['max'] = self::int( isset( $a['max'] ) ? $a['max'] : 10, 1, 1000 );
					break;
				case 'question':
					$item['question'] = sanitize_textarea_field( isset( $a['question'] ) ? $a['question'] : '' );
					$item['min']      = self::int( isset( $a['min'] ) ? $a['min'] : 2, 1, 1000 );
					break;
				case 'poll':
					$lines            = preg_split( '/\r\n|\r|\n/', isset( $a['options'] ) ? (string) $a['options'] : '' );
					$lines            = array_values( array_filter( array_map( 'sanitize_text_field', $lines ), 'strlen' ) );
					$item['question'] = sanitize_textarea_field( isset( $a['question'] ) ? $a['question'] : '' );
					$item['options']  = implode( "\n", array_slice( $lines, 0, 20 ) );
					$item['multiple'] = empty( $a['multiple'] ) ? 0 : 1;
					break;
				case 'newsletter':
					$provider            = isset( $a['provider'] ) ? $a['provider'] : 'brevo';
					$item['provider']    = isset( MD_Concours_Newsletter::providers()[ $provider ] ) ? $provider : 'brevo';
					$item['list_id']     = preg_replace( '/[^A-Za-z0-9_-]/', '', isset( $a['list_id'] ) ? (string) $a['list_id'] : '' );
					$consent             = sanitize_textarea_field( isset( $a['consent'] ) ? $a['consent'] : '' );
					$item['consent']     = '' !== $consent ? $consent : self::default_consent();
					$item['doi']         = empty( $a['doi'] ) ? 0 : 1;
					$item['template_id'] = absint( isset( $a['template_id'] ) ? $a['template_id'] : 0 );
					$item['redirect']    = esc_url_raw( isset( $a['redirect'] ) ? $a['redirect'] : '' );
					break;
			}
			$out[] = $item;
		}
		return $out;
	}

	public static function options( $a ) {
		if ( empty( $a['options'] ) ) {
			return array();
		}
		return array_values( array_filter( explode( "\n", $a['options'] ), 'strlen' ) );
	}

	public static function youtube_id( $url ) {
		if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', (string) $url, $m ) ) {
			return $m[1];
		}
		return '';
	}

	/**
	 * Données d'une action envoyées au navigateur (rien de sensible : pas d'ID de liste).
	 */
	public static function public_data( $a ) {
		$types = self::types();
		if ( empty( $a['type'] ) || ! isset( $types[ $a['type'] ] ) ) {
			return null;
		}
		$t = $types[ $a['type'] ];
		$d = array(
			'id'        => $a['id'],
			'type'      => $a['type'],
			'kind'      => $t['kind'],
			'brand'     => $t['brand'],
			'title'     => $a['title'],
			'desc'      => $a['desc'],
			'points'    => (int) $a['points'],
			'mandatory' => (int) $a['mandatory'],
			'cta'       => $t['cta'],
		);
		switch ( $t['kind'] ) {
			case 'visit':
				$d['url']  = $a['url'];
				$d['wait'] = (int) $a['wait'];
				break;
			case 'video':
				$d['url']      = $a['url'];
				$d['video_id'] = self::youtube_id( $a['url'] );
				$d['wait']     = (int) $a['wait'];
				break;
			case 'share':
				$d['url']  = $a['url'];
				$d['text'] = $a['text'];
				break;
			case 'refer':
				$d['max'] = (int) $a['max'];
				break;
			case 'question':
				$d['question'] = $a['question'];
				$d['min']      = (int) $a['min'];
				break;
			case 'poll':
				$d['question'] = $a['question'];
				$d['options']  = self::options( $a );
				$d['multiple'] = (int) $a['multiple'];
				break;
			case 'newsletter':
				$d['consent'] = $a['consent'];
				break;
		}
		return $d;
	}
}
