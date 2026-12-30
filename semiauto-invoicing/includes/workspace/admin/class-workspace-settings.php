<?php
/**
 * Settings tab of a document type.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Workspace_Settings' ) ) {
	/**
	 * Shows and saves settings with the functions of WooCommerce, so the fields look and behave as in its settings.
	 */
	class OG_PSR_Workspace_Settings {

		/**
		 * Draws the settings of a type.
		 *
		 * @param OG_PSR_Sales_Document_Type $type Type.
		 */
		public static function render( OG_PSR_Sales_Document_Type $type ) {
			echo '<form class="ogpsr-white-box ogpsr-ws-settings" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="ogpsr_sales_settings"><input type="hidden" name="type" value="' . esc_attr( $type->get_id() ) . '">';
			wp_nonce_field( 'ogpsr_sales_settings_' . $type->get_id() );
			woocommerce_admin_fields( $type->get_settings() );
			echo '<p class="submit"><button type="submit" class="button button-primary">' . esc_html__( 'Save changes', 'semiauto-invoicing' ) . '</button></p></form>';
		}

		/**
		 * Saves the settings of a type.
		 *
		 * @param OG_PSR_Sales_Document_Type $type Type.
		 * @param array                      $data Unslashed input.
		 */
		public static function save( OG_PSR_Sales_Document_Type $type, array $data ) {
			$fields = array();
			foreach ( $type->get_settings() as $field ) {
				$id    = (string) ( $field['id'] ?? '' );
				$value = is_scalar( $data[ $id ] ?? null ) ? trim( (string) $data[ $id ] ) : null;
				if ( null === $value ) {
					continue; // A field that was not sent keeps its value.
				}
				if ( isset( $field['options'] ) && ! isset( $field['options'][ $value ] ) ) {
					continue;
				}
				if ( $type->get_option_name( 'next' ) === $id ) {
					if ( ! ctype_digit( $value ) || (int) $value < 1 || strlen( $value ) > 9 ) {
						continue;
					}
					$data[ $id ] = (string) (int) $value;
				}
				if ( $type->get_option_name( 'prefix' ) === $id ) {
					$data[ $id ] = mb_substr( (string) preg_replace( '~[<>"\'\\\\/:*?|%#&]+~', '', $value ), 0, 12 );
				}
				$fields[] = $field;
			}
			woocommerce_update_options( $fields, wp_slash( $data ) );
		}
	}
}
