<?php
/**
 * Gift receipt, A4. HTML only; the styles are in assets/css/ogpsr-document-template.css and ogpsr-sales-documents.css.
 *
 * @package SemiAutoInvoicing
 *
 * @var array  $ogpsr_document Content of the document.
 * @var string $ogpsr_logo     Logo as a data address, '' for none.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ogpsr_cards = array(
	__( 'Bought on', 'semiauto-invoicing' )      => $ogpsr_document['ordered'],
	__( 'Order', 'semiauto-invoicing' )          => '#' . $ogpsr_document['order'],
	__( 'For', 'semiauto-invoicing' )            => $ogpsr_document['recipient'],
	__( 'Exchange until', 'semiauto-invoicing' ) => $ogpsr_document['until'],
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

	<table class="ogpsr-items-table">
		<thead>
			<tr>
				<th class="ogpsr-brand-bg"><?php esc_html_e( 'Item', 'semiauto-invoicing' ); ?></th>
				<th class="ogpsr-brand-bg ogpsr-text-center"><?php esc_html_e( 'Quantity', 'semiauto-invoicing' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $ogpsr_document['items'] as $ogpsr_item ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $ogpsr_item['name'] ); ?></strong>
						<?php if ( '' !== $ogpsr_item['sku'] ) : ?>
							<?php /* translators: %s: SKU */ ?>
							<div class="ogpsr-item-sku"><?php echo esc_html( sprintf( __( 'SKU: %s', 'semiauto-invoicing' ), $ogpsr_item['sku'] ) ); ?></div>
						<?php endif; ?>
						<?php foreach ( $ogpsr_item['details'] as $ogpsr_detail ) : ?>
							<div class="ogpsr-item-meta"><?php echo esc_html( $ogpsr_detail ); ?></div>
						<?php endforeach; ?>
					</td>
					<td class="ogpsr-text-center"><?php echo esc_html( $ogpsr_item['quantity'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php if ( '' !== $ogpsr_document['text'] ) : ?>
		<div class="ogpsr-sales-note"><?php echo nl2br( esc_html( $ogpsr_document['text'] ) ); ?></div>
	<?php endif; ?>
	<div class="ogpsr-notes-box"><?php esc_html_e( 'This gift receipt proves the purchase. It is not an invoice.', 'semiauto-invoicing' ); ?></div>
</body>
</html>
