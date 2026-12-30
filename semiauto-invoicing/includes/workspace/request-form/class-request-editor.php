<?php
/**
 * Settings page of the request form.
 *
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Request_Editor' ) ) {
	/**
	 * Adds the tab "Request form": where the form appears, its texts and fields, the robot check, and how it looks.
	 */
	class OG_PSR_Request_Editor {

		const TAB   = 'request-form';
		const NONCE = 'ogpsr_request_form';

		/**
		 * Connects the page.
		 */
		public static function init() {
			add_filter( 'ogpsr_workspace_tabs', array( __CLASS__, 'add_tab' ), 11, 2 );
			add_action( 'admin_post_ogpsr_request_form', array( __CLASS__, 'save' ) );
			add_action( 'admin_post_ogpsr_request_page', array( __CLASS__, 'create_page' ) );
		}

		/**
		 * Adds the tab before the settings.
		 *
		 * @param array  $tabs Tabs.
		 * @param string $id   Section.
		 * @return array
		 */
		public static function add_tab( $tabs, $id ) {
			if ( OG_PSR_Section_Quotes::ID !== $id ) {
				return $tabs;
			}
			$place = array_search( 'settings', array_keys( $tabs ), true );
			$place = false === $place ? count( $tabs ) : $place;
			return array_slice( $tabs, 0, $place, true ) + array(
				self::TAB => array(
					'label'  => __( 'Request form', 'semiauto-invoicing' ),
					'icon'   => 'dashicons-welcome-widgets-menus',
					'render' => array( __CLASS__, 'render' ),
				),
			) + array_slice( $tabs, $place, null, true );
		}

		/**
		 * Address of the page.
		 *
		 * @param string $id Form.
		 * @return string
		 */
		public static function get_url( $id = OG_PSR_Request_Forms::MAIN ) {
			/**
			 * Filters on which tab the forms are edited.
			 *
			 * @param string $tab Tab.
			 */
			$tab = (string) apply_filters( 'ogpsr_request_editor_tab', self::TAB );
			return OG_PSR_Workspace_Page::get_url( OG_PSR_Section_Quotes::ID, $tab, OG_PSR_Request_Forms::MAIN === $id ? array() : array( 'form' => $id ) );
		}

		/**
		 * Shows the page.
		 */
		public static function render() {
			OG_PSR_Workspace_Requests::render_message();
			$form = OG_PSR_Request_Forms::get( OG_PSR_Request_Forms::MAIN );
			echo '<div class="ogpsr-ws-cols ogpsr-rq"><div>';
			self::render_place( $form );
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_request_form"><input type="hidden" name="form" value="' . esc_attr( $form['id'] ) . '">';
			wp_nonce_field( self::NONCE );
			self::render_texts( $form );
			self::render_fields( $form );
			self::render_privacy( $form );
			self::render_shop();
			echo '<p class="submit"><button type="submit" class="button button-primary">' . esc_html__( 'Save changes', 'semiauto-invoicing' ) . '</button></p></form></div><div>';
			self::render_preview( $form );
			echo '</div></div>';
		}

		/**
		 * How to put the form on the website.
		 *
		 * @param array $form Form.
		 */
		public static function render_place( array $form ) {
			$code = '[' . OG_PSR_Request_View::SHORTCODE . ( OG_PSR_Request_Forms::MAIN === $form['id'] ? '' : ' form="' . $form['id'] . '"' ) . ']';
			OG_PSR_Workspace_Page::open_card( __( 'Put the form on your website', 'semiauto-invoicing' ), 'dashicons-admin-page' );
			echo '<p class="ogpsr-ws-note">' . esc_html__( 'In the editor of WordPress, add the block "Request a quote". Everywhere else, for example in a page builder or a widget, paste the shortcode.', 'semiauto-invoicing' ) . '</p>';
			echo '<div class="ogpsr-ws-field"><label for="ogpsr-rq-code">' . esc_html__( 'Shortcode', 'semiauto-invoicing' ) . '</label><div class="ogpsr-qo-link"><input type="text" id="ogpsr-rq-code" readonly value="' . esc_attr( $code ) . '">';
			echo '<button type="button" class="button ogpsr-qo-copy" data-field="ogpsr-rq-code" data-done="' . esc_attr__( 'Copied', 'semiauto-invoicing' ) . '">' . esc_html__( 'Copy', 'semiauto-invoicing' ) . '</button></div></div>';
			if ( current_user_can( 'edit_pages' ) ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="ogpsr_request_page"><input type="hidden" name="form" value="' . esc_attr( $form['id'] ) . '">';
				wp_nonce_field( 'ogpsr_request_page' );
				echo '<button type="submit" class="button">' . esc_html__( 'Create a page with this form', 'semiauto-invoicing' ) . '</button></form>';
			}
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Texts of the form.
		 *
		 * @param array $form Form.
		 */
		public static function render_texts( array $form ) {
			OG_PSR_Workspace_Page::open_card( __( 'Texts', 'semiauto-invoicing' ), 'dashicons-editor-textcolor' );
			echo '<p class="ogpsr-ws-note">' . esc_html__( 'Leave a field empty to use the grey text, in the language of the page.', 'semiauto-invoicing' ) . '</p>';
			self::render_text( $form, 'title', __( 'Title', 'semiauto-invoicing' ) );
			self::render_text( $form, 'intro', __( 'Introduction', 'semiauto-invoicing' ), true );
			self::render_text( $form, 'button', __( 'Button', 'semiauto-invoicing' ) );
			self::render_text( $form, 'thanks', __( 'Message after sending', 'semiauto-invoicing' ), true );
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * One text.
		 *
		 * @param array  $form    Form.
		 * @param string $key     Setting.
		 * @param string $label   Label.
		 * @param bool   $is_long Several lines.
		 * @param string $hint    Hint.
		 */
		public static function render_text( array $form, $key, $label, $is_long = false, $hint = '' ) {
			$id    = 'ogpsr-rq-' . $key;
			$empty = OG_PSR_Request_Forms::get_texts()[ $key ] ?? '';
			echo '<p class="ogpsr-ws-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			if ( $is_long ) {
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '" rows="3" maxlength="2000" placeholder="' . esc_attr( $empty ) . '">' . esc_textarea( (string) ( $form[ $key ] ?? '' ) ) . '</textarea>';
			} else {
				echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '" maxlength="200" value="' . esc_attr( (string) ( $form[ $key ] ?? '' ) ) . '" placeholder="' . esc_attr( $empty ) . '">';
			}
			echo ( '' !== $hint ? '<small>' . esc_html( $hint ) . '</small>' : '' ) . '</p>';
		}

		/**
		 * A choice.
		 *
		 * @param string $name    Name.
		 * @param string $label   Label.
		 * @param array  $options Options.
		 * @param string $value   Chosen option.
		 * @param string $hint    Hint.
		 */
		public static function render_choice( $name, $label, array $options, $value, $hint = '' ) {
			$id = 'ogpsr-rq-' . trim( (string) preg_replace( '~[^a-z0-9_]+~', '-', $name ), '-' );
			echo '<p class="ogpsr-ws-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $options as $key => $text ) {
				echo '<option value="' . esc_attr( (string) $key ) . '"' . selected( (string) $value, (string) $key, false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select>' . ( '' !== $hint ? '<small>' . esc_html( $hint ) . '</small>' : '' ) . '</p>';
		}

		/**
		 * Fields of the form.
		 *
		 * @param array $form Form.
		 */
		private static function render_fields( array $form ) {
			OG_PSR_Workspace_Page::open_card( __( 'Fields', 'semiauto-invoicing' ), 'dashicons-list-view' );
			self::render_rows( $form );
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Standard fields: name and use.
		 *
		 * @param array $form Form.
		 */
		private static function render_rows( array $form ) {
			echo '<p class="ogpsr-ws-note">' . esc_html__( 'Few fields bring more requests. Name and e-mail address are always asked for.', 'semiauto-invoicing' ) . '</p>';
			$standard = OG_PSR_Request_Fields::get_standard();
			foreach ( OG_PSR_Request_Forms::get_rows( $form ) as $index => $row ) {
				if ( isset( $standard[ $row['id'] ] ) ) {
					echo '<div class="ogpsr-rq-row">';
					self::render_row( $row, 'fields[' . $index . ']' );
					echo '</div>';
				}
			}
		}

		/**
		 * Name and use of a field.
		 *
		 * @param array  $row  Row.
		 * @param string $name Start of the names.
		 */
		private static function render_row( array $row, $name ) {
			$standard = OG_PSR_Request_Fields::get_standard()[ $row['id'] ]['label'] ?? '';
			$is_fixed = in_array( $row['id'], array( 'name', 'email' ), true );
			echo '<input type="hidden" name="' . esc_attr( $name . '[id]' ) . '" value="' . esc_attr( $row['id'] ) . '">';
			echo '<input type="text" name="' . esc_attr( $name . '[label]' ) . '" maxlength="200" value="' . esc_attr( $row['label'] ) . '" placeholder="' . esc_attr( $standard ) . '" aria-label="' . esc_attr__( 'Name of the field', 'semiauto-invoicing' ) . '">';
			echo '<select name="' . esc_attr( $name . '[show]' ) . '" aria-label="' . esc_attr__( 'Use of the field', 'semiauto-invoicing' ) . '"' . ( $is_fixed ? ' disabled' : '' ) . '>';
			foreach ( array(
				'required' => __( 'Required', 'semiauto-invoicing' ),
				'optional' => __( 'Optional', 'semiauto-invoicing' ),
				'off'      => __( 'Off', 'semiauto-invoicing' ),
			) as $key => $text ) {
				echo '<option value="' . esc_attr( $key ) . '"' . selected( $row['show'], $key, false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select>';
		}

		/**
		 * Privacy text and robot check.
		 *
		 * @param array $form Form.
		 */
		public static function render_privacy( array $form ) {
			$has_page = (bool) get_privacy_policy_url();
			$hint     = $has_page ? __( 'A link to the privacy page of your website follows the text.', 'semiauto-invoicing' ) : __( 'Choose a privacy page under Settings > Privacy, so that a link to it follows the text.', 'semiauto-invoicing' );
			OG_PSR_Workspace_Page::open_card( __( 'Privacy and robots', 'semiauto-invoicing' ), 'dashicons-shield' );
			self::render_choice(
				'privacy',
				__( 'Privacy text above the button', 'semiauto-invoicing' ),
				array(
					'link'  => __( 'Show the text', 'semiauto-invoicing' ),
					'check' => __( 'Show the text with a check mark the visitor must set', 'semiauto-invoicing' ),
					'no'    => __( 'Do not show it', 'semiauto-invoicing' ),
				),
				$form['privacy'],
				$hint
			);
			self::render_text( $form, 'privacy_text', __( 'Privacy text', 'semiauto-invoicing' ), true );
			self::render_choice(
				'guard',
				__( 'Robot check', 'semiauto-invoicing' ),
				array(
					'normal' => __( 'Normal', 'semiauto-invoicing' ),
					'strong' => __( 'Strong', 'semiauto-invoicing' ),
					'off'    => __( 'Light', 'semiauto-invoicing' ),
				),
				$form['guard'],
				__( 'Runs unseen in the browser, without pictures, cookies or another company. Strong makes mass sending more costly and can take a few seconds on an old phone. Light leaves out the calculation. No check stops every robot. Words you block under Settings > Discussion are refused here too.', 'semiauto-invoicing' )
			);
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Settings for all forms.
		 */
		public static function render_shop() {
			$shop  = OG_PSR_Request_Forms::get_shop();
			$forms = array();
			foreach ( OG_PSR_Request_Forms::get_all() as $id => $form ) {
				$forms[ $id ] = OG_PSR_Request_Forms::get_text( $form, 'name' );
			}
			OG_PSR_Workspace_Page::open_card( count( $forms ) > 1 ? __( 'For all forms', 'semiauto-invoicing' ) : __( 'Product pages and storage', 'semiauto-invoicing' ), 'dashicons-store' );
			self::render_choice(
				'shop[button]',
				__( 'Button on product pages', 'semiauto-invoicing' ),
				array(
					'no'      => __( 'No button', 'semiauto-invoicing' ),
					'noprice' => __( 'On products without a price or out of stock', 'semiauto-invoicing' ),
					'all'     => __( 'On all products', 'semiauto-invoicing' ),
				),
				$shop['button'],
				__( 'It opens the form on the product page with the product filled in.', 'semiauto-invoicing' )
			);
			if ( count( $forms ) > 1 ) {
				self::render_choice( 'shop[button_form]', __( 'Form of this button', 'semiauto-invoicing' ), $forms, $shop['button_form'] );
			}
			echo '<p class="ogpsr-ws-field"><label for="ogpsr-rq-keep">' . esc_html__( 'Delete requests without a quote after (months)', 'semiauto-invoicing' ) . '</label><input type="number" id="ogpsr-rq-keep" name="shop[keep]" min="0" max="120" step="1" value="' . esc_attr( (string) $shop['keep'] ) . '"><small>' . esc_html__( '0 keeps them. A request with a quote stays as long as the quote.', 'semiauto-invoicing' ) . '</small></p>';
			echo '<p class="ogpsr-ws-note"><a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=email&section=ogpsr_email_request' ) ) . '">' . esc_html__( 'Who gets the e-mail about a new request', 'semiauto-invoicing' ) . '</a></p>';
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Shows the saved form as visitors see it.
		 *
		 * @param array $form Form.
		 */
		private static function render_preview( array $form ) {
			OG_PSR_Workspace_Page::open_card( __( 'Preview', 'semiauto-invoicing' ), 'dashicons-visibility' );
			echo '<p class="ogpsr-ws-note">' . esc_html__( 'As saved. On your website it takes the fonts and colors of your theme.', 'semiauto-invoicing' ) . '</p><div class="ogpsr-rq-preview" inert>';
			echo OG_PSR_Request_View::render( $form, array( 'preview' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
			echo '</div>';
			OG_PSR_Workspace_Page::close_card();
		}

		/**
		 * Saves the settings.
		 */
		public static function save() {
			OG_PSR_Request_Admin::verify( self::NONCE );
			$input = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above; every value is checked by OG_PSR_Request_Forms::clean() and below.
			$forms = OG_PSR_Request_Forms::get_all();
			$id    = is_string( $input['form'] ?? null ) ? sanitize_key( $input['form'] ) : '';
			if ( ! isset( $forms[ $id ] ) ) {
				OG_PSR_Request_Admin::finish( self::get_url(), 'error', __( 'This form does not exist any more. Nothing was saved.', 'semiauto-invoicing' ) );
			}
			OG_PSR_Request_Forms::save( $id, OG_PSR_Request_Forms::clean( $input, OG_PSR_Request_Forms::get_saved()[ $id ] ?? array() ) );
			$shop = OG_PSR_Request_Forms::get_shop();
			$sent = is_array( $input['shop'] ?? null ) ? $input['shop'] : array();
			if ( in_array( $sent['button'] ?? '', array( 'no', 'noprice', 'all' ), true ) ) {
				$shop['button'] = $sent['button'];
			}
			if ( is_string( $sent['button_form'] ?? null ) && isset( $forms[ $sent['button_form'] ] ) ) {
				$shop['button_form'] = $sent['button_form'];
			}
			if ( is_string( $sent['keep'] ?? null ) && ctype_digit( $sent['keep'] ) ) {
				$shop['keep'] = min( 120, (int) $sent['keep'] );
			}
			update_option( OG_PSR_Request_Forms::OPTION_SHOP, $shop );
			OG_PSR_Request_Admin::finish( self::get_url( $id ), 'success', __( 'Your settings are saved.', 'semiauto-invoicing' ) );
		}

		/**
		 * Creates a page with the form as a draft and opens it.
		 */
		public static function create_page() {
			OG_PSR_Request_Admin::verify( 'ogpsr_request_page' );
			$form = OG_PSR_Request_Forms::get( isset( $_POST['form'] ) && is_string( $_POST['form'] ) ? sanitize_key( wp_unslash( $_POST['form'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
			if ( ! current_user_can( 'edit_pages' ) ) {
				OG_PSR_Request_Admin::finish( self::get_url( $form['id'] ), 'error', __( 'You are not allowed to create pages.', 'semiauto-invoicing' ) );
			}
			$page = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => 'page',
						'post_status'  => 'draft',
						'post_title'   => OG_PSR_Request_Forms::get_text( $form, 'title' ),
						'post_content' => serialize_block(
							array(
								'blockName'    => OG_PSR_Request_View::BLOCK,
								'attrs'        => array( 'showTitle' => false ) + ( OG_PSR_Request_Forms::MAIN === $form['id'] ? array() : array( 'form' => $form['id'] ) ),
								'innerBlocks'  => array(),
								'innerContent' => array(),
							)
						),
					)
				),
				true
			);
			if ( is_wp_error( $page ) ) {
				OG_PSR_Request_Admin::finish( self::get_url( $form['id'] ), 'error', $page->get_error_message() );
			}
			wp_safe_redirect( (string) get_edit_post_link( $page, 'raw' ) );
			exit;
		}
	}
}
