<?php
defined( 'ABSPATH' ) || exit;

/**
 * API publique utilisée par le widget.
 * Aucune dépendance aux cookies ni aux nonces : le widget fonctionne même
 * si la page est servie depuis un cache (WP Rocket, Varnish, Cloudflare…).
 * Le participant est identifié par un jeton aléatoire gardé dans son navigateur.
 */
class MD_Concours_Rest {

	const NS = 'md-concours/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		foreach ( array( 'state', 'enter', 'action', 'day' ) as $route ) {
			register_rest_route(
				self::NS,
				'/' . $route,
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'route_' . $route ),
					'permission_callback' => '__return_true',
				)
			);
		}
		register_rest_route(
			self::NS,
			'/link',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'route_link' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	private static function err( $message, $status = 400 ) {
		return new WP_Error( 'mdc_error', $message, array( 'status' => $status ) );
	}

	private static function out( $data ) {
		$r = rest_ensure_response( $data );
		$r->header( 'Cache-Control', 'no-store, private' );
		return $r;
	}

	private static function contest( WP_REST_Request $req ) {
		// Messages in the language of the page that shows the giveaway.
		MD_Concours_I18n::switch_to( (string) $req->get_param( 'locale' ) );
		$id = (int) $req->get_param( 'contest' );
		return MD_Concours_Contest::exists( $id ) ? $id : 0;
	}

	private static function closed_message( $status ) {
		if ( 'upcoming' === $status ) {
			return __( 'The giveaway has not started yet.', 'md-concours' );
		}
		if ( 'ended' === $status ) {
			return __( 'The giveaway is over.', 'md-concours' );
		}
		return __( 'This giveaway is not open.', 'md-concours' );
	}

	/* ------------------------------------------------------------------ État */

	public static function state( $id, $p ) {
		$s      = MD_Concours_Contest::settings( $id );
		$status = MD_Concours_Contest::status( $id );
		$out    = array(
			'status' => $status,
			'now'    => time(),
			'start'  => (int) $s['start'],
			'end'    => (int) $s['end'],
			'today'  => MD_Concours_Contest::today(),
			'me'     => null,
		);
		if ( $s['show_count'] ) {
			$out['totals'] = MD_Concours_Participants::totals( $id );
		}
		// Visiteur qui semble se connecter depuis un pays hors zone : simple avertissement.
		if ( 'ended' !== $status && MD_Concours_Geo::allowed( $id ) ) {
			$country = MD_Concours_Geo::country();
			if ( false === MD_Concours_Geo::in_zone( $id, $country ) ) {
				$out['geo'] = array(
					'country' => $country,
					'name'    => MD_Concours_Geo::name( $country ),
					'zone'    => MD_Concours_Geo::names( MD_Concours_Geo::allowed( $id ) ),
					'message' => MD_Concours_Geo::message( $id ),
				);
			}
		}
		if ( $s['show_winners'] && ( 'ended' === $status || MD_Concours_Contest::is_calendar( $id ) ) ) {
			$out['winners'] = MD_Concours_Contest::public_winners( $id );
		}
		if ( $p ) {
			$done = array();
			$days = array();
			foreach ( MD_Concours_Participants::entries( $p->id ) as $e ) {
				if ( 0 === strpos( $e->action_id, '_day:' ) ) {
					$days[] = substr( $e->action_id, 5 );
				} elseif ( 0 !== strpos( $e->action_id, 'refer:' ) ) {
					$done[ $e->action_id ] = true;
				}
			}
			$out['me'] = array(
				'first_name'   => $p->first_name,
				'points'       => MD_Concours_Participants::points( $p->id ),
				'done'         => (object) $done,
				'days'         => $days,
				'friends'      => MD_Concours_Participants::referral_count( $p->id ),
				'ref'          => $p->ref_code,
				'confirmed'    => (bool) $p->confirmed,
				'need_confirm' => $s['require_confirm'] && ! $p->confirmed,
				'eligible'     => MD_Concours_Participants::is_eligible( $id, $p ),
				'winner'       => MD_Concours_Contest::is_winner( $id, $p->id ),
			);
		}
		return $out;
	}

	public static function route_state( WP_REST_Request $req ) {
		$id = self::contest( $req );
		if ( ! $id ) {
			return self::err( __( 'Giveaway not found.', 'md-concours' ), 404 );
		}
		$p = MD_Concours_Participants::by_token( $id, (string) $req->get_param( 'token' ) );
		return self::out( self::state( $id, $p ) );
	}

	/* ----------------------------------------------------------- Inscription */

	public static function route_enter( WP_REST_Request $req ) {
		$id = self::contest( $req );
		if ( ! $id ) {
			return self::err( __( 'Giveaway not found.', 'md-concours' ), 404 );
		}
		$status = MD_Concours_Contest::status( $id );
		if ( 'running' !== $status ) {
			return self::err( self::closed_message( $status ), 403 );
		}
		// Champ piège invisible : seuls les robots le remplissent.
		if ( '' !== trim( (string) $req->get_param( 'website' ) ) ) {
			return self::err( __( 'Entry refused.', 'md-concours' ) );
		}
		if ( (int) $req->get_param( 'elapsed' ) < 2000 ) {
			return self::err( __( 'Please wait a few seconds before entering.', 'md-concours' ), 429 );
		}

		$s     = MD_Concours_Contest::settings( $id );
		$first = trim( sanitize_text_field( (string) $req->get_param( 'first_name' ) ) );
		$last  = trim( sanitize_text_field( (string) $req->get_param( 'last_name' ) ) );
		$email = sanitize_email( (string) $req->get_param( 'email' ) );

		if ( '' === $first ) {
			return self::err( __( 'Enter your first name.', 'md-concours' ) );
		}
		if ( $s['ask_lastname'] && '' === $last ) {
			return self::err( __( 'Enter your last name.', 'md-concours' ) );
		}
		if ( ! is_email( $email ) ) {
			return self::err( __( 'Invalid e-mail address.', 'md-concours' ) );
		}
		if ( ! $req->get_param( 'consent' ) ) {
			return self::err( __( 'You must accept the rules to enter.', 'md-concours' ) );
		}
		if ( MD_Concours_Settings::get( 'block_disposable' ) && MD_Concours_Fraud::is_disposable( $email ) ) {
			return self::err( __( 'Temporary e-mail addresses are not accepted.', 'md-concours' ) );
		}

		$existing = MD_Concours_Participants::by_email( $id, $email );
		if ( $existing ) {
			MD_Concours_Mail::send_link( $existing, $existing->confirmed ? 'resume' : 'confirm' );
			return self::out(
				array(
					'resume'  => true,
					'message' => __( 'You have already entered this giveaway. We just sent you an e-mail with a link to get back to your entries.', 'md-concours' ),
				)
			);
		}

		if ( ! MD_Concours_Fraud::rate_ok( $id ) ) {
			return self::err( __( 'Too many entries from this connection. Please try again later.', 'md-concours' ), 429 );
		}
		$check = apply_filters( 'md_concours_pre_enter', true, $id, $email, $req );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		$ref      = strtolower( preg_replace( '/[^a-z0-9]/i', '', (string) $req->get_param( 'ref' ) ) );
		$referrer = $ref ? MD_Concours_Participants::by_ref( $id, $ref ) : null;
		$source   = esc_url_raw( (string) $req->get_param( 'page_url' ) );
		if ( $source && '' === wp_validate_redirect( $source, '' ) ) {
			$source = '';
		}

		$p = MD_Concours_Participants::create(
			$id,
			array(
				'first_name'  => $first,
				'last_name'   => $last,
				'email'       => $email,
				'referred_by' => $referrer ? $referrer->id : 0,
				'ip_hash'     => MD_Concours_Fraud::ip_hash(),
				'country'     => MD_Concours_Geo::country(),
				'source_url'  => $source,
				'confirmed'   => $s['require_confirm'] ? 0 : 1,
			)
		);
		if ( ! $p ) {
			return self::err( __( 'Your entry could not be saved. Please try again.', 'md-concours' ), 500 );
		}
		MD_Concours_Fraud::rate_hit( $id );

		$points = max( 1, (int) $s['base_points'] );
		if ( MD_Concours_Contest::is_calendar( $id ) ) {
			$today = MD_Concours_Contest::today();
			if ( MD_Concours_Contest::is_calendar_day( $id, $today ) ) {
				MD_Concours_Participants::add_entry( $p, '_day:' . $today, $points );
			}
		} else {
			MD_Concours_Participants::add_entry( $p, '_base', $points );
		}

		if ( $s['require_confirm'] ) {
			MD_Concours_Mail::send_link( $p, 'confirm' );
		} else {
			self::credit_referral( $p );
		}
		do_action( 'md_concours_participant_created', $p, $id );

		return self::out(
			array(
				'token' => $p->token,
				'state' => self::state( $id, $p ),
			)
		);
	}

	/* --------------------------------------------------------- Actions bonus */

	public static function route_action( WP_REST_Request $req ) {
		$id = self::contest( $req );
		if ( ! $id ) {
			return self::err( __( 'Giveaway not found.', 'md-concours' ), 404 );
		}
		$status = MD_Concours_Contest::status( $id );
		if ( 'running' !== $status ) {
			return self::err( self::closed_message( $status ), 403 );
		}
		$p = MD_Concours_Participants::by_token( $id, (string) $req->get_param( 'token' ) );
		if ( ! $p ) {
			return self::err( __( 'Session expired: reload the page.', 'md-concours' ), 401 );
		}
		$a = MD_Concours_Contest::find_action( $id, (string) $req->get_param( 'action' ) );
		if ( ! $a ) {
			return self::err( __( 'Unknown action.', 'md-concours' ), 404 );
		}
		if ( MD_Concours_Participants::has_entry( $p->id, $a['id'] ) ) {
			return self::out( array( 'state' => self::state( $id, $p ) ) );
		}

		$value = null;
		switch ( MD_Concours_Actions::kind( $a['type'] ) ) {
			case 'refer':
				return self::err( __( 'This action is confirmed automatically when your friends enter.', 'md-concours' ) );

			case 'question':
				$answer = trim( sanitize_textarea_field( (string) $req->get_param( 'answer' ) ) );
				if ( mb_strlen( $answer ) < max( 1, (int) $a['min'] ) ) {
					return self::err( __( 'Your answer is too short.', 'md-concours' ) );
				}
				$value = mb_substr( $answer, 0, 2000 );
				break;

			case 'poll':
				$options = MD_Concours_Actions::options( $a );
				$choices = array();
				foreach ( (array) $req->get_param( 'choices' ) as $c ) {
					$c = (int) $c;
					if ( $c >= 0 && $c < count( $options ) ) {
						$choices[ $c ] = $c;
					}
				}
				$choices = array_values( $choices );
				if ( ! $choices ) {
					return self::err( __( 'Choose an answer.', 'md-concours' ) );
				}
				if ( empty( $a['multiple'] ) ) {
					$choices = array( $choices[0] );
				}
				$value = wp_json_encode( $choices );
				break;

			case 'newsletter':
				if ( ! $req->get_param( 'consent' ) ) {
					return self::err( __( 'Tick the box to confirm your sign-up.', 'md-concours' ) );
				}
				$r = MD_Concours_Newsletter::subscribe( $p, $a );
				if ( is_wp_error( $r ) ) {
					return self::err( __( 'The newsletter sign-up did not work. Please try again in a few minutes.', 'md-concours' ), 502 );
				}
				MD_Concours_Participants::set_newsletter( $p->id );
				break;
		}

		MD_Concours_Participants::add_entry( $p, $a['id'], (int) $a['points'], $value );
		do_action( 'md_concours_action_completed', $p, $a, $id );

		return self::out( array( 'state' => self::state( $id, MD_Concours_Participants::get( $p->id ) ) ) );
	}

	/* ------------------------------------------------- Calendrier : case du jour */

	public static function route_day( WP_REST_Request $req ) {
		$id = self::contest( $req );
		if ( ! $id || ! MD_Concours_Contest::is_calendar( $id ) ) {
			return self::err( __( 'Giveaway not found.', 'md-concours' ), 404 );
		}
		$status = MD_Concours_Contest::status( $id );
		if ( 'running' !== $status ) {
			return self::err( self::closed_message( $status ), 403 );
		}
		$p = MD_Concours_Participants::by_token( $id, (string) $req->get_param( 'token' ) );
		if ( ! $p ) {
			return self::err( __( 'Session expired: reload the page.', 'md-concours' ), 401 );
		}
		$today = MD_Concours_Contest::today();
		if ( ! MD_Concours_Contest::is_calendar_day( $id, $today ) ) {
			return self::err( __( 'No box to open today.', 'md-concours' ) );
		}
		$s = MD_Concours_Contest::settings( $id );
		MD_Concours_Participants::add_entry( $p, '_day:' . $today, max( 1, (int) $s['base_points'] ) );
		return self::out( array( 'state' => self::state( $id, $p ) ) );
	}

	/* --------------------------------------- Lien reçu par e-mail (confirmation) */

	public static function route_link( WP_REST_Request $req ) {
		MD_Concours_I18n::switch_to( (string) $req->get_param( 'l' ) );
		$p = MD_Concours_Participants::get( (int) $req->get_param( 'p' ) );
		if ( ! $p || ! hash_equals( MD_Concours_Mail::link_key( $p ), (string) $req->get_param( 'k' ) ) ) {
			wp_die( esc_html__( 'This link is not valid.', 'md-concours' ), esc_html__( 'Giveaway', 'md-concours' ), array( 'response' => 403 ) );
		}
		$confirmed_now = false;
		if ( ! $p->confirmed ) {
			MD_Concours_Participants::confirm( $p->id );
			$confirmed_now = true;
			self::credit_referral( MD_Concours_Participants::get( $p->id ) );
		}
		$s   = MD_Concours_Contest::settings( $p->contest_id );
		$url = $s['share_url'] ? $s['share_url'] : ( $p->source_url ? $p->source_url : home_url( '/' ) );
		$url = preg_replace( '/#.*$/', '', wp_validate_redirect( $url, home_url( '/' ) ) );
		$url .= '#mdc-login=' . $p->contest_id . '.' . $p->token . ( $confirmed_now ? '.c' : '' );
		wp_safe_redirect( $url, 302 );
		exit;
	}

	/**
	 * Crédite le parrain quand l'ami est inscrit (et confirmé si la confirmation est exigée).
	 */
	public static function credit_referral( $p ) {
		if ( ! $p || ! $p->referred_by ) {
			return;
		}
		$referrer = MD_Concours_Participants::get( $p->referred_by );
		if ( ! $referrer || (int) $referrer->contest_id !== (int) $p->contest_id ) {
			return;
		}
		// Même connexion que le parrain : probablement la même personne.
		if ( $referrer->ip_hash && $referrer->ip_hash === $p->ip_hash ) {
			return;
		}
		$a = MD_Concours_Contest::refer_action( $p->contest_id );
		if ( ! $a || MD_Concours_Participants::referral_count( $referrer->id ) >= (int) $a['max'] ) {
			return;
		}
		MD_Concours_Participants::add_entry( $referrer, 'refer:' . $p->id, (int) $a['points'] );
	}
}
