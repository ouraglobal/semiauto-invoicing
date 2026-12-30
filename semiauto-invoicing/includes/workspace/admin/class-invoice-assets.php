<?php
/**
 * Styles and script of the form for a new invoice.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Invoice_Assets' ) ) {
	/**
	 * Loads the files of the quote form, which this form shares, and the few rules of its own, only on its tab.
	 */
	class OG_PSR_Invoice_Assets {

		/**
		 * Handle.
		 */
		const HANDLE = 'ogpsr-invoice-form';

		/**
		 * Own styles.
		 */
		const STYLESHEET = 'assets/css/ogpsr-invoice-form.css';

		/**
		 * Hook, after the styles of the sales documents.
		 */
		public static function init() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 30 );
		}

		/**
		 * Loads the files.
		 */
		public static function enqueue() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses the files.
			$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			$tab  = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
			// phpcs:enable
			if ( OG_PSR_Workspace_Menu::get_slug( OG_PSR_Section_Documents::ID ) !== $page || OG_PSR_Invoice_Editor::TAB !== $tab ) {
				return;
			}
			wp_enqueue_style( 'woocommerce_admin_styles' );
			wp_enqueue_style( OG_PSR_Quote_Assets::HANDLE, OG_PSR_URL . OG_PSR_Quote_Assets::STYLESHEET, array( OG_PSR_Sales_Document_Assets::HANDLE, 'woocommerce_admin_styles' ), OG_PSR_Workspace_Assets::get_version( OG_PSR_Quote_Assets::STYLESHEET ) );
			wp_enqueue_style( self::HANDLE, OG_PSR_URL . self::STYLESHEET, array( OG_PSR_Quote_Assets::HANDLE ), OG_PSR_Workspace_Assets::get_version( self::STYLESHEET ) );
			wp_enqueue_script( OG_PSR_Quote_Assets::HANDLE, OG_PSR_URL . OG_PSR_Quote_Assets::SCRIPT, array( 'jquery', 'wc-enhanced-select' ), OG_PSR_Workspace_Assets::get_version( OG_PSR_Quote_Assets::SCRIPT ), true );
		}
	}
}
