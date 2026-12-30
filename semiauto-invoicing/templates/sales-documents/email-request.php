<?php
/**
 * New quote request, to the shop (HTML).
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

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_header', $email_heading, $email );

/* translators: %s: name of the form */
echo '<p>' . esc_html( sprintf( __( 'A visitor asked for a quote with the form "%s".', 'semiauto-invoicing' ), $request['form_name'] ) ) . '</p>';
foreach ( $request['fields'] as $ogpsr_field ) {
	echo '<p><strong>' . esc_html( $ogpsr_field['label'] ) . '</strong><br>' . nl2br( esc_html( OG_PSR_Request_Fields::get_text( $ogpsr_field, $ogpsr_field['value'] ) ) ) . '</p>';
}
if ( '' !== $request['page'] ) {
	/* translators: %s: address of a page */
	echo '<p>' . esc_html( sprintf( __( 'Sent from: %s', 'semiauto-invoicing' ), $request['page'] ) ) . '</p>';
}
echo '<p><a class="link" href="' . esc_url( $shop_link ) . '">' . esc_html__( 'Open the request and write the quote', 'semiauto-invoicing' ) . '</a></p>';
echo '<p>' . esc_html__( 'If you reply to this e-mail, your answer goes to the customer.', 'semiauto-invoicing' ) . '</p>';

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core email hook.
do_action( 'woocommerce_email_footer', $email );
