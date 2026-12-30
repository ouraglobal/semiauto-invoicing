<?php
/**
 * Keeps WooCommerce from writing to the customer when the shop enters an order for its invoice.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Invoice_Mails' ) ) {
	/**
	 * The shop chooses in the form whether the customer gets an e-mail, and that is the one with the invoice. The mark is
	 * on the order, because WooCommerce may send its e-mails in a later request.
	 */
	class OG_PSR_Invoice_Mails {

		/**
		 * Order data: ID of the e-mail that is not sent ("*" while the first state is set), "|", and until when.
		 */
		const META = '_ogpsr_invoice_quiet';

		/**
		 * E-mails of the states a new order can get.
		 */
		const EMAILS = array(
			'on-hold'    => 'customer_on_hold_order',
			'processing' => 'customer_processing_order',
			'completed'  => 'customer_completed_order',
		);

		/**
		 * Hooks.
		 */
		public static function init() {
			foreach ( self::EMAILS as $email ) {
				add_filter( 'woocommerce_email_enabled_' . $email, array( __CLASS__, 'filter' ), 1000, 3 );
			}
		}

		/**
		 * Marks an order before its first state is set.
		 *
		 * @param WC_Order $order Order; saved by the caller.
		 */
		public static function mark( WC_Order $order ) {
			$order->update_meta_data( self::META, '*|' . ( time() + HOUR_IN_SECONDS ) );
		}

		/**
		 * Keeps back only the e-mail of the state the order has now. An order that waits for an online payment has none, so
		 * the customer hears from the shop as soon as it is paid.
		 *
		 * @param WC_Order $order Order.
		 */
		public static function release( WC_Order $order ) {
			$email = self::EMAILS[ $order->get_status() ] ?? '';
			if ( '' === $email ) {
				$order->delete_meta_data( self::META );
			} else {
				$order->update_meta_data( self::META, $email . '|' . ( time() + HOUR_IN_SECONDS ) );
			}
			$order->save_meta_data();
		}

		/**
		 * Holds back the e-mail of the first state. A later one is sent as always.
		 *
		 * @param bool     $enabled Whether the e-mail is on.
		 * @param mixed    $order   Order.
		 * @param WC_Email $email   E-mail.
		 * @return bool
		 */
		public static function filter( $enabled, $order, $email = null ) {
			if ( ! $enabled || ! $order instanceof WC_Order || ! $email instanceof WC_Email ) {
				return $enabled;
			}
			list( $id, $until ) = array_pad( explode( '|', (string) $order->get_meta( self::META ), 2 ), 2, '0' );
			return (int) $until < time() || ( '*' !== $id && $email->id !== $id );
		}
	}
}
