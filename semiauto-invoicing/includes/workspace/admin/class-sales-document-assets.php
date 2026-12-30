<?php
/**
 * Admin styles of the sales documents.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document_Assets' ) ) {
	/**
	 * The only place that loads admin assets of the sales documents.
	 */
	class OG_PSR_Sales_Document_Assets {

		const HANDLE     = 'ogpsr-sales-documents-admin';
		const STYLESHEET = 'assets/css/ogpsr-sales-documents-admin.css';

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 25 );
		}

		/**
		 * Loads the styles on the pages of the menu and on the order screen.
		 *
		 * @param string $screen_id Screen ID.
		 */
		public static function enqueue( $screen_id ) {
			$is_workspace = in_array( (string) $screen_id, OG_PSR_Workspace_Menu::get_screens(), true );
			$screen       = get_current_screen();
			if ( $is_workspace || ( $screen && in_array( $screen->id, OG_PSR_Workspace_Order_Box::get_screens(), true ) ) ) {
				wp_enqueue_style( self::HANDLE, OG_PSR_URL . self::STYLESHEET, $is_workspace ? array( OG_PSR_Workspace_Assets::HANDLE ) : array( 'dashicons' ), OG_PSR_Workspace_Assets::get_version( self::STYLESHEET ) );
			}
		}
	}
}
