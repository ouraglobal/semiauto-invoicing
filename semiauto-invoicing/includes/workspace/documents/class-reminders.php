<?php
/**
 * Payment reminders of an order.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Reminders' ) ) {
	/**
	 * What is overdue, which reminder comes next and sending it. At most three reminders per claim, and the next one only
	 * after the date to pay of the one before: Danish Interest Act, section 9 b; Belgian Code of economic law, Article
	 * XIX.2; Netherlands Civil Code, Article 6:96(6).
	 */
	class OG_PSR_Reminders {

		/**
		 * Reminders for one claim.
		 */
		const MAX = 3;

		/**
		 * What the customer owes and since when.
		 *
		 * @param WC_Order $order Order.
		 * @return array{key: string, invoice: bool, due: string, amount: float, link: string, reference: string, label: string}
		 */
		public static function get_claim( WC_Order $order ) {
			$open    = (float) ( new OG_PSR_Order_Source( $order ) )->get_payment()['open'];
			$invoice = '' !== (string) $order->get_meta( (string) OG_PSR_Document_Registry::get_meta_key( 'a4' ) );
			$claim   = array(
				'key'       => '',
				'invoice'   => $invoice,
				'due'       => $invoice ? self::get_due_day( $order ) : '',
				'amount'    => $open,
				'link'      => OG_PSR_Payment_Details::get_payment_url( $order, $open ),
				'reference' => (string) $order->get_order_number(),
				'label'     => '',
			);
			/**
			 * Filters what the customer owes, for orders that are paid in parts.
			 *
			 * @param array    $claim Key (another one starts again with the first reminder), invoice (whether the customer was
			 *                        told what to pay), due (Y-m-d), amount, link, reference and label.
			 * @param WC_Order $order Order.
			 */
			return (array) apply_filters( 'ogpsr_reminder_claim', $claim, $order ) + $claim;
		}

		/**
		 * Due date as the invoice states it. The same rule as the list of unpaid orders.
		 *
		 * @param WC_Order $order Order.
		 * @return string Y-m-d, '' when it states none.
		 */
		private static function get_due_day( WC_Order $order ) {
			$entered = trim( (string) $order->get_meta( '_ogpsr_due_date' ) );
			if ( '' !== $entered ) {
				$date = date_create_immutable( $entered );
				return $date ? $date->format( 'Y-m-d' ) : '';
			}
			$created = $order->get_date_created();
			if ( ! $created || ( 'yes' !== OG_PSR_Settings::get( 'ogpsr_a4_show_due_date', 'yes' ) && 'yes' !== OG_PSR_Settings::get( 'ogpsr_a4_show_payment_terms', 'yes' ) ) ) {
				return '';
			}
			$days = max( 0, (int) OG_PSR_Settings::get( 'ogpsr_a4_payment_terms', OG_PSR_Settings::get( 'ogpsr_payment_due_days', 30 ) ) );
			return self::add_days( $created->date( 'Y-m-d' ), $days );
		}

		/**
		 * A later day.
		 *
		 * @param string $day  Y-m-d.
		 * @param int    $days Days.
		 * @return string Y-m-d.
		 */
		public static function add_days( $day, $days ) {
			return ( new DateTimeImmutable( $day ) )->modify( '+' . (int) $days . ' days' )->format( 'Y-m-d' );
		}

		/**
		 * A day in the format of the shop.
		 *
		 * @param string $day Y-m-d.
		 * @return string
		 */
		public static function format_day( $day ) {
			$date = '' !== (string) $day ? date_create_immutable( $day . ' 12:00', wp_timezone() ) : false;
			return $date ? (string) wp_date( (string) get_option( 'date_format' ), $date->getTimestamp() ) : '';
		}

		/**
		 * Whether the customer got a reminder: by e-mail, or from the shop itself.
		 *
		 * @param OG_PSR_Sales_Document $document Reminder.
		 * @return bool
		 */
		public static function is_given( OG_PSR_Sales_Document $document ) {
			return array() !== array_intersect( array( 'sent', 'posted' ), array_column( $document->get_history(), 'event' ) );
		}

		/**
		 * Reminders the customer got for a claim, the first one first.
		 *
		 * @param int    $order_id Order ID.
		 * @param string $key      Claim.
		 * @return OG_PSR_Sales_Document[]
		 */
		public static function get_given( $order_id, $key ) {
			$found = OG_PSR_Sales_Document_Store::find(
				array(
					'type'     => OG_PSR_Type_Reminder::ID,
					'order_id' => (int) $order_id,
				)
			)['items'];
			return array_values(
				array_filter(
					array_reverse( $found ),
					static function ( $document ) use ( $key ) {
						return (string) ( $document->get_content()['claim'] ?? '' ) === (string) $key && self::is_given( $document );
					}
				)
			);
		}

		/**
		 * Last day to pay that a reminder names.
		 *
		 * @param OG_PSR_Sales_Document $document Reminder.
		 * @return string Y-m-d.
		 */
		public static function get_last_day( OG_PSR_Sales_Document $document ) {
			return (string) ( $document->get_content()['pay_by_day'] ?? '' );
		}

		/**
		 * What a reminder prints that is not part of the order's fingerprint.
		 *
		 * @param array $claim Claim.
		 * @return string
		 */
		public static function get_details_signature( array $claim ) {
			return md5( (string) wp_json_encode( array( OG_PSR_Payment_Details::get_bank_accounts(), $claim['key'], $claim['due'], round( (float) $claim['amount'], 4 ) ) ) );
		}

		/**
		 * Whether a payment provider already has a payment for the order, for example a card payment waiting for approval.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		public static function has_pending_payment( WC_Order $order ) {
			return '' !== (string) $order->get_transaction_id() && ! in_array( $order->get_payment_method(), array( '', 'bacs', 'cheque', 'cod' ), true ) && $order->has_status( array( 'on-hold', 'pending' ) ) && ! $order->get_date_paid();
		}

		/**
		 * Whether a reminder can be sent once more, because the customer has not found it: nothing changed and its time to
		 * pay still runs. It stays the same reminder.
		 *
		 * @param OG_PSR_Sales_Document $document Reminder.
		 * @return bool
		 */
		public static function can_repeat( OG_PSR_Sales_Document $document ) {
			$type   = OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Reminder::ID );
			$source = OG_PSR_Sales_Document_Type::get_source( $document->get_order_id() );
			if ( is_wp_error( $source ) || ! self::is_given( $document ) || OG_PSR_Sales_Document::STATUS_SENT !== $document->get_status() || self::get_last_day( $document ) < wp_date( 'Y-m-d' ) || $type->is_out_of_date( $document ) ) {
				return false;
			}
			$refusal = $type->get_refusal( $source );
			return $refusal && 'ogpsr_reminder_running' === $refusal->get_error_code() && ( $document->get_content()['details'] ?? '' ) === self::get_details_signature( self::get_claim( $source->get_order() ) );
		}

		/**
		 * Makes the next reminder and gives it to the customer. One request at a time per order, so two clicks or a click
		 * during the automatic task never send two.
		 *
		 * @param int    $order_id Order ID.
		 * @param string $how      "send" by e-mail, "posted" when the shop gives it to the customer itself, or "create".
		 * @param string $to       E-mail address.
		 * @return OG_PSR_Sales_Document|WP_Error
		 */
		public static function deliver( $order_id, $how, $to = '' ) {
			$lock = 'reminder_' . (int) $order_id;
			if ( ! OG_PSR_Sales_Document_Numbering::lock( $lock ) ) {
				return new WP_Error( 'ogpsr_busy', __( 'This document is being created at the moment. Please try again in a minute.', 'semiauto-invoicing' ) );
			}
			try {
				wp_cache_flush_runtime();
				$document = self::make( (int) $order_id );
				if ( is_wp_error( $document ) || 'create' === $how ) {
					return $document;
				}
				if ( 'posted' === $how ) {
					$text     = __( 'Given to the customer by the shop itself', 'semiauto-invoicing' );
					$document = OG_PSR_Sales_Document_Store::log( $document, 'posted', $text, OG_PSR_Sales_Document::STATUS_SENT );
					wc_get_order( $order_id )->add_order_note( $document->get_content()['title'] . ' ' . $document->get_number() . ': ' . $text . '.' );
					return $document;
				}
				return OG_PSR_Sales_Document_Mailer::send( $document, $to );
			} finally {
				OG_PSR_Sales_Document_Numbering::unlock( $lock );
			}
		}

		/**
		 * The reminder to be sent now. One made earlier but not sent is used only on the same day and unchanged, because it
		 * names the last day to pay.
		 *
		 * @param int $order_id Order ID.
		 * @return OG_PSR_Sales_Document|WP_Error
		 */
		private static function make( $order_id ) {
			$type   = OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Reminder::ID );
			$source = OG_PSR_Sales_Document_Type::get_source( $order_id );
			if ( is_wp_error( $source ) ) {
				return $source;
			}
			$refusal = $type->get_refusal( $source );
			if ( null !== $refusal ) {
				return $refusal;
			}
			$current = OG_PSR_Sales_Document_Store::get_current( $type->get_id(), $order_id );
			if ( ! $current || ( ! self::is_given( $current ) && ! self::is_stale( $current, $source->get_order() ) ) ) {
				return $type->create( $order_id );
			}
			// The order may be unchanged, but this is another reminder: the document type makes a new one only for another
			// fingerprint. The one before is kept, with its history.
			$record              = get_post_meta( $current->get_id(), OG_PSR_Sales_Document_Store::META, true );
			$signature           = $record['signature'];
			$record['signature'] = 'followed';
			update_post_meta( $current->get_id(), OG_PSR_Sales_Document_Store::META, wp_slash( $record ) );
			$document            = $type->create( $order_id );
			$record              = get_post_meta( $current->get_id(), OG_PSR_Sales_Document_Store::META, true );
			$record['signature'] = $signature;
			update_post_meta( $current->get_id(), OG_PSR_Sales_Document_Store::META, wp_slash( $record ) );
			return $document;
		}

		/**
		 * Whether a reminder that was not sent yet is out of date.
		 *
		 * @param OG_PSR_Sales_Document $document Reminder.
		 * @param WC_Order              $order    Order.
		 * @return bool
		 */
		private static function is_stale( OG_PSR_Sales_Document $document, WC_Order $order ) {
			$content = $document->get_content();
			return wp_date( 'Y-m-d', (int) ( $content['time'] ?? 0 ) ) !== wp_date( 'Y-m-d' ) || ( $content['details'] ?? '' ) !== self::get_details_signature( self::get_claim( $order ) );
		}
	}
}
