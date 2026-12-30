<?php
/**
 * One saved sales document.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document' ) ) {
	/**
	 * Read access to a saved document. Changes go through OG_PSR_Sales_Document_Store.
	 */
	class OG_PSR_Sales_Document {

		const STATUS_CREATED  = 'created';
		const STATUS_SENT     = 'sent';
		const STATUS_REPLACED = 'replaced';

		/**
		 * Record ID.
		 *
		 * @var int
		 */
		private $id;

		/**
		 * Record.
		 *
		 * @var array
		 */
		private $record;

		/**
		 * Constructor.
		 *
		 * @param int   $id     Record ID.
		 * @param array $record Record of the store.
		 */
		public function __construct( $id, array $record ) {
			$this->id     = (int) $id;
			$this->record = $record;
		}

		/**
		 * Record ID.
		 *
		 * @return int
		 */
		public function get_id() {
			return $this->id;
		}

		/**
		 * ID of the document type.
		 *
		 * @return string
		 */
		public function get_type() {
			return (string) ( $this->record['type'] ?? '' );
		}

		/**
		 * Document number.
		 *
		 * @return string
		 */
		public function get_number() {
			return (string) ( $this->record['number'] ?? '' );
		}

		/**
		 * Status.
		 *
		 * @return string
		 */
		public function get_status() {
			return (string) ( $this->record['status'] ?? self::STATUS_CREATED );
		}

		/**
		 * Order ID.
		 *
		 * @return int
		 */
		public function get_order_id() {
			return (int) ( $this->record['order_id'] ?? 0 );
		}

		/**
		 * User ID of the customer, 0 for a guest.
		 *
		 * @return int
		 */
		public function get_customer_id() {
			return (int) ( $this->record['customer_id'] ?? 0 );
		}

		/**
		 * Copy of everything that was printed.
		 *
		 * @return array
		 */
		public function get_content() {
			return (array) ( $this->record['content'] ?? array() );
		}

		/**
		 * File, relative to the folder of the sales documents.
		 *
		 * @return string
		 */
		public function get_file() {
			return (string) ( $this->record['file'] ?? '' );
		}

		/**
		 * Fingerprint of the order when the document was made.
		 *
		 * @return string
		 */
		public function get_signature() {
			return (string) ( $this->record['signature'] ?? '' );
		}

		/**
		 * Time of creation.
		 *
		 * @return int
		 */
		public function get_time() {
			return (int) ( $this->record['time'] ?? 0 );
		}

		/**
		 * ID of the document that replaced this one, 0 for none.
		 *
		 * @return int
		 */
		public function get_replaced_by() {
			return (int) ( $this->record['replaced_by'] ?? 0 );
		}

		/**
		 * What happened to the document, oldest first.
		 *
		 * @return array[] event, time, detail and user.
		 */
		public function get_history() {
			return (array) ( $this->record['history'] ?? array() );
		}
	}
}
