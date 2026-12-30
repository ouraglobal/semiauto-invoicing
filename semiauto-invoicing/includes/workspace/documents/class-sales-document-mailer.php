<?php
/**
 * Sends sales documents by e-mail.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document_Mailer' ) ) {
	/**
	 * Uses the e-mails of WooCommerce, so the shop changes their texts where it changes all others.
	 */
	class OG_PSR_Sales_Document_Mailer {

		/**
		 * Reason WordPress gave when an e-mail failed.
		 *
		 * @var string
		 */
		private static $reason = '';

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_filter( 'woocommerce_email_classes', array( __CLASS__, 'add_emails' ) );
		}

		/**
		 * Adds the e-mails to WooCommerce > Settings > E-mails.
		 *
		 * @param WC_Email[] $emails E-mails.
		 * @return WC_Email[]
		 */
		public static function add_emails( $emails ) {
			require_once OG_PSR_PATH . 'includes/workspace/emails/class-email-receipt.php';
			$emails['OG_PSR_Email_Receipt'] = new OG_PSR_Email_Receipt();
			return $emails;
		}

		/**
		 * Sends a document.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @param string                $to       E-mail address.
		 * @return OG_PSR_Sales_Document|WP_Error
		 */
		public static function send( OG_PSR_Sales_Document $document, $to ) {
			$type = OG_PSR_Sales_Document_Registry::get( $document->get_type() );
			$to   = sanitize_email( $to );
			if ( ! $type || ! is_email( $to ) ) {
				return new WP_Error( 'ogpsr_no_address', __( 'Enter a valid e-mail address.', 'semiauto-invoicing' ) );
			}
			if ( OG_PSR_Sales_Document::STATUS_REPLACED === $document->get_status() || $type->is_out_of_date( $document ) ) {
				return new WP_Error( 'ogpsr_out_of_date', __( 'This document no longer matches the order. Send the new version instead.', 'semiauto-invoicing' ) );
			}
			$email = self::get_email( $type->get_email_id() );
			if ( ! $email || ! $email->is_enabled() ) {
				/* translators: %s: name of the e-mail */
				return new WP_Error( 'ogpsr_email_off', sprintf( __( 'The e-mail "%s" is switched off. Switch it on under WooCommerce > Settings > Emails.', 'semiauto-invoicing' ), $email ? $email->get_title() : $type->get_label() ) );
			}
			$path = OG_PSR_Sales_Document_Files::restore( $document );
			if ( is_wp_error( $path ) ) {
				return self::fail( $type, $document, $path->get_error_message() );
			}
			self::$reason = '';
			add_action( 'wp_mail_failed', array( __CLASS__, 'note_reason' ) );
			$sent = $email->trigger( $document, $to, $path );
			remove_action( 'wp_mail_failed', array( __CLASS__, 'note_reason' ) );
			if ( ! $sent ) {
				return self::fail( $type, $document, '' !== self::$reason ? self::$reason : __( 'The server did not accept the e-mail.', 'semiauto-invoicing' ) );
			}
			$document = OG_PSR_Sales_Document_Store::log( $document, 'sent', $to, OG_PSR_Sales_Document::STATUS_SENT );
			$order    = wc_get_order( $document->get_order_id() );
			if ( $order instanceof WC_Order ) {
				/* translators: 1: document name, 2: document number, 3: e-mail address */
				$order->add_order_note( sprintf( __( '%1$s %2$s sent to %3$s.', 'semiauto-invoicing' ), $type->get_label(), $document->get_number(), $to ) );
			}
			OG_PSR_PDF_Generator::report_success( $document->get_order_id(), $type->get_problem_format() );
			return $document;
		}

		/**
		 * Keeps the reason of a failed e-mail.
		 *
		 * @param WP_Error $error Error.
		 */
		public static function note_reason( $error ) {
			self::$reason = is_wp_error( $error ) ? $error->get_error_message() : '';
		}

		/**
		 * E-mail of WooCommerce by its ID.
		 *
		 * @param string $id E-mail ID.
		 * @return WC_Email|null
		 */
		private static function get_email( $id ) {
			foreach ( WC()->mailer()->get_emails() as $email ) {
				if ( $email->id === $id ) {
					return $email;
				}
			}
			return null;
		}

		/**
		 * Records a failed e-mail and reports it to the shop.
		 *
		 * @param OG_PSR_Sales_Document_Type $type     Type.
		 * @param OG_PSR_Sales_Document      $document Document.
		 * @param string                     $reason   Reason.
		 * @return WP_Error
		 */
		private static function fail( OG_PSR_Sales_Document_Type $type, OG_PSR_Sales_Document $document, $reason ) {
			/* translators: 1: document number, 2: reason */
			$message = sprintf( __( '%1$s was not sent: %2$s', 'semiauto-invoicing' ), $document->get_number(), $reason );
			OG_PSR_Sales_Document_Store::log( $document, 'failed', $reason );
			OG_PSR_Logger::error( $message, $document->get_order_id() );
			OG_PSR_PDF_Generator::report_failure( $document->get_order_id(), $type->get_problem_format(), $message );
			return new WP_Error( 'ogpsr_not_sent', $message );
		}
	}
}
