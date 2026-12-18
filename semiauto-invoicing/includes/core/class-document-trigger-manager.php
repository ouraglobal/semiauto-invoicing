<?php

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Automates Document generation on Order Status triggers
 *
 * @package SemiAutoInvoicing
 */
final class OG_PSR_Document_Trigger_Manager {
    /**
     * Scheduled action that makes the outdated documents of an order again.
     */
    const REFRESH_HOOK = 'ogpsr_refresh_documents';

    private const DOCUMENT_SETTINGS = array(
        'thermal'   => 'ogpsr_thermal_generation_trigger',
        'a4'        => 'ogpsr_a4_generation_trigger',
        'packaging' => 'ogpsr_packaging_generation_trigger',
    );

    /**
     * Register hooks dynamically based on store settings
     */
    public static function init() {
        foreach ( self::DOCUMENT_SETTINGS as $document_type => $setting_key ) {
            $status = sanitize_key( OG_PSR_Settings::get( $setting_key, '' ) );
            if ( '' === $status ) {
                continue;
            }
            add_action( 'woocommerce_order_status_' . $status, function ( $order_id ) use($document_type) {
                self::generate_document( (int) $order_id, $document_type );
            }, 20 );
        }
        // REST API Order Creation Trigger
        add_action(
            'woocommerce_rest_insert_shop_order_object',
            array(__CLASS__, 'handle_rest_order_creation'),
            20,
            3
        );
        // New orders that start as "Pending payment": classic checkout, and orders the shop adds (after WooCommerce saved
        // them at priority 40).
        add_action( 'woocommerce_checkout_order_processed', array(__CLASS__, 'handle_new_pending_order'), 20 );
        add_action( 'woocommerce_process_shop_order_meta', array(__CLASS__, 'handle_new_pending_order'), 60 );
        add_action( 'woocommerce_update_order', array(__CLASS__, 'schedule_refresh'), 20 );
        add_action( self::REFRESH_HOOK, array(__CLASS__, 'refresh_documents') );
    }

    /**
     * Creates the documents set to "Pending payment" for a new order. WooCommerce announces no status change for an
     * order that starts with this status (checkout, or added by the shop).
     *
     * @param int $order_id Order ID.
     */
    public static function handle_new_pending_order( $order_id ) {
        if ( !in_array( 'pending', array_map( static fn( $setting_key ) => (string) OG_PSR_Settings::get( $setting_key, '' ), self::DOCUMENT_SETTINGS ), true ) ) {
            return;
        }
        $order = wc_get_order( $order_id );
        if ( !$order instanceof WC_Order || !$order->has_status( 'pending' ) ) {
            return;
        }
        foreach ( self::DOCUMENT_SETTINGS as $document_type => $setting_key ) {
            if ( 'pending' === OG_PSR_Settings::get( $setting_key, '' ) && '' === OG_PSR_PDF_Generator::get_customer_file( $order, $document_type ) ) {
                self::generate_document( $order->get_id(), $document_type );
            }
        }
    }

    /**
     * Plans new versions of the existing documents after an order was changed, so nobody downloads an outdated one.
     * Issued and sent invoices, and the documents of cancelled, failed and refunded orders, stay as they are.
     *
     * @param int $order_id Order ID.
     */
    public static function schedule_refresh( $order_id ) {
        if ( !function_exists( 'as_schedule_single_action' ) || !did_action( 'action_scheduler_init' ) || empty( self::get_outdated_documents( $order_id ) ) ) {
            return;
        }
        $args = array((int) $order_id);
        if ( false === as_next_scheduled_action( self::REFRESH_HOOK, $args, 'semiauto-invoicing' ) ) {
            as_schedule_single_action(
                time() + MINUTE_IN_SECONDS,
                self::REFRESH_HOOK,
                $args,
                'semiauto-invoicing'
            );
        }
    }

    /**
     * Makes the outdated documents of an order again (planned by schedule_refresh()).
     *
     * @param int $order_id Order ID.
     */
    public static function refresh_documents( $order_id ) {
        foreach ( self::get_outdated_documents( $order_id ) as $document_type ) {
            self::generate_document( (int) $order_id, $document_type );
        }
    }

    /**
     * Existing documents of an order that no longer match it.
     *
     * @param int $order_id Order ID.
     * @return string[]
     */
    private static function get_outdated_documents( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( !$order instanceof WC_Order || $order->has_status( array(
            'cancelled',
            'failed',
            'refunded',
            'trash'
        ) ) ) {
            return array();
        }
        return array_filter( array_keys( self::DOCUMENT_SETTINGS ), static fn( $document_type ) => OG_PSR_PDF_Generator::is_format_enabled( $document_type ) && OG_PSR_PDF_Generator::needs_refresh( $order, $document_type ) );
    }

    /**
     * Handle orders created via WooCommerce REST API (POST /wp-json/wc/v3/orders)
     *
     * @param WC_Order         $order   The WC_Order object
     * @param WP_REST_Request  $request The REST request object
     * @param bool             $creating True if order is being created
     */
    public static function handle_rest_order_creation( $order, $request, $creating ) {
        if ( !$creating || !$order instanceof WC_Order ) {
            return;
        }
        $order_status = $order->get_status();
        foreach ( self::DOCUMENT_SETTINGS as $document_type => $setting_key ) {
            $status = sanitize_key( OG_PSR_Settings::get( $setting_key, '' ) );
            if ( '' !== $status && $status === $order_status ) {
                self::generate_document( $order->get_id(), $document_type );
            }
        }
    }

    /**
     * Execute PDF generation using the core PDF Generator service
     */
    private static function generate_document( $order_id, $document_type ) {
        $order = wc_get_order( $order_id );
        if ( !$order ) {
            return;
        }
        if ( !class_exists( 'OG_PSR_PDF_Generator' ) ) {
            return;
        }
        // A trigger saved for a document that is switched off creates nothing: no screen would show the file.
        if ( isset( self::DOCUMENT_SETTINGS[$document_type] ) && !OG_PSR_PDF_Generator::is_format_enabled( $document_type ) ) {
            return;
        }
        // Document generation runs inside order status changes and REST order creation: an error while rendering must
        // never stop the order itself. The failure is logged and the document can be generated again from the order.
        try {
            $pdf_gen = new OG_PSR_PDF_Generator();
            switch ( $document_type ) {
                case 'thermal':
                    $pdf_gen->generate_thermal( $order_id );
                    break;
                case 'a4':
                    $pdf_gen->generate_a4( $order_id );
                    break;
                case 'packaging':
                    $pdf_gen->generate_packaging( $order_id );
                    break;
                default:
                    break;
            }
        } catch ( \Throwable $e ) {
            if ( class_exists( 'OG_PSR_Logger' ) ) {
                OG_PSR_Logger::error( 'Document generation failed (' . sanitize_key( (string) $document_type ) . '): ' . $e->getMessage(), $order_id );
            }
            OG_PSR_PDF_Generator::report_failure( $order_id, (string) $document_type, $e->getMessage() );
        }
    }

}
