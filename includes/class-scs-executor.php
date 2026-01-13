<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SCS_Executor {
	private static $shutdown_registered = false;
	private static $current_snippet_id = 0;

	public static function register_active_snippets() {
		self::register_shutdown_handler();

		$snippets = get_posts(
			array(
				'post_type'      => Self_Code_Snippets::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		foreach ( $snippets as $snippet_id ) {
			$type = get_post_meta( $snippet_id, 'scs_type', true );
			$priority = (int) get_post_meta( $snippet_id, 'scs_priority', true );
			$priority = $priority ? $priority : 10;

			if ( 'php' === $type ) {
				$hook = get_post_meta( $snippet_id, 'scs_hook', true );
				$hook = $hook ? $hook : 'init';
				add_action(
					$hook,
					function () use ( $snippet_id ) {
						self::run_php( $snippet_id );
					},
					$priority
				);
				continue;
			}

			$location = get_post_meta( $snippet_id, 'scs_location', true );
			switch ( $location ) {
				case 'head':
					add_action(
						'wp_head',
						function () use ( $snippet_id ) {
							self::render_output( $snippet_id );
						},
						$priority
					);
					break;
				case 'footer':
					add_action(
						'wp_footer',
						function () use ( $snippet_id ) {
							self::render_output( $snippet_id );
						},
						$priority
					);
					break;
				case 'custom':
					$custom_hook = get_post_meta( $snippet_id, 'scs_custom_location', true );
					$custom_hook = $custom_hook ? $custom_hook : 'wp_footer';
					add_action(
						$custom_hook,
						function () use ( $snippet_id ) {
							self::render_output( $snippet_id );
						},
						$priority
					);
					break;
				case 'before_content':
					add_filter(
						'the_content',
						function ( $content ) use ( $snippet_id ) {
							return self::render_content( $content, $snippet_id, 'before' );
						},
						$priority
					);
					break;
				case 'after_content':
					add_filter(
						'the_content',
						function ( $content ) use ( $snippet_id ) {
							return self::render_content( $content, $snippet_id, 'after' );
						},
						$priority
					);
					break;
				default:
					break;
			}
		}
	}

	private static function should_render( $snippet_id ) {
		$condition = get_post_meta( $snippet_id, 'scs_condition_type', true );
		$page_id   = (int) get_post_meta( $snippet_id, 'scs_page_id', true );
		$slug      = (string) get_post_meta( $snippet_id, 'scs_custom_slug', true );
		$pages = (array) get_post_meta( $snippet_id, 'scs_pages', true );
		$slugs = (array) get_post_meta( $snippet_id, 'scs_slugs', true );

		if ( $condition ) {
			if ( 'page' === $condition && $page_id ) {
				return is_page( $page_id );
			}
			if ( 'slug' === $condition && $slug ) {
				$queried_id = get_queried_object_id();
				$queried_slug = $queried_id ? get_post_field( 'post_name', $queried_id ) : '';
				return $queried_slug && $slug === $queried_slug;
			}
			return true;
		}

		if ( is_admin() ) {
			return empty( $pages ) && empty( $slugs );
		}

		if ( empty( $pages ) && empty( $slugs ) ) {
			return true;
		}

		$matched = false;
		if ( ! empty( $pages ) ) {
			$matched = is_page( $pages );
		}

		if ( ! $matched && ! empty( $slugs ) ) {
			$queried_id = get_queried_object_id();
			$queried_slug = $queried_id ? get_post_field( 'post_name', $queried_id ) : '';
			if ( $queried_slug && in_array( $queried_slug, $slugs, true ) ) {
				$matched = true;
			}
		}

		return $matched;
	}

	private static function run_php( $snippet_id ) {
		if ( ! self::should_render( $snippet_id ) ) {
			return;
		}

		$code = get_post_meta( $snippet_id, 'scs_code', true );
		if ( ! $code ) {
			return;
		}

		self::$current_snippet_id = (int) $snippet_id;

		$scs_snippet_context = array(
			'id'       => $snippet_id,
			'title'    => get_the_title( $snippet_id ),
			'type'     => get_post_meta( $snippet_id, 'scs_type', true ),
			'status'   => 'publish' === get_post_status( $snippet_id ) ? 'active' : 'inactive',
			'hook'     => get_post_meta( $snippet_id, 'scs_hook', true ),
			'location' => get_post_meta( $snippet_id, 'scs_location', true ),
		);

		try {
			// phpcs:ignore Squiz.PHP.Eval.Discouraged,Generic.PHP.ForbiddenFunctions.Found -- User-managed code snippet.
			eval( $code );
		} catch ( Throwable $throwable ) {
			wp_update_post(
				array(
					'ID'          => $snippet_id,
					'post_status' => 'draft',
				)
			);
			update_post_meta( $snippet_id, 'scs_last_error', sanitize_text_field( $throwable->getMessage() ) );
			update_post_meta( $snippet_id, 'scs_last_error_time', time() );
		} finally {
			self::$current_snippet_id = 0;
		}
	}

	private static function register_shutdown_handler() {
		if ( self::$shutdown_registered ) {
			return;
		}

		self::$shutdown_registered = true;
		register_shutdown_function( array( __CLASS__, 'handle_shutdown' ) );
	}

	public static function handle_shutdown() {
		$error = error_get_last();
		if ( ! $error ) {
			return;
		}

		$fatal_types = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR );
		if ( ! in_array( $error['type'], $fatal_types, true ) ) {
			return;
		}

		$snippet_id = (int) self::$current_snippet_id;
		if ( $snippet_id <= 0 ) {
			return;
		}

		wp_update_post(
			array(
				'ID'          => $snippet_id,
				'post_status' => 'draft',
			)
		);
		update_post_meta( $snippet_id, 'scs_last_error', sanitize_text_field( $error['message'] ) );
		update_post_meta( $snippet_id, 'scs_last_error_time', time() );
	}

	private static function render_output( $snippet_id ) {
		if ( is_admin() ) {
			return;
		}

		if ( ! self::should_render( $snippet_id ) ) {
			return;
		}

		$type = get_post_meta( $snippet_id, 'scs_type', true );
		$code = get_post_meta( $snippet_id, 'scs_code', true );
		if ( ! $code ) {
			return;
		}

		switch ( $type ) {
			case 'css':
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized on save.
				echo '<style id="scs-' . esc_attr( $snippet_id ) . '">' . $code . '</style>';
				break;
			case 'js':
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized on save.
				echo '<script id="scs-' . esc_attr( $snippet_id ) . '">' . $code . '</script>';
				break;
			case 'html':
			default:
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized on save.
				echo $code;
				break;
		}
	}

	private static function render_content( $content, $snippet_id, $position ) {
		if ( is_admin() ) {
			return $content;
		}

		if ( ! is_main_query() || ! in_the_loop() ) {
			return $content;
		}

		if ( ! self::should_render( $snippet_id ) ) {
			return $content;
		}

		$type = get_post_meta( $snippet_id, 'scs_type', true );
		$code = get_post_meta( $snippet_id, 'scs_code', true );
		if ( ! $code ) {
			return $content;
		}

		$snippet_output = $code;
		if ( 'css' === $type ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized on save.
			$snippet_output = '<style id="scs-' . esc_attr( $snippet_id ) . '">' . $code . '</style>';
		} elseif ( 'js' === $type ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized on save.
			$snippet_output = '<script id="scs-' . esc_attr( $snippet_id ) . '">' . $code . '</script>';
		}

		return 'before' === $position ? $snippet_output . $content : $content . $snippet_output;
	}
}
