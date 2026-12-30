<?php
/**
 * Loader of the payment requests.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Payment_Requests_Loader' ) ) {
	/**
	 * Adds the payment request to the sales documents through their filters: the document type, its e-mail, its pages in
	 * "Payments" and its list in "My Documents".
	 */
	class OG_PSR_Payment_Requests_Loader {

		/**
		 * Plugin folder of the workspace.
		 */
		const FOLDER = 'includes/workspace/';

		/**
		 * Waits until the sales documents are loaded (priority 20).
		 */
		public static function register() {
			add_action( 'plugins_loaded', array( __CLASS__, 'init' ), 21 );
		}

		/**
		 * Starts the payment requests.
		 */
		public static function init() {
			if ( ! class_exists( 'OG_PSR_Sales_Document_Registry' ) ) {
				return;
			}
			self::load(
				array(
					'documents/class-payment-details.php',
					'documents/types/class-type-payment-request.php',
					'frontend/class-customer-documents.php',
				)
			);
			add_filter( 'ogpsr_sales_document_types', array( __CLASS__, 'add_type' ) );
			add_filter( 'woocommerce_email_classes', array( __CLASS__, 'add_email' ) );
			OG_PSR_Customer_Documents::init();

			if ( is_admin() && class_exists( 'OG_PSR_Section_Payments' ) ) {
				self::load(
					array(
						'admin/class-sales-document-page.php',
						'admin/sections/class-section-payment-requests.php',
					)
				);
				OG_PSR_Section_Payment_Requests::init();
				add_filter( 'ogpsr_workspace_sections', array( __CLASS__, 'extend_section' ), 20 );
			}
		}

		/**
		 * Adds the document type.
		 *
		 * @param OG_PSR_Sales_Document_Type[] $types Types.
		 * @return OG_PSR_Sales_Document_Type[]
		 */
		public static function add_type( $types ) {
			$types   = (array) $types;
			$types[] = new OG_PSR_Type_Payment_Request();
			return $types;
		}

		/**
		 * Adds the e-mail to WooCommerce.
		 *
		 * @param WC_Email[] $emails E-mails.
		 * @return WC_Email[]
		 */
		public static function add_email( $emails ) {
			self::load( array( 'emails/class-email-payment-request.php' ) );
			$emails['OG_PSR_Email_Payment_Request'] = new OG_PSR_Email_Payment_Request();
			return $emails;
		}

		/**
		 * Puts the extended section "Payments" in the place of the one with receipts only.
		 *
		 * @param OG_PSR_Workspace_Section[] $sections Sections.
		 * @return OG_PSR_Workspace_Section[]
		 */
		public static function extend_section( $sections ) {
			foreach ( (array) $sections as $index => $section ) {
				if ( $section instanceof OG_PSR_Section_Payments ) {
					$sections[ $index ] = new OG_PSR_Section_Payment_Requests();
				}
			}
			return $sections;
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
