<?php
/**
 * Shows the request forms.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_View' ) ) {
	/**
	 * Shortcode, block and button on product pages print the same form.
	 */
	class OG_PSR_Request_View {

		const SHORTCODE = 'ogpsr_request_quote';
		const BLOCK     = 'semiauto-invoicing/request-quote';

		/**
		 * Forms printed on this page so far.
		 *
		 * @var int
		 */
		private static $count = 0;

		/**
		 * Connects the places.
		 */
		public static function init() {
			add_shortcode( self::SHORTCODE, array( __CLASS__, 'render_shortcode' ) );
			add_action( 'init', array( __CLASS__, 'register_block' ), 20 );
			add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_product' ), 35 );
		}

		/**
		 * Registers the block with its block.json. The files are registered by OG_PSR_Request_Assets.
		 */
		public static function register_block() {
			register_block_type( __DIR__ . '/block', array( 'render_callback' => array( __CLASS__, 'render_block' ) ) );
		}

		/**
		 * Registers the address from which the editor gets the forms.
		 */
		public static function register_route() {
			register_rest_route(
				'semiauto-invoicing/v1',
				'/request-forms',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'list_forms' ),
					'permission_callback' => static function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}

		/**
		 * Forms with their preview for the editor.
		 *
		 * @return WP_REST_Response
		 */
		public static function list_forms() {
			$forms = array();
			foreach ( OG_PSR_Request_Forms::get_all() as $id => $form ) {
				$forms[] = array(
					'id'    => (string) $id,
					'name'  => OG_PSR_Request_Forms::get_text( $form, 'name' ),
					'title' => OG_PSR_Request_Forms::get_text( $form, 'title' ),
					'intro' => OG_PSR_Request_Forms::get_text( $form, 'intro' ),
					'html'  => self::render(
						$form,
						array(
							'title'   => false,
							'intro'   => false,
							'preview' => true,
						)
					),
				);
			}
			return rest_ensure_response( $forms );
		}

		/**
		 * Shortcode, for example [ogpsr_request_quote form="main" product="12" title="no" intro="no"].
		 *
		 * @param array|string $atts Attributes.
		 * @return string
		 */
		public static function render_shortcode( $atts ) {
			$atts = shortcode_atts(
				array(
					'form'    => OG_PSR_Request_Forms::MAIN,
					'product' => 0,
					'title'   => 'yes',
					'intro'   => 'yes',
				),
				$atts,
				self::SHORTCODE
			);
			return self::render(
				OG_PSR_Request_Forms::get( sanitize_key( $atts['form'] ) ),
				array(
					'title'   => 'no' !== $atts['title'],
					'intro'   => 'no' !== $atts['intro'],
					'product' => absint( $atts['product'] ),
				)
			);
		}

		/**
		 * Block.
		 *
		 * @param array $attributes Attributes, checked by WordPress against block.json.
		 * @return string
		 */
		public static function render_block( $attributes ) {
			return '<div ' . get_block_wrapper_attributes() . '>' . self::render(
				OG_PSR_Request_Forms::get( sanitize_key( $attributes['form'] ) ),
				array(
					'title' => (bool) $attributes['showTitle'],
					'intro' => (bool) $attributes['showIntro'],
				)
			) . '</div>';
		}

		/**
		 * Whether the product page offers a request.
		 *
		 * @param mixed $product Product.
		 * @return bool
		 */
		public static function is_offered( $product ) {
			$mode = OG_PSR_Request_Forms::get_shop()['button'];
			return $product instanceof WC_Product && ( 'all' === $mode || ( 'noprice' === $mode && ( '' === (string) $product->get_price() || ! $product->is_in_stock() ) ) );
		}

		/**
		 * Button on the product page, which opens the form there.
		 */
		public static function render_product() {
			global $product;
			if ( ! self::is_offered( $product ) ) {
				return;
			}
			$form = OG_PSR_Request_Forms::get( OG_PSR_Request_Forms::get_shop()['button_form'] );
			echo '<details class="ogpsr-rf-product"><summary class="button wp-element-button">' . esc_html( OG_PSR_Request_Forms::get_text( $form, 'title' ) ) . '</summary>';
			// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
			echo self::render(
				$form,
				array(
					'title'   => false,
					'product' => $product->get_id(),
				)
			);
			// phpcs:enable
			echo '</details>';
		}

		/**
		 * A form.
		 *
		 * @param array $form Form.
		 * @param array $args "title", "intro", "product" (ID) and "preview" (cannot be used).
		 * @return string
		 */
		public static function render( array $form, array $args = array() ) {
			$args += array(
				'title'   => true,
				'intro'   => true,
				'product' => 0,
				'preview' => false,
			);
			if ( ! $args['preview'] ) {
				OG_PSR_Request_Assets::enqueue( $form );
			}
			++self::$count;
			$key     = 'ogpsr-rf-' . self::$count . ( $args['preview'] ? '-preview' : '' );
			$product = OG_PSR_Request_Fields::get_public_product( (int) $args['product'] );
			$texts   = array(
				'ajax'    => $args['preview'] ? '' : admin_url( 'admin-ajax.php', 'relative' ),
				'form'    => $form['id'],
				'sending' => __( 'Sending', 'semiauto-invoicing' ),
				'failed'  => __( 'Your request was not sent. Your text is still here. Please check your connection and try again.', 'semiauto-invoicing' ),
				'check'   => __( 'Please check the marked fields.', 'semiauto-invoicing' ),
				'empty'   => __( 'Please fill in this field.', 'semiauto-invoicing' ),
			);
			ob_start();
			echo '<div class="ogpsr-rf ogpsr-rf--' . esc_attr( $form['id'] ) . '">';
			if ( $args['title'] ) {
				echo '<h2 class="ogpsr-rf__title">' . esc_html( OG_PSR_Request_Forms::get_text( $form, 'title' ) ) . '</h2>';
			}
			if ( $args['intro'] ) {
				echo '<p class="ogpsr-rf__intro">' . nl2br( esc_html( OG_PSR_Request_Forms::get_text( $form, 'intro' ) ) ) . '</p>';
			}
			echo '<form class="ogpsr-rf__form" method="post" enctype="multipart/form-data" novalidate aria-label="' . esc_attr( OG_PSR_Request_Forms::get_text( $form, 'title' ) ) . '"';
			foreach ( $texts as $name => $value ) {
				echo ' data-' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
			}
			echo '>';
			if ( $product ) {
				echo '<input type="hidden" name="about" value="' . esc_attr( (string) $product->get_id() ) . '">';
			}
			echo '<div class="ogpsr-rf__fields">';
			foreach ( OG_PSR_Request_Forms::get_fields( $form ) as $field ) {
				if ( 'products' === $field['type'] && $product ) {
					$field['chosen'] = array(
						array(
							'product' => $product->get_id(),
							'name'    => OG_PSR_Order_Source::to_text( $product->get_name() ),
						),
					);
				}
				self::render_field( $field, $key );
			}
			echo '</div>';
			// Nobody sees this field; only robots fill it in.
			echo '<p class="ogpsr-rf__trap" aria-hidden="true"><label for="' . esc_attr( $key . '-homepage' ) . '">' . esc_html__( 'Leave this field empty', 'semiauto-invoicing' ) . '</label><input type="text" id="' . esc_attr( $key . '-homepage' ) . '" name="homepage" tabindex="-1" autocomplete="off"></p>';
			self::render_privacy( $form, $key );
			/**
			 * Prints more between the privacy text and the button.
			 *
			 * @param array  $form Form.
			 * @param string $key  Start of the IDs of this form on the page.
			 */
			do_action( 'ogpsr_request_form_end', $form, $key );
			echo '<p class="ogpsr-rf__problem" role="alert" tabindex="-1" hidden></p>';
			echo '<button type="submit" class="ogpsr-rf__send button wp-element-button">' . esc_html( OG_PSR_Request_Forms::get_text( $form, 'button' ) ) . '</button>';
			echo '<noscript><p>' . esc_html__( 'Please switch on JavaScript in your browser to send this form, or write to us by e-mail.', 'semiauto-invoicing' ) . '</p></noscript>';
			echo '</form><div class="ogpsr-rf__done" role="status" tabindex="-1" hidden></div></div>';
			return (string) ob_get_clean();
		}

		/**
		 * One field with its name, hint and place for a problem.
		 *
		 * @param array  $field Field.
		 * @param string $key   Start of the IDs.
		 */
		private static function render_field( array $field, $key ) {
			$id       = $key . '-' . $field['id'];
			$type     = OG_PSR_Request_Fields::get_types()[ $field['type'] ];
			$required = 'required' === $field['show'];
			$is_group = ! empty( $type['group'] );
			/**
			 * Filters the attributes around a field.
			 *
			 * @param array $attributes Attributes.
			 * @param array $field      Field.
			 */
			$around = (array) apply_filters(
				'ogpsr_request_field_attributes',
				array(
					'class'      => 'ogpsr-rf__field ogpsr-rf__field--' . $field['type'] . ( 'half' === $field['width'] ? ' ogpsr-rf__field--half' : '' ),
					'data-field' => $field['id'],
				),
				$field
			);
			echo '<div';
			if ( $is_group ) {
				$around += array(
					'role'            => 'group',
					'aria-labelledby' => $id . '-label',
				);
			}
			OG_PSR_Request_Fields::print_attributes( $around );
			echo '>';
			echo $is_group ? '<span class="ogpsr-rf__label" id="' . esc_attr( $id . '-label' ) . '">' : '<label class="ogpsr-rf__label" for="' . esc_attr( $id ) . '">';
			echo esc_html( $field['label'] );
			if ( ! $required ) {
				echo ' <span class="ogpsr-rf__optional">' . esc_html__( '(optional)', 'semiauto-invoicing' ) . '</span>';
			}
			echo $is_group ? '</span>' : '</label>';
			if ( '' !== $field['help'] ) {
				echo '<span class="ogpsr-rf__help" id="' . esc_attr( $id . '-help' ) . '">' . esc_html( $field['help'] ) . '</span>';
			}
			call_user_func(
				$type['render'],
				$field,
				$id,
				'field[' . $field['id'] . ']',
				array(
					'required'         => $required,
					'aria-describedby' => trim( ( '' !== $field['help'] ? $id . '-help ' : '' ) . $id . '-error' ),
				)
			);
			echo '<span class="ogpsr-rf__error" id="' . esc_attr( $id . '-error' ) . '"></span></div>';
		}

		/**
		 * Privacy text, with a check mark when the shop wants one.
		 *
		 * @param array  $form Form.
		 * @param string $key  Start of the IDs.
		 */
		private static function render_privacy( array $form, $key ) {
			if ( 'no' === $form['privacy'] ) {
				return;
			}
			$text = esc_html( OG_PSR_Request_Forms::get_text( $form, 'privacy_text' ) );
			$url  = get_privacy_policy_url();
			if ( '' !== $url ) {
				$text .= ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Privacy policy', 'semiauto-invoicing' ) . '</a>';
			}
			if ( 'check' !== $form['privacy'] ) {
				echo '<p class="ogpsr-rf__privacy">' . wp_kses_post( $text ) . '</p>';
				return;
			}
			$id = $key . '-privacy';
			echo '<div class="ogpsr-rf__field ogpsr-rf__check" data-field="privacy"><input type="checkbox" id="' . esc_attr( $id ) . '" name="privacy" value="1" required aria-describedby="' . esc_attr( $id . '-error' ) . '"><label for="' . esc_attr( $id ) . '">' . wp_kses_post( $text ) . '</label><span class="ogpsr-rf__error" id="' . esc_attr( $id . '-error' ) . '"></span></div>';
		}
	}
}
