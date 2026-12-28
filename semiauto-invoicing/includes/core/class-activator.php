<?php

/**
 * Plugin Activator & Lifecycle Manager
 * 
 * Handles activation dependencies, version isolation, and uninstallation cleanup.
 * 
 * @package SemiAutoInvoicing
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class OG_PSR_Activator {
    /**
     * One-time event that tests the storage protection shortly after an installation or update.
     */
    const STORAGE_CHECK_EVENT = 'ogpsr_check_storage_protection';

    /**
     * Singleton instance
     */
    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize lifecycle hooks and background listeners
     */
    public function init() {
        // Bind recurring daily cleanup event
        add_action( 'ogpsr_daily_cleanup_event', array(__CLASS__, 'execute_daily_cleanup') );
        // Test that the documents folder cannot be opened from the web: daily, and once after an update.
        add_action( 'ogpsr_daily_cleanup_event', array(__CLASS__, 'check_storage_protection') );
        add_action( self::STORAGE_CHECK_EVENT, array(__CLASS__, 'check_storage_protection') );
        if ( OG_PSR_VERSION !== get_option( 'ogpsr_rewrite_version', '' ) ) {
            self::schedule_storage_check();
        }
    }

    /**
     * Plans the storage protection test after an installation or update, outside the page load.
     */
    private static function schedule_storage_check() {
        if ( !wp_next_scheduled( self::STORAGE_CHECK_EVENT ) ) {
            wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::STORAGE_CHECK_EVENT );
        }
    }

    /**
     * Tests that the documents folder cannot be opened from the web. The security class is loaded with WooCommerce
     * only; without WooCommerce there are no new documents to protect.
     */
    public static function check_storage_protection() {
        if ( class_exists( 'OG_PSR_Security' ) ) {
            OG_PSR_Security::run_automatic_protection_check();
        }
    }

    /**
     * Activation logic
     */
    public static function activate() {
        // 1. Register endpoints and flush rewrite rules (soft flush)
        if ( class_exists( 'OG_PSR_Account_Hub' ) ) {
            OG_PSR_Account_Hub::register_endpoint();
            update_option( 'ogpsr_rewrite_version', OG_PSR_VERSION );
        }
        // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.flush_rewrite_rules_flush_rewrite_rules -- Executed strictly on plugin activation hook.
        flush_rewrite_rules( false );
        // 2. Schedule cleanup events
        if ( !wp_next_scheduled( 'ogpsr_daily_cleanup_event' ) ) {
            wp_schedule_event( time(), 'daily', 'ogpsr_daily_cleanup_event' );
        }
        self::schedule_storage_check();
    }

    /**
     * Plugin Deactivation Callback
     *
     * Automatically called by WordPress via register_deactivation_hook().
     * Clears all recurring cron events (temporary PDF/cache purges and async API pollers)
     * from the WordPress cron table to comply with WordPress.org guidelines.
     */
    public static function deactivate() {
        wp_clear_scheduled_hook( 'ogpsr_daily_cleanup_event' );
        wp_clear_scheduled_hook( self::STORAGE_CHECK_EVENT );
        if ( function_exists( 'as_unschedule_action' ) ) {
            // One problem email is planned at a time.
            as_unschedule_action( 'ogpsr_send_problem_email' );
            as_unschedule_all_actions( 'ogpsr_refresh_documents' );
            as_unschedule_all_actions( 'ogpsr_check_documents' );
        }
    }

    /**
     * Daily Maintenance & Storage Cleanup Callback
     *
     * Automatically removes orphaned temporary export files and flushes expired caches.
     */
    public static function execute_daily_cleanup() {
        $upload_dir = wp_upload_dir();
        $temp_dir = $upload_dir['basedir'] . '/semiauto-invoicing/temp';
        global $wp_filesystem;
        if ( empty( $wp_filesystem ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }
        if ( $wp_filesystem && $wp_filesystem->is_dir( $temp_dir ) ) {
            $files = $wp_filesystem->dirlist( $temp_dir );
            if ( is_array( $files ) ) {
                $now = time();
                foreach ( $files as $name => $file_info ) {
                    // Purge temporary export ZIPs and scratch files older than 24 hours
                    if ( isset( $file_info['lastmodunix'] ) && $now - $file_info['lastmodunix'] > 86400 ) {
                        $wp_filesystem->delete( $temp_dir . '/' . $name );
                    }
                }
            }
        }
    }

    /**
     * Check if WooCommerce is active on the current installation.
     *
     * Validates active plugin records across both single-site and WordPress Multisite (WPMS)
     * network-activated plugin environments prior to running dependent receipt/invoice logic.
     *
     * @return bool True if WooCommerce is active, false otherwise.
     */
    public function is_woocommerce_active() {
        $active_plugins = (array) get_option( 'active_plugins', array() );
        if ( in_array( 'woocommerce/woocommerce.php', $active_plugins, true ) ) {
            return true;
        }
        if ( is_multisite() ) {
            $active_sitewide_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );
            if ( isset( $active_sitewide_plugins['woocommerce/woocommerce.php'] ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Version Isolation Guard
     * Prevents fatal errors if multiple files attempt to load simultaneously.
     * Dual-version deactivation and license management are handled natively by Freemius SDK.
     */
    public static function runtime_version_guard() {
        if ( defined( 'OG_PSR_LOADED' ) ) {
            return false;
        }
        define( 'OG_PSR_LOADED', true );
        return true;
    }

    /**
     * Deep Cleanup on Plugin Uninstall
     *
     * Executed via Freemius SDK's 'after_uninstall' lifecycle hook (ogpsr_fs()->add_action('after_uninstall')).
     * Standard uninstall.php is intentionally avoided per official Freemius guidelines to ensure that
     * deleting an inactive Free plugin edition during/after a Premium upgrade does NOT inadvertently
     * purge active database options, post meta, or generated receipts.
     *
     * Cleanup executes ONLY when the merchant has explicitly enabled the 'ogpsr_delete_on_uninstall'
     * opt-in toggle in the plugin Storage settings.
     */
    public static function uninstall_cleanup() {
        if ( 'yes' !== get_option( 'ogpsr_delete_on_uninstall', 'no' ) ) {
            return;
        }
        global $wpdb;
        // Issued invoices and credit notes must be retained: when documents were issued, their records, numbers,
        // numbering counters and files are kept (read before the options are deleted).
        $keep_issued = 'yes' === get_option( 'ogpsr_documents_issued', 'no' );
        $keep_meta = array(
            '_ogpsr_document_ledger',
            '_ogpsr_document_locked',
            '_ogpsr_invoice_number',
            '_ogpsr_credit_note_number',
            '_ogpsr_a4_path',
            '_ogpsr_xml_invoice_path',
            '_ogpsr_xml_file_path',
            '_ogpsr_xml_profile_paths',
            '_ogpsr_companion_pdf_paths',
            '_ogpsr_recovery'
        );
        $keep_opts = array(
            'ogpsr_documents_issued',
            'ogpsr_next_sequential_number',
            'ogpsr_a4_invoice_counter',
            'ogpsr_a4_cn_counter',
            'ogpsr_thermal_receipt_counter'
        );
        // 1. Delete Options
        $like_options = $wpdb->esc_like( 'ogpsr_' ) . '%';
        $ko = ( $keep_issued ? $keep_opts : array_fill( 0, 5, '' ) );
        $km = ( $keep_issued ? $keep_meta : array_fill( 0, 10, '' ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-prefixed rows (LIKE match); no core API deletes by key prefix.
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT IN ( %s, %s, %s, %s, %s )",
            $like_options,
            $ko[0],
            $ko[1],
            $ko[2],
            $ko[3],
            $ko[4]
        ) );
        delete_option( 'woocommerce_ogpsr_recovery_question_settings' );
        // Settings of the plugin's own WooCommerce e-mail.
        // 1b. Delete the plugin's transients (cached CSS / logo, preview order, scan results); they are stored as
        // '_transient_ogpsr_*' / '_transient_timeout_ogpsr_*' options, which the 'ogpsr_%' match above does not reach.
        $like_transient = $wpdb->esc_like( '_transient_ogpsr_' ) . '%';
        $like_timeout = $wpdb->esc_like( '_transient_timeout_ogpsr_' ) . '%';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-prefixed transients (LIKE match); no core API deletes by key prefix.
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like_transient, $like_timeout ) );
        // 2. Delete Post Meta
        $like_pm_psr = $wpdb->esc_like( 'ogpsr_' ) . '%';
        $like_pm_upsr = $wpdb->esc_like( '_ogpsr_' ) . '%';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-prefixed rows (LIKE match); no core API deletes by key prefix.
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->postmeta} WHERE ( meta_key LIKE %s OR meta_key LIKE %s ) AND meta_key NOT IN ( %s, %s, %s, %s, %s, %s, %s, %s, %s, %s )",
            $like_pm_psr,
            $like_pm_upsr,
            $km[0],
            $km[1],
            $km[2],
            $km[3],
            $km[4],
            $km[5],
            $km[6],
            $km[7],
            $km[8],
            $km[9]
        ) );
        // 3. HPOS Meta Cleanup
        $order_meta_table = "{$wpdb->prefix}wc_orders_meta";
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-prefixed rows (LIKE match); no core API deletes by key prefix.
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $order_meta_table ) ) === $order_meta_table ) {
            $like_psr = $wpdb->esc_like( 'ogpsr_' ) . '%';
            $like_upsr = $wpdb->esc_like( '_ogpsr_' ) . '%';
            // Table names cannot be parameterised via prepare(); esc_sql() is the correct hardening method here.
            $safe_table = esc_sql( $order_meta_table );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Uninstall cleanup of plugin-prefixed rows (LIKE match); no core API deletes by key prefix.
            $wpdb->query( $wpdb->prepare(
                "DELETE FROM `{$safe_table}` WHERE ( meta_key LIKE %s OR meta_key LIKE %s ) AND meta_key NOT IN ( %s, %s, %s, %s, %s, %s, %s, %s, %s, %s )",
                $like_psr,
                $like_upsr,
                $km[0],
                $km[1],
                $km[2],
                $km[3],
                $km[4],
                $km[5],
                $km[6],
                $km[7],
                $km[8],
                $km[9]
            ) );
        }
        // 3b. Delete the acceptance of the terms stored for each admin user.
        delete_metadata(
            'user',
            0,
            'ogpsr_terms_accepted',
            '',
            true
        );
        delete_metadata(
            'user',
            0,
            'ogpsr_recovery_rules_seen',
            '',
            true
        );
        // 4. Files: the documents are business records with a legal retention period, so they stay on the server (with the
        // files that protect their folders). Only temporary files are deleted.
        $upload_dir = wp_upload_dir();
        $temp_dir = wp_normalize_path( $upload_dir['basedir'] . '/semiauto-invoicing/temp' );
        global $wp_filesystem;
        if ( empty( $wp_filesystem ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }
        if ( $wp_filesystem && $wp_filesystem->is_dir( $temp_dir ) ) {
            $wp_filesystem->delete( $temp_dir, true );
        }
    }

}
