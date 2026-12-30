<?php
/**
 * Answer of a customer to a quote, to the shop (HTML).
 *
 * @package SemiAutoInvoicing
 *
 * @var string     $kind
 * @var string     $number
 * @var string     $customer_name
 * @var array      $content
 * @var array|null $entry
 * @var string     $text
 * @var string     $next_step
 * @var string     $link
 * @var string     $shop_link
 * @var bool       $is_order
 * @var string     $pay_link
 * @var string     $withdrawal_link
 * @var string     $email_heading
 * @var string     $additional_content
 * @var WC_Email   $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_header', $email_heading, $email );

/* translators: 1: kind of the answer, 2: document number, 3: customer name */
echo '<p><strong>' . esc_html( sprintf( __( '%1$s: %2$s, %3$s', 'semiauto-invoicing' ), $entry ? OG_PSR_Quote_Trail::get_title( $entry ) : '', $number, $customer_name ) ) . '</strong></p>';
if ( $entry && '' !== $entry['name'] ) {
	/* translators: %s: name the customer entered */
	echo '<p>' . esc_html( sprintf( __( 'Accepted by: %s', 'semiauto-invoicing' ), $entry['name'] ) ) . '</p>';
}
if ( '' !== (string) ( $content['amount'] ?? '' ) ) {
	/* translators: %s: amount */
	echo '<p>' . esc_html( sprintf( __( 'Total: %s', 'semiauto-invoicing' ), $content['amount'] ) ) . '</p>';
}
if ( $entry && '' !== $entry['text'] ) {
	if ( OG_PSR_Quote_Trail::ACCEPTED === $entry['kind'] ) {
		echo '<p>' . esc_html__( 'The customer also agreed to this:', 'semiauto-invoicing' ) . '</p>';
	}
	echo '<blockquote>' . nl2br( esc_html( $entry['text'] ) ) . '</blockquote>';
}
if ( '' !== $next_step ) {
	echo '<p><strong>' . esc_html( $next_step ) . '</strong></p>';
}
echo '<p><a class="link" href="' . esc_url( $shop_link ) . '">' . esc_html__( 'Open the quote', 'semiauto-invoicing' ) . '</a></p>';

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
