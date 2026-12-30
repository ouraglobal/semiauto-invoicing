<?php
/**
 * E-mail with a return slip (plain text).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/plain/email-return-slip.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var string   $number
 * @var string   $order_number
 * @var string   $customer_name
 * @var string[] $address
 * @var string   $instructions
 * @var string   $until
 * @var string   $email_heading
 * @var string   $additional_content
 * @var WC_Email $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: customer name */
echo esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . "\n\n";
/* translators: 1: document number, 2: order number */
echo esc_html( sprintf( __( 'The return slip %1$s for your order #%2$s is attached as a PDF. Please print it and put it into the parcel.', 'semiauto-invoicing' ), $number, $order_number ) ) . "\n\n";
if ( $address ) {
	echo esc_html__( 'Return address', 'semiauto-invoicing' ) . ":\n" . esc_html( implode( "\n", $address ) ) . "\n\n";
}
if ( '' !== $instructions ) {
	echo esc_html( $instructions ) . "\n\n";
}
if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email filter.
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
