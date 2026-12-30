<?php
/**
 * The SemiAuto Invoicing sidebar menu.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Menu' ) ) {
	/**
	 * Registers the menu, sends old account addresses to the new ones and links the settings with the dashboard.
	 */
	class OG_PSR_Workspace_Menu {

		/**
		 * Menu slug. It is the slug of the menu in Freemius, which adds its account pages to it.
		 */
		const SLUG = 'semiauto-invoicing';

		/**
		 * Capability of the pages, as for the WooCommerce settings.
		 */
		const CAPABILITY = 'manage_woocommerce';

		/**
		 * Account pages Freemius had below WooCommerce up to version 8.9.0.
		 */
		const MOVED_PAGES = array( 'account', 'contact', 'pricing', 'affiliation', 'addons' );

		/**
		 * Screen IDs of the workspace pages.
		 *
		 * @var string[]
		 */
		private static $screens = array();

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 60 );
			add_action( 'admin_page_access_denied', array( __CLASS__, 'redirect_moved_page' ) );
			add_action( 'wp_admin_page_not_found', array( __CLASS__, 'redirect_moved_page' ) ); // Unknown pages since WordPress 7.2.
			add_action( 'woocommerce_settings_tabs_pdf_smart_receipts', array( __CLASS__, 'render_settings_link' ), 5 );
		}

		/**
		 * Page slug of a section.
		 *
		 * @param string $id Section ID.
		 * @return string
		 */
		public static function get_slug( $id ) {
			return OG_PSR_Workspace_Registry::HOME === $id ? self::SLUG : self::SLUG . '-' . $id;
		}

		/**
		 * Screen IDs of the workspace pages.
		 *
		 * @return string[]
		 */
		public static function get_screens() {
			return self::$screens;
		}

		/**
		 * Adds the menu, its sections and its links.
		 */
		public static function register_menu() {
			$name  = __( 'SemiAuto Invoicing', 'semiauto-invoicing' );
			$first = true;
			$total = 0;
			foreach ( OG_PSR_Workspace_Registry::get_sections() as $id => $section ) {
				$render = static function () use ( $section ) {
					OG_PSR_Workspace_Page::render( $section );
				};
				$count  = current_user_can( self::CAPABILITY ) ? (int) $section->get_menu_count() : 0;
				$total += $count;
				if ( $first ) {
					self::$screens[] = (string) add_menu_page( $name, $name, self::CAPABILITY, self::SLUG, $render, 'dashicons-media-document', '55.6' );
					$first           = false;
				}
				self::$screens[] = (string) add_submenu_page( self::SLUG, $section->get_title() . ' &ndash; ' . $name, esc_html( $section->get_title() ) . self::get_count_html( $count ), self::CAPABILITY, self::get_slug( $id ), self::get_slug( $id ) === self::SLUG ? '' : $render );
			}
			if ( $first ) {
				return; // No section, no menu.
			}
			self::add_menu_count( $total );
			self::$screens = array_values( array_unique( array_filter( self::$screens ) ) );
			foreach ( OG_PSR_Workspace_Registry::get_links() as $link ) {
				add_submenu_page( self::SLUG, $link['label'], esc_html( $link['label'] ), self::CAPABILITY, $link['url'] );
			}
		}

		/**
		 * Counter behind a menu entry, as WordPress shows it for updates and comments.
		 *
		 * @param int $count Number.
		 * @return string HTML.
		 */
		private static function get_count_html( $count ) {
			return $count > 0 ? ' <span class="awaiting-mod count-' . (int) $count . '"><span class="pending-count">' . esc_html( number_format_i18n( $count ) ) . '</span></span>' : '';
		}

		/**
		 * Shows the counter on the menu itself. It is added after the menu was registered: WordPress builds the screen
		 * IDs from the registered name, which must not change with the number.
		 *
		 * @param int $count Number.
		 */
		private static function add_menu_count( $count ) {
			global $menu;
			foreach ( (array) $menu as $position => $entry ) {
				if ( $count > 0 && self::SLUG === ( $entry[2] ?? '' ) ) {
					// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Counter on the plugin's own entry; WordPress has no function for it.
					$menu[ $position ][0] .= self::get_count_html( $count );
				}
			}
		}

		/**
		 * Opens an account page at its new address when an old link or bookmark is used.
		 */
		public static function redirect_moved_page() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing of an old address.
			$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			if ( 0 !== strpos( $page, 'wc-settings-' ) ) {
				return;
			}
			$moved = substr( $page, strlen( 'wc-settings-' ) );
			if ( ! in_array( $moved, self::MOVED_PAGES, true ) ) {
				return;
			}
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '-' . $moved ) );
			exit;
		}

		/**
		 * One line above the tabs of the WooCommerce settings that leads to the dashboard.
		 */
		public static function render_settings_link() {
			if ( ! current_user_can( self::CAPABILITY ) ) {
				return;
			}
			echo '<div class="ogpsr-ws-bar"><span class="dashicons dashicons-dashboard" aria-hidden="true"></span>';
			echo '<span class="ogpsr-ws-bar__text">' . esc_html__( 'See what is unpaid and what needs your attention on the dashboard.', 'semiauto-invoicing' ) . '</span>';
			echo '<a class="button" href="' . esc_url( OG_PSR_Workspace_Page::get_url() ) . '">' . esc_html__( 'Open dashboard', 'semiauto-invoicing' ) . '</a></div>';
		}
	}
}
