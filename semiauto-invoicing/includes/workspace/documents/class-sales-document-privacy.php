<?php
/**
 * Personal data in the sales documents.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document_Privacy' ) ) {
	/**
	 * Export and erasure requests. Documents are business records with a retention period, so they are kept, like the
	 * invoices, unless the shop allows their erasure with the filter the invoices use.
	 */
	class OG_PSR_Sales_Document_Privacy {

		/**
		 * Registers the hooks. The eraser runs before the one of WooCommerce, which empties the orders.
		 */
		public static function init() {
			add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'add_exporter' ) );
			add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'add_eraser' ), 6 );
		}

		/**
		 * Adds the exporter.
		 *
		 * @param array[] $exporters Exporters.
		 * @return array[]
		 */
		public static function add_exporter( $exporters ) {
			$exporters['ogpsr-sales-documents'] = array(
				'exporter_friendly_name' => __( 'SemiAuto Invoicing: receipts', 'semiauto-invoicing' ),
				'callback'               => array( __CLASS__, 'export' ),
			);
			return $exporters;
		}

		/**
		 * Adds the eraser.
		 *
		 * @param array[] $erasers Erasers.
		 * @return array[]
		 */
		public static function add_eraser( $erasers ) {
			$erasers['ogpsr-sales-documents'] = array(
				'eraser_friendly_name' => __( 'SemiAuto Invoicing: receipts', 'semiauto-invoicing' ),
				'callback'             => array( __CLASS__, 'erase' ),
			);
			return $erasers;
		}

		/**
		 * Exports the documents of an e-mail address.
		 *
		 * @param string $email E-mail address.
		 * @return array
		 */
		public static function export( $email ) {
			$groups = array();
			foreach ( self::find( $email ) as $document ) {
				$content  = $document->get_content();
				$type     = OG_PSR_Sales_Document_Registry::get( $document->get_type() );
				$sent     = array_filter(
					$document->get_history(),
					static function ( $event ) {
						return 'sent' === ( $event['event'] ?? '' );
					}
				);
				$groups[] = array(
					'group_id'    => 'ogpsr_sales_documents',
					'group_label' => __( 'Receipts', 'semiauto-invoicing' ),
					'item_id'     => 'ogpsr-sales-document-' . $document->get_id(),
					'data'        => array(
						array(
							'name'  => __( 'Document', 'semiauto-invoicing' ),
							'value' => trim( ( $type ? $type->get_label() : '' ) . ' ' . $document->get_number() ),
						),
						array(
							'name'  => __( 'Date', 'semiauto-invoicing' ),
							'value' => (string) ( $content['date'] ?? '' ),
						),
						array(
							'name'  => __( 'Order', 'semiauto-invoicing' ),
							'value' => (string) ( $content['order'] ?? '' ),
						),
						array(
							'name'  => __( 'Name and address', 'semiauto-invoicing' ),
							'value' => implode( ', ', (array) ( $content['customer']['address'] ?? array() ) ),
						),
						array(
							'name'  => __( 'Sent to', 'semiauto-invoicing' ),
							'value' => implode( ', ', array_unique( array_column( $sent, 'detail' ) ) ),
						),
					),
				);
			}
			return array(
				'data' => $groups,
				'done' => true,
			);
		}

		/**
		 * Keeps or erases the documents of an e-mail address.
		 *
		 * @param string $email E-mail address.
		 * @return array
		 */
		public static function erase( $email ) {
			$removed  = false;
			$retained = false;
			$messages = array();
			foreach ( self::find( $email ) as $document ) {
				$order = wc_get_order( $document->get_order_id() );
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals, WooCommerce.Commenting.CommentHooks.MissingHookComment -- Documented in class-privacy.php.
				if ( ! $order instanceof WC_Order || apply_filters( 'ogpsr_privacy_retain_financial_records', true, $order ) ) {
					$retained = true;
					/* translators: %s: document number */
					$messages[] = sprintf( __( '%s was kept, because it is a business record with a retention period.', 'semiauto-invoicing' ), $document->get_number() );
					continue;
				}
				OG_PSR_Sales_Document_Store::delete( $document );
				$removed = true;
			}
			return array(
				'items_removed'  => $removed,
				'items_retained' => $retained,
				'messages'       => $messages,
				'done'           => true,
			);
		}

		/**
		 * All documents of an e-mail address.
		 *
		 * @param string $email E-mail address.
		 * @return OG_PSR_Sales_Document[]
		 */
		private static function find( $email ) {
			return '' === trim( (string) $email ) ? array() : OG_PSR_Sales_Document_Store::find(
				array(
					'email' => trim( (string) $email ),
					'limit' => -1,
				)
			)['items'];
		}
	}
}
