<?php
/**
 * Workspace loader: the SemiAuto Invoicing sidebar menu and its pages.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Loader' ) ) {
	/**
	 * Loads and starts the workspace. The settings stay in WooCommerce > Settings > SemiAuto Invoicing.
	 */
	class OG_PSR_Workspace_Loader {

		/**
		 * Plugin folder of the workspace.
		 */
		const FOLDER = 'includes/workspace/';

		/**
		 * Option that says the stored figures are out of date ('1'), not autoloaded.
		 */
		const STALE_OPTION = 'ogpsr_workspace_stale';

		/**
		 * Settings the figures depend on.
		 */
		const WATCHED_OPTIONS = array(
			'ogpsr_a4_payment_terms',
			'ogpsr_payment_due_days',
			'ogpsr_a4_show_due_date',
			'ogpsr_a4_show_payment_terms',
			'ogpsr_invoice_confirmed_payment_methods',
		);

		/**
		 * Waits until the plugin itself is loaded.
		 */
		public static function register() {
			add_action( 'plugins_loaded', array( __CLASS__, 'init' ), 20 );
		}

		/**
		 * Starts the workspace. Without WooCommerce there are no orders to show and the plugin shows its own notice.
		 */
		public static function init() {
			if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'OG_PSR_Settings' ) ) {
				return;
			}
			self::watch_changes();
			if ( ! is_admin() ) {
				return;
			}
			$files = array(
				'admin/class-workspace-section.php',
				'admin/class-workspace-registry.php',
				'admin/class-workspace-table.php',
				'admin/class-workspace-page.php',
				'admin/class-workspace-assets.php',
				'admin/class-workspace-menu.php',
				'admin/sections/class-section-overview.php',
				'admin/sections/class-section-documents.php',
			);
			foreach ( $files as $file ) {
				require_once OG_PSR_PATH . self::FOLDER . $file;
			}
			OG_PSR_Workspace_Registry::init();
			OG_PSR_Workspace_Assets::init();
			OG_PSR_Workspace_Menu::init();
		}

		/**
		 * Notes that the figures are out of date when an order, a document or a setting they use changes. Nothing is
		 * calculated here, so saving an order stays as fast as before.
		 */
		private static function watch_changes() {
			$hooks = array(
				'woocommerce_new_order',
				'woocommerce_update_order',
				'woocommerce_trash_order',
				'woocommerce_untrash_order',
				'woocommerce_delete_order',
				'woocommerce_refund_created',
				'woocommerce_refund_deleted',
				'ogpsr_document_generated',
			);
			foreach ( $hooks as $hook ) {
				add_action( $hook, array( __CLASS__, 'mark_stale' ), 10, 0 );
			}
			foreach ( self::WATCHED_OPTIONS as $option ) {
				add_action( 'add_option_' . $option, array( __CLASS__, 'mark_stale' ), 10, 0 );
				add_action( 'update_option_' . $option, array( __CLASS__, 'mark_stale' ), 10, 0 );
				add_action( 'delete_option_' . $option, array( __CLASS__, 'mark_stale' ), 10, 0 );
			}
		}

		/**
		 * Marks the stored figures as out of date. Writes only the first time.
		 */
		public static function mark_stale() {
			if ( '1' !== (string) get_option( self::STALE_OPTION, '' ) ) {
				update_option( self::STALE_OPTION, '1', false );
			}
		}
	}
}
