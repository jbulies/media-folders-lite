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

	public function mediafolders_style() {
		wp_enqueue_style( 'mediafolders-admin', MEDIAFOLDERS_PLUGIN_URL . 'assets/css/style.css', [], MEDIAFOLDERS_VERSION );
	}

	public function mediafolders_admin_notice() {
		// Check transient, if available display notice
		if ( get_transient( 'mediafolders_admin_notice' ) ) {
			?>
			<div class="notice notice-success is-dismissible">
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

	public function mediafolders_plugin_action_links( $actions ) {

		$actions['settings'] = '<a href="' . esc_url( admin_url( 'options-media.php' ) ) . '">' . esc_html__( 'Settings', 'media-folders-lite' ) . '</a>';

		return $actions;
	}

	public function mediafolders_plugin_row_meta( $plugin_meta, $plugin_file ) {

		if ( MEDIAFOLDERS_PLUGIN_BASENAME === $plugin_file ) {
			$plugin_meta[] = sprintf(
				'<strong>%1$s %2$s</strong>',
				esc_html__( 'Please rate us', 'media-folders-lite' ),
				'<a href="https://wordpress.org/support/plugin/media-folders-lite/reviews?rate=5#new-post" target="_blank" rel="noopener noreferrer" class="mediafolders-rating-link">&#9733;&#9733;&#9733;&#9733;&#9733;</a>'
			);
		}

		return $plugin_meta;
	}

	public function mediafolders_register_setting() {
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
			'mediafolders_section',
			[ 'label_for' => 'mediafolders_option' ]
		);
	}

	/**
	 * Cleans the folder list before saving it: one folder per line, relative to the uploads directory.
	 *
	 * Removes characters that are not valid in folder names or that break file URLs (# %) or the
	 * media window templates ({ }), "." and ".." segments (so a folder can never point outside the uploads directory), repeated or
	 * surrounding slashes, empty lines and duplicates. Spaces, accents and letter case are kept.
	 *
	 * @param mixed $value Raw value from the settings form.
	 * @return string Clean list, one folder per line.
	 */
	public function mediafolders_sanitize_folders( $value ) {
		$folders = [];

		foreach ( preg_split( '/\R/', (string) $value ) as $line ) {
			$line     = str_replace( '\\', '/', wp_strip_all_tags( $line ) );
			$line     = preg_replace( '/[<>:"|?*,;#%{}\x00-\x1F]/', '', $line );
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

	public function mediafolders_input_callback() {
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

	/**
	 * Folder selector below the upload button (Media > Add New and the media modal).
	 *
	 * The "name" attribute sends the folder with the form of the browser uploader; select.js sends
	 * it with every upload of the multi-file uploader and keeps all selectors in sync.
	 *
	 * In the media window this HTML is part of a JavaScript template, where "{{ }}" runs code:
	 * braces are printed as HTML entities so a folder name can never be run as code.
	 */
	public function mediafolders_select() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}

		$folders = mediafolders_get_folders();
		$current = mediafolders_get_last_folder();
		?>
		<h2 class="mediafolders-select-title">
			<?php esc_html_e( 'Select the folder', 'media-folders-lite' ); ?>
		</h2>
		<select name="mediafolders_folder" class="mediafolders-select-js" aria-label="<?php esc_attr_e( 'Select the folder', 'media-folders-lite' ); ?>">
			<option value="">
				<?php esc_html_e( '- Default', 'media-folders-lite' ); ?>
			</option>
			<?php
			$braces = [
				'{' => '&#123;',
				'}' => '&#125;',
			];

			foreach ( $folders as $folder ) {
				$text = strtr( $folder, $braces );
				echo '<option value="' . esc_attr( $text ) . '"' . selected( $folder, $current, false ) . '>' . esc_html( $text ) . '</option>';
			}
			?>
		</select>
		<ul></ul>
		<?php
	}
}

new MediaFoldersBuild();
