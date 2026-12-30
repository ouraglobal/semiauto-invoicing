<?php
/**
 * Payment request: asks for the open amount of an order.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Type_Payment_Request' ) ) {
	/**
	 * A payment request is not an invoice: it has its own numbers and states no amount of tax, because tax shown on an
	 * invoice is owed by whoever issued it (Directive 2006/112/EC, Article 203). All amounts include tax.
	 */
	class OG_PSR_Type_Payment_Request extends OG_PSR_Sales_Document_Type {

		/**
		 * Type ID.
		 */
		const ID = 'payment_request';

		/**
		 * Background task that makes the payment request of a new order.
		 */
		const TASK = 'ogpsr_sales_payment_request_auto';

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
			return __( 'Payment request', 'semiauto-invoicing' );
		}

		/**
		 * Purpose.
		 *
		 * @return string
		 */
		public function get_purpose() {
			return __( 'Ask for a payment', 'semiauto-invoicing' );
		}

		/**
		 * Icon.
		 *
		 * @return string
		 */
		public function get_icon() {
			return 'dashicons-money-alt';
		}

		/**
		 * Prefix.
		 *
		 * @return string
		 */
		public function get_default_prefix() {
			return 'PR-';
		}

		/**
		 * E-mail.
		 *
		 * @return string
		 */
		public function get_email_id() {
			return 'ogpsr_sales_payment_request';
		}

		/**
		 * Template.
		 *
		 * @return string
		 */
		public function get_template() {
			return OG_PSR_PATH . 'templates/sales-documents/payment-request.php';
		}

		/**
		 * Only an order with an open amount can be asked for, and only when the customer learns how to pay.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return WP_Error|null
		 */
		protected function check( OG_PSR_Document_Source $source ) {
			$order   = $source->get_order();
			$payment = $source->get_payment();
			if ( $order->has_status( 'cancelled' ) ) {
				return new WP_Error( 'ogpsr_cancelled', __( 'The order is cancelled, so there is nothing to pay.', 'semiauto-invoicing' ) );
			}
			if ( $payment['total'] <= 0 ) {
				return new WP_Error( 'ogpsr_nothing_open', __( 'The order total is zero, so there is nothing to pay.', 'semiauto-invoicing' ) );
			}
			if ( $order->has_status( 'refunded' ) || $payment['refunded'] >= $payment['total'] ) {
				return new WP_Error( 'ogpsr_refunded', __( 'The order was refunded in full, so there is nothing to pay.', 'semiauto-invoicing' ) );
			}
			if ( OG_PSR_Payment_Details::is_paid( $order, $payment['open'] ) ) {
				return new WP_Error( 'ogpsr_paid', __( 'WooCommerce counts this order as paid, so there is nothing to ask for. If the money has not arrived, change the order to "On hold".', 'semiauto-invoicing' ) );
			}
			if ( ! OG_PSR_Payment_Details::get_bank_accounts() && '' === OG_PSR_Payment_Details::get_payment_url( $order, $payment['open'] ) && '' === trim( $this->get_setting( 'note' ) ) ) {
				return new WP_Error( 'ogpsr_no_way_to_pay', __( 'The customer would not learn how to pay. Enter your bank account under WooCommerce > Settings > Payments > Direct bank transfer, or explain how to pay in "Text on the payment request" in the settings.', 'semiauto-invoicing' ) );
			}
			return null;
		}

		/**
		 * Amounts, due date and ways to pay.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array
		 */
		protected function get_content( OG_PSR_Document_Source $source ) {
			$order   = $source->get_order();
			$payment = $source->get_payment();
			$entered = self::get_entered_day( $order );
			$today   = wp_date( 'Y-m-d' );
			$due     = '' !== $entered ? $entered : ( new DateTimeImmutable( $today ) )->modify( '+' . $this->get_days() . ' days' )->format( 'Y-m-d' );
			return array(
				'items'     => $this->get_items( $source ),
				'summary'   => $this->get_summary( $source, $payment ),
				'has_tax'   => (float) $order->get_total_tax() > 0,
				'amount'    => $source->format( $payment['open'] ),
				'open_raw'  => $payment['open'],
				'due'       => self::format_date( (int) date_create_immutable( $due . ' 12:00', wp_timezone() )->getTimestamp() ),
				'due_day'   => $due,
				'was_due'   => $due < $today,
				'reference' => 'number' === $this->get_setting( 'reference' ) ? '' : $source->get_number(),
				'bank'      => OG_PSR_Payment_Details::get_bank_accounts(),
				'link'      => OG_PSR_Payment_Details::get_payment_url( $order, $payment['open'] ),
				'note'      => trim( $this->get_setting( 'note' ) ),
				'details'   => self::get_details_signature( $order ),
			);
		}

		/**
		 * Reference the customer enters at the bank.
		 *
		 * @param array $content Content of a payment request.
		 * @return string
		 */
		public static function get_reference( array $content ) {
			return '' !== (string) ( $content['reference'] ?? '' ) ? (string) $content['reference'] : (string) ( $content['number'] ?? '' );
		}

		/**
		 * Items with tax included, whatever the shop shows elsewhere: no amount of tax may be read from the document.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array[]
		 */
		private function get_items( OG_PSR_Document_Source $source ) {
			$order  = $source->get_order();
			$lines  = $source->get_lines();
			$amount = array_values( $order->get_items() );
			foreach ( $lines as $index => $line ) {
				$lines[ $index ]['amount'] = $source->format( (float) $order->get_line_subtotal( $amount[ $index ], true ) );
			}
			return $lines;
		}

		/**
		 * Rows from the items to the open amount. They always add up to the order total of WooCommerce.
		 *
		 * @param OG_PSR_Document_Source $source  Source.
		 * @param array                  $payment Payment.
		 * @return array[]
		 */
		private function get_summary( OG_PSR_Document_Source $source, array $payment ) {
			$order    = $source->get_order();
			$decimals = wc_get_price_decimals();
			$rows     = array();
			$sum      = 0.0;
			$add      = static function ( $label, $value, $is_part = true ) use ( &$rows, &$sum, $source, $decimals ) {
				$value = round( (float) $value, $decimals );
				if ( abs( $value ) < 0.00001 ) {
					return;
				}
				$sum   += $is_part ? $value : 0.0;
				$rows[] = array(
					'label'  => $label,
					'amount' => ( $value < 0 ? '-' : '' ) . $source->format( abs( $value ) ),
				);
			};
			$items    = 0.0;
			foreach ( $order->get_items() as $item ) {
				$items += round( (float) $order->get_line_subtotal( $item, true ), $decimals );
			}
			$add( __( 'Items:', 'semiauto-invoicing' ), $items );
			$add( __( 'Discount:', 'semiauto-invoicing' ), -1 * (float) $order->get_total_discount( false ) );
			$add( __( 'Shipping:', 'semiauto-invoicing' ), (float) $order->get_shipping_total() + (float) $order->get_shipping_tax() );
			foreach ( $order->get_fees() as $fee ) {
				$add( OG_PSR_Order_Source::to_text( $fee->get_name() ) . ':', (float) $fee->get_total() + (float) $fee->get_total_tax() );
			}
			$add( __( 'Rounding:', 'semiauto-invoicing' ), $payment['total'] - $sum );
			$add( __( 'Order total:', 'semiauto-invoicing' ), $payment['total'], false );
			$add( __( 'Refunded:', 'semiauto-invoicing' ), -1 * $payment['refunded'], false );
			$add( __( 'Already paid:', 'semiauto-invoicing' ), -1 * $payment['paid'], false );
			return $rows;
		}

		/**
		 * Due date somebody entered in the order.
		 *
		 * @param WC_Order $order Order.
		 * @return string Y-m-d, '' for none.
		 */
		private static function get_entered_day( WC_Order $order ) {
			$entered = trim( (string) $order->get_meta( '_ogpsr_due_date' ) );
			$date    = '' !== $entered ? date_create_immutable( $entered ) : false;
			return $date ? $date->format( 'Y-m-d' ) : '';
		}

		/**
		 * Days the customer has to pay.
		 *
		 * @return int
		 */
		private function get_days() {
			return min( 365, max( 0, (int) $this->get_setting( 'days' ) ) );
		}

		/**
		 * What the document prints besides the order itself.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		private static function get_details_signature( WC_Order $order ) {
			return md5( (string) wp_json_encode( array( OG_PSR_Payment_Details::get_bank_accounts(), self::get_entered_day( $order ) ) ) );
		}

		/**
		 * Marks a payment request as out of date when the bank account of the shop or the due date in the order changed, so
		 * that no customer is sent an old account. Undone when the change is taken back.
		 *
		 * @param OG_PSR_Sales_Document|null $document Document.
		 * @return OG_PSR_Sales_Document|null The document as saved now.
		 */
		public static function refresh( $document ) {
			if ( ! $document || self::ID !== $document->get_type() || OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status() ) {
				return $document;
			}
			$order  = wc_get_order( $document->get_order_id() );
			$record = get_post_meta( $document->get_id(), OG_PSR_Sales_Document_Store::META, true );
			if ( ! $order instanceof WC_Order || ! is_array( $record ) || OG_PSR_PDF_Generator::is_personal_data_erased( $order ) ) {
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
		 * State for lists: what happened to the request, and what the shop can do next.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return array{tone: string, text: string, next: string, is_open: bool}
		 */
		public function get_state( OG_PSR_Sales_Document $document ) {
			$state = static function ( $tone, $text, $next, $is_open = false ) {
				return array(
					'tone'    => $tone,
					'text'    => $text,
					'next'    => $next,
					'is_open' => $is_open,
				);
			};
			$view  = __( 'View', 'semiauto-invoicing' );
			$order = wc_get_order( $document->get_order_id() );
			if ( OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status() ) {
				return $state( 'neutral', __( 'Replaced', 'semiauto-invoicing' ), $view );
			}
			if ( ! $order instanceof WC_Order || $order->has_status( 'trash' ) ) {
				return $state( 'neutral', __( 'Order deleted', 'semiauto-invoicing' ), $view );
			}
			if ( $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
				return $state( 'neutral', wc_get_order_status_name( $order->get_status() ), $view );
			}
			$payment = ( new OG_PSR_Order_Source( $order ) )->get_payment();
			if ( OG_PSR_Payment_Details::is_paid( $order, $payment['open'] ) ) {
				return $state( 'ok', __( 'Paid', 'semiauto-invoicing' ), $view );
			}
			if ( $this->is_out_of_date( $document ) ) {
				return $state( 'warning', __( 'Order changed', 'semiauto-invoicing' ), __( 'Check', 'semiauto-invoicing' ), true );
			}
			$badge = OG_PSR_Sales_Document::STATUS_SENT === $document->get_status();
			$last  = $document->get_history();
			$last  = end( $last );
			if ( 'failed' === ( $last['event'] ?? '' ) ) {
				return $state( 'error', __( 'Not sent', 'semiauto-invoicing' ), __( 'Send', 'semiauto-invoicing' ), true );
			}
			if ( (string) ( $document->get_content()['due_day'] ?? '' ) < wp_date( 'Y-m-d' ) ) {
				return $state( 'error', __( 'Overdue', 'semiauto-invoicing' ), $badge ? $view : __( 'Send', 'semiauto-invoicing' ), true );
			}
			return $badge ? $state( 'info', __( 'Waiting for payment', 'semiauto-invoicing' ), $view, true ) : $state( 'info', __( 'Created', 'semiauto-invoicing' ), __( 'Send', 'semiauto-invoicing' ), true );
		}

		/**
		 * Settings fields.
		 *
		 * @return array[]
		 */
		public function get_settings() {
			return array(
				array(
					'title' => __( 'Payment requests', 'semiauto-invoicing' ),
					'type'  => 'title',
					'desc'  => __( 'A payment request asks for the open amount of an order, with your bank account, the payment link and the due date. It is not an invoice, states no amount of tax and has its own numbers. Your invoice still follows.', 'semiauto-invoicing' ),
					'id'    => 'ogpsr_sales_payment_request_section',
				),
				array(
					'title'   => __( 'New order by bank transfer', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'auto' ),
					'type'    => 'select',
					'default' => 'manual',
					'options' => array(
						'manual' => __( 'Manually only', 'semiauto-invoicing' ),
						'create' => __( 'Create the payment request', 'semiauto-invoicing' ),
						'send'   => __( 'Create the payment request and e-mail it to the customer', 'semiauto-invoicing' ),
					),
					'desc'    => __( 'Applies to new orders with "Direct bank transfer" from now on. WooCommerce sends its own e-mail "Order on-hold" with your bank details as well.', 'semiauto-invoicing' ),
				),
				array(
					'title'             => __( 'Days to pay', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'days' ),
					'type'              => 'number',
					'default'           => (string) max( 0, (int) OG_PSR_Settings::get( 'ogpsr_a4_payment_terms', OG_PSR_Settings::get( 'ogpsr_payment_due_days', 30 ) ) ),
					'custom_attributes' => array(
						'min'  => 0,
						'max'  => 365,
						'step' => 1,
					),
					'desc'              => __( 'Counted from the day of the payment request. A due date entered in the order comes first.', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Payment reference', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'reference' ),
					'type'    => 'select',
					'default' => 'order',
					'options' => array(
						'order'  => __( 'Order number', 'semiauto-invoicing' ),
						'number' => __( 'Number of the payment request', 'semiauto-invoicing' ),
					),
					'desc'    => __( 'The customer enters it at the bank, so you find the order when the money arrives. WooCommerce asks for the order number, too.', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Customer account', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'account' ),
					'type'    => 'select',
					'default' => 'sent',
					'options' => array(
						'sent'    => __( 'Show payment requests you have sent', 'semiauto-invoicing' ),
						'created' => __( 'Show payment requests as soon as they exist', 'semiauto-invoicing' ),
						'never'   => __( 'Do not show payment requests', 'semiauto-invoicing' ),
					),
					'desc'    => __( 'Customers find them in their account under "My Documents". They can only view and download them.', 'semiauto-invoicing' ),
				),
				array(
					'title'             => __( 'Number prefix', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'prefix' ),
					'type'              => 'text',
					'default'           => $this->get_default_prefix(),
					'custom_attributes' => array( 'maxlength' => 12 ),
					'desc'              => __( 'Text before the number, for example PR-0001.', 'semiauto-invoicing' ),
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
					'desc'              => __( 'A number that a payment request already has is skipped.', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Text on the payment request', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'note' ),
					'type'    => 'textarea',
					'default' => '',
					'desc'    => __( 'Optional, for example other ways to pay.', 'semiauto-invoicing' ),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ogpsr_sales_payment_request_section',
				),
			);
		}

		/**
		 * Keeps the days within what the field allows, so the page shows what is used.
		 *
		 * @param mixed $value Value.
		 * @return string
		 */
		public static function clean_days( $value ) {
			return (string) min( 365, max( 0, (int) $value ) );
		}

		/**
		 * Visibility in the customer's account, as set by the shop.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return bool
		 */
		public function is_visible_to_customer( OG_PSR_Sales_Document $document ) {
			$rule = $this->get_setting( 'account' );
			if ( 'never' === $rule || OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status() ) {
				return false;
			}
			return 'created' === $rule || OG_PSR_Sales_Document::STATUS_SENT === $document->get_status();
		}

		/**
		 * Hooks of the automatic payment request.
		 */
		public function start() {
			add_action( 'woocommerce_order_status_on-hold', array( $this, 'plan' ), 60 );
			add_action( self::TASK, array( $this, 'run' ) );
			$option = $this->get_option_name( 'auto' );
			add_action( 'add_option_' . $option, array( $this, 'remember_start' ), 10, 0 );
			add_action( 'update_option_' . $option, array( $this, 'remember_start' ), 10, 0 );
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $this->get_option_name( 'days' ), array( __CLASS__, 'clean_days' ) );
		}

		/**
		 * Remembers when the automatic was switched on, so that older orders are left alone.
		 */
		public function remember_start() {
			update_option( $this->get_option_name( 'auto_since' ), (string) time(), false );
		}

		/**
		 * Plans the task in the background; the order itself is not held up.
		 *
		 * @param int $order_id Order ID.
		 */
		public function plan( $order_id ) {
			$args = array( (int) $order_id );
			if ( 'manual' !== $this->get_setting( 'auto' ) && function_exists( 'as_schedule_single_action' ) && false === as_next_scheduled_action( self::TASK, $args, 'semiauto-invoicing' ) ) {
				as_schedule_single_action( time(), self::TASK, $args, 'semiauto-invoicing' );
			}
		}

		/**
		 * Makes the payment request of a new order by bank transfer, once.
		 *
		 * @param int $order_id Order ID.
		 */
		public function run( $order_id ) {
			$rule    = $this->get_setting( 'auto' );
			$order   = wc_get_order( (int) $order_id );
			$created = $order instanceof WC_Order ? $order->get_date_created() : null;
			if ( 'manual' === $rule || ! $created || $created->getTimestamp() < (int) get_option( $this->get_option_name( 'auto_since' ), 0 ) ) {
				return;
			}
			// "On hold" is also used by card payments that wait for their approval; those customers must not pay twice.
			if ( ! $order->has_status( 'on-hold' ) || 'bacs' !== $order->get_payment_method() || OG_PSR_Sales_Document_Store::get_current( self::ID, $order->get_id() ) ) {
				return;
			}
			$payment = ( new OG_PSR_Order_Source( $order ) )->get_payment();
			if ( OG_PSR_Payment_Details::is_paid( $order, $payment['open'] ) ) {
				return;
			}
			$document = $this->create( $order->get_id() );
			if ( is_wp_error( $document ) ) {
				if ( 'ogpsr_no_way_to_pay' === $document->get_error_code() ) {
					// A refusal is only shown on screen; here nobody is watching, so the shop is told.
					OG_PSR_PDF_Generator::report_failure( $order->get_id(), $this->get_problem_format(), $document->get_error_message() );
				}
				return;
			}
			if ( 'send' === $rule && '' !== $order->get_billing_email() ) {
				OG_PSR_Sales_Document_Mailer::send( $document, $order->get_billing_email() );
			}
		}
	}
}
