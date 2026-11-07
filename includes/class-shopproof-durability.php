<?php
/**
 * The EU harmonised label for the commercial guarantee of durability, "GARAN" (Directive
 * 2011/83/EU Art. 22a, Implementing Regulation (EU) 2025/1960, Annex II): per-product guarantee
 * years, brand and model identifier in a "Durability label" panel, the label on the product page
 * before the add to cart button, and the [shopproof_durability_label] shortcode.
 *
 * The official artwork ships with the plugin (assets/durability, built from the reviewed rules
 * data) and is shown unchanged; only the placeholder words are covered and replaced with the
 * producer's values in the Inter font, as Annex II allows. No JavaScript is needed.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Durability label data and display.
 */
class Shopproof_Durability {

	const META_PREFIX = '_shopproof_durability_';

	/**
	 * Parsed assets/durability/label.json, once per request.
	 *
	 * @var array<mixed>|null
	 */
	private static $data = null;

	/**
	 * Handle of the label's styles (font faces and layout), added inline to an enqueued style.
	 */
	const STYLE = 'shopproof-durability';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'product_data_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'product_page' ), 25 );
		foreach ( Shopproof_Compat::ADD_TO_CART_BLOCKS as $name ) {
			add_filter( 'render_block_' . $name, array( __CLASS__, 'before_add_to_cart_block' ), 10, 3 );
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_on_product_page' ) );
		add_shortcode( 'shopproof_durability_label', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * The label data shipped with the plugin.
	 *
	 * @return array<mixed>
	 */
	public static function data() {
		if ( null === self::$data ) {
			$decoded    = wp_json_file_decode( SHOPPROOF_DIR . 'assets/durability/label.json', array( 'associative' => true ) );
			self::$data = is_array( $decoded ) ? $decoded : array();
		}
		return self::$data;
	}

	/**
	 * A number from the data, or 0.
	 *
	 * @param array<mixed> $from Data.
	 * @param string       $key  Key.
	 * @return float
	 */
	private static function number( array $from, $key ) {
		return isset( $from[ $key ] ) && ( is_int( $from[ $key ] ) || is_float( $from[ $key ] ) ) ? (float) $from[ $key ] : 0.0;
	}

	/**
	 * A string from the data, or ''.
	 *
	 * @param array<mixed> $from Data.
	 * @param string       $key  Key.
	 * @return string
	 */
	private static function text( array $from, $key ) {
		return isset( $from[ $key ] ) && is_string( $from[ $key ] ) ? $from[ $key ] : '';
	}

	/**
	 * An array from the data, or an empty one.
	 *
	 * @param array<mixed> $from Data.
	 * @param string       $key  Key.
	 * @return array<mixed>
	 */
	private static function group( array $from, $key ) {
		return isset( $from[ $key ] ) && is_array( $from[ $key ] ) ? $from[ $key ] : array();
	}

	/**
	 * The guarantee data for a product. Variations use their parent product. The brand falls back
	 * to the product's first WooCommerce brand.
	 *
	 * @param WC_Product $product Product.
	 * @return array{years:int,brand:string,model:string,display:string}
	 */
	public static function for_product( $product ) {
		$parent_id = $product->get_parent_id();
		if ( $parent_id > 0 ) {
			$parent = wc_get_product( $parent_id );
			if ( $parent instanceof WC_Product ) {
				$product = $parent;
			}
		}
		$meta  = static function ( string $field ) use ( $product ) {
			$value = $product->get_meta( self::META_PREFIX . $field, true );
			return is_string( $value ) ? trim( $value ) : '';
		};
		$brand = $meta( 'brand' );
		if ( '' === $brand && taxonomy_exists( 'product_brand' ) ) {
			$terms = get_the_terms( $product->get_id(), 'product_brand' );
			if ( is_array( $terms ) && isset( $terms[0] ) ) {
				$brand = $terms[0]->name;
			}
		}
		return array(
			'years'   => absint( $meta( 'years' ) ),
			'brand'   => $brand,
			'model'   => $meta( 'model' ),
			// The small strip is the default: it opens the full label and keeps Add to cart in view.
			'display' => 'full' === $meta( 'display' ) ? 'full' : 'nested',
		);
	}

	/**
	 * Whether the values make a valid label: more than two whole years (two digits fit the
	 * label), a brand and a model identifier.
	 *
	 * @param array{years:int,brand:string,model:string,display:string} $values Label values.
	 * @return bool
	 */
	public static function valid( array $values ) {
		$data = self::data();
		$min  = self::number( $data, 'min_years' );
		$max  = self::number( $data, 'max_years' );
		return $min > 0 && $values['years'] >= $min && $values['years'] <= $max && '' !== $values['brand'] && '' !== $values['model'];
	}

	/**
	 * The language for the text alternative and link: the page language when available, else
	 * the language of the shop's country, else English.
	 *
	 * @param string $wanted A language code to use when available, or '' for automatic.
	 * @return string
	 */
	public static function language( $wanted = '' ) {
		$texts  = self::group( self::data(), 'text' );
		$wanted = strtolower( $wanted );
		if ( '' !== $wanted && isset( $texts[ $wanted ] ) ) {
			return $wanted;
		}
		$page = strtolower( substr( determine_locale(), 0, 2 ) );
		if ( isset( $texts[ $page ] ) ) {
			return $page;
		}
		$countries = Shopproof_Guarantee::data()['countries'];
		$country   = Shopproof_Settings::all()['country'];
		$lang      = isset( $countries[ $country ] ) ? $countries[ $country ] : 'en';
		return isset( $texts[ $lang ] ) ? $lang : 'en';
	}

	/**
	 * Estimated width of a value in em, from the kinds of its characters.
	 *
	 * @param string $value Text.
	 * @return float
	 */
	public static function width_em( $value ) {
		$fit   = self::group( self::data(), 'fit' );
		$em    = 0.0;
		$chars = preg_split( '//u', $value, -1, PREG_SPLIT_NO_EMPTY );
		foreach ( false === $chars ? array() : $chars as $c ) {
			$lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( $c ) : strtolower( $c );
			$upper = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $c ) : strtoupper( $c );
			if ( 1 === preg_match( '/^[0-9]$/', $c ) ) {
				$kind = 'digit';
			} elseif ( ' ' === $c ) {
				$kind = 'space';
			} elseif ( $lower !== $c ) {
				$kind = 'upper';
			} elseif ( $upper !== $c ) {
				$kind = 'lower';
			} else {
				$kind = 'other';
			}
			$em += self::number( $fit, $kind );
		}
		return $em;
	}

	/**
	 * One editable field as SVG text, set smaller and held to its width when it would not fit.
	 *
	 * @param array<mixed> $field Field layout from label.json.
	 * @param string       $value Text.
	 * @return string
	 */
	private static function field( array $field, $value ) {
		$size     = self::number( $field, 'size' );
		$max      = self::number( $field, 'max_width' );
		$estimate = self::width_em( $value ) * $size;
		$extra    = '';
		if ( $estimate > $max ) {
			$size  = round( $size * $max / $estimate, 2 );
			$extra = sprintf( ' textLength="%s" lengthAdjust="spacingAndGlyphs"', esc_attr( (string) $max ) );
		}
		return sprintf(
			'<text x="%1$s" y="%2$s" font-size="%3$s" font-weight="%4$s" text-anchor="%5$s" fill="#000"%6$s>%7$s</text>',
			esc_attr( (string) self::number( $field, 'x' ) ),
			esc_attr( (string) self::number( $field, 'y' ) ),
			esc_attr( (string) $size ),
			esc_attr( (string) self::number( $field, 'weight' ) ),
			esc_attr( self::text( $field, 'anchor' ) ),
			$extra,
			esc_html( $value )
		);
	}

	/**
	 * The label or the nested strip as an SVG.
	 *
	 * @param string                                                    $part   'label' or 'nested'.
	 * @param array{years:int,brand:string,model:string,display:string} $values Label values.
	 * @param string                                                    $alt    Text alternative.
	 * @return string
	 */
	private static function svg( $part, array $values, $alt ) {
		$layout = self::group( self::data(), $part );
		$width  = self::number( $layout, 'width' );
		$height = self::number( $layout, 'height' );
		$html   = sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$s %2$s" width="%1$s" height="%2$s" role="img" aria-label="%3$s" style="display:block;inline-size:100%%;block-size:auto;font-family:\'%4$s\',sans-serif"><image href="%5$s" width="%1$s" height="%2$s"/>',
			esc_attr( (string) $width ),
			esc_attr( (string) $height ),
			esc_attr( $alt ),
			esc_attr( self::text( self::data(), 'font_family' ) ),
			esc_url( plugins_url( 'assets/durability/' . self::text( $layout, 'file' ), SHOPPROOF_FILE ) )
		);
		foreach ( self::group( $layout, 'blank' ) as $blank ) {
			$blank = is_array( $blank ) ? $blank : array();
			$html .= sprintf(
				'<rect x="%s" y="%s" width="%s" height="%s" fill="#fff"/>',
				esc_attr( (string) self::number( $blank, 'x' ) ),
				esc_attr( (string) self::number( $blank, 'y' ) ),
				esc_attr( (string) self::number( $blank, 'width' ) ),
				esc_attr( (string) self::number( $blank, 'height' ) )
			);
		}
		$fields = self::group( $layout, 'fields' );
		$texts  = array(
			'years' => (string) $values['years'],
			'brand' => $values['brand'],
			'model' => $values['model'],
		);
		foreach ( $texts as $name => $value ) {
			if ( isset( $fields[ $name ] ) && is_array( $fields[ $name ] ) ) {
				$html .= self::field( $fields[ $name ], $value );
			}
		}
		return $html . '</svg>';
	}

	/**
	 * The label's CSS: font faces for the shipped fonts and the layout of the label.
	 *
	 * @return string
	 */
	public static function css() {
		$data = self::data();
		$css  = '';
		foreach ( self::group( $data, 'fonts' ) as $font ) {
			$font = is_array( $font ) ? $font : array();
			$css .= sprintf(
				"@font-face{font-family:'%s';font-style:normal;font-weight:%s;font-display:swap;src:url(%s) format('woff2');unicode-range:%s}",
				esc_attr( self::text( $data, 'font_family' ) ),
				esc_attr( (string) self::number( $font, 'weight' ) ),
				esc_url( plugins_url( 'assets/durability/' . self::text( $font, 'file' ), SHOPPROOF_FILE ) ),
				esc_attr( self::text( $font, 'range' ) )
			);
		}
		return $css . 'figure.shopproof-durability{margin:0}.shopproof-durability>summary{list-style:none;cursor:pointer;max-inline-size:260px}.shopproof-durability>summary::-webkit-details-marker{display:none}.shopproof-durability-link{margin-block:0.5em 0}';
	}

	/**
	 * Enqueue the label's styles. On product pages this runs in the head; for a shortcode
	 * elsewhere WordPress prints them with the late styles.
	 *
	 * @return void
	 */
	public static function enqueue_styles() {
		if ( wp_style_is( self::STYLE, 'enqueued' ) ) {
			return;
		}
		wp_register_style( self::STYLE, false, array(), SHOPPROOF_VERSION );
		wp_add_inline_style( self::STYLE, self::css() );
		wp_enqueue_style( self::STYLE );
	}

	/**
	 * Load the styles on single product pages, where the label can appear.
	 *
	 * @return void
	 */
	public static function enqueue_on_product_page() {
		if ( function_exists( 'is_product' ) && is_product() ) {
			self::enqueue_styles();
		}
	}

	/**
	 * HTML for the label, or '' when the values are not valid.
	 *
	 * @param array{years:int,brand:string,model:string,display:string} $values Label values.
	 * @param string                                                    $wanted A language code, or '' for automatic.
	 * @return string
	 */
	public static function render( array $values, $wanted = '' ) {
		if ( ! self::valid( $values ) ) {
			return '';
		}
		$data      = self::data();
		$lang      = self::language( $wanted );
		$text      = self::group( self::group( $data, 'text' ), $lang );
		$vars      = array(
			'{years}' => (string) $values['years'],
			'{brand}' => $values['brand'],
			'{model}' => $values['model'],
		);
		$page_lang = strtolower( substr( determine_locale(), 0, 2 ) );
		$lang_attr = $page_lang !== $lang ? ' lang="' . esc_attr( $lang ) . '"' : '';
		$full      = self::svg( 'label', $values, strtr( self::text( $text, 'alt' ), $vars ) );
		$link      = '<p class="shopproof-durability-link"><a href="' . esc_url( self::text( $data, 'portal' ) ) . '">' . esc_html( self::text( $text, 'link' ) ) . '</a></p>';
		if ( 'nested' === $values['display'] ) {
			$strip = self::svg( 'nested', $values, strtr( self::text( $text, 'alt_nested' ), $vars ) );
			self::enqueue_styles();
			return '<details class="shopproof shopproof-durability"' . $lang_attr . '><summary>' . $strip . '</summary>' . $full . $link . '</details>';
		}
		self::enqueue_styles();
		return '<figure class="shopproof shopproof-durability"' . $lang_attr . '>' . $full . $link . '</figure>';
	}

	/**
	 * On the product page, before the add to cart button, when the product has a guarantee.
	 *
	 * @return void
	 */
	public static function product_page() {
		global $product;
		if ( ! $product instanceof WC_Product || Shopproof_Compat::in_block_template() ) {
			return;
		}
		$html = self::render( self::for_product( $product ) );
		if ( '' !== $html ) {
			echo '<div class="shopproof-block" style="max-inline-size: 400px;">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() escapes every value.
		}
	}

	/**
	 * Block product pages: the label goes directly before the Add to cart block, as the law asks
	 * and as on classic themes.
	 *
	 * @param mixed $content  Rendered block.
	 * @param mixed $block    Parsed block.
	 * @param mixed $instance Block instance.
	 * @return mixed
	 */
	public static function before_add_to_cart_block( $content, $block = null, $instance = null ) {
		unset( $block );
		$product = Shopproof_Compat::block_product( $instance );
		if ( ! is_string( $content ) || null === $product ) {
			return $content;
		}
		$html = self::render( self::for_product( $product ) );
		return '' === $html ? $content : '<div class="shopproof-block" style="max-inline-size: 400px;">' . $html . '</div>' . $content;
	}

	/**
	 * [shopproof_durability_label id="123" display="nested" lang="de"]: the label for a product, by
	 * default the current one. All attributes are optional.
	 *
	 * @param array<string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts    = shortcode_atts(
			array(
				'id'      => '',
				'display' => '',
				'lang'    => '',
			),
			is_array( $atts ) ? $atts : array(),
			'shopproof_durability_label'
		);
		$id      = is_string( $atts['id'] ) ? $atts['id'] : '';
		$product = '' !== $id ? wc_get_product( absint( $id ) ) : ( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null );
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$values = self::for_product( $product );
		if ( 'full' === $atts['display'] || 'nested' === $atts['display'] ) {
			$values['display'] = $atts['display'];
		}
		$html = self::render( $values, is_string( $atts['lang'] ) ? $atts['lang'] : '' );
		return '' === $html ? '' : '<div class="shopproof-block">' . $html . '</div>';
	}

	/**
	 * Add the "Durability label" panel to the product editor.
	 *
	 * @param array<string,array<string,mixed>> $tabs Product data tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public static function product_data_tab( $tabs ) {
		$tabs['shopproof_durability'] = array(
			'label'    => __( 'Durability label', 'shopproof' ),
			'target'   => 'shopproof_durability_data',
			'class'    => array(),
			'priority' => 76,
		);
		return $tabs;
	}

	/**
	 * Print the panel fields.
	 *
	 * @return void
	 */
	public static function product_data_panel() {
		global $product_object;
		$value = static function ( string $field ) use ( $product_object ) {
			$v = $product_object instanceof WC_Product ? $product_object->get_meta( self::META_PREFIX . $field, true ) : '';
			return is_string( $v ) ? $v : '';
		};
		echo '<div id="shopproof_durability_data" class="panel woocommerce_options_panel hidden">';
		echo '<p class="form-field">' . esc_html__( 'Fill this in only if the maker gives a free guarantee that the whole product lasts more than two years (a commercial guarantee of durability). The product page then shows the EU "GARAN" label before the Add to cart button (Regulation (EU) 2025/1960). Leave the years empty to show no label.', 'shopproof' ) . '</p>';
		woocommerce_wp_text_input(
			array(
				'id'                => 'shopproof_durability_years',
				'label'             => __( 'Guarantee in years', 'shopproof' ),
				'value'             => $value( 'years' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '3',
					'max'  => '99',
					'step' => '1',
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => 'shopproof_durability_brand',
				'label'       => __( 'Producer brand', 'shopproof' ),
				'value'       => $value( 'brand' ),
				'description' => __( 'Leave empty to use the product brand, if there is one.', 'shopproof' ),
				'desc_tip'    => true,
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => 'shopproof_durability_model',
				'label' => __( 'Model identifier', 'shopproof' ),
				'value' => $value( 'model' ),
			)
		);
		woocommerce_wp_select(
			array(
				'id'      => 'shopproof_durability_display',
				'label'   => __( 'Display', 'shopproof' ),
				'value'   => $value( 'display' ),
				'options' => array(
					''     => __( 'Small strip that opens the full label', 'shopproof' ),
					'full' => __( 'Full label', 'shopproof' ),
				),
			)
		);
		echo '</div>';
	}

	/**
	 * Save the panel fields. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		$raw = array();
		foreach ( array( 'years', 'brand', 'model', 'display' ) as $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce verified the nonce; sanitized here.
			$raw[ $field ] = isset( $_POST[ 'shopproof_durability_' . $field ] ) && is_string( $_POST[ 'shopproof_durability_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'shopproof_durability_' . $field ] ) ) : '';
		}
		$years  = absint( $raw['years'] );
		$values = array(
			'years'   => $years > 0 ? (string) min( $years, 99 ) : '',
			'brand'   => mb_substr( $raw['brand'], 0, 100 ),
			'model'   => mb_substr( $raw['model'], 0, 100 ),
			'display' => 'full' === $raw['display'] ? 'full' : '',
		);
		foreach ( $values as $field => $value ) {
			if ( '' === $value ) {
				$product->delete_meta_data( self::META_PREFIX . $field );
			} else {
				$product->update_meta_data( self::META_PREFIX . $field, $value );
			}
		}
	}
}
