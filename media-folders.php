<?php
/**
 * @wordpress-plugin
 * Plugin Name:       Media Folders Lite
 * Description:       Upload files to real custom folders in the WordPress uploads directory and filter the Media Library by folder.
 * Version:           1.3.0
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
define( 'MEDIAFOLDERS_VERSION', '1.3.0' );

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
 * Returns the folders files can be uploaded to: the folders defined in Settings > Media and
 * all their parent folders.
 *
 * Saving "Docs/Minutes/2026" creates "Docs" and "Docs/Minutes" on the server too, so they can
 * be chosen as well. Each parent goes right before its first subfolder. Paths with empty, "."
 * or ".." parts (lists saved by old versions, before the list was cleaned) are left out.
 *
 * @return string[] Folder paths relative to the uploads directory.
 */
function mediafolders_get_upload_folders() {
	$folders = [];

	foreach ( mediafolders_get_folders() as $folder ) {
		$segments = explode( '/', $folder );

		if ( array_intersect( $segments, [ '', '.', '..' ] ) ) {
			continue;
		}

		$path = '';
		foreach ( $segments as $segment ) {
			$path = '' === $path ? $segment : $path . '/' . $segment;

			if ( ! in_array( $path, $folders, true ) ) {
				$folders[] = $path;
			}
		}
	}

	return $folders;
}

/**
 * Returns a folder only if files can be uploaded to it (see mediafolders_get_upload_folders()).
 *
 * @param mixed $folder Folder received from a request or read from the database.
 * @return string Folder path, or an empty string for the default upload path.
 */
function mediafolders_validate_folder( $folder ) {
	$folder = is_string( $folder ) ? sanitize_text_field( $folder ) : '';

	if ( '' === $folder || ! in_array( $folder, mediafolders_get_upload_folders(), true ) ) {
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

/**
 * Returns the folder label of a file, from the place where it is actually stored: its folder
 * if files can be uploaded to it, otherwise the "- Default" label.
 *
 * @param int $post_id Attachment ID.
 * @return string Folder path, or the translated "- Default" label.
 */
function mediafolders_attachment_label( $post_id ) {
	$file   = (string) get_post_meta( $post_id, '_wp_attached_file', true );
	$folder = '' !== $file ? dirname( $file ) : '';

	return in_array( $folder, mediafolders_get_upload_folders(), true ) ? $folder : __( '- Default', 'media-folders-lite' );
}

/**
 * Whether a label name is the "- Default" label: untranslated, in the language of the site, or
 * "- Predeterminado", the Spanish translation bundled with the plugin until 1.2.0 (since 1.3.0 it
 * is "- Por defecto", as in the translations of WordPress.org).
 *
 * @param string $name Label name.
 * @return bool
 */
function mediafolders_is_default_label( $name ) {
	return in_array( $name, [ '- Default', '- Predeterminado', __( '- Default', 'media-folders-lite' ) ], true );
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

	// Label the files uploaded while the plugin was not active (or before it was installed).
	MediaFoldersRelabel::mediafolders_start();
}
register_activation_hook( __FILE__, 'mediafolders_activation' );

// Tasks after deactivation: no labeling left scheduled (it starts again on activation).
function mediafolders_deactivation() {
	wp_clear_scheduled_hook( MediaFoldersRelabel::HOOK );
}
register_deactivation_hook( __FILE__, 'mediafolders_deactivation' );
