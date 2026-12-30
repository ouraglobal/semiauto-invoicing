<?php
/**
 * Loader of the return slip, the gift receipt and the form for a new invoice.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Parcel_Documents_Loader' ) ) {
	/**
	 * Adds both documents to the sales documents through their filters, and their pages and the form to "Documents".
	 */
	class OG_PSR_Parcel_Documents_Loader {

		/**
		 * Plugin folder of the workspace.
		 */
		const FOLDER = 'includes/workspace/';

		/**
		 * Waits until the sales documents (20), the payment requests (21), the quotes (22) and the reminders (24) are loaded.
		 */
		public static function register() {
			add_action( 'plugins_loaded', array( __CLASS__, 'init' ), 25 );
		}

		/**
		 * Starts everything.
		 */
		public static function init() {
			if ( ! class_exists( 'OG_PSR_Sales_Document_Registry' ) || ! class_exists( 'OG_PSR_Quote_Form' ) ) {
				return;
			}
			self::load(
				array(
					'documents/types/class-type-parcel-document.php',
					'documents/types/class-type-return-slip.php',
					'documents/types/class-type-gift-receipt.php',
					'documents/class-invoice-mails.php',
					'frontend/class-customer-parcel-documents.php',
				)
			);
			add_filter( 'ogpsr_sales_document_types', array( __CLASS__, 'add_types' ), 30 );
			add_filter( 'woocommerce_email_classes', array( __CLASS__, 'add_emails' ) );
			OG_PSR_Invoice_Mails::init();
			OG_PSR_Customer_Parcel_Documents::init();

			if ( is_admin() && class_exists( 'OG_PSR_Section_Documents' ) && class_exists( 'OG_PSR_Quote_Requests' ) ) {
				self::load(
					array(
						'admin/sections/class-section-parcel-documents.php',
						'admin/class-parcel-document-requests.php',
						'documents/class-invoice-form.php',
						'admin/class-invoice-editor.php',
						'admin/class-invoice-requests.php',
						'admin/class-invoice-assets.php',
					)
				);
				OG_PSR_Section_Parcel_Documents::init();
				OG_PSR_Parcel_Document_Requests::init();
				OG_PSR_Invoice_Editor::init();
				OG_PSR_Invoice_Requests::init();
				OG_PSR_Invoice_Assets::init();
			}
		}

		/**
		 * Adds the document types.
		 *
		 * @param OG_PSR_Sales_Document_Type[] $types Types.
		 * @return OG_PSR_Sales_Document_Type[]
		 */
		public static function add_types( $types ) {
			$types   = (array) $types;
			$types[] = new OG_PSR_Type_Return_Slip();
			$types[] = new OG_PSR_Type_Gift_Receipt();
			return $types;
		}

		/**
		 * Adds the e-mails to WooCommerce > Settings > Emails.
		 *
		 * @param WC_Email[] $emails E-mails.
		 * @return WC_Email[]
		 */
		public static function add_emails( $emails ) {
			self::load( array( 'emails/class-email-parcel-document.php', 'emails/class-email-return-slip.php', 'emails/class-email-gift-receipt.php' ) );
			$emails['OG_PSR_Email_Return_Slip']  = new OG_PSR_Email_Return_Slip();
			$emails['OG_PSR_Email_Gift_Receipt'] = new OG_PSR_Email_Gift_Receipt();
			return $emails;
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
