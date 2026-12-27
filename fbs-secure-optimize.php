<?php
/**
 * Plugin Name:       FBS Secure Optimize – Speed Optimization, Security Headers & Malware Scanner
 * Plugin URI:        https://fbsfusion.com/plugins/
 * Description:       Modular WordPress performance optimization and fortress security suite with independent module toggles: Asset & Bloat Optimizer, Database & Autoload Cleaner, HTTP Security Headers, Login Brute-Force Shield, WP Core Hardening, and Deep Malware, DB Snippet Rootkit & Cloaking Scanner.
 * Version:           3.0.7
 * Author:            Fazle Bari
 * Author URI:        https://fbsfusion.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fbs-secure-optimize
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 *
 * @package FBS_Secure_Optimize
 */

defined( 'ABSPATH' ) || exit;

// Define plugin constants.
define( 'FBS_SECURE_OPTIMIZE_VERSION', '3.0.7' );
define( 'FBS_SECURE_OPTIMIZE_PLUGIN_FILE', __FILE__ );
define( 'FBS_SECURE_OPTIMIZE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FBS_SECURE_OPTIMIZE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'FBS_SECURE_OPTIMIZE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main FBS_Secure_Optimize bootstrap class.
 *
 * @since 1.0.0
 */
final class FBS_Secure_Optimize {

	/**
	 * Single instance of the class.
	 *
	 * @since 1.0.0
	 * @var FBS_Secure_Optimize|null
	 */
	private static $instance = null;

	/**
	 * Relative paths of plugin files that were missing or unreadable at boot (e.g. quarantined by a host scanner).
	 *
	 * @since 3.0.7
	 * @var array<int, string>
	 */
	private static $unavailable_files = array();

	/**
	 * Retrieve relative paths of any missing or unreadable plugin files detected at boot.
	 *
	 * @since 3.0.7
	 * @return array<int, string>
	 */
	public static function get_unavailable_files() {
		return self::$unavailable_files;
	}

	/**
	 * Safely require a plugin file only if it exists and is readable by PHP.
	 *
	 * Prevents fatal activation/runtime crashes when a hosting provider's security
	 * scanner quarantines a file with restrictive permissions (e.g. chmod 000).
	 *
	 * @since 3.0.7
	 * @param string $rel_path Path relative to FBS_SECURE_OPTIMIZE_PLUGIN_DIR.
	 * @return bool True if loaded, false if missing or unreadable.
	 */
	private function safe_require( $rel_path ) {
		$rel_path  = ltrim( str_replace( '\\', '/', $rel_path ), '/' );
		$full_path = FBS_SECURE_OPTIMIZE_PLUGIN_DIR . $rel_path;

		if ( file_exists( $full_path ) && is_readable( $full_path ) ) {
			require_once $full_path;
			return true;
		}

		if ( ! in_array( $rel_path, self::$unavailable_files, true ) ) {
			self::$unavailable_files[] = $rel_path;
		}

		return false;
	}

	/**
	 * Retrieve singleton instance.
	 *
	 * @since 1.0.0
	 * @return FBS_Secure_Optimize
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

	/**
	 * Load required core and module files.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function load_dependencies() {
		$this->safe_require( 'includes/class-fbs-secure-optimize.php' );

		$this->safe_require( 'modules/class-fbs-secure-optimize-asset-optimizer.php' );
		$this->safe_require( 'modules/class-fbs-secure-optimize-database-cleanup.php' );
		$this->safe_require( 'modules/class-fbs-secure-optimize-login-security.php' );
		$this->safe_require( 'modules/class-fbs-secure-optimize-security-headers.php' );
		$this->safe_require( 'modules/class-fbs-secure-optimize-hardening.php' );
		$this->safe_require( 'modules/class-fbs-secure-optimize-scanner-forensics.php' );
		$this->safe_require( 'modules/class-fbs-secure-optimize-scanner.php' );

		if ( is_admin() ) {
			$this->safe_require( 'admin/class-fbs-secure-optimize-admin.php' );
		}
	}

	/**
	 * Register lifecycle and initialization hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'plugins_loaded', array( $this, 'init_plugin' ), 5 );
		if ( ! empty( self::$unavailable_files ) ) {
			add_action( 'admin_notices', array( $this, 'render_unavailable_files_notice' ) );
		}
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
	}

	/**
	 * Display a clear administrator notice if any plugin module file is missing or unreadable.
	 *
	 * @since 3.0.7
	 * @return void
	 */
	public function render_unavailable_files_notice() {
		if ( ! current_user_can( 'manage_options' ) || empty( self::$unavailable_files ) ) {
			return;
		}

		$file_list = implode( ', ', self::$unavailable_files );
		printf(
			'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s <code>%3$s</code>. %4$s</p></div>',
			esc_html__( 'FBS Secure Optimize — Module File Unavailable:', 'fbs-secure-optimize' ),
			esc_html__( 'One or more plugin files could not be read and were safely skipped so your site stays online:', 'fbs-secure-optimize' ),
			esc_html( $file_list ),
			esc_html__( 'This usually happens when a hosting provider antivirus scanner (such as SiteGround, Imunify360, or ClamAV) quarantines a file with chmod 000. All other modules remain active; please restore or whitelist the file(s) in your host security panel or reinstall the latest version of FBS Secure Optimize.', 'fbs-secure-optimize' )
		);
	}

	/**
	 * Initialize main controller and fire extensibility hook for Pro add-on.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function init_plugin() {
		if ( ! class_exists( 'FBS_Secure_Optimize_Controller' ) ) {
			return;
		}

		FBS_Secure_Optimize_Controller::get_instance();

		/**
		 * Fires once FBS Secure Optimize core and modules are initialized.
		 *
		 * @since 2.0.0
		 */
		do_action( 'fbsseop_loaded' );
	}

	/**
	 * Plugin activation routine.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function activate() {
		$this->create_tables();
		$this->ensure_default_options();
	}

	/**
	 * Plugin deactivation routine.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function deactivate() {
		wp_clear_scheduled_hook( 'fbsseop_cleanup_database' );
		if ( class_exists( 'FBS_Secure_Optimize_Controller' ) ) {
			$cache_info = FBS_Secure_Optimize_Controller::get_cache_dir_info();
			if ( ! empty( $cache_info['basedir'] ) ) {
				FBS_Secure_Optimize_Controller::delete_cache_directory_contents( $cache_info['basedir'] );
			}
		}
	}

	/**
	 * Create login lockout tracking table via dbDelta.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function create_tables() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$table_name      = $wpdb->prefix . 'fbsseop_login_attempts';

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			ip_address varchar(45) NOT NULL,
			username varchar(191) NOT NULL,
			attempt_time datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			success tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY ip_address (ip_address),
			KEY attempt_time (attempt_time)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Seed or merge default settings without overwriting existing user preferences.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	private function ensure_default_options() {
		if ( ! class_exists( 'FBS_Secure_Optimize_Controller' ) ) {
			return;
		}

		$defaults = FBS_Secure_Optimize_Controller::get_default_settings();
		$existing = get_option( 'fbsseop_settings', false );

		if ( false === $existing || ! is_array( $existing ) ) {
			add_option( 'fbsseop_settings', $defaults );
			return;
		}

		$merged = FBS_Secure_Optimize_Controller::merge_settings_with_defaults( $existing );
		update_option( 'fbsseop_settings', $merged );
	}
}

FBS_Secure_Optimize::get_instance();
