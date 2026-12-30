<?php
/**
 * What the return slip and the gift receipt share.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Type_Parcel_Document' ) ) {
	/**
	 * A document about goods, not about money. It depends on the items, not on the payment: a payment that arrives does not
	 * put it out of date, a partial refund does.
	 */
	abstract class OG_PSR_Type_Parcel_Document extends OG_PSR_Sales_Document_Type {

		/**
		 * Parts of the document.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array
		 */
		abstract protected function get_parts( OG_PSR_Document_Source $source );

		/**
		 * What the document prints, independent of the language: data of the order and settings as saved.
		 *
		 * @param WC_Order $order Order.
		 * @return array
		 */
		abstract protected function get_printed( WC_Order $order );

		/**
		 * Parts and their signature.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array
		 */
		protected function get_content( OG_PSR_Document_Source $source ) {
			return array( 'details' => $this->get_details_signature( $source->get_order() ) ) + $this->get_parts( $source );
		}

		/**
		 * Compares the document with what it would print now. The signature all sales documents use covers the payment as
		 * well, so it is brought up to date here when nothing printed changed.
		 *
		 * @param OG_PSR_Sales_Document|null $document Document.
		 * @return OG_PSR_Sales_Document|null The document as saved now.
		 */
		public static function refresh( $document ) {
			$type = $document ? OG_PSR_Sales_Document_Registry::get( $document->get_type() ) : null;
			if ( ! $type instanceof self || OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status() ) {
				return $document;
			}
			$source = self::get_source( $document->get_order_id() );
			$record = get_post_meta( $document->get_id(), OG_PSR_Sales_Document_Store::META, true );
			if ( is_wp_error( $source ) || $source->is_erased() || ! is_array( $record ) ) {
				return $document;
			}
			$is_same   = ( $document->get_content()['details'] ?? '' ) === $type->get_details_signature( $source->get_order() );
			$signature = $is_same ? $source->get_signature() : 'details-changed';
			if ( $signature === $document->get_signature() ) {
				return $document;
			}
			$record['signature'] = $signature;
			update_post_meta( $document->get_id(), OG_PSR_Sales_Document_Store::META, wp_slash( $record ) );
			return OG_PSR_Sales_Document_Store::get( $document->get_id() );
		}

		/**
		 * Items with the quantity the customer still has: ordered minus refunded.
		 *
		 * @param WC_Order $order      Order.
		 * @param bool     $goods_only Leave out what is not shipped.
		 * @return array[]
		 */
		protected function get_items( WC_Order $order, $goods_only ) {
			$items = array();
			foreach ( $order->get_items() as $id => $item ) {
				$product  = $item->get_product();
				$quantity = (float) $item->get_quantity() - abs( (float) $order->get_qty_refunded_for_item( $id ) );
				if ( $quantity < 0.0001 || ( $goods_only && $product && ! $product->needs_shipping() ) ) {
					continue; // A product that was deleted may have been shipped, so it stays.
				}
				$details = array();
				foreach ( $item->get_formatted_meta_data( '_', true ) as $meta ) {
					$details[] = OG_PSR_Order_Source::to_text( $meta->display_key ) . ': ' . trim( OG_PSR_Order_Source::to_text( $meta->display_value ) );
				}
				$items[] = array(
					'name'     => OG_PSR_Order_Source::to_text( $item->get_name() ),
					'sku'      => $product ? (string) $product->get_sku() : '',
					'details'  => $details,
					'quantity' => (string) wc_format_localized_decimal( (string) round( $quantity, 4 ) ),
				);
			}
			return $items;
		}

		/**
		 * Address the goods went to.
		 *
		 * @param WC_Order $order Order.
		 * @return string[] Lines.
		 */
		protected static function get_delivery_address( WC_Order $order ) {
			$address = $order->has_shipping_address() ? $order->get_formatted_shipping_address() : $order->get_formatted_billing_address();
			return array_values( array_filter( array_map( 'trim', array_map( array( 'OG_PSR_Order_Source', 'to_text' ), (array) preg_split( '~<br\s*/?>~i', (string) $address ) ) ), 'strlen' ) );
		}

		/**
		 * The same address as saved, without what is not printed.
		 *
		 * @param WC_Order $order Order.
		 * @return array<string, string>
		 */
		protected static function get_delivery_fields( WC_Order $order ) {
			return array_diff_key( $order->get_address( $order->has_shipping_address() ? 'shipping' : 'billing' ), array_flip( array( 'phone', 'email' ) ) );
		}

		/**
		 * Reasons both documents are refused for.
		 *
		 * @param WC_Order $order Order.
		 * @return WP_Error|null
		 */
		protected static function get_common_refusal( WC_Order $order ) {
			if ( class_exists( 'OG_PSR_Quotes' ) && OG_PSR_Quotes::is_quote( $order ) ) {
				return new WP_Error( 'ogpsr_is_quote', __( 'This is a quote. The customer has not ordered yet.', 'semiauto-invoicing' ) );
			}
			if ( $order->has_status( array( 'cancelled', 'failed' ) ) ) {
				return new WP_Error( 'ogpsr_cancelled', __( 'The order is cancelled or failed, so nothing was delivered.', 'semiauto-invoicing' ) );
			}
			if ( $order->has_status( 'refunded' ) ) {
				return new WP_Error( 'ogpsr_refunded', __( 'The order was refunded in full.', 'semiauto-invoicing' ) );
			}
			return null;
		}

		/**
		 * State for lists.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return array{0: string, 1: string} Tone and text.
		 */
		public function get_state( OG_PSR_Sales_Document $document ) {
			return $this->is_out_of_date( $document ) ? array( 'warning', __( 'Out of date', 'semiauto-invoicing' ) ) : OG_PSR_Section_Payments::get_status_badge( $document );
		}

		/**
		 * Signature of what is printed.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		private function get_details_signature( WC_Order $order ) {
			$items = array();
			foreach ( $order->get_items() as $id => $item ) {
				$items[] = array( $item->get_name(), (string) $item->get_quantity(), (string) $order->get_qty_refunded_for_item( $id ), wp_list_pluck( $item->get_formatted_meta_data( '_', true ), 'value', 'key' ) );
			}
			$seller = array();
			foreach ( array( 'name', 'address', 'address_2', 'postcode', 'city', 'country', 'state', 'contact' ) as $key ) {
				$seller[] = (string) OG_PSR_Settings::get( 'ogpsr_business_' . $key );
			}
			return md5( (string) wp_json_encode( array( $items, $seller, $this->get_printed( $order ) ) ) );
		}

		/**
		 * Settings both types have: prefix and next number.
		 *
		 * @return array[]
		 */
		protected function get_number_settings() {
			return array(
				array(
					'title'             => __( 'Number prefix', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'prefix' ),
					'type'              => 'text',
					'default'           => $this->get_default_prefix(),
					'custom_attributes' => array( 'maxlength' => 12 ),
					/* translators: %s: example of a number */
					'desc'              => sprintf( __( 'Text before the number, for example %s.', 'semiauto-invoicing' ), $this->get_default_prefix() . '0001' ),
				),
				array(
					'title'             => __( 'Next number', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'next' ),
					'type'              => 'number',
					'default'           => '1',
					'custom_attributes' => array(
						'min'  => 1,
						'step' => 1,
					),
					'desc'              => __( 'A number that is already used is skipped.', 'semiauto-invoicing' ),
				),
			);
		}
	}
}
