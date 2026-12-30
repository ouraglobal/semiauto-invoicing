<?php
/**
 * Quote requests in the privacy tools of WordPress.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Privacy' ) ) {
	/**
	 * Exports and erases requests by e-mail address. A request is not a tax record, so it is always erased; the quote and the
	 * documents made from it keep their own rules.
	 */
	class OG_PSR_Request_Privacy {

		/**
		 * Connects the tools. The eraser runs before the one of WooCommerce, which removes the address from the order.
		 */
		public static function init() {
			add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'add_exporter' ) );
			add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'add_eraser' ), 6 );
			add_action( 'admin_init', array( __CLASS__, 'add_policy' ) );
		}

		/**
		 * Adds the exporter.
		 *
		 * @param array $exporters Exporters.
		 * @return array
		 */
		public static function add_exporter( $exporters ) {
			$exporters['ogpsr-requests'] = array(
				'exporter_friendly_name' => __( 'SemiAuto Invoicing: quote requests', 'semiauto-invoicing' ),
				'callback'               => array( __CLASS__, 'export' ),
			);
			return $exporters;
		}

		/**
		 * Adds the eraser.
		 *
		 * @param array $erasers Erasers.
		 * @return array
		 */
		public static function add_eraser( $erasers ) {
			$erasers['ogpsr-requests'] = array(
				'eraser_friendly_name' => __( 'SemiAuto Invoicing: quote requests', 'semiauto-invoicing' ),
				'callback'             => array( __CLASS__, 'erase' ),
			);
			return $erasers;
		}

		/**
		 * Suggests a text for the privacy policy.
		 */
		public static function add_policy() {
			$months = (int) OG_PSR_Request_Forms::get_shop()['keep'];
			$text   = __( 'When you ask us for a quote with our form, we save what you enter, the page you were on and the time, so that we can answer you. The form uses no cookies and no service of another company.', 'semiauto-invoicing' );
			if ( $months > 0 ) {
				/* translators: %s: number of months */
				$text .= ' ' . sprintf( _n( 'We delete a request without a quote after %s month.', 'We delete a request without a quote after %s months.', $months, 'semiauto-invoicing' ), number_format_i18n( $months ) );
			}
			wp_add_privacy_policy_content( __( 'SemiAuto Invoicing: quote requests', 'semiauto-invoicing' ), '<p class="privacy-policy-tutorial">' . esc_html__( 'Only needed when you use the form "Request a quote".', 'semiauto-invoicing' ) . '</p><p>' . esc_html( $text ) . '</p>' );
		}

		/**
		 * Exports the requests of an address.
		 *
		 * @param string $email Address.
		 * @return array
		 */
		public static function export( $email ) {
			$groups = array();
			foreach ( self::find( $email ) as $request ) {
				$data = array(
					array(
						'name'  => __( 'Date', 'semiauto-invoicing' ),
						'value' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $request['time'] ),
					),
				);
				foreach ( $request['fields'] as $field ) {
					$data[] = array(
						'name'  => $field['label'],
						'value' => OG_PSR_Request_Fields::get_text( $field, $field['value'] ),
					);
				}
				if ( '' !== $request['page'] ) {
					$data[] = array(
						'name'  => __( 'Page', 'semiauto-invoicing' ),
						'value' => $request['page'],
					);
				}
				$groups[] = array(
					'group_id'    => 'ogpsr_requests',
					'group_label' => __( 'Quote requests', 'semiauto-invoicing' ),
					'item_id'     => 'ogpsr-request-' . $request['id'],
					'data'        => $data,
				);
			}
			return array(
				'data' => $groups,
				'done' => true,
			);
		}

		/**
		 * Erases the requests of an address.
		 *
		 * @param string $email Address.
		 * @return array
		 */
		public static function erase( $email ) {
			$requests = self::find( $email );
			foreach ( $requests as $request ) {
				OG_PSR_Request_Store::delete( $request['id'] );
			}
			return array(
				'items_removed'  => (bool) $requests,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		/**
		 * Requests of an address.
		 *
		 * @param string $email Address.
		 * @return array[]
		 */
		private static function find( $email ) {
			$email = strtolower( trim( (string) $email ) );
			return '' === $email ? array() : array_filter( array_map( array( 'OG_PSR_Request_Store', 'get' ), OG_PSR_Request_Store::find_ids( OG_PSR_Request_Store::META_EMAIL, $email ) ) );
		}
	}
}
