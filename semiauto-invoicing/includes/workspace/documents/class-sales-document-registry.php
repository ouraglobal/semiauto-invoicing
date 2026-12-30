<?php
/**
 * List of the sales document types.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document_Registry' ) ) {
	/**
	 * Collects the document types other classes register.
	 */
	class OG_PSR_Sales_Document_Registry {

		/**
		 * Types keyed by ID.
		 *
		 * @var OG_PSR_Sales_Document_Type[]|null
		 */
		private static $types = null;

		/**
		 * Registers the plugin's own types and starts all types.
		 */
		public static function init() {
			add_filter( 'ogpsr_sales_document_types', array( __CLASS__, 'add_own_types' ), 5 );
			add_action( 'init', array( __CLASS__, 'start_types' ), 5 );
			add_filter( 'ogpsr_problem_document_label', array( __CLASS__, 'name_problem' ), 10, 2 );
		}

		/**
		 * Name of a document type in the list of problems and in the problem e-mail.
		 *
		 * @param string $label  Name so far.
		 * @param string $format Document format.
		 * @return string
		 */
		public static function name_problem( $label, $format ) {
			$type = 0 === strpos( (string) $format, 'sales-' ) ? self::get( substr( $format, 6 ) ) : null;
			return $type ? $type->get_label() : $label;
		}

		/**
		 * Adds the types of this folder.
		 *
		 * @param OG_PSR_Sales_Document_Type[] $types Types.
		 * @return OG_PSR_Sales_Document_Type[]
		 */
		public static function add_own_types( $types ) {
			$types   = (array) $types;
			$types[] = new OG_PSR_Type_Receipt();
			return $types;
		}

		/**
		 * Lets every type add its own hooks.
		 */
		public static function start_types() {
			foreach ( self::get_types() as $type ) {
				$type->start();
			}
		}

		/**
		 * All types, keyed by ID.
		 *
		 * @return array<string, OG_PSR_Sales_Document_Type>
		 */
		public static function get_types() {
			if ( null === self::$types ) {
				self::$types = array();
				/**
				 * Filters the types of sales documents.
				 *
				 * @param OG_PSR_Sales_Document_Type[] $types Types.
				 */
				foreach ( (array) apply_filters( 'ogpsr_sales_document_types', array() ) as $type ) {
					if ( $type instanceof OG_PSR_Sales_Document_Type ) {
						self::$types[ $type->get_id() ] = $type;
					}
				}
			}
			return self::$types;
		}

		/**
		 * One type.
		 *
		 * @param string $id Type ID.
		 * @return OG_PSR_Sales_Document_Type|null
		 */
		public static function get( $id ) {
			return self::get_types()[ (string) $id ] ?? null;
		}
	}
}
