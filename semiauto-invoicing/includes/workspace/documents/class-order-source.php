<?php
/**
 * WooCommerce order as the source of a sales document.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Order_Source' ) ) {
	/**
	 * Reads an order as WooCommerce recorded it. It never writes to the order and calculates no price or tax.
	 */
	class OG_PSR_Order_Source implements OG_PSR_Document_Source {

		/**
		 * Order.
		 *
		 * @var WC_Order
		 */
		private $order;

		/**
		 * Constructor.
		 *
		 * @param WC_Order $order Order.
		 */
		public function __construct( WC_Order $order ) {
			$this->order = $order;
		}

		/**
		 * The order itself, for what only WooCommerce can do (order note, e-mail).
		 *
		 * @return WC_Order
		 */
		public function get_order() {
			return $this->order;
		}

		/**
		 * Order ID.
		 *
		 * @return int
		 */
		public function get_id() {
			return $this->order->get_id();
		}

		/**
		 * Order number.
		 *
		 * @return string
		 */
		public function get_number() {
			return (string) $this->order->get_order_number();
		}

		/**
		 * Order date.
		 *
		 * @return int
		 */
		public function get_date() {
			$date = $this->order->get_date_created();
			return $date ? $date->getTimestamp() : 0;
		}

		/**
		 * Whether the customer's data was erased.
		 *
		 * @return bool
		 */
		public function is_erased() {
			return OG_PSR_PDF_Generator::is_personal_data_erased( $this->order );
		}

		/**
		 * Customer.
		 *
		 * @return array
		 */
		public function get_customer() {
			$name    = trim( self::to_text( $this->order->get_formatted_billing_full_name() ) );
			$company = trim( self::to_text( $this->order->get_billing_company() ) );
			$address = preg_split( '~<br\s*/?>~i', (string) $this->order->get_formatted_billing_address() );
			return array(
				'id'      => (int) $this->order->get_customer_id(),
				'name'    => '' !== $name ? $name : $company,
				'email'   => (string) $this->order->get_billing_email(),
				'address' => array_values( array_filter( array_map( 'trim', array_map( array( __CLASS__, 'to_text' ), $address ) ), 'strlen' ) ),
			);
		}

		/**
		 * Currency.
		 *
		 * @return string
		 */
		public function get_currency() {
			return (string) $this->order->get_currency();
		}

		/**
		 * Products of the order.
		 *
		 * @return array[]
		 */
		public function get_lines() {
			$lines = array();
			foreach ( $this->order->get_items() as $item ) {
				$details = array();
				foreach ( $item->get_formatted_meta_data( '_', true ) as $meta ) {
					$details[] = self::to_text( $meta->display_key ) . ': ' . trim( self::to_text( $meta->display_value ) );
				}
				$lines[] = array(
					'name'     => self::to_text( $item->get_name() ),
					'details'  => $details,
					'quantity' => (string) wc_format_localized_decimal( (string) $item->get_quantity() ),
					'amount'   => self::to_text( $this->order->get_formatted_line_subtotal( $item ) ),
				);
			}
			return $lines;
		}

		/**
		 * Subtotal, discount, shipping, fees and taxes as WooCommerce shows them on the order. Where it shows prices with
		 * tax, the tax they contain is named as well.
		 *
		 * @return array[]
		 */
		public function get_rows() {
			$rows    = array();
			$rates   = OG_PSR_Document_Data_Engine::get_order_tax_rates( $this->order );
			$display = 'incl' === get_option( 'woocommerce_tax_display_cart' );
			// WooCommerce adds up rates of the same name, country and priority in one row: the row names all of them.
			$percents = array();
			foreach ( $rates as $rate ) {
				$percents[ sanitize_title( $rate['code'] ) ][] = $rate['percent'];
			}
			foreach ( (array) $this->order->get_order_item_totals() as $key => $row ) {
				if ( in_array( $key, array( 'payment_method', 'order_total' ), true ) || 0 === strpos( (string) $key, 'refund_' ) ) {
					continue;
				}
				$label = self::to_text( $row['label'] );
				if ( isset( $percents[ $key ] ) ) {
					$label = OG_PSR_Document_Data_Engine::add_tax_rate_to_label( $label, $percents[ $key ] );
				} elseif ( 'tax' === $key ) {
					$label = OG_PSR_Document_Data_Engine::add_tax_rate_to_label( $label, wp_list_pluck( $rates, 'percent' ) );
				}
				$rows[] = array(
					'label'  => $label,
					'amount' => self::to_text( $row['value'] ),
				);
			}
			if ( $display && wc_tax_enabled() ) {
				foreach ( $this->order->get_tax_totals() as $code => $tax ) {
					$rows[] = array(
						/* translators: %s: tax name and rate, e.g. VAT (19%) */
						'label'  => sprintf( __( 'Includes %s:', 'semiauto-invoicing' ), OG_PSR_Document_Data_Engine::add_tax_rate_to_label( self::to_text( $tax->label ), $percents[ sanitize_title( $code ) ] ?? array() ) ),
						'amount' => $this->format( (float) $tax->amount ),
					);
				}
			}
			return $rows;
		}

		/**
		 * Amounts and payment. The money counts as received when WooCommerce recorded a payment date in a paid status;
		 * a cash on delivery order in "Processing" has none yet. Where the shop records payments itself, its records decide.
		 *
		 * @return array
		 */
		public function get_payment() {
			$decimals = wc_get_price_decimals();
			$total    = round( (float) $this->order->get_total(), $decimals );
			$refunded = round( (float) $this->order->get_total_refunded(), $decimals );
			$net      = max( 0.0, round( $total - $refunded, $decimals ) );
			$date     = $this->order->get_date_paid();
			$state    = apply_filters( 'ogpsr_invoice_payment_state', null, $this->order ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals, WooCommerce.Commenting.CommentHooks.MissingHookComment -- Documented in the plugin's math engine.
			if ( is_array( $state ) ) {
				$paid     = min( $net, round( (float) ( $state['paid'] ?? 0 ), $decimals ) );
				$payments = array();
			} else {
				$paid     = $date && $this->order->is_paid() ? $net : 0.0;
				$payments = $paid > 0 ? array(
					array(
						'date'      => $date->getTimestamp(),
						'amount'    => $total,
						'reference' => (string) $this->order->get_transaction_id(),
					),
				) : array();
			}
			/**
			 * Filters the single payments of an order, for shops that record them.
			 *
			 * @param array[]  $payments Payments, each with date (timestamp, 0 when unknown), amount and reference.
			 * @param WC_Order $order    Order.
			 * @param float    $paid     Amount received, less refunds.
			 */
			$payments = (array) apply_filters( 'ogpsr_sales_document_payments', $payments, $this->order, $paid );
			return array(
				'total'    => $total,
				'refunded' => $refunded,
				'paid'     => $paid,
				'open'     => max( 0.0, round( $net - $paid, $decimals ) ),
				'payments' => $payments,
				'method'   => self::to_text( OG_PSR_PDF_Generator::get_payment_method_title( $this->order ) ),
			);
		}

		/**
		 * Fingerprint of the order's content. Formatted prices are left out: a changed display setting does not make a
		 * document wrong.
		 *
		 * @return string
		 */
		public function get_signature() {
			$items = array();
			foreach ( $this->order->get_items( array( 'line_item', 'shipping', 'fee', 'tax', 'coupon' ) ) as $item ) {
				$data    = $item->get_data();
				$items[] = array( $item->get_type(), $item->get_name(), $item->get_quantity(), $data['subtotal'] ?? '', $data['total'] ?? '', $data['total_tax'] ?? '', $data['tax_total'] ?? '', $data['shipping_tax_total'] ?? '', $data['rate_percent'] ?? '', wp_list_pluck( $item->get_formatted_meta_data( '_', true ), 'value', 'key' ) );
			}
			return md5( (string) wp_json_encode( array( $this->get_number(), $this->get_customer(), $this->get_currency(), $items, $this->get_payment() ) ) );
		}

		/**
		 * Price as printed on a document, with the plugin's choice of currency sign or code.
		 *
		 * @param float $amount Amount.
		 * @return string
		 */
		public function format( $amount ) {
			return self::to_text( wc_price( $amount, array( 'currency' => $this->get_currency() ) ) );
		}

		/**
		 * Plain text of a value WooCommerce gives as HTML.
		 *
		 * @param string $html HTML.
		 * @return string
		 */
		public static function to_text( $html ) {
			return html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
	}
}
