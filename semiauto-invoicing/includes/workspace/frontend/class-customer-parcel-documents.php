<?php
/**
 * Return slips and gift receipts in the customer account.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Customer_Parcel_Documents' ) ) {
	/**
	 * Lists the ones the shop sent under "My Documents". Customers view and download; nothing is created here.
	 */
	class OG_PSR_Customer_Parcel_Documents {

		/**
		 * Hook, after the receipts.
		 */
		public static function init() {
			add_action( 'woocommerce_account_my-documents_endpoint', array( __CLASS__, 'render' ), 25 );
		}

		/**
		 * Documents of the signed-in customer.
		 */
		public static function render() {
			$user_id = get_current_user_id();
			if ( $user_id <= 0 ) {
				return;
			}
			$documents = array();
			foreach ( array( OG_PSR_Type_Return_Slip::ID, OG_PSR_Type_Gift_Receipt::ID ) as $type ) {
				$found = OG_PSR_Sales_Document_Store::find(
					array(
						'type'        => $type,
						'customer_id' => $user_id,
						'limit'       => OG_PSR_Customer_Documents::LIMIT,
					)
				)['items'];
				foreach ( $found as $document ) {
					if ( OG_PSR_Sales_Document_Files::is_for_customer( $document, $user_id ) ) {
						$documents[] = $document;
					}
				}
			}
			if ( ! $documents ) {
				return;
			}
			usort(
				$documents,
				static function ( $a, $b ) {
					return $b->get_time() <=> $a->get_time();
				}
			);
			echo '<div class="ogpsr-hub-container ogpsr-hub-sales"><header class="ogpsr-hub-header"><h2>' . esc_html__( 'Returns and gifts', 'semiauto-invoicing' ) . '</h2><p>' . esc_html__( 'Return slips and gift receipts from the shop.', 'semiauto-invoicing' ) . '</p></header>';
			echo '<div class="ogpsr-hub-table-wrapper"><table class="ogpsr-hub-table"><thead><tr>';
			foreach ( array( __( 'Number', 'semiauto-invoicing' ), __( 'Order', 'semiauto-invoicing' ), __( 'Date', 'semiauto-invoicing' ), __( 'Document', 'semiauto-invoicing' ) ) as $label ) {
				echo '<th scope="col">' . esc_html( $label ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $documents as $document ) {
				$content = $document->get_content();
				$type    = OG_PSR_Sales_Document_Registry::get( $document->get_type() );
				echo '<tr><td><strong>' . esc_html( $type->get_label() . ' ' . $document->get_number() ) . '</strong></td>';
				echo '<td>#' . esc_html( $content['order'] ) . '</td><td>' . esc_html( $content['date'] ) . '</td>';
				echo '<td><div class="ogpsr-actions-flex"><a class="ogpsr-hub-btn" href="' . esc_url( OG_PSR_Sales_Document_Files::get_customer_url( $document ) ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html__( 'Download', 'semiauto-invoicing' );
				/* translators: %s: document number, for screen readers */
				echo '<span class="screen-reader-text"> ' . esc_html( sprintf( __( '%s, download PDF', 'semiauto-invoicing' ), $document->get_number() ) ) . '</span></a></div></td></tr>';
			}
			echo '</tbody></table></div></div>';
		}
	}
}
