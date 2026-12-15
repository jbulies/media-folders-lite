<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Gives a folder label to the files that have none: files uploaded before the plugin was
 * installed, while it was not active, or before it was deleted and installed again. It works in
 * batches, in the background (WP-Cron), so a large Media Library never slows a page down.
 *
 * Files labeled "- Default" are checked too: their label becomes their folder when files can now
 * be uploaded to that folder (for example, the folder list was written again after installing the
 * plugin again). A folder label is never removed or changed, and only labels change: files and
 * their URLs are never touched.
 *
 * It starts on activation, when the folder list changes, and on the first visit to the admin
 * area if it never ran on the site (updates from 1.2.0, network activation).
 */
class MediaFoldersRelabel {

	const HOOK   = 'mediafolders_relabel';
	const OPTION = 'mediafolders_relabel';
	const LOCK   = 'mediafolders_relabel_lock';
	const BATCH  = 200;

	public function __construct() {
		add_action( self::HOOK, [ $this, 'mediafolders_run' ] );

		// The folder list changed: some "- Default" files may be in a folder that can now be chosen.
		add_action( 'add_option_mediafolders_option', [ __CLASS__, 'mediafolders_start' ] );
		add_action( 'update_option_mediafolders_option', [ __CLASS__, 'mediafolders_start' ] );

		add_action( 'admin_init', [ $this, 'mediafolders_admin_check' ] );
		add_action( 'admin_notices', [ $this, 'mediafolders_notice' ] );

		// Only the files after the last one checked.
		add_filter( 'posts_where', [ $this, 'mediafolders_where' ], 10, 2 );
	}

	/**
	 * Starts checking the files from the first one. A run already working stops at its next batch.
	 */
	public static function mediafolders_start() {
		update_option(
			self::OPTION,
			[
				'run'    => uniqid( '', true ),
				'cursor' => 0,
			],
			false
		);

		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time(), self::HOOK );
		}
	}

	/**
	 * Starts the labeling if it never ran on this site, and keeps it going if WP-Cron does not run.
	 */
	public function mediafolders_admin_check() {
		$state = $this->mediafolders_state();

		if ( false === $state ) {
			self::mediafolders_start();
			return;
		}

		if ( ! is_array( $state ) || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$next = wp_next_scheduled( self::HOOK );

		if ( ! $next ) {
			// A run stopped without scheduling the next one (a PHP error, for example).
			if ( ! get_transient( self::LOCK ) ) {
				wp_schedule_single_event( time(), self::HOOK );
			}
		} elseif ( $next < time() - 10 * MINUTE_IN_SECONDS ) {
			// WP-Cron does not run on this site: a short batch on each visit of an administrator.
			$this->mediafolders_run( 2 );
		}
	}

	/**
	 * Tells administrators, on the Media Library, that existing files are being labeled.
	 */
	public function mediafolders_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'upload' !== $screen->id || ! current_user_can( 'manage_options' ) || ! is_array( $this->mediafolders_state() ) ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p><?php esc_html_e( 'Media Folders Lite is adding folder labels to your existing files in the background. In a few minutes the folder filter will show all of them.', 'media-folders-lite' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Labels files in batches for a few seconds, then schedules the rest.
	 *
	 * @param int $budget Seconds to work before leaving the rest for the next run.
	 */
	public function mediafolders_run( $budget = 10 ) {
		$state = $this->mediafolders_state();

		if ( ! is_array( $state ) || get_transient( self::LOCK ) ) {
			return;
		}

		set_transient( self::LOCK, 1, 2 * MINUTE_IN_SECONDS );

		$started  = microtime( true );
		$defaults = $this->mediafolders_default_terms();
		$terms    = [];
		$finished = false;
		$replaced = false;

		wp_defer_term_counting( true );

		do {
			$ids = $this->mediafolders_batch( (int) $state['cursor'], $defaults );

			if ( ! $ids ) {
				$finished = true;
				break;
			}

			update_object_term_cache( $ids, 'attachment' );
			update_postmeta_cache( $ids );

			foreach ( $ids as $id ) {
				$this->mediafolders_label( (int) $id, $defaults, $terms );
			}

			$state['cursor'] = (int) end( $ids );

			// The folder list changed meanwhile: a new run starts again from the first file.
			if ( ! $this->mediafolders_same_run( $state ) ) {
				$replaced = true;
				break;
			}

			update_option( self::OPTION, $state, false );
		} while ( microtime( true ) - $started < $budget );

		wp_defer_term_counting( false );
		delete_transient( self::LOCK );

		if ( $finished && $this->mediafolders_same_run( $state ) ) {
			update_option( self::OPTION, 'done', false );
		} elseif ( ( ! $finished || $replaced ) && ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time(), self::HOOK );
		}
	}

	/**
	 * @param string   $where SQL WHERE clause.
	 * @param WP_Query $query Query.
	 * @return string The clause, limited to files after the cursor for the queries of this class.
	 */
	public function mediafolders_where( $where, $query ) {
		$after = $query->get( 'mediafolders_after' );

		if ( '' !== $after && null !== $after ) {
			global $wpdb;
			$where .= $wpdb->prepare( " AND {$wpdb->posts}.ID > %d", (int) $after );
		}

		return $where;
	}

	/**
	 * @return array|string|false The running state, "done", or false if it never ran on this site.
	 */
	private function mediafolders_state() {
		// Another request (WP-Cron) may have changed it: read it from the database.
		wp_cache_delete( self::OPTION, 'options' );

		return get_option( self::OPTION, false );
	}

	/**
	 * @param array $state State of this run.
	 * @return bool Whether this run is still the current one.
	 */
	private function mediafolders_same_run( $state ) {
		$now = $this->mediafolders_state();

		return is_array( $now ) && isset( $now['run'] ) && $now['run'] === $state['run'];
	}

	/**
	 * IDs of the "- Default" labels: the untranslated one and the one in the language of the site.
	 *
	 * @return int[]
	 */
	private function mediafolders_default_terms() {
		$ids = [];

		foreach ( array_unique( [ '- Default', __( '- Default', 'media-folders-lite' ) ] ) as $name ) {
			$id = mediafolders_get_term_id( $name, false );

			if ( $id ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	/**
	 * Next files to check: without a folder label or with a "- Default" one, after the cursor.
	 *
	 * @param int   $cursor   ID of the last file checked.
	 * @param int[] $defaults IDs of the "- Default" labels.
	 * @return int[] File IDs, in order.
	 */
	private function mediafolders_batch( $cursor, $defaults ) {
		$tax_query = [
			[
				'taxonomy' => 'mediafolders-taxonomy',
				'operator' => 'NOT EXISTS',
			],
		];

		if ( $defaults ) {
			$tax_query = [
				'relation' => 'OR',
				$tax_query[0],
				[
					'taxonomy'         => 'mediafolders-taxonomy',
					'field'            => 'term_id',
					'terms'            => $defaults,
					'include_children' => false,
				],
			];
		}

		$query = new WP_Query(
			[
				'post_type'              => 'attachment',
				'post_status'            => 'any',
				'fields'                 => 'ids',
				'posts_per_page'         => self::BATCH,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'suppress_filters'       => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'mediafolders_after'     => $cursor,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Background batches of 200 files.
				'tax_query'              => $tax_query,
			]
		);

		return array_map( 'intval', $query->posts );
	}

	/**
	 * Gives a file the label of its folder, unless it already has a folder label.
	 *
	 * @param int   $post_id  File ID.
	 * @param int[] $defaults IDs of the "- Default" labels.
	 * @param array $terms    Term IDs already looked up in this run, by label.
	 */
	private function mediafolders_label( $post_id, $defaults, &$terms ) {
		$label   = mediafolders_attachment_label( $post_id );
		$current = get_the_terms( $post_id, 'mediafolders-taxonomy' );
		$current = is_array( $current ) ? array_map( 'intval', wp_list_pluck( $current, 'term_id' ) ) : [];

		if ( $current ) {
			// Already a folder label, or "- Default" that stays "- Default" (in any language): keep it.
			if ( mediafolders_is_default_label( $label ) || array_diff( $current, $defaults ) ) {
				return;
			}
		}

		if ( ! isset( $terms[ $label ] ) ) {
			$terms[ $label ] = mediafolders_get_term_id( $label );
		}

		if ( $terms[ $label ] ) {
			wp_set_object_terms( $post_id, $terms[ $label ], 'mediafolders-taxonomy' );
		}
	}
}

new MediaFoldersRelabel();
