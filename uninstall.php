<?php
/**
 * Suppression de l'extension : les données ne sont effacées que si l'option
 * « Supprimer concours, participants et réglages » est cochée dans les réglages.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$md_concours_settings = get_option( 'mdc_settings', array() );
if ( empty( $md_concours_settings['delete_on_uninstall'] ) ) {
	return;
}

global $wpdb;
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'mdc_entries' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'mdc_participants' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

$md_concours_ids = get_posts(
	array(
		'post_type'   => 'md_concours',
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
foreach ( $md_concours_ids as $md_concours_id ) {
	wp_delete_post( $md_concours_id, true );
}

foreach ( array( 'mdc_settings', 'mdc_db_version', 'mdc_newsletter_log', 'mdc_geo_db' ) as $md_concours_opt ) {
	delete_option( $md_concours_opt );
}
delete_transient( 'mdc_lists_brevo' );
delete_transient( 'mdc_lists_mailchimp' );
wp_clear_scheduled_hook( 'mdc_daily' );

// Base de géolocalisation téléchargée.
$md_concours_up  = wp_upload_dir( null, false );
$md_concours_dir = trailingslashit( $md_concours_up['basedir'] ) . 'md-concours';
foreach ( array( 'dbip-country-lite.mmdb', 'dbip-country-lite.mmdb.new', 'index.php' ) as $md_concours_f ) {
	if ( file_exists( $md_concours_dir . '/' . $md_concours_f ) ) {
		wp_delete_file( $md_concours_dir . '/' . $md_concours_f );
	}
}
if ( is_dir( $md_concours_dir ) ) {
	@rmdir( $md_concours_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}
