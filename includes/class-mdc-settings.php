<?php
defined( 'ABSPATH' ) || exit;

/**
 * Réglages généraux de l'extension (option unique « mdc_settings »).
 * Les clés API peuvent aussi être définies dans wp-config.php :
 *   define( 'MD_CONCOURS_BREVO_API_KEY', '...' );
 *   define( 'MD_CONCOURS_MAILCHIMP_API_KEY', '...' );
 */
class MD_Concours_Settings {

	const OPTION = 'mdc_settings';

	public static function defaults() {
		return array(
			'accent_color'        => '#2563eb',
			'org_name'            => '',
			'org_address'         => '',
			'org_id'              => '',
			'org_email'           => '',
			'reply_delay'         => 7,
			'reply_unit'          => 'days',
			'politeness'          => 0,
			'brevo_key'           => '',
			'brevo_attr_first'    => 'PRENOM',
			'brevo_attr_last'     => 'NOM',
			'brevo_doi_template'  => 0,
			'mailchimp_key'       => '',
			'mailchimp_attr_first'=> 'FNAME',
			'mailchimp_attr_last' => 'LNAME',
			'ip_limit'            => 5,
			'block_disposable'    => 1,
			'retention_months'    => 12,
			'delete_on_uninstall' => 0,
		);
	}

	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	private static function attr( $in, $key ) {
		return isset( $in[ $key ] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9_]/', '', (string) $in[ $key ] ) ) : '';
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$old   = self::all();
		$color = isset( $in['accent_color'] ) ? sanitize_hex_color( $in['accent_color'] ) : '';
		$out   = array(
			'accent_color'         => $color ? $color : '#2563eb',
			'org_name'             => isset( $in['org_name'] ) ? sanitize_text_field( $in['org_name'] ) : '',
			'org_address'          => isset( $in['org_address'] ) ? sanitize_text_field( $in['org_address'] ) : '',
			'org_id'               => isset( $in['org_id'] ) ? sanitize_text_field( $in['org_id'] ) : '',
			'org_email'            => isset( $in['org_email'] ) ? sanitize_email( $in['org_email'] ) : '',
			'reply_delay'          => isset( $in['reply_delay'] ) ? max( 1, min( 365, absint( $in['reply_delay'] ) ) ) : 7,
			'reply_unit'           => isset( $in['reply_unit'] ) && 'hours' === $in['reply_unit'] ? 'hours' : 'days',
			'politeness'           => empty( $in['politeness'] ) ? 0 : 1,
			'brevo_key'            => isset( $in['brevo_key'] ) ? trim( sanitize_text_field( $in['brevo_key'] ) ) : '',
			'brevo_attr_first'     => self::attr( $in, 'brevo_attr_first' ),
			'brevo_attr_last'      => self::attr( $in, 'brevo_attr_last' ),
			'brevo_doi_template'   => isset( $in['brevo_doi_template'] ) ? absint( $in['brevo_doi_template'] ) : 0,
			'mailchimp_key'        => isset( $in['mailchimp_key'] ) ? trim( sanitize_text_field( $in['mailchimp_key'] ) ) : '',
			'mailchimp_attr_first' => self::attr( $in, 'mailchimp_attr_first' ),
			'mailchimp_attr_last'  => self::attr( $in, 'mailchimp_attr_last' ),
			'ip_limit'             => isset( $in['ip_limit'] ) ? min( 1000, absint( $in['ip_limit'] ) ) : 5,
			'block_disposable'     => empty( $in['block_disposable'] ) ? 0 : 1,
			'retention_months'     => isset( $in['retention_months'] ) ? min( 120, absint( $in['retention_months'] ) ) : 12,
			'delete_on_uninstall'  => empty( $in['delete_on_uninstall'] ) ? 0 : 1,
		);
		// Champ de clé laissé vide = on garde la clé déjà enregistrée (elle n'est jamais réaffichée).
		foreach ( array( 'brevo_key', 'mailchimp_key' ) as $k ) {
			if ( '' === $out[ $k ] && empty( $in[ $k . '_clear' ] ) ) {
				$out[ $k ] = $old[ $k ];
			}
		}
		delete_transient( 'mdc_lists_brevo' );
		delete_transient( 'mdc_lists_mailchimp' );
		return $out;
	}
}
