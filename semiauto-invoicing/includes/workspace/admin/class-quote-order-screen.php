<?php
/**
 * Quotes on the order screens of WooCommerce.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Order_Screen' ) ) {
	/**
	 * Shows that an order is still a quote: in the list of orders and in the box beside the order.
	 */
	class OG_PSR_Quote_Order_Screen {

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'mark_in_list' ), 20, 2 );
			add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'mark_in_list' ), 20, 2 );
			add_filter( 'woocommerce_order_actions', array( __CLASS__, 'remove_actions' ), 20, 2 );
			add_action( 'add_meta_boxes', array( __CLASS__, 'change_box' ), 20, 2 );
			add_action( 'init', array( __CLASS__, 'explain_download' ), 9 );
		}

		/**
		 * The buttons A4, Receipt and Pack of a quote: says why there is no document, before the download answers "unsupported format".
		 */
		public static function explain_download() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only a text is shown; the request itself is refused by the download.
			$id = isset( $_GET['ogpsr_download_order'] ) && is_scalar( $_GET['ogpsr_download_order'] ) ? absint( wp_unslash( $_GET['ogpsr_download_order'] ) ) : 0;
			if ( $id > 0 && current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) && OG_PSR_Quotes::is_quote( $id ) ) {
				wp_die( esc_html__( 'This is still a quote. Turn it into an order first, under SemiAuto Invoicing > Quotes.', 'semiauto-invoicing' ), esc_html__( 'Quote', 'semiauto-invoicing' ), array( 'response' => 403 ) );
			}
		}

		/**
		 * Adds "Quote" beside the status, which is "Pending payment" as long as nobody ordered.
		 *
		 * @param string       $column Column.
		 * @param WC_Order|int $order  Order or its ID.
		 */
		public static function mark_in_list( $column, $order ) {
			if ( 'order_status' === $column && OG_PSR_Quotes::is_quote( $order ) ) {
				echo ' <mark class="order-status"><span>' . esc_html__( 'Quote', 'semiauto-invoicing' ) . '</span></mark>';
			}
		}

		/**
		 * The e-mail with the order details asks for the payment, so it is not offered for a quote.
		 *
		 * @param array         $actions Actions.
		 * @param WC_Order|null $order   Order.
		 * @return array
		 */
		public static function remove_actions( $actions, $order = null ) {
			if ( $order instanceof WC_Order && OG_PSR_Quotes::is_quote( $order ) ) {
				unset( $actions['send_order_details'], $actions['send_order_details_admin'] );
			}
			return $actions;
		}

		/**
		 * Fits the box of the sales documents to the order.
		 *
		 * @param string           $screen Screen.
		 * @param WP_Post|WC_Order $post   Order.
		 */
		public static function change_box( $screen, $post = null ) {
			$order = $post instanceof WP_Post && 'shop_order' !== $post->post_type ? false : wc_get_order( $post );
			if ( ! $order instanceof WC_Order || ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			$is_quote = OG_PSR_Quotes::is_quote( $order );
			foreach ( OG_PSR_Workspace_Order_Box::get_screens() as $id ) {
				add_meta_box( 'ogpsr_sales_documents', $is_quote ? __( 'Quote', 'semiauto-invoicing' ) : __( 'Payment documents', 'semiauto-invoicing' ), array( __CLASS__, $is_quote ? 'render_quote' : 'render_order' ), $id, 'side', $is_quote ? 'high' : 'default' );
			}
		}

		/**
		 * Box of a quote.
		 *
		 * @param WC_Order|WP_Post $post Order or its post.
		 */
		public static function render_quote( $post ) {
			$order    = $post instanceof WC_Order ? $post : wc_get_order( $post->ID );
			$document = OG_PSR_Type_Quote::refresh( OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order->get_id() ) );
			$state    = OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID )->get_state( $order, $document );
			echo '<div class="ogpsr-ws-box"><div class="ogpsr-ws-box__row"><strong>' . esc_html( $document ? $document->get_number() : __( 'Not created yet', 'semiauto-invoicing' ) ) . '</strong>';
			echo '<span class="ogpsr-ws-box__status ogpsr-ws-box__status--' . esc_attr( $state['tone'] ) . '">' . esc_html( $state['text'] ) . '</span></div>';
			echo '<p class="description">' . esc_html__( 'Still a quote: the customer cannot pay it, and no invoice is made. When you change the status of the order, it becomes an order.', 'semiauto-invoicing' ) . '</p>';
			echo '<a class="button" href="' . esc_url( OG_PSR_Section_Quotes::get_quote_url( $order->get_id() ) ) . '">' . esc_html__( 'Open the quote', 'semiauto-invoicing' ) . '</a></div>';
		}

		/**
		 * Box of an order, without the hint that it is no quote.
		 *
		 * @param WC_Order|WP_Post $post Order or its post.
		 */
		public static function render_order( $post ) {
			ob_start();
			OG_PSR_Workspace_Order_Box::render( $post );
			$html = (string) ob_get_clean();
			$type = OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID );
			$html = (string) preg_replace( '~<p class="description">' . preg_quote( esc_html( $type->get_label() ), '~' ) . ':[^<]*</p>~u', '', $html );
			echo wp_kses_post( $html );
		}
	}
}
