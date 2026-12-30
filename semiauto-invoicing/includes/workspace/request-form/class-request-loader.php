<?php
/**
 * Loads the form "Request a quote".
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Loader' ) ) {
	/**
	 * Visitors ask for a quote on a page of the shop. A request is a record of its own: it becomes a quote, and so an order, only
	 * when the shop writes the quote. Nothing a visitor sends uses up an order number.
	 */
	class OG_PSR_Request_Loader {

		/**
		 * Plugin folder of the form.
		 */
		const FOLDER = 'includes/workspace/request-form/';

		/**
		 * Waits until the online part of the quotes is loaded.
		 */
		public static function register() {
			add_action( 'plugins_loaded', array( __CLASS__, 'init' ), 23 );
			if ( function_exists( 'ogpsr_fs' ) ) {
				ogpsr_fs()->add_action( 'after_uninstall', array( __CLASS__, 'uninstall' ), 5 );
			}
		}

		/**
		 * Starts the form.
		 */
		public static function init() {
			if ( ! class_exists( 'OG_PSR_Quotes' ) || ! class_exists( 'OG_PSR_Quote_Form' ) ) {
				return;
			}
			foreach ( array( 'fields', 'forms', 'store', 'guard', 'view', 'api', 'quote', 'privacy', 'assets' ) as $part ) {
				require_once OG_PSR_PATH . self::FOLDER . 'class-request-' . $part . '.php';
			}
			if ( ! class_exists( 'OG_PSR_Workspace_Assets' ) ) {
				require_once OG_PSR_PATH . 'includes/workspace/admin/class-workspace-assets.php'; // Versions of the files.
			}
			OG_PSR_Request_Store::init();
			OG_PSR_Request_Assets::init();
			OG_PSR_Request_View::init();
			OG_PSR_Request_Api::init();
			OG_PSR_Request_Quote::init();
			OG_PSR_Request_Privacy::init();
			add_filter( 'woocommerce_email_classes', array( __CLASS__, 'add_email' ) );

			if ( is_admin() && class_exists( 'OG_PSR_Section_Quotes' ) ) {
				require_once OG_PSR_PATH . self::FOLDER . 'class-request-admin.php';
				require_once OG_PSR_PATH . self::FOLDER . 'class-request-editor.php';
				OG_PSR_Request_Admin::init();
				OG_PSR_Request_Editor::init();
			}
		}

		/**
		 * Adds the e-mail to the shop.
		 *
		 * @param array $emails E-mails of WooCommerce.
		 * @return array
		 */
		public static function add_email( $emails ) {
			require_once OG_PSR_PATH . self::FOLDER . 'class-email-request.php';
			$emails['OG_PSR_Email_Request'] = new OG_PSR_Email_Request();
			return $emails;
		}

		/**
		 * Deletes all requests with the plugin when the shop chose to delete its data. A request is not an invoice: nothing has to
		 * be kept. Runs before the options are deleted.
		 */
		public static function uninstall() {
			if ( 'yes' !== get_option( 'ogpsr_delete_on_uninstall', 'no' ) ) {
				return;
			}
			require_once OG_PSR_PATH . self::FOLDER . 'class-request-store.php';
			OG_PSR_Request_Store::delete_all();
		}
	}
}
