<?php
/**
 * Loader of the widgets on the WordPress dashboard.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Dashboard_Widgets_Loader' ) ) {
	/**
	 * Starts the widgets when the workspace and the quotes are there.
	 */
	class OG_PSR_Dashboard_Widgets_Loader {

		/**
		 * Plugin folder of the widgets.
		 */
		const FOLDER = 'includes/workspace/dashboard-widgets/';

		/**
		 * Waits until the workspace (20), the quotes (22) and the other documents (25) are loaded.
		 */
		public static function register() {
			add_action( 'plugins_loaded', array( __CLASS__, 'init' ), 26 );
		}

		/**
		 * Starts the widgets. They exist only in the admin area.
		 */
		public static function init() {
			if ( ! is_admin() || ! class_exists( 'OG_PSR_Section_Overview' ) || ! class_exists( 'OG_PSR_Section_Quotes' ) ) {
				return;
			}
			$files = array(
				'class-dashboard-figures.php',
				'class-dashboard-widget.php',
				'class-dashboard-documents.php',
				'class-dashboard-quotes.php',
				'class-dashboard-widgets.php',
				'class-dashboard-widget-assets.php',
			);
			foreach ( $files as $file ) {
				require_once OG_PSR_PATH . self::FOLDER . $file;
			}
			OG_PSR_Dashboard_Widgets::init();
			OG_PSR_Dashboard_Widget_Assets::init();
		}
	}
}
