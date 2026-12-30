<?php
/**
 * Payment request that knows quotes.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Type_Payment_Request_For_Orders' ) ) {
	/**
	 * Nobody owes anything for a quote, so no payment is asked for before it is an order.
	 */
	class OG_PSR_Type_Payment_Request_For_Orders extends OG_PSR_Type_Payment_Request {

		/**
		 * Refuses a quote, otherwise the rules of the payment request apply.
		 *
		 * @param OG_PSR_Document_Source $source Source.
		 * @return WP_Error|null
		 */
		protected function check( OG_PSR_Document_Source $source ) {
			if ( OG_PSR_Quotes::is_quote( $source->get_order() ) ) {
				return new WP_Error( 'ogpsr_is_quote', __( 'This is still a quote. Turn it into an order first, then ask for the payment.', 'semiauto-invoicing' ) );
			}
			return parent::check( $source );
		}
	}
}
