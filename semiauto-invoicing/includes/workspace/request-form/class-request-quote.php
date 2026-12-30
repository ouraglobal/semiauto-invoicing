<?php
/**
 * Turns a request into a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Quote' ) ) {
	/**
	 * Fills in the quote form with what the customer entered and ties the saved quote to the request. One request gives one quote,
	 * and one quote is one order. Prices come from the products of the shop; where there is none, the shop enters it.
	 */
	class OG_PSR_Request_Quote {

		/**
		 * Request a quote came from, kept on the order.
		 */
		const META = '_ogpsr_quote_request';

		/**
		 * Connects the quotes.
		 */
		public static function init() {
			add_action( 'ogpsr_quote_fill', array( __CLASS__, 'connect' ), 10, 2 );
			add_filter( 'ogpsr_quote_order_entries', array( __CLASS__, 'add_step' ), 20, 2 );
		}

		/**
		 * Quote form with the entries of the request.
		 *
		 * @param array $request Request.
		 * @return array
		 */
		public static function get_form( array $request ) {
			$form = OG_PSR_Quote_Form::get_blank();
			$name = trim( (string) OG_PSR_Request_Store::get_value( $request, 'name' ) );
			$cut  = strrpos( $name, ' ' );
			$user = '' !== $request['email'] ? get_user_by( 'email', $request['email'] ) : false;

			$form['token']                 = $request['token'];
			$form['customer']              = $user ? $user->ID : 0;
			$form['billing']['first_name'] = false === $cut ? $name : substr( $name, 0, $cut );
			$form['billing']['last_name']  = false === $cut ? '' : substr( $name, $cut + 1 );
			foreach ( array( 'company', 'phone', 'country' ) as $key ) {
				$value = (string) OG_PSR_Request_Store::get_value( $request, $key );
				if ( '' !== $value ) {
					$form['billing'][ $key ] = $value;
				}
			}
			$form['billing']['email'] = (string) OG_PSR_Request_Store::get_value( $request, 'email' );
			foreach ( $request['fields'] as $field ) {
				foreach ( 'products' === $field['type'] ? (array) $field['value'] : array() as $row ) {
					$form['lines'][] = self::get_line( $row );
				}
			}
			return $form;
		}

		/**
		 * One line of the quote.
		 *
		 * @param array $row Product, name and quantity.
		 * @return array
		 */
		private static function get_line( array $row ) {
			$product = $row['product'] > 0 ? wc_get_product( $row['product'] ) : null;
			$line    = array(
				'product' => 0,
				'name'    => $row['name'],
				'qty'     => wc_format_localized_decimal( $row['qty'] ),
				'price'   => '',
				'tax'     => '',
			);
			if ( abs( (float) wc_stock_amount( (float) $row['qty'] ) - (float) $row['qty'] ) > 0.0001 ) {
				// This shop counts in whole quantities. The wish goes into the name, and the shop sets the price for it.
				$line['name'] .= ', ' . $line['qty'];
				$line['qty']   = '1';
				return $line;
			}
			// Of a product with variations the shop chooses the variation.
			return $product && ! $product->is_type( array( 'variable', 'grouped' ) ) ? array_intersect_key( OG_PSR_Quote_Form::describe( $product ), $line ) + $line : $line;
		}

		/**
		 * Ties a new quote to its request while it is saved.
		 *
		 * @param WC_Order $order Quote.
		 * @param array    $form  Quote form.
		 */
		public static function connect( $order, $form ) {
			if ( $order instanceof OG_PSR_Quote_Preview_Order || (int) $order->get_meta( self::META ) > 0 ) {
				return;
			}
			$request = OG_PSR_Request_Store::find_by_token( (string) ( $form['token'] ?? '' ) );
			if ( ! $request ) {
				return;
			}
			$order->update_meta_data( self::META, $request['id'] );
			/**
			 * Runs when a quote is written for a request, before the quote is saved.
			 *
			 * @param WC_Order $order   Quote.
			 * @param array    $request Request.
			 */
			do_action( 'ogpsr_request_quoted', $order, $request );
			add_action( 'woocommerce_after_order_object_save', array( __CLASS__, 'follow_save' ) );
		}

		/**
		 * Notes the quote on the request once the quote has a number.
		 *
		 * @param WC_Order $order Saved order.
		 */
		public static function follow_save( $order ) {
			$id = $order instanceof WC_Order ? (int) $order->get_meta( self::META ) : 0;
			if ( $id > 0 && OG_PSR_Request_Store::get( $id ) ) {
				OG_PSR_Request_Store::set_order( $id, $order->get_id() );
				remove_action( 'woocommerce_after_order_object_save', array( __CLASS__, 'follow_save' ) );
			}
		}

		/**
		 * Request of a quote.
		 *
		 * @param mixed $order Quote or order.
		 * @return array|null
		 */
		public static function get_request( $order ) {
			return $order instanceof WC_Order ? OG_PSR_Request_Store::get( (int) $order->get_meta( self::META ) ) : null;
		}

		/**
		 * First step in the box "From quote to order".
		 *
		 * @param array    $steps Steps.
		 * @param WC_Order $order Order.
		 * @return array
		 */
		public static function add_step( $steps, $order ) {
			$request = self::get_request( $order );
			if ( ! $request ) {
				return $steps;
			}
			$step = array(
				'kind'   => 'step',
				'title'  => __( 'Requested by the customer', 'semiauto-invoicing' ),
				'time'   => $request['time'],
				'number' => '',
				'name'   => (string) OG_PSR_Request_Store::get_value( $request, 'name' ),
				'text'   => '' !== $request['page'] ? $request['form_name'] . ', ' . $request['page'] : $request['form_name'],
			);
			return array_merge( array( $step ), (array) $steps );
		}
	}
}
