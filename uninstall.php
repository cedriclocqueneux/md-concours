<?php
/**
 * Suppression de l'extension : les données ne sont effacées que si l'option
 * « Supprimer concours, participants et réglages » est cochée dans les réglages.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$mdc_settings = get_option( 'mdc_settings', array() );
if ( empty( $mdc_settings['delete_on_uninstall'] ) ) {
	return;
}

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mdc_entries" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}mdc_participants" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

$mdc_ids = get_posts(
	array(
		'post_type'   => 'md_concours',
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
foreach ( $mdc_ids as $mdc_id ) {
	wp_delete_post( $mdc_id, true );
}

foreach ( array( 'mdc_settings', 'mdc_db_version', 'mdc_newsletter_log', 'mdc_geo_db' ) as $mdc_opt ) {
	delete_option( $mdc_opt );
}
delete_transient( 'mdc_lists_brevo' );
delete_transient( 'mdc_lists_mailchimp' );
wp_clear_scheduled_hook( 'mdc_daily' );

// Base de géolocalisation téléchargée.
$mdc_up  = wp_upload_dir( null, false );
$mdc_dir = trailingslashit( $mdc_up['basedir'] ) . 'md-concours';
foreach ( array( 'dbip-country-lite.mmdb', 'dbip-country-lite.mmdb.new', 'index.php' ) as $mdc_f ) {
	if ( file_exists( $mdc_dir . '/' . $mdc_f ) ) {
		wp_delete_file( $mdc_dir . '/' . $mdc_f );
	}
}
if ( is_dir( $mdc_dir ) ) {
	@rmdir( $mdc_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}
