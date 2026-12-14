<?php
/**
 * @wordpress-plugin
 * Plugin Name:       Media Folders Lite
 * Description:       Upload files to real custom folders in the WordPress uploads directory and filter the Media Library by folder.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            jbulies
 * Text Domain:       media-folders-lite
 * Domain Path:       /languages
 * License:           GPLv3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

define( 'MEDIAFOLDERS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'MEDIAFOLDERS_PLUGIN_DIR', __DIR__ );
define( 'MEDIAFOLDERS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MEDIAFOLDERS_VERSION', '1.2.0' );

/**
 * Returns the folders defined in Settings > Media, one per line.
 *
 * @return string[] Folder paths relative to the uploads directory, without empty lines.
 */
function mediafolders_get_folders() {
	$lines = preg_split( '/\R/', (string) get_option( 'mediafolders_option', '' ) );

	return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
}

/**
 * Returns a folder only if it is one of the folders defined in Settings > Media.
 *
 * @param mixed $folder Folder received from a request or read from the database.
 * @return string Folder path, or an empty string for the default upload path.
 */
function mediafolders_validate_folder( $folder ) {
	$folder = is_string( $folder ) ? sanitize_text_field( $folder ) : '';

	if ( '' === $folder || ! in_array( $folder, mediafolders_get_folders(), true ) ) {
		return '';
	}

	return $folder;
}

/**
 * Returns the folder chosen for the file being uploaded in the current request.
 *
 * The folder selector sends it as the "mediafolders_folder" field together with each upload
 * (media modal, Media > Add New and block editor). REST clients can also send it in the URL.
 * Uploads without this field (other plugins, imports, the Customizer...) use the default path.
 * Nonces and capabilities are already verified by WordPress for every upload request.
 *
 * @return string Folder path, or an empty string for the default upload path.
 */
function mediafolders_get_selected_folder() {
	$folder = filter_input( INPUT_POST, 'mediafolders_folder' );

	if ( null === $folder ) {
		$folder = filter_input( INPUT_GET, 'mediafolders_folder' );
	}

	return mediafolders_validate_folder( $folder );
}

/**
 * Returns the last folder chosen by the current user, to preselect it in every folder selector.
 *
 * Saved as user meta, so it follows the user on any device. A folder that was removed from the
 * list in Settings > Media is ignored.
 *
 * @return string Folder path, or an empty string for the default upload path.
 */
function mediafolders_get_last_folder() {
	return mediafolders_validate_folder( get_user_meta( get_current_user_id(), 'mediafolders_last_folder', true ) );
}

// Include the .php files.
foreach ( glob( MEDIAFOLDERS_PLUGIN_DIR . '/includes/*.php' ) as $mediafolders_php_file ) {
	require $mediafolders_php_file;
}

/**
 * Returns the folder label (term) with exactly this name, creating it if needed.
 *
 * term_exists() and wp_set_object_terms() look terms up by slug first, so names with the same
 * slug ("People Smiling" and "People/Smiling", "Default" and "- Default", "Docs" and "docs")
 * would share one label. Here the name must match exactly, and new labels get a unique slug.
 *
 * @param string $name   Folder path, or the "- Default" label.
 * @param bool   $create Whether to create the label when it does not exist.
 * @return int Term ID, or 0 if it does not exist and could not be created.
 */
function mediafolders_get_term_id( $name, $create = true ) {
	$taxonomy = 'mediafolders-taxonomy';
	$terms    = get_terms(
		[
			'taxonomy'   => $taxonomy,
			'name'       => $name,
			'hide_empty' => false,
		]
	);

	// Database collations compare names without case or accents: keep only the exact match.
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( wp_specialchars_decode( $term->name, ENT_QUOTES ) === $name ) {
				return (int) $term->term_id;
			}
		}
	}

	if ( ! $create ) {
		return 0;
	}

	$slug = wp_unique_term_slug(
		sanitize_title( $name ),
		(object) [
			'taxonomy' => $taxonomy,
			'parent'   => 0,
		]
	);
	$term = wp_insert_term( $name, $taxonomy, [ 'slug' => $slug ] );

	return is_wp_error( $term ) ? 0 : (int) $term['term_id'];
}

// Load the translations bundled with the plugin (language packs from WordPress.org take priority).
function mediafolders_languages() {
	load_plugin_textdomain( 'media-folders-lite', false, dirname( MEDIAFOLDERS_PLUGIN_BASENAME ) . '/languages' );
}
add_action( 'init', 'mediafolders_languages' );

// Tasks after activation.
function mediafolders_activation() {
	set_transient( 'mediafolders_admin_notice', true, 5 );
	add_option( 'mediafolders_option', '' );
}
register_activation_hook( __FILE__, 'mediafolders_activation' );
