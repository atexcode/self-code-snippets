<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SCS_Admin {
	private static $page_hooks = array();

	public static function register_menu() {
		self::$page_hooks[] = add_menu_page(
			__( 'Self Code Snippets', 'self-code-snippets' ),
			__( 'Code Snippets', 'self-code-snippets' ),
			'manage_options',
			'self-code-snippets',
			array( __CLASS__, 'render_page' ),
			'dashicons-editor-code',
			58
		);

		self::$page_hooks[] = add_submenu_page(
			'self-code-snippets',
			__( 'Add New Snippet', 'self-code-snippets' ),
			__( 'Add New', 'self-code-snippets' ),
			'manage_options',
			'self-code-snippets-new',
			array( __CLASS__, 'render_editor' )
		);
	}

	public static function enqueue_assets( $hook ) {
		if ( ! in_array( $hook, self::$page_hooks, true ) ) {
			return;
		}

		$editor = wp_enqueue_code_editor( array( 'type' => 'text/html' ) );
		wp_enqueue_script( 'wp-theme-plugin-editor' );
		wp_enqueue_style( 'wp-codemirror' );

		wp_enqueue_style(
			'scs-admin',
			plugin_dir_url( __FILE__ ) . '../assets/scs-admin.css',
			array(),
			Self_Code_Snippets::VERSION
		);
		wp_enqueue_script(
			'scs-admin',
			plugin_dir_url( __FILE__ ) . '../assets/scs-admin.js',
			array( 'jquery' ),
			Self_Code_Snippets::VERSION,
			true
		);

		wp_localize_script(
			'scs-admin',
			'SCSAdmin',
			array(
				'codeEditor' => $editor,
				'modes'      => self::get_editor_modes(),
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'scs_ajax_save' ),
			)
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$stats = self::get_stats();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only params.
		$paged = isset( $_GET['scs_page'] ) ? max( 1, absint( $_GET['scs_page'] ) ) : 1;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only params.
		$search = isset( $_GET['scs_search'] ) ? sanitize_text_field( wp_unslash( $_GET['scs_search'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only params.
		$sort = isset( $_GET['scs_sort'] ) ? sanitize_key( wp_unslash( $_GET['scs_sort'] ) ) : 'date_desc';
		$per_page = 10;
		$snippets = self::get_snippets( $paged, $per_page, $search, $sort );
		$total = self::get_snippet_count( $search );
		$total_pages = (int) ceil( $total / $per_page );

		include plugin_dir_path( __FILE__ ) . '../views/admin-page.php';
	}

	public static function render_editor() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only params.
		$snippet_id = isset( $_GET['snippet_id'] ) ? absint( $_GET['snippet_id'] ) : 0;
		$snippet = null;
		if ( $snippet_id ) {
			$snippet = get_post( $snippet_id );
			if ( ! $snippet || Self_Code_Snippets::CPT !== $snippet->post_type ) {
				$snippet = null;
			}
		}

		include plugin_dir_path( __FILE__ ) . '../views/admin-editor.php';
	}

	public static function handle_save() {
		$snippet_id = self::save_from_request();
		$snippet_id = is_wp_error( $snippet_id ) ? 0 : $snippet_id;
		$redirect = $snippet_id ? 'self-code-snippets-new&saved=1&snippet_id=' . $snippet_id : 'self-code-snippets&saved=1';
		wp_safe_redirect( admin_url( 'admin.php?page=' . $redirect ) );
		exit;
	}

	public static function handle_ajax_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to save snippets.', 'self-code-snippets' ) ) );
		}

		check_ajax_referer( 'scs_ajax_save', 'nonce' );

		$snippet_id = self::save_from_request();
		if ( is_wp_error( $snippet_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unable to save snippet.', 'self-code-snippets' ) ) );
		}

		$item = get_post( $snippet_id );
		$stats = self::get_stats();

		ob_start();
		self::render_snippet_row( $item );
		$row_html = ob_get_clean();

		wp_send_json_success(
			array(
				'message'   => __( 'Snippet saved successfully.', 'self-code-snippets' ),
				'rowHtml'   => $row_html,
				'snippetId' => $snippet_id,
				'stats'     => $stats,
			)
		);
	}

	public static function handle_ajax_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to delete snippets.', 'self-code-snippets' ) ) );
		}

		check_ajax_referer( 'scs_ajax_save', 'nonce' );

		$snippet_id = isset( $_POST['snippetId'] ) ? absint( $_POST['snippetId'] ) : 0;
		if ( ! $snippet_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid snippet ID.', 'self-code-snippets' ) ) );
		}

		$snippet = get_post( $snippet_id );
		if ( ! $snippet || Self_Code_Snippets::CPT !== $snippet->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Snippet not found.', 'self-code-snippets' ) ) );
		}

		wp_delete_post( $snippet_id, true );
		$stats = self::get_stats();

		wp_send_json_success(
			array(
				'message' => __( 'Snippet deleted.', 'self-code-snippets' ),
				'stats'   => $stats,
			)
		);
	}

	public static function handle_ajax_toggle_snippet() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to update snippets.', 'self-code-snippets' ) ) );
		}

		check_ajax_referer( 'scs_ajax_save', 'nonce' );

		$snippet_id = isset( $_POST['snippetId'] ) ? absint( $_POST['snippetId'] ) : 0;
		if ( ! $snippet_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid snippet ID.', 'self-code-snippets' ) ) );
		}

		$snippet = get_post( $snippet_id );
		if ( ! $snippet || Self_Code_Snippets::CPT !== $snippet->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Snippet not found.', 'self-code-snippets' ) ) );
		}

		$current = 'publish' === $snippet->post_status ? 'active' : 'inactive';
		$new_status = 'active' === $current ? 'inactive' : 'active';
		$new_post_status = 'active' === $new_status ? 'publish' : 'draft';
		wp_update_post(
			array(
				'ID'          => $snippet_id,
				'post_status' => $new_post_status,
			)
		);

		if ( 'active' === $new_status ) {
			delete_post_meta( $snippet_id, 'scs_last_error' );
			delete_post_meta( $snippet_id, 'scs_last_error_time' );
		}

		$stats = self::get_stats();

		ob_start();
		self::render_snippet_row( get_post( $snippet_id ) );
		$row_html = ob_get_clean();

		wp_send_json_success(
			array(
				'message'   => __( 'Snippet status updated.', 'self-code-snippets' ),
				'status'    => $new_status,
				'rowHtml'   => $row_html,
				'snippetId' => $snippet_id,
				'stats'     => $stats,
			)
		);
	}

	public static function handle_ajax_fetch_snippets() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to access snippets.', 'self-code-snippets' ) ) );
		}

		check_ajax_referer( 'scs_ajax_save', 'nonce' );

		$paged = isset( $_POST['page'] ) ? max( 1, absint( $_POST['page'] ) ) : 1;
		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$sort = isset( $_POST['sort'] ) ? sanitize_key( wp_unslash( $_POST['sort'] ) ) : 'date_desc';
		$per_page = 10;

		$snippets = self::get_snippets( $paged, $per_page, $search, $sort );
		$total = self::get_snippet_count( $search );
		$total_pages = (int) ceil( $total / $per_page );

		ob_start();
		foreach ( $snippets as $item ) {
			self::render_snippet_row( $item );
		}
		$rows_html = ob_get_clean();

		$pagination_html = self::render_pagination_html( $paged, $total_pages, $search, $sort );

		wp_send_json_success(
			array(
				'rowsHtml'       => $rows_html,
				'paginationHtml' => $pagination_html,
			)
		);
	}

	public static function handle_ajax_fetch_pages() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to access pages.', 'self-code-snippets' ) ) );
		}

		check_ajax_referer( 'scs_ajax_save', 'nonce' );

		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$data = array();
		foreach ( $pages as $page ) {
			$data[] = array(
				'id'    => $page->ID,
				'label' => $page->post_title . ' (' . $page->post_name . ')',
			);
		}

		wp_send_json_success( array( 'pages' => $data ) );
	}

	private static function save_from_request() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'scs_forbidden', __( 'You do not have permission to save snippets.', 'self-code-snippets' ) );
		}

		if ( isset( $_POST['scs_nonce'] ) ) {
			check_admin_referer( 'scs_save_snippet', 'scs_nonce' );
		}

		$snippet_id   = isset( $_POST['scs_snippet_id'] ) ? absint( $_POST['scs_snippet_id'] ) : 0;
		$title        = isset( $_POST['scs_title'] ) ? sanitize_text_field( wp_unslash( $_POST['scs_title'] ) ) : '';
		$type         = isset( $_POST['scs_type'] ) ? sanitize_key( $_POST['scs_type'] ) : 'php';
		$status       = isset( $_POST['scs_status'] ) ? sanitize_key( $_POST['scs_status'] ) : 'inactive';
		$hook         = isset( $_POST['scs_hook'] ) ? sanitize_key( wp_unslash( $_POST['scs_hook'] ) ) : '';
		$custom_hook  = isset( $_POST['scs_custom_hook'] ) ? sanitize_key( wp_unslash( $_POST['scs_custom_hook'] ) ) : '';
		$location     = isset( $_POST['scs_location'] ) ? sanitize_key( wp_unslash( $_POST['scs_location'] ) ) : '';
		$custom_place = isset( $_POST['scs_custom_location'] ) ? sanitize_key( wp_unslash( $_POST['scs_custom_location'] ) ) : '';
		$priority     = isset( $_POST['scs_priority'] ) ? absint( $_POST['scs_priority'] ) : 10;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via sanitize_code().
		$code_raw     = isset( $_POST['scs_code'] ) ? wp_unslash( $_POST['scs_code'] ) : '';
		$condition    = isset( $_POST['scs_condition_type'] ) ? sanitize_key( wp_unslash( $_POST['scs_condition_type'] ) ) : '';
		$page_id      = isset( $_POST['scs_page_id'] ) ? absint( $_POST['scs_page_id'] ) : 0;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via sanitize_title().
		$slug_raw     = isset( $_POST['scs_custom_slug'] ) ? wp_unslash( $_POST['scs_custom_slug'] ) : '';

		$allowed_types = array( 'php', 'js', 'css', 'html' );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'php';
		}

		$hook = 'custom' === $hook ? $custom_hook : $hook;
		if ( '' === $hook ) {
			$hook = 'init';
		}
		if ( '' === $location ) {
			$location = 'head';
		}
		if ( 'custom' === $location && '' === $custom_place ) {
			$custom_place = 'wp_footer';
		}

		$code  = self::sanitize_code( $code_raw, $type );
		$pages = array();
		$slugs = array();
		$slug  = '';
		if ( 'page' === $condition && $page_id ) {
			$pages = array( $page_id );
		} elseif ( 'slug' === $condition ) {
			$slug = sanitize_title( $slug_raw );
			if ( $slug ) {
				$slugs = array( $slug );
			} else {
				$condition = '';
			}
		} else {
			$condition = '';
			$page_id = 0;
			$slug = '';
		}

		$post_status = 'active' === $status ? 'publish' : 'draft';
		$post_data = array(
			'post_title'  => $title ? $title : __( 'Untitled Snippet', 'self-code-snippets' ),
			'post_type'   => Self_Code_Snippets::CPT,
			'post_status' => $post_status,
		);

		if ( $snippet_id ) {
			$post_data['ID'] = $snippet_id;
			$snippet_id      = wp_update_post( $post_data, true );
		} else {
			$snippet_id = wp_insert_post( $post_data, true );
		}

		if ( is_wp_error( $snippet_id ) ) {
			return $snippet_id;
		}

		update_post_meta( $snippet_id, 'scs_type', $type );
		update_post_meta( $snippet_id, 'scs_hook', $hook );
		update_post_meta( $snippet_id, 'scs_location', $location );
		update_post_meta( $snippet_id, 'scs_custom_location', $custom_place );
		update_post_meta( $snippet_id, 'scs_priority', $priority );
		update_post_meta( $snippet_id, 'scs_code', $code );
		update_post_meta( $snippet_id, 'scs_pages', $pages );
		update_post_meta( $snippet_id, 'scs_slugs', $slugs );
		update_post_meta( $snippet_id, 'scs_condition_type', $condition );
		update_post_meta( $snippet_id, 'scs_page_id', $page_id );
		update_post_meta( $snippet_id, 'scs_custom_slug', $slug );

		if ( 'active' === $status ) {
			delete_post_meta( $snippet_id, 'scs_last_error' );
			delete_post_meta( $snippet_id, 'scs_last_error_time' );
		}
		delete_post_meta( $snippet_id, 'scs_status' );

		return $snippet_id;
	}

	private static function sanitize_code( $code, $type ) {
		$code = trim( (string) $code );

		if ( 'php' === $type ) {
			$code = preg_replace( '/^<\?php\s*/', '', $code );
			$code = preg_replace( '/\?>\s*$/', '', $code );
			return trim( $code );
		}

		if ( 'html' === $type ) {
			return wp_kses_post( $code );
		}

		return wp_kses( $code, array() );
	}

	private static function get_stats() {
		$counts = wp_count_posts( Self_Code_Snippets::CPT );
		$published = $counts && isset( $counts->publish ) ? (int) $counts->publish : 0;
		$draft = $counts && isset( $counts->draft ) ? (int) $counts->draft : 0;

		return array(
			'total'  => $published + $draft,
			'active' => $published,
		);
	}

	private static function get_snippets( $paged, $per_page, $search = '', $sort = 'date_desc' ) {
		$items = self::get_all_snippets();
		$items = self::filter_snippets( $items, $search );
		$items = self::sort_snippets( $items, $sort );

		$offset = max( 0, ( $paged - 1 ) * $per_page );
		return array_slice( $items, $offset, $per_page );
	}

	private static function get_snippet_count( $search = '' ) {
		if ( '' === $search ) {
			$counts = wp_count_posts( Self_Code_Snippets::CPT );
			$published = $counts && isset( $counts->publish ) ? (int) $counts->publish : 0;
			$draft = $counts && isset( $counts->draft ) ? (int) $counts->draft : 0;
			return $published + $draft;
		}

		$items = self::get_all_snippets();
		return count( self::filter_snippets( $items, $search ) );
	}

	private static function get_all_snippets() {
		return get_posts(
			array(
				'post_type'              => Self_Code_Snippets::CPT,
				'post_status'            => array( 'publish', 'draft' ),
				'posts_per_page'         => -1,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
	}

	private static function filter_snippets( array $items, $search ) {
		$needle = strtolower( trim( (string) $search ) );
		if ( '' === $needle ) {
			return $items;
		}

		$filtered = array();
		foreach ( $items as $item ) {
			if ( ! $item instanceof WP_Post ) {
				continue;
			}
			$haystack = self::get_snippet_search_text( $item );
			if ( false !== strpos( $haystack, $needle ) ) {
				$filtered[] = $item;
			}
		}

		return $filtered;
	}

	private static function get_snippet_search_text( WP_Post $item ) {
		$status = 'publish' === $item->post_status ? 'active' : 'inactive';
		$fields = array(
			$item->post_title,
			get_post_meta( $item->ID, 'scs_type', true ),
			get_post_meta( $item->ID, 'scs_location', true ),
			get_post_meta( $item->ID, 'scs_hook', true ),
			get_post_meta( $item->ID, 'scs_custom_location', true ),
			$status,
		);

		$fields = array_map(
			static function ( $value ) {
				return strtolower( (string) $value );
			},
			$fields
		);

		return implode( ' ', $fields );
	}

	private static function sort_snippets( array $items, $sort ) {
		$direction = 'asc';
		switch ( $sort ) {
			case 'date_desc':
				$direction = 'desc';
				$type = 'date';
				break;
			case 'date_asc':
				$type = 'date';
				break;
			case 'type_desc':
				$direction = 'desc';
				$type = 'type';
				break;
			case 'type_asc':
				$type = 'type';
				break;
			case 'place_desc':
				$direction = 'desc';
				$type = 'place';
				break;
			case 'place_asc':
				$type = 'place';
				break;
			case 'status_desc':
				$direction = 'desc';
				$type = 'status';
				break;
			case 'status_asc':
				$type = 'status';
				break;
			default:
				$direction = 'desc';
				$type = 'date';
				break;
		}

		usort(
			$items,
			static function ( $a, $b ) use ( $type, $direction ) {
				$value_a = self::get_sort_value( $a, $type );
				$value_b = self::get_sort_value( $b, $type );
				if ( $value_a === $value_b ) {
					return 0;
				}
				$is_asc = 'asc' === $direction;
				if ( $value_a < $value_b ) {
					return $is_asc ? -1 : 1;
				}
				return $is_asc ? 1 : -1;
			}
		);

		return $items;
	}

	private static function get_sort_value( WP_Post $item, $type ) {
		switch ( $type ) {
			case 'type':
				return strtolower( (string) get_post_meta( $item->ID, 'scs_type', true ) );
			case 'status':
				return 'publish' === $item->post_status ? 'active' : 'inactive';
			case 'place':
				$item_type = get_post_meta( $item->ID, 'scs_type', true );
				if ( 'php' === $item_type ) {
					return strtolower( (string) get_post_meta( $item->ID, 'scs_hook', true ) );
				}
				$location = get_post_meta( $item->ID, 'scs_location', true );
				if ( 'custom' === $location ) {
					$location = get_post_meta( $item->ID, 'scs_custom_location', true );
				}
				return strtolower( (string) $location );
			case 'date':
			default:
				return strtotime( (string) $item->post_date_gmt );
		}
	}

	private static function render_pagination_html( $paged, $total_pages, $search, $sort ) {
		if ( $total_pages <= 1 ) {
			return '';
		}

		ob_start();
		?>
		<div class="scs-pagination">
			<?php for ( $page_num = 1; $page_num <= $total_pages; $page_num++ ) : ?>
				<?php
				$page_url = add_query_arg(
					array(
						'page'       => 'self-code-snippets',
						'scs_page'   => $page_num,
						'scs_search' => $search,
						'scs_sort'   => $sort,
					),
					admin_url( 'admin.php' )
				);
				?>
				<a class="button <?php echo $page_num === $paged ? 'button-primary' : ''; ?>" href="<?php echo esc_url( $page_url ); ?>">
					<?php echo esc_html( $page_num ); ?>
				</a>
			<?php endfor; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function get_editor_modes() {
		return array(
			'php'  => 'text/x-php',
			'js'   => 'text/javascript',
			'css'  => 'text/css',
			'html' => 'text/html',
		);
	}

	public static function get_hook_options() {
		return array(
			'init'                 => __( 'init (Every request)', 'self-code-snippets' ),
			'wp'                   => __( 'wp', 'self-code-snippets' ),
			'wp_head'              => __( 'wp_head (Frontend head)', 'self-code-snippets' ),
			'wp_footer'            => __( 'wp_footer (Frontend footer)', 'self-code-snippets' ),
			'admin_init'           => __( 'admin_init', 'self-code-snippets' ),
			'admin_head'           => __( 'admin_head', 'self-code-snippets' ),
			'admin_footer'         => __( 'admin_footer', 'self-code-snippets' ),
			'wp_enqueue_scripts'   => __( 'wp_enqueue_scripts', 'self-code-snippets' ),
			'admin_enqueue_scripts'=> __( 'admin_enqueue_scripts', 'self-code-snippets' ),
			'template_redirect'    => __( 'template_redirect', 'self-code-snippets' ),
			'wp_loaded'            => __( 'wp_loaded', 'self-code-snippets' ),
			'custom'               => __( 'Custom hook', 'self-code-snippets' ),
		);
	}

	public static function get_location_options() {
		return array(
			'head'           => __( 'Head (wp_head)', 'self-code-snippets' ),
			'footer'         => __( 'Footer (wp_footer)', 'self-code-snippets' ),
			'before_content' => __( 'Before Content', 'self-code-snippets' ),
			'after_content'  => __( 'After Content', 'self-code-snippets' ),
			'custom'         => __( 'Custom Hook', 'self-code-snippets' ),
		);
	}

	public static function render_snippet_row( $item ) {
		if ( ! $item instanceof WP_Post ) {
			return;
		}

		$item_type = get_post_meta( $item->ID, 'scs_type', true );
		$item_status = 'publish' === $item->post_status ? 'active' : 'inactive';
		$item_hook = get_post_meta( $item->ID, 'scs_hook', true );
		$item_error = get_post_meta( $item->ID, 'scs_last_error', true );
		$item_location = get_post_meta( $item->ID, 'scs_location', true );
		if ( 'php' === $item_type ) {
			$item_location = $item_hook ? $item_hook : 'init';
			$hook_options = self::get_hook_options();
			if ( $item_location && ! isset( $hook_options[ $item_location ] ) ) {
				$item_location = sprintf( 'custom (%s)', $item_location );
			}
		} else {
			if ( 'custom' === $item_location ) {
				$item_location = get_post_meta( $item->ID, 'scs_custom_location', true );
				if ( $item_location ) {
					$item_location = sprintf( 'custom (%s)', $item_location );
				} else {
					$item_location = 'custom';
				}
			}
			$item_location = $item_location ? $item_location : $item_hook;
		}
		$type_label = strtoupper( (string) $item_type );
		$type_class = 'scs-chip-type scs-chip-' . sanitize_html_class( (string) $item_type );
		$row_name = strtolower( (string) $item->post_title );
		$row_type = strtolower( (string) $item_type );
		$row_place = strtolower( (string) $item_location );
		$row_status = strtolower( (string) $item_status );
		?>
		<tr data-snippet-id="<?php echo esc_attr( $item->ID ); ?>" data-name="<?php echo esc_attr( $row_name ); ?>" data-type="<?php echo esc_attr( $row_type ); ?>" data-place="<?php echo esc_attr( $row_place ); ?>" data-status="<?php echo esc_attr( $row_status ); ?>">
			<td class="scs-col-id"><?php echo esc_html( $item->ID ); ?></td>
			<td>
				<strong><?php echo esc_html( $item->post_title ); ?></strong>
				<?php if ( 'inactive' === $item_status && $item_error ) : ?>
					<div class="scs-error-note">
						<?php
						printf(
							/* translators: %s is the error message */
							esc_html__( 'Disabled due to error: %s', 'self-code-snippets' ),
							esc_html( $item_error )
						);
						?>
					</div>
				<?php endif; ?>
			</td>
			<td><span class="<?php echo esc_attr( $type_class ); ?>"><?php echo esc_html( $type_label ); ?></span></td>
			<td><span class="scs-chip scs-chip-hook"><?php echo esc_html( $item_location ); ?></span></td>
			<td>
				<label class="scs-toggle-switch">
					<input
						type="checkbox"
						class="scs-toggle-input"
						data-snippet-id="<?php echo esc_attr( $item->ID ); ?>"
						<?php checked( $item_status, 'active' ); ?>
					>
					<span class="scs-toggle-track" aria-hidden="true"></span>
					<span class="scs-toggle-text">
						<?php echo 'active' === $item_status ? esc_html__( 'Enabled', 'self-code-snippets' ) : esc_html__( 'Disabled', 'self-code-snippets' ); ?>
					</span>
				</label>
			</td>
			<td>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=self-code-snippets-new&snippet_id=' . absint( $item->ID ) ) ); ?>">
					<?php echo esc_html__( 'Edit', 'self-code-snippets' ); ?>
				</a>
				<button type="button" class="button scs-delete scs-button-danger" data-snippet-id="<?php echo esc_attr( $item->ID ); ?>">
					<?php echo esc_html__( 'Delete', 'self-code-snippets' ); ?>
				</button>
			</td>
		</tr>
		<?php
	}
}
