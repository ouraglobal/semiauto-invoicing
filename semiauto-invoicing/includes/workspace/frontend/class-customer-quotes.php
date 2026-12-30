<?php
/**
 * Quotes in the customer's account.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Customer_Quotes' ) ) {
	/**
	 * Lists the quotes the shop released under "My Documents". Customers view and download them; they accept a quote by
	 * answering the shop.
	 */
	class OG_PSR_Customer_Quotes {

		const LIMIT = 50;

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'woocommerce_account_my-documents_endpoint', array( __CLASS__, 'render' ), 4 );
		}

		/**
		 * Table of the quotes. Nothing without one.
		 */
		public static function render() {
			$user_id   = get_current_user_id();
			$documents = $user_id > 0 ? OG_PSR_Sales_Document_Store::find(
				array(
					'type'        => OG_PSR_Type_Quote::ID,
					'customer_id' => $user_id,
					'limit'       => self::LIMIT,
				)
			)['items'] : array();
			$documents = array_filter(
				$documents,
				static function ( $document ) use ( $user_id ) {
					return OG_PSR_Sales_Document_Files::is_for_customer( $document, $user_id );
				}
			);
			if ( ! $documents ) {
				return;
			}
			echo '<div class="ogpsr-hub-container ogpsr-hub-sales"><header class="ogpsr-hub-header"><h2>' . esc_html__( 'Quotes', 'semiauto-invoicing' ) . '</h2><p>' . esc_html__( 'Our offers to you. To order, please contact us.', 'semiauto-invoicing' ) . '</p></header>';
			echo '<div class="ogpsr-hub-table-wrapper"><table class="ogpsr-hub-table"><thead><tr>';
			foreach ( array( __( 'Number', 'semiauto-invoicing' ), __( 'Valid until', 'semiauto-invoicing' ), __( 'Total', 'semiauto-invoicing' ), __( 'Status', 'semiauto-invoicing' ), __( 'Document', 'semiauto-invoicing' ) ) as $label ) {
				echo '<th scope="col">' . esc_html( $label ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $documents as $document ) {
				$content = $document->get_content();
				$url     = self::get_answer_url( $document );
				echo '<tr><td><strong>' . esc_html( $document->get_number() ) . '</strong></td><td>' . esc_html( $content['valid'] ?? '' ) . '</td><td>' . esc_html( $content['amount'] ?? '' ) . '</td><td>' . esc_html( self::get_state_text( $document ) ) . '</td>';
				echo '<td><div class="ogpsr-actions-flex"><a class="ogpsr-hub-btn" href="' . esc_url( OG_PSR_Sales_Document_Files::get_customer_url( $document ) ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html__( 'Download', 'semiauto-invoicing' );
				/* translators: %s: document number, for screen readers */
				echo '<span class="screen-reader-text"> ' . esc_html( sprintf( __( '%s, download PDF', 'semiauto-invoicing' ), $document->get_number() ) ) . '</span></a>';
				if ( '' !== $url ) {
					echo '<a class="ogpsr-hub-btn" href="' . esc_url( $url ) . '">' . esc_html__( 'View and answer', 'semiauto-invoicing' ) . '<span class="screen-reader-text"> ' . esc_html( $document->get_number() ) . '</span></a>';
				}
				echo '</div></td></tr>';
			}
			echo '</tbody></table></div></div>';
		}

		/**
		 * Page on which the customer can answer a quote.
		 *
		 * @param OG_PSR_Sales_Document $document Quote.
		 * @return string '' when there is none.
		 */
		public static function get_answer_url( OG_PSR_Sales_Document $document ) {
			/**
			 * Filters the address of the page on which the customer can answer a quote.
			 *
			 * @param string                $url      Address, '' for none.
			 * @param OG_PSR_Sales_Document $document Quote.
			 */
			return (string) apply_filters( 'ogpsr_quote_answer_url', '', $document );
		}

		/**
		 * State in the customer's words.
		 *
		 * @param OG_PSR_Sales_Document $document Quote.
		 * @return string
		 */
		private static function get_state_text( OG_PSR_Sales_Document $document ) {
			$order = wc_get_order( $document->get_order_id() );
			$mark  = $order instanceof WC_Order ? OG_PSR_Quotes::get_mark( $order ) : OG_PSR_Quotes::DECLINED;
			if ( OG_PSR_Quotes::ORDERED === $mark ) {
				return __( 'Ordered', 'semiauto-invoicing' );
			}
			if ( OG_PSR_Quotes::DECLINED === $mark ) {
				return __( 'Closed', 'semiauto-invoicing' );
			}
			$text = (string) ( $document->get_content()['valid_day'] ?? '' ) < wp_date( 'Y-m-d' ) ? __( 'Expired', 'semiauto-invoicing' ) : __( 'Open', 'semiauto-invoicing' );
			/**
			 * Filters the state of an open quote in the customer's account.
			 *
			 * @param string                $text     State.
			 * @param OG_PSR_Sales_Document $document Quote.
			 */
			return (string) apply_filters( 'ogpsr_quote_customer_state', $text, $document );
		}
	}
}
