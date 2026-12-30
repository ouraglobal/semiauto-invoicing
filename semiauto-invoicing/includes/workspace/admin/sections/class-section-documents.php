<?php
/**
 * Documents section of the workspace.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Section_Documents' ) ) {
	/**
	 * Lists the documents the shop has created. It only reads: no document is created, changed or sent here.
	 */
	class OG_PSR_Section_Documents extends OG_PSR_Workspace_Section {

		/**
		 * Section ID.
		 */
		const ID = 'documents';

		/**
		 * Orders a search may find; the newest are kept.
		 */
		const SEARCH_LIMIT = 500;

		/**
		 * Order states that are not in the lists.
		 */
		const HIDDEN_STATUSES = array( 'trash', 'auto-draft', 'wc-checkout-draft', 'checkout-draft' );

		/**
		 * Section ID.
		 *
		 * @return string
		 */
		public function get_id() {
			return self::ID;
		}

		/**
		 * Name.
		 *
		 * @return string
		 */
		public function get_title() {
			return __( 'Documents', 'semiauto-invoicing' );
		}

		/**
		 * Sentence below the title.
		 *
		 * @return string
		 */
		public function get_description() {
			return __( 'Everything you have created, newest orders first.', 'semiauto-invoicing' );
		}

		/**
		 * Tab pages: all documents per order, then one list per type.
		 *
		 * @return array<string, array>
		 */
		protected function get_own_tabs() {
			$tabs = array(
				'all' => array(
					'label'  => __( 'All', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-portfolio',
					'render' => array( $this, 'render_all' ),
				),
			);
			foreach ( self::get_types() as $id => $type ) {
				if ( '' === $type['tab'] ) {
					continue;
				}
				$tabs[ $id ] = array(
					'label'  => $type['tab'],
					'icon'   => $type['icon'],
					'render' => function () use ( $id ) {
						$this->render_type( $id );
					},
				);
			}
			return $tabs;
		}

		/**
		 * Document types.
		 *
		 * @return array<string, array{tab: string, icon: string, match: array[], describe: callable}>
		 */
		public static function get_types() {
			$own   = array(
				'invoices'      => array( 'a4', __( 'Invoices', 'semiauto-invoicing' ), __( 'Invoice', 'semiauto-invoicing' ), 'dashicons-media-document' ),
				'receipts'      => array( 'thermal', __( 'Receipts', 'semiauto-invoicing' ), __( 'Receipt', 'semiauto-invoicing' ), 'dashicons-printer' ),
				'packing-slips' => array( 'packaging', __( 'Packing slips', 'semiauto-invoicing' ), __( 'Packing slip', 'semiauto-invoicing' ), 'dashicons-archive' ),
			);
			$types = array();
			foreach ( $own as $id => list( $format, $tab, $label, $icon ) ) {
				$types[ $id ] = array(
					'tab'      => $tab,
					'icon'     => $icon,
					'match'    => array(
						array(
							'key'  => (string) OG_PSR_Document_Registry::get_meta_key( $format ),
							'type' => 'shop_order',
						),
					),
					'describe' => static function ( $document ) use ( $format, $label ) {
						return $document instanceof WC_Order ? self::describe_file( $document, $format, $label ) : array();
					},
				);
			}
			/**
			 * Filters the document types of the lists.
			 *
			 * @param array[] $types Types keyed by tab ID: tab (name of the tab, '' for none), icon, match (order data that
			 *                       marks a document: key, optional type of the order object and text in the value) and
			 *                       describe (gives the documents of an order or refund, see describe_file()).
			 */
			$types = (array) apply_filters( 'ogpsr_workspace_document_types', $types );
			return array_filter(
				$types,
				static function ( $type ) {
					return is_array( $type ) && isset( $type['tab'], $type['icon'], $type['match'], $type['describe'] ) && is_callable( $type['describe'] );
				}
			);
		}

		/**
		 * Entry of a PDF an order or refund records.
		 *
		 * @param WC_Abstract_Order $document Order or refund.
		 * @param string            $format   a4, thermal or packaging.
		 * @param string            $label    Name of the document.
		 * @return array[] No entry, or one with label, number, file, url and badge.
		 */
		public static function describe_file( $document, $format, $label ) {
			$recorded = (string) $document->get_meta( (string) OG_PSR_Document_Registry::get_meta_key( $format ) );
			if ( '' === $recorded ) {
				return array();
			}
			$file  = OG_PSR_Section_Overview::get_file( $document, $format );
			$order = self::get_order( $document );
			$entry = array(
				'format' => $format,
				'label'  => $label,
				'number' => '',
				'file'   => '' !== $file ? $file : $recorded,
				'url'    => '' !== $file ? OG_PSR_Download_Handler::get_download_url( $document->get_id(), $format ) : '',
				'badge'  => array( 'neutral', __( 'Created', 'semiauto-invoicing' ) ),
			);
			if ( '' === $file ) {
				$entry['badge'] = self::get_missing_badge();
			} elseif ( 'a4' === $format && $document instanceof WC_Order ) {
				$entry['badge'] = OG_PSR_Section_Overview::get_payment_badge( $order );
			}
			return array( $entry );
		}

		/**
		 * State of a document whose file is no longer on the server.
		 *
		 * @return string[]
		 */
		public static function get_missing_badge() {
			return array( 'error', __( 'File missing', 'semiauto-invoicing' ) );
		}

		/**
		 * The order a document belongs to.
		 *
		 * @param WC_Abstract_Order $document Order or refund.
		 * @return WC_Order|false
		 */
		public static function get_order( $document ) {
			$order = $document instanceof WC_Order_Refund ? wc_get_order( $document->get_parent_id() ) : $document;
			return $order instanceof WC_Order ? $order : false;
		}

		/**
		 * Documents of one type of an order or refund, each file once.
		 *
		 * @param array             $type     Type.
		 * @param WC_Abstract_Order $document Order or refund.
		 * @param string[]          $seen     Files that are already listed.
		 * @return array[]
		 */
		private static function describe( array $type, $document, array &$seen ) {
			$entries = array();
			foreach ( (array) call_user_func( $type['describe'], $document ) as $entry ) {
				$name = basename( (string) ( $entry['file'] ?? '' ) );
				if ( '' !== $name && isset( $seen[ $name ] ) ) {
					continue;
				}
				$seen[ $name ] = true;
				$entry['icon'] = $type['icon'];
				$entries[]     = $entry;
			}
			return $entries;
		}

		/**
		 * All tab: one line per order with every document of it.
		 */
		public function render_all() {
			$types = self::get_types();
			$found = self::find( $types, true, OG_PSR_Workspace_Table::get_period_range(), OG_PSR_Workspace_Table::get_filter()['search'] ?? '' );
			$rows  = array();
			foreach ( $found['ids'] as $id ) {
				$order = wc_get_order( $id );
				if ( ! $order instanceof WC_Order ) {
					continue;
				}
				$links = '';
				$seen  = array();
				foreach ( array_merge( array( $order ), array_reverse( $order->get_refunds() ) ) as $document ) {
					foreach ( $types as $type ) {
						foreach ( self::describe( $type, $document, $seen ) as $entry ) {
							$links .= self::render_link( $entry );
						}
					}
				}
				$rows[] = array(
					'order'     => self::link_order( $order ),
					'customer'  => esc_html( OG_PSR_Section_Overview::get_customer( $order ) ),
					'documents' => '<span class="ogpsr-ws-docs">' . $links . '</span>',
					'amount'    => OG_PSR_Section_Overview::format_price( (float) $order->get_total(), $order->get_currency() ),
					'date'      => esc_html( self::get_date( $order ) ),
					'status'    => OG_PSR_Workspace_Page::get_badge( ...OG_PSR_Section_Overview::get_payment_badge( $order ) ),
				);
			}
			$this->render_list(
				'all',
				__( 'All documents', 'semiauto-invoicing' ),
				'dashicons-portfolio',
				array(
					'order'     => __( 'Order', 'semiauto-invoicing' ),
					'customer'  => __( 'Customer', 'semiauto-invoicing' ),
					'documents' => __( 'Documents', 'semiauto-invoicing' ),
					'amount'    => __( 'Order total', 'semiauto-invoicing' ),
					'date'      => __( 'Order date', 'semiauto-invoicing' ),
					'status'    => __( 'Payment', 'semiauto-invoicing' ),
				),
				$rows,
				$found['total'],
				self::get_order_count( $found['orders'] )
			);
		}

		/**
		 * Result of a list in words.
		 *
		 * @param int $orders Number of orders.
		 * @return string
		 */
		private static function get_order_count( $orders ) {
			/* translators: %s: number of orders */
			return sprintf( _n( '%s order', '%s orders', $orders, 'semiauto-invoicing' ), number_format_i18n( $orders ) );
		}

		/**
		 * Tab of one type: one line per document.
		 *
		 * @param string $id Type ID.
		 */
		private function render_type( $id ) {
			$type  = self::get_types()[ $id ];
			$found = self::find( array( $type ), false, OG_PSR_Workspace_Table::get_period_range(), OG_PSR_Workspace_Table::get_filter()['search'] ?? '' );
			$rows  = array();
			foreach ( $found['ids'] as $document_id ) {
				$document = wc_get_order( $document_id );
				$order    = $document instanceof WC_Abstract_Order ? self::get_order( $document ) : false;
				if ( ! $order ) {
					continue;
				}
				$seen   = array();
				$amount = $document instanceof WC_Order_Refund ? (float) $document->get_amount() : (float) $document->get_total();
				foreach ( self::describe( $type, $document, $seen ) as $entry ) {
					$rows[] = array(
						'document' => esc_html( self::get_name( $entry ) ),
						'order'    => self::link_order( $order ),
						'customer' => esc_html( OG_PSR_Section_Overview::get_customer( $order ) ),
						'amount'   => OG_PSR_Section_Overview::format_price( (float) ( $entry['amount'] ?? $amount ), $document->get_currency() ),
						'date'     => esc_html( self::get_date( $document ) ),
						'status'   => OG_PSR_Workspace_Page::get_badge( ...$entry['badge'] ),
						'next'     => self::get_button( $entry, $order ),
					);
				}
			}
			$this->render_list( $id, $type['tab'], $type['icon'], self::get_columns(), $rows, $found['total'], self::get_order_count( $found['orders'] ) );
		}

		/**
		 * Columns of a list with one line per document.
		 *
		 * @return array<string, string>
		 */
		public static function get_columns() {
			return array(
				'document' => __( 'Document', 'semiauto-invoicing' ),
				'order'    => __( 'Order', 'semiauto-invoicing' ),
				'customer' => __( 'Customer', 'semiauto-invoicing' ),
				'amount'   => __( 'Amount', 'semiauto-invoicing' ),
				'date'     => __( 'Date', 'semiauto-invoicing' ),
				'status'   => __( 'Status', 'semiauto-invoicing' ),
				'next'     => __( 'File', 'semiauto-invoicing' ),
			);
		}

		/**
		 * Draws a list with its search, or what to do when it is empty.
		 *
		 * @param string   $tab     Tab ID.
		 * @param string   $title   Title.
		 * @param string   $icon    Dashicon class.
		 * @param string[] $columns Columns.
		 * @param array[]  $rows    Rows of safe HTML.
		 * @param int      $total   Results on all pages, for the page links.
		 * @param string   $count   The number of results in words.
		 */
		public function render_list( $tab, $title, $icon, array $columns, array $rows, $total, $count ) {
			$filter = OG_PSR_Workspace_Table::get_filter();
			$url    = OG_PSR_Workspace_Page::get_url( self::ID, $tab );
			OG_PSR_Workspace_Page::open_card( $title, $icon );
			if ( $total > 0 || array() !== $filter ) {
				OG_PSR_Workspace_Table::render_search( self::ID, $tab, __( 'Order, customer or number', 'semiauto-invoicing' ), $count );
			}
			if ( empty( $rows ) ) {
				OG_PSR_Workspace_Page::render_empty( $icon, array() !== $filter ? __( 'Nothing found. Try another search or period.', 'semiauto-invoicing' ) : __( 'No documents yet. They appear here as soon as one is created for an order.', 'semiauto-invoicing' ) );
			} else {
				OG_PSR_Workspace_Table::render( $columns, $rows, $total, array() !== $filter ? add_query_arg( array_map( 'rawurlencode', $filter ), $url ) : $url );
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Name of a document with its number.
		 *
		 * @param array $entry Entry.
		 * @return string
		 */
		private static function get_name( array $entry ) {
			return trim( $entry['label'] . ' ' . $entry['number'] );
		}

		/**
		 * A document in the line of its order.
		 *
		 * @param array $entry Entry.
		 * @return string Safe HTML.
		 */
		private static function render_link( array $entry ) {
			$icon = '<span class="dashicons ' . esc_attr( $entry['icon'] ) . '" aria-hidden="true"></span>';
			if ( '' === $entry['url'] ) {
				return '<span class="ogpsr-ws-doc ogpsr-ws-doc--missing">' . $icon . esc_html( self::get_name( $entry ) . ' (' . $entry['badge'][1] . ')' ) . '</span>';
			}
			return '<a class="ogpsr-ws-doc" href="' . esc_url( $entry['url'] ) . '" target="_blank" rel="noopener">' . $icon . esc_html( self::get_name( $entry ) ) . '</a>';
		}

		/**
		 * Button of a document: its file, or the order when the file is missing.
		 *
		 * @param array    $entry Entry.
		 * @param WC_Order $order Order.
		 * @return string Safe HTML.
		 */
		public static function get_button( array $entry, $order ) {
			if ( '' === $entry['url'] ) {
				return '<a class="button" href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html__( 'Open order', 'semiauto-invoicing' ) . '</a>';
			}
			/* translators: 1: document name, 2: order number */
			$name = sprintf( __( 'Download %1$s, order #%2$s', 'semiauto-invoicing' ), self::get_name( $entry ), $order->get_order_number() );
			return '<a class="button" href="' . esc_url( $entry['url'] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $name ) . '">' . esc_html__( 'Download', 'semiauto-invoicing' ) . '</a>';
		}

		/**
		 * Link to an order.
		 *
		 * @param WC_Order $order Order.
		 * @return string Safe HTML.
		 */
		public static function link_order( $order ) {
			return '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>';
		}

		/**
		 * Date of an order or refund in the date format of the shop.
		 *
		 * @param WC_Abstract_Order $document Order or refund.
		 * @return string
		 */
		private static function get_date( $document ) {
			$created = $document->get_date_created();
			return $created ? $created->date_i18n( get_option( 'date_format' ) ) : '';
		}

		/**
		 * Number of orders placed this month that have an invoice, the same as in the list of the invoices.
		 *
		 * @return int
		 */
		public static function count_month() {
			$types = self::get_types();
			return isset( $types['invoices'] ) ? self::find( array( $types['invoices'] ), false, OG_PSR_Workspace_Table::get_period_range( 'month' ), '' )['orders'] : 0;
		}

		/**
		 * Orders and refunds with a document, newest first, for the page of the address.
		 *
		 * @param array[] $types    Types to look for.
		 * @param bool    $by_order True for the orders, a refund counting for its order; false for the orders and refunds.
		 * @param string[]|null $range Start and end as UTC, null for all dates.
		 * @param string $search Search text, '' for none.
		 * @return array{ids: int[], total: int, orders: int}
		 */
		private static function find( array $types, $by_order, $range, $search ) {
			global $wpdb;
			$new_storage = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
			$orders      = \Automattic\WooCommerce\Utilities\OrderUtil::get_table_for_orders();
			$meta        = \Automattic\WooCommerce\Utilities\OrderUtil::get_table_for_order_meta();
			$columns     = $new_storage ? array( 'id', 'type', 'parent_order_id', 'status', 'date_created_gmt', 'order_id' ) : array( 'ID', 'post_type', 'post_parent', 'post_status', 'post_date_gmt', 'post_id' );

			list( $id, $object_type, $parent, $status, $date, $meta_order ) = $columns;

			$parts = array();
			$args  = array();
			foreach ( $types as $type ) {
				foreach ( $type['match'] as $match ) {
					$part   = "d.$id IN ( SELECT m.$meta_order FROM $meta m WHERE m.meta_key = %s AND m.meta_value <> ''";
					$args[] = $match['key'];
					if ( ! empty( $match['text'] ) ) {
						$part .= ' AND m.meta_value LIKE %s';
						// Several texts are found in this order, with anything between them.
						$args[] = '%' . implode( '%', array_map( array( $wpdb, 'esc_like' ), (array) $match['text'] ) ) . '%';
					}
					$part .= ' )';
					if ( ! empty( $match['type'] ) ) {
						$part  .= " AND d.$object_type = %s";
						$args[] = $match['type'];
					}
					$parts[] = "( $part )";
				}
			}
			$none = array(
				'ids'    => array(),
				'total'  => 0,
				'orders' => 0,
			);
			if ( empty( $parts ) ) {
				return $none;
			}
			$hidden = implode( ', ', array_fill( 0, count( self::HIDDEN_STATUSES ), '%s' ) );
			// The row that is listed: the order itself, or the order of the refund.
			$from  = "$orders d INNER JOIN $orders o ON o.$id = CASE WHEN d.$object_type = 'shop_order_refund' THEN d.$parent ELSE d.$id END";
			$where = "d.$object_type IN ( 'shop_order', 'shop_order_refund' ) AND o.$object_type = 'shop_order' AND ( " . implode( ' OR ', $parts ) . " ) AND o.$status NOT IN ( $hidden ) AND d.$status NOT IN ( $hidden )";
			$args  = array_merge( $args, self::HIDDEN_STATUSES, self::HIDDEN_STATUSES );
			$row   = $by_order ? 'o' : 'd';

			if ( null !== $range ) {
				$where .= " AND $row.$date >= %s AND $row.$date < %s";
				$args   = array_merge( $args, $range );
			}
			if ( '' !== $search ) {
				$ids = self::search( $search );
				if ( empty( $ids ) ) {
					return $none;
				}
				$in     = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
				$where .= " AND ( o.$id IN ( $in ) OR d.$id IN ( $in ) )";
				$args   = array_merge( $args, $ids, $ids );
			}

			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders -- WooCommerce has no query for several kinds of documents that works with both order storages; table and column names are fixed, every value is a placeholder.
			$count  = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT( DISTINCT $row.$id ) AS found_rows, COUNT( DISTINCT o.$id ) AS found_orders FROM $from WHERE $where", $args ) );
			$total  = $count ? (int) $count->found_rows : 0;
			$offset = ( OG_PSR_Workspace_Table::get_page_number( $total ) - 1 ) * OG_PSR_Workspace_Table::PER_PAGE;
			$ids    = 0 === $total ? array() : $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT $row.$id, $row.$date FROM $from WHERE $where ORDER BY $row.$date DESC, $row.$id DESC LIMIT %d OFFSET %d", array_merge( $args, array( OG_PSR_Workspace_Table::PER_PAGE, $offset ) ) ) );
			// phpcs:enable
			return array(
				'ids'    => array_map( 'intval', $ids ),
				'total'  => $total,
				'orders' => $count ? (int) $count->found_orders : 0,
			);
		}

		/**
		 * Orders and refunds that fit a search: WooCommerce's own order search and the numbers of the documents.
		 *
		 * @param string $term Search text.
		 * @return int[]
		 */
		public static function search( $term ) {
			$term = ltrim( $term, '#' );
			if ( '' === $term ) {
				return array();
			}
			if ( \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
				// wc_order_search() stops after the number of posts per page here.
				$ids = wc_get_orders(
					array(
						's'       => $term,
						'type'    => 'shop_order',
						'status'  => array_keys( wc_get_order_statuses() ),
						'limit'   => self::SEARCH_LIMIT,
						'orderby' => 'ID',
						'order'   => 'DESC',
						'return'  => 'ids',
					)
				);
			} else {
				$ids = wc_order_search( $term );
			}
			/**
			 * Filters what a search of the documents finds, for example to add documents by their number.
			 *
			 * @param int[]  $ids  Order and refund IDs.
			 * @param string $term Search text.
			 */
			$ids = (array) apply_filters( 'ogpsr_workspace_search', (array) $ids, $term );
			$ids = array_unique( array_filter( array_map( 'intval', $ids ) ) );
			rsort( $ids );
			return array_slice( $ids, 0, 2 * self::SEARCH_LIMIT );
		}

		/**
		 * Newest orders and refunds whose recorded data contains a text.
		 *
		 * @param string[] $keys Order data keys.
		 * @param string   $term Text.
		 * @return int[]
		 */
		public static function find_by_data( array $keys, $term ) {
			global $wpdb;
			if ( empty( $keys ) || '' === $term ) {
				return array();
			}
			$meta  = \Automattic\WooCommerce\Utilities\OrderUtil::get_table_for_order_meta();
			$order = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? 'order_id' : 'post_id';
			$in    = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders -- Table and column names are fixed, every value is a placeholder.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT $order FROM $meta WHERE meta_key IN ( $in ) AND meta_value LIKE %s ORDER BY $order DESC LIMIT %d", array_merge( array_values( $keys ), array( '%' . $wpdb->esc_like( $term ) . '%', self::SEARCH_LIMIT ) ) ) );
			return array_map( 'intval', $ids );
		}
	}
}
