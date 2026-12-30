<?php
/**
 * Requests of the form for a new invoice.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Invoice_Requests' ) ) {
	/**
	 * Calculates while the shop types, creates the order and its invoice, and sends the invoice.
	 */
	class OG_PSR_Invoice_Requests {

		/**
		 * Hooks.
		 */
		public static function init() {
			// The form uses the script of the quotes, which asks for this address. Before the answer for quotes (priority 10).
			add_action( 'wp_ajax_ogpsr_quote_preview', array( __CLASS__, 'calculate' ), 5 );
			add_action( 'admin_post_ogpsr_invoice_save', array( __CLASS__, 'save' ) );
			add_action( 'admin_post_ogpsr_invoice_send', array( __CLASS__, 'send' ) );
		}

		/**
		 * Answers with the total. Nothing is saved.
		 */
		public static function calculate() {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only tells both forms apart; verified next.
			if ( ! isset( $_POST['kind'] ) || 'invoice' !== $_POST['kind'] ) {
				return;
			}
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) || ! check_ajax_referer( OG_PSR_Quote_Requests::NONCE, '_wpnonce', false ) ) {
				wp_send_json_error( __( 'This page is no longer valid. Save your text, reload the page and try again.', 'semiauto-invoicing' ), 403 );
			}
			$form = OG_PSR_Invoice_Form::clean( self::get_input() );
			$out  = array(
				'errors' => array_merge( $form['errors'], $form['hints'] ),
				'total'  => '',
				'rows'   => array(),
				'pdf'    => '',
			);
			try {
				$order = OG_PSR_Quote_Form::get_preview_order( $form );
				if ( $order->get_items() ) {
					$source       = new OG_PSR_Order_Source( $order );
					$out['total'] = $source->format( (float) $order->get_total() );
					$out['rows']  = $source->get_rows();
				}
			} catch ( \Throwable $e ) {
				$out['errors'][] = $e->getMessage();
			}
			wp_send_json_success( $out );
		}

		/**
		 * Creates the order, then the invoice, then sends it, as far as the shop chose.
		 */
		public static function save() {
			self::verify( OG_PSR_Quote_Requests::NONCE );
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
			$send   = isset( $_POST['send'] );
			$create = $send || isset( $_POST['create'] );
			$only   = isset( $_POST['order_only'] );
			// phpcs:enable
			$form = OG_PSR_Invoice_Form::clean( self::get_input() );
			if ( ! $create && ! $only ) {
				$form['errors'][] = __( 'Nothing was created. Choose one of the buttons next to the total.', 'semiauto-invoicing' );
			}
			if ( $send && '' === $form['billing']['email'] ) {
				$form['errors'][] = __( 'Enter the e-mail address of the customer, or choose "Create only".', 'semiauto-invoicing' );
			}
			$order_id = $form['errors'] ? new WP_Error( 'ogpsr_input', implode( ' ', $form['errors'] ) ) : OG_PSR_Invoice_Form::save( $form );
			if ( is_wp_error( $order_id ) ) {
				// What was typed is shown again, so nothing is lost.
				set_transient( self::get_input_key(), $form, 15 * MINUTE_IN_SECONDS );
				self::finish( OG_PSR_Invoice_Editor::get_url( 0, array( 'again' => '1' ) ), 'error', $order_id->get_error_message() );
			}
			$order = wc_get_order( $order_id );
			$url   = OG_PSR_Invoice_Editor::get_url( $order_id );
			if ( $only ) {
				$text = '' === OG_PSR_Section_Overview::get_file( $order, 'a4' )
					/* translators: %s: order number */
					? __( 'Order #%s is saved. It has no invoice yet.', 'semiauto-invoicing' )
					/* translators: %s: order number */
					: __( 'Order #%s is saved. Your settings create invoices automatically, so it already has one.', 'semiauto-invoicing' );
				self::finish( $url, 'success', sprintf( $text, $order->get_order_number() ) );
			}
			$file = OG_PSR_Invoice_Form::make_invoice( $order );
			if ( is_wp_error( $file ) ) {
				self::finish( $url, 'error', $file->get_error_message() );
			}
			if ( ! $send ) {
				/* translators: %s: order number */
				self::finish( $url, 'success', sprintf( __( 'Order #%s and its invoice are ready. The invoice was not sent.', 'semiauto-invoicing' ), $order->get_order_number() ) );
			}
			self::send_invoice( $order, $file );
		}

		/**
		 * Creates the invoice when it is missing, and sends it to the customer of the order.
		 */
		public static function send() {
			$order_id = isset( $_POST['order'] ) && is_scalar( $_POST['order'] ) ? absint( wp_unslash( $_POST['order'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Part of the security code, which is verified next.
			self::verify( 'ogpsr_invoice_send_' . $order_id );
			$order = $order_id > 0 ? wc_get_order( $order_id ) : false;
			if ( ! $order instanceof WC_Order || OG_PSR_Invoice_Form::ORIGIN !== $order->get_created_via() ) {
				self::finish( OG_PSR_Invoice_Editor::get_url(), 'error', __( 'This order does not exist any more.', 'semiauto-invoicing' ) );
			}
			$file = OG_PSR_Invoice_Form::make_invoice( $order );
			if ( is_wp_error( $file ) ) {
				self::finish( OG_PSR_Invoice_Editor::get_url( $order_id ), 'error', $file->get_error_message() );
			}
			if ( isset( $_POST['create'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
				self::finish( OG_PSR_Invoice_Editor::get_url( $order_id ), 'success', __( 'The invoice is ready. It was not sent.', 'semiauto-invoicing' ) );
			}
			self::send_invoice( $order, $file );
		}

		/**
		 * What was typed before an error.
		 *
		 * @return array|null
		 */
		public static function take_input() {
			$form = get_transient( self::get_input_key() );
			delete_transient( self::get_input_key() );
			return is_array( $form ) && isset( $form['lines'], $form['billing'], $form['payment'] ) ? $form : null;
		}

		/**
		 * Sends the invoice with the e-mail the order box uses.
		 *
		 * @param WC_Order $order Order.
		 * @param string   $file  File.
		 */
		private static function send_invoice( WC_Order $order, $file ) {
			$url = OG_PSR_Invoice_Editor::get_url( $order->get_id() );
			if ( ! OG_PSR_Settings_Helpers::send_to_customer_email( $order->get_id(), $file, 'a4' ) ) {
				self::finish( $url, 'error', __( 'The invoice is ready, but the e-mail was not sent. Check the address in the order and WooCommerce > Settings > Emails.', 'semiauto-invoicing' ) );
			}
			/* translators: %s: e-mail address */
			$order->add_order_note( sprintf( __( 'Invoice sent to %s.', 'semiauto-invoicing' ), $order->get_billing_email() ), 0, true );
			/* translators: 1: order number, 2: e-mail address */
			self::finish( $url, 'success', sprintf( __( 'The invoice of order #%1$s was sent to %2$s.', 'semiauto-invoicing' ), $order->get_order_number(), $order->get_billing_email() ) );
		}

		/**
		 * Input of the form.
		 *
		 * @return array
		 */
		private static function get_input() {
			return wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified by the caller, cleaned field by field in OG_PSR_Invoice_Form::clean().
		}

		/**
		 * Stops a request without permission or security code.
		 *
		 * @param string $action Action of the security code.
		 */
		private static function verify( $action ) {
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'semiauto-invoicing' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( $action );
		}

		/**
		 * Returns to a page with a message.
		 *
		 * @param string $url  Page.
		 * @param string $tone success or error.
		 * @param string $text Message.
		 */
		private static function finish( $url, $tone, $text ) {
			set_transient(
				'ogpsr_sales_message_' . get_current_user_id(),
				array(
					'tone' => $tone,
					'text' => $text,
				),
				5 * MINUTE_IN_SECONDS
			);
			wp_safe_redirect( $url );
			exit;
		}

		/**
		 * Where the input is kept after an error.
		 *
		 * @return string
		 */
		private static function get_input_key() {
			return 'ogpsr_invoice_input_' . get_current_user_id();
		}
	}
}
