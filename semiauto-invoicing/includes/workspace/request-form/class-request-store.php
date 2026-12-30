<?php
/**
 * Requests visitors sent.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Store' ) ) {
	/**
	 * Saves, finds and deletes requests. They are private entries of WordPress without an address, a page or a REST route.
	 */
	class OG_PSR_Request_Store {

		const TYPE = 'ogpsr_request';

		/**
		 * Folder of the files visitors sent, inside the protected folder of the documents.
		 */
		const FILES = 'request-files';

		/**
		 * Daily clean-up.
		 */
		const TASK = 'ogpsr_requests_clean';

		/**
		 * States: not answered yet, a quote was written, closed without a quote.
		 */
		const FRESH  = 'ogpsr-new';
		const QUOTED = 'ogpsr-quoted';
		const CLOSED = 'ogpsr-closed';

		/**
		 * Everything that was entered; address for privacy requests; the quote; the code that ties a new quote to its request.
		 */
		const META_DATA  = '_ogpsr_request';
		const META_EMAIL = '_ogpsr_request_email';
		const META_ORDER = '_ogpsr_request_order';
		const META_TOKEN = '_ogpsr_request_token';

		/**
		 * Requests the daily clean-up looks at in one run.
		 */
		const BATCH = 200;

		/**
		 * Registers the requests and their clean-up.
		 */
		public static function init() {
			add_action( 'init', array( __CLASS__, 'register' ), 5 );
			add_action( self::TASK, array( __CLASS__, 'clean_up' ) );
			add_action( 'before_delete_post', array( __CLASS__, 'before_delete' ), 10, 2 );
			add_action( 'deactivate_' . plugin_basename( OG_PSR_FILE ), array( __CLASS__, 'stop_task' ) );
		}

		/**
		 * Registers the kind of entry and its states.
		 */
		public static function register() {
			register_post_type(
				self::TYPE,
				array(
					'label'               => __( 'Quote requests', 'semiauto-invoicing' ),
					'public'              => false,
					'show_ui'             => false,
					'show_in_rest'        => false,
					'exclude_from_search' => true,
					'can_export'          => false,
					'rewrite'             => false,
					'query_var'           => false,
					'delete_with_user'    => false,
					'supports'            => array( 'title' ),
				)
			);
			foreach ( array_keys( self::get_states() ) as $state ) {
				if ( 'trash' !== $state ) {
					register_post_status( $state, array( 'internal' => true ) );
				}
			}
			if ( ! wp_next_scheduled( self::TASK ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::TASK );
			}
		}

		/**
		 * Names of the states.
		 *
		 * @return array<string, string>
		 */
		public static function get_states() {
			return array(
				self::FRESH  => __( 'New', 'semiauto-invoicing' ),
				self::QUOTED => __( 'Quote written', 'semiauto-invoicing' ),
				self::CLOSED => __( 'Closed', 'semiauto-invoicing' ),
				'trash'      => __( 'Trash', 'semiauto-invoicing' ),
			);
		}

		/**
		 * Saves a request.
		 *
		 * @param array $data "form", "form_name", "fields" (id, type, label, value), "page", "privacy" and what else belongs to it.
		 * @return int|WP_Error ID.
		 */
		public static function add( array $data ) {
			$values = array_column( $data['fields'], 'value', 'id' );
			$texts  = array();
			foreach ( $data['fields'] as $field ) {
				$texts[] = OG_PSR_Request_Fields::get_text( $field, $field['value'] );
			}
			return wp_insert_post(
				wp_slash(
					array(
						'post_type'    => self::TYPE,
						'post_status'  => self::FRESH,
						'post_title'   => (string) ( $values['name'] ?? '' ),
						'post_content' => implode( "\n", $texts ), // For the search in the list.
						'post_author'  => 0,
						'meta_input'   => array(
							self::META_DATA  => $data,
							self::META_EMAIL => strtolower( (string) ( $values['email'] ?? '' ) ),
							self::META_TOKEN => wp_generate_uuid4(),
						),
					)
				),
				true
			);
		}

		/**
		 * A request.
		 *
		 * @param int $id ID.
		 * @return array|null
		 */
		public static function get( $id ) {
			$post = $id > 0 ? get_post( $id ) : null;
			$data = $post && self::TYPE === $post->post_type ? get_post_meta( $post->ID, self::META_DATA, true ) : null;
			if ( ! is_array( $data ) ) {
				return null;
			}
			return array(
				'id'    => $post->ID,
				'state' => $post->post_status,
				'time'  => (int) get_post_timestamp( $post ),
				'email' => (string) get_post_meta( $post->ID, self::META_EMAIL, true ),
				'token' => (string) get_post_meta( $post->ID, self::META_TOKEN, true ),
				'order' => (int) get_post_meta( $post->ID, self::META_ORDER, true ),
			) + $data + array(
				'form'      => '',
				'form_name' => '',
				'fields'    => array(),
				'page'      => '',
			);
		}

		/**
		 * Value of a field.
		 *
		 * @param array  $request Request.
		 * @param string $id      Field ID.
		 * @return mixed
		 */
		public static function get_value( array $request, $id ) {
			return array_column( $request['fields'], 'value', 'id' )[ $id ] ?? '';
		}

		/**
		 * Finds requests, newest first.
		 *
		 * @param array $args "state", "search", "period" (first moment and first moment after it, UTC), "limit" and "page".
		 * @return array{items: array, total: int}
		 */
		public static function find( array $args = array() ) {
			$query = new WP_Query(
				array(
					'post_type'           => self::TYPE,
					'post_status'         => $args['state'] ?? array( self::FRESH, self::QUOTED, self::CLOSED ),
					's'                   => (string) ( $args['search'] ?? '' ),
					'posts_per_page'      => (int) ( $args['limit'] ?? 20 ),
					'paged'               => (int) ( $args['page'] ?? 1 ),
					'orderby'             => 'ID',
					'order'               => 'DESC',
					'ignore_sticky_posts' => true,
					'suppress_filters'    => false,
					'date_query'          => empty( $args['period'] ) ? array() : array(
						array(
							'column'    => 'post_date_gmt',
							'after'     => $args['period'][0],
							'before'    => gmdate( 'Y-m-d H:i:s', strtotime( $args['period'][1] . ' UTC' ) - 1 ),
							'inclusive' => true,
						),
					),
				)
			);
			return array(
				'items' => array_values( array_filter( array_map( array( __CLASS__, 'get' ), wp_list_pluck( $query->posts, 'ID' ) ) ) ),
				'total' => (int) $query->found_posts,
			);
		}

		/**
		 * Number of requests in each state.
		 *
		 * @return array<string, int>
		 */
		public static function count() {
			$counts = (array) wp_count_posts( self::TYPE );
			$out    = array();
			foreach ( array_keys( self::get_states() ) as $state ) {
				$out[ $state ] = (int) ( $counts[ $state ] ?? 0 );
			}
			return $out;
		}

		/**
		 * Request whose quote has this code.
		 *
		 * @param string $token Code.
		 * @return array|null
		 */
		public static function find_by_token( $token ) {
			if ( ! wp_is_uuid( $token ) ) {
				return null;
			}
			$ids = self::find_ids( self::META_TOKEN, $token, 1 );
			return $ids ? self::get( $ids[0] ) : null;
		}

		/**
		 * Requests with a certain value.
		 *
		 * @param string $key   Meta key.
		 * @param string $value Value.
		 * @param int    $limit Most results, -1 for all.
		 * @return int[]
		 */
		public static function find_ids( $key, $value, $limit = -1 ) {
			return get_posts(
				array(
					'post_type'        => self::TYPE,
					'post_status'      => array_keys( self::get_states() ),
					'meta_key'         => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Few entries, only in the shop's own pages and for privacy requests.
					'meta_value'       => $value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As above.
					'numberposts'      => $limit,
					'suppress_filters' => false,
					'fields'           => 'ids',
				)
			);
		}

		/**
		 * Changes the state.
		 *
		 * @param int    $id    ID.
		 * @param string $state New state.
		 * @return bool
		 */
		public static function set_state( $id, $state ) {
			if ( ! self::get( $id ) || ! isset( self::get_states()[ $state ] ) ) {
				return false;
			}
			if ( 'trash' === $state ) {
				return (bool) wp_trash_post( $id );
			}
			delete_post_meta( $id, '_wp_trash_meta_status' );
			delete_post_meta( $id, '_wp_trash_meta_time' );
			return ! is_wp_error(
				wp_update_post(
					array(
						'ID'          => $id,
						'post_status' => $state,
					),
					true
				)
			);
		}

		/**
		 * Notes the quote of a request.
		 *
		 * @param int $id       Request ID.
		 * @param int $order_id Quote.
		 */
		public static function set_order( $id, $order_id ) {
			update_post_meta( $id, self::META_ORDER, (int) $order_id );
			self::set_state( $id, self::QUOTED );
		}

		/**
		 * Deletes a request for good.
		 *
		 * @param int $id ID.
		 */
		public static function delete( $id ) {
			if ( self::TYPE === get_post_type( $id ) ) {
				wp_delete_post( $id, true );
			}
		}

		/**
		 * Deletes the files of a request, however it is deleted (by hand, by the clean-up or by the trash of WordPress).
		 *
		 * @param int     $id   Post ID.
		 * @param WP_Post $post Post.
		 */
		public static function before_delete( $id, $post ) {
			$request = $post instanceof WP_Post && self::TYPE === $post->post_type ? self::get( $id ) : null;
			foreach ( $request ? $request['fields'] : array() as $field ) {
				foreach ( 'file' === $field['type'] ? (array) $field['value'] : array() as $file ) {
					$path = self::get_file_path( $file );
					if ( '' !== $path ) {
						self::get_filesystem()->delete( $path );
					}
				}
			}
		}

		/**
		 * Path of a file a visitor sent, empty when it is missing.
		 *
		 * @param mixed $file File of a request.
		 * @return string
		 */
		public static function get_file_path( $file ) {
			$name = is_array( $file ) ? (string) ( $file['file'] ?? '' ) : '';
			$path = trailingslashit( OG_PSR_Security::resolve_upload_root() ) . self::FILES . '/' . $name;
			$fs   = self::get_filesystem();
			return 1 === preg_match( '~^[a-f0-9]{40}\.dat$~', $name ) && $fs && $fs->exists( $path ) ? $path : '';
		}

		/**
		 * File system of WordPress.
		 *
		 * @return WP_Filesystem_Base|null
		 */
		public static function get_filesystem() {
			global $wp_filesystem;
			if ( empty( $wp_filesystem ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				WP_Filesystem();
			}
			return $wp_filesystem instanceof WP_Filesystem_Base ? $wp_filesystem : null;
		}

		/**
		 * Deletes requests that are older than the shop wants to keep them. A request with a quote stays as long as the quote.
		 */
		public static function clean_up() {
			$months = (int) OG_PSR_Request_Forms::get_shop()['keep'];
			if ( $months < 1 ) {
				return;
			}
			$ids = get_posts(
				array(
					'post_type'        => self::TYPE,
					'post_status'      => array_keys( self::get_states() ),
					'numberposts'      => self::BATCH,
					'suppress_filters' => false,
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'fields'           => 'ids',
					'date_query'       => array(
						array(
							'column' => 'post_date_gmt',
							'before' => gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months' ) ),
						),
					),
				)
			);
			foreach ( $ids as $id ) {
				$order_id = (int) get_post_meta( $id, self::META_ORDER, true );
				if ( $order_id < 1 || ! wc_get_order( $order_id ) ) {
					self::delete( $id );
				}
			}
		}

		/**
		 * Stops the clean-up when the plugin is switched off.
		 */
		public static function stop_task() {
			wp_clear_scheduled_hook( self::TASK );
		}

		/**
		 * Deletes all requests, when the plugin is deleted with its data. The plugin is not running then.
		 */
		public static function delete_all() {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall: the kind of entry is not registered any more.
			foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", self::TYPE ) ) as $id ) {
				wp_delete_post( (int) $id, true );
			}
			if ( ! class_exists( 'OG_PSR_Security' ) ) {
				require_once OG_PSR_PATH . 'includes/core/class-security.php';
			}
			$fs = self::get_filesystem();
			if ( $fs ) {
				$fs->delete( trailingslashit( OG_PSR_Security::resolve_upload_root() ) . self::FILES, true );
			}
			wp_clear_scheduled_hook( self::TASK );
			delete_option( 'woocommerce_ogpsr_request_settings' );
			delete_option( 'woocommerce_ogpsr_request_reply_settings' );
		}
	}
}
