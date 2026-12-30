<?php
/**
 * E-mail with a gift receipt (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/email-gift-receipt.php.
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
echo '<p>' . esc_html( sprintf( __( 'The gift receipt %1$s for your order #%2$s is attached as a PDF. It shows no prices, so you can give it away with your present.', 'semiauto-invoicing' ), $number, $order_number ) ) . '</p>';
if ( '' !== $until ) {
	/* translators: %s: date */
	echo '<p>' . esc_html( sprintf( __( 'Exchange until: %s', 'semiauto-invoicing' ), $until ) ) . '</p>';
}

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
