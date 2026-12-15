<?php
/**
 * Runs when the plugin is deleted from the Plugins screen (not when it is deactivated).
 *
 * Removes the plugin settings and its folder labels from the database.
 * Uploaded files and folders are never touched: they stay on the server and their URLs keep working.
 */

// Exit if not called by WordPress.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

function mediafolders_uninstall_site() {
	delete_option( 'mediafolders_option' );
	delete_option( 'mediafolders_creators' );
	delete_option( 'mediafolders_relabel' );
	delete_transient( 'mediafolders_admin_notice' );
	delete_transient( 'mediafolders_relabel_lock' );
	wp_clear_scheduled_hook( 'mediafolders_relabel' );

	// The taxonomy is not registered while uninstalling, so register it to be able to delete its terms.
	if ( ! taxonomy_exists( 'mediafolders-taxonomy' ) ) {
		register_taxonomy( 'mediafolders-taxonomy', 'attachment', [ 'public' => false, 'rewrite' => false ] );
	}

	$term_ids = get_terms( [
		'taxonomy'   => 'mediafolders-taxonomy',
		'hide_empty' => false,
		'fields'     => 'ids',
	] );

	if ( ! is_wp_error( $term_ids ) ) {
		foreach ( $term_ids as $term_id ) {
			wp_delete_term( $term_id, 'mediafolders-taxonomy' );
		}
	}
}

// Last folder chosen by each user (user meta is shared by all the sites of a network).
delete_metadata( 'user', 0, 'mediafolders_last_folder', '', true );

if ( is_multisite() ) {
	foreach ( get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) as $mediafolders_site_id ) {
		switch_to_blog( $mediafolders_site_id );
		mediafolders_uninstall_site();
		restore_current_blog();
	}
} else {
	mediafolders_uninstall_site();
}
