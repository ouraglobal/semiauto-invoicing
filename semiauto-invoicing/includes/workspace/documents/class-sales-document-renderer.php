<?php
/**
 * PDF of the sales documents.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Dompdf\Dompdf;

if ( ! class_exists( 'OG_PSR_Sales_Document_Renderer' ) ) {
	/**
	 * Prints the content of a document with the fonts, colours and logo of the invoices.
	 */
	class OG_PSR_Sales_Document_Renderer {

		/**
		 * Stylesheet with what the invoice styles do not have.
		 */
		const STYLESHEET = 'assets/css/ogpsr-sales-documents.css';

		/**
		 * Creates the PDF.
		 *
		 * @param OG_PSR_Sales_Document_Type $type    Type.
		 * @param array                      $content Content of the document.
		 * @return string|WP_Error PDF.
		 */
		public static function render( OG_PSR_Sales_Document_Type $type, array $content ) {
			require_once OG_PSR_PATH . 'vendor/dompdf/autoload.inc.php';
			wp_raise_memory_limit( 'admin' );
			$switched = switch_to_locale( (string) ( $content['locale'] ?? get_locale() ) );
			try {
				$html = self::get_html( $type, $content );
			} finally {
				if ( $switched ) {
					restore_previous_locale();
				}
			}
			$dompdf = new Dompdf( ( new OG_PSR_PDF_Generator() )->get_dompdf_options( 96 ) );
			$dompdf->setPaper( 'A4', 'portrait' );
			$dompdf->loadHtml( $html );
			$css = self::get_css( $html ); // Passed by reference.
			$dompdf->getCss()->load_css( $css );
			$dompdf->render();
			$canvas  = $dompdf->getCanvas();
			$metrics = $dompdf->getFontMetrics();
			$font    = $metrics->getFont( 'DejaVu Sans', 'normal' );
			if ( $font ) {
				$canvas->page_text( $canvas->get_width() - 40 - $metrics->getTextWidth( '88 / 88', $font, 8 ), $canvas->get_height() - 25, '{PAGE_NUM} / {PAGE_COUNT}', $font, 8, array( 0.5, 0.5, 0.5 ) );
			}
			$pdf = (string) $dompdf->output();
			return 0 === strpos( $pdf, '%PDF' ) ? $pdf : new WP_Error( 'ogpsr_no_pdf', __( 'The PDF could not be created.', 'semiauto-invoicing' ) );
		}

		/**
		 * HTML of the document.
		 *
		 * @param OG_PSR_Sales_Document_Type $type    Type.
		 * @param array                      $content Content.
		 * @return string
		 */
		private static function get_html( OG_PSR_Sales_Document_Type $type, array $content ) {
			$ogpsr_document = $content;
			$ogpsr_logo     = (string) OG_PSR_PDF_Generator::get_logo_base64();
			ob_start();
			include $type->get_template(); // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable -- Fixed path of a registered document type.
			$html = (string) ob_get_clean();
			$html = (string) preg_replace( array( '/#\!trpst#.*?#\!trpen#/s', '/>[ \t]*[\r\n]\s*</' ), array( '', '><' ), trim( $html ) );
			/**
			 * Filters the HTML of a sales document before the PDF is made.
			 *
			 * @param string $html    HTML.
			 * @param array  $content Content of the document.
			 */
			return (string) apply_filters( 'ogpsr_sales_document_html', $html, $content );
		}

		/**
		 * Styles: those of the invoice, then the few of the sales documents.
		 *
		 * @param string $html HTML.
		 * @return string
		 */
		private static function get_css( $html ) {
			global $wp_filesystem;
			if ( empty( $wp_filesystem ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				WP_Filesystem();
			}
			$look = array(
				'is_thermal'   => false,
				'font_family'  => OG_PSR_Settings::get( 'ogpsr_font_family', 'DejaVu Sans' ),
				'accent_color' => OG_PSR_Settings::get( 'ogpsr_accent_color', '#1e293b' ),
				'font_color'   => OG_PSR_Settings::get( 'ogpsr_font_color', '#1e293b' ),
				'font_size'    => OG_PSR_Settings::get( 'ogpsr_font_size', 9 ),
				'line_height'  => OG_PSR_Settings::get( 'ogpsr_line_height', 1.2 ),
			);
			return OG_PSR_Template_Registry::compile_document_rules( $look, $html ) . "\n" . ( $wp_filesystem ? (string) $wp_filesystem->get_contents( OG_PSR_PATH . self::STYLESHEET ) : '' );
		}
	}
}
