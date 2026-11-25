<?php
/**
 * The EU harmonised label for the commercial guarantee of durability, "GARAN" (Directive
 * 2011/83/EU Art. 22a, Implementing Regulation (EU) 2025/1960, Annex II): per-product guarantee
 * years, brand and model identifier in a "Durability label" panel, the label on the product page
 * before the add to cart button, and the [shopproof_durability_label] shortcode.
 *
 * The label is only for a producer's guarantee that is free of charge, covers the entire good and
 * lasts more than two years (Directive 2011/83/EU Art. 6(1)(la) as amended by Directive (EU)
 * 2024/825). So it shows only when the years are set and both "free of charge" and "covers the
 * whole product" are ticked; there is no "show label" switch. The guarantee can be set once on a
 * brand (WooCommerce Brands or a brands plugin) and products of that brand use it, unless a
 * product sets its own years. Each guarantee keeps a source link and the date it was last checked,
 * so the shop can see when the producer's terms need another look.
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
	 * Fields of a guarantee, on a product or a brand: years, the two required ticks, the source
	 * link and the date it was last checked.
	 */
	const GUARANTEE_FIELDS = array( 'years', 'free', 'whole', 'source', 'checked' );

	/**
	 * After this many days the "last checked" date counts as old and the editor asks for a check.
	 */
	const STALE_DAYS = 365;

	/**
	 * Nonce action of the brand fields.
	 */
	const BRAND_NONCE = 'shopproof_brand_durability';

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
		add_action( 'admin_init', array( __CLASS__, 'brand_hooks' ) );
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
	 * A guarantee as saved on a product or a brand, every field present.
	 *
	 * @param callable $get Reads one field's stored value.
	 * @return array{years:int,free:bool,whole:bool,source:string,checked:string}
	 */
	private static function guarantee( callable $get ) {
		$text = static function ( $value ) {
			return is_string( $value ) ? trim( $value ) : '';
		};
		return array(
			'years'   => absint( $text( $get( 'years' ) ) ),
			'free'    => 'yes' === $text( $get( 'free' ) ),
			'whole'   => 'yes' === $text( $get( 'whole' ) ),
			'source'  => $text( $get( 'source' ) ),
			'checked' => $text( $get( 'checked' ) ),
		);
	}

	/**
	 * A brand's saved guarantee.
	 *
	 * @param int $term_id Brand term ID.
	 * @return array{years:int,free:bool,whole:bool,source:string,checked:string}
	 */
	public static function brand_guarantee( $term_id ) {
		$term_id = (int) $term_id;
		return self::guarantee(
			static function ( string $field ) use ( $term_id ) {
				return $term_id > 0 ? get_term_meta( $term_id, self::META_PREFIX . $field, true ) : '';
			}
		);
	}

	/**
	 * The product's brands, in name order, from every brand taxonomy Shopproof knows.
	 *
	 * @param WC_Product $product Product (not a variation).
	 * @return list<WP_Term>
	 */
	private static function brands( $product ) {
		$out = array();
		foreach ( Shopproof_Safety_Brands::taxonomies() as $taxonomy ) {
			$terms = get_the_terms( $product->get_id(), $taxonomy );
			if ( ! is_array( $terms ) ) {
				continue;
			}
			usort(
				$terms,
				static function ( $a, $b ) {
					return strcasecmp( $a->name, $b->name );
				}
			);
			foreach ( $terms as $term ) {
				if ( $term instanceof WP_Term ) {
					$out[] = $term;
				}
			}
		}
		return $out;
	}

	/**
	 * The guarantee data for a product. Variations use their parent product. A product with its
	 * own years uses its own guarantee; otherwise the first of its brands that has a guarantee.
	 * The brand on the label is the product's own, else that brand's name, else its first brand.
	 *
	 * @param WC_Product $product Product.
	 * @return array{years:int,brand:string,model:string,display:string,free:bool,whole:bool,source:string,checked:string,from:string,from_brand:string}
	 */
	public static function for_product( $product ) {
		$parent_id = $product->get_parent_id();
		if ( $parent_id > 0 ) {
			$parent = wc_get_product( $parent_id );
			if ( $parent instanceof WC_Product ) {
				$product = $parent;
			}
		}
		$meta      = static function ( string $field ) use ( $product ) {
			$value = $product->get_meta( self::META_PREFIX . $field, true );
			return is_string( $value ) ? trim( $value ) : '';
		};
		$guarantee = self::guarantee( $meta );
		$from      = $guarantee['years'] > 0 ? 'product' : '';
		$from_name = '';
		$brands    = self::brands( $product );
		if ( '' === $from ) {
			foreach ( $brands as $term ) {
				$by_brand = self::brand_guarantee( $term->term_id );
				if ( $by_brand['years'] > 0 ) {
					$guarantee = $by_brand;
					$from      = 'brand';
					$from_name = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
					break;
				}
			}
		}
		$brand = $meta( 'brand' );
		if ( '' === $brand ) {
			$brand = '' !== $from_name ? $from_name : ( isset( $brands[0] ) ? html_entity_decode( $brands[0]->name, ENT_QUOTES, 'UTF-8' ) : '' );
		}
		return array(
			'years'      => $guarantee['years'],
			'brand'      => $brand,
			'model'      => $meta( 'model' ),
			// The small strip is the default: it opens the full label and keeps Add to cart in view.
			'display'    => 'full' === $meta( 'display' ) ? 'full' : 'nested',
			'free'       => $guarantee['free'],
			'whole'      => $guarantee['whole'],
			'source'     => $guarantee['source'],
			'checked'    => $guarantee['checked'],
			'from'       => $from,
			'from_brand' => $from_name,
		);
	}

	/**
	 * Whether the values make a valid label: more than two whole years (two digits fit the
	 * label), free of charge, covering the whole product, a brand and a model identifier.
	 *
	 * @param array<string,mixed> $values Label values.
	 * @return bool
	 */
	public static function valid( array $values ) {
		return array() === self::problems( $values );
	}

	/**
	 * Why the values do not make a label, as codes: years, free, whole, brand, model. Empty when
	 * the label shows.
	 *
	 * @param array<string,mixed> $values Label values.
	 * @return list<string>
	 */
	public static function problems( array $values ) {
		$data  = self::data();
		$min   = self::number( $data, 'min_years' );
		$max   = self::number( $data, 'max_years' );
		$years = isset( $values['years'] ) && is_int( $values['years'] ) ? $values['years'] : 0;
		$out   = array();
		if ( $min <= 0 || $years < $min || $years > $max ) {
			$out[] = 'years';
		}
		foreach ( array( 'free', 'whole' ) as $flag ) {
			if ( empty( $values[ $flag ] ) ) {
				$out[] = $flag;
			}
		}
		foreach ( array( 'brand', 'model' ) as $field ) {
			if ( ! isset( $values[ $field ] ) || ! is_string( $values[ $field ] ) || '' === $values[ $field ] ) {
				$out[] = $field;
			}
		}
		return $out;
	}

	/**
	 * Whether a "last checked" date is missing or older than STALE_DAYS.
	 *
	 * @param string   $checked Date as Y-m-d, or ''.
	 * @param int|null $now     Timestamp to compare with, for tests.
	 * @return bool
	 */
	public static function stale( $checked, $now = null ) {
		$time = self::date_time( $checked );
		if ( null === $time ) {
			return true;
		}
		$now = null === $now ? time() : $now;
		return $now - $time > self::STALE_DAYS * DAY_IN_SECONDS;
	}

	/**
	 * A Y-m-d date as a UTC timestamp, or null when it is not a real date.
	 *
	 * @param mixed $date Date.
	 * @return int|null
	 */
	private static function date_time( $date ) {
		if ( ! is_string( $date ) || 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return null;
		}
		return (int) gmmktime( 0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * A date from a form: Y-m-d when it is a real date not in the future, else ''.
	 *
	 * @param string $date Raw value.
	 * @return string
	 */
	public static function clean_date( $date ) {
		$date = trim( (string) $date );
		$time = self::date_time( $date );
		return null !== $time && $time <= time() + DAY_IN_SECONDS ? $date : '';
	}

	/**
	 * A source link from a form: an http or https URL, else ''.
	 *
	 * @param string $url Raw value.
	 * @return string
	 */
	public static function clean_source( $url ) {
		$url = esc_url_raw( trim( (string) $url ), array( 'https', 'http' ) );
		return mb_substr( $url, 0, 500 );
	}

	/**
	 * What the editor says about a guarantee: whether the label shows and why not, the part-only
	 * warning, and whether the producer's terms need another check. Plain sentences.
	 *
	 * @param array<string,mixed> $values Label values (a brand's guarantee has no brand or model).
	 * @param bool                $brand  Whether this is a brand screen (brand and model come from the products).
	 * @return array{shown:bool,lines:list<string>,warnings:list<string>}
	 */
	public static function status( array $values, $brand = false ) {
		$problems = self::problems( $values );
		if ( $brand ) {
			$problems = array_values( array_diff( $problems, array( 'brand', 'model' ) ) );
		}
		$lines    = array();
		$warnings = array();
		if ( in_array( 'years', $problems, true ) ) {
			return array(
				'shown'    => false,
				'lines'    => array( $brand ? __( 'No durability guarantee set for this brand.', 'shopproof' ) : __( 'No label: no durability guarantee of more than two years is set.', 'shopproof' ) ),
				'warnings' => array(),
			);
		}
		if ( in_array( 'whole', $problems, true ) ) {
			$warnings[] = __( 'The label is only for a guarantee that covers the whole product. If the producer\'s guarantee covers only a part (for example only the motor), do not use the label: say in the product description which part is covered and for how long, so shoppers do not take it for a guarantee on the whole product.', 'shopproof' );
		}
		if ( in_array( 'free', $problems, true ) ) {
			$warnings[] = __( 'The label is only for a guarantee the shopper gets at no extra cost. A paid or extended warranty is a different offer: describe it in your own words, without the label.', 'shopproof' );
		}
		$missing = array();
		if ( in_array( 'brand', $problems, true ) ) {
			$missing[] = __( 'a producer brand', 'shopproof' );
		}
		if ( in_array( 'model', $problems, true ) ) {
			$missing[] = __( 'a model identifier', 'shopproof' );
		}
		if ( array() !== $missing ) {
			/* translators: %s: the missing fields, for example "a model identifier". */
			$lines[] = sprintf( __( 'No label yet: add %s.', 'shopproof' ), implode( __( ' and ', 'shopproof' ), $missing ) );
		}
		$shown = array() === $problems;
		if ( $shown ) {
			$lines[] = $brand ? __( 'Products of this brand show the label, unless they set their own guarantee. Each product still needs a model identifier.', 'shopproof' ) : __( 'The product page shows the label before the Add to cart button.', 'shopproof' );
		} elseif ( array() !== $warnings && array() === $lines ) {
			$lines[] = __( 'No label: both ticks are needed.', 'shopproof' );
		}
		$checked = isset( $values['checked'] ) && is_string( $values['checked'] ) ? $values['checked'] : '';
		if ( '' === $checked ) {
			$warnings[] = __( 'Add the date you last checked the producer\'s guarantee terms, so you can tell when they need another look.', 'shopproof' );
		} elseif ( self::stale( $checked ) ) {
			$warnings[] = __( 'You last checked the producer\'s guarantee terms more than a year ago. Check them again, because producers can change or end a guarantee.', 'shopproof' );
		}
		return array(
			'shown'    => $shown,
			'lines'    => $lines,
			'warnings' => $warnings,
		);
	}

	/**
	 * The status as HTML for the editor.
	 *
	 * @param array{shown:bool,lines:list<string>,warnings:list<string>} $status Status.
	 * @return string
	 */
	private static function status_html( array $status ) {
		$html = '';
		foreach ( $status['lines'] as $line ) {
			$html .= '<p class="shopproof-durability-status"><strong>' . esc_html( $line ) . '</strong></p>';
		}
		foreach ( $status['warnings'] as $warning ) {
			$html .= '<div class="notice notice-warning inline"><p>' . esc_html( $warning ) . '</p></div>';
		}
		return $html;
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
		if ( ! $product instanceof WC_Product || Shopproof_Compat::in_block_template() || Shopproof_Blocks::placed( 'durability-label' ) ) {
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
		if ( ! is_string( $content ) || null === $product || Shopproof_Blocks::placed( 'durability-label' ) ) {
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
	 * The two required ticks, the source link and the "last checked" date, as table rows on a
	 * brand screen or as WooCommerce form fields in the product editor.
	 *
	 * @param string                                                             $prefix Input name prefix.
	 * @param array{years:int,free:bool,whole:bool,source:string,checked:string} $own    Saved values.
	 * @return array<string,array{label:string,input:string,help:string}>
	 */
	private static function guarantee_inputs( $prefix, array $own ) {
		$id    = static function ( string $field ) use ( $prefix ) {
			return $prefix . $field;
		};
		$check = static function ( string $field, bool $on ) use ( $prefix, $id ) {
			return '<input type="checkbox" id="' . esc_attr( $id( $field ) ) . '" name="' . esc_attr( $prefix . $field ) . '" value="yes"' . checked( $on, true, false ) . ' />';
		};
		return array(
			'years'   => array(
				'label' => __( 'Guarantee in years', 'shopproof' ),
				'input' => '<input type="number" id="' . esc_attr( $id( 'years' ) ) . '" name="' . esc_attr( $prefix . 'years' ) . '" value="' . esc_attr( $own['years'] > 0 ? (string) $own['years'] : '' ) . '" min="3" max="99" step="1" class="short" />',
				'help'  => '',
			),
			'free'    => array(
				'label' => __( 'Free of charge', 'shopproof' ),
				'input' => $check( 'free', $own['free'] ),
				'help'  => __( 'The shopper gets this guarantee at no extra cost.', 'shopproof' ),
			),
			'whole'   => array(
				'label' => __( 'Covers the whole product', 'shopproof' ),
				'input' => $check( 'whole', $own['whole'] ),
				'help'  => __( 'The guarantee covers the entire product, not only a part of it.', 'shopproof' ),
			),
			'source'  => array(
				'label' => __( 'Source of the guarantee', 'shopproof' ),
				'input' => '<input type="url" id="' . esc_attr( $id( 'source' ) ) . '" name="' . esc_attr( $prefix . 'source' ) . '" value="' . esc_attr( $own['source'] ) . '" placeholder="https://" class="regular-text" />',
				'help'  => __( 'A link to the producer\'s guarantee terms, for your records. Shoppers do not see it.', 'shopproof' ),
			),
			'checked' => array(
				'label' => __( 'Last checked', 'shopproof' ),
				'input' => '<input type="date" id="' . esc_attr( $id( 'checked' ) ) . '" name="' . esc_attr( $prefix . 'checked' ) . '" value="' . esc_attr( $own['checked'] ) . '" />',
				'help'  => __( 'When you last checked the producer\'s terms. After a year Shopproof reminds you to check again.', 'shopproof' ),
			),
		);
	}

	/**
	 * The guarantee fields from a form, cleaned, ready to save.
	 *
	 * @param callable(string): string $raw Reads one raw field value (empty when absent).
	 * @return array<string,string> Field to stored value; '' removes it.
	 */
	private static function clean_guarantee( callable $raw ) {
		$years = absint( $raw( 'years' ) );
		return array(
			'years'   => $years > 0 ? (string) min( $years, 99 ) : '',
			'free'    => 'yes' === $raw( 'free' ) ? 'yes' : '',
			'whole'   => 'yes' === $raw( 'whole' ) ? 'yes' : '',
			'source'  => self::clean_source( $raw( 'source' ) ),
			'checked' => self::clean_date( $raw( 'checked' ) ),
		);
	}

	/**
	 * The words that explain the label, shared by the product editor and the brand screens.
	 *
	 * @return string
	 */
	private static function intro() {
		return __( 'Only for a guarantee from the producer that is free of charge, covers the whole product and lasts more than two years (a commercial guarantee of durability). Products with one show the EU "GARAN" label before the Add to cart button (Regulation (EU) 2025/1960). The label shows only when both ticks are set. Technical help, not legal advice.', 'shopproof' );
	}

	/**
	 * Print the panel fields.
	 *
	 * @return void
	 */
	public static function product_data_panel() {
		global $product_object;
		$value   = static function ( string $field ) use ( $product_object ) {
			$v = $product_object instanceof WC_Product ? $product_object->get_meta( self::META_PREFIX . $field, true ) : '';
			return is_string( $v ) ? $v : '';
		};
		$own     = self::guarantee( $value );
		$current = $product_object instanceof WC_Product ? self::for_product( $product_object ) : null;
		echo '<div id="shopproof_durability_data" class="panel woocommerce_options_panel hidden">';
		echo '<p class="form-field">' . esc_html( self::intro() ) . '</p>';
		if ( null !== $current && 'brand' === $current['from'] ) {
			/* translators: 1: brand name, 2: number of years. */
			echo '<p class="form-field">' . esc_html( sprintf( __( 'This product uses the guarantee set on the brand %1$s: %2$d years. Fill in the years below only to give this product its own guarantee.', 'shopproof' ), $current['from_brand'], $current['years'] ) ) . '</p>';
		} elseif ( Shopproof_Safety_Brands::taxonomies() !== array() ) {
			echo '<p class="form-field">' . esc_html__( 'Tip: when a producer gives the same guarantee for all its products, set it once on the brand (Products > Brands) and leave the years here empty.', 'shopproof' ) . '</p>';
		}
		if ( null !== $current ) {
			echo '<div class="form-field" style="padding-inline:12px">' . self::status_html( self::status( $current ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- status_html() escapes every value.
		}
		foreach ( self::guarantee_inputs( 'shopproof_durability_', $own ) as $field => $input ) {
			echo '<p class="form-field shopproof_durability_' . esc_attr( $field ) . '_field"><label for="' . esc_attr( 'shopproof_durability_' . $field ) . '">' . esc_html( $input['label'] ) . '</label>';
			echo $input['input']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() in guarantee_inputs().
			if ( '' !== $input['help'] ) {
				echo ' <span class="description">' . esc_html( $input['help'] ) . '</span>';
			}
			echo '</p>';
		}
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
		$raw    = static function ( string $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce verified the nonce; sanitized here.
			return isset( $_POST[ 'shopproof_durability_' . $field ] ) && is_string( $_POST[ 'shopproof_durability_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'shopproof_durability_' . $field ] ) ) : '';
		};
		$values = self::clean_guarantee( $raw ) + array(
			'brand'   => mb_substr( $raw( 'brand' ), 0, 100 ),
			'model'   => mb_substr( $raw( 'model' ), 0, 100 ),
			'display' => 'full' === $raw( 'display' ) ? 'full' : '',
		);
		foreach ( $values as $field => $value ) {
			if ( '' === $value ) {
				$product->delete_meta_data( self::META_PREFIX . $field );
			} else {
				$product->update_meta_data( self::META_PREFIX . $field, $value );
			}
		}
	}

	/**
	 * Durability guarantee fields on the brand screens. Brand taxonomies are registered on init.
	 *
	 * @return void
	 */
	public static function brand_hooks() {
		foreach ( Shopproof_Safety_Brands::taxonomies() as $taxonomy ) {
			add_action( $taxonomy . '_add_form_fields', array( __CLASS__, 'brand_add_fields' ), 20 );
			add_action( $taxonomy . '_edit_form_fields', array( __CLASS__, 'brand_edit_fields' ), 20 );
			add_action( 'created_' . $taxonomy, array( __CLASS__, 'save_brand' ) );
			add_action( 'edited_' . $taxonomy, array( __CLASS__, 'save_brand' ) );
		}
	}

	/**
	 * Fields on the "Add new brand" form.
	 *
	 * @return void
	 */
	public static function brand_add_fields() {
		wp_nonce_field( self::BRAND_NONCE, 'shopproof_brand_durability_nonce' );
		echo '<div class="form-field"><p><strong>' . esc_html__( 'Durability guarantee', 'shopproof' ) . '</strong><br>' . esc_html( self::intro() ) . ' ' . esc_html__( 'Products of this brand use it unless they set their own.', 'shopproof' ) . '</p></div>';
		foreach ( self::guarantee_inputs( 'shopproof_brand_durability_', self::brand_guarantee( 0 ) ) as $field => $input ) {
			echo '<div class="form-field"><label for="' . esc_attr( 'shopproof_brand_durability_' . $field ) . '">' . esc_html( $input['label'] ) . '</label>';
			echo $input['input']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() in guarantee_inputs().
			if ( '' !== $input['help'] ) {
				echo '<p>' . esc_html( $input['help'] ) . '</p>';
			}
			echo '</div>';
		}
	}

	/**
	 * Fields on the brand edit screen, with what the label will do.
	 *
	 * @param WP_Term $term Brand.
	 * @return void
	 */
	public static function brand_edit_fields( $term ) {
		if ( ! $term instanceof WP_Term ) {
			return;
		}
		$own = self::brand_guarantee( $term->term_id );
		echo '<tr class="form-field"><th scope="row" colspan="2" style="padding-bottom:0"><h2 id="shopproof-brand-durability" style="margin:1em 0 0">' . esc_html__( 'Durability guarantee', 'shopproof' ) . '</h2>';
		wp_nonce_field( self::BRAND_NONCE, 'shopproof_brand_durability_nonce' );
		echo '<p class="description" style="font-weight:400">' . esc_html( self::intro() ) . ' ' . esc_html__( 'Products of this brand use it unless they set their own.', 'shopproof' ) . '</p>';
		echo self::status_html( self::status( $own, true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- status_html() escapes every value.
		echo '</th></tr>';
		foreach ( self::guarantee_inputs( 'shopproof_brand_durability_', $own ) as $field => $input ) {
			echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( 'shopproof_brand_durability_' . $field ) . '">' . esc_html( $input['label'] ) . '</label></th><td>';
			echo $input['input']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() in guarantee_inputs().
			if ( '' !== $input['help'] ) {
				echo '<p class="description">' . esc_html( $input['help'] ) . '</p>';
			}
			echo '</td></tr>';
		}
	}

	/**
	 * Save the brand's guarantee when a brand is added or updated.
	 *
	 * @param int $term_id Brand term ID.
	 * @return void
	 */
	public static function save_brand( $term_id ) {
		if ( ! isset( $_POST['shopproof_brand_durability_nonce'] ) || ! is_string( $_POST['shopproof_brand_durability_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['shopproof_brand_durability_nonce'] ) ), self::BRAND_NONCE ) || ! current_user_can( 'edit_term', (int) $term_id ) ) {
			return;
		}
		$raw = static function ( string $field ) {
			$key = 'shopproof_brand_durability_' . $field;
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
			return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		};
		foreach ( self::clean_guarantee( $raw ) as $field => $value ) {
			if ( '' === $value ) {
				delete_term_meta( (int) $term_id, self::META_PREFIX . $field );
			} else {
				update_term_meta( (int) $term_id, self::META_PREFIX . $field, $value );
			}
		}
	}
}
