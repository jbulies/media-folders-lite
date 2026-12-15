<?php

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

class MediaFoldersFilter {

	public function __construct() {
		// Add media filter script.
		add_action( 'wp_enqueue_media', [ $this, 'mediafolders_enqueue_filter' ] );

		// Folder filter in the list view of the Media Library.
		add_action( 'restrict_manage_posts', [ $this, 'mediafolders_list_filter' ], 10, 2 );

		// Filtering by a folder also shows the files of its subfolders.
		add_filter( 'ajax_query_attachments_args', [ $this, 'mediafolders_grid_query' ] );
		add_action( 'pre_get_posts', [ $this, 'mediafolders_list_query' ] );
	}

	/**
	 * Options of the folder filter, in tree order: "- Default" first, then each folder
	 * followed by its subfolders, indented. Each one shows how many files it has, its
	 * subfolders included, because filtering by a folder also shows its subfolders.
	 *
	 * Only folders with files are listed. A folder without files of its own is still listed
	 * when a subfolder has files, so the tree makes sense; its value is "folder:" and its path,
	 * because it has no label (term) to filter by.
	 *
	 * @return array[] Options, each one with 'value' and 'text'.
	 */
	public static function mediafolders_filter_options() {
		$terms = get_terms( [
			'taxonomy'   => 'mediafolders-taxonomy',
			'hide_empty' => true,
		] );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return [];
		}

		$default = null;
		$nodes   = [ '' => [ 'slug' => '', 'count' => 0, 'children' => [] ] ];

		foreach ( $terms as $term ) {
			// "- Default" and its translation are the same thing: one option for both.
			if ( mediafolders_is_default_label( $term->name ) ) {
				$default = [
					'value' => $default ? $default['value'] : $term->slug,
					'count' => ( $default ? $default['count'] : 0 ) + (int) $term->count,
				];
				continue;
			}

			$path = self::mediafolders_clean_path( $term->name );

			if ( '' === $path ) {
				continue;
			}

			// The folder and every parent of it, so its branch can be shown.
			$parent = '';
			foreach ( explode( '/', $path ) as $segment ) {
				$node = '' === $parent ? $segment : $parent . '/' . $segment;

				if ( ! isset( $nodes[ $node ] ) ) {
					$nodes[ $node ]                  = [ 'slug' => '', 'count' => 0, 'children' => [] ];
					$nodes[ $parent ]['children'][] = $node;
				}

				$nodes[ $node ]['count'] += (int) $term->count;
				$parent                   = $node;
			}

			$nodes[ $path ]['slug'] = $term->slug;
		}

		$options = [];

		if ( $default ) {
			$options[] = [
				'value' => $default['value'],
				'text'  => self::mediafolders_option_text( __( '- Default', 'media-folders-lite' ), $default['count'], 0 ),
			];
		}

		// Folders keep the order of the folder list; folders no longer in the list go after them.
		$order = array_flip( mediafolders_get_upload_folders() );
		$sort  = static function ( $a, $b ) use ( $order ) {
			if ( isset( $order[ $a ], $order[ $b ] ) ) {
				return $order[ $a ] <=> $order[ $b ];
			}
			if ( isset( $order[ $a ] ) !== isset( $order[ $b ] ) ) {
				return isset( $order[ $a ] ) ? -1 : 1;
			}
			return strnatcasecmp( $a, $b );
		};

		$add = static function ( $parent, $level ) use ( &$add, &$options, $nodes, $sort ) {
			$children = $nodes[ $parent ]['children'];
			usort( $children, $sort );

			foreach ( $children as $path ) {
				$name      = '' === $parent ? $path : substr( $path, strlen( $parent ) + 1 );
				$options[] = [
					'value' => '' !== $nodes[ $path ]['slug'] ? $nodes[ $path ]['slug'] : 'folder:' . $path,
					'text'  => self::mediafolders_option_text( $name, $nodes[ $path ]['count'], $level ),
				];
				$add( $path, $level + 1 );
			}
		};
		$add( '', 0 );

		return $options;
	}

	/**
	 * Text of a filter option: indented by level, like the categories of WordPress, with the
	 * number of files.
	 *
	 * @param string $name  Folder name.
	 * @param int    $count Number of files.
	 * @param int    $level Depth in the tree, 0 for the top.
	 * @return string
	 */
	private static function mediafolders_option_text( $name, $count, $level ) {
		return str_repeat( "\u{00A0}", 3 * $level ) . $name . ' (' . number_format_i18n( $count ) . ')';
	}

	/**
	 * A folder path as text, without empty parts (a doubled or trailing slash). WordPress saves
	 * label names with HTML entities ("A&amp;B"): they are decoded, so names are escaped only once.
	 *
	 * @param string $path Folder path.
	 * @return string
	 */
	private static function mediafolders_clean_path( $path ) {
		$path = html_entity_decode( (string) $path, ENT_QUOTES, 'UTF-8' );

		return implode( '/', array_filter( explode( '/', $path ), 'strlen' ) );
	}

	/**
	 * Labels (term IDs) a filter value shows: the folder and all its subfolders.
	 *
	 * @param string $value Filter value: the slug of a label, or "folder:" and a path.
	 * @return int[]|null Term IDs (empty when nothing matches), or null when the value is not
	 *                    a folder of the plugin, so the query is left as it is.
	 */
	public static function mediafolders_filter_terms( $value ) {
		$value = (string) $value;

		if ( '' === $value ) {
			return null;
		}

		$terms = get_terms( [
			'taxonomy'   => 'mediafolders-taxonomy',
			'hide_empty' => false,
		] );

		if ( is_wp_error( $terms ) ) {
			return null;
		}

		if ( 0 === strpos( $value, 'folder:' ) ) {
			$path = self::mediafolders_clean_path( substr( $value, 7 ) );
		} else {
			$match = wp_list_filter( $terms, [ 'slug' => $value ] );

			if ( ! $match ) {
				return null;
			}

			$name = reset( $match )->name;

			// The default path has no subfolders, but "- Default" may also exist translated.
			if ( mediafolders_is_default_label( $name ) ) {
				$ids = [];
				foreach ( $terms as $term ) {
					if ( mediafolders_is_default_label( $term->name ) ) {
						$ids[] = (int) $term->term_id;
					}
				}
				return $ids;
			}

			$path = self::mediafolders_clean_path( $name );
		}

		if ( '' === $path ) {
			return [];
		}

		$ids = [];
		foreach ( $terms as $term ) {
			if ( mediafolders_is_default_label( $term->name ) ) {
				continue;
			}

			$name = self::mediafolders_clean_path( $term->name );

			if ( $name === $path || 0 === strpos( $name, $path . '/' ) ) {
				$ids[] = (int) $term->term_id;
			}
		}

		return $ids;
	}

	/**
	 * Changes a query by folder into a query by the folder and its subfolders.
	 *
	 * @param array  $query Query arguments.
	 * @param string $value Filter value.
	 * @return array
	 */
	private static function mediafolders_expand_query( $query, $value ) {
		$ids = self::mediafolders_filter_terms( $value );

		if ( null === $ids ) {
			return $query;
		}

		unset( $query['mediafolders-taxonomy'] );

		if ( ! $ids ) {
			// Nothing to show (an empty tax query would show every file).
			$query['post__in'] = [ 0 ];
			return $query;
		}

		$tax_query   = isset( $query['tax_query'] ) && is_array( $query['tax_query'] ) ? $query['tax_query'] : [];
		$tax_query[] = [
			'taxonomy'         => 'mediafolders-taxonomy',
			'field'            => 'term_id',
			'terms'            => $ids,
			'include_children' => false,
		];
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- The folder filter, the same query WordPress makes for the taxonomy.
		$query['tax_query'] = $tax_query;

		return $query;
	}

	/**
	 * Folder filter of the grid view and the media window.
	 *
	 * @param array $query Query arguments of the media window.
	 * @return array
	 */
	public function mediafolders_grid_query( $query ) {
		if ( empty( $query['mediafolders-taxonomy'] ) || ! is_string( $query['mediafolders-taxonomy'] ) ) {
			return $query;
		}

		return self::mediafolders_expand_query( $query, $query['mediafolders-taxonomy'] );
	}

	/**
	 * Folder filter of the list view.
	 *
	 * @param WP_Query $query Query of the list.
	 */
	public function mediafolders_list_query( $query ) {
		global $pagenow;

		if ( ! is_admin() || ! $query->is_main_query() || 'upload.php' !== $pagenow || '' === (string) $query->get( 'mediafolders-taxonomy' ) ) {
			return;
		}

		// Read-only: the value of the filter, as sent (WordPress changes spaces into "+").
		$value = filter_input( INPUT_GET, 'mediafolders-taxonomy' );
		$value = is_string( $value ) ? sanitize_text_field( $value ) : '';

		$vars = self::mediafolders_expand_query( [
			'mediafolders-taxonomy' => $value,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Keeps the tax query the list already has.
			'tax_query'             => $query->get( 'tax_query' ),
		], $value );

		if ( isset( $vars['mediafolders-taxonomy'] ) ) {
			return;
		}

		$query->set( 'mediafolders-taxonomy', '' );
		foreach ( [ 'tax_query', 'post__in' ] as $key ) {
			if ( isset( $vars[ $key ] ) ) {
				$query->set( $key, $vars[ $key ] );
			}
		}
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

		$options = self::mediafolders_filter_options();

		if ( ! $options ) {
			return;
		}

		// Read-only: only selects the option that is already applied to the list.
		$current = sanitize_text_field( (string) filter_input( INPUT_GET, 'mediafolders-taxonomy' ) );
		?>
		<label for="mediafolders-list-filter" class="screen-reader-text"><?php esc_html_e( 'Filter by folder', 'media-folders-lite' ); ?></label>
		<select name="mediafolders-taxonomy" id="mediafolders-list-filter">
			<option value=""><?php esc_html_e( 'All folders', 'media-folders-lite' ); ?></option>
			<?php foreach ( $options as $option ) : ?>
				<option value="<?php echo esc_attr( $option['value'] ); ?>" <?php selected( $option['value'], $current ); ?>><?php echo esc_html( $option['text'] ); ?></option>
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

		// The media window inserts the text of each option as HTML: escape it here.
		$options = array_map( static function ( $option ) {
			$option['text'] = esc_html( $option['text'] );
			return $option;
		}, self::mediafolders_filter_options() );

		// Load the options into a JavaScript variable that filter.js has access to.
		wp_localize_script( 'mediafolders-filter', 'MediaLibraryTaxonomyFilterData', [
			'filter'        => [
				'mediafolders-taxonomy' => [
					'data'        => $options,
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
