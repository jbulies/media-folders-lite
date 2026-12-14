<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

class MediaFoldersBuild {

	public function __construct() {
		// Set admin notice activation
		add_action( 'admin_notices', [ $this, 'mediafolders_admin_notice' ] );

		// Set plugin action links
		add_filter( 'plugin_action_links_' . MEDIAFOLDERS_PLUGIN_BASENAME, [ $this, 'mediafolders_plugin_action_links' ] );

		// Set plugin row meta
		add_filter( 'plugin_row_meta', [ $this, 'mediafolders_plugin_row_meta' ], 10, 2 );

		// Set admin footer text
		add_filter( 'admin_footer_text', [ $this, 'mediafolders_admin_footer_text' ], 1 );

		// Add styles
		add_action( 'admin_enqueue_scripts', [ $this, 'mediafolders_style' ] );

		// Select option
		add_action( 'pre-upload-ui', [ $this, 'mediafolders_select' ] );

		// Media table
		add_filter( 'manage_media_columns', function ( $columns ) {
			$columns['folder'] = __( 'Folder', 'media-folders-lite' );
			return $columns;
		} );

		add_action( 'manage_media_custom_column', function ( $column_name, $post_id ) {
			if ( 'folder' === $column_name ) {
				$folder = wp_get_post_terms( $post_id, 'mediafolders-taxonomy', [ 'fields' => 'names' ] );
				if ( ! is_wp_error( $folder ) ) {
					echo esc_html( implode( ' ', $folder ) );
				}
			}
		}, 10, 2 );

		// Register setting
		add_action( 'admin_init', [ $this, 'mediafolders_register_setting' ] );
	}

	function mediafolders_style() {
		wp_enqueue_style( 'mediafolders-admin', MEDIAFOLDERS_PLUGIN_URL . 'assets/css/style.css', [], MEDIAFOLDERS_VERSION );
	}

	function mediafolders_admin_notice() {
		// Check transient, if available display notice
		if ( get_transient( 'mediafolders_admin_notice' ) ) {
			?>
			<div class="updated notice is-dismissible">
				<p>
					<?php esc_html_e( 'Thank you for choosing Media Folders Lite!', 'media-folders-lite' ); ?>
					<strong>
						<?php esc_html_e( 'Configure your folders in Settings > Media', 'media-folders-lite' ); ?>
					</strong>
				</p>
			</div>
			<?php
			// Delete transient, only display this notice once.
			delete_transient( 'mediafolders_admin_notice' );
		}
	}

	function mediafolders_plugin_action_links( $actions ) {

		$actions['settings'] = '<a href="' . esc_url( admin_url( 'options-media.php' ) ) . '">' . esc_html__( 'Settings', 'media-folders-lite' ) . '</a>';

		return $actions;
	}

	function mediafolders_plugin_row_meta( $plugin_meta, $plugin_file ) {

		if ( MEDIAFOLDERS_PLUGIN_BASENAME === $plugin_file ) {
			$plugin_meta[] = sprintf(
				'<strong>%1$s %2$s</strong>',
				esc_html__( 'Please rate us', 'media-folders-lite' ),
				'<a href="https://wordpress.org/support/plugin/media-folders-lite/reviews?rate=5#new-post" target="_blank" class="mediafolders-rating-link">&#9733;&#9733;&#9733;&#9733;&#9733;</a>'
			);
		}

		return $plugin_meta;
	}

	function mediafolders_admin_footer_text( $footer_text ) {
		// We are making sure that this message will be only on Options Media page
		if ( function_exists( 'get_current_screen' ) ) {
			$current_screen = get_current_screen();

			if ( $current_screen && 'options-media' === $current_screen->id ) {
				$footer_text = sprintf(
					/* translators: 1: plugin name, 2: five-star rating link */
					esc_html__( 'If you like %1$s please leave us a %2$s rating. A huge thanks in advance!', 'media-folders-lite' ),
					sprintf( '<strong>%s</strong>', esc_html__( 'Media Folders Lite', 'media-folders-lite' ) ),
					'<a href="https://wordpress.org/support/plugin/media-folders-lite/reviews?rate=5#new-post" target="_blank" class="mediafolders-rating-link">&#9733;&#9733;&#9733;&#9733;&#9733;</a>'
				);
			}
		}

		return $footer_text;
	}

	function mediafolders_register_setting() {
		register_setting(
			'media',
			'mediafolders_option',
			[
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => [ $this, 'mediafolders_sanitize_folders' ],
			]
		);

		add_settings_section(
			'mediafolders_section',
			__( 'Media Upload Folders', 'media-folders-lite' ),
			'__return_false',
			'media'
		);

		add_settings_field(
			'folders',
			__( 'Define your folders', 'media-folders-lite' ),
			[ $this, 'mediafolders_input_callback' ],
			'media',
			'mediafolders_section'
		);
	}

	/**
	 * Cleans the folder list before saving it: one folder per line, relative to the uploads directory.
	 *
	 * Removes characters that are not valid in folder names or that would break the selection cookie,
	 * "." and ".." segments (so a folder can never point outside the uploads directory), repeated or
	 * surrounding slashes, empty lines and duplicates. Spaces, accents and letter case are kept.
	 *
	 * @param mixed $value Raw value from the settings form.
	 * @return string Clean list, one folder per line.
	 */
	function mediafolders_sanitize_folders( $value ) {
		$folders = [];

		foreach ( preg_split( '/\R/', (string) $value ) as $line ) {
			$line     = str_replace( '\\', '/', wp_strip_all_tags( $line ) );
			$line     = preg_replace( '#[<>:"|?*,;\x00-\x1F]#', '', $line );
			$segments = array_filter(
				array_map( 'trim', explode( '/', $line ) ),
				function ( $segment ) {
					return '' !== $segment && '.' !== $segment && '..' !== $segment;
				}
			);
			$folder   = implode( '/', $segments );

			if ( '' !== $folder && ! in_array( $folder, $folders, true ) ) {
				$folders[] = $folder;
			}
		}

		return implode( "\n", $folders );
	}

	function mediafolders_input_callback() {
		?>
		<p>
			<?php esc_html_e( 'Define your folders one per line.', 'media-folders-lite' ); ?>
		</p>
		<p>
			<b> <?php esc_html_e( 'Example:', 'media-folders-lite' ); ?> </b>
			<br> <?php esc_html_e( 'People', 'media-folders-lite' ); ?>
			<br> <?php esc_html_e( 'People/Smiling', 'media-folders-lite' ); ?>
		</p>
		<ul></ul>
		<textarea id="mediafolders_option" name="mediafolders_option" class="regular-text ltr" rows="7"><?php echo esc_textarea( implode( "\n", mediafolders_get_folders() ) ); ?></textarea>
		<ul></ul>
		<p class="description">
			<?php
			/* translators: %s: plugin author name */
			echo esc_html( sprintf( __( 'Developed by %s', 'media-folders-lite' ), 'jbulies' ) );
			?>
		</p>
		<?php
	}

	function mediafolders_select() {
		$folders = mediafolders_get_folders();
		?>
		<h2 class="mediafolders-select-title">
			<?php esc_html_e( 'Select the folder', 'media-folders-lite' ); ?>
		</h2>
		<select class="mediafolders-select-js" onchange="document.cookie='mediafolders_cookie=' + encodeURIComponent( event.target.value ) + ';path=<?php echo esc_js( COOKIEPATH ); ?>'">
			<option value="">
				<?php esc_html_e( '- Default', 'media-folders-lite' ); ?>
			</option>
			<?php
			foreach ( $folders as $folder ) {
				echo '<option value="' . esc_attr( $folder ) . '">' . esc_html( $folder ) . '</option>';
			}
			?>
		</select>
		<img class="mediafolders-img-js" alt="" onload="var match = document.cookie.match( new RegExp( '(^| )mediafolders_cookie=([^;]+)' ) ); document.getElementsByClassName('mediafolders-select-js')[0].value = match ? decodeURIComponent( match[2] ) : '';" src="data:image/gif;base64,R0lGODlhAQABAIAAAP///wAAACwAAAAAAQABAAACAkQBADs="/>
		<ul></ul>
		<?php
	}
}

new MediaFoldersBuild();
