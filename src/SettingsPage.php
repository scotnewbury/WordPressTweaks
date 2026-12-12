<?php
/**
 * SettingsPage class for the WordPress Tweaks plugin.
 *
 * This class handles the creation of the settings page in the WordPress admin area,
 * allowing users to configure various tweaks for their WordPress site.
 *
 * @package ScotNewbury\WordPressTweaks
 */

namespace ScotNewbury\WordPressTweaks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SettingsPage
 *
 * Handles the settings page for the WordPress Tweaks plugin.
 */
class SettingsPage {

	private $options;
	/**
	 * SettingsPage constructor.
	 */
	public function __construct() {
		// Set up the options for the settings page
		$this->options = get_option( 'sn_tweaks_options' );

		// Hook into WordPress admin initialization
		add_action( 'admin_init', array( $this, 'register_tweaks_settings' ) );
		add_action( 'admin_menu', array( $this, 'add_tweaks_menu' ) );
	}
	/**
	 * Registers the settings, sections, and fields for the WordPress Tweaks plugin.
	 */
	public function register_tweaks_settings() {

		// Create the setting entry in the wp_options table
		register_setting( 'sn_tweaks_group', 'sn_tweaks_options' );

		// Add a section for "General Tweaks"
		add_settings_section( 'sn_tweaks_section_admin', 'Admin Dashboard Tweaks', null, 'sn-tweaks-admin' );

		// Add the individual checkbox fields
		add_settings_field( 'remove_howdy', 'Remove "Howdy"', array( $this, 'render_checkbox' ), 'sn-tweaks-admin', 'sn_tweaks_section_admin', array( 'label_for' => 'remove_howdy' ) );
		add_settings_field( 'show_post_ids_posts', 'Show Post IDs', array( $this, 'render_checkbox' ), 'sn-tweaks-admin', 'sn_tweaks_section_admin', array( 'label_for' => 'show_post_ids_posts' ) );
		add_settings_field( 'show_post_ids_pages', 'Show Page IDs', array( $this, 'render_checkbox' ), 'sn-tweaks-admin', 'sn_tweaks_section_admin', array( 'label_for' => 'show_post_ids_pages' ) );
		add_settings_field( 'sort_menu', 'Sort Menu Alphabetically', array( $this, 'render_checkbox' ), 'sn-tweaks-admin', 'sn_tweaks_section_admin', array( 'label_for' => 'sort_menu' ) );
		add_settings_field( 'silence_health', 'Silence Health Warnings', array( $this, 'render_checkbox' ), 'sn-tweaks-admin', 'sn_tweaks_section_admin', array( 'label_for' => 'silence_health' ) );
		add_settings_field( 'no_random_posts', 'Turn off Random Posts', array( $this, 'render_checkbox' ), 'sn-tweaks-admin', 'sn_tweaks_section_admin', array( 'label_for' => 'no_random_posts' ) );
	}

	/**
	 * Renders a checkbox field for the settings page.
	 *
	 * @param array $args The arguments for the checkbox field.
	 */
	public function render_checkbox( $args ) {
		$id         = $args['label_for'];
		$is_checked = isset( $this->options[ $id ] ) ? (int) $this->options[ $id ] : 0;
		echo "<input type='checkbox'" . esc_attr( $id ) . "' name='sn_tweaks_options[" . esc_attr( $id ) . "]' value='1'";
		checked( $is_checked, 1 );
		echo ' />';
	}

	/**
	 * Adds the "WP Tweaks" menu item to the WordPress admin settings menu.
	 */
	public function add_tweaks_menu() {
		// Add the menu item to Settings
		add_options_page( 'WP Tweaks Settings', 'WP Tweaks', 'manage_options', 'sn-tweaks-admin', array( $this, 'render_settings_page' ) );
	}

	/**
	 * Renders the settings page for the WordPress Tweaks plugin.
	 */
	public function render_settings_page() {
		?>
		<div class="wrap">
			<h1>WordPress Tweaks Settings</h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'sn_tweaks_group' );
				do_settings_sections( 'sn-tweaks-admin' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}