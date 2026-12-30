<?php
/**
 * Rules for the answers to a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Answers' ) ) {
	/**
	 * What the customer can do with a quote, and doing it. An answer counts only for the version that was on the page. Amounts
	 * and items are never changed here.
	 */
	class OG_PSR_Quote_Answers {

		const MAX_NAME = 100;
		const MAX_TEXT = 2000;

		/**
		 * Version the page shows: the current one, when the shop has sent it.
		 *
		 * @param WC_Order $order Order.
		 * @return OG_PSR_Sales_Document|null
		 */
		public static function get_document( WC_Order $order ) {
			$document = OG_PSR_Type_Quote::refresh( OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order->get_id() ) );
			return $document && OG_PSR_Sales_Document::STATUS_SENT === $document->get_status() ? $document : null;
		}

		/**
		 * Where the quote stands for the customer.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Version on the page.
		 * @return string open, accepted, ordered, declined, expired or preparing (the shop is changing it).
		 */
		public static function get_status( WC_Order $order, $document ) {
			$mark = OG_PSR_Quotes::get_mark( $order );
			if ( OG_PSR_Quotes::ORDERED === $mark ) {
				return 'ordered';
			}
			if ( OG_PSR_Quotes::DECLINED === $mark ) {
				return 'declined';
			}
			if ( ! $document || OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID )->is_out_of_date( $document ) ) {
				return 'preparing';
			}
			if ( null !== OG_PSR_Quote_Trail::get_acceptance( $order, $document->get_id() ) ) {
				return 'accepted';
			}
			return OG_PSR_Type_Quote::is_over( $order ) ? 'expired' : 'open';
		}

		/**
		 * Whether this customer may accept online.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		public static function may_accept( WC_Order $order ) {
			$who = OG_PSR_Quote_Link::get_setting( 'accept' );
			return 'all' === $who || ( 'business' === $who && OG_PSR_Quote_Legal::is_business( $order ) );
		}

		/**
		 * The customer accepts the version on the page.
		 *
		 * @param int    $order_id    Order ID.
		 * @param int    $document_id Version that was on the page.
		 * @param string $name        Name.
		 * @param string $terms_mark  Mark of the terms the customer accepted, '' without a tick.
		 * @param bool   $is_early    Whether the customer asks to begin before the withdrawal period ends.
		 * @return true|WP_Error
		 */
		public static function accept( $order_id, $document_id, $name, $terms_mark, $is_early = false ) {
			$name = self::clean( $name, self::MAX_NAME );
			if ( '' === $name ) {
				return new WP_Error( 'ogpsr_no_name', __( 'Please enter your name.', 'semiauto-invoicing' ) );
			}
			$terms = OG_PSR_Quote_Legal::get_terms();
			if ( $terms && '' === $terms_mark ) {
				return new WP_Error( 'ogpsr_no_terms', __( 'Please read and accept the terms and conditions.', 'semiauto-invoicing' ) );
			}
			if ( $terms && ! hash_equals( $terms['mark'], $terms_mark ) ) {
				return new WP_Error( 'ogpsr_new_terms', __( 'The shop has changed its terms in the meantime. Nothing was sent. Please read and accept the present terms.', 'semiauto-invoicing' ) );
			}
			$result = self::with_lock(
				$order_id,
				static function ( WC_Order $order ) use ( $document_id, $name, $terms, $is_early ) {
					$document = self::get_document( $order );
					$status   = self::get_status( $order, $document );
					if ( ( 'accepted' === $status || 'ordered' === $status ) && null !== OG_PSR_Quote_Trail::get_acceptance( $order, $document_id ) ) {
						return null; // A second click. The first one counts.
					}
					$problem = self::get_problem( $status, $document, $document_id );
					if ( $problem || ! self::may_accept( $order ) ) {
						return $problem ? $problem : new WP_Error( 'ogpsr_not_online', __( 'This quote cannot be accepted online. Please contact the shop.', 'semiauto-invoicing' ) );
					}
					OG_PSR_Quote_Trail::add( $order, OG_PSR_Quote_Trail::ACCEPTED, $name, $is_early ? OG_PSR_Quote_Legal::get_early_request( $order ) : '', $document, $terms ? trim( $terms['text'] . "\n" . $terms['link'] ) : '' );
					/* translators: %s: document number */
					$order->add_order_note( sprintf( __( 'Quote %s was accepted online by the customer.', 'semiauto-invoicing' ), $document->get_number() ) );
					OG_PSR_Sales_Document_Store::log( $document, 'online', __( 'Accepted online by the customer.', 'semiauto-invoicing' ) );
					/**
					 * Fires after a customer accepted a quote online, with the lock of the quote.
					 *
					 * @param WC_Order              $order    Order.
					 * @param OG_PSR_Sales_Document $document Accepted version.
					 */
					do_action( 'ogpsr_quote_accepted_online', $order, $document );
					return $document;
				}
			);
			if ( $result instanceof OG_PSR_Sales_Document ) {
				OG_PSR_Quote_Online_Mails::send_accepted( wc_get_order( $order_id ), $result );
			}
			return is_wp_error( $result ) ? $result : true;
		}

		/**
		 * The customer declines the version on the page.
		 *
		 * @param int    $order_id    Order ID.
		 * @param int    $document_id Version that was on the page.
		 * @param string $text        Reason, optional.
		 * @return true|WP_Error
		 */
		public static function decline( $order_id, $document_id, $text ) {
			$text   = self::clean( $text, self::MAX_TEXT, true );
			$result = self::with_lock(
				$order_id,
				static function ( WC_Order $order ) use ( $document_id, $text ) {
					$document = self::get_document( $order );
					$status   = self::get_status( $order, $document );
					if ( 'declined' === $status ) {
						return null;
					}
					$problem = self::get_problem( $status, $document, $document_id );
					if ( $problem ) {
						return $problem;
					}
					OG_PSR_Quote_Trail::add( $order, OG_PSR_Quote_Trail::DECLINED, '', $text, $document );
					$declined = OG_PSR_Quotes::set_declined( $order, true );
					return is_wp_error( $declined ) ? $declined : $document;
				}
			);
			if ( $result instanceof OG_PSR_Sales_Document ) {
				OG_PSR_Quote_Online_Mails::send_to_shop( wc_get_order( $order_id ) );
			}
			return is_wp_error( $result ) ? $result : true;
		}

		/**
		 * How and when the customer accepted, without the name.
		 *
		 * @param WC_Order $order Order.
		 * @return string '' without an acceptance.
		 */
		public static function get_proof( WC_Order $order ) {
			$entry = OG_PSR_Quote_Trail::get_acceptance( $order );
			/* translators: 1: number of the quote, 2: date and time */
			return $entry ? sprintf( __( 'online, quote %1$s, %2$s', 'semiauto-invoicing' ), $entry['number'], OG_PSR_Quote_Trail::get_when( $entry ) ) : '';
		}

		/**
		 * Why a version cannot be accepted or declined.
		 *
		 * @param string                     $status      Status.
		 * @param OG_PSR_Sales_Document|null $document    Current version.
		 * @param int                        $document_id Version that was on the page.
		 * @return WP_Error|null
		 */
		private static function get_problem( $status, $document, $document_id ) {
			if ( 'open' === $status && $document->get_id() === (int) $document_id ) {
				return null;
			}
			if ( 'open' === $status || 'preparing' === $status ) {
				return new WP_Error( 'ogpsr_changed', __( 'The shop has changed this quote in the meantime. Nothing was sent. Please read the present version.', 'semiauto-invoicing' ) );
			}
			return new WP_Error( 'ogpsr_closed', __( 'This quote is no longer open. Nothing was sent.', 'semiauto-invoicing' ) );
		}

		/**
		 * Runs a change of a quote alone, with the present data of the order.
		 *
		 * @param int      $order_id Order ID.
		 * @param callable $task     Task, gets the order.
		 * @return mixed|WP_Error
		 */
		public static function with_lock( $order_id, callable $task ) {
			$lock = 'quote_answer_' . (int) $order_id;
			if ( ! OG_PSR_Sales_Document_Numbering::lock( $lock ) ) {
				return new WP_Error( 'ogpsr_busy', __( 'Please try again in a minute.', 'semiauto-invoicing' ) );
			}
			try {
				wp_cache_flush_runtime();
				$order = wc_get_order( $order_id );
				if ( ! $order instanceof WC_Order || '' === OG_PSR_Quotes::get_mark( $order ) ) {
					return new WP_Error( 'ogpsr_no_quote', __( 'This quote does not exist.', 'semiauto-invoicing' ) );
				}
				$order->read_meta_data( true );
				return $task( $order );
			} finally {
				OG_PSR_Sales_Document_Numbering::unlock( $lock );
			}
		}

		/**
		 * Cleans a text.
		 *
		 * @param string $text     Text without slashes.
		 * @param int    $length   Longest length.
		 * @param bool   $is_multi Whether it may have several lines.
		 * @return string
		 */
		public static function clean( $text, $length, $is_multi = false ) {
			$text = $is_multi ? sanitize_textarea_field( (string) $text ) : sanitize_text_field( (string) $text );
			return trim( mb_substr( str_replace( "\r\n", "\n", $text ), 0, $length ) );
		}
	}
}
