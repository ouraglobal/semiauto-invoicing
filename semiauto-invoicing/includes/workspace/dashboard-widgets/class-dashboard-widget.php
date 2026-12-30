<?php
/**
 * One widget on the WordPress dashboard.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Dashboard_Widget' ) ) {
	/**
	 * Base of the widgets: what each one counts and shows, and the parts they share.
	 */
	abstract class OG_PSR_Dashboard_Widget {

		/**
		 * ID, lowercase letters only.
		 *
		 * @return string
		 */
		abstract public function get_id();

		/**
		 * Title.
		 *
		 * @return string
		 */
		abstract public function get_title();

		/**
		 * Counts what is stored for a few minutes.
		 *
		 * @param int $from Start of the period.
		 * @return array
		 */
		abstract public function count( $from );

		/**
		 * Draws the content.
		 *
		 * @param array $data Result of count().
		 * @param int   $days Days of the period.
		 */
		abstract public function render( array $data, $days );

		/**
		 * Links below the content: address => text.
		 *
		 * @return array<string, string>
		 */
		abstract public function get_links();

		/**
		 * "Last 30 days".
		 *
		 * @param int $days Days.
		 * @return string
		 */
		public static function get_period_label( $days ) {
			/* translators: %s: number of days */
			return sprintf( _n( 'Last %s day', 'Last %s days', $days, 'semiauto-invoicing' ), number_format_i18n( $days ) );
		}

		/**
		 * Draws numbers side by side; each one opens its list.
		 *
		 * @param array[] $tiles Each with label, number, url, and optionally detail (safe HTML), tone (error|warning) and limited.
		 */
		protected static function render_tiles( array $tiles ) {
			echo '<ul class="ogpsr-dw-tiles ogpsr-dw-tiles--' . esc_attr( (string) count( $tiles ) ) . '">';
			foreach ( $tiles as $tile ) {
				$tone = $tile['number'] > 0 && ! empty( $tile['tone'] ) ? ' ogpsr-dw-tile--' . $tile['tone'] : '';
				echo '<li><a class="ogpsr-dw-tile' . esc_attr( $tone ) . '" href="' . esc_url( $tile['url'] ) . '">';
				echo '<span class="ogpsr-dw-tile__label">' . esc_html( $tile['label'] ) . '</span>';
				echo '<strong>' . esc_html( number_format_i18n( $tile['number'] ) . ( empty( $tile['limited'] ) ? '' : '+' ) ) . '</strong>';
				if ( '' !== (string) ( $tile['detail'] ?? '' ) ) {
					echo '<span class="ogpsr-dw-tile__detail">' . wp_kses_post( $tile['detail'] ) . '</span>';
				}
				echo '</a></li>';
			}
			echo '</ul>';
		}

		/**
		 * Draws lines below a small heading; nothing without lines.
		 *
		 * @param string  $title Heading.
		 * @param array[] $rows  Each with text, and optionally icon, url, new_tab, value and state (tone ok|warning|error|neutral, text).
		 */
		protected static function render_rows( $title, array $rows ) {
			if ( ! $rows ) {
				return;
			}
			echo '<h3>' . esc_html( $title ) . '</h3><ul class="ogpsr-dw-rows">';
			foreach ( $rows as $row ) {
				echo '<li>';
				if ( ! empty( $row['icon'] ) ) {
					echo '<span class="dashicons ' . esc_attr( $row['icon'] ) . '" aria-hidden="true"></span>';
				}
				echo '<span class="ogpsr-dw-rows__text">';
				if ( ! empty( $row['url'] ) ) {
					echo '<a href="' . esc_url( $row['url'] ) . '"' . ( empty( $row['new_tab'] ) ? '' : ' target="_blank" rel="noopener"' ) . '>' . esc_html( $row['text'] ) . '</a>';
				} else {
					echo esc_html( $row['text'] );
				}
				echo '</span>';
				if ( isset( $row['value'] ) ) {
					echo '<strong>' . esc_html( is_int( $row['value'] ) ? number_format_i18n( $row['value'] ) : $row['value'] ) . '</strong>';
				}
				if ( ! empty( $row['state'] ) ) {
					echo '<span class="ogpsr-dw-state ogpsr-dw-state--' . esc_attr( $row['state'][0] ) . '">' . esc_html( $row['state'][1] ) . '</span>';
				}
				echo '</li>';
			}
			echo '</ul>';
		}
	}
}
