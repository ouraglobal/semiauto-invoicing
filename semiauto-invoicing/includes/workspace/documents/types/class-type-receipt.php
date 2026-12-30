<?php
/**
 * Receipt: proof of a payment, A4.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Type_Receipt' ) ) {
	/**
	 * Confirms money the shop received. It is no invoice: it has its own numbers, is never sent as an e-invoice and is
	 * not part of the tax documents.
	 */
	class OG_PSR_Type_Receipt extends OG_PSR_Sales_Document_Type {

		/**
		 * Task that creates a receipt after a payment.
		 */
		const TASK = 'ogpsr_sales_receipt_auto';

		/**
		 * Type ID.
		 *
		 * @return string
		 */
		public function get_id() {
			return 'receipt';
		}

		/**
		 * Name.
		 *
		 * @return string
		 */
		public function get_label() {
			return __( 'Receipt', 'semiauto-invoicing' );
		}

		/**
		 * Purpose.
		 *
		 * @return string
		 */
		public function get_purpose() {
			return __( 'Confirm a payment', 'semiauto-invoicing' );
		}

		/**
		 * Icon.
		 *
		 * @return string
		 */
		public function get_icon() {
			return 'dashicons-yes-alt';
		}

		/**
		 * Default prefix.
		 *
		 * @return string
		 */
		public function get_default_prefix() {
			return 'RC-';
		}

		/**
		 * E-mail.
		 *
		 * @return string
		 */
		public function get_email_id() {
			return 'ogpsr_sales_receipt';
		}

		/**
		 * A receipt needs money that was received.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return WP_Error|null
		 */
		protected function check( OG_PSR_Document_Source $source ) {
			$payment = $source->get_payment();
			if ( $payment['total'] <= 0 ) {
				return new WP_Error( 'ogpsr_nothing_paid', __( 'The order total is zero, so there is no payment to confirm.', 'semiauto-invoicing' ) );
			}
			if ( $payment['refunded'] >= $payment['total'] ) {
				return new WP_Error( 'ogpsr_refunded', __( 'The order was refunded in full, so there is no payment left to confirm.', 'semiauto-invoicing' ) );
			}
			if ( $payment['paid'] <= 0 ) {
				return new WP_Error( 'ogpsr_not_paid', __( 'No payment is recorded for this order yet. A receipt confirms money you have received. When it arrives, change the order to "Processing". Cash on delivery and downloads count as paid with "Completed".', 'semiauto-invoicing' ) );
			}
			return null;
		}

		/**
		 * Payment part of the receipt.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return array
		 */
		protected function get_content( OG_PSR_Document_Source $source ) {
			$payment  = $source->get_payment();
			$payments = array();
			foreach ( $payment['payments'] as $entry ) {
				$payments[] = array(
					'date'      => self::format_date( (int) ( $entry['date'] ?? 0 ) ),
					'reference' => (string) ( $entry['reference'] ?? '' ),
					'amount'    => $source->format( (float) $entry['amount'] ),
				);
			}
			$dates  = array_filter( array_column( $payments, 'date' ), 'strlen' );
			$totals = array(
				array(
					'label'  => __( 'Order total:', 'semiauto-invoicing' ),
					'amount' => $source->format( $payment['total'] ),
				),
			);
			if ( $payment['refunded'] > 0 ) {
				$totals[] = array(
					'label'  => __( 'Refunded:', 'semiauto-invoicing' ),
					'amount' => '-' . $source->format( $payment['refunded'] ),
				);
			}
			return array(
				'amounts'  => array_intersect_key( $payment, array_flip( array( 'total', 'refunded', 'paid', 'open' ) ) ),
				'method'   => $payment['method'],
				'paid_on'  => $dates ? (string) end( $dates ) : '',
				'payments' => $payments,
				'totals'   => $totals,
				'paid'     => $source->format( $payment['paid'] ),
				'open'     => $payment['open'] > 0 ? $source->format( $payment['open'] ) : '',
				'note'     => trim( $this->get_setting( 'note' ) ),
			);
		}

		/**
		 * Settings.
		 *
		 * @return array[]
		 */
		public function get_settings() {
			return array(
				array(
					'title' => __( 'Receipts', 'semiauto-invoicing' ),
					'type'  => 'title',
					'desc'  => __( 'A receipt confirms a payment on one A4 page. It is not an invoice and has its own numbers. Your address, logo, colours and font are those of your invoices.', 'semiauto-invoicing' ),
					'id'    => 'ogpsr_sales_receipt_section',
				),
				array(
					'title'   => __( 'When an order is paid', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'auto' ),
					'type'    => 'select',
					'default' => 'manual',
					'options' => array(
						'manual' => __( 'Manually only', 'semiauto-invoicing' ),
						'create' => __( 'Create the receipt', 'semiauto-invoicing' ),
						'send'   => __( 'Create the receipt and e-mail it to the customer', 'semiauto-invoicing' ),
					),
					'desc'    => __( 'Applies to orders paid from now on. Cash on delivery counts as paid when you set the order to "Completed".', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Customer account', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'account' ),
					'type'    => 'select',
					'default' => 'sent',
					'options' => array(
						'sent'    => __( 'Show receipts you have sent', 'semiauto-invoicing' ),
						'created' => __( 'Show receipts as soon as they exist', 'semiauto-invoicing' ),
						'never'   => __( 'Do not show receipts', 'semiauto-invoicing' ),
					),
					'desc'    => __( 'Customers find them in their account under "My Documents". They can only view and download them.', 'semiauto-invoicing' ),
				),
				array(
					'title'             => __( 'Number prefix', 'semiauto-invoicing' ),
					'id'                => $this->get_option_name( 'prefix' ),
					'type'              => 'text',
					'default'           => $this->get_default_prefix(),
					'custom_attributes' => array( 'maxlength' => 12 ),
					'desc'              => __( 'Text before the number, for example RC-0001.', 'semiauto-invoicing' ),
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
					'desc'              => __( 'A number that a receipt already has is skipped.', 'semiauto-invoicing' ),
				),
				array(
					'title'   => __( 'Text on the receipt', 'semiauto-invoicing' ),
					'id'      => $this->get_option_name( 'note' ),
					'type'    => 'textarea',
					'default' => '',
					'desc'    => __( 'Optional, for example "Thank you for your order."', 'semiauto-invoicing' ),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ogpsr_sales_receipt_section',
				),
			);
		}

		/**
		 * Receipts in the customer account, as set by the shop. A replaced one is no longer offered.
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
		 * Hooks for receipts after a payment.
		 */
		public function start() {
			foreach ( array( 'woocommerce_payment_complete', 'woocommerce_order_status_processing', 'woocommerce_order_status_completed' ) as $hook ) {
				add_action( $hook, array( $this, 'plan' ), 60 );
			}
			add_action( self::TASK, array( $this, 'run' ) );
			$option = $this->get_option_name( 'auto' );
			add_action( 'add_option_' . $option, array( $this, 'remember_start' ), 10, 0 );
			add_action( 'update_option_' . $option, array( $this, 'remember_start' ), 10, 0 );
		}

		/**
		 * Remembers since when receipts are made automatically, so older orders do not get one by surprise.
		 */
		public function remember_start() {
			update_option( $this->get_option_name( 'auto_since' ), (string) time(), false );
		}

		/**
		 * Plans the receipt of a paid order. It is made in the background, so checkout does not wait for it.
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
		 * Creates, and when wanted sends, the receipt of a paid order. An order that is not paid is no failure.
		 *
		 * @param int $order_id Order ID.
		 */
		public function run( $order_id ) {
			$rule  = $this->get_setting( 'auto' );
			$order = wc_get_order( (int) $order_id );
			$paid  = $order instanceof WC_Order ? $order->get_date_paid() : null;
			if ( 'manual' === $rule || ! $paid || $paid->getTimestamp() < (int) get_option( $this->get_option_name( 'auto_since' ), 0 ) ) {
				return;
			}
			if ( OG_PSR_Sales_Document_Store::get_current( $this->get_id(), $order->get_id() ) ) {
				return; // Also when the shop made it by hand; a later change of the order is the shop's decision.
			}
			$document = $this->create( $order->get_id() );
			if ( 'send' === $rule && ! is_wp_error( $document ) && '' !== $order->get_billing_email() ) {
				OG_PSR_Sales_Document_Mailer::send( $document, $order->get_billing_email() );
			}
		}
	}
}
