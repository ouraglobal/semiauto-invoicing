<?php
/**
 * Loader of the payment reminders.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Reminders_Loader' ) ) {
	/**
	 * Adds the payment reminder to the sales documents through their filters: the document type, its e-mail and its tab in
	 * "Payments".
	 */
	class OG_PSR_Reminders_Loader {

		/**
		 * Plugin folder of the workspace.
		 */
		const FOLDER = 'includes/workspace/';

		/**
		 * Waits until the payment requests (21) and the quotes (22) are loaded.
		 */
		public static function register() {
			add_action( 'plugins_loaded', array( __CLASS__, 'init' ), 24 );
		}

		/**
		 * Starts the reminders.
		 */
		public static function init() {
			if ( ! class_exists( 'OG_PSR_Type_Payment_Request_For_Orders' ) ) {
				return;
			}
			self::load( array( 'documents/class-reminders.php', 'documents/types/class-type-reminder.php' ) );
			// After the quotes (20), which put their own type in the place of every payment request.
			add_filter( 'ogpsr_sales_document_types', array( __CLASS__, 'add_type' ), 30 );
			add_filter( 'woocommerce_email_classes', array( __CLASS__, 'add_email' ) );
			if ( is_admin() && class_exists( 'OG_PSR_Section_Payment_Requests' ) ) {
				self::load( array( 'admin/sections/class-section-reminders.php' ) );
				OG_PSR_Section_Reminders::init();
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
			$types[] = new OG_PSR_Type_Reminder();
			return $types;
		}

		/**
		 * Adds the e-mail to WooCommerce > Settings > Emails.
		 *
		 * @param WC_Email[] $emails E-mails.
		 * @return WC_Email[]
		 */
		public static function add_email( $emails ) {
			self::load( array( 'emails/class-email-reminder.php' ) );
			$emails['OG_PSR_Email_Reminder'] = new OG_PSR_Email_Reminder();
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
