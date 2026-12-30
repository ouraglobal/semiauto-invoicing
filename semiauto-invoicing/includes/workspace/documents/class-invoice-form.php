<?php
/**
 * Form for a new invoice: turns what the shop enters into a normal WooCommerce order.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Invoice_Form' ) ) {
	/**
	 * Uses the check and the calculation of the quote form, so customer, items, discount and tax work the same way. All
	 * amounts are those WooCommerce calculates.
	 */
	class OG_PSR_Invoice_Form {

		/**
		 * Origin of the orders.
		 */
		const ORIGIN = 'ogpsr-invoice';

		/**
		 * Empty form.
		 *
		 * @return array
		 */
		public static function get_blank() {
			return array(
				'payment'   => 'transfer',
				'method'    => 'transfer',
				'paid_on'   => wp_date( 'Y-m-d' ),
				'due'       => '',
				'delivered' => '',
				'errors'    => array(),
				'hints'     => array(),
			) + OG_PSR_Quote_Form::get_blank();
		}

		/**
		 * Ways an invoice can be paid.
		 *
		 * @return array<string, string>
		 */
		public static function get_payments() {
			return array(
				'transfer' => __( 'Not paid yet, by bank transfer', 'semiauto-invoicing' ),
				'online'   => __( 'Not paid yet, the customer pays online', 'semiauto-invoicing' ),
				'paid'     => __( 'Already paid', 'semiauto-invoicing' ),
			);
		}

		/**
		 * How it was paid. Outside the website, so no payment provider is connected with the order.
		 *
		 * @return array<string, string>
		 */
		public static function get_methods() {
			return array(
				'transfer' => __( 'Bank transfer', 'semiauto-invoicing' ),
				'cash'     => __( 'Cash', 'semiauto-invoicing' ),
				'card'     => __( 'Card', 'semiauto-invoicing' ),
				'cheque'   => __( 'Cheque', 'semiauto-invoicing' ),
				'other'    => __( 'Other', 'semiauto-invoicing' ),
			);
		}

		/**
		 * Cleans the input and collects what is missing.
		 *
		 * @param array $input Unslashed input.
		 * @return array The form with errors, which stop it, and hints, which do not.
		 */
		public static function clean( array $input ) {
			$get    = static function ( $key ) use ( $input ) {
				return is_scalar( $input[ $key ] ?? null ) ? trim( sanitize_text_field( (string) $input[ $key ] ) ) : '';
			};
			$today  = wp_date( 'Y-m-d' );
			$form   = OG_PSR_Quote_Form::clean(
				array(
					'order' => 0,
					'valid' => $today,
				) + $input
			);
			$errors = (array) $form['errors'];
			/* translators: %s: number */
			$limit = array_search( sprintf( __( 'A quote can have up to %s items.', 'semiauto-invoicing' ), number_format_i18n( OG_PSR_Quote_Form::MAX_LINES ) ), $errors, true );
			if ( false !== $limit ) {
				/* translators: %s: number */
				$errors[ $limit ] = sprintf( __( 'An invoice can have up to %s items here.', 'semiauto-invoicing' ), number_format_i18n( OG_PSR_Quote_Form::MAX_LINES ) );
			}

			$form['payment'] = isset( self::get_payments()[ $get( 'payment' ) ] ) ? $get( 'payment' ) : 'transfer';
			$form['method']  = isset( self::get_methods()[ $get( 'method' ) ] ) ? $get( 'method' ) : 'transfer';
			foreach ( array(
				'paid_on'   => __( 'Enter the day of the payment.', 'semiauto-invoicing' ),
				'due'       => __( 'The due date is not a valid date.', 'semiauto-invoicing' ),
				'delivered' => __( 'The date of delivery is not a valid date.', 'semiauto-invoicing' ),
			) as $key => $text ) {
				$form[ $key ] = $get( $key );
				$day          = DateTimeImmutable::createFromFormat( '!Y-m-d', $form[ $key ] );
				$is_day       = $day && $day->format( 'Y-m-d' ) === $form[ $key ];
				$is_needed    = 'paid_on' === $key ? 'paid' === $form['payment'] : '' !== $form[ $key ];
				if ( $is_needed && ! $is_day ) {
					$errors[] = $text;
				}
			}
			if ( 'paid' === $form['payment'] && $form['paid_on'] > $today ) {
				$errors[] = __( 'The day of the payment is in the future.', 'semiauto-invoicing' );
			}
			if ( 'paid' !== $form['payment'] && '' !== $form['due'] && $form['due'] < $today ) {
				$errors[] = __( 'The due date is in the past.', 'semiauto-invoicing' );
			}

			$billing       = $form['billing'];
			$form['hints'] = array();
			if ( '' === $billing['company'] . $billing['last_name'] || '' === $billing['address_1'] || '' === $billing['city'] ) {
				$form['hints'][] = __( 'Name and address of the customer are not complete. A full invoice needs both.', 'semiauto-invoicing' );
			}
			if ( $form['no_tax'] ) {
				$form['hints'][] = __( 'Without tax, the invoice must say why, and with reverse charge it needs the tax number of your customer.', 'semiauto-invoicing' );
			}
			$form['errors'] = array_values( array_unique( $errors ) );
			/**
			 * Filters the checked form of a new invoice.
			 *
			 * @param array $form  Form. Texts in "errors" stop it.
			 * @param array $input Unslashed input.
			 */
			return (array) apply_filters( 'ogpsr_invoice_form', $form, $input );
		}

		/**
		 * Creates the order. The same form sent twice belongs to the same order.
		 *
		 * @param array $form Checked form without errors.
		 * @return int|WP_Error Order ID.
		 */
		public static function save( array $form ) {
			$lock  = 'invoice_' . $form['token'];
			$known = 'ogpsr_invoice_' . md5( $form['token'] );
			if ( ! OG_PSR_Sales_Document_Numbering::lock( $lock ) ) {
				return new WP_Error( 'ogpsr_busy', __( 'This invoice is being created at the moment. Please try again in a minute.', 'semiauto-invoicing' ) );
			}
			try {
				$order_id = (int) get_transient( $known );
				if ( $order_id > 0 && wc_get_order( $order_id ) ) {
					return $order_id;
				}
				$order = self::create_order( $form );
				set_transient( $known, $order->get_id(), DAY_IN_SECONDS );
				try {
					self::set_payment( $order, $form );
				} finally {
					OG_PSR_Invoice_Mails::release( $order );
				}
				return $order->get_id();
			} catch ( \Throwable $e ) {
				OG_PSR_Logger::error( 'Order for a new invoice not saved: ' . $e->getMessage() );
				/* translators: %s: reason */
				return new WP_Error( 'ogpsr_not_saved', sprintf( __( 'The order could not be saved: %s', 'semiauto-invoicing' ), $e->getMessage() ) );
			} finally {
				OG_PSR_Sales_Document_Numbering::unlock( $lock );
			}
		}

		/**
		 * Saves the order with customer, items and dates, still waiting for payment. All or nothing.
		 *
		 * @param array $form Form.
		 * @return WC_Order
		 * @throws RuntimeException When the saved total differs from the one the shop saw.
		 */
		private static function create_order( array $form ) {
			$shown = OG_PSR_Quote_Form::get_preview_order( $form );
			wc_transaction_query( 'start' );
			try {
				$order = new WC_Order();
				$order->set_created_via( self::ORIGIN );
				$order->set_currency( $shown->get_currency() );
				$order->set_prices_include_tax( $shown->get_prices_include_tax() );
				$order->set_customer_id( $shown->get_customer_id() );
				$order->set_address( $shown->get_address( 'billing' ), 'billing' );
				$order->set_address( $shown->get_address( 'shipping' ), 'shipping' );
				$order->set_customer_note( $form['note'] );
				$order->update_meta_data( 'is_vat_exempt', $form['no_tax'] ? 'yes' : 'no' );
				if ( '' !== $form['delivered'] ) {
					$order->update_meta_data( '_delivery_date', $form['delivered'] );
				}
				if ( '' !== $form['due'] && 'paid' !== $form['payment'] ) {
					$order->update_meta_data( '_ogpsr_due_date', $form['due'] );
				}
				OG_PSR_Invoice_Mails::mark( $order );
				foreach ( $shown->get_items( array( 'line_item', 'shipping' ) ) as $item ) {
					$copy = clone $item;
					$copy->set_id( 0 );
					$order->add_item( $copy );
				}
				/**
				 * Fires before the order of a new invoice is calculated and saved.
				 *
				 * @param WC_Order $order Order.
				 * @param array    $form  Form.
				 */
				do_action( 'ogpsr_invoice_fill', $order, $form );
				$order->calculate_totals();
				$order = wc_get_order( $order->get_id() );
				if ( abs( (float) $order->get_total() - (float) $shown->get_total() ) > 0.00001 ) {
					throw new RuntimeException( __( 'WooCommerce calculated another total than the one shown. Nothing was saved.', 'semiauto-invoicing' ) );
				}
				wc_transaction_query( 'commit' );
				return $order;
			} catch ( \Throwable $e ) {
				wc_transaction_query( 'rollback' );
				throw $e;
			}
		}

		/**
		 * Sets how the order is paid. WooCommerce handles stock and state as for every order.
		 *
		 * @param WC_Order $order Order.
		 * @param array    $form  Form.
		 */
		private static function set_payment( WC_Order $order, array $form ) {
			$note = __( 'Entered under Documents > New invoice.', 'semiauto-invoicing' );
			if ( 'online' === $form['payment'] ) {
				$order->add_order_note( $note, 0, true );
				return; // Stays "Pending payment": the customer can pay with the link of the order.
			}
			$gateways = WC()->payment_gateways()->payment_gateways();
			$method   = 'transfer' === $form['payment'] ? 'transfer' : $form['method'];
			$gateway  = array(
				'transfer' => 'bacs',
				'cheque'   => 'cheque',
			)[ $method ] ?? '';
			$order->set_payment_method( $gateway );
			$order->set_payment_method_title( 'transfer' === $method && isset( $gateways['bacs'] ) && '' !== (string) $gateways['bacs']->get_title() ? OG_PSR_Order_Source::to_text( $gateways['bacs']->get_title() ) : self::get_methods()[ $method ] );
			if ( 'transfer' === $form['payment'] ) {
				$order->update_status( 'on-hold', $note, true );
				return;
			}
			$today = wp_date( 'Y-m-d' );
			$order->set_date_paid( $form['paid_on'] === $today ? time() : date_create_immutable( $form['paid_on'] . ' 12:00', wp_timezone() )->getTimestamp() );
			$order->save();
			$order->add_order_note( $note, 0, true );
			$order->payment_complete();
		}

		/**
		 * Creates the invoice of an order, the one WooCommerce > Settings > SemiAuto Invoicing describes.
		 *
		 * @param WC_Order $order Order.
		 * @return string|WP_Error File.
		 */
		public static function make_invoice( WC_Order $order ) {
			if ( ! OG_PSR_PDF_Generator::is_format_enabled( 'a4' ) ) {
				return new WP_Error( 'ogpsr_a4_off', __( 'A4 invoices are switched off in the settings, so no invoice was made.', 'semiauto-invoicing' ) );
			}
			if ( ! OG_PSR_PDF_Generator::is_generation_allowed( $order, 'a4' ) ) {
				return new WP_Error( 'ogpsr_blocked', OG_PSR_PDF_Generator::get_generation_blocked_message() );
			}
			try {
				$file = (string) ( new OG_PSR_PDF_Generator() )->generate_a4( $order->get_id() );
			} catch ( \Throwable $e ) {
				OG_PSR_Logger::error( 'Invoice of a new order: ' . $e->getMessage(), $order->get_id() );
				$file = '';
			}
			return '' !== $file ? $file : new WP_Error( 'ogpsr_no_invoice', __( 'The order is saved, but its invoice was not made. Open the order to see why.', 'semiauto-invoicing' ) );
		}
	}
}
