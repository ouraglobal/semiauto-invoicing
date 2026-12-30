<?php
/**
 * Base class of a workspace section.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Section' ) ) {
	/**
	 * One entry of the sidebar menu with its tab pages. A section registers itself with the filter
	 * ogpsr_workspace_sections; the page frame draws its title and tabs.
	 */
	abstract class OG_PSR_Workspace_Section {

		/**
		 * Section ID, part of the page address.
		 *
		 * @return string
		 */
		abstract public function get_id();

		/**
		 * Name in the menu and page title.
		 *
		 * @return string
		 */
		abstract public function get_title();

		/**
		 * One sentence below the title.
		 *
		 * @return string
		 */
		abstract public function get_description();

		/**
		 * Tab pages in order.
		 *
		 * @return array<string, array{label: string, icon: string, render: callable, count?: int}>
		 */
		abstract protected function get_own_tabs();

		/**
		 * Number shown behind the menu entry; 0 shows none.
		 *
		 * @return int
		 */
		public function get_menu_count() {
			return 0;
		}

		/**
		 * Tab pages including those added by others.
		 *
		 * @return array<string, array>
		 */
		final public function get_tabs() {
			/**
			 * Filters the tab pages of a workspace section.
			 *
			 * @param array[]                  $tabs    Tabs keyed by ID, each with label, icon, render and optionally count.
			 * @param string                   $id      Section ID.
			 * @param OG_PSR_Workspace_Section $section Section.
			 */
			$tabs = (array) apply_filters( 'ogpsr_workspace_tabs', $this->get_own_tabs(), $this->get_id(), $this );
			return array_filter(
				$tabs,
				static function ( $tab ) {
					return is_array( $tab ) && isset( $tab['label'], $tab['icon'], $tab['render'] ) && is_callable( $tab['render'] );
				}
			);
		}
	}
}
