<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$self_code_snippets_snippet = $snippet;
$self_code_snippets_editing = ( $self_code_snippets_snippet && $self_code_snippets_snippet instanceof WP_Post );

$self_code_snippets_meta = array(
	'type'     => 'php',
	'status'   => 'inactive',
	'hook'     => 'init',
	'location' => 'head',
	'custom_location' => 'wp_footer',
	'condition_type' => '',
	'page_id' => 0,
	'custom_slug' => '',
	'priority' => 10,
	'code'     => '',
	'pages'    => array(),
	'slugs'    => array(),
);

if ( $self_code_snippets_editing ) {
	$self_code_snippets_meta['type']     = get_post_meta( $self_code_snippets_snippet->ID, 'scs_type', true ) ?: 'php';
	$self_code_snippets_meta['status']   = 'publish' === $self_code_snippets_snippet->post_status ? 'active' : 'inactive';
	$self_code_snippets_meta['hook']     = get_post_meta( $self_code_snippets_snippet->ID, 'scs_hook', true ) ?: 'init';
	$self_code_snippets_meta['location'] = get_post_meta( $self_code_snippets_snippet->ID, 'scs_location', true ) ?: 'head';
	$self_code_snippets_meta['custom_location'] = get_post_meta( $self_code_snippets_snippet->ID, 'scs_custom_location', true ) ?: 'wp_footer';
	$self_code_snippets_meta['condition_type'] = get_post_meta( $self_code_snippets_snippet->ID, 'scs_condition_type', true );
	$self_code_snippets_meta['page_id'] = (int) get_post_meta( $self_code_snippets_snippet->ID, 'scs_page_id', true );
	$self_code_snippets_meta['custom_slug'] = (string) get_post_meta( $self_code_snippets_snippet->ID, 'scs_custom_slug', true );
	$self_code_snippets_meta['priority'] = (int) get_post_meta( $self_code_snippets_snippet->ID, 'scs_priority', true );
	$self_code_snippets_meta['code']     = (string) get_post_meta( $self_code_snippets_snippet->ID, 'scs_code', true );
	$self_code_snippets_meta['pages']    = (array) get_post_meta( $self_code_snippets_snippet->ID, 'scs_pages', true );
	$self_code_snippets_meta['slugs']    = (array) get_post_meta( $self_code_snippets_snippet->ID, 'scs_slugs', true );
}

if ( '' === $self_code_snippets_meta['condition_type'] ) {
	if ( ! empty( $self_code_snippets_meta['pages'] ) ) {
		$self_code_snippets_meta['condition_type'] = 'page';
		$self_code_snippets_meta['page_id'] = (int) reset( $self_code_snippets_meta['pages'] );
	} elseif ( ! empty( $self_code_snippets_meta['slugs'] ) ) {
		$self_code_snippets_meta['condition_type'] = 'slug';
		$self_code_snippets_meta['custom_slug'] = (string) reset( $self_code_snippets_meta['slugs'] );
	}
}

$self_code_snippets_custom_hook_value = '';
$self_code_snippets_hook_options = SCS_Admin::get_hook_options();
if ( ! isset( $self_code_snippets_hook_options[ $self_code_snippets_meta['hook'] ] ) && $self_code_snippets_meta['hook'] ) {
	$self_code_snippets_custom_hook_value = $self_code_snippets_meta['hook'];
	$self_code_snippets_meta['hook'] = 'custom';
}
$self_code_snippets_location_options = SCS_Admin::get_location_options();
?>
<div class="wrap scs-wrap">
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

	<div class="scs-hero">
		<div>
			<h1><?php echo esc_html__( 'Snippet Editor', 'self-code-snippets' ); ?></h1>
			<p><?php echo esc_html__( 'Create and update snippets with hooks, placements, and conditions.', 'self-code-snippets' ); ?></p>
		</div>
	</div>
	
	<div style="text-align: right;">
		<a class="button scs-button" href="<?php echo esc_url( admin_url( 'admin.php?page=self-code-snippets' ) ); ?>">
			<?php echo esc_html__( 'Back to List', 'self-code-snippets' ); ?>
		</a>
	</div>

	<div class="scs-notices">
		<div class="notice notice-warning">
			<p><strong><?php echo esc_html__( 'Warning:', 'self-code-snippets' ); ?></strong> <?php echo esc_html__( 'Snippets execute on your site. Only add code from trusted sources. PHP snippets can break your site if misused.', 'self-code-snippets' ); ?></p>
		</div>

		<?php if ( $self_code_snippets_editing ) : ?>
			<?php
			$self_code_snippets_error = get_post_meta( $self_code_snippets_snippet->ID, 'scs_last_error', true );
			$self_code_snippets_status = $self_code_snippets_meta['status'];
			?>
			<?php if ( 'inactive' === $self_code_snippets_status && $self_code_snippets_error ) : ?>
				<div class="notice notice-error">
					<p>
						<strong><?php echo esc_html__( 'This snippet was disabled due to a fatal error:', 'self-code-snippets' ); ?></strong>
						<?php echo esc_html( $self_code_snippets_error ); ?>
					</p>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only param. ?>
			<div class="notice notice-success is-dismissible">
				<p><?php echo esc_html__( 'Snippet saved successfully.', 'self-code-snippets' ); ?></p>
			</div>
		<?php endif; ?>
	</div>

	<section id="scs-editor" class="scs-editor">
		<h2><?php echo $self_code_snippets_editing ? esc_html__( 'Edit Snippet', 'self-code-snippets' ) : esc_html__( 'Create New Snippet', 'self-code-snippets' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'scs_save_snippet', 'scs_nonce' ); ?>
			<input type="hidden" name="action" value="scs_save_snippet">
			<input type="hidden" name="scs_snippet_id" value="<?php echo esc_attr( $self_code_snippets_editing ? $self_code_snippets_snippet->ID : 0 ); ?>">

			<div class="scs-form-grid">
				<div class="scs-field">
					<div class="scs-field-head">
						<label for="scs_title"><?php echo esc_html__( 'Snippet Name', 'self-code-snippets' ); ?> <span class="scs-badge scs-badge-required"><?php echo esc_html__( 'Required', 'self-code-snippets' ); ?></span></label>
						<span class="scs-tip" data-tip="<?php echo esc_attr__( 'A unique name so you can find this snippet later.', 'self-code-snippets' ); ?>">?</span>
					</div>
					<input type="text" name="scs_title" id="scs_title" value="<?php echo esc_attr( $self_code_snippets_editing ? $self_code_snippets_snippet->post_title : '' ); ?>" placeholder="<?php echo esc_attr__( 'e.g. Add tracking pixel', 'self-code-snippets' ); ?>" required>
				</div>

				<div class="scs-field">
					<div class="scs-field-head">
						<label for="scs_type"><?php echo esc_html__( 'Snippet Type', 'self-code-snippets' ); ?> <span class="scs-badge scs-badge-required"><?php echo esc_html__( 'Required', 'self-code-snippets' ); ?></span></label>
						<span class="scs-tip" data-tip="<?php echo esc_attr__( 'Choose the language so the correct hook or placement options are shown.', 'self-code-snippets' ); ?>">?</span>
					</div>
					<select name="scs_type" id="scs_type">
					<?php foreach ( array( 'php' => 'PHP', 'js' => 'JavaScript', 'css' => 'CSS', 'html' => 'HTML' ) as $self_code_snippets_key => $self_code_snippets_label ) : ?>
						<option value="<?php echo esc_attr( $self_code_snippets_key ); ?>" <?php selected( $self_code_snippets_meta['type'], $self_code_snippets_key ); ?>><?php echo esc_html( $self_code_snippets_label ); ?></option>
					<?php endforeach; ?>
					</select>
				</div>

				<div class="scs-field">
					<div class="scs-field-head">
						<label for="scs_status"><?php echo esc_html__( 'Status', 'self-code-snippets' ); ?> <span class="scs-badge scs-badge-required"><?php echo esc_html__( 'Required', 'self-code-snippets' ); ?></span></label>
						<span class="scs-tip" data-tip="<?php echo esc_attr__( 'Active snippets run automatically on the site.', 'self-code-snippets' ); ?>">?</span>
					</div>
					<select name="scs_status" id="scs_status">
						<option value="active" <?php selected( $self_code_snippets_meta['status'], 'active' ); ?>><?php echo esc_html__( 'Active', 'self-code-snippets' ); ?></option>
						<option value="inactive" <?php selected( $self_code_snippets_meta['status'], 'inactive' ); ?>><?php echo esc_html__( 'Inactive', 'self-code-snippets' ); ?></option>
					</select>
				</div>

				<div class="scs-field scs-field-hook">
					<div class="scs-field-head">
						<label for="scs_hook"><?php echo esc_html__( 'PHP Hook', 'self-code-snippets' ); ?> <span class="scs-badge scs-badge-required"><?php echo esc_html__( 'Required', 'self-code-snippets' ); ?></span></label>
						<span class="scs-tip" data-tip="<?php echo esc_attr__( 'Choose where your PHP snippet should run.', 'self-code-snippets' ); ?>">?</span>
					</div>
					<select name="scs_hook" id="scs_hook">
					<?php foreach ( $self_code_snippets_hook_options as $self_code_snippets_key => $self_code_snippets_label ) : ?>
						<option value="<?php echo esc_attr( $self_code_snippets_key ); ?>" <?php selected( $self_code_snippets_meta['hook'], $self_code_snippets_key ); ?>><?php echo esc_html( $self_code_snippets_label ); ?></option>
					<?php endforeach; ?>
					</select>
					<input type="text" name="scs_custom_hook" id="scs_custom_hook" placeholder="<?php echo esc_attr__( 'e.g. woocommerce_before_single_product', 'self-code-snippets' ); ?>" value="<?php echo esc_attr( $self_code_snippets_custom_hook_value ); ?>">
				</div>

				<div class="scs-field scs-field-location">
					<div class="scs-field-head">
						<label for="scs_location"><?php echo esc_html__( 'Placement', 'self-code-snippets' ); ?> <span class="scs-badge scs-badge-required"><?php echo esc_html__( 'Required', 'self-code-snippets' ); ?></span></label>
						<span class="scs-tip" data-tip="<?php echo esc_attr__( 'Choose where your HTML, CSS, or JS snippet should render.', 'self-code-snippets' ); ?>">?</span>
					</div>
					<select name="scs_location" id="scs_location">
					<?php foreach ( $self_code_snippets_location_options as $self_code_snippets_key => $self_code_snippets_label ) : ?>
						<option value="<?php echo esc_attr( $self_code_snippets_key ); ?>" <?php selected( $self_code_snippets_meta['location'], $self_code_snippets_key ); ?>><?php echo esc_html( $self_code_snippets_label ); ?></option>
					<?php endforeach; ?>
					</select>
					<input type="text" name="scs_custom_location" id="scs_custom_location" placeholder="<?php echo esc_attr__( 'e.g. woocommerce_after_single_product', 'self-code-snippets' ); ?>" value="<?php echo esc_attr( $self_code_snippets_meta['custom_location'] ); ?>">
				</div>

				<div class="scs-field">
					<div class="scs-field-head">
						<label for="scs_priority"><?php echo esc_html__( 'Priority', 'self-code-snippets' ); ?> <span class="scs-badge scs-badge-optional"><?php echo esc_html__( 'Optional', 'self-code-snippets' ); ?></span></label>
						<span class="scs-tip" data-tip="<?php echo esc_attr__( 'Lower numbers run earlier. Default is 10.', 'self-code-snippets' ); ?>">?</span>
					</div>
					<input type="number" name="scs_priority" id="scs_priority" value="<?php echo esc_attr( $self_code_snippets_meta['priority'] ); ?>" min="1" max="999">
				</div>

				<div class="scs-field">
					<div class="scs-field-head">
						<label for="scs_condition_type"><?php echo esc_html__( 'Condition', 'self-code-snippets' ); ?> <span class="scs-badge scs-badge-optional"><?php echo esc_html__( 'Optional', 'self-code-snippets' ); ?></span></label>
						<span class="scs-tip" data-tip="<?php echo esc_attr__( 'Target a specific page or slug. Leave empty to run everywhere.', 'self-code-snippets' ); ?>">?</span>
					</div>
					<select name="scs_condition_type" id="scs_condition_type">
						<option value=""><?php echo esc_html__( 'No condition', 'self-code-snippets' ); ?></option>
						<option value="page" <?php selected( $self_code_snippets_meta['condition_type'], 'page' ); ?>><?php echo esc_html__( 'Specific Page', 'self-code-snippets' ); ?></option>
						<option value="slug" <?php selected( $self_code_snippets_meta['condition_type'], 'slug' ); ?>><?php echo esc_html__( 'Custom Slug', 'self-code-snippets' ); ?></option>
					</select>
					<select name="scs_page_id" id="scs_page_id" data-selected="<?php echo esc_attr( $self_code_snippets_meta['page_id'] ); ?>"></select>
					<input type="text" name="scs_custom_slug" id="scs_custom_slug" value="<?php echo esc_attr( $self_code_snippets_meta['custom_slug'] ); ?>" placeholder="<?php echo esc_attr__( 'e.g. about-us', 'self-code-snippets' ); ?>">
				</div>
			</div>

			<div class="scs-field scs-field-code">
				<div class="scs-field-head">
					<label for="scs_code"><?php echo esc_html__( 'Code', 'self-code-snippets' ); ?> <span class="scs-badge scs-badge-required"><?php echo esc_html__( 'Required', 'self-code-snippets' ); ?></span></label>
					<span class="scs-tip" data-tip="<?php echo esc_attr__( 'Paste your snippet here. PHP snippets should not include opening tags.', 'self-code-snippets' ); ?>">?</span>
				</div>
				<textarea name="scs_code" id="scs_code" rows="14" spellcheck="false"><?php echo esc_textarea( $self_code_snippets_meta['code'] ); ?></textarea>
			</div>

			<div class="scs-actions">
				<button type="submit" class="button button-primary scs-button">
					<?php echo $self_code_snippets_editing ? esc_html__( 'Update Snippet', 'self-code-snippets' ) : esc_html__( 'Save Snippet', 'self-code-snippets' ); ?>
				</button>
			</div>
		</form>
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
