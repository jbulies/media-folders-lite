<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

class MediaFoldersFilter {

	public function __construct() {
		// Add media filter script.
		add_action( 'wp_enqueue_media', [ $this, 'mediafolders_enqueue_filter' ] );
	}

	function mediafolders_enqueue_filter() {
		wp_enqueue_script(
			'mediafolders-filter',
			MEDIAFOLDERS_PLUGIN_URL . 'assets/js/filter.js',
			[ 'media-editor', 'media-views' ],
			MEDIAFOLDERS_VERSION,
			true
		);

		$terms = get_terms( [
			'taxonomy'   => 'mediafolders-taxonomy',
			'hide_empty' => true,
		] );

		// Load 'terms' into a JavaScript variable that filter.js has access to.
		wp_localize_script( 'mediafolders-filter', 'MediaLibraryTaxonomyFilterData', [
			'filter' => [
				'mediafolders-taxonomy' => [
					'data'  => is_wp_error( $terms ) ? [] : $terms,
					'label' => __( 'All folders', 'media-folders-lite' ),
				],
			],
		] );
	}
}

new MediaFoldersFilter();
