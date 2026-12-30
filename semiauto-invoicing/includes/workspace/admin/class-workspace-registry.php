<?php
/**
 * List of the workspace sections and menu links.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Registry' ) ) {
	/**
	 * Collects the sections and links other classes register.
	 */
	class OG_PSR_Workspace_Registry {

		/**
		 * ID of the first section; it opens with the menu itself.
		 */
		const HOME = 'dashboard';

		/**
		 * Registers the plugin's own sections.
		 */
		public static function init() {
			add_filter( 'ogpsr_workspace_sections', array( __CLASS__, 'add_own_sections' ), 5 );
		}

		/**
		 * Adds the sections of this folder.
		 *
		 * @param OG_PSR_Workspace_Section[] $sections Sections.
		 * @return OG_PSR_Workspace_Section[]
		 */
		public static function add_own_sections( $sections ) {
			$sections   = (array) $sections;
			$sections[] = new OG_PSR_Section_Overview();
			$sections[] = new OG_PSR_Section_Documents();
			return $sections;
		}

		/**
		 * Sections in menu order, keyed by ID.
		 *
		 * @return array<string, OG_PSR_Workspace_Section>
		 */
		public static function get_sections() {
			/**
			 * Filters the sections of the SemiAuto Invoicing menu.
			 *
			 * @param OG_PSR_Workspace_Section[] $sections Sections in menu order.
			 */
			$list     = (array) apply_filters( 'ogpsr_workspace_sections', array() );
			$sections = array();
			foreach ( $list as $section ) {
				if ( $section instanceof OG_PSR_Workspace_Section ) {
					$sections[ sanitize_key( $section->get_id() ) ] = $section;
				}
			}
			return $sections;
		}

		/**
		 * Links below the sections, to pages that already exist.
		 *
		 * @return array<string, array{label: string, url: string}> URL relative to wp-admin.
		 */
		public static function get_links() {
			$links = array(
				'settings' => array(
					'label' => __( 'Settings', 'semiauto-invoicing' ),
					'url'   => 'admin.php?page=wc-settings&tab=pdf_smart_receipts',
				),
			);
			/**
			 * Filters the links of the SemiAuto Invoicing menu.
			 *
			 * @param array[] $links Links keyed by ID, each with label and url (relative to wp-admin).
			 */
			$links = (array) apply_filters( 'ogpsr_workspace_links', $links );
			return array_filter(
				$links,
				static function ( $link ) {
					return is_array( $link ) && ! empty( $link['label'] ) && ! empty( $link['url'] );
				}
			);
		}
	}
}
