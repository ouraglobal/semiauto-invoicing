<?php
/**
 * What the shop enters for a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Form' ) ) {
	/**
	 * Reads the form, fills an order with it and reads it back from a saved quote. Prices and taxes are calculated by
	 * WooCommerce, in the same way for the live preview and for the saved quote.
	 */
	class OG_PSR_Quote_Form {

		const ADDRESS   = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'postcode', 'city', 'state', 'country' );
		const MAX_LINES = 100;

		/**
		 * Empty form.
		 *
		 * @return array
		 */
		public static function get_blank() {
			$address = array_fill_keys( self::ADDRESS, '' );
			$country = (string) WC()->countries->get_base_country();
			return array(
				'order'          => 0,
				'token'          => wp_generate_uuid4(),
				'customer'       => 0,
				'billing'        => array( 'country' => $country ) + $address + array(
					'email' => '',
					'phone' => '',
				),
				'shipping'       => $address,
				'lines'          => array(),
				'discount'       => '',
				'shipping_title' => '',
				'shipping_cost'  => '',
				'no_tax'         => false,
				'valid'          => wp_date( 'Y-m-d', time() + OG_PSR_Type_Quote::get_days() * DAY_IN_SECONDS ),
				'note'           => '',
			);
		}

		/**
		 * Cleans what was entered. Nothing is corrected silently: what cannot be used is named in "errors".
		 *
		 * @param array $input Input without slashes.
		 * @return array Form with "errors" (string[]).
		 */
		public static function clean( array $input ) {
			$text   = static function ( $value ) {
				return is_scalar( $value ) ? trim( sanitize_text_field( (string) $value ) ) : '';
			};
			$errors = array();
			$form   = self::get_blank();
			$token  = $text( $input['token'] ?? '' );

			$form['order']    = is_scalar( $input['order'] ?? null ) ? absint( $input['order'] ) : 0;
			$form['token']    = wp_is_uuid( $token ) ? $token : $form['token'];
			$form['customer'] = is_scalar( $input['customer'] ?? null ) ? absint( $input['customer'] ) : 0;
			if ( $form['customer'] > 0 && ! get_userdata( $form['customer'] ) ) {
				$errors[]         = __( 'This customer account does not exist.', 'semiauto-invoicing' );
				$form['customer'] = 0;
			}
			foreach ( array( 'billing', 'shipping' ) as $group ) {
				foreach ( array_keys( $form[ $group ] ) as $key ) {
					$form[ $group ][ $key ] = $text( $input[ $group ][ $key ] ?? '' );
				}
				$country = strtoupper( $form[ $group ]['country'] );
				if ( '' !== $country && ! isset( WC()->countries->get_countries()[ $country ] ) ) {
					$errors[] = __( 'Choose the country from the list.', 'semiauto-invoicing' );
					$country  = '';
				}
				$form[ $group ]['country'] = $country;
				$state                     = self::find_state( $country, $form[ $group ]['state'] );
				if ( null === $state ) {
					/* translators: %s: state or region */
					$errors[] = sprintf( __( 'WooCommerce does not know the state "%s" in this country. Taxes can depend on it.', 'semiauto-invoicing' ), $form[ $group ]['state'] );
				} else {
					$form[ $group ]['state'] = $state;
				}
			}
			if ( '' !== $form['billing']['email'] && ! is_email( $form['billing']['email'] ) ) {
				$errors[] = __( 'Enter a valid e-mail address.', 'semiauto-invoicing' );
			}
			$form['shipping_title'] = $text( $input['shipping_title'] ?? '' );
			$form['no_tax']         = ! empty( $input['no_tax'] ) && wc_tax_enabled();
			$form['note']           = is_scalar( $input['note'] ?? null ) ? trim( sanitize_textarea_field( (string) $input['note'] ) ) : '';

			$form['shipping_cost'] = $text( $input['shipping_cost'] ?? '' );
			$cost                  = self::get_number( $form['shipping_cost'] );
			if ( '' !== $form['shipping_cost'] && ( null === $cost || $cost < 0 ) ) {
				$errors[] = __( 'The shipping cost is not a valid amount.', 'semiauto-invoicing' );
			}
			$form['discount'] = $text( $input['discount'] ?? '' );
			$discount         = self::get_number( rtrim( $form['discount'], '% ' ) );
			if ( '' !== $form['discount'] && ( null === $discount || $discount < 0 || $discount > 100 ) ) {
				$errors[] = __( 'The discount must be between 0 and 100 percent.', 'semiauto-invoicing' );
			}

			$valid         = $text( $input['valid'] ?? '' );
			$form['valid'] = $valid;
			$day           = DateTimeImmutable::createFromFormat( '!Y-m-d', $valid );
			if ( ! $day || $day->format( 'Y-m-d' ) !== $valid ) {
				$errors[] = __( 'Enter the day until which the quote is valid.', 'semiauto-invoicing' );
			}

			foreach ( is_array( $input['lines'] ?? null ) ? $input['lines'] : array() as $index => $line ) {
				if ( ! is_int( $index ) || ! is_array( $line ) ) {
					continue; // The empty row the browser copies has no number.
				}
				$entry = array(
					'product' => is_scalar( $line['product'] ?? null ) ? absint( $line['product'] ) : 0,
					'name'    => $text( $line['name'] ?? '' ),
					'qty'     => $text( $line['qty'] ?? '' ),
					'price'   => $text( $line['price'] ?? '' ),
					'tax'     => $text( $line['tax'] ?? '' ),
				);
				if ( 0 === $entry['product'] && '' === $entry['name'] && '' === $entry['price'] ) {
					continue; // Row that was never filled in.
				}
				$form['lines'][] = $entry;
				$problem         = self::get_line_problem( $entry );
				if ( '' !== $problem ) {
					$name = '' !== $entry['name'] ? $entry['name'] : '#' . count( $form['lines'] );
					/* translators: 1: name of the item, 2: problem */
					$errors[] = sprintf( __( '%1$s: %2$s', 'semiauto-invoicing' ), $name, $problem );
				}
			}
			if ( ! $form['lines'] ) {
				$errors[] = __( 'Add at least one item.', 'semiauto-invoicing' );
			} elseif ( count( $form['lines'] ) > self::MAX_LINES ) {
				/* translators: %s: number */
				$errors[] = sprintf( __( 'A quote can have up to %s items.', 'semiauto-invoicing' ), number_format_i18n( self::MAX_LINES ) );
			}
			$form['errors'] = array_values( array_unique( $errors ) );
			/**
			 * Filters the cleaned form, for fields that were added to it.
			 *
			 * @param array $form  Form with "errors".
			 * @param array $input Input without slashes, not cleaned.
			 */
			return (array) apply_filters( 'ogpsr_quote_form', $form, $input );
		}

		/**
		 * What is wrong with an item.
		 *
		 * @param array $line Item.
		 * @return string '' when it can be used.
		 */
		private static function get_line_problem( array $line ) {
			if ( $line['product'] > 0 && ! wc_get_product( $line['product'] ) ) {
				return __( 'This product does not exist any more. Remove it or add it as your own item.', 'semiauto-invoicing' );
			}
			if ( '' === $line['name'] ) {
				return __( 'Enter a name.', 'semiauto-invoicing' );
			}
			$price = self::get_number( $line['price'] );
			if ( null === $price || $price < 0 ) {
				return __( 'Enter the price of one piece.', 'semiauto-invoicing' );
			}
			$quantity = self::get_number( $line['qty'] );
			if ( null === $quantity || $quantity <= 0 ) {
				return __( 'Enter a quantity above zero.', 'semiauto-invoicing' );
			}
			if ( abs( (float) wc_stock_amount( $quantity ) - $quantity ) > 0.0001 ) {
				return __( 'WooCommerce uses whole quantities in this shop. Write the exact quantity into the name, for example "Assembly, 2.5 hours", and enter quantity 1.', 'semiauto-invoicing' );
			}
			return '';
		}

		/**
		 * Number the shop entered, in its own format or with a point.
		 *
		 * @param string $value Value.
		 * @return float|null Null when it is no number.
		 */
		public static function get_number( $value ) {
			$value     = str_replace( array( ' ', "\u{a0}" ), '', (string) $value );
			$separator = wc_get_price_decimal_separator();
			$thousands = wc_get_price_thousand_separator();
			if ( $separator !== $thousands && '' !== $thousands && false !== strpos( $value, $separator ) ) {
				$value = str_replace( $thousands, '', $value );
			}
			$value = str_replace( $separator, '.', $value );
			return 1 === preg_match( '~^-?\d+(\.\d+)?$~', $value ) ? (float) $value : null;
		}

		/**
		 * Code of a state, entered as code or name.
		 *
		 * @param string $country Country.
		 * @param string $state   State.
		 * @return string|null Null when WooCommerce has a list for the country and the state is not in it.
		 */
		private static function find_state( $country, $state ) {
			$states = '' !== $country ? (array) WC()->countries->get_states( $country ) : array();
			if ( '' === $state || ! $states ) {
				return $state;
			}
			foreach ( $states as $code => $name ) {
				if ( mb_strtolower( $state ) === mb_strtolower( (string) $code ) || mb_strtolower( $state ) === mb_strtolower( OG_PSR_Order_Source::to_text( $name ) ) ) {
					return (string) $code;
				}
			}
			return null;
		}

		/**
		 * Unsaved order with the content of the form, for the preview.
		 *
		 * @param array $form Cleaned form.
		 * @return WC_Order
		 */
		public static function get_preview_order( array $form ) {
			$order = new OG_PSR_Quote_Preview_Order();
			self::fill( $order, $form );
			return $order;
		}

		/**
		 * Saves the form as a quote.
		 *
		 * @param array $form Cleaned form without errors.
		 * @return int|WP_Error Order ID.
		 */
		public static function save( array $form ) {
			$lock = 'quote_' . ( $form['order'] > 0 ? $form['order'] : $form['token'] );
			if ( ! OG_PSR_Sales_Document_Numbering::lock( $lock ) ) {
				return new WP_Error( 'ogpsr_busy', __( 'This quote is being saved at the moment. Please try again in a minute.', 'semiauto-invoicing' ) );
			}
			$known = 'ogpsr_quote_' . md5( $form['token'] );
			try {
				// The same form sent twice belongs to the same quote.
				$order_id = $form['order'] > 0 ? $form['order'] : (int) get_transient( $known );
				$order    = $order_id > 0 ? wc_get_order( $order_id ) : new WC_Order();
				if ( $order_id > 0 && ! self::is_editable( $order ) ) {
					return new WP_Error( 'ogpsr_not_editable', __( 'This quote was changed on the order screen or is already an order. It was not saved here.', 'semiauto-invoicing' ) );
				}
				wc_transaction_query( 'start' );
				if ( $order_id > 0 ) {
					$order->remove_order_items();
				} else {
					$order->set_created_via( 'ogpsr-quote' );
					$order->update_meta_data( OG_PSR_Quotes::META, OG_PSR_Quotes::OPEN );
				}
				self::fill( $order, $form );
				$order = wc_get_order( $order->get_id() );
				$data  = OG_PSR_Quotes::get_data( $order );
				$order->update_meta_data( OG_PSR_Quotes::META_DATA, array( 'signature' => ( new OG_PSR_Order_Source( $order ) )->get_signature() ) + $data );
				$order->save();
				wc_transaction_query( 'commit' );
				set_transient( $known, $order->get_id(), DAY_IN_SECONDS );
				return $order->get_id();
			} catch ( \Throwable $e ) {
				wc_transaction_query( 'rollback' );
				OG_PSR_Logger::error( 'Quote not saved: ' . $e->getMessage(), $form['order'] );
				/* translators: %s: reason */
				return new WP_Error( 'ogpsr_not_saved', sprintf( __( 'The quote could not be saved: %s', 'semiauto-invoicing' ), $e->getMessage() ) );
			} finally {
				OG_PSR_Sales_Document_Numbering::unlock( $lock );
			}
		}

		/**
		 * Whether a quote can be changed in the form without losing something that was entered on the order screen.
		 *
		 * @param mixed $order Order.
		 * @return bool
		 */
		public static function is_editable( $order ) {
			return $order instanceof WC_Order && OG_PSR_Quotes::is_quote( $order ) && ! OG_PSR_PDF_Generator::is_personal_data_erased( $order ) && ! OG_PSR_Quotes::is_changed_elsewhere( $order );
		}

		/**
		 * Puts the content of the form into an order without items and lets WooCommerce calculate it.
		 *
		 * @param WC_Order $order Order.
		 * @param array    $form  Cleaned form.
		 */
		private static function fill( WC_Order $order, array $form ) {
			if ( ! $order->get_id() ) {
				$order->set_currency( get_woocommerce_currency() );
			}
			$order->set_prices_include_tax( wc_prices_include_tax() );
			$order->set_customer_id( $form['customer'] );
			$order->set_address( $form['billing'], 'billing' );
			$has_delivery = '' !== $form['shipping']['address_1'] || '' !== $form['shipping']['city'];
			$order->set_address( $has_delivery ? $form['shipping'] : array_intersect_key( $form['billing'], $form['shipping'] ), 'shipping' );
			$order->update_meta_data( 'is_vat_exempt', $form['no_tax'] ? 'yes' : 'no' );
			$order->update_meta_data(
				OG_PSR_Quotes::META_DATA,
				array(
					'lines'    => $form['lines'],
					'discount' => $form['discount'],
					'valid'    => $form['valid'],
					'note'     => $form['note'],
				)
			);
			$discount = (float) self::get_number( rtrim( $form['discount'], '% ' ) );
			foreach ( $form['lines'] as $line ) {
				if ( '' !== self::get_line_problem( $line ) ) {
					continue; // Only in the preview: a form with errors is not saved.
				}
				$product = $line['product'] > 0 ? wc_get_product( $line['product'] ) : null;
				$item    = new WC_Order_Item_Product();
				if ( $product ) {
					$item->set_product( $product );
				} else {
					$product = new WC_Product_Simple();
					$product->set_tax_class( $line['tax'] );
					$item->set_tax_class( $product->get_tax_class() );
				}
				$quantity = (float) self::get_number( $line['qty'] );
				// The same function WooCommerce uses when a product is added to an order.
				$subtotal = (float) wc_get_price_excluding_tax(
					$product,
					array(
						'qty'   => $quantity,
						'price' => self::get_number( $line['price'] ),
						'order' => $order,
					)
				);
				$item->set_props(
					array(
						'name'     => $line['name'],
						'quantity' => $quantity,
						'subtotal' => $subtotal,
						'total'    => $subtotal * ( 1 - min( 100, max( 0, $discount ) ) / 100 ),
					)
				);
				$order->add_item( $item );
			}
			if ( '' !== $form['shipping_cost'] && null !== self::get_number( $form['shipping_cost'] ) ) {
				$shipping = new WC_Order_Item_Shipping();
				$shipping->set_props(
					array(
						'method_title' => '' !== $form['shipping_title'] ? $form['shipping_title'] : __( 'Shipping', 'semiauto-invoicing' ),
						'total'        => (string) max( 0, self::get_number( $form['shipping_cost'] ) ),
					)
				);
				$order->add_item( $shipping );
			}
			/**
			 * Fires when the form is put into an order, for the preview and for saving. Amounts and items must not be changed here.
			 *
			 * @param WC_Order $order Order, not saved yet.
			 * @param array    $form  Cleaned form.
			 */
			do_action( 'ogpsr_quote_fill', $order, $form );
			$order->calculate_totals();
		}

		/**
		 * Form of a saved quote.
		 *
		 * @param WC_Order $order Order.
		 * @return array
		 */
		public static function read( WC_Order $order ) {
			$form          = self::get_blank();
			$data          = OG_PSR_Quotes::get_data( $order );
			$form['order'] = $order->get_id();
			foreach ( array( 'billing', 'shipping' ) as $group ) {
				$form[ $group ] = array_merge( $form[ $group ], array_intersect_key( $order->get_address( $group ), $form[ $group ] ) );
			}
			if ( array_intersect_key( $form['billing'], $form['shipping'] ) == $form['shipping'] ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- The order of the keys does not matter.
				$form['shipping'] = array_fill_keys( self::ADDRESS, '' );
			}
			foreach ( $order->get_shipping_methods() as $shipping ) {
				$form['shipping_title'] = (string) $shipping->get_name();
				$form['shipping_cost']  = wc_format_localized_decimal( $shipping->get_total() );
			}
			$form['customer'] = $order->get_customer_id();
			$form['no_tax']   = 'yes' === $order->get_meta( 'is_vat_exempt' );
			$form             = array_merge( $form, array_intersect_key( $data, array_flip( array( 'lines', 'discount', 'valid', 'note' ) ) ) );
			/**
			 * Filters the form of a saved quote, for fields that were added to it.
			 *
			 * @param array    $form  Form.
			 * @param WC_Order $order Order.
			 */
			return (array) apply_filters( 'ogpsr_quote_form_read', $form, $order );
		}

		/**
		 * Form of a new quote with the items and texts of an earlier one. The customer is left empty on purpose, so nobody
		 * gets the quote of somebody else.
		 *
		 * @param WC_Order $order Order of the earlier quote.
		 * @return array
		 */
		public static function copy( WC_Order $order ) {
			$form = self::read( $order );
			return array_merge( self::get_blank(), array_intersect_key( $form, array_flip( array( 'lines', 'discount', 'note', 'shipping_title', 'shipping_cost' ) ) ) );
		}

		/**
		 * What the form shows about a product: name, price as it is entered, and what to know before it is offered.
		 *
		 * @param WC_Product $product Product.
		 * @param string     $entered Price in the quote, '' for a new item.
		 * @return array{product: int, name: string, price: string, hint: string}
		 */
		public static function describe( WC_Product $product, $entered = '' ) {
			$hints = array();
			$price = (string) $product->get_price();
			if ( '' !== $entered && '' !== $price && abs( (float) self::get_number( $entered ) - (float) $price ) > 0.004 ) {
				/* translators: %s: price */
				$hints[] = sprintf( __( 'Price in the shop: %s', 'semiauto-invoicing' ), OG_PSR_Order_Source::to_text( wc_price( $price ) ) );
			}
			if ( ! $product->is_in_stock() ) {
				$hints[] = __( 'Out of stock', 'semiauto-invoicing' );
			} elseif ( $product->managing_stock() ) {
				/* translators: %s: quantity */
				$hints[] = sprintf( __( 'In stock: %s', 'semiauto-invoicing' ), wc_format_localized_decimal( (string) $product->get_stock_quantity() ) );
			}
			$name = OG_PSR_Order_Source::to_text( $product->get_name() );
			return array(
				'product' => $product->get_id(),
				'name'    => $name,
				'price'   => '' !== $price ? wc_format_localized_price( wc_format_decimal( $price ) ) : '',
				'hint'    => implode( ' · ', $hints ),
			);
		}
	}
}
