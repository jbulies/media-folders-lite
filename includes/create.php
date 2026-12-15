<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Who can create folders, as chosen in Settings > Media.
 *
 * Folders were only defined in Settings > Media until 1.2.0, which needs manage_options:
 * "Administrators" keeps that by default.
 *
 * @return array[] Capability and label of each choice.
 */
function mediafolders_creator_levels() {
	return [
		'administrators' => [ 'manage_options', __( 'Administrators', 'media-folders-lite' ) ],
		'editors'        => [ 'edit_others_posts', __( 'Editors and administrators', 'media-folders-lite' ) ],
		'uploaders'      => [ 'upload_files', __( 'Anyone who can upload files', 'media-folders-lite' ) ],
	];
}

/**
 * Whether the current user can create folders from the folder picker.
 *
 * @return bool
 */
function mediafolders_current_user_can_create() {
	$levels = mediafolders_creator_levels();
	$level  = (string) get_option( 'mediafolders_creators', 'administrators' );
	$cap    = isset( $levels[ $level ] ) ? $levels[ $level ][0] : 'manage_options';

	return current_user_can( 'upload_files' ) && current_user_can( $cap );
}

/**
 * "New folder" in the folder picker: the setting of who can use it and the REST route that
 * creates the folder.
 *
 * A new folder is created on the server and added to the list of Settings > Media, right after
 * its parent folder and its subfolders, as if it had been written there by hand.
 */
class MediaFoldersCreate {

	// Longest folder path, in characters: leaves room for the uploads path and the file names
	// on servers with short path limits (260 characters on Windows).
	const MAX_LENGTH = 120;

	public function __construct() {
		// After MediaFoldersBuild has added the "Media Upload Folders" section.
		add_action( 'admin_init', [ $this, 'mediafolders_register_setting' ], 11 );

		add_action( 'rest_api_init', [ $this, 'mediafolders_register_route' ] );
	}

	public function mediafolders_register_setting() {
		register_setting(
			'media',
			'mediafolders_creators',
			[
				'type'              => 'string',
				'default'           => 'administrators',
				'sanitize_callback' => [ $this, 'mediafolders_sanitize_creators' ],
			]
		);

		add_settings_field(
			'mediafolders_creators',
			__( 'Who can create folders', 'media-folders-lite' ),
			[ $this, 'mediafolders_creators_callback' ],
			'media',
			'mediafolders_section'
		);
	}

	/**
	 * @param mixed $value Raw value from the settings form.
	 * @return string One of the keys of mediafolders_creator_levels().
	 */
	public function mediafolders_sanitize_creators( $value ) {
		$value = is_string( $value ) ? $value : '';

		return array_key_exists( $value, mediafolders_creator_levels() ) ? $value : 'administrators';
	}

	public function mediafolders_creators_callback() {
		$current = $this->mediafolders_sanitize_creators( get_option( 'mediafolders_creators', 'administrators' ) );
		?>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Who can create folders', 'media-folders-lite' ); ?></legend>
			<?php foreach ( mediafolders_creator_levels() as $key => $level ) : ?>
				<label>
					<input type="radio" name="mediafolders_creators" value="<?php echo esc_attr( $key ); ?>" <?php checked( $key, $current ); ?> />
					<?php echo esc_html( $level[1] ); ?>
				</label>
				<br />
			<?php endforeach; ?>
			<p class="description">
				<?php esc_html_e( 'They create folders with "New folder" in the folder selector, wherever files are uploaded. New folders are added to the list above.', 'media-folders-lite' ); ?>
			</p>
		</fieldset>
		<p class="description">
			<?php
			// The credit closes the section of the plugin (it was below the folder list until 1.2.0).
			/* translators: %s: plugin author name */
			echo esc_html( sprintf( __( 'Developed by %s', 'media-folders-lite' ), 'jbulies' ) );
			?>
		</p>
		<?php
	}

	public function mediafolders_register_route() {
		register_rest_route(
			'media-folders-lite/v1',
			'/folders',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'mediafolders_create_folder' ],
				'permission_callback' => 'mediafolders_current_user_can_create',
				'args'                => [
					'parent' => [
						'type'    => 'string',
						'default' => '',
					],
					'name'   => [
						'type'     => 'string',
						'required' => true,
					],
				],
			]
		);
	}

	/**
	 * Creates a folder inside another one (or in the uploads folder) and adds it to the list.
	 *
	 * @param WP_REST_Request $request Request with "parent" (a folder files can be uploaded to, or
	 *                                 an empty string) and "name" (one level, without slashes).
	 * @return WP_REST_Response|WP_Error The new folder and the updated list, or the reason it was not created.
	 */
	public function mediafolders_create_folder( $request ) {
		$parent = (string) $request['parent'];
		$raw    = (string) $request['name'];

		if ( '' !== $parent && ! in_array( $parent, mediafolders_get_upload_folders(), true ) ) {
			return $this->mediafolders_error( 'mediafolders_parent', __( 'The folder chosen in "Inside" is no longer in the list. Reload the page and try again.', 'media-folders-lite' ), 400 );
		}

		if ( false !== strpbrk( $raw, '/\\' ) ) {
			return $this->mediafolders_error( 'mediafolders_slash', __( 'The name cannot contain slashes. Choose where the folder goes in "Inside".', 'media-folders-lite' ), 400 );
		}

		$name = $this->mediafolders_clean_name( $raw );

		if ( '' === $name ) {
			return $this->mediafolders_error( 'mediafolders_name', __( 'Write a valid folder name.', 'media-folders-lite' ), 400 );
		}

		$path = '' === $parent ? $name : $parent . '/' . $name;

		if ( $this->mediafolders_length( $path ) > self::MAX_LENGTH ) {
			return $this->mediafolders_error( 'mediafolders_length', __( 'The folder path is too long. Use a shorter name.', 'media-folders-lite' ), 400 );
		}

		$upload = wp_upload_dir( null, false );

		if ( ! empty( $upload['error'] ) ) {
			return $this->mediafolders_error( 'mediafolders_uploads', $upload['error'], 500 );
		}

		$folders = mediafolders_get_upload_folders();

		// Already there: nothing to add (its folder is created again if it was removed from the server).
		if ( in_array( $path, $folders, true ) ) {
			wp_mkdir_p( $upload['basedir'] . '/' . $path );

			return rest_ensure_response(
				[
					'folder'  => $path,
					'existed' => true,
					'folders' => $folders,
				]
			);
		}

		// Same name with other letter case, or accents stored another way: on some servers
		// (Windows, macOS) it would be the same folder.
		$key = $this->mediafolders_compare_key( $path );

		foreach ( $folders as $folder ) {
			if ( $this->mediafolders_compare_key( $folder ) === $key ) {
				/* translators: %s: folder path */
				return $this->mediafolders_error( 'mediafolders_similar', sprintf( __( 'There is already a folder called "%s".', 'media-folders-lite' ), $folder ), 400 );
			}
		}

		if ( ! wp_mkdir_p( $upload['basedir'] . '/' . $path ) ) {
			return $this->mediafolders_error( 'mediafolders_mkdir', __( 'The server did not allow creating the folder. Check the permissions of the uploads folder.', 'media-folders-lite' ), 500 );
		}

		// The list as saved right now, so a folder added meanwhile by someone else is kept.
		$list = mediafolders_get_folders();

		if ( ! in_array( $path, $list, true ) ) {
			array_splice( $list, $this->mediafolders_position( $list, $parent ), 0, [ $path ] );
			update_option( 'mediafolders_option', implode( "\n", $list ) );
		}

		$folders = mediafolders_get_upload_folders();

		if ( ! in_array( $path, $folders, true ) ) {
			return $this->mediafolders_error( 'mediafolders_list', __( 'The folder was created on the server but could not be added to the list.', 'media-folders-lite' ), 500 );
		}

		$response = rest_ensure_response(
			[
				'folder'  => $path,
				'existed' => false,
				'folders' => $folders,
			]
		);
		$response->set_status( 201 );

		return $response;
	}

	/**
	 * Cleans one folder name with the same rules as the list of Settings > Media
	 * (MediaFoldersBuild::mediafolders_sanitize_folders), so it is saved exactly as typed.
	 *
	 * @param string $name Name typed by the user, without slashes.
	 * @return string Clean name, or an empty string if nothing valid is left.
	 */
	private function mediafolders_clean_name( $name ) {
		$name = wp_strip_all_tags( $name );
		$name = preg_replace( '/[<>:"|?*,;#%{}\x00-\x1F]/', '', $name );
		// One space between words: the folder of each upload is read with sanitize_text_field().
		$name = trim( (string) preg_replace( '/\s+/u', ' ', (string) $name ) );

		if ( class_exists( 'Normalizer' ) ) {
			$normalized = Normalizer::normalize( $name, Normalizer::FORM_C );
			$name       = false === $normalized ? $name : $normalized;
		}

		$name = sanitize_text_field( $name );

		return '.' === $name || '..' === $name ? '' : $name;
	}

	/**
	 * @param string $path Folder path.
	 * @return string The path in lowercase and in one Unicode form, to find names that only differ in that.
	 */
	private function mediafolders_compare_key( $path ) {
		if ( class_exists( 'Normalizer' ) ) {
			$normalized = Normalizer::normalize( $path, Normalizer::FORM_C );
			$path       = false === $normalized ? $path : $normalized;
		}

		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $path, 'UTF-8' ) : strtolower( $path );
	}

	/**
	 * @param string $path Folder path.
	 * @return int Length in characters.
	 */
	private function mediafolders_length( $path ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $path, 'UTF-8' ) : strlen( $path );
	}

	/**
	 * Where the new folder goes in the list: after its parent folder and its subfolders, or at
	 * the end for a folder in the uploads folder.
	 *
	 * @param string[] $list   Folders of Settings > Media.
	 * @param string   $parent Parent folder, or an empty string.
	 * @return int Position in the list.
	 */
	private function mediafolders_position( $list, $parent ) {
		$position = count( $list );

		if ( '' === $parent ) {
			return $position;
		}

		foreach ( $list as $index => $folder ) {
			if ( $folder === $parent || 0 === strpos( $folder, $parent . '/' ) ) {
				$position = $index + 1;
			}
		}

		return $position;
	}

	/**
	 * @param string $code    Error code.
	 * @param string $message Message for the user.
	 * @param int    $status  HTTP status.
	 * @return WP_Error
	 */
	private function mediafolders_error( $code, $message, $status ) {
		return new WP_Error( $code, $message, [ 'status' => $status ] );
	}
}

new MediaFoldersCreate();
