<?php
/**
 * E-mail with a return slip.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Email_Return_Slip' ) && class_exists( 'OG_PSR_Email_Parcel_Document' ) ) {
	/**
	 * Sent to the customer with the return slip as a PDF.
	 */
	class OG_PSR_Email_Return_Slip extends OG_PSR_Email_Parcel_Document {

		/**
		 * Sets up the e-mail.
		 */
		public function __construct() {
			$this->id          = 'ogpsr_sales_return_slip';
			$this->title       = __( 'SemiAuto Invoicing: Return slip', 'semiauto-invoicing' );
			$this->description = __( 'Sends the customer a return slip for the parcel as a PDF.', 'semiauto-invoicing' );
			parent::__construct( 'email-return-slip' );
		}

		/**
		 * Subject.
		 *
		 * @return string
		 */
		public function get_default_subject() {
			/* translators: {order_number} is replaced; keep it as it is. */
			return __( 'Return slip for order #{order_number}', 'semiauto-invoicing' );
		}

		/**
		 * Heading.
		 *
		 * @return string
		 */
		public function get_default_heading() {
			return __( 'Your return slip', 'semiauto-invoicing' );
		}
	}
}
