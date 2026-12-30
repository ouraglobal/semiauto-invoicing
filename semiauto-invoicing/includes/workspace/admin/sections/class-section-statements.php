<?php
/**
 * Tab "Statements" of the payments: what a customer statement does.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Section_Statements' ) ) {
	/**
	 * Static description of the customer statements. It joins the section "Payments" through the filter of its tabs.
	 */
	class OG_PSR_Section_Statements {

		/**
		 * Hook.
		 */
		public static function init() {
			add_filter( 'ogpsr_workspace_tabs', array( __CLASS__, 'add_tab' ), 20, 2 );
		}

		/**
		 * Adds the tab before "Create document".
		 *
		 * @param array[] $tabs Tabs.
		 * @param string  $id   Section ID.
		 * @return array[]
		 */
		public static function add_tab( $tabs, $id ) {
			if ( 'payments' !== $id ) {
				return $tabs;
			}
			$sorted = array();
			foreach ( (array) $tabs as $key => $tab ) {
				if ( 'create' === $key ) {
					$sorted['statements'] = array(
						'label'  => __( 'Statements', 'semiauto-invoicing' ),
						'icon'   => 'dashicons-list-view',
						'render' => array( __CLASS__, 'render' ),
					);
				}
				$sorted[ $key ] = $tab;
			}
			return $sorted;
		}

		/**
		 * The description.
		 */
		public static function render() {
			$features = array(
				__( 'All invoices, credit notes and payments of a customer in one period, on one page', 'semiauto-invoicing' ),
				__( 'Opening amount, every movement with its invoice number, and what is open at the end', 'semiauto-invoicing' ),
				__( 'A list of the open invoices with due date and days overdue', 'semiauto-invoicing' ),
				__( 'Taken from your orders and refunds; several currencies are kept apart', 'semiauto-invoicing' ),
				__( 'Check it first, then send it by e-mail with links to pay online', 'semiauto-invoicing' ),
			);
			echo '<div class="ogpsr-showcase-banner"><div class="ogpsr-showcase-banner__glow"></div><div class="ogpsr-showcase-banner__content">';
			echo '<div class="ogpsr-showcase-banner__header"><span class="dashicons dashicons-list-view ogpsr-showcase-banner__icon" aria-hidden="true"></span><div>';
			echo '<h2 class="ogpsr-showcase-banner__title">' . esc_html__( 'Customer statements', 'semiauto-invoicing' ) . '</h2>';
			echo '<p class="ogpsr-showcase-banner__subtitle">' . esc_html__( 'Show a customer what was charged, what was paid and what is still open. Part of the Premium version.', 'semiauto-invoicing' ) . '</p></div></div>';
			echo '<ul class="ogpsr-showcase-banner__features ogpsr-showcase-banner__feature-list">';
			foreach ( $features as $feature ) {
				echo '<li><span class="dashicons dashicons-yes-alt ogpsr-showcase-banner__check ogpsr-text-success" aria-hidden="true"></span> ' . esc_html( $feature ) . '</li>';
			}
			echo '</ul><div class="ogpsr-showcase-banner__action ogpsr-showcase-banner__footer"><a href="' . esc_url( ogpsr_fs()->get_upgrade_url() ) . '" class="button button-primary button-hero ogpsr-showcase-banner__btn"><span class="dashicons dashicons-star-filled ogpsr-v-middle" aria-hidden="true"></span> ' . esc_html__( 'Explore Pro Features', 'semiauto-invoicing' ) . '</a></div></div></div>';
		}
	}
}
