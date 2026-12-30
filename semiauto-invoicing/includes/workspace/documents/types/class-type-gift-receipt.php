<?php
/**
 * Gift receipt: proof of purchase without prices, A4.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Type_Gift_Receipt' ) ) {
	/**
	 * Goes to the person who gets the present. It shows no price, no payment and nothing about the buyer.
	 */
	class OG_PSR_Type_Gift_Receipt extends OG_PSR_Type_Parcel_Document {

		/**
		 * Type ID.
		 */
		const ID = 'gift_receipt';

		/**
		 * Type ID.
		 *
		 * @return string
		 */
		public function get_id() {
			return self::ID;
		}

		/**
		 * Name.
		 *
		 * @return string
		 */
		public function get_label() {
			return __( 'Gift receipt', 'semiauto-invoicing' );
		}

		/**
		 * Purpose.
		 *
		 * @return string
		 */
		public function get_purpose() {
			return __( 'Proof of purchase without prices', 'semiauto-invoicing' );
		}

		/**
		 * Icon.
		 *
		 * @return string
		 */
		public function get_icon() {
			return 'dashicons-heart';
		}

		/**
		 * Default prefix.
		 *
		 * @return string
		 */
		public function get_default_prefix() {
			return 'GR-';
		}

		/**
		 * E-mail.
		 *
		 * @return string
		 */
		public function get_email_id() {
			return 'ogpsr_sales_gift_receipt';
		}

		/**
		 * Template.
		 *
		 * @return string
		 */
		public function get_template() {
			return OG_PSR_PATH . 'templates/sales-documents/gift-receipt.php';
		}

		/**
		 * Needs a purchase: it proves one.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return WP_Error|null
		 */
		protected function check( OG_PSR_Document_Source $source ) {
			$order   = $source->get_order();
			$refusal = self::get_common_refusal( $order );
			if ( null !== $refusal ) {
				return $refusal;
			}
			if ( $order->has_status( array( 'pending', 'on-hold' ) ) ) {
				return new WP_Error( 'ogpsr_not_bought', __( 'The order still waits for its payment, so there is no purchase to prove yet.', 'semiauto-invoicing' ) );
			}
			if ( ! $this->get_items( $order, false ) ) {
				return new WP_Error( 'ogpsr_refunded', __( 'Every item of this order was refunded.', 'semiauto-invoicing' ) );
			}
			return null;
		}

		/**
		 * Parts.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array
		 */
		protected function get_parts( OG_PSR_Document_Source $source ) {
			$order = $source->get_order();
			$items = $this->get_items( $order, false );
			foreach ( $items as $index => $item ) {
				$details = array();
				foreach ( $item['details'] as $detail ) {
					$details[] = self::remove_price( $detail, $order->get_currency() );
				}
				$items[ $index ]['details'] = array_values( array_filter( $details, 'strlen' ) );
			}
			$days = $this->get_days();
			return array(
				'items'     => $items,
				'recipient' => $order->has_shipping_address() ? trim( OG_PSR_Order_Source::to_text( $order->get_formatted_shipping_full_name() ) ) : '',
				'until'     => $days > 0 ? self::format_date( time() + $days * DAY_IN_SECONDS ) : '',
				'text'      => trim( $this->get_setting( 'text' ) ),
			);
		}

		/**
		 * What is printed.
		 *
		 * @param WC_Order $order Order.
		 * @return array
		 */
		protected function get_printed( WC_Order $order ) {
			return array( $this->get_days(), get_option( $this->get_option_name( 'text' ) ), $order->has_shipping_address() ? $order->get_formatted_shipping_full_name() : '' );
		}

		/**
		 * Settings.
		 *
		 * @return array[]
		 */
		public function get_settings() {
			return array_merge(
				array(
					array(
						'title' => __( 'Gift receipt', 'semiauto-invoicing' ),
						'type'  => 'title',
						'desc'  => __( 'Proves where and when a present was bought, on one A4 page without prices, payment or the name of the buyer. Extras that contain a price, such as "Engraving (5.00)", are printed without it.', 'semiauto-invoicing' ),
						'id'    => 'ogpsr_sales_gift_receipt_section',
					),
					array(
						'title'             => __( 'Days to exchange', 'semiauto-invoicing' ),
						'id'                => $this->get_option_name( 'days' ),
						'type'              => 'number',
						'default'           => '',
						'custom_attributes' => array(
							'min'  => 0,
							'max'  => 730,
							'step' => 1,
						),
						'desc'              => __( 'Prints "Exchange until", counted from the day the gift receipt is made. Empty prints no date.', 'semiauto-invoicing' ),
					),
					array(
						'title'   => __( 'Text on the gift receipt', 'semiauto-invoicing' ),
						'id'      => $this->get_option_name( 'text' ),
						'type'    => 'textarea',
						'default' => __( 'Please keep this page. We need it if you want to exchange something.', 'semiauto-invoicing' ),
						'desc'    => __( 'For example how an exchange works in your shop.', 'semiauto-invoicing' ),
					),
				),
				$this->get_number_settings(),
				array(
					array(
						'type' => 'sectionend',
						'id'   => 'ogpsr_sales_gift_receipt_section',
					),
				)
			);
		}

		/**
		 * Days to exchange.
		 *
		 * @return int
		 */
		private function get_days() {
			return min( 730, max( 0, (int) $this->get_setting( 'days' ) ) );
		}

		/**
		 * Takes a price out of a detail, for example "Engraving (€5.00): Anna". A detail that still has one is left out.
		 * Only the currency of the order counts: "5 L" stays a size, except in an order in lempiras (L).
		 *
		 * @param string $detail   Detail.
		 * @param string $currency Currency of the order.
		 * @return string
		 */
		private static function remove_price( $detail, $currency ) {
			$signs  = array_filter( array( $currency, OG_PSR_Order_Source::to_text( get_woocommerce_currency_symbol( $currency ) ) ), 'strlen' );
			$signs  = implode(
				'|',
				array_map(
					static function ( $sign ) {
						return preg_quote( $sign, '~' );
					},
					array_unique( $signs )
				)
			);
			$number = '\d[\d.,\'’\s\x{a0}]*';
			$price  = '(?:(?<![\p{L}])(?:' . $signs . ')[\s\x{a0}]*[+-]?' . $number . '|' . $number . '[\s\x{a0}]*(?:' . $signs . ')(?![\p{L}]))';
			$clean  = preg_replace( '~\s*[(\[][^()\[\]]*' . $price . '[^()\[\]]*[)\]]~u', '', $detail );
			return null === $clean || 1 === preg_match( '~' . $price . '~u', $clean ) ? '' : trim( $clean );
		}
	}
}
