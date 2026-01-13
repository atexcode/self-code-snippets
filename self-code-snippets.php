<?php
/**
 * Plugin Name: Self Code Snippets
 * Plugin URI: https://wordpress.org/plugins/self-code-snippets
 * Description: Add custom code snippets (PHP, JS, CSS, HTML) and insert scripts or markup with hooks, placements, and conditions.
 * Version: 1.0.0
 * Author: Atex Code
 * Author URI: https://atexcode.com
 * License: GPL-2.0-or-later
 * Text Domain: self-code-snippets
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Self_Code_Snippets' ) ) {
	final class Self_Code_Snippets {
		const VERSION = '1.0.0';
		const CPT = 'scs_snippet';

		/**
		 * @var Self_Code_Snippets
		 */
		private static $instance;

		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		private function __construct() {
			$this->includes();
			$this->hooks();
		}

		private function includes() {
			require_once plugin_dir_path( __FILE__ ) . 'includes/class-scs-post-type.php';
			require_once plugin_dir_path( __FILE__ ) . 'includes/class-scs-admin.php';
			require_once plugin_dir_path( __FILE__ ) . 'includes/class-scs-executor.php';
		}

		private function hooks() {
			add_action( 'init', array( 'SCS_Post_Type', 'register' ) );
			add_action( 'init', array( 'SCS_Executor', 'register_active_snippets' ), 1 );
			add_action( 'admin_menu', array( 'SCS_Admin', 'register_menu' ) );
			add_action( 'admin_enqueue_scripts', array( 'SCS_Admin', 'enqueue_assets' ) );
			add_action( 'admin_post_scs_save_snippet', array( 'SCS_Admin', 'handle_save' ) );
			add_action( 'wp_ajax_scs_save_snippet', array( 'SCS_Admin', 'handle_ajax_save' ) );
			add_action( 'wp_ajax_scs_delete_snippet', array( 'SCS_Admin', 'handle_ajax_delete' ) );
			add_action( 'wp_ajax_scs_fetch_pages', array( 'SCS_Admin', 'handle_ajax_fetch_pages' ) );
			add_action( 'wp_ajax_scs_fetch_snippets', array( 'SCS_Admin', 'handle_ajax_fetch_snippets' ) );
			add_action( 'wp_ajax_scs_toggle_snippet', array( 'SCS_Admin', 'handle_ajax_toggle_snippet' ) );
		}
	}
}

Self_Code_Snippets::instance();
