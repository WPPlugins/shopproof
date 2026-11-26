<?php
/**
 * Product pages drawn by a page builder: Divi, Bricks, Beaver Themer, Elementor Pro and others
 * draw the product page from their own templates and never run WooCommerce's product summary,
 * where Shopproof places the price notes, the durability label and the product safety line.
 * Their price and Add to cart parts still draw WooCommerce's own price and Add to cart templates,
 * so on those pages the pieces follow those templates instead, in the same order as on a
 * WooCommerce product page: price notes after the price, the durability label just before
 * Add to cart, the safety line just after it.
 *
 * A piece is placed once per product page, and not at all when the shop owner placed it in the
 * template: as a Shopproof block, Elementor widget, WPBakery element or shortcode (also inside a
 * builder's shortcode or code element), or when it already showed further up the page.
 *
 * Only WooCommerce's own template hooks are used, so nothing here depends on a builder's code.
 * The builders' template stores are read only to see whether the owner placed a piece.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product pieces on builder product templates.
 */
class Shopproof_Builders {

	/**
	 * Pieces placed or shown on this page, by product ID and block slug.
	 *
	 * @var array<int,array<string,bool>>
	 */
	private static $done = array();

	/**
	 * Template sources of the product page, read once, by product ID.
	 *
	 * @var array<int,string>
	 */
	private static $sources = array();

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_before_template_part', array( __CLASS__, 'before_part' ), 10, 1 );
		add_action( 'woocommerce_after_template_part', array( __CLASS__, 'after_part' ), 10, 1 );
		add_filter( 'do_shortcode_tag', array( __CLASS__, 'shortcode_shown' ), 10, 3 );
	}

	/**
	 * Forget what this page placed (tests, and a new page in the same request).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$done    = array();
		self::$sources = array();
	}

	/**
	 * The pieces that go next to each WooCommerce product template, and on which side.
	 *
	 * @return array<string,list<array{0:string,1:string}>>
	 */
	public static function anchors() {
		return array(
			'price'       => array( array( 'price-notes', 'after' ) ),
			'add-to-cart' => array(
				array( 'durability-label', 'before' ),
				array( 'product-safety', 'after' ),
			),
		);
	}

	/**
	 * Which anchor a WooCommerce template is: the product price, the Add to cart form of a
	 * simple, variable, grouped or external product, or none. Builders sometimes ask for the
	 * template with a leading slash.
	 *
	 * @param mixed $template_name Template name as WooCommerce gets it.
	 * @return string
	 */
	public static function anchor( $template_name ) {
		if ( ! is_string( $template_name ) ) {
			return '';
		}
		$name = ltrim( str_replace( '\\', '/', $template_name ), '/' );
		if ( 'single-product/price.php' === $name ) {
			return 'price';
		}
		$forms = array( 'simple', 'variable', 'grouped', 'external' );
		foreach ( $forms as $form ) {
			if ( 'single-product/add-to-cart/' . $form . '.php' === $name ) {
				return 'add-to-cart';
			}
		}
		return '';
	}

	/**
	 * Before a WooCommerce template.
	 *
	 * @param mixed $template_name Template name.
	 * @return void
	 */
	public static function before_part( $template_name ) {
		echo self::pieces( self::anchor( $template_name ), 'before' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each piece escapes its own values.
	}

	/**
	 * After a WooCommerce template.
	 *
	 * @param mixed $template_name Template name.
	 * @return void
	 */
	public static function after_part( $template_name ) {
		echo self::pieces( self::anchor( $template_name ), 'after' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each piece escapes its own values.
	}

	/**
	 * The pieces for one side of an anchor, on a builder product page.
	 *
	 * @param string $anchor Anchor.
	 * @param string $side   before or after.
	 * @return string
	 */
	public static function pieces( $anchor, $side ) {
		$anchors = self::anchors();
		if ( '' === $anchor || ! isset( $anchors[ $anchor ] ) ) {
			return '';
		}
		$product = self::builder_product();
		if ( null === $product ) {
			return '';
		}
		$html = '';
		foreach ( $anchors[ $anchor ] as $piece ) {
			if ( $side === $piece[1] ) {
				$html .= self::claim( $piece[0], $product );
			}
		}
		return $html;
	}

	/**
	 * The product of a product page drawn by a builder: a builder template draws the page, the
	 * WooCommerce product summary did not run and the block template has no WooCommerce Add to
	 * cart block (Shopproof places the pieces next to those blocks itself), while WooCommerce
	 * draws that same product. Null anywhere else, so a sticky Add to cart bar or buy box that a
	 * theme prints before the summary of a normal product page gets nothing.
	 *
	 * @return WC_Product|null
	 */
	public static function builder_product() {
		if ( did_action( 'woocommerce_single_product_summary' ) || Shopproof_Compat::template_has_add_to_cart() ) {
			return null;
		}
		$id      = self::page_product_id();
		$current = isset( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof WC_Product ? $GLOBALS['product'] : null;
		return $id > 0 && null !== $current && $current->get_id() === $id && self::builder_page( $id ) ? $current : null;
	}

	/**
	 * Whether a page builder draws this product page in place of the theme's product page: a
	 * Divi Theme Builder body layout or the Divi builder on the product, a Bricks content
	 * template or Bricks data on the product, or a Beaver Themer layout.
	 *
	 * @param int $id Product ID.
	 * @return bool
	 */
	public static function builder_page( $id ) {
		$known = array() !== self::divi_layouts() || array() !== self::bricks_templates() || array() !== self::beaver_layouts();
		if ( ! $known && function_exists( 'et_pb_is_pagebuilder_used' ) ) {
			$known = (bool) et_pb_is_pagebuilder_used( $id );
		}
		if ( ! $known && class_exists( '\Bricks\Database' ) ) {
			$data  = get_post_meta( $id, '_bricks_page_content_2', true );
			$known = is_array( $data ) && array() !== $data;
		}
		/**
		 * Whether a page builder draws this product page from its own template, without
		 * WooCommerce's product summary. Builders Shopproof does not know by name can say so
		 * here; their Price and Add to cart parts must draw WooCommerce's own templates.
		 *
		 * @param bool $known Whether Shopproof found a builder template.
		 * @param int  $id    Product ID.
		 */
		return (bool) apply_filters( 'shopproof_builder_product_page', $known, $id );
	}

	/**
	 * The ID of the product the page shows, or 0.
	 *
	 * @return int
	 */
	public static function page_product_id() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return 0;
		}
		return (int) get_queried_object_id();
	}

	/**
	 * The product of the product page, when the page is one.
	 *
	 * @return WC_Product|null
	 */
	public static function page_product() {
		$id = self::page_product_id();
		if ( $id <= 0 ) {
			return null;
		}
		$product = wc_get_product( $id );
		return $product instanceof WC_Product ? $product : null;
	}

	/**
	 * One piece for a product, unless it was placed on this page already or the owner placed it.
	 *
	 * @param string     $slug    Block slug.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function claim( $slug, WC_Product $product ) {
		$id = $product->get_id();
		if ( isset( self::$done[ $id ][ $slug ] ) || self::owner_placed( $slug ) ) {
			return '';
		}
		$html = self::piece( $slug, $product );
		if ( '' !== $html ) {
			self::$done[ $id ][ $slug ] = true;
		}
		return $html;
	}

	/**
	 * Note that a piece showed for a product on this page.
	 *
	 * @param string $slug Block slug.
	 * @param int    $id   Product ID; 0 for the page's product.
	 * @return void
	 */
	public static function shown( $slug, $id = 0 ) {
		$id = $id > 0 ? $id : self::page_product_id();
		if ( $id > 0 ) {
			self::$done[ $id ][ $slug ] = true;
		}
	}

	/**
	 * A Shopproof product shortcode that showed something on the product page: note it, so the
	 * piece is not placed a second time further down.
	 *
	 * @param mixed $output Shortcode output.
	 * @param mixed $tag    Shortcode tag.
	 * @param mixed $attr   Shortcode attributes; id names another product.
	 * @return mixed
	 */
	public static function shortcode_shown( $output, $tag, $attr = array() ) {
		if ( ! is_string( $output ) || '' === trim( $output ) || ! is_string( $tag ) ) {
			return $output;
		}
		$id = is_array( $attr ) && isset( $attr['id'] ) && is_numeric( $attr['id'] ) ? absint( $attr['id'] ) : 0;
		foreach ( Shopproof_Blocks::blocks() as $slug => $def ) {
			if ( $def['product'] && $tag === $def['tag'] ) {
				self::shown( $slug, $id );
			}
		}
		return $output;
	}

	/**
	 * One piece for a product, as the automatic placement shows it on a product page.
	 *
	 * @param string     $slug    Block slug.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function piece( $slug, WC_Product $product ) {
		switch ( $slug ) {
			case 'product-safety':
				return 'compact' === Shopproof_Safety::display() && Shopproof_Compat::safety_tab() ? Shopproof_Safety::render( $product, 'compact' ) : '';
			case 'durability-label':
				$html = Shopproof_Durability::render( Shopproof_Durability::for_product( $product ) );
				return '' === $html ? '' : '<div class="shopproof-block" style="max-inline-size: 400px;">' . $html . '</div>';
			case 'price-notes':
				return Shopproof_Price_Notes::active() ? Shopproof_Price_Notes::render( $product ) : '';
		}
		return '';
	}

	/**
	 * Whether the shop owner placed this piece in the page's template: a block in the block
	 * template, the Elementor widget, or the piece in the template of another builder.
	 *
	 * @param string $slug Block slug.
	 * @return bool
	 */
	public static function owner_placed( $slug ) {
		return Shopproof_Blocks::placed( $slug ) || Shopproof_Elementor::owner_placed( $slug ) || self::contains( self::sources(), $slug );
	}

	/**
	 * Whether saved builder content holds a Shopproof piece: its shortcode (WPBakery, Divi 4,
	 * a builder's shortcode or code element), its block (Divi 5 and other block based builders)
	 * or its Elementor widget name.
	 *
	 * @param string $content Saved content, as text.
	 * @param string $slug    Block slug.
	 * @return bool
	 */
	public static function contains( $content, $slug ) {
		$blocks = Shopproof_Blocks::blocks();
		if ( '' === $content || ! isset( $blocks[ $slug ] ) ) {
			return false;
		}
		// Divi keeps the brackets of a shortcode inside its code and text modules encoded.
		$content = str_replace( array( '&#91;', '&#x5B;', '&#x5b;', '%91', '&#93;', '&#x5D;', '&#x5d;', '%93' ), array( '[', '[', '[', '[', ']', ']', ']', ']' ), $content );
		if ( 1 === preg_match( '/\[' . preg_quote( $blocks[ $slug ]['tag'], '/' ) . '[\s\]\/]/', $content ) ) {
			return true;
		}
		$block = Shopproof_Blocks::BLOCK_NAMESPACE . '/' . $slug;
		if ( 1 === preg_match( '#wp:' . preg_quote( $block, '#' ) . '[\s/]#', $content ) || false !== strpos( $content, '"' . $block . '"' ) ) {
			return true;
		}
		return false !== strpos( $content, '"' . Shopproof_Elementor::widget_name( $slug ) . '"' );
	}

	/**
	 * The saved content of the page and of the builder templates that draw it, as one text.
	 *
	 * @return string
	 */
	public static function sources() {
		$id = self::page_product_id();
		if ( isset( self::$sources[ $id ] ) ) {
			return self::$sources[ $id ];
		}
		$ids = $id > 0 ? array( $id ) : array();
		$ids = array_merge( $ids, self::divi_layouts(), self::bricks_templates(), self::beaver_layouts() );
		/**
		 * Posts whose saved content draws the current product page, for builders Shopproof does
		 * not know by name. Shopproof reads their content and builder data to see whether the
		 * shop owner placed a Shopproof piece there.
		 *
		 * @param list<int> $ids Post IDs.
		 */
		$ids  = apply_filters( 'shopproof_builder_template_ids', $ids );
		$text = '';
		foreach ( is_array( $ids ) ? array_unique( array_map( 'absint', $ids ) ) : array() as $post_id ) {
			$text .= self::saved( $post_id );
		}
		self::$sources[ $id ] = $text;
		return $text;
	}

	/**
	 * A post's content and builder data, as one text.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function saved( $post_id ) {
		$post = $post_id > 0 ? get_post( $post_id ) : null;
		if ( ! $post instanceof WP_Post ) {
			return '';
		}
		$text = $post->post_content . "\n";
		// Bricks (1.x and 2.x), Beaver Builder: builder data kept in post meta.
		foreach ( array( '_bricks_page_content_2', '_fl_builder_data' ) as $key ) {
			$meta = get_post_meta( $post_id, $key, true );
			if ( is_array( $meta ) || is_object( $meta ) ) {
				$json  = wp_json_encode( $meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
				$text .= is_string( $json ) ? $json . "\n" : '';
			} elseif ( is_string( $meta ) ) {
				$text .= $meta . "\n";
			}
		}
		return $text;
	}

	/**
	 * Divi Theme Builder: the body layout that draws this page, when one does.
	 *
	 * @return list<int>
	 */
	public static function divi_layouts() {
		if ( ! function_exists( 'et_theme_builder_get_template_layouts' ) ) {
			return array();
		}
		$layouts = et_theme_builder_get_template_layouts();
		$body    = is_array( $layouts ) && isset( $layouts['et_body_layout'] ) && is_array( $layouts['et_body_layout'] ) ? $layouts['et_body_layout'] : array();
		$id      = isset( $body['id'] ) && is_numeric( $body['id'] ) ? (int) $body['id'] : 0;
		$on      = ! isset( $body['enabled'] ) || (bool) $body['enabled'];
		return $id > 0 && $on ? array( $id ) : array();
	}

	/**
	 * Bricks: the content template that draws this page, when one does.
	 *
	 * @return list<int>
	 */
	public static function bricks_templates() {
		if ( ! class_exists( '\Bricks\Database' ) || ! property_exists( '\Bricks\Database', 'active_templates' ) ) {
			return array();
		}
		$templates = \Bricks\Database::$active_templates;
		$id        = is_array( $templates ) && isset( $templates['content'] ) && is_numeric( $templates['content'] ) ? (int) $templates['content'] : 0;
		return $id > 0 ? array( $id ) : array();
	}

	/**
	 * Beaver Themer: the layouts that draw the content of this page.
	 *
	 * @return list<int>
	 */
	public static function beaver_layouts() {
		$get = 'FLThemeBuilderLayoutData::get_current_page_content_ids';
		if ( ! class_exists( 'FLThemeBuilderLayoutData' ) || ! is_callable( $get ) ) {
			return array();
		}
		$ids = call_user_func( $get );
		$out = array();
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			if ( is_numeric( $id ) && (int) $id > 0 ) {
				$out[] = (int) $id;
			}
		}
		return $out;
	}
}
