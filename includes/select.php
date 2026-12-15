<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Folder selector shared by every place where files are uploaded.
 *
 * The same selector appears below the upload button in Media > Add New, in the "Upload files"
 * tab of the media modal and inside the media blocks of the block editor (Image, Gallery,
 * Video, Audio, File, Cover...). The chosen folder is sent together with each upload, and the
 * last folder chosen is saved as a preference of the user, so every selector shows it.
 */
class MediaFoldersSelect {

	public function __construct() {
		// Last folder chosen by each user.
		add_action( 'init', [ $this, 'mediafolders_register_user_meta' ] );

		// Register script.
		add_action( 'init', [ $this, 'mediafolders_register_script' ] );

		// Enqueue script where files can be uploaded.
		add_action( 'enqueue_block_editor_assets', [ $this, 'mediafolders_enqueue_script' ] );
		add_action( 'wp_enqueue_media', [ $this, 'mediafolders_enqueue_script' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'mediafolders_enqueue_media_new' ] );

		// Styles of the selector inside the editor canvas (an iframe since WordPress 6.3).
		add_action( 'enqueue_block_assets', [ $this, 'mediafolders_enqueue_editor_style' ] );

		// Version 1.1.0 and earlier kept the selection in a cookie.
		add_action( 'admin_init', [ $this, 'mediafolders_migrate_cookie' ] );
	}

	public function mediafolders_register_user_meta() {
		register_meta(
			'user',
			'mediafolders_last_folder',
			[
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'mediafolders_validate_folder',
				'auth_callback'     => function () {
					return current_user_can( 'upload_files' );
				},
			]
		);
	}

	public function mediafolders_register_script() {
		wp_register_script(
			'mediafolders-select',
			MEDIAFOLDERS_PLUGIN_URL . 'assets/js/select.js',
			[ 'wp-api-fetch', 'wp-hooks', 'wp-element' ],
			MEDIAFOLDERS_VERSION,
			true
		);

		// Styles of the folder picker that select.js shows in place of the plain select.
		wp_register_style( 'mediafolders-picker', MEDIAFOLDERS_PLUGIN_URL . 'assets/css/picker.css', [], MEDIAFOLDERS_VERSION );
	}

	public function mediafolders_enqueue_script() {
		if ( ! current_user_can( 'upload_files' ) || wp_script_is( 'mediafolders-select', 'enqueued' ) ) {
			return;
		}

		wp_enqueue_script( 'mediafolders-select' );
		wp_enqueue_style( 'mediafolders-picker' );

		// Where the uploads folder is, as shown in the "New folder" form (wp-content/uploads).
		$upload  = wp_upload_dir( null, false );
		$basedir = wp_normalize_path( $upload['basedir'] );
		$root    = wp_normalize_path( untrailingslashit( ABSPATH ) ) . '/';
		$uploads = 0 === strpos( $basedir, $root ) ? substr( $basedir, strlen( $root ) ) : wp_basename( $basedir );

		$data = [
			'folders'   => mediafolders_get_upload_folders(),
			'current'   => mediafolders_get_last_folder(),
			'canCreate' => mediafolders_current_user_can_create(),
			'uploads'   => $uploads,
			'labels'    => [
				'folder'        => __( 'Folder', 'media-folders-lite' ),
				'default'       => __( '- Default', 'media-folders-lite' ),
				'folders'       => __( 'Folders', 'media-folders-lite' ),
				'search'        => __( 'Search folders', 'media-folders-lite' ),
				'noResults'     => __( 'No folders match your search.', 'media-folders-lite' ),
				'newFolder'     => __( 'New folder', 'media-folders-lite' ),
				'inside'        => __( 'Inside', 'media-folders-lite' ),
				'uploadsRoot'   => __( 'Main uploads folder', 'media-folders-lite' ),
				'name'          => __( 'Name', 'media-folders-lite' ),
				'create'        => __( 'Create folder', 'media-folders-lite' ),
				'creating'      => __( 'Creating...', 'media-folders-lite' ),
				'cancel'        => __( 'Cancel', 'media-folders-lite' ),
				'noSlash'       => __( 'The name cannot contain slashes. Choose where the folder goes in "Inside".', 'media-folders-lite' ),
				'created'       => __( 'Folder created and selected.', 'media-folders-lite' ),
				'existed'       => __( 'That folder already existed. It is now selected.', 'media-folders-lite' ),
				'createError'   => __( 'The folder could not be created.', 'media-folders-lite' ),
			],
		];

		wp_add_inline_script( 'mediafolders-select', 'var MediaFoldersSelectData = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Loads the styles of the folder selector of the media blocks inside the editor canvas.
	 * enqueue_block_assets also runs on the front end: only the editor needs them.
	 */
	public function mediafolders_enqueue_editor_style() {
		if ( ! is_admin() || ! current_user_can( 'upload_files' ) ) {
			return;
		}

		wp_enqueue_style( 'mediafolders-editor', MEDIAFOLDERS_PLUGIN_URL . 'assets/css/editor.css', [], MEDIAFOLDERS_VERSION );
		wp_enqueue_style( 'mediafolders-picker' );
	}

	// Media > Add New uses its own uploader, without the media modal.
	public function mediafolders_enqueue_media_new( $hook_suffix ) {
		if ( 'media-new.php' === $hook_suffix ) {
			$this->mediafolders_enqueue_script();
		}
	}

	/**
	 * Moves the folder kept in the old selection cookie to the user preference, then deletes the cookie.
	 */
	public function mediafolders_migrate_cookie() {
		$cookie = filter_input( INPUT_COOKIE, 'mediafolders_cookie' );

		if ( null === $cookie || headers_sent() ) {
			return;
		}

		$user_id = get_current_user_id();

		if ( $user_id && current_user_can( 'upload_files' ) && ! metadata_exists( 'user', $user_id, 'mediafolders_last_folder' ) ) {
			update_user_meta( $user_id, 'mediafolders_last_folder', mediafolders_validate_folder( $cookie ) );
		}

		setcookie( 'mediafolders_cookie', '', time() - YEAR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN );
	}
}

new MediaFoldersSelect();
