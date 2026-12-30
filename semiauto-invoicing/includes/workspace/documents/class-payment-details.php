<?php
/**
 * How a customer can pay an order.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Payment_Details' ) ) {
	/**
	 * Bank accounts and payment link as the shop has set them up in WooCommerce. Nothing is made up: what is missing is
	 * left out.
	 */
	class OG_PSR_Payment_Details {

		/**
		 * Bank accounts of WooCommerce, only the ones chosen for the invoices when the shop chose some.
		 *
		 * @return array[] Each with name, bank, number, sort_code, iban and bic.
		 */
		public static function get_bank_accounts() {
			$chosen = array_filter( (array) OG_PSR_Settings::get( 'ogpsr_selected_bank_accounts', array() ) );
			$list   = array();
			foreach ( (array) get_option( 'woocommerce_bacs_accounts', array() ) as $index => $account ) {
				if ( ! is_array( $account ) || ( $chosen && ! in_array( 'bacs_' . $index, $chosen, true ) ) ) {
					continue;
				}
				$entry = array();
				foreach ( array(
					'name'      => 'account_name',
					'bank'      => 'bank_name',
					'number'    => 'account_number',
					'sort_code' => 'sort_code',
					'iban'      => 'iban',
					'bic'       => 'bic',
				) as $key => $source ) {
					$entry[ $key ] = trim( OG_PSR_Order_Source::to_text( $account[ $source ] ?? '' ) );
				}
				if ( str_replace( ' ', '', $entry['number'] ) === str_replace( ' ', '', $entry['iban'] ) ) {
					$entry['number'] = ''; // Many shops enter the IBAN in both fields; it is printed once.
				}
				if ( '' !== $entry['iban'] || '' !== $entry['number'] ) {
					$list[] = $entry;
				}
			}
			return $list;
		}

		/**
		 * Lines of a bank account for a document or e-mail.
		 *
		 * @param array $account Account of get_bank_accounts().
		 * @return array<string, string> Values keyed by label, without empty ones.
		 */
		public static function get_account_lines( array $account ) {
			return array_filter(
				array(
					__( 'Account holder', 'semiauto-invoicing' ) => $account['name'],
					__( 'Bank', 'semiauto-invoicing' ) => $account['bank'],
					__( 'IBAN', 'semiauto-invoicing' ) => $account['iban'],
					__( 'BIC', 'semiauto-invoicing' )  => $account['bic'],
					__( 'Account number', 'semiauto-invoicing' ) => $account['number'],
					__( 'Sort code', 'semiauto-invoicing' ) => $account['sort_code'],
				),
				'strlen'
			);
		}

		/**
		 * Page on which the customer pays the order online. WooCommerce always charges the full total there, so there is no
		 * link after a part payment, nor when WooCommerce would answer "This order cannot be paid for".
		 *
		 * @param WC_Order $order Order.
		 * @param float    $open  Amount that is open.
		 * @return string '' when the order cannot be paid online.
		 */
		public static function get_payment_url( WC_Order $order, $open ) {
			if ( ! $order->needs_payment() || abs( (float) $order->get_total() - (float) $open ) > 0.004 ) {
				return '';
			}
			foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
				if ( 'yes' === $gateway->enabled ) {
					return $order->get_checkout_payment_url();
				}
			}
			return '';
		}

		/**
		 * Minutes after which WooCommerce cancels the order by itself when it is not paid ("Hold stock").
		 *
		 * @param WC_Order $order Order.
		 * @return int 0 when WooCommerce leaves the order open.
		 */
		public static function get_cancel_minutes( WC_Order $order ) {
			if ( ! $order->has_status( 'pending' ) || 'yes' !== get_option( 'woocommerce_manage_stock' ) ) {
				return 0;
			}
			// The rule of wc_cancel_unpaid_orders(): only orders of the checkout, unless a plugin decides otherwise.
			$is_cancelled = apply_filters( 'woocommerce_cancel_unpaid_order', 'checkout' === $order->get_created_via(), $order ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals, WooCommerce.Commenting.CommentHooks.MissingHookComment
			return $is_cancelled ? max( 0, (int) get_option( 'woocommerce_hold_stock_minutes', 0 ) ) : 0;
		}

		/**
		 * Whether the order counts as paid, by the same rule as the list of unpaid orders.
		 *
		 * @param WC_Order $order Order.
		 * @param float    $open  Amount that is open.
		 * @return bool
		 */
		public static function is_paid( WC_Order $order, $open ) {
			if ( $open <= 0 ) {
				return true;
			}
			// Documented in the plugin's math engine: null when WooCommerce's paid status applies.
			$state = apply_filters( 'ogpsr_invoice_payment_state', null, $order ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals, WooCommerce.Commenting.CommentHooks.MissingHookComment
			return ! is_array( $state ) && $order->is_paid();
		}
	}
}
