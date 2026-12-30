<?php
/**
 * Files of the sales documents.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Sales_Document_Files' ) ) {
	/**
	 * Writes the files into a protected folder and hands them out to the shop and to the customer they belong to.
	 */
	class OG_PSR_Sales_Document_Files {

		/**
		 * Folder below the plugin's upload folder.
		 */
		const FOLDER = 'sales-documents';

		/**
		 * Query argument of a customer's download link.
		 */
		const QUERY = 'ogpsr_sales_document';

		/**
		 * Registers the hooks.
		 */
		public static function init() {
			add_action( 'init', array( __CLASS__, 'serve_customer' ), 20 );
			add_action( 'admin_post_ogpsr_sales_file', array( __CLASS__, 'serve_shop' ) );
		}

		/**
		 * Saves a PDF.
		 *
		 * @param string $type   Type ID.
		 * @param string $number Number.
		 * @param string $pdf    Content.
		 * @return string|WP_Error File, relative to the folder.
		 */
		public static function write( $type, $number, $pdf ) {
			if ( ! OG_PSR_Security::ensure_directory_security() ) {
				return new WP_Error( 'ogpsr_unprotected', __( 'Documents are blocked because the documents folder is not verified as protected from web access. Open WooCommerce > Settings > SemiAuto Invoicing > Storage and run the test.', 'semiauto-invoicing' ) );
			}
			$file = sanitize_key( $type ) . '/' . sanitize_file_name( $number . '-' . strtolower( wp_generate_password( 12, false ) ) . '.pdf' );
			if ( ! OG_PSR_PDF_Generator::atomic_publish( self::get_root() . $file, $pdf, '', self::get_filesystem(), '' ) ) {
				return new WP_Error( 'ogpsr_not_written', __( 'The file could not be saved on the server. Check the free disk space and the permissions of the uploads folder.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Security::ensure_directory_security( self::get_root() . sanitize_key( $type ) );
			return $file;
		}

		/**
		 * Absolute path of a document's file.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return string '' when the file is missing.
		 */
		public static function get_path( OG_PSR_Sales_Document $document ) {
			$path = self::get_root() . $document->get_file();
			$fs   = self::get_filesystem();
			return '' !== $document->get_file() && $fs && $fs->exists( $path ) && OG_PSR_Security::is_path_within( $path, OG_PSR_Security::resolve_upload_root() ) ? $path : '';
		}

		/**
		 * Prints a missing file again from the saved copy of its content, under the same number.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return string|WP_Error Absolute path.
		 */
		public static function restore( OG_PSR_Sales_Document $document ) {
			$path = self::get_path( $document );
			$type = OG_PSR_Sales_Document_Registry::get( $document->get_type() );
			if ( '' !== $path ) {
				return $path;
			}
			if ( ! $type ) {
				return new WP_Error( 'ogpsr_unknown_type', __( 'The file of this document is missing.', 'semiauto-invoicing' ) );
			}
			$order = wc_get_order( $document->get_order_id() );
			if ( $order && OG_PSR_PDF_Generator::is_personal_data_erased( $order ) ) {
				return new WP_Error( 'ogpsr_erased', __( 'The file of this document is missing. It is not made again, because the customer\'s personal data was erased from the order.', 'semiauto-invoicing' ) );
			}
			try {
				$pdf = OG_PSR_Sales_Document_Renderer::render( $type, $document->get_content() );
			} catch ( \Throwable $e ) {
				$pdf = new WP_Error( 'ogpsr_failed', $e->getMessage() );
			}
			$file = is_wp_error( $pdf ) ? $pdf : self::write( $document->get_type(), $document->get_number(), $pdf );
			if ( is_wp_error( $file ) ) {
				return $file;
			}
			OG_PSR_Sales_Document_Store::set_file( $document, $file );
			return self::get_root() . $file;
		}

		/**
		 * Deletes a file.
		 *
		 * @param string $file File, relative.
		 */
		public static function delete( $file ) {
			$path = self::get_root() . $file;
			$fs   = self::get_filesystem();
			if ( '' !== (string) $file && $fs && $fs->exists( $path ) && OG_PSR_Security::is_path_within( $path, OG_PSR_Security::resolve_upload_root() ) ) {
				$fs->delete( $path );
			}
		}

		/**
		 * Address for the shop.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @param bool                  $download Download instead of showing it.
		 * @return string
		 */
		public static function get_shop_url( OG_PSR_Sales_Document $document, $download = false ) {
			return add_query_arg(
				array(
					'action'   => 'ogpsr_sales_file',
					'document' => $document->get_id(),
					'download' => $download ? '1' : '0',
					'_wpnonce' => wp_create_nonce( 'ogpsr_sales_file_' . $document->get_id() ),
				),
				admin_url( 'admin-post.php' )
			);
		}

		/**
		 * Address of a preview.
		 *
		 * @param string $type     Type ID.
		 * @param int    $order_id Order ID.
		 * @return string
		 */
		public static function get_preview_url( $type, $order_id ) {
			return add_query_arg(
				array(
					'action'   => 'ogpsr_sales_file',
					'preview'  => $type,
					'order'    => (int) $order_id,
					'_wpnonce' => wp_create_nonce( 'ogpsr_sales_preview_' . (int) $order_id ),
				),
				admin_url( 'admin-post.php' )
			);
		}

		/**
		 * Address for the customer.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return string
		 */
		public static function get_customer_url( OG_PSR_Sales_Document $document ) {
			return add_query_arg(
				array(
					self::QUERY => $document->get_id(),
					'nonce'     => wp_create_nonce( 'ogpsr_sales_document_' . $document->get_id() ),
				),
				home_url( '/' )
			);
		}

		/**
		 * Shows the shop a document or a preview.
		 */
		public static function serve_shop() {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				self::refuse( __( 'You are not allowed to open this document.', 'semiauto-invoicing' ), 403 );
			}
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Verified below with the ID in the action.
			$nonce    = isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
			$preview  = isset( $_GET['preview'] ) && is_string( $_GET['preview'] ) ? sanitize_key( wp_unslash( $_GET['preview'] ) ) : '';
			$order_id = isset( $_GET['order'] ) && is_scalar( $_GET['order'] ) ? absint( wp_unslash( $_GET['order'] ) ) : 0;
			$id       = isset( $_GET['document'] ) && is_scalar( $_GET['document'] ) ? absint( wp_unslash( $_GET['document'] ) ) : 0;
			$download = isset( $_GET['download'] ) && '1' === $_GET['download'];
			// phpcs:enable
			if ( ! wp_verify_nonce( $nonce, '' !== $preview ? 'ogpsr_sales_preview_' . $order_id : 'ogpsr_sales_file_' . $id ) ) {
				self::refuse( __( 'This link is no longer valid. Go back, reload the page and try again.', 'semiauto-invoicing' ), 403 );
			}
			if ( '' !== $preview ) {
				$type = OG_PSR_Sales_Document_Registry::get( $preview );
				$pdf  = $type ? $type->preview( $order_id ) : new WP_Error( 'ogpsr_unknown_type', __( 'This document does not exist.', 'semiauto-invoicing' ) );
				if ( is_wp_error( $pdf ) ) {
					self::refuse( $pdf->get_error_message(), 409 );
				}
				self::send( $pdf, sanitize_file_name( $type->get_label() . '-' . __( 'Preview', 'semiauto-invoicing' ) . '.pdf' ), false );
			}
			$document = OG_PSR_Sales_Document_Store::get( $id );
			if ( ! $document ) {
				self::refuse( __( 'This document does not exist.', 'semiauto-invoicing' ), 404 );
			}
			$path = self::restore( $document );
			if ( is_wp_error( $path ) ) {
				self::refuse( $path->get_error_message(), 500 );
			}
			self::send( (string) self::get_filesystem()->get_contents( $path ), self::get_name( $document ), $download );
		}

		/**
		 * Hands a document out to the customer it belongs to. Customers never create or repeat a document.
		 */
		public static function serve_customer() {
			if ( ! isset( $_GET[ self::QUERY ] ) || ! is_scalar( $_GET[ self::QUERY ] ) ) {
				return;
			}
			$id    = absint( wp_unslash( $_GET[ self::QUERY ] ) );
			$nonce = isset( $_GET['nonce'] ) && is_string( $_GET['nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['nonce'] ) ) : '';
			if ( ! is_user_logged_in() || ! wp_verify_nonce( $nonce, 'ogpsr_sales_document_' . $id ) ) {
				self::refuse( __( 'This link is no longer valid. Please log in to your account and open the document there.', 'semiauto-invoicing' ), 403 );
			}
			$document = OG_PSR_Sales_Document_Store::get( $id );
			if ( ! $document || ! self::is_for_customer( $document, get_current_user_id() ) ) {
				self::refuse( __( 'This document is not available. Please contact the shop.', 'semiauto-invoicing' ), 404 );
			}
			self::send( (string) self::get_filesystem()->get_contents( self::get_path( $document ) ), self::get_name( $document ), true );
		}

		/**
		 * Whether a customer may have a document: it is theirs, the shop released it and its file exists.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @param int                   $user_id  User ID.
		 * @return bool
		 */
		public static function is_for_customer( OG_PSR_Sales_Document $document, $user_id ) {
			$type = OG_PSR_Sales_Document_Registry::get( $document->get_type() );
			return $user_id > 0 && $document->get_customer_id() === (int) $user_id && $type && $type->is_visible_to_customer( $document ) && '' !== self::get_path( $document );
		}

		/**
		 * File name for the person who gets it.
		 *
		 * @param OG_PSR_Sales_Document $document Document.
		 * @return string
		 */
		public static function get_name( OG_PSR_Sales_Document $document ) {
			return sanitize_file_name( $document->get_number() . '.pdf' );
		}

		/**
		 * Folder of the sales documents with a slash at the end.
		 *
		 * @return string
		 */
		private static function get_root() {
			return trailingslashit( wp_normalize_path( OG_PSR_Security::resolve_upload_root() ) ) . self::FOLDER . '/';
		}

		/**
		 * WordPress file access.
		 *
		 * @return WP_Filesystem_Base|null
		 */
		private static function get_filesystem() {
			global $wp_filesystem;
			if ( empty( $wp_filesystem ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				WP_Filesystem();
			}
			return $wp_filesystem instanceof WP_Filesystem_Base ? $wp_filesystem : null;
		}

		/**
		 * Sends a PDF and ends the request.
		 *
		 * @param string $pdf      Content.
		 * @param string $name     File name.
		 * @param bool   $download Download instead of showing it.
		 */
		private static function send( $pdf, $name, $download ) {
			// Notices of other plugins must not end up in the file.
			while ( ob_get_level() > 0 && ob_end_clean() ) {
				continue;
			}
			nocache_headers();
			header( 'Content-Type: application/pdf' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'Content-Disposition: ' . ( $download ? 'attachment' : 'inline' ) . '; filename="' . $name . '"' );
			header( 'Content-Length: ' . strlen( $pdf ) );
			header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
			echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- PDF file.
			exit;
		}

		/**
		 * Ends a request with a plain message.
		 *
		 * @param string $message Message.
		 * @param int    $code    HTTP status.
		 */
		private static function refuse( $message, $code ) {
			wp_die( esc_html( $message ), '', array( 'response' => (int) $code ) );
		}
	}
}
