<?php
/**
 * Forms of the quotes.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Requests' ) ) {
	/**
	 * Live preview, saving, sending, turning into an order and declining. Every request is checked for its permission and
	 * its security code.
	 */
	class OG_PSR_Quote_Requests {

		const NONCE = 'ogpsr_quote_editor';

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'wp_ajax_ogpsr_quote_preview', array( __CLASS__, 'preview' ) );
			add_action( 'wp_ajax_ogpsr_quote_product', array( __CLASS__, 'describe_product' ) );
			add_action( 'admin_post_ogpsr_quote_save', array( __CLASS__, 'save' ) );
			add_action( 'admin_post_ogpsr_quote_answer', array( __CLASS__, 'answer' ) );
			// Before the handlers all documents share (priority 10).
			add_action( 'admin_post_ogpsr_sales_create', array( __CLASS__, 'before_create' ), 4 );
			add_action( 'admin_post_ogpsr_sales_send', array( __CLASS__, 'before_send' ), 4 );
			add_action( 'admin_post_ogpsr_sales_settings', array( __CLASS__, 'save_settings' ), 4 );
			add_action( 'admin_init', array( __CLASS__, 'open_own_page' ) );
		}

		/**
		 * PDF and totals of what is in the form right now. Nothing is saved.
		 */
		public static function preview() {
			self::verify_ajax();
			$form = OG_PSR_Quote_Form::clean( self::get_input() );
			$out  = array(
				'errors' => $form['errors'],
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
					$pdf          = OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID )->preview_order( $order );
					if ( is_wp_error( $pdf ) ) {
						$out['errors'][] = $pdf->get_error_message();
					} else {
						$out['pdf'] = base64_encode( $pdf ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- A PDF inside JSON.
					}
				}
			} catch ( \Throwable $e ) {
				$out['errors'][] = $e->getMessage();
			}
			wp_send_json_success( $out );
		}

		/**
		 * Name, price and stock of a product that is added.
		 */
		public static function describe_product() {
			self::verify_ajax();
			$product = isset( $_POST['product'] ) && is_scalar( $_POST['product'] ) ? wc_get_product( absint( wp_unslash( $_POST['product'] ) ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
			if ( ! $product ) {
				wp_send_json_error( __( 'This product does not exist.', 'semiauto-invoicing' ) );
			}
			if ( $product->is_type( array( 'variable', 'grouped' ) ) ) {
				wp_send_json_error( __( 'Please choose one of its variations.', 'semiauto-invoicing' ) );
			}
			wp_send_json_success( OG_PSR_Quote_Form::describe( $product ) );
		}

		/**
		 * Saves the form as a draft, or creates the quote and sends it when the shop chose so.
		 */
		public static function save() {
			self::verify( self::NONCE );
			$form   = OG_PSR_Quote_Form::clean( self::get_input() );
			$create = isset( $_POST['create'] ) || isset( $_POST['send'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
			$send   = isset( $_POST['send'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
			if ( $send && '' === $form['billing']['email'] ) {
				$form['errors'][] = __( 'Enter the e-mail address of the customer, or choose "Create only".', 'semiauto-invoicing' );
			}
			$order_id = $form['errors'] ? new WP_Error( 'ogpsr_input', implode( ' ', $form['errors'] ) ) : OG_PSR_Quote_Form::save( $form );
			if ( is_wp_error( $order_id ) ) {
				// What was typed is shown again, so nothing is lost.
				set_transient( self::get_input_key(), $form, 15 * MINUTE_IN_SECONDS );
				self::finish( self::get_editor_url( $form['order'], array( 'again' => '1' ) ), 'error', $order_id->get_error_message() );
			}
			if ( ! $create ) {
				self::finish( self::get_editor_url( $order_id ), 'success', __( 'The draft is saved. The customer has not received anything.', 'semiauto-invoicing' ) );
			}
			$type = OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID );
			OG_PSR_Type_Quote::refresh( OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order_id ) );
			$document = $type->create( $order_id );
			if ( is_wp_error( $document ) ) {
				/* translators: %s: reason */
				self::finish( self::get_editor_url( $order_id ), 'error', sprintf( __( 'Saved as a draft. The quote was not created: %s', 'semiauto-invoicing' ), $document->get_error_message() ) );
			}
			$url = OG_PSR_Section_Quotes::get_quote_url( $order_id );
			if ( ! $send ) {
				/* translators: 1: document name, 2: document number */
				self::finish( $url, 'success', sprintf( __( '%1$s %2$s is ready. It has not been sent yet.', 'semiauto-invoicing' ), $type->get_label(), $document->get_number() ) );
			}
			$sent = OG_PSR_Sales_Document_Mailer::send( $document, $form['billing']['email'] );
			if ( is_wp_error( $sent ) ) {
				self::finish( $url, 'error', $sent->get_error_message() );
			}
			/* translators: 1: document number, 2: e-mail address */
			self::finish( $url, 'success', sprintf( __( '%1$s was sent to %2$s.', 'semiauto-invoicing' ), $sent->get_number(), $form['billing']['email'] ) );
		}

		/**
		 * The customer's answer: order, declined, or open again.
		 */
		public static function answer() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- The ID is part of the security code, which is verified next.
			$order_id = isset( $_POST['order'] ) && is_scalar( $_POST['order'] ) ? absint( wp_unslash( $_POST['order'] ) ) : 0;
			self::verify( 'ogpsr_quote_answer_' . $order_id );
			$answer = isset( $_POST['answer'] ) && is_string( $_POST['answer'] ) ? sanitize_key( wp_unslash( $_POST['answer'] ) ) : '';
			$proof  = isset( $_POST['proof'] ) && is_string( $_POST['proof'] ) ? sanitize_text_field( wp_unslash( $_POST['proof'] ) ) : '';
			// phpcs:enable
			$order = $order_id > 0 ? wc_get_order( $order_id ) : false;
			$url   = OG_PSR_Section_Quotes::get_quote_url( $order_id );
			if ( ! $order instanceof WC_Order || ! in_array( $answer, array( 'order', 'decline', 'reopen', 'delete' ), true ) ) {
				self::finish( OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID ), 'error', __( 'This quote does not exist.', 'semiauto-invoicing' ) );
			}
			if ( 'delete' === $answer ) {
				if ( ! OG_PSR_Quotes::is_quote( $order ) || OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order_id ) ) {
					self::finish( $url, 'error', __( 'Only a draft can be deleted. Mark a quote as declined instead.', 'semiauto-invoicing' ) );
				}
				$order->delete( false );
				self::finish( OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID ), 'success', __( 'The draft is in the trash of your WooCommerce orders.', 'semiauto-invoicing' ) );
			}
			$result = 'order' === $answer ? OG_PSR_Quotes::turn_into_order( $order, $proof ) : OG_PSR_Quotes::set_declined( $order, 'decline' === $answer );
			if ( is_wp_error( $result ) ) {
				self::finish( $url, 'error', $result->get_error_message() );
			}
			$texts = array(
				/* translators: %s: order number */
				'order'   => sprintf( __( 'The quote is now order #%s. The customer can pay it.', 'semiauto-invoicing' ), $order->get_order_number() ),
				'decline' => __( 'The quote is marked as declined.', 'semiauto-invoicing' ),
				'reopen'  => __( 'The quote is open again.', 'semiauto-invoicing' ),
			);
			self::finish( $url, 'success', $texts[ $answer ] );
		}

		/**
		 * Compares the date and text of a quote before a new version is made from its page.
		 */
		public static function before_create() {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified by the handler; this only compares what is saved.
			$order_id = isset( $_POST['order'] ) && is_scalar( $_POST['order'] ) ? absint( wp_unslash( $_POST['order'] ) ) : 0;
			$is_quote = isset( $_POST['type'] ) && OG_PSR_Type_Quote::ID === $_POST['type'];
			// phpcs:enable
			if ( $is_quote && $order_id > 0 && current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				OG_PSR_Type_Quote::refresh( OG_PSR_Sales_Document_Store::get_current( OG_PSR_Type_Quote::ID, $order_id ) );
			}
		}

		/**
		 * Stops sending a quote that is no longer open, and compares its date and text with what was entered since.
		 */
		public static function before_send() {
			$id       = isset( $_POST['document'] ) && is_scalar( $_POST['document'] ) ? absint( wp_unslash( $_POST['document'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified below and by the handler.
			$document = $id > 0 ? OG_PSR_Sales_Document_Store::get( $id ) : null;
			if ( ! $document || OG_PSR_Type_Quote::ID !== $document->get_type() ) {
				return;
			}
			self::verify( 'ogpsr_sales_send_' . $id );
			OG_PSR_Type_Quote::refresh( $document );
			$source  = OG_PSR_Sales_Document_Type::get_source( $document->get_order_id() );
			$refusal = is_wp_error( $source ) ? $source : OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID )->get_refusal( $source );
			if ( $refusal ) {
				self::finish( OG_PSR_Section_Quotes::get_quote_url( $document->get_order_id() ), 'error', $refusal->get_error_message() );
			}
		}

		/**
		 * Saves the settings of the quotes and returns to their own tab.
		 */
		public static function save_settings() {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only chooses the type.
			if ( ! isset( $_POST['type'] ) || OG_PSR_Type_Quote::ID !== $_POST['type'] ) {
				return;
			}
			self::verify( 'ogpsr_sales_settings_' . OG_PSR_Type_Quote::ID );
			OG_PSR_Workspace_Settings::save( OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Quote::ID ), wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified above; WooCommerce sanitizes each field by its type.
			self::finish( OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, 'settings' ), 'success', __( 'Your settings are saved.', 'semiauto-invoicing' ) );
		}

		/**
		 * Addresses of the shared pages of all documents lead to the quotes when they are about one.
		 */
		public static function open_own_page() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses what is shown.
			$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			$type = isset( $_GET['type'] ) && is_string( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
			// phpcs:enable
			if ( OG_PSR_Workspace_Menu::get_slug( OG_PSR_Section_Payments::ID ) !== $page || ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			$order    = OG_PSR_Sales_Document_Page::get_query_id( 'order' );
			$document = OG_PSR_Sales_Document_Store::get( OG_PSR_Sales_Document_Page::get_query_id( 'document' ) );
			$url      = '';
			if ( $document && OG_PSR_Type_Quote::ID === $document->get_type() ) {
				$url = OG_PSR_Section_Quotes::get_quote_url( $document->get_order_id(), $document->get_id() );
			} elseif ( $order > 0 && OG_PSR_Quotes::is_quote( $order ) ) {
				$url = OG_PSR_Section_Quotes::get_quote_url( $order );
			} elseif ( OG_PSR_Type_Quote::ID === $type ) {
				$url = self::get_editor_url();
			}
			if ( '' !== $url ) {
				wp_safe_redirect( $url );
				exit;
			}
		}

		/**
		 * Address of the form.
		 *
		 * @param int   $order_id Order ID of a saved quote, 0 for a new one.
		 * @param array $args     Further arguments.
		 * @return string
		 */
		public static function get_editor_url( $order_id = 0, array $args = array() ) {
			return OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, 'edit', ( $order_id > 0 ? array( 'order' => (int) $order_id ) : array() ) + $args );
		}

		/**
		 * What was typed before an error, once.
		 *
		 * @return array|null
		 */
		public static function take_input() {
			$form = get_transient( self::get_input_key() );
			delete_transient( self::get_input_key() );
			return is_array( $form ) && isset( $form['lines'], $form['billing'] ) ? $form : null;
		}

		/**
		 * Input of the form.
		 *
		 * @return array
		 */
		private static function get_input() {
			return wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified by the caller, cleaned field by field in OG_PSR_Quote_Form::clean().
		}

		/**
		 * Permission and security code of a form.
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
		 * Permission and security code of a request in the background.
		 */
		private static function verify_ajax() {
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) || ! check_ajax_referer( self::NONCE, '_wpnonce', false ) ) {
				wp_send_json_error( __( 'This page is no longer valid. Save your text, reload the page and try again.', 'semiauto-invoicing' ), 403 );
			}
		}

		/**
		 * Leads to a page with a message (shown by OG_PSR_Workspace_Requests::render_message()).
		 *
		 * @param string $url  Address.
		 * @param string $tone success or error.
		 * @param string $text Text.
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
		 * Key of the kept input.
		 *
		 * @return string
		 */
		private static function get_input_key() {
			return 'ogpsr_quote_input_' . get_current_user_id();
		}
	}
}
