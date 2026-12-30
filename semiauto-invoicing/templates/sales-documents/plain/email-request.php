<?php
/**
 * New quote request, to the shop (plain text).
 *
 * @package SemiAutoInvoicing
 *
 * @var array    $request
 * @var string   $shop_link
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: name of the form */
echo esc_html( sprintf( __( 'A visitor asked for a quote with the form "%s".', 'semiauto-invoicing' ), $request['form_name'] ) ) . "\n\n";
foreach ( $request['fields'] as $ogpsr_field ) {
	echo esc_html( $ogpsr_field['label'] ) . ":\n" . esc_html( OG_PSR_Request_Fields::get_text( $ogpsr_field, $ogpsr_field['value'] ) ) . "\n\n";
}
if ( '' !== $request['page'] ) {
	/* translators: %s: address of a page */
	echo esc_html( sprintf( __( 'Sent from: %s', 'semiauto-invoicing' ), $request['page'] ) ) . "\n\n";
}
echo esc_html__( 'Open the request and write the quote:', 'semiauto-invoicing' ) . "\n" . esc_url_raw( $shop_link ) . "\n\n";
echo esc_html__( 'If you reply to this e-mail, your answer goes to the customer.', 'semiauto-invoicing' ) . "\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email filter.
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
