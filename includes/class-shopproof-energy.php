<?php
/**
 * EU energy label arrow, product information sheet link and the French repairability or
 * durability index next to the price (gap audit 22 Nov 2026, item 5; rules EU-EL-01, FR-EN-01).
 *
 * Energy label, distance selling (Regulation (EU) 2017/1369 Art. 5 and the product delegated acts,
 * for example Delegated Regulation (EU) 2019/2014 Annex VIII): the label in proximity to the price,
 * as a nested display (an arrow in the colour of the class with the class letter in white and a
 * black border, and the range of classes in black) that opens the label on one click, and a link
 * that says "Product information sheet". The Commission's dealer page asks for this wherever the
 * price shows, list pages included. French indices (Code de l'environnement L. 541-9-2): the
 * producer's pictogram near the price on every page that lets the shopper buy, at the size of the
 * price, with the detail one click away.
 *
 * Shown inside WooCommerce's own price HTML, so it sits right next to the price at the price's font
 * size on product pages, shop and category pages, related products and the product blocks, in
 * every theme. Variations may set their own values; otherwise they use the product's. The steps
 * and texts are the same as on Shopify and Shopware (packages/widgets/src/energy-label.mjs, built
 * into assets/notes/energy-label.json) and are tested on the same cases.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Energy label and French index.
 */
class Shopproof_Energy {

	const META_PREFIX = '_shopproof_energy_';

	/**
	 * Fields of a product or variation: the input name after "shopproof_energy_" and the key the
	 * shared steps use.
	 */
	const FIELDS = array(
		'class'     => 'class',
		'range'     => 'range',
		'eprel'     => 'eprel',
		'label'     => 'label',
		'sheet'     => 'sheet',
		'fr_type'   => 'frType',
		'fr_score'  => 'frScore',
		'fr_logo'   => 'frLogo',
		'fr_detail' => 'frDetail',
	);

	/**
	 * Fields that hold a media library attachment id.
	 */
	const FILES = array( 'label', 'fr_logo' );

	/**
	 * Handle of the inline styles.
	 */
	const STYLE = 'shopproof-energy';

	/**
	 * Parsed assets/notes/energy-label.json, once per request.
	 *
	 * @var array<mixed>|null
	 */
	private static $data = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 20, 2 );
		add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'loop_item' ), 6 );
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'product_data_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'variation_fields' ), 20, 3 );
		add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save_variation' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_scripts' ) );
		add_shortcode( 'shopproof_energy_label', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Texts, colours, ranges and CSS.
	 *
	 * @return array<mixed>
	 */
	public static function data() {
		if ( null === self::$data ) {
			$raw        = file_get_contents( SHOPPROOF_DIR . 'assets/notes/energy-label.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file shipped with the plugin.
			$data       = is_string( $raw ) ? json_decode( $raw, true ) : null;
			self::$data = is_array( $data ) ? $data : array();
		}
		return self::$data;
	}

	/**
	 * A list from the data.
	 *
	 * @param string $key Key.
	 * @return array<string>
	 */
	private static function group( $key ) {
		$data = self::data();
		$list = isset( $data[ $key ] ) && is_array( $data[ $key ] ) ? $data[ $key ] : array();
		return array_filter( $list, 'is_string' );
	}

	/**
	 * A web address the storefront may link to, or ''. Only https, nothing that breaks out of HTML.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function clean_url( $value ) {
		$v = trim( is_scalar( $value ) ? (string) $value : '' );
		return strlen( $v ) <= 2000 && 1 === preg_match( '#^https://[^\s"\'<>]+$#i', $v ) ? $v : '';
	}

	/**
	 * An EPREL registration number (digits only), or ''.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function clean_eprel( $value ) {
		$v = trim( is_scalar( $value ) ? (string) $value : '' );
		return 1 === preg_match( '/^[0-9]{1,12}$/', $v ) ? $v : '';
	}

	/**
	 * A class letter written the usual ways ("a++", "A ++") in its label form, or ''.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function clean_class( $value ) {
		$v = is_scalar( $value ) ? (string) $value : '';
		$v = strtoupper( (string) preg_replace( '/\s+/u', '', str_replace( "\u{207A}", '+', $v ) ) );
		return in_array( $v, self::group( 'classes' ), true ) ? $v : '';
	}

	/**
	 * A range ("A-G", "A+++ to D") in its stored form, or ''.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function clean_range( $value ) {
		$v = strtoupper( (string) preg_replace( '/\s+/u', '', is_scalar( $value ) ? (string) $value : '' ) );
		$v = str_replace( array( 'TO', "\u{2013}", "\u{2014}" ), '-', $v );
		return in_array( $v, self::group( 'ranges' ), true ) ? $v : '';
	}

	/**
	 * Top and bottom class of a range.
	 *
	 * @param string $range Range.
	 * @return array{0:string,1:string}
	 */
	public static function range_ends( $range ) {
		$cut = (int) strrpos( $range, '-' );
		return array( substr( $range, 0, $cut ), substr( $range, $cut + 1 ) );
	}

	/**
	 * The classes of a range, best first.
	 *
	 * @param string $range Range.
	 * @return array<int,string>
	 */
	public static function range_classes( $range ) {
		list( $top, $bottom ) = self::range_ends( $range );
		$all                  = self::group( 'classes' );
		$from                 = array_search( $top, $all, true );
		$to                   = array_search( $bottom, $all, true );
		if ( false === $from || false === $to ) {
			return array();
		}
		return array_values( array_slice( $all, (int) $from, (int) $to - (int) $from + 1 ) );
	}

	/**
	 * The label colour of a class within its range: seven colours spread over the range.
	 *
	 * @param string $cls   Class.
	 * @param string $range Range.
	 * @return string
	 */
	public static function colour_of( $cls, $range ) {
		$list    = self::range_classes( $range );
		$colours = self::group( 'colours' );
		$i       = array_search( $cls, $list, true );
		if ( false === $i || array() === $colours ) {
			return '';
		}
		$n = count( $list );
		return (string) $colours[ 1 === $n ? 0 : (int) round( ( $i * ( count( $colours ) - 1 ) ) / ( $n - 1 ) ) ];
	}

	/**
	 * A French index score from 0 to 10 with at most one decimal, or null.
	 *
	 * @param mixed $value Raw value.
	 * @return float|null
	 */
	public static function clean_score( $value ) {
		$v = trim( is_scalar( $value ) ? (string) $value : '' );
		$v = (string) preg_replace( '/,/', '.', $v, 1 );
		if ( 1 !== preg_match( '/^[0-9]{1,2}(\.[0-9])?$/', $v ) ) {
			return null;
		}
		$n = (float) $v;
		return $n >= 0 && $n <= 10 ? $n : null;
	}

	/**
	 * "7,5/10" the French way.
	 *
	 * @param float $score Score.
	 * @return string
	 */
	public static function score_text( $score ) {
		$text = floor( $score ) === $score ? (string) (int) $score : (string) $score;
		return str_replace( '.', ',', $text ) . '/10';
	}

	/**
	 * Whether a raw value is set.
	 *
	 * @param array<string,mixed> $raw Raw values.
	 * @param string              $key Key.
	 * @return bool
	 */
	private static function has( array $raw, $key ) {
		return isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) && '' !== trim( (string) $raw[ $key ] );
	}

	/**
	 * The fields checked, as the shared steps do. Missing parts are listed in problems.
	 *
	 * @param array<string,mixed> $raw class, range, eprel, label, sheet, frType, frScore, frLogo, frDetail.
	 * @return array{energy:array<string,string>|null,fr:array{type:string,score:float,logo:string,detail:string}|null,problems:array<int,string>}
	 */
	public static function values( array $raw ) {
		$get       = static function ( string $key ) use ( $raw ) {
			return isset( $raw[ $key ] ) ? $raw[ $key ] : '';
		};
		$cls       = self::clean_class( $get( 'class' ) );
		$range     = self::clean_range( $get( 'range' ) );
		$range     = '' !== $range ? $range : ( '' !== $cls && in_array( $cls, self::range_classes( 'A-G' ), true ) ? 'A-G' : '' );
		$eprel     = self::clean_eprel( $get( 'eprel' ) );
		$label     = self::clean_url( $get( 'label' ) );
		$sheet     = self::clean_url( $get( 'sheet' ) );
		$fr_type   = in_array( $get( 'frType' ), array( 'repair', 'durability' ), true ) ? (string) $get( 'frType' ) : '';
		$fr_score  = self::clean_score( $get( 'frScore' ) );
		$fr_logo   = self::clean_url( $get( 'frLogo' ) );
		$fr_detail = self::clean_url( $get( 'frDetail' ) );
		$data      = self::data();
		$base      = isset( $data['eprel'] ) && is_string( $data['eprel'] ) ? $data['eprel'] : '';
		$problems  = array();
		$energy    = null;
		if ( self::has( $raw, 'class' ) ) {
			if ( '' === $cls ) {
				$problems[] = 'class';
			} elseif ( '' === $range || ! in_array( $cls, self::range_classes( $range ), true ) ) {
				$problems[] = 'range';
			} elseif ( '' === $label && '' === $eprel ) {
				$problems[] = 'label';
			} else {
				list( $top, $bottom ) = self::range_ends( $range );
				$energy               = array(
					'class'    => $cls,
					'range'    => $range,
					'top'      => $top,
					'bottom'   => $bottom,
					'colour'   => self::colour_of( $cls, $range ),
					'labelUrl' => '' !== $label ? $label : $base . $eprel,
					'sheetUrl' => '' !== $eprel ? $base . $eprel : $sheet,
				);
				if ( '' === $energy['sheetUrl'] ) {
					$problems[] = 'sheet';
				}
			}//end if
		}//end if
		$fr = null;
		if ( '' !== $fr_type || self::has( $raw, 'frScore' ) || '' !== $fr_logo ) {
			if ( '' === $fr_type ) {
				$problems[] = 'frType';
			} elseif ( null === $fr_score ) {
				$problems[] = 'frScore';
			} elseif ( '' === $fr_logo ) {
				$problems[] = 'frLogo';
			} else {
				$fr = array(
					'type'   => $fr_type,
					'score'  => $fr_score,
					'logo'   => $fr_logo,
					'detail' => $fr_detail,
				);
				if ( '' === $fr_detail ) {
					$problems[] = 'frDetail';
				}
			}
		}
		return array(
			'energy'   => $energy,
			'fr'       => $fr,
			'problems' => $problems,
		);
	}

	/**
	 * The values of a variation, falling back group by group to its product's values.
	 *
	 * @param array<string,mixed> $own    The variation's values.
	 * @param array<string,mixed> $base   The product's values.
	 * @return array<string,string>
	 */
	public static function with_parent( array $own, array $base ) {
		$groups = array(
			array( 'class', 'range', 'eprel', 'label', 'sheet' ),
			array( 'frType', 'frScore', 'frLogo', 'frDetail' ),
		);
		$out    = array();
		foreach ( $groups as $keys ) {
			$from = $base;
			foreach ( $keys as $k ) {
				if ( self::has( $own, $k ) ) {
					$from = $own;
					break;
				}
			}
			foreach ( $keys as $k ) {
				$out[ $k ] = isset( $from[ $k ] ) && is_scalar( $from[ $k ] ) ? (string) $from[ $k ] : '';
			}
		}
		return $out;
	}

	/**
	 * Texts in a language, English when there are none for it.
	 *
	 * @param string $lang Language code or locale.
	 * @return array{arrow:string,sheet:string}
	 */
	public static function texts( $lang ) {
		$arrow = self::group( 'arrow' );
		$sheet = self::group( 'sheet' );
		$l     = strtolower( substr( (string) $lang, 0, 2 ) );
		$l     = isset( $arrow[ $l ] ) ? $l : 'en';
		return array(
			'arrow' => isset( $arrow[ $l ] ) ? (string) $arrow[ $l ] : '',
			'sheet' => isset( $sheet[ $l ] ) ? (string) $sheet[ $l ] : '',
		);
	}

	/**
	 * HTML escaping exactly like the shared JavaScript, so every platform prints the same.
	 *
	 * @param string $s Text.
	 * @return string
	 */
	public static function esc( $s ) {
		return strtr(
			(string) $s,
			array(
				'&' => '&amp;',
				'<' => '&lt;',
				'>' => '&gt;',
				'"' => '&quot;',
				"'" => '&#39;',
			)
		);
	}

	/**
	 * A class with its pluses raised and smaller, as SVG text.
	 *
	 * @param string $cls  Class.
	 * @param int    $x    X.
	 * @param int    $y    Y.
	 * @param int    $size Font size.
	 * @return string
	 */
	private static function sup( $cls, $x, $y, $size ) {
		$plus   = substr( $cls, 1 );
		$raised = '' !== $plus ? '<tspan font-size="' . (int) round( $size * 0.6 ) . '" dy="-' . (int) round( $size * 0.35 ) . '">' . $plus . '</tspan>' : '';
		return '<text x="' . $x . '" y="' . $y . '" font-size="' . $size . '">' . $cls[0] . $raised . '</text>';
	}

	/**
	 * The arrow as inline SVG, as in the regulation's figure.
	 *
	 * @param array<string,string> $e Energy values.
	 * @return string
	 */
	public static function arrow_svg( array $e ) {
		$range_w = 32 + 16 * ( max( strlen( $e['top'] ), strlen( $e['bottom'] ) ) - 1 );
		$body    = 62 + 26 * ( strlen( $e['class'] ) - 1 ) + 24;
		$x0      = $range_w + 6;
		$tip     = 44;
		$w       = $x0 + $body + $tip + 4;
		$points  = $x0 . ',4 ' . ( $x0 + $body ) . ',4 ' . ( $x0 + $body + $tip ) . ',60 ' . ( $x0 + $body ) . ',116 ' . $x0 . ',116';
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' 120" width="' . $w . '" height="120" aria-hidden="true" focusable="false">'
			. '<g fill="#000" font-family="Calibri,Carlito,Arial,sans-serif" font-weight="700">'
			. self::sup( $e['top'], 1, 38, 42 )
			. '<path d="M10 46v26h-6l10 14 10-14h-6V46z"/>'
			. self::sup( $e['bottom'], 1, 118, 42 )
			. '</g>'
			. '<polygon points="' . $points . '" fill="' . $e['colour'] . '" stroke="#000" stroke-width="5" stroke-linejoin="round"/>'
			. '<g font-family="Calibri,Carlito,Arial,sans-serif" font-weight="700" fill="#fff" stroke="#000" stroke-width="5" paint-order="stroke" stroke-linejoin="round">'
			. self::sup( $e['class'], $x0 + 12, 96, 92 )
			. '</g></svg>';
	}

	/**
	 * The HTML next to the price: phrasing content only. '' when there is nothing to show.
	 *
	 * @param array<string,mixed>              $values From values().
	 * @phpstan-param array{energy:array<string,string>|null,fr:array{type:string,score:float,logo:string,detail:string}|null} $values
	 * @param array{arrow:string,sheet:string} $t      Texts.
	 * @return string
	 */
	public static function html( array $values, array $t ) {
		$html = '';
		$e    = $values['energy'];
		if ( null !== $e ) {
			$name  = str_replace( array( '{class}', '{top}', '{bottom}' ), array( $e['class'], $e['top'], $e['bottom'] ), $t['arrow'] );
			$html .= '<a class="shopproof-energy-arrow" href="' . self::esc( $e['labelUrl'] ) . '" aria-label="' . self::esc( $name ) . '">' . self::arrow_svg( $e ) . '</a>';
			if ( '' !== $e['sheetUrl'] ) {
				$html .= '<a class="shopproof-energy-sheet" href="' . self::esc( $e['sheetUrl'] ) . '">' . self::esc( $t['sheet'] ) . '</a>';
			}
		}
		$f = $values['fr'];
		if ( null !== $f ) {
			$fr    = self::group( 'fr' );
			$alt   = ( isset( $fr[ $f['type'] ] ) ? $fr[ $f['type'] ] : '' ) . ' : ' . self::score_text( $f['score'] );
			$img   = '<img class="shopproof-fr-index-logo" src="' . self::esc( $f['logo'] ) . '" alt="' . self::esc( '' !== $f['detail'] ? $alt . ', ' . ( isset( $fr['detail'] ) ? $fr['detail'] : '' ) : $alt ) . '" loading="lazy" decoding="async">';
			$html .= '' !== $f['detail']
				? '<a class="shopproof-fr-index" href="' . self::esc( $f['detail'] ) . '" lang="fr">' . $img . '</a>'
				: '<span class="shopproof-fr-index" lang="fr">' . $img . '</span>';
		}
		return '' !== $html ? '<span class="shopproof-energy">' . $html . '</span>' : '';
	}

	/**
	 * A product's or variation's own saved values, with file ids turned into addresses.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return array<string,string>
	 */
	public static function own( $product ) {
		$out = array();
		foreach ( self::FIELDS as $field => $key ) {
			$v = $product->get_meta( self::META_PREFIX . $field, true );
			$v = is_scalar( $v ) ? (string) $v : '';
			if ( in_array( $field, self::FILES, true ) && '' !== $v ) {
				$url = ctype_digit( $v ) ? wp_get_attachment_url( (int) $v ) : false;
				$v   = is_string( $url ) ? $url : '';
			}
			$out[ $key ] = $v;
		}
		return $out;
	}

	/**
	 * The values to show for a product or variation.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return array<string,string>
	 */
	public static function raw_for( $product ) {
		$own = self::own( $product );
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			return self::with_parent( $own, $parent instanceof WC_Product ? self::own( $parent ) : array() );
		}
		return $own;
	}

	/**
	 * Whether a variation has values of its own (else its price already shows the product's arrow
	 * at the top of the page, and the variation price would show it a second time).
	 *
	 * @param WC_Product $variation Variation.
	 * @return bool
	 */
	private static function variation_has_own( $variation ) {
		$own = self::own( $variation );
		foreach ( $own as $v ) {
			if ( '' !== trim( $v ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Add the arrow, the sheet link and the French pictogram to WooCommerce's price HTML.
	 *
	 * @param mixed $html    Price HTML.
	 * @param mixed $product Product.
	 * @return mixed
	 */
	public static function price_html( $html, $product = null ) {
		if ( ! is_string( $html ) || '' === $html || ! $product instanceof WC_Product ) {
			return $html;
		}
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $html;
		}
		// The shop owner placed the Energy label block in the product template: it shows the
		// arrow for the page's own product there, so the price on that page leaves it out.
		if ( function_exists( 'is_product' ) && is_product() && ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) === get_queried_object_id() && Shopproof_Blocks::placed( 'energy-label' ) ) {
			return $html;
		}
		if ( $product->is_type( 'variation' ) && ! self::variation_has_own( $product ) ) {
			return $html;
		}
		// Classic shop and category pages print the price inside the product card's link, and a
		// link inside a link breaks the card for browsers and screen readers. There the arrow goes
		// right after the card's link instead (loop_item).
		if ( doing_action( 'woocommerce_after_shop_loop_item_title' ) ) {
			return $html;
		}
		/**
		 * Whether to show the energy label next to this price. Feeds and page builders that reuse
		 * the price HTML elsewhere can turn it off.
		 *
		 * @param bool       $show    Default true.
		 * @param WC_Product $product Product.
		 */
		if ( ! apply_filters( 'shopproof_energy_in_price', true, $product ) ) {
			return $html;
		}
		$extra = self::html( self::values( self::raw_for( $product ) ), self::texts( determine_locale() ) );
		if ( '' === $extra ) {
			return $html;
		}
		self::enqueue_styles();
		return $html . $extra;
	}

	/**
	 * Classic shop and category pages: the arrow, sheet link and French pictogram right after the
	 * product card's link (WooCommerce closes it at priority 5), before the Add to cart button.
	 *
	 * @return void
	 */
	public static function loop_item() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		/** This filter is documented in price_html(). */
		if ( ! apply_filters( 'shopproof_energy_in_price', true, $product ) ) {
			return;
		}
		$extra = self::html( self::values( self::raw_for( $product ) ), self::texts( determine_locale() ) );
		if ( '' === $extra ) {
			return;
		}
		self::enqueue_styles();
		echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- html() escapes every value.
	}

	/**
	 * [shopproof_energy_label id="123"]: the arrow, sheet link and French pictogram of a product,
	 * by default the current one, for page builders that build their own price.
	 *
	 * @param array<string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'id' => '' ), is_array( $atts ) ? $atts : array(), 'shopproof_energy_label' );
		$id      = is_string( $atts['id'] ) ? $atts['id'] : '';
		$product = '' !== $id ? wc_get_product( absint( $id ) ) : ( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null );
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$html = self::html( self::values( self::raw_for( $product ) ), self::texts( determine_locale() ) );
		if ( '' !== $html ) {
			self::enqueue_styles();
		}
		return $html;
	}

	/**
	 * Print the styles once. WordPress adds them in the head, or with the late styles when the
	 * first price comes after the head.
	 *
	 * @return void
	 */
	public static function enqueue_styles() {
		if ( wp_style_is( self::STYLE, 'enqueued' ) ) {
			return;
		}
		$css = isset( self::data()['css'] ) && is_string( self::data()['css'] ) ? self::data()['css'] : '';
		wp_register_style( self::STYLE, false, array(), SHOPPROOF_VERSION );
		wp_add_inline_style( self::STYLE, $css );
		wp_enqueue_style( self::STYLE );
	}

	/**
	 * Names of the missing parts, for the editor.
	 *
	 * @return array<string,string>
	 */
	private static function problem_texts() {
		return array(
			'class'    => __( 'Choose an energy class from the list.', 'shopproof' ),
			'range'    => __( 'Choose the class range that fits the class (labels with A+, A++ or A+++ need theirs).', 'shopproof' ),
			'label'    => __( 'Add the EPREL registration number or the label file, or the arrow cannot open the label.', 'shopproof' ),
			'sheet'    => __( 'Add the EPREL registration number or a link to the product information sheet.', 'shopproof' ),
			'frType'   => __( 'Choose which French index it is.', 'shopproof' ),
			'frScore'  => __( 'Enter the French index score from 0 to 10, with at most one decimal.', 'shopproof' ),
			'frLogo'   => __( 'Add the French index pictogram from the producer.', 'shopproof' ),
			'frDetail' => __( 'Add the link to the detail of the French index: shoppers must reach it in one click.', 'shopproof' ),
		);
	}

	/**
	 * Add the "Energy label" panel to the product editor.
	 *
	 * @param array<string,array<string,mixed>> $tabs Product data tabs.
	 * @return array<string,array<string,mixed>>
	 */
	public static function product_data_tab( $tabs ) {
		$tabs['shopproof_energy'] = array(
			'label'    => __( 'Energy label', 'shopproof' ),
			'target'   => 'shopproof_energy_data',
			'class'    => array(),
			'priority' => 77,
		);
		return $tabs;
	}

	/**
	 * The inputs of the fields, for the product panel or one variation.
	 *
	 * @param callable(string): string $value  Saved value by field.
	 * @param string                   $suffix Input name suffix ('' or '[n]' for a variation).
	 * @param string                   $id     Input id suffix.
	 * @return array<string,array{label:string,input:string,help:string}>
	 */
	private static function inputs( callable $value, $suffix, $id ) {
		$select  = static function ( string $field, array $options ) use ( $value, $suffix, $id ) {
			$html = '<select id="shopproof_energy_' . esc_attr( $field . $id ) . '" name="shopproof_energy_' . esc_attr( $field ) . esc_attr( $suffix ) . '">';
			foreach ( $options as $k => $label ) {
				$html .= '<option value="' . esc_attr( (string) $k ) . '"' . selected( $value( $field ), (string) $k, false ) . '>' . esc_html( is_string( $label ) ? $label : '' ) . '</option>';
			}
			return $html . '</select>';
		};
		$text    = static function ( string $field, string $type = 'text' ) use ( $value, $suffix, $id ) {
			return '<input type="' . esc_attr( $type ) . '" class="short" id="shopproof_energy_' . esc_attr( $field . $id ) . '" name="shopproof_energy_' . esc_attr( $field ) . esc_attr( $suffix ) . '" value="' . esc_attr( $value( $field ) ) . '">';
		};
		$file    = static function ( string $field, string $button ) use ( $value, $suffix, $id ) {
			$saved = $value( $field );
			$url   = ctype_digit( $saved ) ? wp_get_attachment_url( (int) $saved ) : false;
			$name  = is_string( $url ) ? wp_basename( $url ) : '';
			return '<input type="hidden" class="shopproof-energy-file" id="shopproof_energy_' . esc_attr( $field . $id ) . '" name="shopproof_energy_' . esc_attr( $field ) . esc_attr( $suffix ) . '" value="' . esc_attr( $saved ) . '">'
				. '<button type="button" class="button shopproof-energy-pick" data-target="shopproof_energy_' . esc_attr( $field . $id ) . '">' . esc_html( $button ) . '</button> '
				. '<span class="shopproof-energy-file-name">' . esc_html( $name ) . '</span> '
				. '<button type="button" class="button-link shopproof-energy-clear" data-target="shopproof_energy_' . esc_attr( $field . $id ) . '"' . ( '' === $name ? ' hidden' : '' ) . '>' . esc_html__( 'Remove', 'shopproof' ) . '</button>';
		};
		$classes = array( '' => __( 'No energy label', 'shopproof' ) );
		foreach ( self::group( 'classes' ) as $c ) {
			$classes[ $c ] = $c;
		}
		$ranges = array( '' => __( 'A to G (new labels)', 'shopproof' ) );
		foreach ( self::group( 'ranges' ) as $r ) {
			if ( 'A-G' !== $r ) {
				list( $top, $bottom ) = self::range_ends( $r );
				/* translators: 1: best class, 2: worst class. */
				$ranges[ $r ] = sprintf( __( '%1$s to %2$s', 'shopproof' ), $top, $bottom );
			}
		}
		return array(
			'class'     => array(
				'label' => __( 'Energy class', 'shopproof' ),
				'input' => $select( 'class', $classes ),
				'help'  => '',
			),
			'range'     => array(
				'label' => __( 'Class range', 'shopproof' ),
				'input' => $select( 'range', $ranges ),
				'help'  => __( 'Older labels (ovens, range hoods, heaters) use another range, for example A+++ to D.', 'shopproof' ),
			),
			'eprel'     => array(
				'label' => __( 'EPREL registration number', 'shopproof' ),
				'input' => $text( 'eprel' ),
				'help'  => __( 'The number behind the QR code on the label, or ask your supplier. Links the label and the product information sheet in the EU database.', 'shopproof' ),
			),
			'label'     => array(
				'label' => __( 'Label file', 'shopproof' ),
				'input' => $file( 'label', __( 'Choose label', 'shopproof' ) ),
				'help'  => __( 'Optional with an EPREL number: the label from your supplier, opened when the shopper selects the arrow.', 'shopproof' ),
			),
			'sheet'     => array(
				'label' => __( 'Product information sheet link', 'shopproof' ),
				'input' => $text( 'sheet', 'url' ),
				'help'  => __( 'Only without an EPREL number: a https link to the sheet.', 'shopproof' ),
			),
			'fr_type'   => array(
				'label' => __( 'French index', 'shopproof' ),
				'input' => $select(
					'fr_type',
					array(
						''           => __( 'None', 'shopproof' ),
						'repair'     => __( 'Repairability index (laptops, dishwashers, vacuum cleaners, lawn mowers, pressure washers)', 'shopproof' ),
						'durability' => __( 'Durability index (TVs, washing machines)', 'shopproof' ),
					)
				),
				'help'  => __( 'For sales to France.', 'shopproof' ),
			),
			'fr_score'  => array(
				'label' => __( 'French index score', 'shopproof' ),
				'input' => $text( 'fr_score' ),
				'help'  => __( 'From 0 to 10, one decimal, as the producer gives it.', 'shopproof' ),
			),
			'fr_logo'   => array(
				'label' => __( 'French index pictogram', 'shopproof' ),
				'input' => $file( 'fr_logo', __( 'Choose pictogram', 'shopproof' ) ),
				'help'  => __( 'The official pictogram with the score, from the producer.', 'shopproof' ),
			),
			'fr_detail' => array(
				'label' => __( 'French index detail link', 'shopproof' ),
				'input' => $text( 'fr_detail', 'url' ),
				'help'  => __( 'A https link to the detail of the score. One click on the pictogram opens it.', 'shopproof' ),
			),
		);
	}

	/**
	 * Warnings for the editor from the saved values.
	 *
	 * @param array<string,string> $raw Values.
	 * @return string
	 */
	private static function status_html( array $raw ) {
		$values = self::values( $raw );
		$texts  = self::problem_texts();
		$html   = '';
		foreach ( $values['problems'] as $p ) {
			$html .= '<div class="notice notice-warning inline"><p>' . esc_html( $texts[ $p ] ) . '</p></div>';
		}
		if ( null !== $values['energy'] || null !== $values['fr'] ) {
			$html .= '<div class="notice notice-success inline"><p>' . esc_html__( 'Shown next to the price on product, shop and category pages.', 'shopproof' ) . '</p></div>';
		}
		return $html;
	}

	/**
	 * Print the panel fields.
	 *
	 * @return void
	 */
	public static function product_data_panel() {
		global $product_object;
		$product = $product_object instanceof WC_Product ? $product_object : null;
		$value   = static function ( string $field ) use ( $product ) {
			$v = null !== $product ? $product->get_meta( self::META_PREFIX . $field, true ) : '';
			return is_scalar( $v ) ? (string) $v : '';
		};
		echo '<div id="shopproof_energy_data" class="panel woocommerce_options_panel hidden">';
		echo '<p class="form-field">' . esc_html__( 'For goods with an EU energy label (appliances, lamps, TVs, heaters) and, for sales to France, the repairability or durability index. Shown right next to the price wherever WooCommerce shows it. Variations can set their own values in the Variations panel. Technical help, not legal advice.', 'shopproof' ) . '</p>';
		if ( null !== $product ) {
			echo '<div class="form-field" style="padding-inline:12px">' . self::status_html( self::own( $product ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- status_html() escapes every value.
		}
		foreach ( self::inputs( $value, '', '' ) as $field => $input ) {
			echo '<p class="form-field shopproof_energy_' . esc_attr( $field ) . '_field"><label for="' . esc_attr( 'shopproof_energy_' . $field ) . '">' . esc_html( $input['label'] ) . '</label>';
			echo $input['input']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() and esc_html() in inputs().
			if ( '' !== $input['help'] ) {
				echo ' <span class="description">' . esc_html( $input['help'] ) . '</span>';
			}
			echo '</p>';
		}
		echo '</div>';
	}

	/**
	 * The same fields on each variation.
	 *
	 * @param int     $loop           Index of the variation.
	 * @param mixed   $variation_data Unused.
	 * @param WP_Post $variation      Variation post.
	 * @return void
	 */
	public static function variation_fields( $loop, $variation_data, $variation ) {
		unset( $variation_data );
		$product = $variation instanceof WP_Post ? wc_get_product( $variation->ID ) : null;
		$value   = static function ( string $field ) use ( $product ) {
			$v = $product instanceof WC_Product ? $product->get_meta( self::META_PREFIX . $field, true ) : '';
			return is_scalar( $v ) ? (string) $v : '';
		};
		$loop    = (int) $loop;
		echo '<div class="shopproof-energy-variation"><p class="form-row form-row-full"><strong>' . esc_html__( 'Energy label', 'shopproof' ) . '</strong> ' . esc_html__( 'Leave empty to use the product\'s energy label values. Fill in to give this variation its own (for example another screen size).', 'shopproof' ) . '</p>';
		foreach ( self::inputs( $value, '[' . $loop . ']', '_' . $loop ) as $field => $input ) {
			echo '<p class="form-row form-row-full"><label for="' . esc_attr( 'shopproof_energy_' . $field . '_' . $loop ) . '">' . esc_html( $input['label'] ) . '</label> ';
			echo $input['input']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr() and esc_html() in inputs().
			echo '</p>';
		}
		echo '</div>';
	}

	/**
	 * Clean posted values.
	 *
	 * @param callable(string): string $raw Raw value by field.
	 * @return array<string,string>
	 */
	public static function clean_posted( callable $raw ) {
		$out = array();
		foreach ( array_keys( self::FIELDS ) as $field ) {
			$v = $raw( $field );
			switch ( $field ) {
				case 'class':
					$v = self::clean_class( $v );
					break;
				case 'range':
					$v = self::clean_range( $v );
					$v = 'A-G' === $v ? '' : $v;
					break;
				case 'eprel':
					$v = self::clean_eprel( $v );
					break;
				case 'label':
				case 'fr_logo':
					$v = ctype_digit( $v ) ? $v : '';
					break;
				case 'fr_type':
					$v = in_array( $v, array( 'repair', 'durability' ), true ) ? $v : '';
					break;
				case 'fr_score':
					$s = self::clean_score( $v );
					$v = null === $s ? '' : (string) $s;
					break;
				default:
					$v = self::clean_url( $v );
			}//end switch
			$out[ $field ] = $v;
		}//end foreach
		return $out;
	}

	/**
	 * Store cleaned values on a product or variation.
	 *
	 * @param WC_Product           $product Product.
	 * @param array<string,string> $values  Values.
	 * @return void
	 */
	private static function store( $product, array $values ) {
		foreach ( $values as $field => $value ) {
			if ( '' === $value ) {
				$product->delete_meta_data( self::META_PREFIX . $field );
			} else {
				$product->update_meta_data( self::META_PREFIX . $field, $value );
			}
		}
	}

	/**
	 * Save the panel fields. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		$raw = static function ( string $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- WooCommerce verified the nonce; each item is unslashed and sanitized below.
			return isset( $_POST[ 'shopproof_energy_' . $field ] ) && is_string( $_POST[ 'shopproof_energy_' . $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'shopproof_energy_' . $field ] ) ) : '';
		};
		self::store( $product, self::clean_posted( $raw ) );
	}

	/**
	 * Save one variation's fields. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param int $variation_id Variation id.
	 * @param int $i            Index in the posted arrays.
	 * @return void
	 */
	public static function save_variation( $variation_id, $i ) {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation instanceof WC_Product ) {
			return;
		}
		$raw = static function ( string $field ) use ( $i ) {
			$key = 'shopproof_energy_' . $field;
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- WooCommerce verified the nonce; each item is unslashed and sanitized below.
			$list = isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? $_POST[ $key ] : array();
			return isset( $list[ $i ] ) && is_string( $list[ $i ] ) ? sanitize_text_field( wp_unslash( $list[ $i ] ) ) : '';
		};
		self::store( $variation, self::clean_posted( $raw ) );
		$variation->save_meta_data();
	}

	/**
	 * The media picker for the label file and the French pictogram, on the product editor only.
	 *
	 * @param string $hook Admin page.
	 * @return void
	 */
	public static function admin_scripts( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || 'product' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_media();
		$src = plugins_url( 'assets/js/shopproof-energy-admin.js', SHOPPROOF_FILE );
		if ( '' === $src ) {
			return;
		}
		wp_register_script( 'shopproof-energy-admin', $src, array( 'jquery' ), SHOPPROOF_VERSION, true );
		wp_localize_script(
			'shopproof-energy-admin',
			'shopproofEnergy',
			array(
				'title'  => __( 'Choose a file', 'shopproof' ),
				'button' => __( 'Use this file', 'shopproof' ),
			)
		);
		wp_enqueue_script( 'shopproof-energy-admin' );
	}
}
