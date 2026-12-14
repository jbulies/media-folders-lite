<?php
/**
 * @wordpress-plugin
 * Plugin Name:       Media Folders Lite
 * Description:       Upload files to real custom folders in the WordPress uploads directory and filter the Media Library by folder.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            jbulies
 * Text Domain:       media-folders-lite
 * Domain Path:       /languages
 * License:           GPLv3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

define( 'MEDIAFOLDERS_PLUGIN_FILE_NAME', basename( __FILE__ ) );
define( 'MEDIAFOLDERS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'MEDIAFOLDERS_PLUGIN_DIR', dirname( __FILE__ ) );
define( 'MEDIAFOLDERS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MEDIAFOLDERS_VERSION', '1.1.0' );
define( 'MEDIAFOLDERS_TEXT_DOMAIN', 'media-folders-lite' );
define( 'MEDIAFOLDERS_PLUGIN_NAME', 'Media Folders Lite' );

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
 * Returns the folder selected by the user (cookie), only if it is one of the defined folders.
 *
 * @return string Folder path, or an empty string for the default upload path.
 */
function mediafolders_get_selected_folder() {
	$selected = sanitize_text_field( (string) filter_input( INPUT_COOKIE, 'mediafolders_cookie' ) );

	if ( '' === $selected || ! in_array( $selected, mediafolders_get_folders(), true ) ) {
		return '';
	}

	return $selected;
}

// Include the .php files.
foreach ( glob( MEDIAFOLDERS_PLUGIN_DIR . '/includes/*.php' ) as $mediafolders_php_file ) {
	require $mediafolders_php_file;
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
