<?php
/**
 * E-mail with a gift receipt.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Email_Gift_Receipt' ) && class_exists( 'OG_PSR_Email_Parcel_Document' ) ) {
	/**
	 * Sent to the customer with the gift receipt as a PDF.
	 */
	class OG_PSR_Email_Gift_Receipt extends OG_PSR_Email_Parcel_Document {

		/**
		 * Sets up the e-mail.
		 */
		public function __construct() {
			$this->id          = 'ogpsr_sales_gift_receipt';
			$this->title       = __( 'SemiAuto Invoicing: Gift receipt', 'semiauto-invoicing' );
			$this->description = __( 'Sends the customer a receipt without prices for a present as a PDF.', 'semiauto-invoicing' );
			parent::__construct( 'email-gift-receipt' );
		}

		/**
		 * Subject.
		 *
		 * @return string
		 */
		public function get_default_subject() {
			/* translators: {order_number} is replaced; keep it as it is. */
			return __( 'Gift receipt for order #{order_number}', 'semiauto-invoicing' );
		}

		/**
		 * Heading.
		 *
		 * @return string
		 */
		public function get_default_heading() {
			return __( 'Your gift receipt', 'semiauto-invoicing' );
		}
	}
}
