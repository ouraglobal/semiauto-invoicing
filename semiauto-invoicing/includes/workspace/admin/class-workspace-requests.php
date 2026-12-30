<?php
/**
 * Requests of the workspace pages.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Requests' ) ) {
	/**
	 * Creates, sends and saves what a form asks for, then returns to the page with the result. It works without
	 * JavaScript, and reloading the page afterwards repeats nothing.
	 */
	class OG_PSR_Workspace_Requests {

		/**
		 * Registers the requests.
		 */
		public static function init() {
			add_action( 'admin_post_ogpsr_sales_create', array( __CLASS__, 'create' ) );
			add_action( 'admin_post_ogpsr_sales_send', array( __CLASS__, 'send' ) );
			add_action( 'admin_post_ogpsr_sales_settings', array( __CLASS__, 'save_settings' ) );
		}

		/**
		 * Creates a document, and sends it when that button was used.
		 */
		public static function create() {
			$order_id = self::get_id( 'order' );
			self::verify( 'ogpsr_sales_create_' . $order_id );
			$type = self::get_type();
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified above.
			$send = isset( $_POST['send'] );
			$to   = isset( $_POST['to'] ) && is_string( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '';
			// phpcs:enable
			$document = $type->create( $order_id );
			if ( is_wp_error( $document ) ) {
				self::finish(
					self::get_create_url( $type, $order_id ),
					'error',
					$document->get_error_message()
				);
			}
			if ( ! $send ) {
				/* translators: 1: document name, 2: document number */
				self::finish( OG_PSR_Section_Payments::get_document_url( $document ), 'success', sprintf( __( '%1$s %2$s is ready. It has not been sent yet.', 'semiauto-invoicing' ), $type->get_label(), $document->get_number() ) );
			}
			self::send_document( $document, $to );
		}

		/**
		 * Sends a document that exists.
		 */
		public static function send() {
			$id = self::get_id( 'document' );
			self::verify( 'ogpsr_sales_send_' . $id );
			$document = OG_PSR_Sales_Document_Store::get( $id );
			if ( ! $document ) {
				self::finish( OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Payments::ID ), 'error', __( 'This document does not exist.', 'semiauto-invoicing' ) );
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
			self::send_document( $document, isset( $_POST['to'] ) && is_string( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '' );
		}

		/**
		 * Saves the settings of a type.
		 */
		public static function save_settings() {
			$type = self::get_type();
			self::verify( 'ogpsr_sales_settings_' . $type->get_id() );
			OG_PSR_Workspace_Settings::save( $type, wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified above; WooCommerce sanitizes each field by its type.
			self::finish( OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Payments::ID, 'settings' ), 'success', __( 'Your settings are saved.', 'semiauto-invoicing' ) );
		}

		/**
		 * Address of the page that creates a document.
		 *
		 * @param OG_PSR_Sales_Document_Type $type     Type.
		 * @param int                        $order_id Order ID, 0 to choose one.
		 * @return string
		 */
		public static function get_create_url( OG_PSR_Sales_Document_Type $type, $order_id = 0 ) {
			$args = array( 'type' => $type->get_id() );
			if ( $order_id > 0 ) {
				$args['order'] = (int) $order_id;
			}
			return OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Payments::ID, 'create', $args );
		}

		/**
		 * Result of the last request of this user, shown once.
		 */
		public static function render_message() {
			$key     = self::get_message_key();
			$message = get_transient( $key );
			if ( is_array( $message ) && isset( $message['tone'], $message['text'] ) ) {
				delete_transient( $key );
				echo '<div class="notice inline notice-' . esc_attr( $message['tone'] ) . ' ogpsr-ws-message" role="' . esc_attr( 'error' === $message['tone'] ? 'alert' : 'status' ) . '"><p>' . esc_html( $message['text'] ) . '</p></div>';
			}
		}

		/**
		 * Sends a document and returns to its page.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @param string                $to       E-mail address.
		 */
		private static function send_document( OG_PSR_Sales_Document $document, $to ) {
			$result = OG_PSR_Sales_Document_Mailer::send( $document, $to );
			if ( is_wp_error( $result ) ) {
				self::finish( OG_PSR_Section_Payments::get_document_url( $document ), 'error', $result->get_error_message() );
			}
			/* translators: 1: document number, 2: e-mail address */
			self::finish( OG_PSR_Section_Payments::get_document_url( $document ), 'success', sprintf( __( '%1$s was sent to %2$s.', 'semiauto-invoicing' ), $document->get_number(), sanitize_email( $to ) ) );
		}

		/**
		 * Stops a request without permission or with an old form.
		 *
		 * @param string $action Nonce action.
		 */
		private static function verify( $action ) {
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				wp_die( esc_html__( 'You are not allowed to do this.', 'semiauto-invoicing' ), '', array( 'response' => 403 ) );
			}
			check_admin_referer( $action );
		}

		/**
		 * ID a form sends.
		 *
		 * @param string $name Field name.
		 * @return int
		 */
		private static function get_id( $name ) {
			return isset( $_POST[ $name ] ) && is_scalar( $_POST[ $name ] ) ? absint( wp_unslash( $_POST[ $name ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Part of the nonce action, verified next.
		}

		/**
		 * Document type a form sends.
		 *
		 * @return OG_PSR_Sales_Document_Type
		 */
		private static function get_type() {
			$type = OG_PSR_Sales_Document_Registry::get( isset( $_POST['type'] ) && is_string( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only chooses the type; the request is verified by its handler.
			if ( ! $type ) {
				wp_die( esc_html__( 'This document does not exist.', 'semiauto-invoicing' ), '', array( 'response' => 404 ) );
			}
			return $type;
		}

		/**
		 * Keeps the result for the next page and opens it.
		 *
		 * @param string $url  Address.
		 * @param string $tone success or error.
		 * @param string $text Text.
		 */
		private static function finish( $url, $tone, $text ) {
			set_transient(
				self::get_message_key(),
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
		 * Key of the message of this user.
		 *
		 * @return string
		 */
		private static function get_message_key() {
			return 'ogpsr_sales_message_' . get_current_user_id();
		}
	}
}
