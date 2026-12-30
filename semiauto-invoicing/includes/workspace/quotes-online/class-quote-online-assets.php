<?php
/**
 * CSS and JavaScript of the online part of the quotes.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Online_Assets' ) ) {
	/**
	 * Loads its files on the pages of the quotes and on the order screen.
	 */
	class OG_PSR_Quote_Online_Assets {

		const HANDLE = 'ogpsr-quote-online';

		/**
		 * Registers the hook.
		 */
		public static function init() {
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ), 31 );
		}

		/**
		 * Loads the files.
		 */
		public static function enqueue() {
			$screen    = get_current_screen();
			$is_quotes = wp_style_is( OG_PSR_Quote_Assets::HANDLE, 'enqueued' );
			if ( ! $is_quotes && ( ! $screen || ! in_array( $screen->id, OG_PSR_Workspace_Order_Box::get_screens(), true ) ) ) {
				return;
			}
			wp_enqueue_style( self::HANDLE, OG_PSR_URL . 'assets/css/ogpsr-quote-online.css', $is_quotes ? array( OG_PSR_Quote_Assets::HANDLE ) : array(), OG_PSR_Workspace_Assets::get_version( 'assets/css/ogpsr-quote-online.css' ) );
			if ( $is_quotes ) {
				wp_enqueue_script( self::HANDLE, OG_PSR_URL . 'assets/js/ogpsr-quote-online.js', array(), OG_PSR_Workspace_Assets::get_version( 'assets/js/ogpsr-quote-online.js' ), true );
			}
		}
	}
}
