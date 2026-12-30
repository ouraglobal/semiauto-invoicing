<?php
/**
 * Page frame of the workspace.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Page' ) ) {
	/**
	 * Draws title, tabs and content of every section, so all pages look the same, and the parts they share.
	 */
	class OG_PSR_Workspace_Page {

		/**
		 * Address of a section, tab or filtered list.
		 *
		 * @param string $section Section ID.
		 * @param string $tab     Tab ID, '' for the first tab.
		 * @param array  $args    Further query arguments.
		 * @return string
		 */
		public static function get_url( $section = OG_PSR_Workspace_Registry::HOME, $tab = '', array $args = array() ) {
			$query = array( 'page' => OG_PSR_Workspace_Menu::get_slug( $section ) );
			if ( '' !== $tab ) {
				$query['tab'] = $tab;
			}
			return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', array_merge( $query, $args ) ) ), admin_url( 'admin.php' ) );
		}

		/**
		 * The tab the address asks for, else the first one.
		 *
		 * @param array[] $tabs Tabs of the section.
		 * @return string
		 */
		public static function get_active_tab( array $tabs ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only choice of the tab.
			$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
			return isset( $tabs[ $tab ] ) ? $tab : (string) array_key_first( $tabs );
		}

		/**
		 * Draws a section.
		 *
		 * @param OG_PSR_Workspace_Section $section Section.
		 */
		public static function render( OG_PSR_Workspace_Section $section ) {
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				wp_die( esc_html__( 'You are not allowed to open this page.', 'semiauto-invoicing' ), '', array( 'response' => 403 ) );
			}
			$tabs   = $section->get_tabs();
			$active = self::get_active_tab( $tabs );

			echo '<div class="wrap ogpsr-workspace">';
			echo '<div class="ogpsr-ws-head"><div><h1>' . esc_html( $section->get_title() ) . '</h1><p>' . esc_html( $section->get_description() ) . '</p></div>';
			echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=pdf_smart_receipts' ) ) . '">' . esc_html__( 'Invoicing settings', 'semiauto-invoicing' ) . '</a></div>';
			echo '<hr class="wp-header-end">';

			echo '<nav class="ogpsr-section-nav" aria-label="' . esc_attr( $section->get_title() ) . '">';
			foreach ( $tabs as $id => $tab ) {
				$is_active = $id === $active;
				$count     = (int) ( $tab['count'] ?? 0 );
				echo '<a href="' . esc_url( self::get_url( $section->get_id(), (string) $id ) ) . '" class="ogpsr-section-tab' . ( $is_active ? ' ogpsr-section-tab--active' : '' ) . '"' . ( $is_active ? ' aria-current="page"' : '' ) . '>';
				echo '<span class="dashicons ' . esc_attr( $tab['icon'] ) . '" aria-hidden="true"></span><span>' . esc_html( $tab['label'] );
				if ( $count > 0 ) {
					echo ' <span class="ogpsr-section-tab__badge">' . esc_html( number_format_i18n( $count ) ) . '</span>';
				}
				echo '</span></a>';
			}
			echo '</nav>';

			if ( isset( $tabs[ $active ] ) ) {
				call_user_func( $tabs[ $active ]['render'] );
			}
			echo '</div>';
		}

		/**
		 * Opens a white card.
		 *
		 * @param string $title Title.
		 * @param string $icon  Dashicon class.
		 * @param string $url   Optional address of the whole list.
		 */
		public static function open_card( $title, $icon, $url = '' ) {
			echo '<section class="ogpsr-white-box"><h2 class="ogpsr-ws-card-title"><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>' . esc_html( $title );
			if ( '' !== $url ) {
				/* translators: %s: name of the list, for screen readers */
				echo '<a href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( 'See all: %s', 'semiauto-invoicing' ), $title ) ) . '">' . esc_html__( 'See all', 'semiauto-invoicing' ) . '</a>';
			}
			echo '</h2>';
		}

		/**
		 * Closes a white card.
		 */
		public static function close_card() {
			echo '</section>';
		}

		/**
		 * One line of a card: icon, title, detail and a button or badge.
		 *
		 * @param array $item title, detail, icon; optional tone (late|soon), url and button, badge (tone, label).
		 */
		public static function render_item( array $item ) {
			$tone  = in_array( $item['tone'] ?? '', array( 'late', 'soon' ), true ) ? ' ogpsr-ws-item--' . $item['tone'] : '';
			$url   = (string) ( $item['url'] ?? '' );
			$tone .= '' !== $url && ! empty( $item['button'] ) ? ' ogpsr-ws-item--action' : '';
			echo '<div class="ogpsr-ws-item' . esc_attr( $tone ) . '"><span class="dashicons ' . esc_attr( $item['icon'] ) . '" aria-hidden="true"></span>';
			echo '<div class="ogpsr-ws-item__text"><strong>';
			if ( '' !== $url && empty( $item['button'] ) ) {
				echo '<a href="' . esc_url( $url ) . '"' . ( empty( $item['new_tab'] ) ? '' : ' target="_blank" rel="noopener"' ) . '>' . esc_html( $item['title'] ) . '</a>';
			} else {
				echo esc_html( $item['title'] );
			}
			echo '</strong><span>' . esc_html( $item['detail'] ) . '</span></div>';
			if ( '' !== $url && ! empty( $item['button'] ) ) {
				echo '<a class="button" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $item['button'] . ': ' . $item['title'] ) . '">' . esc_html( $item['button'] ) . '</a>';
			}
			if ( ! empty( $item['badge'] ) ) {
				echo wp_kses_post( self::get_badge( $item['badge'][0], $item['badge'][1] ) );
			}
			echo '</div>';
		}

		/**
		 * Status badge.
		 *
		 * @param string $tone  ok, warning, info, error or neutral.
		 * @param string $label Text.
		 * @return string HTML.
		 */
		public static function get_badge( $tone, $label ) {
			return '<span class="ogpsr-status-badge ogpsr-status-badge--' . esc_attr( $tone ) . '">' . esc_html( $label ) . '</span>';
		}

		/**
		 * Message of an empty list.
		 *
		 * @param string $icon Dashicon class.
		 * @param string $text Text.
		 */
		public static function render_empty( $icon, $text ) {
			echo '<div class="ogpsr-empty-state"><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span><p>' . esc_html( $text ) . '</p></div>';
		}
	}
}
