<?php
/**
 * Orders that are still a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quotes' ) ) {
	/**
	 * A quote is a WooCommerce order with a mark, so WooCommerce calculates its prices and taxes. As long as it has the mark
	 * and waits as "Pending payment", nobody can pay it, the customer does not see it as an order, and no invoice, receipt,
	 * packing slip or e-invoice is made. When somebody moves the order on by hand, it is an order at once.
	 */
	class OG_PSR_Quotes {

		const META      = '_ogpsr_sales_quote';
		const META_DATA = '_ogpsr_sales_quote_data';
		const OPEN      = 'open';
		const DECLINED  = 'declined';
		const ORDERED   = 'ordered';

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_filter( 'ogpsr_allow_document_generation', array( __CLASS__, 'allow_document' ), 20, 2 );
			add_filter( 'ogpsr_document_generation_blocked_message', array( __CLASS__, 'explain_block' ) );
			add_filter( 'woocommerce_valid_order_statuses_for_payment', array( __CLASS__, 'filter_statuses' ), 1000, 2 );
			add_filter( 'woocommerce_valid_order_statuses_for_cancel', array( __CLASS__, 'filter_statuses' ), 1000, 2 );
			add_filter( 'woocommerce_order_query_args', array( __CLASS__, 'hide_from_customer' ) );
			add_action( 'template_redirect', array( __CLASS__, 'redirect_customer' ) );
			add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'follow_status' ), 5, 4 );
		}

		/**
		 * Whether an order is still a quote.
		 *
		 * @param mixed $order Order or order ID.
		 * @return bool
		 */
		public static function is_quote( $order ) {
			$order = $order instanceof WC_Abstract_Order ? $order : ( $order ? wc_get_order( $order ) : false );
			return $order instanceof WC_Order && $order->has_status( 'pending' ) && in_array( (string) $order->get_meta( self::META ), array( self::OPEN, self::DECLINED ), true );
		}

		/**
		 * What became of a quote.
		 *
		 * @param WC_Order $order Order.
		 * @return string open, declined, ordered or '' for an order that never was a quote.
		 */
		public static function get_mark( WC_Order $order ) {
			$mark = (string) $order->get_meta( self::META );
			if ( '' === $mark || self::is_quote( $order ) ) {
				return $mark;
			}
			return self::ORDERED !== $mark && $order->has_status( 'cancelled' ) ? self::DECLINED : self::ORDERED;
		}

		/**
		 * What the shop entered for a quote and WooCommerce has no place for. Without personal data.
		 *
		 * @param WC_Order $order Order.
		 * @return array{lines: array[], discount: string, valid: string, note: string, signature: string}
		 */
		public static function get_data( WC_Order $order ) {
			$data = $order->get_meta( self::META_DATA );
			return ( is_array( $data ) ? $data : array() ) + array(
				'lines'     => array(),
				'discount'  => '',
				'valid'     => '',
				'note'      => '',
				'signature' => '',
			);
		}

		/**
		 * Whether the order was changed on the order screen after the quote was saved.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		public static function is_changed_elsewhere( WC_Order $order ) {
			$now = ( new OG_PSR_Order_Source( $order ) )->get_signature();
			return self::get_data( $order )['signature'] !== $now;
		}

		/**
		 * IDs of all orders that are or were a quote, newest first.
		 *
		 * @param array $args Further arguments of wc_get_orders().
		 * @return int[]
		 */
		public static function find( array $args = array() ) {
			return array_map(
				'intval',
				(array) wc_get_orders(
					$args + array(
						'type'         => 'shop_order',
						'status'       => array_keys( wc_get_order_statuses() ),
						'meta_key'     => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Only IDs, on the pages of the quotes.
						'meta_compare' => 'EXISTS',
						'limit'        => -1,
						'orderby'      => 'ID',
						'order'        => 'DESC',
						'return'       => 'ids',
					)
				)
			);
		}

		/**
		 * Turns a quote into an order. The items and prices stay as quoted. The order gets the date of today, because it is
		 * placed today.
		 *
		 * @param WC_Order $order Order.
		 * @param string   $proof How the customer accepted, '' when nothing was entered.
		 * @return true|WP_Error
		 */
		public static function turn_into_order( WC_Order $order, $proof ) {
			if ( ! self::is_quote( $order ) ) {
				return new WP_Error( 'ogpsr_no_quote', __( 'This is no longer a quote. Nothing was changed.', 'semiauto-invoicing' ) );
			}
			$order->update_meta_data( self::META, self::ORDERED );
			$order->set_date_created( time() );
			$order->save();
			$text = '' !== $proof
				/* translators: %s: how the customer accepted, e.g. by e-mail */
				? sprintf( __( 'Turned into an order. Accepted by the customer: %s', 'semiauto-invoicing' ), $proof )
				: __( 'Turned into an order.', 'semiauto-invoicing' );
			self::note( $order, $text );
			// Documents the shop wants for new orders in "Pending payment" were held back until now.
			OG_PSR_Document_Trigger_Manager::handle_new_pending_order( $order->get_id() );
			self::announce( $order );
			return true;
		}

		/**
		 * Marks a quote as declined, or opens it again.
		 *
		 * @param WC_Order $order    Order.
		 * @param bool     $declined Declined or open.
		 * @return true|WP_Error
		 */
		public static function set_declined( WC_Order $order, $declined ) {
			if ( ! self::is_quote( $order ) ) {
				return new WP_Error( 'ogpsr_no_quote', __( 'This is no longer a quote. Nothing was changed.', 'semiauto-invoicing' ) );
			}
			$mark = $declined ? self::DECLINED : self::OPEN;
			if ( $mark !== (string) $order->get_meta( self::META ) ) {
				$order->update_meta_data( self::META, $mark );
				$order->save();
				self::note( $order, $declined ? __( 'Declined by the customer.', 'semiauto-invoicing' ) : __( 'Opened again.', 'semiauto-invoicing' ) );
				self::announce( $order );
			}
			return true;
		}

		/**
		 * Tells other parts what became of a quote.
		 *
		 * @param WC_Order $order Order.
		 */
		private static function announce( WC_Order $order ) {
			/**
			 * Fires after a quote became an order, was declined or was opened again.
			 *
			 * @param WC_Order $order Order.
			 * @param string   $mark  ordered, declined or open.
			 */
			do_action( 'ogpsr_quote_answered', $order, self::get_mark( $order ) );
		}

		/**
		 * Writes what happened to the order and to the history of its quote.
		 *
		 * @param WC_Order $order Order.
		 * @param string   $text  Text.
		 */
		private static function note( WC_Order $order, $text ) {
			/* translators: %s: what happened */
			$order->add_order_note( sprintf( __( 'Quote: %s', 'semiauto-invoicing' ), $text ), 0, true );
			$document = OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order->get_id() );
			if ( $document ) {
				OG_PSR_Sales_Document_Store::log( $document, 'note', $text );
			}
		}

		/**
		 * Keeps the mark in step when somebody changes the order status by hand.
		 *
		 * @param int      $order_id Order ID.
		 * @param string   $from     Old status.
		 * @param string   $to       New status.
		 * @param WC_Order $order    Order.
		 */
		public static function follow_status( $order_id, $from, $to, $order ) {
			if ( 'pending' !== $from || ! $order instanceof WC_Order || ! in_array( (string) $order->get_meta( self::META ), array( self::OPEN, self::DECLINED ), true ) ) {
				return;
			}
			$is_cancelled = 'cancelled' === $to;
			$order->update_meta_data( self::META, $is_cancelled ? self::DECLINED : self::ORDERED );
			$order->save_meta_data();
			/* translators: %s: order status */
			self::note( $order, sprintf( $is_cancelled ? __( 'Declined, because the order was changed to "%s".', 'semiauto-invoicing' ) : __( 'Turned into an order, because the order was changed to "%s".', 'semiauto-invoicing' ), wc_get_order_status_name( $to ) ) );
			self::announce( $order );
		}

		/**
		 * No document of an order is made from a quote.
		 *
		 * @param bool  $allowed Allowed.
		 * @param mixed $order   Order, refund or ID.
		 * @return bool
		 */
		public static function allow_document( $allowed, $order ) {
			return $allowed && ! self::is_quote( $order );
		}

		/**
		 * Says why, when the order on the screen is a quote.
		 *
		 * @param string $message Message.
		 * @return string
		 */
		public static function explain_block( $message ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses the text; the request is checked by its handler.
			$id = isset( $_REQUEST['order_id'] ) && is_scalar( $_REQUEST['order_id'] ) ? absint( wp_unslash( $_REQUEST['order_id'] ) ) : 0;
			return $id > 0 && self::is_quote( $id ) ? __( 'This is still a quote. Turn it into an order first, under SemiAuto Invoicing > Quotes.', 'semiauto-invoicing' ) : $message;
		}

		/**
		 * A quote can be neither paid nor cancelled by the customer.
		 *
		 * @param string[]      $statuses Statuses.
		 * @param WC_Order|null $order    Order.
		 * @return string[]
		 */
		public static function filter_statuses( $statuses, $order = null ) {
			return $order instanceof WC_Order && self::is_quote( $order ) ? array() : $statuses;
		}

		/**
		 * Leaves quotes out of the customer's lists of orders, where they would be shown as "Pending payment".
		 *
		 * @param array $args Arguments of the search.
		 * @return array
		 */
		public static function hide_from_customer( $args ) {
			$customer = $args['customer'] ?? ( $args['customer_id'] ?? '' );
			if ( is_admin() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || get_current_user_id() <= 0 || empty( $customer ) ) {
				return $args;
			}
			remove_filter( 'woocommerce_order_query_args', array( __CLASS__, 'hide_from_customer' ) );
			$quotes = array_filter(
				self::find(
					array(
						'customer_id' => get_current_user_id(),
						'status'      => array( 'wc-pending' ),
					)
				),
				array( __CLASS__, 'is_quote' )
			);
			add_filter( 'woocommerce_order_query_args', array( __CLASS__, 'hide_from_customer' ) );
			if ( $quotes ) {
				$args['exclude'] = array_merge( array_filter( (array) ( $args['exclude'] ?? array() ) ), $quotes ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Only the open quotes of this customer.
			}
			return $args;
		}

		/**
		 * Leads a customer who opens the order page of their quote to the quotes.
		 */
		public static function redirect_customer() {
			$order_id = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'view-order' ) ? absint( get_query_var( 'view-order' ) ) : 0;
			if ( $order_id > 0 && current_user_can( 'view_order', $order_id ) && self::is_quote( $order_id ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- Capability of WooCommerce.
				wp_safe_redirect( wc_get_account_endpoint_url( 'my-documents' ) );
				exit;
			}
		}
	}
}
