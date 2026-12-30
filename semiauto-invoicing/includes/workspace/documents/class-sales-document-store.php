<?php
/**
 * Saves and finds sales documents.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document_Store' ) ) {
	/**
	 * Every document is a private post of its own, never a WooCommerce order. The keys do not start with "_ogpsr_": the
	 * plugin's clean-up on uninstall deletes those, and issued documents are kept for the legal retention period.
	 */
	class OG_PSR_Sales_Document_Store {

		const POST_TYPE   = 'ogpsr_sales_doc';
		const META        = '_semiauto_doc';
		const META_TYPE   = '_semiauto_doc_type';
		const META_ORDER  = '_semiauto_doc_order';
		const META_USER   = '_semiauto_doc_customer';
		const META_EMAIL  = '_semiauto_doc_email';
		const META_STATUS = '_semiauto_doc_status';
		const META_SEARCH = '_semiauto_doc_search';

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'init', array( __CLASS__, 'register_post_type' ), 5 );
		}

		/**
		 * Private record type without pages, menu, export or deletion together with a user.
		 */
		public static function register_post_type() {
			register_post_type(
				self::POST_TYPE,
				array(
					'label'               => __( 'Sales documents', 'semiauto-invoicing' ),
					'public'              => false,
					'show_ui'             => false,
					'show_in_rest'        => false,
					'exclude_from_search' => true,
					'publicly_queryable'  => false,
					'rewrite'             => false,
					'query_var'           => false,
					'can_export'          => false,
					'delete_with_user'    => false,
					'supports'            => array( 'title' ),
					'capability_type'     => 'shop_order',
					'map_meta_cap'        => true,
				)
			);
		}

		/**
		 * Saves a new document.
		 *
		 * @param array $record Record: type, number, order_id, customer_id, email, content, file, signature and time.
		 * @return OG_PSR_Sales_Document|WP_Error
		 */
		public static function add( array $record ) {
			$record += array(
				'status'  => OG_PSR_Sales_Document::STATUS_CREATED,
				'history' => array( self::get_event( 'created', '' ) ),
			);
			$id      = wp_insert_post(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => 'private',
					'post_title'  => wp_slash( $record['number'] ),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			self::save( $id, $record );
			$document = self::get( $id );
			if ( ! $document ) {
				wp_delete_post( $id, true );
				return new WP_Error( 'ogpsr_not_saved', __( 'The document could not be saved in the database.', 'semiauto-invoicing' ) );
			}
			return $document;
		}

		/**
		 * One document.
		 *
		 * @param int $id Record ID.
		 * @return OG_PSR_Sales_Document|null
		 */
		public static function get( $id ) {
			$id = (int) $id;
			if ( $id <= 0 || self::POST_TYPE !== get_post_type( $id ) ) {
				return null;
			}
			$record = get_post_meta( $id, self::META, true );
			return is_array( $record ) && ! empty( $record['number'] ) ? new OG_PSR_Sales_Document( $id, $record ) : null;
		}

		/**
		 * Document of an order that is in force.
		 *
		 * @param string $type     Type ID.
		 * @param int    $order_id Order ID.
		 * @return OG_PSR_Sales_Document|null
		 */
		public static function get_current( $type, $order_id ) {
			foreach ( self::find(
				array(
					'type'     => $type,
					'order_id' => $order_id,
				)
			)['items'] as $document ) {
				if ( OG_PSR_Sales_Document::STATUS_REPLACED !== $document->get_status() ) {
					return $document;
				}
			}
			return null;
		}

		/**
		 * Finds documents, newest first.
		 *
		 * @param array $filter Optional: type, order_id, customer_id, email, status, search, range (two UTC times), page, limit.
		 * @return array{items: OG_PSR_Sales_Document[], total: int}
		 */
		public static function find( array $filter ) {
			$meta = array();
			foreach ( array(
				'type'        => self::META_TYPE,
				'order_id'    => self::META_ORDER,
				'customer_id' => self::META_USER,
				'email'       => self::META_EMAIL,
				'status'      => self::META_STATUS,
			) as $name => $key ) {
				if ( isset( $filter[ $name ] ) ) {
					$meta[] = array(
						'key'   => $key,
						'value' => 'email' === $name ? strtolower( (string) $filter[ $name ] ) : (string) $filter[ $name ],
					);
				}
			}
			$search = trim( ltrim( (string) ( $filter['search'] ?? '' ), '#' ) );
			if ( '' !== $search ) {
				$meta[] = array(
					'key'     => self::META_SEARCH,
					'value'   => mb_strtolower( $search ),
					'compare' => 'LIKE',
				);
			}
			$query = array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'private',
				'posts_per_page' => (int) ( $filter['limit'] ?? 50 ),
				'paged'          => max( 1, (int) ( $filter['page'] ?? 1 ) ),
				'orderby'        => 'ID',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'meta_query'     => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Own records only, always limited.
			);
			if ( ! empty( $filter['range'] ) ) {
				$query['date_query'] = array(
					array(
						'column'    => 'post_date_gmt',
						'after'     => $filter['range'][0],
						'before'    => gmdate( 'Y-m-d H:i:s', strtotime( $filter['range'][1] . ' UTC' ) - 1 ),
						'inclusive' => true,
					),
				);
			}
			$result = new WP_Query( $query );
			update_meta_cache( 'post', $result->posts );
			return array(
				'items' => array_values( array_filter( array_map( array( __CLASS__, 'get' ), $result->posts ) ) ),
				'total' => (int) $result->found_posts,
			);
		}

		/**
		 * Whether a number was already given to a document.
		 *
		 * @param string $number Number.
		 * @return bool
		 */
		public static function has_number( $number ) {
			$found = new WP_Query(
				array(
					'post_type'      => self::POST_TYPE,
					'post_status'    => 'any',
					'title'          => $number,
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			return ! empty( $found->posts );
		}

		/**
		 * Adds a line to the history of a document and changes its status when one is given.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @param string                $event    created, sent, failed or replaced.
		 * @param string                $detail   Detail, e.g. the address.
		 * @param string                $status   New status, '' keeps it.
		 * @return OG_PSR_Sales_Document|null
		 */
		public static function log( OG_PSR_Sales_Document $document, $event, $detail, $status = '' ) {
			$record = get_post_meta( $document->get_id(), self::META, true );
			if ( ! is_array( $record ) ) {
				return null;
			}
			$record['history'][] = self::get_event( $event, $detail );
			if ( '' !== $status ) {
				$record['status'] = $status;
			}
			self::save( $document->get_id(), $record );
			return self::get( $document->get_id() );
		}

		/**
		 * Marks a document as replaced by a newer one. It stays as it was sent.
		 *
		 * @param OG_PSR_Sales_Document $old         Old document.
		 * @param OG_PSR_Sales_Document $replacement New document.
		 */
		public static function replace( OG_PSR_Sales_Document $old, OG_PSR_Sales_Document $replacement ) {
			$record = get_post_meta( $old->get_id(), self::META, true );
			if ( is_array( $record ) ) {
				$record['status']      = OG_PSR_Sales_Document::STATUS_REPLACED;
				$record['replaced_by'] = $replacement->get_id();
				$record['history'][]   = self::get_event( 'replaced', $replacement->get_number() );
				self::save( $old->get_id(), $record );
			}
		}

		/**
		 * Records the file of a document again after it was restored.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @param string                $file     File, relative.
		 */
		public static function set_file( OG_PSR_Sales_Document $document, $file ) {
			$record = get_post_meta( $document->get_id(), self::META, true );
			if ( is_array( $record ) ) {
				$record['file'] = $file;
				self::save( $document->get_id(), $record );
			}
		}

		/**
		 * Deletes a document with its file. Only for an erasure the shop allowed for its records.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 */
		public static function delete( OG_PSR_Sales_Document $document ) {
			OG_PSR_Sales_Document_Files::delete( $document->get_file() );
			wp_delete_post( $document->get_id(), true );
		}

		/**
		 * Writes the record and the keys it is found by.
		 *
		 * @param int   $id     Record ID.
		 * @param array $record Record.
		 */
		private static function save( $id, array $record ) {
			$customer = (array) ( $record['content']['customer'] ?? array() );
			$search   = implode( ' ', array( $record['number'], $record['content']['order'] ?? '', $customer['name'] ?? '', $customer['email'] ?? '' ) );
			update_post_meta( $id, self::META, wp_slash( $record ) );
			update_post_meta( $id, self::META_TYPE, (string) $record['type'] );
			update_post_meta( $id, self::META_ORDER, (string) $record['order_id'] );
			update_post_meta( $id, self::META_USER, (string) $record['customer_id'] );
			update_post_meta( $id, self::META_EMAIL, wp_slash( strtolower( (string) $record['email'] ) ) );
			update_post_meta( $id, self::META_STATUS, (string) $record['status'] );
			update_post_meta( $id, self::META_SEARCH, wp_slash( mb_strtolower( $search ) ) );
		}

		/**
		 * One line of the history.
		 *
		 * @param string $event  Event.
		 * @param string $detail Detail.
		 * @return array
		 */
		private static function get_event( $event, $detail ) {
			return array(
				'event'  => $event,
				'time'   => time(),
				'detail' => $detail,
				'user'   => get_current_user_id(),
			);
		}
	}
}
