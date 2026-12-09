<?php
defined( 'ABSPATH' ) || exit;

/**
 * Lecture de la configuration d'un concours.
 *
 * Deux modes :
 *  - classic  : une inscription, des actions bonus, un tirage au sort (manche « main »).
 *  - calendar : calendrier de l'Avent ; chaque jour entre le début et la fin est une case
 *               avec son lot, le participant ouvre la case du jour pour participer au tirage
 *               de ce jour (manche « AAAA-MM-JJ »).
 */
class MD_Concours_Contest {

	public static function defaults() {
		return array(
			'mode'            => 'classic',
			'start'           => 0,
			'end'             => 0,
			'winners_count'   => 1,
			'unique_winner'   => 1,
			'base_points'     => 1,
			'require_confirm' => 0,
			'ask_lastname'    => 1,
			'rules_mode'      => '',
			'rules_text'      => '',
			'rules_pdf'       => 0,
			'rules_url'       => '',
			'consent_label'   => __( 'I accept the giveaway rules.', 'md-concours' ),
			'prize_value'     => '',
			'day_prizes'      => '',
			'show_count'      => 1,
			'show_winners'    => 1,
			'share_url'       => '',
			'geo_limit'       => 0,
			'geo_countries'   => array(),
			'geo_message'     => '',
		);
	}

	public static function settings( $id ) {
		$s = get_post_meta( $id, '_mdc_settings', true );
		return wp_parse_args( is_array( $s ) ? $s : array(), self::defaults() );
	}

	public static function is_calendar( $id ) {
		return 'calendar' === self::settings( $id )['mode'];
	}

	public static function actions( $id ) {
		$a = get_post_meta( $id, '_mdc_actions', true );
		return is_array( $a ) ? $a : array();
	}

	public static function find_action( $id, $action_id ) {
		foreach ( self::actions( $id ) as $a ) {
			if ( $a['id'] === $action_id ) {
				return $a;
			}
		}
		return null;
	}

	public static function refer_action( $id ) {
		foreach ( self::actions( $id ) as $a ) {
			if ( 'refer' === MD_Concours_Actions::kind( $a['type'] ) ) {
				return $a;
			}
		}
		return null;
	}

	public static function mandatory_ids( $id ) {
		$ids = array();
		foreach ( self::actions( $id ) as $a ) {
			if ( ! empty( $a['mandatory'] ) ) {
				$ids[] = $a['id'];
			}
		}
		return $ids;
	}

	public static function exists( $id ) {
		$post = get_post( $id );
		return $post && MD_CONCOURS_CPT === $post->post_type;
	}

	public static function status( $id ) {
		$post = get_post( $id );
		if ( ! $post || MD_CONCOURS_CPT !== $post->post_type ) {
			return 'missing';
		}
		if ( 'publish' !== $post->post_status ) {
			return 'draft';
		}
		$s   = self::settings( $id );
		$now = time();
		if ( $s['start'] && $now < $s['start'] ) {
			return 'upcoming';
		}
		if ( $s['end'] && $now >= $s['end'] ) {
			return 'ended';
		}
		return 'running';
	}

	/** Date du jour (fuseau du site), format AAAA-MM-JJ. */
	public static function today() {
		return wp_date( 'Y-m-d' );
	}

	/**
	 * Cases du calendrier : un jour par date, du début à la fin (inclus).
	 * Les lots sont lus ligne par ligne dans « day_prizes ».
	 *
	 * @return array[] [ 'date' => 'AAAA-MM-JJ', 'n' => 1, 'prize' => '...' ]
	 */
	public static function calendar_days( $id ) {
		$s = self::settings( $id );
		if ( ! $s['start'] || ! $s['end'] || $s['end'] <= $s['start'] ) {
			return array();
		}
		$tz     = wp_timezone();
		$day    = ( new DateTimeImmutable( '@' . $s['start'] ) )->setTimezone( $tz )->setTime( 0, 0 );
		$last   = ( new DateTimeImmutable( '@' . ( $s['end'] - 1 ) ) )->setTimezone( $tz )->setTime( 0, 0 );
		$prizes = preg_split( '/\r\n|\r|\n/', (string) $s['day_prizes'] );
		$days   = array();
		$n      = 0;
		while ( $day <= $last && $n < 62 ) {
			$days[] = array(
				'date'  => $day->format( 'Y-m-d' ),
				'n'     => $n + 1,
				'prize' => isset( $prizes[ $n ] ) ? trim( $prizes[ $n ] ) : '',
			);
			$day = $day->modify( '+1 day' );
			++$n;
		}
		return $days;
	}

	public static function is_calendar_day( $id, $date ) {
		foreach ( self::calendar_days( $id ) as $d ) {
			if ( $d['date'] === $date ) {
				return true;
			}
		}
		return false;
	}

	/** Manches de tirage : « main » ou une par jour du calendrier. */
	public static function rounds( $id ) {
		if ( ! self::is_calendar( $id ) ) {
			return array( 'main' => __( 'Prize draw', 'md-concours' ) );
		}
		$out = array();
		foreach ( self::calendar_days( $id ) as $d ) {
			/* translators: 1: day number, 2: date. */
			$label             = sprintf( __( 'Day %1$d – %2$s', 'md-concours' ), $d['n'], wp_date( _x( 'F j', 'calendar day format', 'md-concours' ), strtotime( $d['date'] . ' 12:00:00' ) ) );
			$out[ $d['date'] ] = $d['prize'] ? $label . ' : ' . $d['prize'] : $label;
		}
		return $out;
	}

	/**
	 * Gagnants, acceptés ou seulement proposés par le tirage (en attente de validation).
	 *
	 * @return array[] [ 'pid' => int, 'round' => string, 'at' => int, 'status' => 'pending'|'accepted', 'manual' => 0|1 ]
	 */
	public static function winners( $id ) {
		$w   = get_post_meta( $id, '_mdc_winners', true );
		$out = array();
		foreach ( is_array( $w ) ? $w : array() as $row ) {
			$row['round']  = isset( $row['round'] ) ? $row['round'] : 'main';
			$row['status'] = isset( $row['status'] ) ? $row['status'] : 'accepted'; // Tirages de la 1.0.
			$out[]         = $row;
		}
		return $out;
	}

	/** Gagnants validés par l'organisateur : les seuls visibles côté public. */
	public static function accepted_winners( $id ) {
		return array_values(
			array_filter(
				self::winners( $id ),
				function ( $w ) {
					return 'accepted' === $w['status'];
				}
			)
		);
	}

	public static function is_winner( $id, $pid ) {
		foreach ( self::accepted_winners( $id ) as $w ) {
			if ( (int) $w['pid'] === (int) $pid ) {
				return true;
			}
		}
		return false;
	}

	/** Gagnants affichables publiquement : « Prénom N. », groupés par manche. */
	public static function public_winners( $id ) {
		$rounds = self::rounds( $id );
		$out    = array();
		foreach ( self::accepted_winners( $id ) as $w ) {
			$p = MD_Concours_Participants::get( $w['pid'] );
			if ( ! $p ) {
				continue;
			}
			$round = isset( $w['round'] ) ? $w['round'] : 'main';
			$name  = $p->first_name . ( $p->last_name ? ' ' . mb_strtoupper( mb_substr( $p->last_name, 0, 1 ) ) . '.' : '' );
			$out[] = array(
				'round' => $round,
				'label' => isset( $rounds[ $round ] ) ? $rounds[ $round ] : '',
				'name'  => $name,
			);
		}
		return $out;
	}
}
