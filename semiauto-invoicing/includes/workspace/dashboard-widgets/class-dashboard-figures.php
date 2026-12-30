<?php
/**
 * Stored figures of the widgets on the WordPress dashboard.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Dashboard_Figures' ) ) {
	/**
	 * Counts what a widget shows and keeps it for a few minutes. It only reads orders and never changes one.
	 */
	class OG_PSR_Dashboard_Figures {

		/**
		 * Start of the option names, not autoloaded; the ID of the widget follows.
		 */
		const OPTION = 'ogpsr_dashboard_figures_';

		/**
		 * Seconds stored figures are used at most.
		 */
		const LIFETIME = 600;

		/**
		 * A calculation that took longer than this many seconds is not repeated with every new order.
		 */
		const SLOW = 2;

		/**
		 * Orders read per question.
		 */
		const LIMIT = 1000;

		/**
		 * Start of a period that ends today.
		 *
		 * @param int $days Number of days, today included.
		 * @return int Time.
		 */
		public static function get_start( $days ) {
			return ( new DateTimeImmutable( 'today', wp_timezone() ) )->modify( '-' . ( max( 1, (int) $days ) - 1 ) . ' days' )->getTimestamp();
		}

		/**
		 * Figures of a widget, from the store when no order changed since.
		 *
		 * @param OG_PSR_Dashboard_Widget $widget   Widget.
		 * @param int                     $days     Number of days.
		 * @param bool                    $is_fresh Whether to count again in any case.
		 * @return array{data: array, built: int}
		 */
		public static function get( OG_PSR_Dashboard_Widget $widget, $days, $is_fresh = false ) {
			$option  = self::OPTION . $widget->get_id();
			$version = (string) WC_Cache_Helper::get_transient_version( 'orders' );
			$key     = OG_PSR_VERSION . '|' . $days . '|' . wp_date( 'Y-m-d' );
			$stored  = get_option( $option );
			if ( ! $is_fresh && is_array( $stored ) && isset( $stored['data'], $stored['key'], $stored['built'], $stored['version'], $stored['took'] ) && $key === $stored['key'] && $stored['built'] > time() - self::LIFETIME && ( $version === $stored['version'] || $stored['took'] > self::SLOW ) ) {
				return $stored;
			}
			$start             = microtime( true );
			$figures           = array(
				'data'    => $widget->count( self::get_start( $days ) ),
				'key'     => $key,
				'version' => $version,
				'built'   => time(),
			);
			$figures['took'] = round( microtime( true ) - $start, 3 );
			update_option( $option, $figures, false );
			return $figures;
		}

		/**
		 * IDs of orders matching a query, newest first.
		 *
		 * @param array $query Arguments of wc_get_orders().
		 * @return array{0: int[], 1: bool} IDs, and whether there may be more.
		 */
		public static function find( array $query ) {
			$ids = array_map(
				'intval',
				(array) wc_get_orders(
					$query + array(
						'limit'   => self::LIMIT + 1,
						'orderby' => 'ID',
						'order'   => 'DESC',
						'return'  => 'ids',
					)
				)
			);
			return array( array_slice( $ids, 0, self::LIMIT ), count( $ids ) > self::LIMIT );
		}

		/**
		 * An empty entry for add().
		 *
		 * @return array{count: int, sums: array<string, float>}
		 */
		public static function get_empty() {
			return array(
				'count' => 0,
				'sums'  => array(),
			);
		}

		/**
		 * Counts one entry with its amount. Different currencies are never added together.
		 *
		 * @param array  $entry    Entry of get_empty().
		 * @param float  $amount   Amount.
		 * @param string $currency Currency.
		 */
		public static function add( array &$entry, $amount, $currency ) {
			++$entry['count'];
			$entry['sums'][ $currency ] = ( $entry['sums'][ $currency ] ?? 0 ) + (float) $amount;
		}

		/**
		 * Currencies named in a tile; the list behind it has all of them.
		 */
		const CURRENCIES = 3;

		/**
		 * Sums as text, the shop's own currency first.
		 *
		 * @param array<string, float> $sums Sums per currency.
		 * @return string Safe HTML, '' without a sum.
		 */
		public static function format_sums( array $sums ) {
			$own = get_woocommerce_currency();
			if ( isset( $sums[ $own ] ) ) {
				$sums = array( $own => $sums[ $own ] ) + $sums;
			}
			$parts = array();
			foreach ( array_slice( $sums, 0, self::CURRENCIES, true ) as $currency => $sum ) {
				$parts[] = OG_PSR_Section_Overview::format_price( $sum, (string) $currency );
			}
			$more = count( $sums ) - count( $parts );
			if ( $more > 0 ) {
				/* translators: %s: number of further currencies */
				$parts[] = esc_html( sprintf( _n( '+ %s more currency', '+ %s more currencies', $more, 'semiauto-invoicing' ), number_format_i18n( $more ) ) );
			}
			return implode( '<br>', $parts );
		}
	}
}
