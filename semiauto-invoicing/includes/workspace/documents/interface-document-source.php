<?php
/**
 * Where a sales document gets its data from.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! interface_exists( 'OG_PSR_Document_Source' ) ) {
	/**
	 * A source only reads. Document types, numbering, PDF and lists know nothing else about it, so another source than a
	 * WooCommerce order can be added later.
	 */
	interface OG_PSR_Document_Source {

		/**
		 * ID of the record behind the source, for WooCommerce the order ID.
		 *
		 * @return int
		 */
		public function get_id();

		/**
		 * Number the shop and the customer know, e.g. the order number.
		 *
		 * @return string
		 */
		public function get_number();

		/**
		 * Date of the record as a timestamp, 0 when unknown.
		 *
		 * @return int
		 */
		public function get_date();

		/**
		 * Whether the personal data was erased. Nothing is created from such a record.
		 *
		 * @return bool
		 */
		public function is_erased();

		/**
		 * Customer.
		 *
		 * @return array{id: int, name: string, email: string, address: string[]}
		 */
		public function get_customer();

		/**
		 * Currency code.
		 *
		 * @return string
		 */
		public function get_currency();

		/**
		 * Lines.
		 *
		 * @return array[] name, details (string[]), quantity and amount, all as printed.
		 */
		public function get_lines();

		/**
		 * Rows between the lines and the total.
		 *
		 * @return array[] label and amount, as printed.
		 */
		public function get_rows();

		/**
		 * Amounts and payment. The total less refunds and paid amount is the open amount.
		 *
		 * @return array{total: float, refunded: float, paid: float, open: float, payments: array[], method: string}
		 */
		public function get_payment();

		/**
		 * Price as printed on a document.
		 *
		 * @param float $amount Amount.
		 * @return string
		 */
		public function format( $amount );

		/**
		 * Fingerprint of everything the source gives. It changes when a document made from it would be out of date.
		 *
		 * @return string
		 */
		public function get_signature();
	}
}
