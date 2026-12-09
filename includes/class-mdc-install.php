<?php
defined( 'ABSPATH' ) || exit;

/**
 * Tables, tâche planifiée de purge (RGPD).
 */
class MD_Concours_Install {

	const DB_VERSION = '2';

	public static function init() {
		add_action( 'mdc_daily', array( __CLASS__, 'purge' ) );
	}

	public static function activate() {
		self::create_tables();
		if ( ! wp_next_scheduled( 'mdc_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'mdc_daily' );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'mdc_daily' );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'mdc_db_version' ) !== self::DB_VERSION ) {
			self::create_tables();
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$p       = $wpdb->prefix . 'mdc_participants';
		$e       = $wpdb->prefix . 'mdc_entries';

		dbDelta(
			"CREATE TABLE $p (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  contest_id bigint(20) unsigned NOT NULL,
  first_name varchar(100) NOT NULL DEFAULT '',
  last_name varchar(100) NOT NULL DEFAULT '',
  email varchar(190) NOT NULL,
  email_norm varchar(190) NOT NULL,
  token char(40) NOT NULL,
  ref_code varchar(12) NOT NULL,
  referred_by bigint(20) unsigned NOT NULL DEFAULT 0,
  ip_hash char(32) NOT NULL DEFAULT '',
  country char(2) NOT NULL DEFAULT '',
  source_url varchar(255) NOT NULL DEFAULT '',
  confirmed tinyint(1) NOT NULL DEFAULT 0,
  newsletter tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY contest_email (contest_id,email_norm),
  UNIQUE KEY token (token),
  KEY contest_ref (contest_id,ref_code)
) $charset;"
		);

		dbDelta(
			"CREATE TABLE $e (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  contest_id bigint(20) unsigned NOT NULL,
  participant_id bigint(20) unsigned NOT NULL,
  action_id varchar(40) NOT NULL,
  points smallint(5) unsigned NOT NULL DEFAULT 1,
  value text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY participant_action (participant_id,action_id),
  KEY contest_id (contest_id)
) $charset;"
		);

		update_option( 'mdc_db_version', self::DB_VERSION, false );
	}

	/**
	 * Supprime les participants des concours terminés depuis plus de N mois.
	 */
	public static function purge() {
		$months = (int) MD_Concours_Settings::get( 'retention_months' );
		if ( $months <= 0 ) {
			return;
		}
		$limit = time() - $months * 30 * DAY_IN_SECONDS;
		$ids   = get_posts(
			array(
				'post_type'   => MD_CONCOURS_CPT,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$s = MD_Concours_Contest::settings( $id );
			if ( $s['end'] && $s['end'] < $limit ) {
				MD_Concours_Participants::delete_contest( $id );
			}
		}
	}
}
