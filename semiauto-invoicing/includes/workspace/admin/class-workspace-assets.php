<?php
/**
 * Stylesheets of the workspace.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Assets' ) ) {
	/**
	 * The only place that loads admin assets of the Free workspace.
	 */
	class OG_PSR_Workspace_Assets {

		/**
		 * Style handle.
		 */
		const HANDLE = 'ogpsr-workspace';

		/**
		 * Stylesheet, relative to the plugin folder.
		 */
		const STYLESHEET = 'assets/css/ogpsr-workspace.css';

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		}

		/**
		 * Loads the styles on the workspace pages, together with the plugin's admin styles, and on the plugin's
		 * WooCommerce settings for the link to the dashboard.
		 *
		 * @param string $screen_id Screen ID.
		 */
		public static function enqueue( $screen_id ) {
			$is_workspace = in_array( (string) $screen_id, OG_PSR_Workspace_Menu::get_screens(), true );
			if ( ! $is_workspace && ! wp_style_is( 'ogpsr-admin-style', 'enqueued' ) ) {
				return;
			}
			if ( $is_workspace && ! wp_style_is( 'ogpsr-admin-style', 'registered' ) ) {
				wp_register_style( 'ogpsr-admin-style', OG_PSR_URL . 'assets/css/ogpsr-admin.css', array( 'dashicons' ), OG_PSR_VERSION );
			}
			if ( ! $is_workspace && ! self::is_settings_tab() ) {
				return;
			}
			wp_enqueue_style( self::HANDLE, OG_PSR_URL . self::STYLESHEET, array( 'ogpsr-admin-style' ), self::get_version( self::STYLESHEET ) );
		}

		/**
		 * Version of a file in its address: the plugin version and the time the file was changed. Browsers keep a file for
		 * days under the same address, so a changed file needs a new one, also within one plugin version.
		 *
		 * @param string $file File, relative to the plugin folder.
		 * @return string
		 */
		public static function get_version( $file ) {
			global $wp_filesystem;
			if ( empty( $wp_filesystem ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				WP_Filesystem();
			}
			$changed = $wp_filesystem instanceof WP_Filesystem_Base ? (int) $wp_filesystem->mtime( OG_PSR_PATH . $file ) : 0;
			return OG_PSR_VERSION . ( $changed > 0 ? '.' . $changed : '' );
		}

		/**
		 * Whether the plugin's tab of the WooCommerce settings is open.
		 *
		 * @return bool
		 */
		private static function is_settings_tab() {
			global $current_tab;
			$screen = get_current_screen();
			return $screen && false !== strpos( (string) $screen->id, 'wc-settings' ) && 'pdf_smart_receipts' === $current_tab;
		}
	}
}
