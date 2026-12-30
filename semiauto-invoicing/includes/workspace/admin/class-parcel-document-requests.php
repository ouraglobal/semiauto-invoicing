<?php
/**
 * Requests about return slips and gift receipts.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Parcel_Document_Requests' ) ) {
	/**
	 * Works with the handlers all sales documents share: it looks for changes before they run, saves the settings of both
	 * types and leads addresses under "Payments" to the own pages.
	 */
	class OG_PSR_Parcel_Document_Requests {

		/**
		 * Hooks.
		 */
		public static function init() {
			// Before the shared handlers (priority 10).
			add_action( 'admin_post_ogpsr_sales_create', array( __CLASS__, 'refresh_before_request' ), 4 );
			add_action( 'admin_post_ogpsr_sales_send', array( __CLASS__, 'refresh_before_request' ), 4 );
			add_action( 'admin_post_ogpsr_sales_settings', array( __CLASS__, 'save_settings' ), 4 );
			add_action( 'admin_init', array( __CLASS__, 'open_own_page' ) );
			add_action( 'add_meta_boxes', array( __CLASS__, 'refresh_order' ), 5, 2 );
			add_action( 'add_meta_boxes', array( __CLASS__, 'rename_box' ), 20 );
		}

		/**
		 * Looks for a changed address, item or setting before a document is created or sent.
		 */
		public static function refresh_before_request() {
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return; // Refused by the handler itself.
			}
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by the handler; this only compares what is saved.
			$document = isset( $_POST['document'] ) && is_scalar( $_POST['document'] ) ? absint( wp_unslash( $_POST['document'] ) ) : 0;
			$order    = isset( $_POST['order'] ) && is_scalar( $_POST['order'] ) ? absint( wp_unslash( $_POST['order'] ) ) : 0;
			// phpcs:enable
			if ( $document > 0 ) {
				OG_PSR_Type_Parcel_Document::refresh( OG_PSR_Sales_Document_Store::get( $document ) );
			} elseif ( $order > 0 ) {
				self::refresh_all( $order );
			}
		}

		/**
		 * The same before the order box is drawn.
		 *
		 * @param string           $screen Screen.
		 * @param WP_Post|WC_Order $post   Order.
		 */
		public static function refresh_order( $screen, $post = null ) {
			$order = $post instanceof WP_Post && 'shop_order' !== $post->post_type ? false : wc_get_order( $post );
			if ( $order instanceof WC_Order && current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				self::refresh_all( $order->get_id() );
			}
		}

		/**
		 * The box in the order now has documents that are not about payments, so it gets a name that fits all of them.
		 */
		public static function rename_box() {
			if ( ! class_exists( 'OG_PSR_Workspace_Order_Box' ) || ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			foreach ( OG_PSR_Workspace_Order_Box::get_screens() as $screen ) {
				add_meta_box( 'ogpsr_sales_documents', __( 'More documents', 'semiauto-invoicing' ), array( 'OG_PSR_Workspace_Order_Box', 'render' ), $screen, 'side', 'default' );
			}
		}

		/**
		 * Saves the settings of one of both types and returns to their own tab.
		 */
		public static function save_settings() {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only chooses the type; verified below.
			$type = self::get_type( isset( $_POST['type'] ) && is_string( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '' );
			if ( ! $type ) {
				return;
			}
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'semiauto-invoicing' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( 'ogpsr_sales_settings_' . $type->get_id() );
			OG_PSR_Workspace_Settings::save( $type, wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce sanitizes each field by its type.
			set_transient(
				'ogpsr_sales_message_' . get_current_user_id(),
				array(
					'tone' => 'success',
					'text' => __( 'Your settings are saved.', 'semiauto-invoicing' ),
				),
				5 * MINUTE_IN_SECONDS
			);
			wp_safe_redirect( OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, OG_PSR_Section_Parcel_Documents::SETTINGS ) );
			exit;
		}

		/**
		 * Leads the shared addresses under "Payments" to the pages in "Documents".
		 */
		public static function open_own_page() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			$type = self::get_type( isset( $_GET['type'] ) && is_string( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '' );
			// phpcs:enable
			if ( OG_PSR_Workspace_Menu::get_slug( OG_PSR_Section_Payments::ID ) !== $page || ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			$document = OG_PSR_Sales_Document_Store::get( OG_PSR_Sales_Document_Page::get_query_id( 'document' ) );
			$url      = '';
			if ( $document && self::get_type( $document->get_type() ) ) {
				$url = OG_PSR_Section_Parcel_Documents::get_document_url( $document );
			} elseif ( $type ) {
				$url = OG_PSR_Section_Parcel_Documents::get_create_url( $type, OG_PSR_Sales_Document_Page::get_query_id( 'order' ) );
			}
			if ( '' !== $url ) {
				wp_safe_redirect( $url );
				exit;
			}
		}

		/**
		 * One of both types.
		 *
		 * @param string $id Type ID.
		 * @return OG_PSR_Type_Parcel_Document|null
		 */
		public static function get_type( $id ) {
			$type = '' !== $id ? OG_PSR_Sales_Document_Registry::get( $id ) : null;
			return $type instanceof OG_PSR_Type_Parcel_Document ? $type : null;
		}

		/**
		 * Compares both documents of an order with the order.
		 *
		 * @param int $order_id Order ID.
		 */
		private static function refresh_all( $order_id ) {
			foreach ( array( OG_PSR_Type_Return_Slip::ID, OG_PSR_Type_Gift_Receipt::ID ) as $type ) {
				OG_PSR_Type_Parcel_Document::refresh( OG_PSR_Sales_Document_Store::get_current( $type, $order_id ) );
			}
		}
	}
}
