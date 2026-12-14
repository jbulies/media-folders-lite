<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

class MediaFolders {

	public function __construct() {
		// Before upload: browser uploads (wp_handle_upload) and REST/API uploads of raw file data (wp_handle_sideload).
		add_filter( 'wp_handle_upload_prefilter', [ $this, 'mediafolders_add_upload_dir_filter' ] );
		add_filter( 'wp_handle_sideload_prefilter', [ $this, 'mediafolders_add_upload_dir_filter' ] );

		// After upload (WordPress applies this filter to both kinds of upload).
		add_filter( 'wp_handle_upload', [ $this, 'mediafolders_remove_upload_dir_filter' ] );

		// Create folders
		add_action( 'add_option_mediafolders_option', [ $this, 'mediafolders_create_folders' ] );
		add_action( 'update_option_mediafolders_option', [ $this, 'mediafolders_create_folders' ] );
	}

	// Only uploads that carry a folder chosen in a folder selector go to a custom folder.
	public function mediafolders_add_upload_dir_filter( $file ) {
		if ( '' !== mediafolders_get_selected_folder() ) {
			add_filter( 'upload_dir', [ $this, 'mediafolders_upload_dir' ] );
		}

		return $file;
	}

	public function mediafolders_remove_upload_dir_filter( $file ) {
		remove_filter( 'upload_dir', [ $this, 'mediafolders_upload_dir' ] );

		return $file;
	}

	public function mediafolders_create_folders() {
		$upload = wp_upload_dir( null, false );

		foreach ( mediafolders_get_folders() as $folder ) {
			wp_mkdir_p( $upload['basedir'] . '/' . $folder );
		}
	}

	public function mediafolders_upload_dir( $dirs ) {
		$selected_folder = mediafolders_get_selected_folder();

		if ( '' === $selected_folder ) {
			return $dirs;
		}

		$dirs['subdir'] = '/' . $selected_folder;
		$dirs['path']   = $dirs['basedir'] . '/' . $selected_folder;
		$dirs['url']    = $dirs['baseurl'] . '/' . $selected_folder;

		return $dirs;
	}
}

new MediaFolders();
