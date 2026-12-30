<?php
/**
 * E-mail with a quote (plain text).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/plain/email-quote.php.
 *
 * @package SemiAutoInvoicing
 *
 * @var string $number
 * @var string $customer_name
 * @var string $amount
 * @var string $valid
 * @var bool   $sign
 * @var string $answer_url Page on which the customer can answer, '' for none.
 * @var string $email_heading
 * @var string $additional_content
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n\n";
/* translators: %s: customer name */
echo esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . "\n\n";
/* translators: %s: document number */
echo esc_html( sprintf( __( 'Here is our quote %s. You find it as a PDF in this e-mail.', 'semiauto-invoicing' ), $number ) ) . "\n\n";
/* translators: %s: amount */
echo esc_html( sprintf( __( 'Total: %s', 'semiauto-invoicing' ), $amount ) ) . "\n";
/* translators: %s: date */
echo esc_html( sprintf( __( 'Valid until: %s', 'semiauto-invoicing' ), $valid ) ) . "\n\n";
if ( '' !== $answer_url ) {
	echo esc_html__( 'View the quote and answer online:', 'semiauto-invoicing' ) . "\n" . esc_url_raw( $answer_url ) . "\n\n";
}
echo esc_html( $sign ? __( 'To order, reply to this e-mail or send the signed quote back. Nothing is ordered before that.', 'semiauto-invoicing' ) : __( 'To order, reply to this e-mail. Nothing is ordered before that.', 'semiauto-invoicing' ) ) . "\n\n";
if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n\n";
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email filter.
echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
