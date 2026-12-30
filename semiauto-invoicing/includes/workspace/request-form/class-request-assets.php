<?php
/**
 * Styles and scripts of the request forms.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Assets' ) ) {
	/**
	 * Registers the files. They are loaded only on pages with a form, in the editor of WordPress and on the pages of the quotes.
	 */
	class OG_PSR_Request_Assets {

		const FORM  = 'ogpsr-request-form';
		const BLOCK = 'ogpsr-request-block';
		const ADMIN = 'ogpsr-request-admin';

		/**
		 * Connects the files.
		 */
		public static function init() {
			add_action( 'init', array( __CLASS__, 'register' ), 9 );
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_early' ), 20 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin' ), 32 );
		}

		/**
		 * Registers the files of the form and of the block. block.json names them.
		 */
		public static function register() {
			self::add( 'style', self::FORM, 'assets/css/ogpsr-request-form.css' );
			self::add( 'script', self::FORM, 'assets/js/ogpsr-request-form.js' );
			self::add( 'script', self::BLOCK, 'assets/js/ogpsr-request-block.js', array( 'wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ) );
			wp_set_script_translations( self::BLOCK, 'semiauto-invoicing', OG_PSR_PATH . 'languages' );
		}

		/**
		 * Registers a file.
		 *
		 * @param string   $kind   "style" or "script".
		 * @param string   $handle Handle.
		 * @param string   $file   Path within the plugin.
		 * @param string[] $needs  Handles it needs.
		 */
		private static function add( $kind, $handle, $file, array $needs = array() ) {
			if ( 'style' === $kind ) {
				wp_register_style( $handle, OG_PSR_URL . $file, $needs, OG_PSR_Workspace_Assets::get_version( $file ) );
			} else {
				wp_register_script( $handle, OG_PSR_URL . $file, $needs, OG_PSR_Workspace_Assets::get_version( $file ), true );
			}
		}

		/**
		 * Loads the files of a form that is being printed.
		 *
		 * @param array $form Form.
		 */
		public static function enqueue( array $form ) {
			wp_enqueue_style( self::FORM );
			wp_enqueue_script( self::FORM );
			/**
			 * Runs when the files of a form are loaded.
			 *
			 * @param array $form Form.
			 */
			do_action( 'ogpsr_request_assets', $form );
		}

		/**
		 * Loads the styles in the head where the form is known to come, so that it does not appear without them first.
		 */
		public static function enqueue_early() {
			$post = is_singular() ? get_post() : null;
			if ( ( $post && has_shortcode( $post->post_content, OG_PSR_Request_View::SHORTCODE ) ) || ( $post && is_singular( 'product' ) && OG_PSR_Request_View::is_offered( wc_get_product( $post->ID ) ) ) ) {
				wp_enqueue_style( self::FORM );
			}
		}

		/**
		 * Loads the files on the pages of the quotes.
		 */
		public static function enqueue_admin() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses the files.
			$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			if ( ! class_exists( 'OG_PSR_Section_Quotes' ) || OG_PSR_Workspace_Menu::get_slug( OG_PSR_Section_Quotes::ID ) !== $page ) {
				return;
			}
			self::add( 'style', self::ADMIN, 'assets/css/ogpsr-request-admin.css', array( OG_PSR_Quote_Assets::HANDLE ) );
			wp_enqueue_style( self::ADMIN );
			wp_enqueue_style( self::FORM );
		}
	}
}
