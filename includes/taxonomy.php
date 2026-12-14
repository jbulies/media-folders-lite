<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

class MediaFoldersTaxonomy {

	public function __construct() {
		// Register new taxonomy to apply to attachments
		add_action( 'init', [ $this, 'mediafolders_add_taxonomy' ] );

		// Set term on upload
		add_action( 'add_attachment', [ $this, 'mediafolders_set_attachment_folder' ] );

		// Fix default term
		add_action( 'admin_init', [ $this, 'mediafolders_fix_default_term' ] );

		// Remove unused terms when an attachment is deleted
		add_action( 'deleted_post', [ $this, 'mediafolders_after_delete_post' ], 10, 2 );
	}

	// Register new taxonomy to apply to attachments
	public function mediafolders_add_taxonomy() {

		$args = [
			'public'                => false,
			'show_ui'               => false,
			'show_in_rest'          => false,
			'show_admin_column'     => false,
			'rewrite'               => false,
			'update_count_callback' => '_update_generic_term_count',
		];

		register_taxonomy( 'mediafolders-taxonomy', 'attachment', $args );
	}

	/**
	 * Assigns the folder term from the place where the file was actually stored, so the
	 * Media Library filter always matches the real location, whatever the upload route
	 * (Media Library, block editor, REST API, mobile apps or other plugins).
	 *
	 * @param int $post_id Attachment ID.
	 */
	public function mediafolders_set_attachment_folder( $post_id ) {
		$file   = (string) get_post_meta( $post_id, '_wp_attached_file', true );
		$folder = '' !== $file ? dirname( $file ) : '';

		if ( ! in_array( $folder, mediafolders_get_folders(), true ) ) {
			$folder = __( '- Default', 'media-folders-lite' );
		}

		$term_id = mediafolders_get_term_id( $folder );

		if ( $term_id ) {
			wp_set_object_terms( $post_id, $term_id, 'mediafolders-taxonomy' );
		}
	}

	// Remove unused terms after deleting an attachment
	public function mediafolders_after_delete_post( $post_id, $post = null ) {
		if ( $post instanceof WP_Post && 'attachment' !== $post->post_type ) {
			return;
		}

		$this->mediafolders_remove_unused_term();
	}

	// Remove unused terms
	public function mediafolders_remove_unused_term() {

		$terms = get_terms( [
			'taxonomy'   => 'mediafolders-taxonomy',
			'hide_empty' => false,
		] );

		if ( is_wp_error( $terms ) ) {
			return;
		}

		foreach ( $terms as $term ) {
			if ( 0 === (int) $term->count ) {
				wp_delete_term( $term->term_id, 'mediafolders-taxonomy' );
			}
		}
	}

	// In Media Folders Lite, the WordPress localization API is implemented to perform the translations,
	// but what would happen if the user downloads the plugin without translations, uses it and then downloads the translations?
	// The result would be that the user would have two terms (- Default) one translated and one not.
	// For a specific case like that we apply the following correction.
	public function mediafolders_fix_default_term() {

		$default = __( '- Default', 'media-folders-lite' );

		if ( '- Default' === $default ) {
			return;
		}

		// Only when both labels exist: the untranslated one and the translated one.
		$term_default    = mediafolders_get_term_id( '- Default', false );
		$term_translated = mediafolders_get_term_id( $default, false );

		if ( ! $term_default || ! $term_translated ) {
			return;
		}

		$posts = get_posts( [
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'numberposts' => -1,
			'fields'      => 'ids',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Only runs while both terms exist (one-time migration).
			'tax_query'   => [
				[
					'taxonomy' => 'mediafolders-taxonomy',
					'field'    => 'term_id',
					'terms'    => $term_default,
				],
			],
		] );

		foreach ( $posts as $post_id ) {
			wp_set_object_terms( $post_id, $term_translated, 'mediafolders-taxonomy' );
		}

		$this->mediafolders_remove_unused_term();
	}
}

new MediaFoldersTaxonomy();
