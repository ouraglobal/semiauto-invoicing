<?php
/**
 * Loads the online part of the quotes.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Online_Loader' ) ) {
	/**
	 * The private link on which a customer accepts or declines a quote, its e-mails and what the shop sees of it. Connects to
	 * the quotes through their filters.
	 */
	class OG_PSR_Quote_Online_Loader {

		/**
		 * Plugin folder.
		 */
		const FOLDER = 'includes/workspace/quotes-online/';

		/**
		 * Waits until the quotes are loaded (priority 22).
		 */
		public static function register() {
			add_action( 'plugins_loaded', array( __CLASS__, 'init' ), 23 );
		}

		/**
		 * Loads and starts the parts.
		 */
		public static function init() {
			if ( ! class_exists( 'OG_PSR_Quotes' ) || ! class_exists( 'OG_PSR_Type_Quote' ) ) {
				return;
			}
			foreach ( array( 'link', 'legal', 'trail', 'answers', 'online-mails', 'page' ) as $part ) {
				require_once OG_PSR_PATH . self::FOLDER . 'class-quote-' . $part . '.php';
			}
			if ( ! class_exists( 'OG_PSR_Workspace_Assets' ) ) {
				require_once OG_PSR_PATH . 'includes/workspace/admin/class-workspace-assets.php'; // Versions of the stylesheets.
			}
			OG_PSR_Quote_Link::init();
			OG_PSR_Quote_Trail::init();
			OG_PSR_Quote_Online_Mails::init();
			OG_PSR_Quote_Page::init();
			if ( is_admin() && class_exists( 'OG_PSR_Section_Quotes' ) ) {
				require_once OG_PSR_PATH . self::FOLDER . 'class-quote-online-admin.php';
				require_once OG_PSR_PATH . self::FOLDER . 'class-quote-online-assets.php';
				OG_PSR_Quote_Online_Admin::init();
				OG_PSR_Quote_Online_Assets::init();
			}
		}
	}
}
