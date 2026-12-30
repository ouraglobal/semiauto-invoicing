<?php
/**
 * E-mails about the answers to a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Online_Mails' ) ) {
	/**
	 * Registers two e-mails under WooCommerce > Settings > Emails and sends them. One that fails leaves a note on the order.
	 */
	class OG_PSR_Quote_Online_Mails {

		/**
		 * Registers the hook.
		 */
		public static function init() {
			add_filter( 'woocommerce_email_classes', array( __CLASS__, 'add_emails' ) );
		}

		/**
		 * Adds the e-mails.
		 *
		 * @param WC_Email[] $emails E-mails.
		 * @return WC_Email[]
		 */
		public static function add_emails( $emails ) {
			require_once __DIR__ . '/class-email-quote-online.php';
			foreach ( array( 'message', 'accepted' ) as $kind ) {
				$emails[ 'OG_PSR_Email_Quote_' . $kind ] = new OG_PSR_Email_Quote_Online( $kind );
			}
			return $emails;
		}

		/**
		 * Confirms an acceptance to the customer and tells the shop.
		 *
		 * @param WC_Order              $order    Order.
		 * @param OG_PSR_Sales_Document $document Accepted version.
		 */
		public static function send_accepted( $order, OG_PSR_Sales_Document $document ) {
			if ( ! self::send( 'accepted', $order, $document ) ) {
				$order->add_order_note( __( 'Quote: the confirmation of the acceptance could not be sent to the customer by e-mail. Please confirm it yourself.', 'semiauto-invoicing' ) );
			}
			self::send_to_shop( $order );
		}

		/**
		 * Sends the latest message or answer of the customer to the shop.
		 *
		 * @param WC_Order $order Order.
		 */
		public static function send_to_shop( $order ) {
			if ( ! self::send( 'message', $order, OG_PSR_Quote_Answers::get_document( $order ) ) ) {
				$order->add_order_note( __( 'Quote: the customer answered online, but the e-mail to the shop could not be sent.', 'semiauto-invoicing' ) );
			}
		}

		/**
		 * Sends one of the e-mails.
		 *
		 * @param string                     $kind     Kind.
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Version of the quote.
		 * @param string                     $text     Text.
		 * @return bool
		 */
		public static function send( $kind, $order, $document, $text = '' ) {
			$email = WC()->mailer()->get_emails()[ 'OG_PSR_Email_Quote_' . $kind ] ?? null;
			try {
				return $email && $email->trigger( $order, $document, $text );
			} catch ( \Throwable $e ) {
				OG_PSR_Logger::error( 'E-mail about a quote failed: ' . $e->getMessage(), $order->get_id() );
				return false;
			}
		}
	}
}
