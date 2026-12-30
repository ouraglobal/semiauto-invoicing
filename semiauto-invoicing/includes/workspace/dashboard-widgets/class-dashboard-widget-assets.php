<?php
/**
 * Styles and script of the widgets on the WordPress dashboard.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Dashboard_Widget_Assets' ) ) {
	/**
	 * Loads both files on the dashboard only, and only for users who see the widgets.
	 */
	class OG_PSR_Dashboard_Widget_Assets {

		const HANDLE = 'ogpsr-dashboard-widgets';
		const STYLE  = 'assets/css/ogpsr-dashboard-widgets.css';
		const SCRIPT = 'assets/js/ogpsr-dashboard-widgets.js';

		/**
		 * Registers the hook.
		 */
		public static function init() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		}

		/**
		 * Loads the files.
		 *
		 * @param string $screen_id Screen ID.
		 */
		public static function enqueue( $screen_id ) {
			if ( 'index.php' !== $screen_id || ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			wp_enqueue_style( self::HANDLE, OG_PSR_URL . self::STYLE, array( 'dashicons' ), OG_PSR_Workspace_Assets::get_version( self::STYLE ) );
			wp_enqueue_script( self::HANDLE, OG_PSR_URL . self::SCRIPT, array(), OG_PSR_Workspace_Assets::get_version( self::SCRIPT ), true );
		}
	}
}
