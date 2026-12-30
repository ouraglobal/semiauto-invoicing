<?php
/**
 * Page on which a customer reads and answers a quote.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Quote_Page' ) ) {
	/**
	 * Reached with the private link only. Opening it changes nothing and is not recorded; scanners of mail programs open links too.
	 */
	class OG_PSR_Quote_Page {

		const HANDLE     = 'ogpsr-quote-page';
		const STYLESHEET = 'assets/css/ogpsr-quote-page.css';
		const NONCE      = 'ogpsr_quote_page';

		/**
		 * Registers the hook.
		 */
		public static function init() {
			add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 1 );
			add_filter( 'ogpsr_quote_customer_state', array( __CLASS__, 'filter_state' ), 10, 2 );
		}

		/**
		 * State in the customer's account.
		 *
		 * @param string                $text     State.
		 * @param OG_PSR_Sales_Document $document Quote.
		 * @return string
		 */
		public static function filter_state( $text, $document ) {
			$order = wc_get_order( $document->get_order_id() );
			return $order instanceof WC_Order && null !== OG_PSR_Quote_Trail::get_acceptance( $order, $document->get_id() ) ? __( 'Accepted', 'semiauto-invoicing' ) : $text;
		}

		/**
		 * Shows the page, sends the PDF or takes an answer.
		 */
		public static function maybe_render() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The key in the address is checked; an answer needs a security code as well.
			if ( ! isset( $_GET[ OG_PSR_Quote_Link::QUERY ] ) ) {
				return;
			}
			$value = is_string( $_GET[ OG_PSR_Quote_Link::QUERY ] ) ? sanitize_text_field( wp_unslash( $_GET[ OG_PSR_Quote_Link::QUERY ] ) ) : '';
			$done  = isset( $_GET['done'] ) && is_string( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
			$pdf   = isset( $_GET['pdf'] );
			// phpcs:enable
			$order = OG_PSR_Quote_Link::find( $value );
			if ( null === $order ) {
				self::send_headers( 410 );
				self::render( null, null, 'closed', '', '', array() );
			}
			$document = OG_PSR_Quote_Answers::get_document( $order );
			if ( $pdf ) {
				self::send_pdf( $document );
			}
			$error  = '';
			$posted = array();
			$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
			if ( 'POST' === $method ) {
				$posted = self::read_form();
				$result = null === $posted ? new WP_Error( 'ogpsr_old_page', __( 'This page was open for too long. Nothing was sent. Please try again.', 'semiauto-invoicing' ) ) : self::take( $order, $posted );
				if ( ! is_wp_error( $result ) ) {
					// The answer is not sent again when the page is loaded again.
					nocache_headers();
					wp_safe_redirect( add_query_arg( 'done', $posted['answer'], OG_PSR_Quote_Link::get_url( $order ) ), 303 );
					exit;
				}
				$error    = $result->get_error_message();
				$posted   = (array) $posted;
				$order    = wc_get_order( $order->get_id() );
				$document = OG_PSR_Quote_Answers::get_document( $order );
			}
			self::send_headers( 200 );
			self::render( $order, $document, OG_PSR_Quote_Answers::get_status( $order, $document ), $done, $error, $posted );
		}

		/**
		 * Reads the form.
		 *
		 * @return array|null Null without a valid security code.
		 */
		private static function read_form() {
			$nonce = isset( $_POST['ogpsr_nonce'] ) && is_string( $_POST['ogpsr_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ogpsr_nonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
				return null;
			}
			return array(
				'answer'  => isset( $_POST['answer'] ) && is_string( $_POST['answer'] ) ? sanitize_key( wp_unslash( $_POST['answer'] ) ) : '',
				'version' => isset( $_POST['version'] ) && is_scalar( $_POST['version'] ) ? absint( wp_unslash( $_POST['version'] ) ) : 0,
				'name'    => isset( $_POST['customer'] ) && is_string( $_POST['customer'] ) ? sanitize_text_field( wp_unslash( $_POST['customer'] ) ) : '',
				'agreed'  => ! empty( $_POST['agreed'] ),
				'terms'   => isset( $_POST['terms'] ) && is_string( $_POST['terms'] ) ? sanitize_key( wp_unslash( $_POST['terms'] ) ) : '',
				'early'   => ! empty( $_POST['early'] ),
				'text'    => isset( $_POST['text'] ) && is_string( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '',
			);
		}

		/**
		 * Carries out an answer.
		 *
		 * @param WC_Order $order  Order.
		 * @param array    $posted Form.
		 * @return true|WP_Error
		 */
		private static function take( WC_Order $order, array $posted ) {
			switch ( $posted['answer'] ) {
				case 'accept':
					return OG_PSR_Quote_Answers::accept( $order->get_id(), $posted['version'], $posted['name'], $posted['agreed'] ? $posted['terms'] : '', $posted['early'] );
				case 'decline':
					return OG_PSR_Quote_Answers::decline( $order->get_id(), $posted['version'], $posted['text'] );
			}
			/**
			 * Filters the result of any other answer from the page of a quote.
			 *
			 * @param true|WP_Error $result Result.
			 * @param WC_Order      $order  Order.
			 * @param array         $posted Checked form: answer, version, name, agreed, terms, early and text.
			 */
			return apply_filters( 'ogpsr_quote_page_answer', new WP_Error( 'ogpsr_no_answer', __( 'Please choose what you want to do.', 'semiauto-invoicing' ) ), $order, $posted );
		}

		/**
		 * Sends the PDF of the version on the page. It is never made again here.
		 *
		 * @param OG_PSR_Sales_Document|null $document Quote.
		 */
		private static function send_pdf( $document ) {
			$path = $document ? OG_PSR_Sales_Document_Files::get_path( $document ) : '';
			global $wp_filesystem;
			$content = '' !== $path && $wp_filesystem ? $wp_filesystem->get_contents( $path ) : false;
			if ( ! is_string( $content ) || '' === $content ) {
				wp_die( esc_html__( 'The PDF is not available. Please contact the shop.', 'semiauto-invoicing' ), '', array( 'response' => 404 ) );
			}
			while ( ob_get_level() > 0 && ob_end_clean() ) {
				continue;
			}
			self::send_headers( 200, 'application/pdf' );
			header( 'Content-Disposition: attachment; filename="' . OG_PSR_Sales_Document_Files::get_name( $document ) . '"' );
			header( 'Content-Length: ' . strlen( $content ) );
			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- PDF file.
			exit;
		}

		/**
		 * Prints the page.
		 *
		 * @param WC_Order|null              $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Version of the quote.
		 * @param string                     $status   Status, "closed" for an address that does not work.
		 * @param string                     $done     Answer that was just sent.
		 * @param string                     $error    Why an answer was not taken.
		 * @param array                      $posted   What the customer entered.
		 */
		private static function render( $order, $document, $status, $done, $error, array $posted ) {
			$page = array(
				'order'    => $order,
				'document' => $document,
				'content'  => $document ? $document->get_content() : array(),
				'status'   => $status,
				'done'     => $done,
				'error'    => $error,
				'posted'   => $posted + array(
					'answer' => '',
					'name'   => '',
					'agreed' => false,
					'early'  => false,
					'text'   => '',
				),
				'shop'     => wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ),
				'trail'    => $order ? OG_PSR_Quote_Trail::get_public( $order ) : array(),
				'payments' => $order && 'open' === $status ? self::get_payment_methods( $order ) : array(),
				'terms'    => $order && 'open' === $status ? OG_PSR_Quote_Legal::get_terms() : null,
				'buttons'  => $order ? self::get_buttons( $order, $document, $status ) : array(),
				'words'    => self::get_words( $order ),
				'ordered'  => $order && 'ordered' === $status ? self::get_order_text( $order ) : '',
			);
			// Only this stylesheet is printed: scripts of other plugins could record the address with its key.
			wp_enqueue_style( self::HANDLE, OG_PSR_URL . self::STYLESHEET, array(), OG_PSR_Workspace_Assets::get_version( self::STYLESHEET ) );
			/**
			 * Filters the stylesheets of the page of a quote. Others are not printed.
			 *
			 * @param string[]      $handles Handles of enqueued stylesheets.
			 * @param WC_Order|null $order   Order of the quote.
			 */
			$page['styles'] = (array) apply_filters( 'ogpsr_quote_page_styles', array( self::HANDLE ), $order );
			include OG_PSR_PATH . 'templates/sales-documents/quote-page.php';
			exit;
		}

		/**
		 * Whether the customer chose to pay by bank transfer or cheque and the shop still waits for the money.
		 *
		 * @param WC_Order $order Order.
		 * @return bool
		 */
		private static function is_waiting_for_transfer( WC_Order $order ) {
			return $order->has_status( 'on-hold' ) && in_array( $order->get_payment_method(), array( 'bacs', 'cheque' ), true );
		}

		/**
		 * What the page says about an order. Paid is never claimed: some methods are paid after the delivery.
		 *
		 * @param WC_Order $order Order.
		 * @return string
		 */
		private static function get_order_text( WC_Order $order ) {
			if ( self::is_waiting_for_transfer( $order ) ) {
				return __( 'This quote is now an order. The shop is waiting for your payment.', 'semiauto-invoicing' );
			}
			if ( $order->has_status( 'cancelled' ) ) {
				return __( 'This quote became an order, and the order was cancelled. Write to the shop if you have a question.', 'semiauto-invoicing' );
			}
			if ( $order->has_status( 'refunded' ) ) {
				return __( 'This quote became an order, and the order was refunded.', 'semiauto-invoicing' );
			}
			return __( 'This quote is now an order.', 'semiauto-invoicing' );
		}

		/**
		 * Buttons above the quote. As soon as the quote is an order that is not paid, the customer can pay it.
		 *
		 * @param WC_Order                   $order    Order.
		 * @param OG_PSR_Sales_Document|null $document Version of the quote.
		 * @param string                     $status   Status.
		 * @return array[] Each with text and url; "main" is set on the most important one.
		 */
		private static function get_buttons( WC_Order $order, $document, $status ) {
			$buttons = array();
			if ( 'ordered' === $status && $order->needs_payment() ) {
				$buttons[] = array(
					'text' => __( 'Pay now', 'semiauto-invoicing' ),
					'url'  => $order->get_checkout_payment_url(),
					'main' => true,
				);
			} elseif ( 'ordered' === $status && self::is_waiting_for_transfer( $order ) ) {
				// WooCommerce's own page of the order shows where to pay.
				$buttons[] = array(
					'text' => __( 'See the payment details', 'semiauto-invoicing' ),
					'url'  => $order->get_checkout_order_received_url(),
					'main' => true,
				);
			}
			/**
			 * Filters the buttons above the quote.
			 *
			 * @param array[]                    $buttons  Each with text and url; "main" is set on the most important one.
			 * @param WC_Order                   $order    Order.
			 * @param OG_PSR_Sales_Document|null $document Version of the quote.
			 * @param string                     $status   open, accepted, ordered, declined, expired or preparing.
			 */
			return (array) apply_filters( 'ogpsr_quote_page_buttons', $buttons, $order, $document, $status );
		}

		/**
		 * Words of the other buttons. The button with which a customer accepts has its own rules.
		 *
		 * @param WC_Order|null $order Order.
		 * @return array<string, string>
		 */
		private static function get_words( $order ) {
			$words = array(
				'decline' => __( 'Decline', 'semiauto-invoicing' ),
				'pdf'     => __( 'Download as PDF', 'semiauto-invoicing' ),
			);
			/**
			 * Filters the words of the buttons on the page of a quote.
			 *
			 * @param array<string, string> $words Words by button.
			 * @param WC_Order|null         $order Order.
			 */
			return array_merge( $words, (array) apply_filters( 'ogpsr_quote_page_words', $words, $order ) );
		}

		/**
		 * Payment methods the shop accepts.
		 *
		 * @param WC_Order $order Order.
		 * @return string[]
		 */
		private static function get_payment_methods( WC_Order $order ) {
			$names = array();
			foreach ( self::get_available_gateways( $order ) as $gateway ) {
				$names[] = trim( wp_strip_all_tags( (string) $gateway->get_title() ) );
			}
			return array_values( array_unique( array_filter( $names, 'strlen' ) ) );
		}

		/**
		 * Payment methods WooCommerce offers for an order. Some depend on its shipping method, country, currency or total, so the
		 * methods are asked as on the payment page of the order. Nothing is saved.
		 *
		 * @param WC_Order $order Order.
		 * @return WC_Payment_Gateway[] By ID.
		 */
		public static function get_available_gateways( WC_Order $order ) {
			global $wp, $wp_query;
			if ( ! WC()->payment_gateways() ) {
				return array();
			}
			$vars     = $wp->query_vars;
			$queried  = $wp_query->query_vars;
			$customer = WC()->customer;
			add_filter( 'woocommerce_is_checkout', '__return_true', 99 );
			try {
				$wp->query_vars['order-pay'] = $order->get_id();
				$wp_query->set( 'order-pay', $order->get_id() );
				if ( $customer instanceof WC_Customer ) {
					WC()->customer = clone $customer;
					WC()->customer->set_props(
						array(
							'billing_country'  => $order->get_billing_country(),
							'billing_state'    => $order->get_billing_state(),
							'billing_postcode' => $order->get_billing_postcode(),
						)
					);
				}
				return WC()->payment_gateways()->get_available_payment_gateways();
			} catch ( Throwable $error ) {
				// A payment plugin failed. The page works without the names of the methods.
				OG_PSR_Logger::error( 'Payment methods of a quote not read: ' . $error->getMessage(), $order->get_id() );
				return array();
			} finally {
				$wp->query_vars       = $vars;
				$wp_query->query_vars = $queried;
				WC()->customer        = $customer;
				remove_filter( 'woocommerce_is_checkout', '__return_true', 99 );
			}
		}


		/**
		 * Headers: never cached, never indexed, and the address is not passed on to other sites.
		 *
		 * @param int    $status HTTP status.
		 * @param string $type   Content type.
		 */
		private static function send_headers( $status, $type = '' ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Common constant of the caching plugins.
			}
			add_filter( 'wp_robots', 'wp_robots_no_robots' );
			if ( ! headers_sent() ) {
				status_header( $status );
				nocache_headers();
				header( 'Content-Type: ' . ( '' !== $type ? $type : 'text/html; charset=' . get_option( 'blog_charset' ) ) );
				header( 'X-Content-Type-Options: nosniff' );
				header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
				header( 'Referrer-Policy: no-referrer' );
				header( 'X-Frame-Options: DENY' );
			}
		}
	}
}
