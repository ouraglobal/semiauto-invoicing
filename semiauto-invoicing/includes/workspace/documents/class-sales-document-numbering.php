<?php
/**
 * Numbers of the sales documents.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document_Numbering' ) ) {
	/**
	 * One series per document type, apart from the invoice numbers. The database decides who gets a number, so two
	 * documents created at the same moment never share one.
	 */
	class OG_PSR_Sales_Document_Numbering {

		/**
		 * Digits a number is filled up to.
		 */
		const DIGITS = 4;

		/**
		 * Seconds after which a lock of a request that ended early is ignored.
		 */
		const LOCK_TIME = 120;

		/**
		 * Takes the next number of a type.
		 *
		 * @param OG_PSR_Sales_Document_Type $type Type.
		 * @return string
		 * @throws RuntimeException When the database does not accept a number.
		 */
		public static function take( OG_PSR_Sales_Document_Type $type ) {
			$name = $type->get_option_name( 'next' );
			for ( $try = 0; $try < 5000; $try++ ) {
				$next = self::read( $name );
				if ( null === $next ) {
					self::insert( $name, '1' );
					$next = self::read( $name );
				}
				if ( null === $next ) {
					break;
				}
				$value = max( 1, (int) $next );
				if ( ! self::swap( $name, $next, (string) ( $value + 1 ) ) ) {
					continue; // Another request took this number.
				}
				$number = self::format( $type, $value );
				if ( ! OG_PSR_Sales_Document_Store::has_number( $number ) ) {
					return $number;
				}
			}
			throw new RuntimeException( esc_html__( 'No document number could be reserved in the database.', 'semiauto-invoicing' ) );
		}

		/**
		 * Gives a number back that no document uses, unless a later one was already taken.
		 *
		 * @param OG_PSR_Sales_Document_Type $type   Type.
		 * @param string                     $number Number.
		 */
		public static function give_back( OG_PSR_Sales_Document_Type $type, $number ) {
			$name = $type->get_option_name( 'next' );
			$next = (int) self::read( $name );
			if ( $next > 1 && self::format( $type, $next - 1 ) === $number ) {
				self::swap( $name, (string) $next, (string) ( $next - 1 ) );
			}
		}

		/**
		 * Number as printed.
		 *
		 * @param OG_PSR_Sales_Document_Type $type  Type.
		 * @param int                        $value Number in the series.
		 * @return string
		 */
		public static function format( OG_PSR_Sales_Document_Type $type, $value ) {
			return $type->get_setting( 'prefix' ) . str_pad( (string) $value, self::DIGITS, '0', STR_PAD_LEFT );
		}

		/**
		 * Reserves a task for this request; waits a few seconds when another request has it.
		 *
		 * @param string $task Task.
		 * @return bool
		 */
		public static function lock( $task ) {
			$name = 'ogpsr_sales_lock_' . $task;
			for ( $try = 0; $try < 60; $try++ ) {
				if ( self::insert( $name, (string) time() ) ) {
					return true;
				}
				$since = self::read( $name );
				if ( null !== $since && (int) $since < time() - self::LOCK_TIME && self::swap( $name, $since, (string) time() ) ) {
					return true;
				}
				usleep( 250000 );
			}
			return false;
		}

		/**
		 * Releases a task.
		 *
		 * @param string $task Task.
		 */
		public static function unlock( $task ) {
			global $wpdb;
			$name = 'ogpsr_sales_lock_' . $task;
			$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Lock row, never cached.
		}

		/**
		 * Value in the database; the option cache of this request may be out of date.
		 *
		 * @param string $name Option name.
		 * @return string|null
		 */
		private static function read( $name ) {
			global $wpdb;
			return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- See above.
		}

		/**
		 * Adds a row. Only one of several requests succeeds.
		 *
		 * @param string $name  Option name.
		 * @param string $value Value.
		 * @return bool
		 */
		private static function insert( $name, $value ) {
			global $wpdb;
			$done = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} ( option_name, option_value, autoload ) VALUES ( %s, %s, 'off' )", $name, $value ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- add_option() overwrites a row added by another request.
			self::forget( $name );
			return 1 === (int) $done;
		}

		/**
		 * Changes a value only when it still is the expected one.
		 *
		 * @param string $name     Option name.
		 * @param string $expected Value read before.
		 * @param string $value    New value.
		 * @return bool
		 */
		private static function swap( $name, $expected, $value ) {
			global $wpdb;
			$done = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s", $value, $name, $expected ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- update_option() cannot compare.
			self::forget( $name );
			return 1 === (int) $done;
		}

		/**
		 * Clears the option cache after a direct change.
		 *
		 * @param string $name Option name.
		 */
		private static function forget( $name ) {
			wp_cache_delete( $name, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			wp_cache_delete( 'alloptions', 'options' );
		}
	}
}
