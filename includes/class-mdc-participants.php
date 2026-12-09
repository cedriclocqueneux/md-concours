<?php
defined( 'ABSPATH' ) || exit;

/**
 * Accès aux tables participants / participations.
 *
 * Identifiants de participation (action_id) réservés :
 *  - _base          : inscription (mode classique)
 *  - _day:AAAA-MM-JJ : case du calendrier ouverte ce jour-là
 *  - refer:<id>      : participation gagnée grâce à l'ami <id>
 * Les autres sont les identifiants des actions bonus (a + 8 caractères).
 */
class MD_Concours_Participants {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'mdc_participants';
	}

	public static function etable() {
		global $wpdb;
		return $wpdb->prefix . 'mdc_entries';
	}

	public static function normalize_email( $email ) {
		$email = strtolower( trim( (string) $email ) );
		$parts = explode( '@', $email );
		if ( 2 !== count( $parts ) ) {
			return $email;
		}
		list( $local, $domain ) = $parts;
		$local = preg_replace( '/\+.*$/', '', $local );
		if ( in_array( $domain, array( 'gmail.com', 'googlemail.com' ), true ) ) {
			$local  = str_replace( '.', '', $local );
			$domain = 'gmail.com';
		}
		return $local . '@' . $domain;
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function by_token( $contest_id, $token ) {
		if ( ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{40}$/', $token ) ) {
			return null;
		}
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE token = %s AND contest_id = %d', self::table(), $token, $contest_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function by_email( $contest_id, $email ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE contest_id = %d AND email_norm = %s', self::table(), $contest_id, self::normalize_email( $email ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function by_ref( $contest_id, $code ) {
		if ( ! is_string( $code ) || ! preg_match( '/^[a-z0-9]{4,12}$/', $code ) ) {
			return null;
		}
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE contest_id = %d AND ref_code = %s', self::table(), $contest_id, $code ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function create( $contest_id, array $d ) {
		global $wpdb;
		$ref = '';
		for ( $i = 0; $i < 5; $i++ ) {
			$ref = strtolower( wp_generate_password( 7, false ) );
			if ( ! self::by_ref( $contest_id, $ref ) ) {
				break;
			}
		}
		$prev = $wpdb->suppress_errors( true );
		$ok   = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- table de l'extension.
			self::table(),
			array(
				'contest_id'  => $contest_id,
				'first_name'  => mb_substr( $d['first_name'], 0, 100 ),
				'last_name'   => mb_substr( $d['last_name'], 0, 100 ),
				'email'       => strtolower( $d['email'] ),
				'email_norm'  => self::normalize_email( $d['email'] ),
				'token'       => bin2hex( random_bytes( 20 ) ),
				'ref_code'    => $ref,
				'referred_by' => (int) $d['referred_by'],
				'ip_hash'     => $d['ip_hash'],
				'country'     => isset( $d['country'] ) ? substr( (string) $d['country'], 0, 2 ) : '',
				'source_url'  => substr( $d['source_url'], 0, 255 ),
				'confirmed'   => (int) $d['confirmed'],
				'newsletter'  => 0,
				'created_at'  => current_time( 'mysql', true ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%d', '%s' )
		);
		$wpdb->suppress_errors( $prev );
		if ( ! $ok ) {
			return null;
		}
		self::flush( $contest_id );
		return self::get( $wpdb->insert_id );
	}

	/** Ajoute une participation ; renvoie false si elle existait déjà. */
	public static function add_entry( $p, $action_id, $points, $value = null ) {
		global $wpdb;
		$r = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- table de l'extension.
			$wpdb->prepare(
				'INSERT IGNORE INTO %i (contest_id, participant_id, action_id, points, value, created_at) VALUES (%d, %d, %s, %d, %s, %s)',
				self::etable(),
				$p->contest_id,
				$p->id,
				$action_id,
				$points,
				null === $value ? '' : $value,
				current_time( 'mysql', true )
			)
		);
		self::flush( $p->contest_id );
		return $r > 0;
	}

	public static function has_entry( $pid, $action_id ) {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE participant_id = %d AND action_id = %s', self::etable(), $pid, $action_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function entries( $pid ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT action_id, points, value, created_at FROM %i WHERE participant_id = %d', self::etable(), $pid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function points( $pid ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(points),0) FROM %i WHERE participant_id = %d', self::etable(), $pid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function referral_count( $pid ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE participant_id = %d AND action_id LIKE %s', self::etable(), $pid, $wpdb->esc_like( 'refer:' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function confirm( $pid ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'confirmed' => 1 ), array( 'id' => $pid ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function set_newsletter( $pid ) {
		global $wpdb;
		$wpdb->update( self::table(), array( 'newsletter' => 1 ), array( 'id' => $pid ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
	}

	public static function delete( $pid ) {
		global $wpdb;
		$p = self::get( $pid );
		if ( ! $p ) {
			return;
		}
		$wpdb->delete( self::etable(), array( 'participant_id' => $pid ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		$wpdb->delete( self::etable(), array( 'contest_id' => $p->contest_id, 'action_id' => 'refer:' . $pid ), array( '%d', '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		$wpdb->delete( self::table(), array( 'id' => $pid ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		self::flush( $p->contest_id );
	}

	public static function delete_contest( $contest_id ) {
		global $wpdb;
		$wpdb->delete( self::etable(), array( 'contest_id' => $contest_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		$wpdb->delete( self::table(), array( 'contest_id' => $contest_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		self::flush( $contest_id );
	}

	public static function flush( $contest_id ) {
		delete_transient( 'mdc_tot_' . $contest_id );
	}

	/** Nombre de participants et de participations (mis en cache une minute). */
	public static function totals( $contest_id ) {
		$key = 'mdc_tot_' . $contest_id;
		$t   = get_transient( $key );
		if ( is_array( $t ) ) {
			return $t;
		}
		global $wpdb;
		$t = array(
			'participants' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE contest_id = %d', self::table(), $contest_id ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- mis en cache par un transient juste après.
			'entries'      => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(points),0) FROM %i WHERE contest_id = %d', self::etable(), $contest_id ) ), // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- mis en cache par un transient juste après.
		);
		set_transient( $key, $t, MINUTE_IN_SECONDS );
		return $t;
	}

	/**
	 * Participants éligibles à une manche de tirage, avec leur nombre de chances.
	 *  - classique : toutes les participations comptent.
	 *  - calendrier, manche AAAA-MM-JJ : il faut avoir ouvert la case de ce jour ;
	 *    chances = case du jour + actions bonus et parrainages.
	 *
	 * @return int[] pid => nombre de chances
	 */
	public static function pool( $contest_id, $round = 'main' ) {
		global $wpdb;
		$s     = MD_Concours_Contest::settings( $contest_id );
		$mand  = MD_Concours_Contest::mandatory_ids( $contest_id );
		$need  = count( $mand );
		$in    = $need ? implode( ',', array_fill( 0, $need, '%s' ) ) : "''";
		$conf  = $s['require_confirm'] ? ' AND p.confirmed = 1' : '';
		$args  = $mand;

		if ( 'main' === $round ) {
			$select = 'SUM(e.points) AS pts, 1 AS has_round';
		} else {
			$day    = '_day:' . $round;
			$select = "SUM(CASE WHEN e.action_id = %s OR LEFT(e.action_id,1) <> '_' THEN e.points ELSE 0 END) AS pts, SUM(e.action_id = %s) AS has_round";
			$args   = array_merge( array( $day, $day ), $mand );
		}
		$args[] = self::etable();
		$args[] = self::table();
		$args[] = $contest_id;

		// La requête n'assemble que des marqueurs (%s, %d, %i) et des fragments fixes.
		$sql  = 'SELECT e.participant_id AS pid, ' . $select . ', SUM(e.action_id IN (' . $in . ')) AS mand'
			. ' FROM %i e INNER JOIN %i p ON p.id = e.participant_id'
			. ' WHERE e.contest_id = %d' . $conf . ' GROUP BY e.participant_id';
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$pool = array();
		foreach ( $rows as $r ) {
			if ( (int) $r->has_round > 0 && (int) $r->mand >= $need && (int) $r->pts > 0 ) {
				$pool[ (int) $r->pid ] = (int) $r->pts;
			}
		}
		return $pool;
	}

	/** Le participant remplit-il les conditions (e-mail confirmé, actions obligatoires) ? */
	public static function is_eligible( $contest_id, $p ) {
		$s = MD_Concours_Contest::settings( $contest_id );
		if ( $s['require_confirm'] && ! $p->confirmed ) {
			return false;
		}
		$mand = MD_Concours_Contest::mandatory_ids( $contest_id );
		if ( ! $mand ) {
			return true;
		}
		// Actions faites par le participant, comparées aux actions obligatoires.
		$done = wp_list_pluck( self::entries( $p->id ), 'action_id' );
		return ! array_diff( $mand, $done );
	}

	/** Liste paginée pour l'admin. */
	public static function query( $contest_id, $search = '', $limit = 50, $offset = 0 ) {
		global $wpdb;
		$where = 'p.contest_id = %d';
		$args  = array( $contest_id );
		if ( '' !== $search ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= ' AND (p.email LIKE %s OR p.first_name LIKE %s OR p.last_name LIKE %s)';
			$args   = array_merge( $args, array( $like, $like, $like ) );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $where ne contient que des marqueurs.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i p WHERE $where", array_merge( array( self::table() ), $args ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $where ne contient que des marqueurs.
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT p.*, (SELECT COALESCE(SUM(e.points),0) FROM %i e WHERE e.participant_id = p.id) AS pts FROM %i p WHERE $where ORDER BY p.id DESC LIMIT %d OFFSET %d", array_merge( array( self::etable(), self::table() ), $args, array( $limit, $offset ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tables de l'extension.
		return array( $rows, $total );
	}
}
