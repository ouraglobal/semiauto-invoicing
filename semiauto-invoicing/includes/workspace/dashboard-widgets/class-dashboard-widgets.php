<?php
/**
 * Widgets on the WordPress dashboard.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Dashboard_Widgets' ) ) {
	/**
	 * Registers the widgets with WordPress, which lets every user hide, close and move each one. The page prints only an
	 * empty frame; the figures follow after it, so the dashboard opens as fast as before.
	 */
	class OG_PSR_Dashboard_Widgets {

		/**
		 * Start of the widget IDs in WordPress.
		 */
		const PREFIX = 'ogpsr_dashboard_';

		/**
		 * AJAX action and nonce.
		 */
		const ACTION = 'ogpsr_dashboard_widget';

		/**
		 * Option with the days of each widget.
		 */
		const OPTION = 'ogpsr_dashboard_widget_days';

		/**
		 * Periods in days, and the one used until another is chosen.
		 */
		const PERIODS    = array( 7, 30, 90 );
		const USUAL_DAYS = 30;

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'wp_dashboard_setup', array( __CLASS__, 'register' ) );
			add_action( 'wp_ajax_' . self::ACTION, array( __CLASS__, 'send' ) );
		}

		/**
		 * All widgets.
		 *
		 * @return array<string, OG_PSR_Dashboard_Widget>
		 */
		private static function get_widgets() {
			/**
			 * Filters the widgets on the WordPress dashboard.
			 *
			 * @param OG_PSR_Dashboard_Widget[] $widgets Widgets.
			 */
			$list    = (array) apply_filters( 'ogpsr_dashboard_widgets', array( new OG_PSR_Dashboard_Documents(), new OG_PSR_Dashboard_Quotes() ) );
			$widgets = array();
			foreach ( $list as $widget ) {
				if ( $widget instanceof OG_PSR_Dashboard_Widget ) {
					$widgets[ $widget->get_id() ] = $widget;
				}
			}
			return $widgets;
		}

		/**
		 * Adds the widgets for users who manage orders. Users who may edit the dashboard get "Configure" for the period.
		 */
		public static function register() {
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) ) {
				return;
			}
			foreach ( self::get_widgets() as $id => $widget ) {
				wp_add_dashboard_widget( self::PREFIX . $id, esc_html( $widget->get_title() ), array( __CLASS__, 'render_frame' ), array( __CLASS__, 'configure' ), array( 'widget' => $id ) );
			}
		}

		/**
		 * Days a widget covers.
		 *
		 * @param string $id Widget ID.
		 * @return int
		 */
		public static function get_days( $id ) {
			$stored = get_option( self::OPTION );
			$days   = is_array( $stored ) ? (int) ( $stored[ $id ] ?? 0 ) : 0;
			return in_array( $days, self::PERIODS, true ) ? $days : self::USUAL_DAYS;
		}

		/**
		 * Frame of a widget; the script fills it.
		 *
		 * @param mixed $screen Not used by the dashboard.
		 * @param array $box    Widget with its arguments.
		 */
		public static function render_frame( $screen, $box ) {
			$id = (string) ( $box['args']['widget'] ?? '' );
			echo '<div class="ogpsr-dw" data-widget="' . esc_attr( $id ) . '" data-nonce="' . esc_attr( wp_create_nonce( self::ACTION ) ) . '" data-error="' . esc_attr__( 'The figures could not be loaded.', 'semiauto-invoicing' ) . '" data-retry="' . esc_attr__( 'Try again', 'semiauto-invoicing' ) . '" aria-live="polite">';
			echo '<p class="ogpsr-dw-wait hide-if-no-js">' . esc_html__( 'Loading&hellip;', 'semiauto-invoicing' ) . '</p>';
			echo '<p class="hide-if-js"><a href="' . esc_url( OG_PSR_Workspace_Page::get_url() ) . '">' . esc_html__( 'Open the dashboard of SemiAuto Invoicing', 'semiauto-invoicing' ) . '</a></p></div>';
		}

		/**
		 * Sends the content of one widget.
		 */
		public static function send() {
			check_ajax_referer( self::ACTION, 'nonce' );
			$id      = isset( $_POST['widget'] ) && is_string( $_POST['widget'] ) ? sanitize_key( wp_unslash( $_POST['widget'] ) ) : '';
			$widgets = self::get_widgets();
			if ( ! current_user_can( OG_PSR_Workspace_Menu::CAPABILITY ) || ! isset( $widgets[ $id ] ) ) {
				wp_send_json_error( null, 403 );
			}
			wp_send_json_success( array( 'html' => self::get_content( $widgets[ $id ], ! empty( $_POST['refresh'] ) ) ) );
		}

		/**
		 * Content of a widget.
		 *
		 * @param OG_PSR_Dashboard_Widget $widget   Widget.
		 * @param bool                    $is_fresh Whether to count again in any case.
		 * @return string Safe HTML.
		 */
		private static function get_content( OG_PSR_Dashboard_Widget $widget, $is_fresh ) {
			$days    = self::get_days( $widget->get_id() );
			$figures = OG_PSR_Dashboard_Figures::get( $widget, $days, $is_fresh );
			ob_start();
			$widget->render( $figures['data'], $days );
			echo '<p class="ogpsr-dw-foot">';
			foreach ( $widget->get_links() as $url => $text ) {
				echo '<a href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
			}
			/* translators: %s: time */
			echo '<span class="ogpsr-dw-foot__time">' . esc_html( sprintf( __( 'As of %s', 'semiauto-invoicing' ), wp_date( get_option( 'time_format' ), $figures['built'] ) ) ) . '</span>';
			echo '<button type="button" class="button-link ogpsr-dw-refresh">' . esc_html__( 'Refresh', 'semiauto-invoicing' ) . '</button></p>';
			return (string) ob_get_clean();
		}

		/**
		 * "Configure": the period. WordPress draws the form around it and checks its nonce and the right to edit the
		 * dashboard before it calls this to save.
		 *
		 * @param mixed $value Not used by the dashboard.
		 * @param array $box   Widget with its arguments.
		 */
		public static function configure( $value, $box ) {
			$id = str_replace( self::PREFIX, '', sanitize_key( (string) ( $box['id'] ?? '' ) ) );
			if ( isset( $_POST['widget_id'], $_POST['ogpsr_dashboard_days'] ) && self::PREFIX . $id === $_POST['widget_id'] ) {
				check_admin_referer( 'edit-dashboard-widget_' . self::PREFIX . $id, 'dashboard-widget-nonce' );
				$days = absint( wp_unslash( $_POST['ogpsr_dashboard_days'] ) );
				if ( in_array( $days, self::PERIODS, true ) && isset( self::get_widgets()[ $id ] ) ) {
					$stored = get_option( self::OPTION );
					update_option( self::OPTION, array( $id => $days ) + ( is_array( $stored ) ? $stored : array() ), false );
				}
				return;
			}
			$field = 'ogpsr-dashboard-days-' . $id;
			echo '<p><label for="' . esc_attr( $field ) . '">' . esc_html__( 'Period', 'semiauto-invoicing' ) . '</label> <select id="' . esc_attr( $field ) . '" name="ogpsr_dashboard_days">';
			foreach ( self::PERIODS as $days ) {
				echo '<option value="' . esc_attr( $days ) . '"' . selected( self::get_days( $id ), $days, false ) . '>' . esc_html( OG_PSR_Dashboard_Widget::get_period_label( $days ) ) . '</option>';
			}
			echo '</select></p>';
		}
	}
}
