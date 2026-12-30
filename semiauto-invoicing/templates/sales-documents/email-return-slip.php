<?php
/**
 * E-mail with a return slip (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/email-return-slip.php.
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

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_header', $email_heading, $email );

/* translators: %s: customer name */
echo '<p>' . esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . '</p>';
/* translators: 1: document number, 2: order number */
echo '<p>' . esc_html( sprintf( __( 'The return slip %1$s for your order #%2$s is attached as a PDF. Please print it and put it into the parcel.', 'semiauto-invoicing' ), $number, $order_number ) ) . '</p>';
if ( $address ) {
	echo '<p><strong>' . esc_html__( 'Return address', 'semiauto-invoicing' ) . '</strong><br>' . implode( '<br>', array_map( 'esc_html', $address ) ) . '</p>';
}
if ( '' !== $instructions ) {
	echo '<p>' . nl2br( esc_html( $instructions ) ) . '</p>';
}

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
