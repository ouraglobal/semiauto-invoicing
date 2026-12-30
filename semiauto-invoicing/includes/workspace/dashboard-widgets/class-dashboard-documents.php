<?php
/**
 * Dashboard widget: documents.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Dashboard_Documents' ) ) {
	/**
	 * Open and overdue invoices, the documents of the period and the latest ones.
	 */
	class OG_PSR_Dashboard_Documents extends OG_PSR_Dashboard_Widget {

		/**
		 * Latest documents shown.
		 */
		const LATEST = 4;

		/**
		 * ID.
		 *
		 * @return string
		 */
		public function get_id() {
			return 'documents';
		}

		/**
		 * Title.
		 *
		 * @return string
		 */
		public function get_title() {
			return __( 'SemiAuto Invoicing: Documents', 'semiauto-invoicing' );
		}

		/**
		 * Counts open amounts, the same as on the dashboard of the plugin, and the documents of each type.
		 *
		 * @param int $from Start of the period.
		 * @return array
		 */
		public function count( $from ) {
			$figures = OG_PSR_Section_Overview::get_figures();
			$data    = array(
				'unpaid'  => OG_PSR_Dashboard_Figures::get_empty(),
				'overdue' => OG_PSR_Dashboard_Figures::get_empty(),
				'limited' => (bool) $figures['limited'],
				'types'   => array(),
				'sales'   => array(),
			);
			foreach ( $figures['unpaid'] as $entry ) {
				OG_PSR_Dashboard_Figures::add( $data['unpaid'], $entry['amount'], $entry['currency'] );
				if ( $entry['late'] > 0 ) {
					OG_PSR_Dashboard_Figures::add( $data['overdue'], $entry['amount'], $entry['currency'] );
				}
			}
			foreach ( OG_PSR_Section_Documents::get_types() as $id => $type ) {
				if ( '' !== $type['tab'] && 'e-invoices' !== $id ) { // E-invoices have their own widget.
					$data['types'][ $id ] = self::count_type( $type['match'], $from );
				}
			}
			$range = array( gmdate( 'Y-m-d H:i:s', $from ), gmdate( 'Y-m-d H:i:s', time() + MINUTE_IN_SECONDS ) );
			foreach ( OG_PSR_Sales_Document_Registry::get_types() as $type ) {
				if ( OG_PSR_Type_Quote::ID !== $type->get_id() ) { // Quotes have their own widget.
					$data['sales'][ $type->get_id() ] = OG_PSR_Sales_Document_Store::find(
						array(
							'type'  => $type->get_id(),
							'range' => $range,
							'limit' => 1,
						)
					)['total'];
				}
			}
			return $data;
		}

		/**
		 * Orders and refunds of the period with a document of one type.
		 *
		 * @param array[] $rules Rules of the type: key, and optionally type and text.
		 * @param int     $from  Start of the period.
		 * @return int
		 */
		private static function count_type( array $rules, $from ) {
			$found = array();
			foreach ( $rules as $rule ) {
				$query = array(
					'type'         => $rule['type'] ?? array( 'shop_order', 'shop_order_refund' ),
					'status'       => array_keys( wc_get_order_statuses() ),
					'date_created' => '>=' . $from,
					'meta_key'     => $rule['key'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Stored figures, loaded after the page.
					'meta_compare' => 'EXISTS',
				);
				$ids   = null;
				foreach ( (array) ( $rule['text'] ?? array( '' ) ) as $text ) { // All texts of a rule must be there.
					if ( '' !== $text ) {
						$query['meta_value']   = $text; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Stored figures, loaded after the page.
						$query['meta_compare'] = 'LIKE';
					}
					$next = OG_PSR_Dashboard_Figures::find( $query )[0];
					$ids  = null === $ids ? $next : array_intersect( $ids, $next );
				}
				$found += array_flip( (array) $ids );
			}
			return count( $found );
		}

		/**
		 * Draws the content.
		 *
		 * @param array $data Figures.
		 * @param int   $days Days of the period.
		 */
		public function render( array $data, $days ) {
			$home      = OG_PSR_Workspace_Registry::HOME;
			$attention = (int) ( ( new OG_PSR_Section_Overview() )->get_tabs()['attention']['count'] ?? 0 );
			self::render_tiles(
				array(
					array(
						'label'   => __( 'Unpaid', 'semiauto-invoicing' ),
						'number'  => $data['unpaid']['count'],
						'detail'  => OG_PSR_Dashboard_Figures::format_sums( $data['unpaid']['sums'] ),
						'url'     => OG_PSR_Workspace_Page::get_url( $home, 'unpaid' ),
						'limited' => $data['limited'],
					),
					array(
						'label'   => __( 'Overdue', 'semiauto-invoicing' ),
						'number'  => $data['overdue']['count'],
						'detail'  => OG_PSR_Dashboard_Figures::format_sums( $data['overdue']['sums'] ),
						'url'     => OG_PSR_Workspace_Page::get_url( $home, 'unpaid', array( 'show' => 'overdue' ) ),
						'tone'    => 'error',
						'limited' => $data['limited'],
					),
					array(
						'label'  => __( 'Needs attention', 'semiauto-invoicing' ),
						'number' => $attention,
						'url'    => OG_PSR_Workspace_Page::get_url( $home, 'attention' ),
						'tone'   => 'warning',
					),
				)
			);

			$rows = array();
			foreach ( OG_PSR_Section_Documents::get_types() as $id => $type ) {
				if ( ! empty( $data['types'][ $id ] ) ) {
					$rows[] = array(
						'icon'  => $type['icon'],
						'text'  => $type['tab'],
						'url'   => OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, $id ),
						'value' => (int) $data['types'][ $id ],
					);
				}
			}
			$lists = array( // Type => name and the list it is in.
				'receipt'         => array( __( 'Payment receipts', 'semiauto-invoicing' ), 'payments', 'receipts' ),
				'payment_request' => array( __( 'Payment requests', 'semiauto-invoicing' ), 'payments', 'requests' ),
				'reminder'        => array( __( 'Payment reminders', 'semiauto-invoicing' ), 'payments', 'reminders' ),
				'statement'       => array( __( 'Customer statements', 'semiauto-invoicing' ), 'payments', 'statements' ),
				'return_slip'     => array( __( 'Return slips', 'semiauto-invoicing' ), 'documents', 'returns-gifts' ),
				'gift_receipt'    => array( __( 'Gift receipts', 'semiauto-invoicing' ), 'documents', 'returns-gifts' ),
			);
			foreach ( OG_PSR_Sales_Document_Registry::get_types() as $type ) {
				if ( empty( $data['sales'][ $type->get_id() ] ) ) {
					continue;
				}
				list( $text, $section, $tab ) = $lists[ $type->get_id() ] ?? array( $type->get_label(), '', '' );
				$rows[]                       = array(
					'icon'  => $type->get_icon(),
					'text'  => $text,
					'url'   => '' !== $section ? OG_PSR_Workspace_Page::get_url( $section, $tab ) : '',
					'value' => (int) $data['sales'][ $type->get_id() ],
				);
			}
			self::render_rows( self::get_period_label( $days ), $rows );

			$rows = array();
			foreach ( OG_PSR_Section_Overview::get_latest_documents( self::LATEST ) as $document ) {
				$order  = $document['order'];
				$badge  = 'a4' === $document['format'] || $order->has_status( array( 'cancelled', 'failed', 'refunded' ) ) ? OG_PSR_Section_Overview::get_payment_badge( $order ) : null;
				$rows[] = array(
					'icon'    => $document['icon'],
					/* translators: 1: document, 2: order number, 3: date */
					'text'    => sprintf( __( '%1$s, order #%2$s, %3$s', 'semiauto-invoicing' ), $document['label'], $order->get_order_number(), wp_date( get_option( 'date_format' ), $document['time'] ) ),
					'url'     => OG_PSR_Download_Handler::get_download_url( $order->get_id(), $document['format'] ),
					'new_tab' => true,
					'state'   => $badge,
				);
			}
			self::render_rows( __( 'Latest documents', 'semiauto-invoicing' ), $rows );
		}

		/**
		 * Links below the content.
		 *
		 * @return array<string, string>
		 */
		public function get_links() {
			return array(
				OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID ) => __( 'All documents', 'semiauto-invoicing' ),
				OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Documents::ID, OG_PSR_Invoice_Editor::TAB ) => __( 'New invoice', 'semiauto-invoicing' ),
			);
		}
	}
}
