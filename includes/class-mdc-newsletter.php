<?php
defined( 'ABSPATH' ) || exit;

/**
 * Inscription aux newsletters : Brevo et Mailchimp.
 * Un autre service peut être ajouté avec le filtre « mdc_newsletter_providers »
 * et l'action « mdc_newsletter_subscribe_{provider} ».
 */
class MD_Concours_Newsletter {

	public static function providers() {
		return apply_filters(
			'md_concours_newsletter_providers',
			array(
				'brevo'     => 'Brevo',
				'mailchimp' => 'Mailchimp',
			)
		);
	}

	/**
	 * Name of the wp-config.php constant that holds the key, if one is defined.
	 * MD_CONCOURS_BREVO_API_KEY / MD_CONCOURS_MAILCHIMP_API_KEY; the MDC_… names of versions before 1.6 still work.
	 */
	public static function key_constant( $provider ) {
		$upper = strtoupper( $provider );
		foreach ( array( 'MD_CONCOURS_' . $upper . '_API_KEY', 'MDC_' . $upper . '_API_KEY' ) as $name ) {
			if ( defined( $name ) ) {
				return $name;
			}
		}
		return '';
	}

	public static function key( $provider ) {
		$const = self::key_constant( $provider );
		if ( $const ) {
			return (string) constant( $const );
		}
		return (string) MD_Concours_Settings::get( $provider . '_key' );
	}

	public static function is_configured( $provider ) {
		return '' !== self::key( $provider );
	}

	/**
	 * Inscrit le participant selon la configuration de l'action.
	 *
	 * @return true|WP_Error
	 */
	public static function subscribe( $p, array $action ) {
		$provider = isset( $action['provider'] ) ? $action['provider'] : 'brevo';
		if ( ! self::is_configured( $provider ) ) {
			return self::fail( $provider, __( 'API key missing in the settings.', 'md-concours' ) );
		}
		if ( empty( $action['list_id'] ) ) {
			return self::fail( $provider, /* translators: %s: action title. */ sprintf( __( 'No list chosen in the “%s” action.', 'md-concours' ), $action['title'] ) );
		}
		if ( 'brevo' === $provider ) {
			$r = self::brevo_subscribe( $p, $action );
		} elseif ( 'mailchimp' === $provider ) {
			$r = self::mailchimp_subscribe( $p, $action );
		} else {
			$r = apply_filters( 'md_concours_newsletter_subscribe_' . $provider, new WP_Error( 'mdc_provider', __( 'Unknown service.', 'md-concours' ) ), $p, $action );
		}
		if ( is_wp_error( $r ) ) {
			return self::fail( $provider, $r->get_error_message() );
		}
		do_action( 'md_concours_newsletter_subscribed', $p, $action );
		return true;
	}

	/** Listes disponibles pour l'éditeur d'actions (mises en cache une heure). */
	public static function lists( $provider, $refresh = false ) {
		if ( ! self::is_configured( $provider ) ) {
			return array();
		}
		$key = 'mdc_lists_' . $provider;
		if ( ! $refresh ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}
		$lists = array();
		if ( 'brevo' === $provider ) {
			$r = self::brevo( 'GET', '/contacts/lists?limit=50&offset=0&sort=desc' );
			if ( ! is_wp_error( $r ) && ! empty( $r['lists'] ) ) {
				foreach ( $r['lists'] as $l ) {
					$lists[] = array( 'id' => (string) $l['id'], 'name' => $l['name'] );
				}
			}
		} elseif ( 'mailchimp' === $provider ) {
			$r = self::mailchimp( 'GET', '/lists?count=100&fields=lists.id,lists.name' );
			if ( ! is_wp_error( $r ) && ! empty( $r['lists'] ) ) {
				foreach ( $r['lists'] as $l ) {
					$lists[] = array( 'id' => (string) $l['id'], 'name' => $l['name'] );
				}
			}
		}
		if ( isset( $r ) && is_wp_error( $r ) ) {
			self::log( $provider, /* translators: %s: error message. */ sprintf( __( 'Reading lists: %s', 'md-concours' ), $r->get_error_message() ) );
			return array();
		}
		set_transient( $key, $lists, HOUR_IN_SECONDS );
		return $lists;
	}

	/* ------------------------------------------------------------------ Brevo */

	private static function brevo( $method, $path, $body = null ) {
		$args = array(
			'method'  => $method,
			'timeout' => 10,
			'headers' => array(
				'api-key'      => self::key( 'brevo' ),
				'accept'       => 'application/json',
				'content-type' => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		return self::parse( wp_remote_request( 'https://api.brevo.com/v3' . $path, $args ), 'Brevo' );
	}

	private static function brevo_subscribe( $p, $action ) {
		$attrs = array();
		$first = MD_Concours_Settings::get( 'brevo_attr_first' );
		$last  = MD_Concours_Settings::get( 'brevo_attr_last' );
		if ( $first && $p->first_name ) {
			$attrs[ $first ] = $p->first_name;
		}
		if ( $last && $p->last_name ) {
			$attrs[ $last ] = $p->last_name;
		}
		$list = (int) $action['list_id'];

		if ( ! empty( $action['doi'] ) ) {
			$template = $action['template_id'] ? (int) $action['template_id'] : (int) MD_Concours_Settings::get( 'brevo_doi_template' );
			if ( ! $template ) {
				return new WP_Error( 'mdc_brevo', __( 'Double opt-in: no Brevo template set.', 'md-concours' ) );
			}
			$redirect = $action['redirect'] ? $action['redirect'] : ( $p->source_url ? $p->source_url : home_url( '/' ) );
			$body     = array(
				'email'          => $p->email,
				'includeListIds' => array( $list ),
				'templateId'     => $template,
				'redirectionUrl' => $redirect,
			);
			if ( $attrs ) {
				$body['attributes'] = $attrs;
			}
			$r = self::brevo( 'POST', '/contacts/doubleOptinConfirmation', $body );
		} else {
			$body = array(
				'email'         => $p->email,
				'listIds'       => array( $list ),
				'updateEnabled' => true,
			);
			if ( $attrs ) {
				$body['attributes'] = (object) $attrs;
			}
			$r = self::brevo( 'POST', '/contacts', $body );
		}
		if ( is_wp_error( $r ) ) {
			$data = $r->get_error_data();
			if ( is_array( $data ) && isset( $data['api_code'] ) && 'duplicate_parameter' === $data['api_code'] ) {
				return true; // Déjà inscrit : c'est un succès pour nous.
			}
		}
		return is_wp_error( $r ) ? $r : true;
	}

	/* -------------------------------------------------------------- Mailchimp */

	private static function mailchimp( $method, $path, $body = null ) {
		$key = self::key( 'mailchimp' );
		$dc  = substr( strrchr( $key, '-' ), 1 );
		if ( ! $dc || ! preg_match( '/^[a-z]+[0-9]+$/', $dc ) ) {
			return new WP_Error( 'mdc_mailchimp', __( 'Invalid Mailchimp key (it must end with -us1, -us21…).', 'md-concours' ) );
		}
		$args = array(
			'method'  => $method,
			'timeout' => 10,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( 'mdc:' . $key ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				'Content-Type'  => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		return self::parse( wp_remote_request( 'https://' . $dc . '.api.mailchimp.com/3.0' . $path, $args ), 'Mailchimp' );
	}

	private static function mailchimp_subscribe( $p, $action ) {
		$merge = array();
		$first = MD_Concours_Settings::get( 'mailchimp_attr_first' );
		$last  = MD_Concours_Settings::get( 'mailchimp_attr_last' );
		if ( $first && $p->first_name ) {
			$merge[ $first ] = $p->first_name;
		}
		if ( $last && $p->last_name ) {
			$merge[ $last ] = $p->last_name;
		}
		$hash = md5( strtolower( $p->email ) );
		$body = array(
			'email_address' => $p->email,
			// Double opt-in : « pending » fait envoyer l'e-mail de confirmation par Mailchimp.
			'status_if_new' => empty( $action['doi'] ) ? 'subscribed' : 'pending',
		);
		if ( $merge ) {
			$body['merge_fields'] = (object) $merge;
		}
		$r = self::mailchimp( 'PUT', '/lists/' . rawurlencode( $action['list_id'] ) . '/members/' . $hash, $body );
		return is_wp_error( $r ) ? $r : true;
	}

	/* ---------------------------------------------------------------- Commun */

	private static function parse( $response, $label ) {
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'mdc_http', /* translators: 1: service name, 2: error message. */ sprintf( __( '%1$s unreachable: %2$s', 'md-concours' ), $label, $response->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 300 ) {
			$msg = '';
			if ( is_array( $data ) ) {
				$msg = isset( $data['message'] ) ? $data['message'] : ( isset( $data['detail'] ) ? $data['detail'] : '' );
			}
			return new WP_Error(
				'mdc_api',
				$label . ' (' . $code . '): ' . ( $msg ? $msg : __( 'unknown error', 'md-concours' ) ),
				array( 'api_code' => is_array( $data ) && isset( $data['code'] ) ? $data['code'] : '' )
			);
		}
		return is_array( $data ) ? $data : array();
	}

	private static function fail( $provider, $message ) {
		self::log( $provider, $message );
		return new WP_Error( 'mdc_newsletter', $message );
	}

	public static function log( $provider, $message ) {
		$log = get_option( 'mdc_newsletter_log', array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				't' => time(),
				'p' => $provider,
				'm' => mb_substr( $message, 0, 300 ),
			)
		);
		update_option( 'mdc_newsletter_log', array_slice( $log, 0, 20 ), false );
	}
}
