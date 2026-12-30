<?php
/**
 * E-mail with a receipt (plain text).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/plain/email-receipt.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var string $number
 * @var string $order_number
 * @var string $customer_name
 * @var string $paid
 * @var string $paid_on
 * @var string $open
 * @var string $email_heading
 * @var string $additional_content
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: customer name */
echo esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . "\n\n";
/* translators: %s: order number */
echo esc_html( sprintf( __( 'We have received your payment for order #%s. Your receipt is attached as a PDF.', 'semiauto-invoicing' ), $order_number ) ) . "\n\n";
/* translators: %s: document number */
echo esc_html( sprintf( __( 'Receipt: %s', 'semiauto-invoicing' ), $number ) ) . "\n";
if ( '' !== $paid ) {
	/* translators: %s: amount */
	echo esc_html( sprintf( __( 'Amount received: %s', 'semiauto-invoicing' ), $paid ) ) . "\n";
}
if ( '' !== $paid_on ) {
	/* translators: %s: date */
	echo esc_html( sprintf( __( 'Paid on: %s', 'semiauto-invoicing' ), $paid_on ) ) . "\n";
}
if ( '' !== $open ) {
	/* translators: %s: amount */
	echo esc_html( sprintf( __( 'Still open: %s', 'semiauto-invoicing' ), $open ) ) . "\n";
}
if ( $additional_content ) {
	echo "\n" . esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n";
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
echo "\n" . wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
