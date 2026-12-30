<?php
/**
 * E-mail with a quote (HTML).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/sales-documents/email-quote.php.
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
 * @var WC_Email $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_header', $email_heading, $email );

/* translators: %s: customer name */
echo '<p>' . esc_html( '' !== $customer_name ? sprintf( __( 'Hello %s,', 'semiauto-invoicing' ), $customer_name ) : __( 'Hello,', 'semiauto-invoicing' ) ) . '</p>';
/* translators: %s: document number */
echo '<p>' . esc_html( sprintf( __( 'Here is our quote %s. You find it as a PDF in this e-mail.', 'semiauto-invoicing' ), $number ) ) . '</p>';
/* translators: %s: amount */
echo '<p><strong>' . esc_html( sprintf( __( 'Total: %s', 'semiauto-invoicing' ), $amount ) ) . '</strong><br>';
/* translators: %s: date */
echo esc_html( sprintf( __( 'Valid until: %s', 'semiauto-invoicing' ), $valid ) ) . '</p>';
if ( '' !== $answer_url ) {
	echo '<p><a class="link" href="' . esc_url( $answer_url ) . '">' . esc_html__( 'View the quote and answer online', 'semiauto-invoicing' ) . '</a></p>';
}
echo '<p>' . esc_html( $sign ? __( 'To order, reply to this e-mail or send the signed quote back. Nothing is ordered before that.', 'semiauto-invoicing' ) : __( 'To order, reply to this e-mail. Nothing is ordered before that.', 'semiauto-invoicing' ) ) . '</p>';

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
