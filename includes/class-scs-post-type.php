<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SCS_Post_Type {
	public static function register() {
		$labels = array(
			'name'               => __( 'Snippets', 'self-code-snippets' ),
			'singular_name'      => __( 'Snippet', 'self-code-snippets' ),
			'add_new'            => __( 'Add New', 'self-code-snippets' ),
			'add_new_item'       => __( 'Add New Snippet', 'self-code-snippets' ),
			'edit_item'          => __( 'Edit Snippet', 'self-code-snippets' ),
			'new_item'           => __( 'New Snippet', 'self-code-snippets' ),
			'view_item'          => __( 'View Snippet', 'self-code-snippets' ),
			'search_items'       => __( 'Search Snippets', 'self-code-snippets' ),
			'not_found'          => __( 'No snippets found.', 'self-code-snippets' ),
			'not_found_in_trash' => __( 'No snippets found in Trash.', 'self-code-snippets' ),
			'menu_name'          => __( 'Code Snippets', 'self-code-snippets' ),
		);

		$args = array(
			'labels'              => $labels,
			'public'              => false,
			'show_ui'             => false,
			'show_in_menu'        => false,
			'capability_type'     => 'post',
			'has_archive'         => false,
			'supports'            => array( 'title' ),
			'show_in_rest'        => false,
		);

		register_post_type( Self_Code_Snippets::CPT, $args );
	}
}
