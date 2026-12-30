<?php
/**
 * Sales documents in the customer's account.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Customer_Documents' ) ) {
	/**
	 * One list per document type under "My Documents". Customers view and download; nothing is created here.
	 */
	class OG_PSR_Customer_Documents {

		/**
		 * Largest number of documents shown.
		 */
		const LIMIT = 50;

		/**
		 * Takes the place of the list that knows receipts only.
		 */
		public static function init() {
			remove_action( 'woocommerce_account_my-documents_endpoint', array( 'OG_PSR_Workspace_Account', 'render' ), 20 );
			// What is still to be paid comes before the list of all orders, everything else after it.
			add_action( 'woocommerce_account_my-documents_endpoint', array( __CLASS__, 'render_open' ), 5 );
			add_action( 'woocommerce_account_my-documents_endpoint', array( __CLASS__, 'render' ), 20 );
		}

		/**
		 * Payment requests that are still open.
		 */
		public static function render_open() {
			$documents = array_filter( self::get_documents( OG_PSR_Type_Payment_Request::ID ), array( __CLASS__, 'is_open' ) );
			if ( $documents ) {
				self::render_group( array( __( 'Waiting for your payment', 'semiauto-invoicing' ), __( 'Payment requests that are still open.', 'semiauto-invoicing' ) ), $documents, true );
			}
		}

		/**
		 * Settled payment requests and receipts.
		 */
		public static function render() {
			$settled = array_filter(
				self::get_documents( OG_PSR_Type_Payment_Request::ID ),
				static function ( $document ) {
					return ! self::is_open( $document );
				}
			);
			if ( $settled ) {
				self::render_group( array( __( 'Payment requests', 'semiauto-invoicing' ), __( 'Payment requests that are settled.', 'semiauto-invoicing' ) ), $settled, true );
			}
			$receipts = self::get_documents( 'receipt' );
			if ( $receipts ) {
				self::render_group( array( __( 'Receipts', 'semiauto-invoicing' ), __( 'Confirmations of your payments.', 'semiauto-invoicing' ) ), $receipts, false );
			}
		}

		/**
		 * Whether money is still asked for.
		 *
		 * @param OG_PSR_Sales_Document $document Payment request.
		 * @return bool
		 */
		private static function is_open( $document ) {
			return OG_PSR_Sales_Document_Registry::get( OG_PSR_Type_Payment_Request::ID )->get_state( $document )['is_open'];
		}

		/**
		 * Documents of the signed-in customer.
		 *
		 * @param string $type_id Type ID.
		 * @return OG_PSR_Sales_Document[]
		 */
		private static function get_documents( $type_id ) {
			$user_id = get_current_user_id();
			if ( $user_id <= 0 ) {
				return array();
			}
			$found = OG_PSR_Sales_Document_Store::find(
				array(
					'type'        => $type_id,
					'customer_id' => $user_id,
					'limit'       => self::LIMIT,
				)
			);
			return array_filter(
				$found['items'],
				static function ( $document ) use ( $user_id ) {
					return OG_PSR_Sales_Document_Files::is_for_customer( $document, $user_id );
				}
			);
		}

		/**
		 * One list.
		 *
		 * @param string[]                $texts      Title and explanation.
		 * @param OG_PSR_Sales_Document[] $documents  Documents.
		 * @param bool                    $is_request Whether these are payment requests.
		 */
		private static function render_group( array $texts, array $documents, $is_request ) {
			$labels = array( __( 'Number', 'semiauto-invoicing' ), __( 'Order', 'semiauto-invoicing' ), $is_request ? __( 'Due', 'semiauto-invoicing' ) : __( 'Date', 'semiauto-invoicing' ), __( 'Amount', 'semiauto-invoicing' ) );
			if ( $is_request ) {
				$labels[] = __( 'Status', 'semiauto-invoicing' );
			}
			$labels[] = __( 'Document', 'semiauto-invoicing' );
			echo '<div class="ogpsr-hub-container ogpsr-hub-sales"><header class="ogpsr-hub-header"><h2>' . esc_html( $texts[0] ) . '</h2><p>' . esc_html( $texts[1] ) . '</p></header>';
			echo '<div class="ogpsr-hub-table-wrapper"><table class="ogpsr-hub-table"><thead><tr>';
			foreach ( $labels as $label ) {
				echo '<th scope="col">' . esc_html( $label ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $documents as $document ) {
				$content = $document->get_content();
				$type    = OG_PSR_Sales_Document_Registry::get( $document->get_type() );
				$link    = '';
				echo '<tr><td><strong>' . esc_html( $document->get_number() ) . '</strong></td><td>#' . esc_html( $content['order'] ?? '' ) . '</td>';
				echo '<td>' . esc_html( $content[ $is_request ? 'due' : 'date' ] ?? '' ) . '</td><td>' . esc_html( $content[ $is_request ? 'amount' : 'paid' ] ?? '' ) . '</td>';
				if ( $is_request ) {
					$is_open = self::is_open( $document );
					$order   = wc_get_order( $document->get_order_id() );
					$link    = $is_open && $order instanceof WC_Order ? OG_PSR_Payment_Details::get_payment_url( $order, (float) ( $content['open_raw'] ?? 0 ) ) : '';
					echo '<td>' . esc_html( self::get_state_text( $order, $is_open ) ) . '</td>';
				}
				echo '<td><div class="ogpsr-actions-flex"><a class="ogpsr-hub-btn" href="' . esc_url( OG_PSR_Sales_Document_Files::get_customer_url( $document ) ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html( $is_request ? __( 'Download', 'semiauto-invoicing' ) : $type->get_label() );
				/* translators: %s: document number, for screen readers */
				echo '<span class="screen-reader-text"> ' . esc_html( sprintf( __( '%s, download PDF', 'semiauto-invoicing' ), $document->get_number() ) ) . '</span></a>';
				if ( '' !== $link ) {
					echo '<a class="ogpsr-hub-btn" href="' . esc_url( $link ) . '"><span class="dashicons dashicons-money-alt" aria-hidden="true"></span>' . esc_html__( 'Pay online', 'semiauto-invoicing' );
					/* translators: %s: document number, for screen readers */
					echo '<span class="screen-reader-text"> ' . esc_html( sprintf( __( 'for %s', 'semiauto-invoicing' ), $document->get_number() ) ) . '</span></a>';
				}
				echo '</div></td></tr>';
			}
			echo '</tbody></table></div></div>';
		}

		/**
		 * State in the customer's words.
		 *
		 * @param WC_Order|false $order   Order.
		 * @param bool           $is_open Whether money is still open.
		 * @return string
		 */
		private static function get_state_text( $order, $is_open ) {
			if ( $is_open ) {
				return __( 'Open', 'semiauto-invoicing' );
			}
			if ( ! $order instanceof WC_Order || $order->has_status( array( 'cancelled', 'refunded', 'trash' ) ) ) {
				return __( 'Nothing to pay', 'semiauto-invoicing' );
			}
			return __( 'Paid', 'semiauto-invoicing' );
		}
	}
}
