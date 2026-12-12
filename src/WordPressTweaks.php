<?php
/**
 * Main plugin class for WordPress Tweaks
 *
 * This class is responsible for initializing the plugin, setting up hooks, and implementing the various tweaks based on user settings.
 *
 * @package ScotNewbury\WordPressTweaks
 */

namespace ScotNewbury\WordPressTweaks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WordPressTweaks
 *
 * This class encapsulates the functionality of the WordPress Tweaks plugin.
 */
class WordPressTweaks {

	private $options;
	const POST_ID_KEY = 'sn_wp_tweaks_post_id';

	/**
	 * WordPressTweaks constructor.
	 *
	 * Initializes the plugin by retrieving options and setting up hooks.
	 */
	public function __construct() {
			// Pull the database options and store them
			$this->options = get_option( 'sn_tweaks_options' );

			// Watch for changes to no_random_posts when settings are saved
			add_action( 'update_option_sn_tweaks_options', array( $this, 'flag_rewrite_flush_on_update' ), 10, 2 );
			add_action( 'add_option_sn_tweaks_options', array( $this, 'flag_rewrite_flush_on_add' ), 10, 2 );

			// Flush rewrite rules if the transient is set, after settings are saved
			add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 20 );

			// Set up WordPress hooks
			$this->init_hooks();
	}

	/**
	 * Initializes WordPress hooks based on the plugin options.
	 *
	 * This method checks the plugin options and adds the appropriate actions and filters to modify WordPress behavior.
	 */
	private function init_hooks() {
		// We access the options we stored in the constructor using $this->options
		if ( ! empty( $this->options['remove_howdy'] ) ) {
			// IMPORTANT: In OOP, WordPress hooks need an array instead of a string.
			// [$this, 'method_name'] tells WP: "Look in THIS class for the method."
			add_action( 'admin_bar_menu', array( $this, 'remove_howdy_admin_bar' ), 9999 );
		}

		// Toggle IDs on post table
		if ( ! empty( $this->options['show_post_ids_posts'] ) ) {
			add_filter( 'manage_post_posts_columns', array( $this, 'add_post_id_column' ) );
			add_action( 'manage_posts_custom_column', array( $this, 'add_post_ids' ), 10, 2 );
			add_action( 'admin_head', array( $this, 'style_post_id_column' ) );
		}

		// Toggle IDs for pages table
		if ( ! empty( $this->options['show_post_ids_pages'] ) ) {
			add_filter( 'manage_pages_columns', array( $this, 'add_post_id_column' ) );
			add_action( 'manage_pages_custom_column', array( $this, 'add_post_ids' ), 10, 2 );
			add_action( 'admin_head', array( $this, 'style_post_id_column' ) );
		}

		// Toggle alphabetical menu sorting
		if ( ! empty( $this->options['sort_menu'] ) ) {
			add_filter( 'custom_menu_order', '__return_true' );
			add_filter( 'menu_order', array( $this, 'sort_admin_menu_alphabetically' ) );
		}

		// Toggle health check
		if ( ! empty( $this->options['silence_health'] ) ) {
			add_filter( 'site_status_tests', array( $this, 'remove_background_update_check' ) );
		}

		// Toggle Random Posts
		if ( ! empty( $this->options['no_random_posts'] ) ) {
			add_filter( 'wp_enable_random_content_redirect', '__return_false' );
			add_action( 'template_redirect', array( $this, 'redirect_disabled_random_to_home' ) );
		}
	}

	/**
	 * Overwrites the 'Howdy' greeting by setting the account title
	 * to the user's display name directly.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar The admin bar object
	 */
	public function remove_howdy_admin_bar( $wp_admin_bar ) {
		// Grab the actual user data for the display name
		$current_user = wp_get_current_user();

		// Safety checik: do we have a valid user
		if ( 0 === $current_user->ID ) {
			return;
		}

		// Grab the display name
		$display_name = esc_html( $current_user->display_name );

		// Update the node with only the display name
		// Grab the node first
		$account_node = $wp_admin_bar->get_node( 'my-account' );
		if ( $account_node ) {
			$wp_admin_bar->add_node(
				array(
					'id'    => 'my-account',
					'title' => $display_name,
				)
			);
		}

		// Target and replace the the user-info node
		$info_node = $wp_admin_bar->get_node( 'user-info' );
		if ( $info_node ) {
			$wp_admin_bar->add_node(
				array(
					'id'    => 'user-info',
					'title' => $display_name,
				)
			);
		}
	}

	/**
	 * This funciton add the 'Post ID' column to the front of the post and page tables in the Admin section of WordPress
	 *
	 * @param array $columns The existing columns in the post/page table
	 */
	public function add_post_id_column( $columns ) {

		$columns_before = array_slice( $columns, 0, 1 );
		$columns_after  = array_slice( $columns, 1 );

		$columns = $columns_before +
		array(
			self::POST_ID_KEY => __( 'ID' ),
		) +
		$columns_after;

		return $columns;
	}

	/**
	 * This funciton places the post id number in the proper column
	 *
	 * @param string $column The name of the column being processed
	 * @param int    $post_id The ID of the current post
	 */
	public function add_post_ids( $column, $post_id ) {
		if ( self::POST_ID_KEY === $column ) {
			echo '<code>' . (int) $post_id . '</code>';
		}
	}

	/**
	 * Injecting a bit of CSS code to shrink the ID column width
	 */
	public function style_post_id_column() {
		$screen = get_current_screen();

		// Only load if we are on a list table (e.g., edit-post or edit-page)
		if ( ! $screen || 'edit' !== $screen->base ) {
			return;
		}
		echo '<style>
          .fixed .column-' . esc_html( self::POST_ID_KEY ) . ' { 
              width: 60px; 
              text-align: center;
          }
      </style>';
	}


	/**
	 * Sorts the main WordPress admin menu alphabetically, keeping Dashboard at the top.
	 *
	 * @param array $menu_order The current menu order
	 */
	public function sort_admin_menu_alphabetically( $menu_order ) {
		if ( ! $menu_order ) {
			return true;
		}

		// Bring in the global WordPress menu array
		global $menu;
		$sorted_menu = $menu;

		// Sort the menu array alphabetically by the menu title (which is index 0)
		usort(
			$sorted_menu,
			function ( $a, $b ) {
				// Strip HTML tags in case plugins inject span tags into their titles (e.g., notification bubbles)
				$title_a = wp_strip_all_tags( $a[0] );
				$title_b = wp_strip_all_tags( $b[0] );

				return strcasecmp( $title_a, $title_b );
			}
		);

		// Rebuild the order array using the menu slugs (index 2)
		$new_menu_order = array();
		foreach ( $sorted_menu as $item ) {
			$new_menu_order[] = $item[2];
		}

		// Make sure "Dashboard" stays at the very top where it belongs
		$dashboard_key = array_search( 'index.php', $new_menu_order, true );
		if ( $dashboard_key !== false ) {
			unset( $new_menu_order[ $dashboard_key ] );
			array_unshift( $new_menu_order, 'index.php' );
		}

		return $new_menu_order;
	}

	/**
	 * Removes the 'Background updates are not working as expected' check from Site Health.
	 * Since WP_AUTO_UPDATE_CORE is intentionally false, hide the warning to keep the dashboard clean.
	 *
	 * @param array $tests The existing Site Health tests
	 */
	public function remove_background_update_check( $tests ) {
		// Background updates are part of the asynchronous tests in the Site Health suite.
		if ( isset( $tests['async']['background_updates'] ) ) {
			unset( $tests['async']['background_updates'] );
		}
		return $tests;
	}

	/**
	 * Flags a transient to flush rewrite rules when the 'no_random_posts' option is updated.
	 *
	 * @param mixed $old_value The old value of the option
	 * @param mixed $new_value The new value of the option
	 */
	public function flag_rewrite_flush_on_update( $old_value, $new_value ) {
		$old_enabled = is_array( $old_value ) && ! empty( $old_value['no_random_posts'] );
		$new_enabled = is_array( $new_value ) && ! empty( $new_value['no_random_posts'] );

		if ( $old_enabled !== $new_enabled ) {
			set_transient( 'sn_tweaks_flush_rewrite', 1, MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Flags a transient to flush rewrite rules when the 'no_random_posts' option is added.
	 *
	 * @param mixed $option The name of the option being added
	 * @param mixed $value The value of the option being added
	 */
	public function flag_rewrite_flush_on_add( $option, $value ) {
		if ( is_array( $value ) && ! empty( $value['no_random_posts'] ) ) {
			set_transient( 'sn_tweaks_flush_rewrite', 1, MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Flushes rewrite rules if the transient is set.
	 * This should be called on the 'init' action to ensure that rewrite rules are flushed after settings changes.
	 */
	public function maybe_flush_rewrite_rules() {
		if ( ! get_transient( 'sn_tweaks_flush_rewrite' ) ) {
			return;
		}

		delete_transient( 'sn_tweaks_flush_rewrite' );
		flush_rewrite_rules();
	}

	/**
	 * Redirects requests to the disabled "random" post URL to the home page.
	 * This is triggered on 404 pages when the "no_random_posts" option is enabled.
	 */
	public function redirect_disabled_random_to_home() {
		if ( ! is_404() || is_admin() ) {
			return;
		}

		$request_path = wp_parse_url( add_query_arg( array() ), PHP_URL_PATH );
		$home_path    = wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		if ( ! is_string( $request_path ) ) {
			return;
		}

		$relative_path = trim( substr( $request_path, strlen( (string) $home_path ) ), '/' );

		// Match "random" or any nested "/random/..." path without hardcoding a full URL.
		if ( 'random' === $relative_path || str_starts_with( $relative_path, 'random/' ) ) {
			wp_safe_redirect( home_url( '/' ), 302 );
			exit;
		}
	}
}
