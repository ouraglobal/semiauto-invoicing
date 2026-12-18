<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !class_exists( 'OG_PSR_Order_Metabox' ) ) {
    /**
     * Order Metabox Class
     * 
     * Adds custom metaboxes to the WooCommerce order edit screens,
     * allowing users to view, generate, and regenerate PDFs and XMLs.
     * 
     * @package SemiAutoInvoicing
     */
    class OG_PSR_Order_Metabox {
        /**
         * Register hooks and actions.
         */
        public function __construct() {
            add_action( 'add_meta_boxes', array($this, 'add_metabox') );
        }

        /**
         * Register the metabox on the shop_order post type, in the main column below the order items
         * (WooCommerce registers order data and items with high priority, this box with default priority).
         */
        public function add_metabox() {
            add_meta_box(
                'ogpsr_pdf_controls',
                __( 'Receipt & Invoice Documents', 'semiauto-invoicing' ),
                array($this, 'render_metabox'),
                'shop_order',
                'normal',
                'default'
            );
            // Support for HPOS (High-Performance Order Storage)
            add_meta_box(
                'ogpsr_pdf_controls',
                __( 'Receipt & Invoice Documents', 'semiauto-invoicing' ),
                array($this, 'render_metabox'),
                'woocommerce_page_wc-orders',
                'normal',
                'default'
            );
        }

        /**
         * Render the metabox content.
         * 
         * @param WC_Order|WP_Post $post The current order object or post object.
         */
        public function render_metabox( $post ) {
            // Handle both traditional posts and HPOS orders
            $order = ( $post instanceof WC_Order ? $post : wc_get_order( $post->ID ) );
            if ( !$order ) {
                return;
            }
            $order_id = $order->get_id();
            $enabled_formats = OG_PSR_Settings::get( 'ogpsr_receipt_formats', array('thermal') );
            if ( !is_array( $enabled_formats ) ) {
                $enabled_formats = array('thermal');
            }
            $store_details_changed = self::has_store_details_changed( $order );
            wp_nonce_field( 'ogpsr_regenerate_file', 'ogpsr_regenerate_nonce' );
            echo '<div class="ogpsr-pdf-controls">';
            // Documents are not created while the documents folder could be downloaded from the web: say so here instead
            // of failing silently (Storage settings hold the test and the instructions).
            if ( class_exists( 'OG_PSR_Security' ) && !OG_PSR_Security::ensure_directory_security() ) {
                echo '<div class="ogpsr-store-diff-notice" role="alert">';
                echo '    <span class="dashicons dashicons-lock" aria-hidden="true"></span>';
                echo '    <span>' . esc_html__( 'Documents are blocked: the documents folder is not verified as protected from web access.', 'semiauto-invoicing' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=pdf_smart_receipts&section=storage' ) ) . '">' . esc_html__( 'Protect it in Storage settings', 'semiauto-invoicing' ) . '</a></span>';
                echo '</div>';
            }
            if ( in_array( 'thermal', $enabled_formats, true ) ) {
                $thermal_exists = $this->check_pdf_exists( $order, 'thermal' );
                echo '<div class="ogpsr-pdf-item" data-format="thermal" role="group" aria-label="' . esc_attr__( 'Thermal Receipt', 'semiauto-invoicing' ) . '">';
                echo '  <div class="ogpsr-pdf-title">';
                echo '      <span class="ogpsr-dot ' . (( $thermal_exists ? 'success' : 'missing' )) . '" aria-hidden="true">●</span> ';
                echo esc_html__( 'Thermal Receipt', 'semiauto-invoicing' );
                echo '      <span class="spinner ogpsr-spinner" aria-hidden="true"></span>';
                echo '  </div>';
                echo '  <div class="ogpsr-pdf-status ' . esc_attr( ( $thermal_exists ? 'exists' : 'missing' ) ) . '" role="status" aria-live="polite">';
                echo ( $thermal_exists ? esc_html__( 'Status: Generated', 'semiauto-invoicing' ) : esc_html__( 'Status: Not Generated', 'semiauto-invoicing' ) );
                echo '  </div>';
                echo '  <div class="ogpsr-pdf-actions">';
                echo '      <button type="button" class="button button-primary ogpsr-regenerate-btn" data-order-id="' . esc_attr( $order_id ) . '" data-format="thermal" data-nonce="' . esc_attr( wp_create_nonce( 'ogpsr_regenerate_file' ) ) . '">';
                echo ( $thermal_exists ? esc_html__( 'Regenerate', 'semiauto-invoicing' ) : esc_html__( 'Generate', 'semiauto-invoicing' ) );
                echo '      </button>';
                echo '      <a href="' . esc_url( OG_PSR_Download_Handler::get_download_url( $order_id, 'thermal' ) ) . '" class="button ogpsr-download-link ' . (( $thermal_exists ? '' : 'ogpsr-hide' )) . '" target="_blank"';
                echo '>';
                echo esc_html__( 'Download', 'semiauto-invoicing' );
                echo '      </a>';
                echo '  </div>';
                if ( $thermal_exists && $store_details_changed ) {
                    echo '<div class="ogpsr-store-diff-notice">';
                    echo '    <span class="dashicons dashicons-info"></span>';
                    echo '    <span>' . esc_html__( 'This document was generated with different store details. Regenerating will update store details to current.', 'semiauto-invoicing' ) . '</span>';
                    echo '</div>';
                }
                echo '  <div class="ogpsr-mt-5">';
                echo '      <label>';
                echo '          <input type="checkbox" class="ogpsr-send-email" aria-label="' . esc_attr__( 'Send the Thermal Receipt by email to the customer', 'semiauto-invoicing' ) . '" />';
                echo esc_html__( 'Send email to customer', 'semiauto-invoicing' );
                echo '      </label>';
                echo '  </div>';
                echo '</div>';
            }
            if ( in_array( 'a4', $enabled_formats, true ) ) {
                /**
                 * Filters whether the primary invoice row is shown (another section may render the invoice instead).
                 *
                 * @param bool     $show  Default true.
                 * @param WC_Order $order Order.
                 */
                if ( apply_filters( 'ogpsr_show_primary_invoice_row', true, $order ) ) {
                    $a4_exists = $this->check_pdf_exists( $order, 'a4' );
                    $a4_locked = $a4_exists && OG_PSR_PDF_Generator::is_document_locked( $order );
                    echo '<div class="ogpsr-pdf-item" data-format="a4" role="group" aria-label="' . esc_attr__( 'A4 Invoice', 'semiauto-invoicing' ) . '">';
                    echo '  <div class="ogpsr-pdf-title">';
                    echo '      <span class="ogpsr-dot ' . (( $a4_exists ? 'success' : 'missing' )) . '" aria-hidden="true">●</span> ';
                    echo esc_html__( 'Primary Order Invoice', 'semiauto-invoicing' );
                    echo '      <span class="spinner ogpsr-spinner" aria-hidden="true"></span>';
                    echo '  </div>';
                    echo '  <div class="ogpsr-pdf-status ' . esc_attr( ( $a4_exists ? 'exists' : 'missing' ) ) . '" role="status" aria-live="polite">';
                    if ( $a4_locked ) {
                        echo esc_html__( 'Status: Issued (locked)', 'semiauto-invoicing' );
                    } else {
                        echo ( $a4_exists ? esc_html__( 'Status: Generated', 'semiauto-invoicing' ) : esc_html__( 'Status: Not Generated', 'semiauto-invoicing' ) );
                    }
                    echo '  </div>';
                    echo '  <div class="ogpsr-pdf-actions">';
                    echo '      <button type="button" class="button button-primary ogpsr-regenerate-btn" data-order-id="' . esc_attr( $order_id ) . '" data-format="a4" data-nonce="' . esc_attr( wp_create_nonce( 'ogpsr_regenerate_file' ) ) . '">';
                    if ( $a4_locked ) {
                        echo esc_html__( 'Get Issued Copy', 'semiauto-invoicing' );
                    } else {
                        echo ( $a4_exists ? esc_html__( 'Regenerate', 'semiauto-invoicing' ) : esc_html__( 'Generate', 'semiauto-invoicing' ) );
                    }
                    echo '      </button>';
                    echo '      <a href="' . esc_url( OG_PSR_Download_Handler::get_download_url( $order_id, 'a4' ) ) . '" class="button ogpsr-download-link ' . (( $a4_exists ? '' : 'ogpsr-hide' )) . '" target="_blank">';
                    echo esc_html__( 'Download', 'semiauto-invoicing' );
                    echo '      </a>';
                    echo '  </div>';
                    if ( $a4_exists && !$a4_locked && OG_PSR_PDF_Generator::is_sent_invoice_kept( $order ) && OG_PSR_PDF_Generator::has_content_changed( $order, 'a4', true ) ) {
                        echo '<div class="ogpsr-store-diff-notice">';
                        echo '    <span class="dashicons dashicons-info" aria-hidden="true"></span>';
                        echo '    <span>' . esc_html__( 'The order was changed after the customer received this invoice, so the invoice was kept as it is. "Regenerate" replaces it with a new version; send that version to the customer too.', 'semiauto-invoicing' ) . '</span>';
                        echo '</div>';
                    }
                    if ( $a4_exists && $store_details_changed && !$a4_locked ) {
                        echo '<div class="ogpsr-store-diff-notice">';
                        echo '    <span class="dashicons dashicons-info"></span>';
                        echo '    <span>' . esc_html__( 'This document was generated with different store details. Regenerating will update store details to current.', 'semiauto-invoicing' ) . '</span>';
                        echo '</div>';
                    }
                    echo '  <div class="ogpsr-mt-5">';
                    echo '      <label>';
                    echo '          <input type="checkbox" class="ogpsr-send-email" aria-label="' . esc_attr__( 'Send the A4 Invoice by email to the customer', 'semiauto-invoicing' ) . '" />';
                    echo esc_html__( 'Send email to customer', 'semiauto-invoicing' );
                    echo '      </label>';
                    echo '  </div>';
                    echo '</div>';
                }
            }
            if ( in_array( 'packaging', $enabled_formats, true ) ) {
                $pkg_exists = $this->check_pdf_exists( $order, 'packaging' );
                echo '<div class="ogpsr-pdf-item" data-format="packaging" role="group" aria-label="' . esc_attr__( 'Packaging Slip', 'semiauto-invoicing' ) . '">';
                echo '  <div class="ogpsr-pdf-title">';
                echo '      <span class="ogpsr-dot ' . (( $pkg_exists ? 'success' : 'missing' )) . '" aria-hidden="true">●</span> ';
                echo esc_html__( 'Packaging Slip', 'semiauto-invoicing' );
                echo '      <span class="spinner ogpsr-spinner" aria-hidden="true"></span>';
                echo '  </div>';
                echo '  <div class="ogpsr-pdf-status ' . esc_attr( ( $pkg_exists ? 'exists' : 'missing' ) ) . '" role="status" aria-live="polite">';
                echo ( $pkg_exists ? esc_html__( 'Status: Generated', 'semiauto-invoicing' ) : esc_html__( 'Status: Not Generated', 'semiauto-invoicing' ) );
                echo '  </div>';
                echo '  <div class="ogpsr-pdf-actions">';
                echo '      <button type="button" class="button button-primary ogpsr-regenerate-btn" data-order-id="' . esc_attr( $order_id ) . '" data-format="packaging" data-nonce="' . esc_attr( wp_create_nonce( 'ogpsr_regenerate_file' ) ) . '">';
                echo ( $pkg_exists ? esc_html__( 'Regenerate', 'semiauto-invoicing' ) : esc_html__( 'Generate', 'semiauto-invoicing' ) );
                echo '      </button>';
                echo '      <a href="' . esc_url( OG_PSR_Download_Handler::get_download_url( $order_id, 'packaging' ) ) . '" class="button ogpsr-download-link ' . (( $pkg_exists ? '' : 'ogpsr-hide' )) . '" target="_blank">';
                echo esc_html__( 'Download', 'semiauto-invoicing' );
                echo '      </a>';
                echo '  </div>';
                if ( $pkg_exists && $store_details_changed ) {
                    echo '<div class="ogpsr-store-diff-notice">';
                    echo '    <span class="dashicons dashicons-info"></span>';
                    echo '    <span>' . esc_html__( 'This document was generated with different store details. Regenerating will update store details to current.', 'semiauto-invoicing' ) . '</span>';
                    echo '</div>';
                }
                echo '  <div class="ogpsr-mt-5">';
                echo '      <label>';
                echo '          <input type="checkbox" class="ogpsr-send-email" aria-label="' . esc_attr__( 'Send the Packaging Slip by email to the customer', 'semiauto-invoicing' ) . '" />';
                echo esc_html__( 'Send email to customer', 'semiauto-invoicing' );
                echo '      </label>';
                echo '  </div>';
                echo '</div>';
            }
            echo '</div>';
        }

        /**
         * Check if PDF exists for order
         *
         * @param WC_Order $order
         * @param string   $format
         * @return bool
         */
        private function check_pdf_exists( $order, $format ) {
            if ( !class_exists( 'OG_PSR_Document_Registry' ) ) {
                return false;
            }
            // OPTIMIZATION: Check meta path first via Document Registry
            $meta_key = OG_PSR_Document_Registry::get_meta_key( $format );
            if ( $meta_key ) {
                $path = ( $order ? $order->get_meta( $meta_key ) : '' );
                // Security: Enforce central security barrier and authoritative document validation
                if ( $path && class_exists( 'OG_PSR_Document_Registry' ) && OG_PSR_Document_Registry::validate_document_file( $path, $format ) ) {
                    return true;
                }
            }
            // Fallback: Scan filesystem directory for matching files (documents stored before their path was saved in
            // the order). A scan that found nothing is remembered for a few hours so the order screen does not list the
            // whole folder on every load; a newly generated document is found through its order meta above.
            $scan_cache_key = 'ogpsr_doc_scan_' . sanitize_key( (string) $format ) . '_' . (( $order ? (int) $order->get_id() : 0 ));
            if ( $order && 'none' === get_transient( $scan_cache_key ) ) {
                return false;
            }
            $upload_dir = wp_upload_dir();
            $subdir = OG_PSR_Document_Registry::get_storage_subdir_by_format( $format );
            $prefix = OG_PSR_Document_Registry::get_filename_prefix( $format );
            if ( !$subdir || !$prefix ) {
                return false;
            }
            $base_dir = ( class_exists( 'OG_PSR_Security' ) ? OG_PSR_Security::resolve_upload_root() : wp_normalize_path( wp_upload_dir()['basedir'] . '/semiauto-invoicing' ) );
            $dir = $base_dir . '/' . $subdir;
            $existing = array();
            global $wp_filesystem;
            if ( empty( $wp_filesystem ) ) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                WP_Filesystem();
            }
            if ( $wp_filesystem && $wp_filesystem->is_dir( $dir ) ) {
                $dir_list = $wp_filesystem->dirlist( $dir );
                if ( is_array( $dir_list ) ) {
                    $file_prefix = $prefix . $order->get_id() . '-';
                    foreach ( $dir_list as $file_info ) {
                        $name = $file_info['name'];
                        if ( 0 === strpos( $name, $file_prefix ) && '.pdf' === substr( $name, -4 ) ) {
                            $candidate_file = $dir . '/' . $name;
                            if ( class_exists( 'OG_PSR_Document_Registry' ) && OG_PSR_Document_Registry::validate_document_file( $candidate_file, $format ) && OG_PSR_PDF_Generator::is_file_of_order( $order, $format, $candidate_file ) ) {
                                $existing[] = $candidate_file;
                            }
                        }
                    }
                }
            }
            // Update meta if found via fallback
            if ( !empty( $existing ) ) {
                if ( $order && $meta_key ) {
                    $order->update_meta_data( $meta_key, $existing[0] );
                    $order->save();
                }
                return true;
            }
            if ( $order ) {
                set_transient( $scan_cache_key, 'none', 6 * HOUR_IN_SECONDS );
            }
            return false;
        }

        /**
         * Checks if store identity has changed since the order document was generated.
         *
         * @param WC_Order|WC_Abstract_Order $order
         * @return bool
         */
        public static function has_store_details_changed( $order ) {
            if ( !is_a( $order, 'WC_Abstract_Order' ) ) {
                return false;
            }
            $generated_sig = $order->get_meta( '_ogpsr_generated_store_sig', true );
            if ( !empty( $generated_sig ) ) {
                return OG_PSR_PDF_Generator::get_current_store_signature() !== $generated_sig;
            }
            $generated_country = $order->get_meta( '_ogpsr_generated_store_country', true );
            if ( !empty( $generated_country ) ) {
                return OG_PSR_PDF_Generator::get_current_store_country() !== $generated_country;
            }
            return false;
        }

    }

}