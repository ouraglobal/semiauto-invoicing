<?php
/**
 * Quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Type_Quote' ) ) {
	/**
	 * Offers goods or services at a price until a day. It is made from an order that carries the mark of a quote (see
	 * OG_PSR_Quotes) and prints unit prices, the total without tax, each tax and the total.
	 */
	class OG_PSR_Type_Quote extends OG_PSR_Sales_Document_Type {

		const ID = 'quote';

		/**
		 * Days before the end in which a quote asks for a follow-up.
		 */
		const SOON = 3;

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
			return __( 'Quote', 'semiauto-invoicing' );
		}

		/**
		 * Purpose.
		 *
		 * @return string
		 */
		public function get_purpose() {
			return __( 'Offer with prices', 'semiauto-invoicing' );
		}

		/**
		 * Dashicon class.
		 *
		 * @return string
		 */
		public function get_icon() {
			return 'dashicons-edit-page';
		}

		/**
		 * Prefix of the numbers.
		 *
		 * @return string
		 */
		public function get_default_prefix() {
			return 'QU-';
		}

		/**
		 * E-mail ID.
		 *
		 * @return string
		 */
		public function get_email_id() {
			return 'ogpsr_sales_quote';
		}

		/**
		 * Reason why no quote can be made now.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return WP_Error|null
		 */
		protected function check( OG_PSR_Document_Source $source ) {
			$order = $source->get_order();
			if ( ! OG_PSR_Quotes::is_quote( $order ) ) {
				return new WP_Error( 'ogpsr_no_quote', '' !== OG_PSR_Quotes::get_mark( $order ) ? __( 'This quote is already an order.', 'semiauto-invoicing' ) : __( 'This is an order, not a quote. Start a new quote under Quotes.', 'semiauto-invoicing' ) );
			}
			if ( OG_PSR_Quotes::DECLINED === OG_PSR_Quotes::get_mark( $order ) ) {
				return new WP_Error( 'ogpsr_declined', __( 'This quote was declined. Open it again first.', 'semiauto-invoicing' ) );
			}
			if ( ! $order->get_items() ) {
				return new WP_Error( 'ogpsr_no_items', __( 'Add at least one item.', 'semiauto-invoicing' ) );
			}
			if ( '' === $source->get_customer()['name'] ) {
				return new WP_Error( 'ogpsr_no_customer', __( 'Enter the name or the company of the customer.', 'semiauto-invoicing' ) );
			}
			if ( self::is_over( $order ) ) {
				return new WP_Error( 'ogpsr_expired', __( 'The day until which the quote is valid is over. Enter a new one.', 'semiauto-invoicing' ) );
			}
			return null;
		}

		/**
		 * Content of the quote.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array
		 */
		protected function get_content( OG_PSR_Document_Source $source ) {
			$order = $source->get_order();
			$data  = OG_PSR_Quotes::get_data( $order );
			$valid = '' !== $data['valid'] ? date_create_immutable( $data['valid'] . ' 12:00:00', wp_timezone() ) : false;
			$tax   = (float) $order->get_total_tax();
			$net   = array();
			if ( abs( $tax ) > 0.00001 ) {
				$net[] = array(
					'label'  => __( 'Total without tax:', 'semiauto-invoicing' ),
					'amount' => $source->format( (float) $order->get_total() - $tax ),
				);
			}
			$content = array(
				'items'     => self::get_items( $source ),
				'net'       => $net,
				'amount'    => $source->format( (float) $order->get_total() ),
				'valid'     => $valid ? self::format_date( $valid->getTimestamp() ) : '',
				'valid_day' => $data['valid'],
				'delivery'  => self::get_delivery( $order ),
				'note'      => $data['note'],
				'terms'     => trim( $this->get_setting( 'note' ) ),
				'sign'      => 'yes' === $this->get_setting( 'sign' ),
				'details'   => self::get_details_signature( $order ),
				'extra'     => array(),
			);
			/**
			 * Filters the content of a quote. "extra" holds further rows below the total, each with "label" and "amount".
			 *
			 * @param array    $content Content.
			 * @param WC_Order $order   Order.
			 */
			return (array) apply_filters( 'ogpsr_quote_content', $content, $order );
		}

		/**
		 * Items with the price of one piece, with or without tax as the shop shows prices in its cart.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array[]
		 */
		private static function get_items( OG_PSR_Document_Source $source ) {
			$order    = $source->get_order();
			$lines    = $source->get_lines();
			$with_tax = 'incl' === get_option( 'woocommerce_tax_display_cart' );
			foreach ( array_values( $order->get_items() ) as $index => $item ) {
				$lines[ $index ]['price']  = $source->format( (float) $order->get_item_subtotal( $item, $with_tax ) );
				$lines[ $index ]['amount'] = $source->format( (float) $order->get_line_subtotal( $item, $with_tax ) );
			}
			return $lines;
		}

		/**
		 * Delivery address when it differs from the address of the customer.
		 *
		 * @param WC_Order $order Order.
		 * @return string[]
		 */
		private static function get_delivery( WC_Order $order ) {
			$lines = static function ( $html ) {
				return array_values( array_filter( array_map( 'trim', array_map( array( 'OG_PSR_Order_Source', 'to_text' ), (array) preg_split( '~<br\s*/?>~i', (string) $html ) ) ), 'strlen' ) );
			};
			$there = $lines( $order->get_formatted_shipping_address() );
			return $lines( $order->get_formatted_billing_address() ) === $there ? array() : $there;
		}

		/**
		 * Fingerprint of what is printed but is not part of the source's own one.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		private static function get_details_signature( WC_Order $order ) {
			$data = OG_PSR_Quotes::get_data( $order );
			/**
			 * Filters what is printed on a quote but is not part of the order. A change makes the quote out of date.
			 *
			 * @param array    $details Details.
			 * @param WC_Order $order   Order.
			 */
			return md5( (string) wp_json_encode( apply_filters( 'ogpsr_quote_details', array( $data['valid'], $data['note'], self::get_delivery( $order ) ), $order ) ) );
		}

		/**
		 * Compares the date, the text and the delivery address with the saved quote. When one of them changed, the quote counts
		 * as out of date, so it is not sent any more and the next one gets its own number.
		 *
		 * @param OG_PSR_Sales_Document|null $document Document.
		 * @return OG_PSR_Sales_Document|null
		 */
		public static function refresh( $document ) {
			if ( ! $document || self::ID !== $document->get_type() || OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status() ) {
				return $document;
			}
			$order  = wc_get_order( $document->get_order_id() );
			$record = get_post_meta( $document->get_id(), OG_PSR_Sales_Document_Store::META, true );
			if ( ! $order instanceof WC_Order || ! is_array( $record ) || ! OG_PSR_Quotes::is_quote( $order ) || OG_PSR_PDF_Generator::is_personal_data_erased( $order ) ) {
				return $document;
			}
			$is_same = ( $document->get_content()['details'] ?? '' ) === self::get_details_signature( $order );
			if ( ! isset( $record['signature_before'] ) === $is_same ) {
				return $document;
			}
			if ( $is_same ) {
				$record['signature'] = $record['signature_before'];
				unset( $record['signature_before'] );
			} else {
				$record['signature_before'] = $record['signature'];
				$record['signature']        = 'details-changed';
			}
			update_post_meta( $document->get_id(), OG_PSR_Sales_Document_Store::META, wp_slash( $record ) );
			return OG_PSR_Sales_Document_Store::get( $document->get_id() );
		}

		/**
		 * PDF of a quote that is not saved, for the live preview. It is built by the same method as the saved quote, so both
		 * look alike.
		 *
		 * @param WC_Order $order Unsaved order.
		 * @return string|WP_Error
		 */
		public function preview_order( WC_Order $order ) {
			try {
				$build = Closure::bind(
					function ( $source, $number ) {
						return $this->build_content( $source, $number );
					},
					$this,
					OG_PSR_Sales_Document_Type::class
				);
				return OG_PSR_Sales_Document_Renderer::render( $this, $build( new OG_PSR_Order_Source( $order ), __( 'Preview', 'semiauto-invoicing' ) ) );
			} catch ( \Throwable $e ) {
				return new WP_Error( 'ogpsr_failed', $e->getMessage() );
			}
		}

		/**
		 * Whether the last day of a quote is over.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		public static function is_over( WC_Order $order ) {
			$valid = OG_PSR_Quotes::get_data( $order )['valid'];
			return '' !== $valid && $valid < wp_date( 'Y-m-d' );
		}

		/**
		 * Where a quote stands and what comes next.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Its quote, null for a draft.
		 * @return array{id: string, tone: string, text: string, next: string}
		 */
		public function get_state( WC_Order $order, $document ) {
			/**
			 * Filters the state of a quote. With "settled" the quote needs no sending any more, only the shop's decision.
			 *
			 * @param array                      $state    State.
			 * @param WC_Order                   $order    Order.
			 * @param OG_PSR_Sales_Document|null $document Quote.
			 */
			return (array) apply_filters( 'ogpsr_quote_state', $this->find_state( $order, $document ), $order, $document );
		}

		/**
		 * State from what the shop recorded.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Its quote, null for a draft.
		 * @return array{id: string, tone: string, text: string, next: string}
		 */
		private function find_state( WC_Order $order, $document ) {
			$state = static function ( $id, $tone, $text, $next ) {
				return array(
					'id'   => $id,
					'tone' => $tone,
					'text' => $text,
					'next' => $next,
				);
			};
			$view  = __( 'View', 'semiauto-invoicing' );
			$mark  = OG_PSR_Quotes::get_mark( $order );
			if ( OG_PSR_Quotes::ORDERED === $mark ) {
				return $state( 'ordered', 'ok', __( 'Ordered', 'semiauto-invoicing' ), $view );
			}
			if ( OG_PSR_Quotes::DECLINED === $mark ) {
				return $state( 'declined', 'neutral', __( 'Declined', 'semiauto-invoicing' ), $view );
			}
			if ( ! $document ) {
				return $state( 'draft', 'neutral', __( 'Draft', 'semiauto-invoicing' ), __( 'Continue', 'semiauto-invoicing' ) );
			}
			if ( $this->is_out_of_date( $document ) ) {
				return $state( 'changed', 'warning', __( 'Changed', 'semiauto-invoicing' ), __( 'Check', 'semiauto-invoicing' ) );
			}
			$history = $document->get_history();
			$last    = end( $history );
			if ( self::is_over( $order ) ) {
				return $state( 'expired', 'error', __( 'Expired', 'semiauto-invoicing' ), __( 'Extend', 'semiauto-invoicing' ) );
			}
			if ( 'failed' === ( $last['event'] ?? '' ) ) {
				return $state( 'failed', 'error', __( 'Not sent', 'semiauto-invoicing' ), __( 'Send', 'semiauto-invoicing' ) );
			}
			if ( OG_PSR_Sales_Document::STATUS_SENT !== $document->get_status() ) {
				return $state( 'created', 'info', __( 'Created', 'semiauto-invoicing' ), __( 'Send', 'semiauto-invoicing' ) );
			}
			if ( OG_PSR_Quotes::get_data( $order )['valid'] <= wp_date( 'Y-m-d', time() + self::SOON * DAY_IN_SECONDS ) ) {
				return $state( 'soon', 'warning', __( 'Ends soon', 'semiauto-invoicing' ), __( 'Follow up', 'semiauto-invoicing' ) );
			}
			return $state( 'sent', 'info', __( 'Sent', 'semiauto-invoicing' ), $view );
		}

		/**
		 * Days a new quote is valid.
		 *
		 * @return int
		 */
		public static function get_days() {
			$type = OG_PSR_Sales_Document_Registry::get( self::ID );
			return $type ? min( 365, max( 1, (int) $type->get_setting( 'days' ) ) ) : 30;
		}

		/**
		 * Settings.
		 *
		 * @return array[]
		 */
		public function get_settings() {
			$settings = array(
				array(
					'title' => __( 'Quotes', 'semiauto-invoicing' ),
					'type'  => 'title',
					'desc'  => __( 'A quote offers your products or services at a price until a day you choose. It is not an invoice and has its own numbers. Only you turn it into an order.', 'semiauto-invoicing' ),
					'id'    => 'ogpsr_sales_quote_section',
				),
				array(
					'title'             => __( 'Valid for (days)', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'days' ),
					'type'              => 'number',
					'default'           => '30',
					'custom_attributes' => array(
						'min'  => 1,
						'max'  => 365,
						'step' => 1,
					),
					'desc'              => __( 'Suggested for new quotes. You can choose another day in each quote.', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Conditions on every quote', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'note' ),
					'type'    => 'textarea',
					'default' => '',
					'desc'    => __( 'Optional, for example delivery time, payment terms, or whether the quote is free of charge. Some countries prescribe such details for certain trades.', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Lines to sign', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'sign' ),
					'type'    => 'select',
					'default' => 'yes',
					'options' => array(
						'yes' => __( 'Print lines for place, date and signature', 'semiauto-invoicing' ),
						'no'  => __( 'Do not print them', 'semiauto-invoicing' ),
					),
					'desc'    => __( 'The customer can sign the quote and send it back.', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Customer account', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'account' ),
					'type'    => 'select',
					'default' => 'sent',
					'options' => array(
						'sent'  => __( 'Show quotes you have sent', 'semiauto-invoicing' ),
						'never' => __( 'Do not show quotes', 'semiauto-invoicing' ),
					),
					'desc'    => __( 'Customers find them in their account under "My Documents". They can only view and download them.', 'semiauto-invoicing' ),
				),
				array(
					'title'             => __( 'Number prefix', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'prefix' ),
					'type'              => 'text',
					'default'           => $this->get_default_prefix(),
					'custom_attributes' => array( 'maxlength' => 12 ),
					'desc'              => __( 'Text before the number, for example QU-0001.', 'semiauto-invoicing' ),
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
					'desc'              => __( 'A number that a quote already has is skipped.', 'semiauto-invoicing' ),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ogpsr_sales_quote_section',
				),
			);
			/**
			 * Filters the settings of the quotes. Further settings follow as sections of their own.
			 *
			 * @param array[]           $settings Settings in the form of WooCommerce.
			 * @param OG_PSR_Type_Quote $type     Type, for the names of the options.
			 */
			return (array) apply_filters( 'ogpsr_quote_settings', $settings, $this );
		}

		/**
		 * Whether the customer finds the quote in the account. A quote that was replaced is not shown any more.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return bool
		 */
		public function is_visible_to_customer( OG_PSR_Sales_Document $document ) {
			return 'never' !== $this->get_setting( 'account' ) && parent::is_visible_to_customer( $document );
		}

		/**
		 * Adds the hooks.
		 */
		public function start() {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $this->get_option_name( 'days' ), array( __CLASS__, 'clean_days' ) );
		}

		/**
		 * Keeps the days between 1 and 365.
		 *
		 * @param mixed $value Value.
		 * @return string
		 */
		public static function clean_days( $value ) {
			return (string) min( 365, max( 1, (int) $value ) );
		}
	}
}
