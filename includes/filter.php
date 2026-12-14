<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

class MediaFoldersFilter {

	public function __construct() {
		// Add media filter script.
		add_action( 'wp_enqueue_media', [ $this, 'mediafolders_enqueue_filter' ] );
	}

	public function mediafolders_enqueue_filter() {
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
			'filter'        => [
				'mediafolders-taxonomy' => [
					'data'        => is_wp_error( $terms ) ? [] : $terms,
					'label'       => __( 'All folders', 'media-folders-lite' ),
					'filterLabel' => __( 'Filter by folder', 'media-folders-lite' ),
				],
			],
			// WordPress 7.0 changed the filter bar of the media window (visible labels, grid layout).
			'legacyToolbar' => ! is_wp_version_compatible( '7.0' ),
		] );
	}
}

new MediaFoldersFilter();
