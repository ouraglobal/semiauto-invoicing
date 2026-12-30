<?php
/**
 * Order for the live preview of a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Preview_Order' ) ) {
	/**
	 * WooCommerce saves an order while it calculates its taxes. This one never reaches the database, so typing in the form of
	 * a quote creates no orders, uses no order number and tells no other plugin about an order.
	 */
	class OG_PSR_Quote_Preview_Order extends WC_Order {

		/**
		 * Saves nothing.
		 *
		 * @return int
		 */
		public function save() {
			return 0;
		}

		/**
		 * It has no refunds. WooCommerce would look for the refunds of order 0.
		 *
		 * @return array
		 */
		public function get_refunds() {
			return array();
		}

		/**
		 * Nothing was refunded.
		 *
		 * @return float
		 */
		public function get_total_refunded() {
			return 0.0;
		}
	}
}
