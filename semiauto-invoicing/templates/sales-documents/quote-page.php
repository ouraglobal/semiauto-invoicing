<?php
/**
 * Page on which a customer reads and answers a quote.
 *
 * @package SemiAutoInvoicing
 *
 * @var array $page order, document, content, status, done, error, posted, shop, trail, payments, terms, buttons and words.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ogpsr_order    = $page['order'];
$ogpsr_content  = $page['content'];
$ogpsr_status   = $page['status'];
$ogpsr_posted   = $page['posted'];
$ogpsr_number   = $page['document'] ? $page['document']->get_number() : '';
$ogpsr_is_shown = array() !== $ogpsr_content && 'preparing' !== $ogpsr_status;
$ogpsr_title    = trim( __( 'Quote', 'semiauto-invoicing' ) . ' ' . $ogpsr_number );
$ogpsr_url      = $ogpsr_order ? OG_PSR_Quote_Link::get_url( $ogpsr_order ) : '';
$ogpsr_terms    = $page['terms'];
$ogpsr_email    = (string) get_option( 'woocommerce_email_from_address' );
$ogpsr_done     = array(
	'accept'  => __( 'Thank you. Your acceptance has arrived. You get a confirmation by e-mail.', 'semiauto-invoicing' ),
	'decline' => __( 'Your answer has arrived. Thank you for letting us know.', 'semiauto-invoicing' ),
	'comment' => __( 'Your message has arrived. We will answer you.', 'semiauto-invoicing' ),
	'change'  => __( 'Your request has arrived. We will answer you.', 'semiauto-invoicing' ),
);
$ogpsr_states   = array(
	'accepted'  => __( 'You accepted this quote. The shop prepares your order.', 'semiauto-invoicing' ),
	'ordered'   => $page['ordered'],
	'declined'  => __( 'This quote is closed.', 'semiauto-invoicing' ),
	'expired'   => __( 'The last day of this quote is over. Write to the shop if you are still interested.', 'semiauto-invoicing' ),
	'preparing' => __( 'The shop is working on this quote. You will find the new version here.', 'semiauto-invoicing' ),
);
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( $ogpsr_title . ' – ' . $page['shop'] ); ?></title>
	<?php
	wp_robots();
	wp_print_styles( $page['styles'] );
	?>
</head>
<body class="ogpsr-qp">
<main class="ogpsr-qp__main">
	<p class="ogpsr-qp__shop"><?php echo esc_html( $page['shop'] ); ?></p>
	<?php if ( 'closed' === $ogpsr_status ) : ?>
		<h1><?php esc_html_e( 'This link does not work', 'semiauto-invoicing' ); ?></h1>
		<p role="status"><?php esc_html_e( 'Please use the link from the latest e-mail, or contact the shop.', 'semiauto-invoicing' ); ?></p>
</main>
</body>
</html>
		<?php
		return;
	endif;
	?>
	<h1><?php echo esc_html( $ogpsr_title ); ?></h1>
	<?php if ( '' !== $page['error'] ) : ?>
		<p class="ogpsr-qp__notice ogpsr-qp__notice--error" role="alert"><?php echo esc_html( $page['error'] ); ?></p>
	<?php elseif ( isset( $ogpsr_done[ $page['done'] ] ) ) : ?>
		<p class="ogpsr-qp__notice ogpsr-qp__notice--ok" role="status"><?php echo esc_html( $ogpsr_done[ $page['done'] ] ); ?></p>
	<?php endif; ?>
	<?php if ( isset( $ogpsr_states[ $ogpsr_status ] ) ) : ?>
		<p class="ogpsr-qp__notice"><?php echo esc_html( $ogpsr_states[ $ogpsr_status ] ); ?></p>
	<?php endif; ?>
	<?php if ( $page['buttons'] ) : ?>
		<p class="ogpsr-qp__buttons">
			<?php foreach ( $page['buttons'] as $ogpsr_button ) : ?>
				<a class="ogpsr-qp__button<?php echo empty( $ogpsr_button['main'] ) ? ' ogpsr-qp__button--second' : ''; ?>" href="<?php echo esc_url( $ogpsr_button['url'], array( 'https', 'http', 'tel', 'mailto' ) ); ?>"><?php echo esc_html( $ogpsr_button['text'] ); ?></a>
			<?php endforeach; ?>
		</p>
	<?php endif; ?>

	<?php if ( $ogpsr_is_shown ) : ?>
		<section class="ogpsr-qp__card">
			<dl class="ogpsr-qp__facts">
				<div><dt><?php esc_html_e( 'Date', 'semiauto-invoicing' ); ?></dt><dd><?php echo esc_html( $ogpsr_content['date'] ?? '' ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Valid until', 'semiauto-invoicing' ); ?></dt><dd><?php echo esc_html( $ogpsr_content['valid'] ?? '' ); ?></dd></div>
				<div>
					<dt><?php esc_html_e( 'From', 'semiauto-invoicing' ); ?></dt>
					<dd>
						<?php echo esc_html( $ogpsr_content['seller']['name'] ?? '' ); ?>
						<?php foreach ( $ogpsr_content['seller']['lines'] ?? array() as $ogpsr_line ) : ?>
							<br><?php echo esc_html( $ogpsr_line ); ?>
						<?php endforeach; ?>
						<?php if ( '' !== $ogpsr_email && ! str_contains( implode( ' ', $ogpsr_content['seller']['lines'] ?? array() ), $ogpsr_email ) ) : ?>
							<br><?php echo esc_html( $ogpsr_email ); ?>
						<?php endif; ?>
					</dd>
				</div>
				<?php if ( ! empty( $ogpsr_content['delivery'] ) ) : ?>
					<div><dt><?php esc_html_e( 'Delivery address or place of work', 'semiauto-invoicing' ); ?></dt><dd><?php echo esc_html( implode( ', ', $ogpsr_content['delivery'] ) ); ?></dd></div>
				<?php endif; ?>
			</dl>
			<?php if ( ! empty( $ogpsr_content['note'] ) ) : ?>
				<p><?php echo nl2br( esc_html( $ogpsr_content['note'] ) ); ?></p>
			<?php endif; ?>
			<table class="ogpsr-qp__items">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Item', 'semiauto-invoicing' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Quantity', 'semiauto-invoicing' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Amount', 'semiauto-invoicing' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $ogpsr_content['items'] ?? array() as $ogpsr_line ) : ?>
						<tr>
							<td>
								<strong><?php echo esc_html( $ogpsr_line['name'] ); ?></strong>
								<?php foreach ( $ogpsr_line['details'] as $ogpsr_detail ) : ?>
									<small><?php echo esc_html( $ogpsr_detail ); ?></small>
								<?php endforeach; ?>
							</td>
							<td><?php echo esc_html( $ogpsr_line['quantity'] ); ?></td>
							<td><?php echo esc_html( $ogpsr_line['amount'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<?php foreach ( array_merge( $ogpsr_content['rows'] ?? array(), $ogpsr_content['net'] ?? array() ) as $ogpsr_row ) : ?>
						<tr><th scope="row" colspan="2"><?php echo esc_html( $ogpsr_row['label'] ); ?></th><td><?php echo esc_html( $ogpsr_row['amount'] ); ?></td></tr>
					<?php endforeach; ?>
					<tr class="ogpsr-qp__total"><th scope="row" colspan="2"><?php esc_html_e( 'Total:', 'semiauto-invoicing' ); ?></th><td><?php echo esc_html( $ogpsr_content['amount'] ?? '' ); ?></td></tr>
					<?php foreach ( $ogpsr_content['extra'] ?? array() as $ogpsr_row ) : ?>
						<tr><th scope="row" colspan="2"><?php echo esc_html( $ogpsr_row['label'] ); ?></th><td><?php echo esc_html( $ogpsr_row['amount'] ); ?></td></tr>
					<?php endforeach; ?>
				</tfoot>
			</table>
			<?php if ( ! empty( $ogpsr_content['terms'] ) ) : ?>
				<h2><?php esc_html_e( 'Conditions', 'semiauto-invoicing' ); ?></h2>
				<p><?php echo nl2br( esc_html( $ogpsr_content['terms'] ) ); ?></p>
			<?php endif; ?>
			<p><a href="<?php echo esc_url( add_query_arg( 'pdf', '1', $ogpsr_url ) ); ?>"><?php echo esc_html( $page['words']['pdf'] ); ?></a></p>
		</section>
	<?php endif; ?>

	<?php if ( 'open' === $ogpsr_status ) : ?>
		<section class="ogpsr-qp__card" id="accept">
			<?php if ( OG_PSR_Quote_Answers::may_accept( $ogpsr_order ) ) : ?>
				<?php
				$ogpsr_early    = OG_PSR_Quote_Legal::get_early_request( $ogpsr_order );
				$ogpsr_info     = OG_PSR_Quote_Legal::has_withdrawal_right( $ogpsr_order ) ? OG_PSR_Quote_Legal::get_info_page() : 0;
				$ogpsr_withdraw = OG_PSR_Quote_Legal::has_withdrawal_right( $ogpsr_order ) ? OG_PSR_Quote_Legal::get_withdrawal_url() : '';
				?>
				<h2><?php esc_html_e( 'Accept the quote', 'semiauto-invoicing' ); ?></h2>
				<p><?php esc_html_e( 'Check the quote and your entries. You can correct them until you press the button. With the button you order what is listed above; you get a confirmation with the quote by e-mail.', 'semiauto-invoicing' ); ?></p>
				<?php if ( $page['payments'] ) : ?>
					<?php /* translators: %s: names of the payment methods */ ?>
					<p><?php echo esc_html( sprintf( __( 'Payment methods: %s', 'semiauto-invoicing' ), implode( ', ', $page['payments'] ) ) ); ?></p>
				<?php endif; ?>
				<?php if ( $ogpsr_info > 0 ) : ?>
					<p><a href="<?php echo esc_url( get_permalink( $ogpsr_info ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Your right of withdrawal', 'semiauto-invoicing' ); ?></a></p>
				<?php endif; ?>
				<?php if ( '' !== $ogpsr_withdraw ) : ?>
					<p><?php esc_html_e( 'After the order you can withdraw online:', 'semiauto-invoicing' ); ?> <a href="<?php echo esc_url( $ogpsr_withdraw ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Withdraw from the contract', 'semiauto-invoicing' ); ?></a></p>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( $ogpsr_url ); ?>">
					<?php wp_nonce_field( OG_PSR_Quote_Page::NONCE, 'ogpsr_nonce', false ); ?>
					<input type="hidden" name="answer" value="accept">
					<input type="hidden" name="version" value="<?php echo esc_attr( (string) $page['document']->get_id() ); ?>">
					<p class="ogpsr-qp__field">
						<label for="ogpsr-customer"><?php esc_html_e( 'Your name', 'semiauto-invoicing' ); ?></label>
						<input type="text" id="ogpsr-customer" name="customer" maxlength="100" autocomplete="name" required value="<?php echo esc_attr( $ogpsr_posted['name'] ); ?>">
					</p>
					<?php if ( $ogpsr_terms ) : ?>
						<input type="hidden" name="terms" value="<?php echo esc_attr( $ogpsr_terms['mark'] ); ?>">
						<?php if ( '' === $ogpsr_terms['link'] ) : ?>
							<h3 id="ogpsr-terms-title"><?php esc_html_e( 'Terms and conditions', 'semiauto-invoicing' ); ?></h3>
							<div class="ogpsr-qp__terms" role="region" aria-labelledby="ogpsr-terms-title" tabindex="0"><?php echo nl2br( esc_html( $ogpsr_terms['text'] ) ); ?></div>
						<?php endif; ?>
						<p class="ogpsr-qp__check">
							<input type="checkbox" id="ogpsr-agreed" name="agreed" value="1" required <?php checked( $ogpsr_posted['agreed'] ); ?>>
							<label for="ogpsr-agreed"><?php esc_html_e( 'I have read and accept the terms and conditions.', 'semiauto-invoicing' ); ?></label>
							<?php if ( '' !== $ogpsr_terms['link'] ) : ?>
								<a href="<?php echo esc_url( $ogpsr_terms['link'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read them', 'semiauto-invoicing' ); ?></a>
							<?php endif; ?>
						</p>
					<?php endif; ?>
					<?php if ( '' !== $ogpsr_early ) : ?>
						<p class="ogpsr-qp__check">
							<input type="checkbox" id="ogpsr-early" name="early" value="1" <?php checked( $ogpsr_posted['early'] ); ?>>
							<label for="ogpsr-early"><?php echo esc_html( $ogpsr_early . ' ' . __( '(optional)', 'semiauto-invoicing' ) ); ?></label>
						</p>
					<?php endif; ?>
					<p class="ogpsr-qp__sum"><span><?php esc_html_e( 'Total:', 'semiauto-invoicing' ); ?></span> <strong><?php echo esc_html( $ogpsr_content['amount'] ?? '' ); ?></strong></p>
					<button type="submit" class="ogpsr-qp__button"><?php echo esc_html( OG_PSR_Quote_Legal::get_button( $ogpsr_order ) ); ?></button>
				</form>
			<?php else : ?>
				<h2><?php esc_html_e( 'Would you like to order?', 'semiauto-invoicing' ); ?></h2>
				<p><?php esc_html_e( 'Please reply to our e-mail. This quote cannot be accepted on this page.', 'semiauto-invoicing' ); ?></p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php
	/**
	 * Fires below the form to accept the quote, for further sections.
	 *
	 * @param array $page Data of the page.
	 */
	do_action( 'ogpsr_quote_page_sections', $page );
	?>

	<?php if ( 'open' === $ogpsr_status ) : ?>
		<details class="ogpsr-qp__card"<?php echo 'decline' === $ogpsr_posted['answer'] ? ' open' : ''; ?>>
			<summary><?php esc_html_e( 'Decline the quote', 'semiauto-invoicing' ); ?></summary>
			<form method="post" action="<?php echo esc_url( $ogpsr_url ); ?>">
				<?php wp_nonce_field( OG_PSR_Quote_Page::NONCE, 'ogpsr_nonce', false ); ?>
				<input type="hidden" name="answer" value="decline">
				<input type="hidden" name="version" value="<?php echo esc_attr( (string) $page['document']->get_id() ); ?>">
				<p class="ogpsr-qp__field">
					<label for="ogpsr-reason"><?php esc_html_e( 'Reason (optional)', 'semiauto-invoicing' ); ?></label>
					<textarea id="ogpsr-reason" name="text" rows="3" maxlength="2000"><?php echo esc_textarea( 'decline' === $ogpsr_posted['answer'] ? $ogpsr_posted['text'] : '' ); ?></textarea>
				</p>
				<button type="submit" class="ogpsr-qp__button ogpsr-qp__button--second"><?php echo esc_html( $page['words']['decline'] ); ?></button>
			</form>
		</details>
	<?php endif; ?>

	<p class="ogpsr-qp__foot">
		<?php esc_html_e( 'This link is personal: whoever has it can read and answer the quote. We keep your answers with the quote and the order.', 'semiauto-invoicing' ); ?>
		<?php if ( '' !== get_privacy_policy_url() ) : ?>
			<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy policy', 'semiauto-invoicing' ); ?></a>
		<?php endif; ?>
	</p>
</main>
</body>
</html>
