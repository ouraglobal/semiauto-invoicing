<?php
/**
 * Receipt, A4. HTML only; the styles are in assets/css/ogpsr-document-template.css and ogpsr-sales-documents.css.
 *
 * @package SemiAutoInvoicing
 *
 * @var array  $ogpsr_document Content of the receipt.
 * @var string $ogpsr_logo     Logo as a data address, '' for none.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ogpsr_cards = array(
	__( 'Date', 'semiauto-invoicing' )           => $ogpsr_document['date'],
	__( 'Order', 'semiauto-invoicing' )          => '#' . $ogpsr_document['order'],
	__( 'Paid on', 'semiauto-invoicing' )        => $ogpsr_document['paid_on'],
	__( 'Payment method', 'semiauto-invoicing' ) => $ogpsr_document['method'],
);
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( str_replace( '_', '-', $ogpsr_document['locale'] ) ); ?>" class="ogpsr-format-a4">
<head>
	<meta charset="utf-8">
	<title><?php echo esc_html( $ogpsr_document['title'] . ' ' . $ogpsr_document['number'] ); ?></title>
</head>
<body class="ogpsr-format-a4">
	<table class="ogpsr-header-table">
		<tr>
			<td class="ogpsr-w-50">
				<?php if ( '' !== $ogpsr_logo ) : ?>
					<img src="<?php echo esc_url( $ogpsr_logo, array( 'data' ) ); ?>" class="ogpsr-logo-img" alt="">
				<?php endif; ?>
				<div class="ogpsr-business-title"><?php echo esc_html( $ogpsr_document['seller']['name'] ); ?></div>
				<?php foreach ( $ogpsr_document['seller']['lines'] as $ogpsr_line ) : ?>
					<div class="ogpsr-sales-seller"><?php echo esc_html( $ogpsr_line ); ?></div>
				<?php endforeach; ?>
			</td>
			<td class="ogpsr-w-50 ogpsr-text-right">
				<div class="ogpsr-doc-title-badge ogpsr-brand-text"><?php echo esc_html( $ogpsr_document['title'] ); ?></div>
				<div class="ogpsr-doc-number-sub"><?php echo esc_html( $ogpsr_document['number'] ); ?></div>
			</td>
		</tr>
	</table>

	<table class="ogpsr-metric-cards-table">
		<tr>
			<?php foreach ( array_filter( $ogpsr_cards, 'strlen' ) as $ogpsr_label => $ogpsr_value ) : ?>
				<td>
					<div class="ogpsr-metric-card">
						<div class="ogpsr-metric-label"><?php echo esc_html( $ogpsr_label ); ?></div>
						<div class="ogpsr-metric-val"><?php echo esc_html( $ogpsr_value ); ?></div>
					</div>
				</td>
			<?php endforeach; ?>
		</tr>
	</table>

	<table class="ogpsr-address-table">
		<tr>
			<td class="ogpsr-w-50 ogpsr-sales-from">
				<div class="ogpsr-address-card">
					<div class="ogpsr-address-card-title"><?php esc_html_e( 'Received from', 'semiauto-invoicing' ); ?></div>
					<?php foreach ( $ogpsr_document['customer']['address'] as $ogpsr_line ) : ?>
						<div><?php echo esc_html( $ogpsr_line ); ?></div>
					<?php endforeach; ?>
				</div>
			</td>
			<td class="ogpsr-w-50">
				<div class="ogpsr-address-card ogpsr-sales-amount">
					<div class="ogpsr-address-card-title"><?php esc_html_e( 'Amount received', 'semiauto-invoicing' ); ?></div>
					<div class="ogpsr-sales-amount-value ogpsr-brand-text"><?php echo esc_html( $ogpsr_document['paid'] ); ?></div>
					<?php if ( '' !== $ogpsr_document['open'] ) : ?>
						<?php /* translators: %s: amount */ ?>
						<div class="ogpsr-sales-open"><?php echo esc_html( sprintf( __( 'Part payment. Still open: %s', 'semiauto-invoicing' ), $ogpsr_document['open'] ) ); ?></div>
					<?php else : ?>
						<div><?php esc_html_e( 'Paid in full', 'semiauto-invoicing' ); ?></div>
					<?php endif; ?>
				</div>
			</td>
		</tr>
	</table>

	<table class="ogpsr-items-table">
		<thead>
			<tr>
				<th class="ogpsr-brand-bg"><?php esc_html_e( 'Payment for', 'semiauto-invoicing' ); ?></th>
				<th class="ogpsr-brand-bg ogpsr-text-center"><?php esc_html_e( 'Quantity', 'semiauto-invoicing' ); ?></th>
				<th class="ogpsr-brand-bg ogpsr-text-right"><?php esc_html_e( 'Amount', 'semiauto-invoicing' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $ogpsr_document['lines'] as $ogpsr_line ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $ogpsr_line['name'] ); ?></strong>
						<?php foreach ( $ogpsr_line['details'] as $ogpsr_detail ) : ?>
							<div class="ogpsr-item-meta"><?php echo esc_html( $ogpsr_detail ); ?></div>
						<?php endforeach; ?>
					</td>
					<td class="ogpsr-text-center"><?php echo esc_html( $ogpsr_line['quantity'] ); ?></td>
					<td class="ogpsr-text-right"><?php echo esc_html( $ogpsr_line['amount'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<table class="ogpsr-summary-table">
		<tr>
			<td class="ogpsr-w-50 ogpsr-sales-payments">
				<?php if ( count( $ogpsr_document['payments'] ) > 1 || ( ! empty( $ogpsr_document['payments'][0]['reference'] ) ) ) : ?>
					<div class="ogpsr-address-card-title"><?php esc_html_e( 'Payments', 'semiauto-invoicing' ); ?></div>
					<?php foreach ( $ogpsr_document['payments'] as $ogpsr_payment ) : ?>
						<div><?php echo esc_html( implode( ', ', array_filter( array( $ogpsr_payment['date'], $ogpsr_payment['amount'], $ogpsr_payment['reference'] ), 'strlen' ) ) ); ?></div>
					<?php endforeach; ?>
				<?php endif; ?>
			</td>
			<td class="ogpsr-w-50">
				<table class="ogpsr-totals-card">
					<?php foreach ( array_merge( $ogpsr_document['rows'], $ogpsr_document['totals'] ) as $ogpsr_row ) : ?>
						<tr>
							<td><?php echo esc_html( $ogpsr_row['label'] ); ?></td>
							<td class="ogpsr-text-right"><?php echo esc_html( $ogpsr_row['amount'] ); ?></td>
						</tr>
					<?php endforeach; ?>
					<tr class="ogpsr-grand-total-row ogpsr-brand-bg">
						<td><?php esc_html_e( 'Amount received:', 'semiauto-invoicing' ); ?></td>
						<td class="ogpsr-text-right"><?php echo esc_html( $ogpsr_document['paid'] ); ?></td>
					</tr>
					<?php if ( '' !== $ogpsr_document['open'] ) : ?>
						<tr>
							<td><strong><?php esc_html_e( 'Still open:', 'semiauto-invoicing' ); ?></strong></td>
							<td class="ogpsr-text-right"><strong><?php echo esc_html( $ogpsr_document['open'] ); ?></strong></td>
						</tr>
					<?php endif; ?>
				</table>
			</td>
		</tr>
	</table>

	<?php if ( '' !== $ogpsr_document['note'] ) : ?>
		<div class="ogpsr-sales-note"><?php echo nl2br( esc_html( $ogpsr_document['note'] ) ); ?></div>
	<?php endif; ?>
	<div class="ogpsr-notes-box"><?php esc_html_e( 'This receipt confirms a payment. It is not an invoice.', 'semiauto-invoicing' ); ?></div>
</body>
</html>
