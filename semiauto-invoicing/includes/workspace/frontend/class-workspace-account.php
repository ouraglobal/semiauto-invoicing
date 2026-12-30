<?php
/**
 * Sales documents in the customer account.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Account' ) ) {
	/**
	 * Adds a table below "My Documents". Customers view and download; nothing here creates a document.
	 */
	class OG_PSR_Workspace_Account {

		/**
		 * Documents shown.
		 */
		const LIMIT = 50;

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'woocommerce_account_my-documents_endpoint', array( __CLASS__, 'render' ), 20 );
		}

		/**
		 * Draws the table when there is something to show. It uses the styles of "My Documents".
		 */
		public static function render() {
			$user_id = get_current_user_id();
			if ( $user_id <= 0 ) {
				return;
			}
			$documents = array_filter(
				OG_PSR_Sales_Document_Store::find(
					array(
						'customer_id' => $user_id,
						'limit'       => self::LIMIT,
					)
				)['items'],
				static function ( $document ) use ( $user_id ) {
					return OG_PSR_Sales_Document_Files::is_for_customer( $document, $user_id );
				}
			);
			if ( empty( $documents ) ) {
				return;
			}
			echo '<div class="ogpsr-hub-container ogpsr-hub-sales"><header class="ogpsr-hub-header"><h2>' . esc_html__( 'Receipts', 'semiauto-invoicing' ) . '</h2>';
			echo '<p>' . esc_html__( 'Confirmations of your payments.', 'semiauto-invoicing' ) . '</p></header>';
			echo '<div class="ogpsr-hub-table-wrapper"><table class="ogpsr-hub-table"><thead><tr>';
			foreach ( array( __( 'Number', 'semiauto-invoicing' ), __( 'Order', 'semiauto-invoicing' ), __( 'Date', 'semiauto-invoicing' ), __( 'Amount', 'semiauto-invoicing' ), __( 'Document', 'semiauto-invoicing' ) ) as $label ) {
				echo '<th scope="col">' . esc_html( $label ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $documents as $document ) {
				$content = $document->get_content();
				$type    = OG_PSR_Sales_Document_Registry::get( $document->get_type() );
				echo '<tr><td><strong>' . esc_html( $document->get_number() ) . '</strong></td>';
				echo '<td>#' . esc_html( $content['order'] ?? '' ) . '</td><td>' . esc_html( $content['date'] ?? '' ) . '</td><td>' . esc_html( $content['paid'] ?? '' ) . '</td>';
				echo '<td><a class="ogpsr-hub-btn" href="' . esc_url( OG_PSR_Sales_Document_Files::get_customer_url( $document ) ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span>' . esc_html( $type->get_label() );
				/* translators: %s: document number, for screen readers */
				echo '<span class="screen-reader-text"> ' . esc_html( sprintf( __( '%s, download PDF', 'semiauto-invoicing' ), $document->get_number() ) ) . '</span></a></td></tr>';
			}
			echo '</tbody></table></div></div>';
		}
	}
}
