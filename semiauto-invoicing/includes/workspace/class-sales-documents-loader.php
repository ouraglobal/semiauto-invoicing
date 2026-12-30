<?php
/**
 * Loader of the sales documents: receipts now, further document types later.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Documents_Loader' ) ) {
	/**
	 * Loads the documents for every request, because customers download them and payments create them, and their pages
	 * for the admin area only.
	 */
	class OG_PSR_Sales_Documents_Loader {

		/**
		 * Plugin folder of the workspace.
		 */
		const FOLDER = 'includes/workspace/';

		/**
		 * Waits until the plugin and the workspace are loaded.
		 */
		public static function register() {
			add_action( 'plugins_loaded', array( __CLASS__, 'init' ), 20 );
		}

		/**
		 * Starts the documents.
		 */
		public static function init() {
			if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'OG_PSR_Settings' ) || ! class_exists( 'OG_PSR_PDF_Generator' ) ) {
				return;
			}
			self::load(
				array(
					'documents/interface-document-source.php',
					'documents/class-order-source.php',
					'documents/class-sales-document.php',
					'documents/class-sales-document-type.php',
					'documents/class-sales-document-registry.php',
					'documents/class-sales-document-store.php',
					'documents/class-sales-document-numbering.php',
					'documents/class-sales-document-renderer.php',
					'documents/class-sales-document-files.php',
					'documents/class-sales-document-mailer.php',
					'documents/class-sales-document-privacy.php',
					'documents/types/class-type-receipt.php',
					'frontend/class-workspace-account.php',
				)
			);
			OG_PSR_Sales_Document_Registry::init();
			OG_PSR_Sales_Document_Store::init();
			OG_PSR_Sales_Document_Files::init();
			OG_PSR_Sales_Document_Mailer::init();
			OG_PSR_Sales_Document_Privacy::init();
			OG_PSR_Workspace_Account::init();

			if ( is_admin() && class_exists( 'OG_PSR_Workspace_Section' ) ) {
				self::load(
					array(
						'admin/class-workspace-settings.php',
						'admin/class-workspace-requests.php',
						'admin/class-workspace-order-box.php',
						'admin/class-sales-document-assets.php',
						'admin/sections/class-section-payments.php',
					)
				);
				OG_PSR_Workspace_Requests::init();
				OG_PSR_Workspace_Order_Box::init();
				OG_PSR_Sales_Document_Assets::init();
				add_filter( 'ogpsr_workspace_sections', array( __CLASS__, 'add_sections' ) );
			}
		}

		/**
		 * Adds the sections of the sales documents to the menu.
		 *
		 * @param OG_PSR_Workspace_Section[] $sections Sections.
		 * @return OG_PSR_Workspace_Section[]
		 */
		public static function add_sections( $sections ) {
			$sections   = (array) $sections;
			$sections[] = new OG_PSR_Section_Payments();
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
