<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

class MediaFoldersFilter {

	public function __construct() {
		// Add media filter script.
		add_action( 'wp_enqueue_media', [ $this, 'mediafolders_enqueue_filter' ] );

		// Folder filter in the list view of the Media Library.
		add_action( 'restrict_manage_posts', [ $this, 'mediafolders_list_filter' ], 10, 2 );
	}

	/**
	 * Prints the folder filter next to the type and date filters of the Media Library list view.
	 *
	 * The select is named after the query var of the taxonomy, so the "Filter" button of WordPress
	 * sends it and WordPress filters the list by itself.
	 *
	 * @param string $post_type Post type of the list.
	 * @param string $which     Position of the table navigation (the Media Library uses "bar").
	 */
	public function mediafolders_list_filter( $post_type, $which = 'bar' ) {
		if ( 'attachment' !== $post_type || 'bar' !== $which ) {
			return;
		}

		$terms = get_terms( [
			'taxonomy'   => 'mediafolders-taxonomy',
			'hide_empty' => true,
		] );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return;
		}

		// Read-only: only selects the option that is already applied to the list.
		$current = sanitize_title( (string) filter_input( INPUT_GET, 'mediafolders-taxonomy' ) );
		?>
		<label for="mediafolders-list-filter" class="screen-reader-text"><?php esc_html_e( 'Filter by folder', 'media-folders-lite' ); ?></label>
		<select name="mediafolders-taxonomy" id="mediafolders-list-filter">
			<option value=""><?php esc_html_e( 'All folders', 'media-folders-lite' ); ?></option>
			<?php foreach ( $terms as $term ) : ?>
				<option value="<?php echo esc_attr( $term->slug ); ?>" <?php selected( $term->slug, $current ); ?>><?php echo esc_html( $term->name ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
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
