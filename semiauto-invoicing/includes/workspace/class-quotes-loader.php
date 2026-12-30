<?php
/**
 * Loads the quotes.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quotes_Loader' ) ) {
	/**
	 * Adds the quotes to the sales documents. The files of the sales documents stay as they are: type, e-mail and section
	 * connect through their filters.
	 */
	class OG_PSR_Quotes_Loader {

		/**
		 * Plugin folder of the workspace.
		 */
		const FOLDER = 'includes/workspace/';

		/**
		 * Waits until the payment requests are loaded.
		 */
		public static function register() {
			add_action( 'plugins_loaded', array( __CLASS__, 'init' ), 22 );
		}

		/**
		 * Starts the quotes.
		 */
		public static function init() {
			if ( ! class_exists( 'OG_PSR_Payment_Details' ) || ! class_exists( 'OG_PSR_Type_Payment_Request' ) ) {
				return;
			}
			self::load(
				array(
					'documents/class-quotes.php',
					'documents/class-quote-preview-order.php',
					'documents/class-quote-form.php',
					'documents/types/class-type-quote.php',
					'documents/types/class-type-payment-request-for-orders.php',
					'frontend/class-customer-quotes.php',
				)
			);
			OG_PSR_Quotes::init();
			OG_PSR_Customer_Quotes::init();
			add_filter( 'ogpsr_sales_document_types', array( __CLASS__, 'add_types' ), 20 );
			add_filter( 'woocommerce_email_classes', array( __CLASS__, 'add_email' ) );

			if ( is_admin() && class_exists( 'OG_PSR_Sales_Document_Page' ) ) {
				self::load(
					array(
						'admin/class-quote-assets.php',
						'admin/class-quote-requests.php',
						'admin/class-quote-order-screen.php',
						'admin/class-quote-editor.php',
						'admin/sections/class-section-quotes.php',
					)
				);
				OG_PSR_Quote_Assets::init();
				OG_PSR_Quote_Requests::init();
				OG_PSR_Quote_Order_Screen::init();
				add_filter( 'ogpsr_workspace_sections', array( __CLASS__, 'add_section' ), 30 );
			}
		}

		/**
		 * Adds the quote. A payment request is only made for orders, never for a quote.
		 *
		 * @param OG_PSR_Sales_Document_Type[] $types Types.
		 * @return OG_PSR_Sales_Document_Type[]
		 */
		public static function add_types( $types ) {
			$types = (array) $types;
			foreach ( $types as $index => $type ) {
				if ( $type instanceof OG_PSR_Type_Payment_Request ) {
					$types[ $index ] = new OG_PSR_Type_Payment_Request_For_Orders();
				}
			}
			$types[] = new OG_PSR_Type_Quote();
			return $types;
		}

		/**
		 * Adds the e-mail to WooCommerce > Settings > Emails.
		 *
		 * @param WC_Email[] $emails E-mails.
		 * @return WC_Email[]
		 */
		public static function add_email( $emails ) {
			self::load( array( 'emails/class-email-quote.php' ) );
			$emails['OG_PSR_Email_Quote'] = new OG_PSR_Email_Quote();
			return $emails;
		}

		/**
		 * Adds the section in front of the payments: a quote comes first.
		 *
		 * @param OG_PSR_Workspace_Section[] $sections Sections.
		 * @return OG_PSR_Workspace_Section[]
		 */
		public static function add_section( $sections ) {
			$sorted = array();
			$quotes = new OG_PSR_Section_Quotes();
			foreach ( (array) $sections as $section ) {
				if ( $quotes && $section instanceof OG_PSR_Section_Payments ) {
					$sorted[] = $quotes;
					$quotes   = null;
				}
				$sorted[] = $section;
			}
			if ( $quotes ) {
				$sorted[] = $quotes;
			}
			return $sorted;
		}

		/**
		 * Loads files of the workspace.
		 *
		 * @param string[] $files Files, relative to the workspace folder.
		 */
		private static function load( array $files ) {
			foreach ( $files as $file ) {
				require_once OG_PSR_PATH . self::FOLDER . $file;
			}
		}
	}
}
