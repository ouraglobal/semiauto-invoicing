<?php
/**
 * Styles and scripts of the quotes.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Assets' ) ) {
	/**
	 * The only place that loads them, and only on the pages of the quotes.
	 */
	class OG_PSR_Quote_Assets {

		const HANDLE     = 'ogpsr-quotes';
		const STYLESHEET = 'assets/css/ogpsr-quotes.css';
		const SCRIPT     = 'assets/js/ogpsr-quotes.js';

		/**
		 * Registers the hook.
		 */
		public static function init() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 30 );
		}

		/**
		 * Loads the files. The search for products and customers is the one of WooCommerce.
		 */
		public static function enqueue() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses the files.
			$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			if ( OG_PSR_Workspace_Menu::get_slug( OG_PSR_Section_Quotes::ID ) !== $page ) {
				return;
			}
			wp_enqueue_style( 'woocommerce_admin_styles' );
			wp_enqueue_style( self::HANDLE, OG_PSR_URL . self::STYLESHEET, array( OG_PSR_Sales_Document_Assets::HANDLE, 'woocommerce_admin_styles' ), OG_PSR_Workspace_Assets::get_version( self::STYLESHEET ) );
			wp_enqueue_script( self::HANDLE, OG_PSR_URL . self::SCRIPT, array( 'jquery', 'wc-enhanced-select' ), OG_PSR_Workspace_Assets::get_version( self::SCRIPT ), true );
		}
	}
}
