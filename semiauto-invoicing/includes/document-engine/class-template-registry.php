<?php
/**
 * Universal Template Registry Class
 * 
 * Registers available Universal Document presentation themes and resolves absolute file paths.
 * Part of the Free Core Document Engine architecture.
 * 
 * @package SemiAutoInvoicing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'OG_PSR_Template_Registry' ) ) {
	class OG_PSR_Template_Registry {
	
		/**
		 * Get registered document themes array.
		 * 
		 * @return array Map of theme slug => theme title
		 */
		public static function get_registered_themes() {
			$themes = array(
				'modern-slate' => __( 'Modern Corporate Slate (Default)', 'semiauto-invoicing' ),
			);

			return apply_filters( 'ogpsr_registered_document_themes', $themes );
		}

		/**
		 * Get active template theme slug from settings.
		 * 
		 * @return string Theme slug
		 */
		public static function get_active_theme_slug() {
			$registered = self::get_registered_themes();
			$theme      = OG_PSR_Settings::get( 'ogpsr_document_theme', 'modern-slate' );
			
			return array_key_exists( $theme, $registered ) ? $theme : 'modern-slate';
		}

		/**
		 * Resolve absolute path to presentation template file for theme.
		 * 
		 * @param string $theme_slug Optional theme slug (defaults to active setting).
		 * @return string Absolute file path to template file.
		 */
		public static function get_template_path( $theme_slug = '' ) {
			if ( empty( $theme_slug ) ) {
				$theme_slug = self::get_active_theme_slug();
			}

			global $wp_filesystem;
			if ( empty( $wp_filesystem ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				WP_Filesystem();
			}

			$themes_dir      = wp_normalize_path( OG_PSR_PATH . 'templates/themes/' );
			$custom_template = wp_normalize_path( $themes_dir . sanitize_key( $theme_slug ) . '/document-template.php' );
			if ( $wp_filesystem && $wp_filesystem->exists( $custom_template ) && class_exists( 'OG_PSR_Security' ) && OG_PSR_Security::is_path_within( $custom_template, $themes_dir ) ) {
				return $custom_template;
			}

			// Fallback to default modern-slate theme
			$fallback_template = wp_normalize_path( $themes_dir . 'modern-slate/document-template.php' );
			if ( $wp_filesystem && $wp_filesystem->exists( $fallback_template ) ) {
				return $fallback_template;
			}

			// Safe fallback
			return $fallback_template;
		}

		/**
		 * Compile layout declarations and dynamic typography rules for headless PDF document rendering.
		 * Returns pure CSS content without HTML tags for programmatic Dompdf injection.
		 * 
		 * When the rendered HTML is passed, rules whose selectors name a class the document does not use are left out:
		 * such a selector cannot match any element, so the rendered page is identical and Dompdf has fewer rules to
		 * apply.
		 *
		 * @param array  $doc  Document context view-model array.
		 * @param string $html Rendered document HTML ('' keeps every rule).
		 * @return string Pure sanitized CSS declarations.
		 */
		public static function compile_document_rules( $doc = array(), $html = '' ) {
			// Internal layout definitions loaded strictly from plugin assets via WP_Filesystem (Zero arbitrary user CSS)
			$base_rules    = '';
			$css_file_path = defined( 'OG_PSR_PATH' ) ? OG_PSR_PATH . 'assets/css/ogpsr-document-template.css' : dirname( dirname( __DIR__ ) ) . '/assets/css/ogpsr-document-template.css';

			// The stylesheet is read from disk once per request (bulk generation renders many documents in one request).
			static $base_rules_cache = array();
			if ( isset( $base_rules_cache[ $css_file_path ] ) ) {
				$base_rules = $base_rules_cache[ $css_file_path ];
			} else {
				global $wp_filesystem;
				if ( empty( $wp_filesystem ) ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
					WP_Filesystem();
				}

				if ( $wp_filesystem && $wp_filesystem->exists( $css_file_path ) ) {
					$base_rules = (string) $wp_filesystem->get_contents( $css_file_path );
				}
				if ( '' !== $base_rules ) {
					$base_rules_cache[ $css_file_path ] = $base_rules;
				}
			}

			$is_thermal = ! empty( $doc['is_thermal'] );
			
			$font_family = class_exists( 'OG_PSR_Document_Registry' ) 
				? OG_PSR_Document_Registry::sanitize_font_family( $doc['font_family'] ?? '' ) 
				: 'DejaVu Sans';
			
			$accent_color = sanitize_hex_color( $doc['accent_color'] ?? $doc['brand_color'] ?? '#1e293b' ) ? sanitize_hex_color( $doc['accent_color'] ?? $doc['brand_color'] ?? '#1e293b' ) : '#1e293b';
			$font_color   = sanitize_hex_color( $doc['font_color'] ?? '#1e293b' ) ? sanitize_hex_color( $doc['font_color'] ?? '#1e293b' ) : '#1e293b';
			$font_size    = min( 24, max( 6, absint( $doc['font_size'] ?? 9 ) ) );
			$line_height  = min( 3.0, max( 1.0, (float) ( $doc['line_height'] ?? 1.2 ) ) );

			$thermal_page_rules = $is_thermal 
				? "@page { margin: 2mm !important; }\nbody { padding: 0 !important; margin: 0 !important; }"
				: "@page { size: a4 portrait; margin: 10mm !important; }\nbody { padding: 0 !important; margin: 0 !important; }";

			$body_typography = 'font-size: ' . $font_size . 'pt; line-height: ' . $line_height . ';';

			$rules = $base_rules . "\n" .
					$thermal_page_rules . "\n" .
					'body { font-family: "' . esc_attr( $font_family ) . '", "DejaVu Sans", sans-serif; color: ' . esc_attr( $font_color ) . '; ' . $body_typography . " }\n" .
					'.ogpsr-brand-bg { background-color: ' . esc_attr( $accent_color ) . " !important; color: #ffffff !important; }\n" .
					'.ogpsr-brand-text { color: ' . esc_attr( $accent_color ) . ' !important; }';

			return ( '' !== (string) $html ) ? self::prune_unused_rules( $rules, (string) $html ) : $rules;
		}

		/**
		 * Leaves out the CSS rules that cannot match the document: a selector naming a class that no element of the
		 * HTML carries matches nothing. Selectors without classes, @page rules and @media blocks (pruned inside) stay.
		 * The stylesheet uses no :not() or attribute selectors, so an absent class always means no match.
		 *
		 * @param string $css  Compiled CSS.
		 * @param string $html Rendered document HTML.
		 * @return string CSS with the matching rules only.
		 */
		public static function prune_unused_rules( $css, $html ) {
			$used = array();
			if ( preg_match_all( '/class="([^"]*)"/', $html, $matches ) ) {
				foreach ( $matches[1] as $class_list ) {
					foreach ( preg_split( '/\s+/', trim( $class_list ) ) as $class_name ) {
						if ( '' !== $class_name ) {
							$used[ $class_name ] = true;
						}
					}
				}
			}
			$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
			return self::prune_rule_block( $css, $used );
		}

		/**
		 * Prunes one block of CSS rules (the stylesheet, or the inside of an @media block).
		 *
		 * @param string $css  CSS rules.
		 * @param array  $used Class names the document uses (keys).
		 * @return string
		 */
		private static function prune_rule_block( $css, array $used ) {
			$out    = '';
			$length = strlen( $css );
			$pos    = 0;
			while ( $pos < $length ) {
				$open = strpos( $css, '{', $pos );
				if ( false === $open ) {
					break;
				}
				$selector = trim( substr( $css, $pos, $open - $pos ) );
				if ( 0 === strpos( $selector, '@media' ) ) {
					$depth = 1;
					$end   = $open + 1;
					while ( $end < $length && $depth > 0 ) {
						if ( '{' === $css[ $end ] ) {
							++$depth;
						} elseif ( '}' === $css[ $end ] ) {
							--$depth;
						}
						++$end;
					}
					$inner = self::prune_rule_block( substr( $css, $open + 1, $end - $open - 2 ), $used );
					if ( '' !== trim( $inner ) ) {
						$out .= $selector . " {\n" . $inner . "}\n";
					}
					$pos = $end;
					continue;
				}
				$close = strpos( $css, '}', $open );
				if ( false === $close ) {
					break;
				}
				$body = substr( $css, $open + 1, $close - $open - 1 );
				$pos  = $close + 1;
				if ( '' === $selector ) {
					continue;
				}
				if ( '@' === $selector[0] ) {
					$out .= $selector . ' {' . $body . "}\n";
					continue;
				}
				$kept = array();
				foreach ( explode( ',', $selector ) as $single ) {
					$matches_document = true;
					if ( preg_match_all( '/\.([A-Za-z0-9_-]+)/', $single, $class_matches ) ) {
						foreach ( $class_matches[1] as $class_name ) {
							if ( empty( $used[ $class_name ] ) ) {
								$matches_document = false;
								break;
							}
						}
					}
					if ( $matches_document ) {
						$kept[] = trim( $single );
					}
				}
				if ( ! empty( $kept ) ) {
					$out .= implode( ', ', $kept ) . ' {' . $body . "}\n";
				}
			}
			return $out;
		}
	}
}
