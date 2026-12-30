<?php
/**
 * Table of the workspace lists.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Table' ) ) {
	/**
	 * Draws every list of the workspace: filter links, table and page links. On a phone each row becomes a card.
	 */
	class OG_PSR_Workspace_Table {

		/**
		 * Rows per page.
		 */
		const PER_PAGE = 20;

		/**
		 * Page number the address asks for, within the pages that exist.
		 *
		 * @param int $total Number of rows.
		 * @return int
		 */
		public static function get_page_number( $total ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only paging.
			$page = isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1;
			return min( max( 1, $page ), max( 1, (int) ceil( $total / self::PER_PAGE ) ) );
		}

		/**
		 * Search and period the address asks for.
		 *
		 * @return array{search?: string, period?: string} Only what is set.
		 */
		public static function get_filter() {
			$filter = array();
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only search of a list.
			$search = isset( $_GET['search'] ) && is_string( $_GET['search'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['search'] ) ) ) : '';
			$period = isset( $_GET['period'] ) && is_string( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : '';
			// phpcs:enable
			if ( '' !== $search ) {
				$filter['search'] = $search;
			}
			if ( isset( self::get_periods()[ $period ] ) ) {
				$filter['period'] = $period;
			}
			return $filter;
		}

		/**
		 * Periods to choose from.
		 *
		 * @return array<string, string>
		 */
		private static function get_periods() {
			return array(
				'month'        => __( 'This month', 'semiauto-invoicing' ),
				'last-month'   => __( 'Last month', 'semiauto-invoicing' ),
				'quarter'      => __( 'This quarter', 'semiauto-invoicing' ),
				'last-quarter' => __( 'Last quarter', 'semiauto-invoicing' ),
				'year'         => __( 'This year', 'semiauto-invoicing' ),
				'last-year'    => __( 'Last year', 'semiauto-invoicing' ),
			);
		}

		/**
		 * First moment of the chosen period and of the time after it, in the time zone of the shop, as UTC.
		 *
		 * @param string $period Period ID; the one of the address when it is left out.
		 * @return string[]|null Null without a period.
		 */
		public static function get_period_range( $period = '' ) {
			$period = '' !== $period ? $period : ( self::get_filter()['period'] ?? '' );
			if ( '' === $period ) {
				return null;
			}
			$today  = new DateTimeImmutable( 'today', wp_timezone() );
			$months = array(
				'month'   => 1,
				'quarter' => 3,
				'year'    => 12,
			)[ str_replace( 'last-', '', $period ) ];
			$first  = (int) ( floor( ( (int) $today->format( 'n' ) - 1 ) / $months ) * $months ) + 1;
			$start  = $today->setDate( (int) $today->format( 'Y' ), $first, 1 );
			if ( 0 === strpos( $period, 'last-' ) ) {
				$start = $start->modify( "-$months months" );
			}
			$utc = new DateTimeZone( 'UTC' );
			return array( $start->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $start->modify( "+$months months" )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ) );
		}

		/**
		 * Draws search and period above a list. It works without JavaScript.
		 *
		 * @param string $section Section ID.
		 * @param string $tab     Tab ID.
		 * @param string $hint    What can be searched for.
		 * @param string $count   The number of results in words.
		 */
		public static function render_search( $section, $tab, $hint, $count ) {
			$filter = self::get_filter();
			echo '<form class="ogpsr-ws-search" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" role="search">';
			echo '<input type="hidden" name="page" value="' . esc_attr( OG_PSR_Workspace_Menu::get_slug( $section ) ) . '"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
			echo '<input type="search" name="search" value="' . esc_attr( $filter['search'] ?? '' ) . '" placeholder="' . esc_attr( $hint ) . '" aria-label="' . esc_attr( $hint ) . '">';
			echo '<select name="period" aria-label="' . esc_attr__( 'Period', 'semiauto-invoicing' ) . '"><option value="">' . esc_html__( 'All dates', 'semiauto-invoicing' ) . '</option>';
			foreach ( self::get_periods() as $id => $label ) {
				echo '<option value="' . esc_attr( $id ) . '"' . selected( $filter['period'] ?? '', $id, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select><button type="submit" class="button">' . esc_html__( 'Search', 'semiauto-invoicing' ) . '</button>';
			if ( array() !== $filter ) {
				echo '<a href="' . esc_url( OG_PSR_Workspace_Page::get_url( $section, $tab ) ) . '">' . esc_html__( 'Show all', 'semiauto-invoicing' ) . '</a>';
			}
			echo '<span class="ogpsr-ws-search__total">' . esc_html( $count ) . '</span></form>';
		}

		/**
		 * Draws the filter links above a list.
		 *
		 * @param array  $filters Filters keyed by ID, each with label, count and url.
		 * @param string $active  Active filter.
		 */
		public static function render_filters( array $filters, $active ) {
			echo '<ul class="ogpsr-ws-filters">';
			foreach ( $filters as $id => $filter ) {
				echo '<li><a href="' . esc_url( $filter['url'] ) . '"' . ( $id === $active ? ' class="is-active" aria-current="true"' : '' ) . '>' . esc_html( $filter['label'] ) . ' <span>' . esc_html( number_format_i18n( $filter['count'] ) ) . '</span></a></li>';
			}
			echo '</ul>';
		}

		/**
		 * Draws a list.
		 *
		 * @param array<string, string> $columns Column names keyed by ID.
		 * @param array[]               $rows    Rows of this page: cells of safe HTML keyed by column ID.
		 * @param int                   $total   Number of rows on all pages.
		 * @param string                $url     Address of the list, for the page links.
		 */
		public static function render( array $columns, array $rows, $total, $url ) {
			echo '<div class="ogpsr-table-wrapper"><table class="ogpsr-modern-table"><thead><tr>';
			foreach ( $columns as $label ) {
				echo '<th scope="col">' . esc_html( $label ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $rows as $row ) {
				echo '<tr>';
				foreach ( $columns as $id => $label ) {
					echo '<td data-label="' . esc_attr( $label ) . '">' . wp_kses_post( (string) ( $row[ $id ] ?? '' ) ) . '</td>';
				}
				echo '</tr>';
			}
			echo '</tbody></table></div>';

			$pages = (int) ceil( $total / self::PER_PAGE );
			if ( $pages > 1 ) {
				$links = paginate_links(
					array(
						'base'      => add_query_arg( 'paged', '%#%', $url ),
						'format'    => '',
						'current'   => self::get_page_number( $total ),
						'total'     => $pages,
						'prev_text' => __( 'Previous', 'semiauto-invoicing' ),
						'next_text' => __( 'Next', 'semiauto-invoicing' ),
					)
				);
				echo '<nav class="ogpsr-ws-pages" aria-label="' . esc_attr__( 'Pages', 'semiauto-invoicing' ) . '">' . wp_kses_post( (string) $links ) . '</nav>';
			}
		}
	}
}
