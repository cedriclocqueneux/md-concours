<?php
defined( 'ABSPATH' ) || exit;

/**
 * Reprise des anciens concours RafflePress.
 *
 * Un concours MD Concours peut « remplacer » un concours RafflePress (réglage dans l'encadré Intégration) :
 * le code court [rafflepress id="…"] et le bloc rafflepress/giveaway-selector affichent alors
 * le concours MD Concours, que RafflePress soit encore actif ou non. Aucun article n'est modifié.
 * Sans correspondance et une fois RafflePress désactivé, l'ancien code court n'affiche plus rien.
 */
class MD_Concours_RafflePress {

	const META  = '_mdc_rp_id';
	const BLOCK = 'rafflepress/giveaway-selector';

	private static $map = array();

	public static function init() {
		add_filter( 'pre_do_shortcode_tag', array( __CLASS__, 'shortcode' ), 10, 3 );
		add_filter( 'pre_render_block', array( __CLASS__, 'block' ), 10, 2 );
		add_action( 'init', array( __CLASS__, 'compat' ), 99 );
	}

	/** Concours RafflePress présents dans la base (vide si RafflePress n'a jamais été installé). */
	public static function giveaways() {
		global $wpdb;
		$table = $wpdb->prefix . 'rafflepress_giveaways';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return array();
		}
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name, ends FROM %i WHERE deleted_at IS NULL ORDER BY id DESC', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$out  = array();
		foreach ( (array) $rows as $r ) {
			/* translators: %s: end date. */
			$out[ (int) $r->id ] = $r->name . ( $r->ends ? ' ' . sprintf( __( '(ends %s)', 'md-concours' ), mysql2date( _x( 'Y-m-d', 'short date format', 'md-concours' ), $r->ends ) ) : '' );
		}
		return $out;
	}

	/** Concours MD Concours qui remplace le concours RafflePress $rp_id, ou 0. */
	public static function contest_for( $rp_id ) {
		$rp_id = (int) $rp_id;
		if ( $rp_id <= 0 ) {
			return 0;
		}
		if ( ! isset( self::$map[ $rp_id ] ) ) {
			$ids                  = get_posts(
				array(
					'post_type'        => MD_CONCOURS_CPT,
					'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'meta_key'         => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'       => (string) $rp_id, // phpcs:ignore WordPress.DB.SlowDBQuery
					'numberposts'      => 1,
					'fields'           => 'ids',
					'orderby'          => 'ID',
					'order'            => 'DESC',
				)
			);
			self::$map[ $rp_id ] = $ids ? (int) $ids[0] : 0;
		}
		return self::$map[ $rp_id ];
	}

	/** Enregistre la correspondance ; un concours RafflePress ne peut être repris que par un seul concours. */
	public static function set( $contest_id, $rp_id ) {
		$rp_id = (int) $rp_id;
		if ( $rp_id > 0 ) {
			foreach ( get_posts( array( 'post_type' => MD_CONCOURS_CPT, 'post_status' => 'any', 'meta_key' => self::META, 'meta_value' => (string) $rp_id, 'numberposts' => -1, 'fields' => 'ids' ) ) as $other ) { // phpcs:ignore WordPress.DB.SlowDBQuery
				if ( (int) $other !== (int) $contest_id ) {
					delete_post_meta( $other, self::META );
				}
			}
			update_post_meta( $contest_id, self::META, $rp_id );
		} else {
			delete_post_meta( $contest_id, self::META );
		}
		self::$map = array();
	}

	/**
	 * Concours à afficher à la place : publié, ou en brouillon pour ceux qui peuvent le modifier (aperçu).
	 * Tant que le concours de remplacement n'est pas publié, les visiteurs voient toujours RafflePress.
	 */
	public static function shown_for( $rp_id ) {
		$cid = self::contest_for( $rp_id );
		if ( ! $cid ) {
			return 0;
		}
		return ( 'publish' === get_post_status( $cid ) || current_user_can( 'edit_post', $cid ) ) ? $cid : 0;
	}

	public static function shortcode( $return, $tag, $attr ) {
		if ( 'rafflepress' !== $tag || false !== $return ) {
			return $return;
		}
		$cid = self::shown_for( is_array( $attr ) && isset( $attr['id'] ) ? $attr['id'] : 0 );
		return $cid ? MD_Concours_Front::shortcode( array( 'id' => $cid ) ) : $return;
	}

	public static function block( $pre, $block ) {
		if ( null !== $pre || empty( $block['blockName'] ) || self::BLOCK !== $block['blockName'] ) {
			return $pre;
		}
		$rp  = isset( $block['attrs']['giveawayId'] ) ? $block['attrs']['giveawayId'] : 0;
		$cid = self::shown_for( $rp );
		if ( $cid ) {
			return MD_Concours_Front::shortcode( array( 'id' => $cid ) );
		}
		// RafflePress désactivé : le bloc n'est plus déclaré, on n'affiche rien.
		return WP_Block_Type_Registry::get_instance()->is_registered( self::BLOCK ) ? $pre : '';
	}

	/** Sans RafflePress, ses codes courts non repris n'apparaissent pas en texte brut dans les articles. */
	public static function compat() {
		if ( ! shortcode_exists( 'rafflepress' ) && apply_filters( 'md_concours_rafflepress_compat', true ) ) {
			add_shortcode( 'rafflepress', '__return_empty_string' );
		}
	}

	/** Le contenu affiche-t-il un ancien concours RafflePress repris ? (chargement des CSS/JS dans l'en-tête) */
	public static function content_has_contest( $content ) {
		if ( false === strpos( (string) $content, 'rafflepress' ) ) {
			return false;
		}
		preg_match_all( '/\[rafflepress[^\]]*\bid=["\']?(\d+)|"giveawayId":"?(\d+)/', $content, $m, PREG_SET_ORDER );
		foreach ( $m as $hit ) {
			$id = ! empty( $hit[1] ) ? $hit[1] : ( isset( $hit[2] ) ? $hit[2] : 0 );
			if ( self::shown_for( $id ) ) {
				return true;
			}
		}
		return false;
	}
}
