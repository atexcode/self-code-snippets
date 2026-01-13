<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$self_code_snippets_stats = $stats;
$self_code_snippets_snippets = $snippets;
$self_code_snippets_paged = $paged;
$self_code_snippets_total_pages = $total_pages;
?>
<div class="wrap scs-wrap">
	<div class="scs-notices">
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only param. ?>
			<div class="notice notice-success is-dismissible">
				<p><?php echo esc_html__( 'Snippet saved successfully.', 'self-code-snippets' ); ?></p>
			</div>
		<?php endif; ?>
	</div>

	<div class="scs-loader" id="scs-loader" aria-hidden="true">
		<div class="scs-loader__backdrop"></div>
		<div class="scs-loader__spinner" role="status" aria-live="polite">
			<svg width="64" height="64" viewBox="0 0 64 64" aria-hidden="true">
				<defs>
					<linearGradient id="scs-loader-gradient" x1="0" y1="0" x2="1" y2="1">
						<stop offset="0%" stop-color="#ff6b35"/>
						<stop offset="100%" stop-color="#1e5b8a"/>
					</linearGradient>
				</defs>
				<circle cx="32" cy="32" r="26" fill="none" stroke="url(#scs-loader-gradient)" stroke-width="6" stroke-linecap="round" stroke-dasharray="140 60"/>
			</svg>
			<span class="scs-loader__text"><?php echo esc_html__( 'Loading…', 'self-code-snippets' ); ?></span>
		</div>
	</div>

	<header class="scs-hero">
		<div>
			<h1><?php echo esc_html__( 'Self Code Snippets', 'self-code-snippets' ); ?></h1>
			<p><?php echo esc_html__( 'Create reusable PHP, JS, CSS, or HTML snippets and wire them to hooks or placements.', 'self-code-snippets' ); ?></p>
		</div>
		<a class="button button-primary scs-button" href="<?php echo esc_url( admin_url( 'admin.php?page=self-code-snippets-new' ) ); ?>">
			<?php echo esc_html__( 'Add New Snippet', 'self-code-snippets' ); ?>
		</a>
	</header>

	<section class="scs-stats">
		<div class="scs-card">
			<h3><?php echo esc_html__( 'Total Snippets', 'self-code-snippets' ); ?></h3>
			<span><?php echo esc_html( $self_code_snippets_stats['total'] ); ?></span>
		</div>
		<div class="scs-card">
			<h3><?php echo esc_html__( 'Active Snippets', 'self-code-snippets' ); ?></h3>
			<span><?php echo esc_html( $self_code_snippets_stats['active'] ); ?></span>
		</div>
		<div class="scs-card">
			<h3><?php echo esc_html__( 'Quick Tips', 'self-code-snippets' ); ?></h3>
			<p><?php echo esc_html__( 'Use conditions to target specific pages or slugs. Keep PHP snippets minimal and secure.', 'self-code-snippets' ); ?></p>
		</div>
	</section>

	<section class="scs-list">
		<h2><?php echo esc_html__( 'Your Snippets', 'self-code-snippets' ); ?></h2>
		<?php
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only params.
		$self_code_snippets_search = isset( $_GET['scs_search'] ) ? sanitize_text_field( wp_unslash( $_GET['scs_search'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only params.
		$self_code_snippets_sort = isset( $_GET['scs_sort'] ) ? sanitize_key( wp_unslash( $_GET['scs_sort'] ) ) : 'date_desc';
		?>
		<?php if ( empty( $self_code_snippets_snippets ) ) : ?>
			<div class="scs-empty">
				<p><?php echo esc_html__( 'No snippets yet. Create your first snippet below.', 'self-code-snippets' ); ?></p>
			</div>
		<?php else : ?>
			<div class="scs-table-wrap">
				<form class="scs-table-toolbar" id="scs-filter-form" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="self-code-snippets">
					<input type="search" class="scs-search" name="scs_search" value="<?php echo esc_attr( $self_code_snippets_search ); ?>" placeholder="<?php echo esc_attr__( 'Search by name, type, or hook...', 'self-code-snippets' ); ?>">
					<select class="scs-sort" name="scs_sort">
						<option value="date_desc" <?php selected( $self_code_snippets_sort, 'date_desc' ); ?>><?php echo esc_html__( 'Sort: Date (DESC)', 'self-code-snippets' ); ?></option>
						<option value="date_asc" <?php selected( $self_code_snippets_sort, 'date_asc' ); ?>><?php echo esc_html__( 'Sort: Date (ASC)', 'self-code-snippets' ); ?></option>
						<option value="type_asc" <?php selected( $self_code_snippets_sort, 'type_asc' ); ?>><?php echo esc_html__( 'Sort: Type (ASC)', 'self-code-snippets' ); ?></option>
						<option value="type_desc" <?php selected( $self_code_snippets_sort, 'type_desc' ); ?>><?php echo esc_html__( 'Sort: Type (DESC)', 'self-code-snippets' ); ?></option>
						<option value="place_asc" <?php selected( $self_code_snippets_sort, 'place_asc' ); ?>><?php echo esc_html__( 'Sort: Placement/Hook (ASC)', 'self-code-snippets' ); ?></option>
						<option value="place_desc" <?php selected( $self_code_snippets_sort, 'place_desc' ); ?>><?php echo esc_html__( 'Sort: Placement/Hook (DESC)', 'self-code-snippets' ); ?></option>
						<option value="status_asc" <?php selected( $self_code_snippets_sort, 'status_asc' ); ?>><?php echo esc_html__( 'Sort: Status (ASC)', 'self-code-snippets' ); ?></option>
						<option value="status_desc" <?php selected( $self_code_snippets_sort, 'status_desc' ); ?>><?php echo esc_html__( 'Sort: Status (DESC)', 'self-code-snippets' ); ?></option>
					</select>
					<button type="submit" class="button scs-button"><?php echo esc_html__( 'Apply', 'self-code-snippets' ); ?></button>
					<a class="button scs-clear-filters<?php echo $self_code_snippets_search || 'date_desc' !== $self_code_snippets_sort ? '' : ' is-hidden'; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=self-code-snippets' ) ); ?>">
						<?php echo esc_html__( 'Clear Filters', 'self-code-snippets' ); ?>
					</a>
				</form>
				<table class="widefat striped scs-table">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'ID', 'self-code-snippets' ); ?></th>
							<th><?php echo esc_html__( 'Snippet', 'self-code-snippets' ); ?></th>
							<th><?php echo esc_html__( 'Type', 'self-code-snippets' ); ?></th>
							<th><?php echo esc_html__( 'Placement/Hook', 'self-code-snippets' ); ?></th>
							<th><?php echo esc_html__( 'Status', 'self-code-snippets' ); ?></th>
							<th><?php echo esc_html__( 'Actions', 'self-code-snippets' ); ?></th>
						</tr>
					</thead>
					<tbody id="scs-snippets-body">
						<?php foreach ( $self_code_snippets_snippets as $self_code_snippets_item ) : ?>
							<?php SCS_Admin::render_snippet_row( $self_code_snippets_item ); ?>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php if ( $self_code_snippets_total_pages > 1 ) : ?>
				<div class="scs-pagination">
					<?php for ( $self_code_snippets_page_num = 1; $self_code_snippets_page_num <= $self_code_snippets_total_pages; $self_code_snippets_page_num++ ) : ?>
						<?php
						$self_code_snippets_page_url = add_query_arg(
							array(
								'page'       => 'self-code-snippets',
								'scs_page'   => $self_code_snippets_page_num,
								'scs_search' => $self_code_snippets_search,
								'scs_sort'   => $self_code_snippets_sort,
							),
							admin_url( 'admin.php' )
						);
						?>
						<a class="button <?php echo $self_code_snippets_page_num === $self_code_snippets_paged ? 'button-primary' : ''; ?>" href="<?php echo esc_url( $self_code_snippets_page_url ); ?>">
							<?php echo esc_html( $self_code_snippets_page_num ); ?>
						</a>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</section>

	<div class="scs-modal" id="scs-delete-modal" aria-hidden="true">
		<div class="scs-modal__backdrop" data-scs-close></div>
		<div class="scs-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="scs-delete-title">
			<h2 id="scs-delete-title"><?php echo esc_html__( 'Delete Snippet?', 'self-code-snippets' ); ?></h2>
			<p><?php echo esc_html__( 'This action cannot be undone. Are you sure you want to delete this snippet?', 'self-code-snippets' ); ?></p>
			<div class="scs-modal__actions">
				<button type="button" class="button" data-scs-close><?php echo esc_html__( 'Cancel', 'self-code-snippets' ); ?></button>
				<button type="button" class="button button-primary scs-confirm-delete"><?php echo esc_html__( 'Delete Snippet', 'self-code-snippets' ); ?></button>
			</div>
		</div>
	</div>
</div>
