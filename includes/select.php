<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

class MediaFoldersSelect {

	public function __construct() {
		// Register script
		add_action( 'init', [ $this, 'mediafolders_sidebar_plugin_register' ] );

		// Enqueue script
		add_action( 'enqueue_block_editor_assets', [ $this, 'mediafolders_sidebar_plugin_script_enqueue' ] );

		// Load html template of the pop up in footer
		add_action( 'admin_footer', [ $this, 'mediafolders_insert_popup' ] );
	}

	// Register script
	function mediafolders_sidebar_plugin_register() {
		wp_register_script(
			'mediafolders-plugin-select-js',
			MEDIAFOLDERS_PLUGIN_URL . 'assets/js/select.js',
			[ 'wp-plugins', 'wp-element', 'wp-components', 'wp-editor' ],
			MEDIAFOLDERS_VERSION,
			true
		);
		$translation_array = [
			'textContent' => __( 'Select the folder where you want to save the images or files that you upload to this post.', 'media-folders-lite' ),
			'textButton'  => __( 'Select Folder', 'media-folders-lite' ),
		];
		wp_localize_script( 'mediafolders-plugin-select-js', 'MediaFolders', $translation_array );
	}

	// Enqueue script
	function mediafolders_sidebar_plugin_script_enqueue() {
		wp_enqueue_script( 'mediafolders-plugin-select-js' );
	}

	// Only the post editor (block editor) needs the pop up.
	function mediafolders_is_post_editor() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && 'post' === $screen->base && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor();
	}

	// Pop up html template
	function mediafolders_insert_popup() {
		if ( ! $this->mediafolders_is_post_editor() ) {
			return;
		}

		$folders = mediafolders_get_folders();
		?>
		<div class="mediafolders-popup">
			<div class="mediafolders-popup-inner">
				<span class="mediafolders-popup-close">&times;</span>
				<h2 class="mediafolders-popup-title">
					<?php esc_html_e( 'Select the folder', 'media-folders-lite' ); ?>
				</h2>
				<p>
					<?php esc_html_e( 'Select the folder where you want to save your image or file', 'media-folders-lite' ); ?>
				</p>
				<select class="mediafolders-popup-select" onchange="document.cookie='mediafolders_cookie=' + encodeURIComponent( event.target.value ) + ';path=<?php echo esc_js( COOKIEPATH ); ?>'">
					<option value="">
						<?php esc_html_e( '- Default', 'media-folders-lite' ); ?>
					</option>
					<?php
					foreach ( $folders as $folder ) {
						echo '<option value="' . esc_attr( $folder ) . '">' . esc_html( $folder ) . '</option>';
					}
					?>
				</select>
				<div class="mediafolders-popup-button">
					<button type="button">
						<?php esc_html_e( 'Done!', 'media-folders-lite' ); ?>
					</button>
				</div>
				<img class="mediafolders-img-js" alt="" onload="var match = document.cookie.match( new RegExp( '(^| )mediafolders_cookie=([^;]+)' ) ); document.getElementsByClassName('mediafolders-popup-select')[0].value = match ? decodeURIComponent( match[2] ) : '';" src="data:image/gif;base64,R0lGODlhAQABAIAAAP///wAAACwAAAAAAQABAAACAkQBADs="/>
			</div>
		</div>
		<?php
	}
}

new MediaFoldersSelect();
