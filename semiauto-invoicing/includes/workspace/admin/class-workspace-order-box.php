<?php
/**
 * Box of the sales documents on the order screen.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Order_Box' ) ) {
	/**
	 * Shows the documents of an order and leads to the page that creates or sends them. It changes nothing itself.
	 */
	class OG_PSR_Workspace_Order_Box {

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		}

		/**
		 * Order screens of both WooCommerce order storages.
		 *
		 * @return string[]
		 */
		public static function get_screens() {
			return array( 'shop_order', 'woocommerce_page_wc-orders' );
		}

		/**
		 * Adds the box.
		 */
		public static function add() {
			if ( current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				foreach ( self::get_screens() as $screen ) {
					add_meta_box( 'ogpsr_sales_documents', __( 'Payment documents', 'semiauto-invoicing' ), array( __CLASS__, 'render' ), $screen, 'side', 'default' );
				}
			}
		}

		/**
		 * Draws the box.
		 *
		 * @param WC_Order|WP_Post $post Order or its post.
		 */
		public static function render( $post ) {
			$order = $post instanceof WC_Order ? $post : wc_get_order( $post->ID );
			if ( ! $order instanceof WC_Order || in_array( $order->get_status(), array( 'auto-draft', 'draft' ), true ) ) {
				echo '<p>' . esc_html__( 'Save the order first.', 'semiauto-invoicing' ) . '</p>';
				return;
			}
			$documents = OG_PSR_Sales_Document_Store::find( array( 'order_id' => $order->get_id() ) )['items'];
			echo '<div class="ogpsr-ws-box">';
			foreach ( $documents as $document ) {
				$type  = OG_PSR_Sales_Document_Registry::get( $document->get_type() );
				$badge = OG_PSR_Section_Payments::get_status_badge( $document );
				echo '<div class="ogpsr-ws-box__row"><a href="' . esc_url( OG_PSR_Section_Payments::get_document_url( $document ) ) . '">' . esc_html( trim( ( $type ? $type->get_label() : '' ) . ' ' . $document->get_number() ) ) . '</a>';
				echo '<span class="ogpsr-ws-box__status ogpsr-ws-box__status--' . esc_attr( $badge[0] ) . '">' . esc_html( $badge[1] ) . '</span></div>';
			}
			foreach ( OG_PSR_Sales_Document_Registry::get_types() as $type ) {
				$current = OG_PSR_Sales_Document_Store::get_current( $type->get_id(), $order->get_id() );
				$refusal = $type->get_refusal( new OG_PSR_Order_Source( $order ) );
				if ( null !== $refusal ) {
					if ( ! $current ) {
						/* translators: 1: document name, 2: reason */
						echo '<p class="description">' . esc_html( sprintf( __( '%1$s: %2$s', 'semiauto-invoicing' ), $type->get_label(), $refusal->get_error_message() ) ) . '</p>';
					}
				} elseif ( ! $current || $type->is_out_of_date( $current ) ) {
					if ( $current ) {
						echo '<p class="description">' . esc_html__( 'The order changed after this document was made.', 'semiauto-invoicing' ) . '</p>';
					}
					/* translators: %s: document name */
					echo '<a class="button" href="' . esc_url( OG_PSR_Workspace_Requests::get_create_url( $type, $order->get_id() ) ) . '">' . esc_html( sprintf( $current ? __( 'New version: %s', 'semiauto-invoicing' ) : __( 'Create: %s', 'semiauto-invoicing' ), $type->get_label() ) ) . '</a>';
				}
			}
			echo '</div>';
		}
	}
}
