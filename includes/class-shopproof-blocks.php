<?php
/**
 * Native blocks for the block editor and the site editor: every storefront piece that has a
 * shortcode also has a block, so shop owners find it by searching the inserter (in their own
 * words, also in German, French, Italian and Dutch) and see a live preview instead of a
 * bracketed code. Each block shows exactly what its shortcode shows; the shortcodes stay.
 *
 * Product blocks read the product from the block context (the product template in the site
 * editor, a Query Loop, or the product page itself). When a shop owner puts one of them into the
 * single product template, Shopproof stops placing the same piece by itself on that template, so
 * it never shows twice and stays where the owner put it.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block registration and rendering.
 */
class Shopproof_Blocks {

	const EDITOR_SCRIPT   = 'shopproof-blocks-editor';
	const BLOCK_NAMESPACE = 'shopproof';

	/**
	 * Blocks that repeat their inner blocks for a list of posts or products.
	 */
	const LISTS = array( 'core/query', 'core/post-template', 'woocommerce/product-collection' );

	/**
	 * The same pieces as one-block plugins in the Block Directory (decision 0050). Shopproof
	 * treats their blocks as its own, so a shop that started with one keeps working.
	 */
	const STANDALONE = array(
		'guarantee-notice' => 'shopproof-block/guarantee-notice',
		'model-form'       => 'shopproof-block/model-withdrawal-form',
	);

	/**
	 * Every block: slug => the Shopproof tab where it is set up, its shortcode tag, whether it shows a product's details, and the shortcode
	 * attributes the block passes on (block attribute => shortcode attribute).
	 *
	 * @return array<string,array{tab:string,tag:string,product:bool,atts:array<string,string>}>
	 */
	public static function blocks() {
		return array(
			'withdrawal-form'   => array(
				'tab'     => 'withdrawal',
				'tag'     => 'shopproof_withdrawal_form',
				'product' => false,
				'atts'    => array(),
			),
			'withdrawal-link'   => array(
				'tab'     => 'withdrawal',
				'tag'     => 'shopproof_withdraw_link',
				'product' => false,
				'atts'    => array(),
			),
			'model-form'        => array(
				'tab'     => 'withdrawal',
				'tag'     => 'shopproof_model_form',
				'product' => false,
				'atts'    => array(),
			),
			'cancel-form'       => array(
				'tab'     => 'withdrawal',
				'tag'     => 'shopproof_cancel_form',
				'product' => false,
				'atts'    => array(),
			),
			'dispute-statement' => array(
				'tab'     => 'checkout',
				'tag'     => 'shopproof_dispute_statement',
				'product' => false,
				'atts'    => array(),
			),
			'guarantee-notice'  => array(
				'tab'     => 'product_pages',
				'tag'     => 'shopproof_guarantee_notice',
				'product' => false,
				'atts'    => array(),
			),
			'registrations'     => array(
				'tab'     => 'registrations',
				'tag'     => 'shopproof_registrations',
				'product' => false,
				'atts'    => array( 'show' => 'show' ),
			),
			'review-notice'     => array(
				'tab'     => 'product_pages',
				'tag'     => 'shopproof_review_notice',
				'product' => false,
				'atts'    => array(),
			),
			'product-safety'    => array(
				'tab'     => 'safety',
				'tag'     => 'shopproof_product_safety',
				'product' => true,
				'atts'    => array( 'layout' => 'layout' ),
			),
			'durability-label'  => array(
				'tab'     => 'product_pages',
				'tag'     => 'shopproof_durability_label',
				'product' => true,
				'atts'    => array( 'display' => 'display' ),
			),
			'energy-label'      => array(
				'tab'     => 'product_pages',
				'tag'     => 'shopproof_energy_label',
				'product' => true,
				'atts'    => array(),
			),
			'food-information'  => array(
				'tab'     => 'product_pages',
				'tag'     => 'shopproof_food_information',
				'product' => true,
				'atts'    => array(),
			),
			'price-notes'       => array(
				'tab'     => 'product_pages',
				'tag'     => 'shopproof_price_notes',
				'product' => true,
				'atts'    => array(),
			),
		);
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'block_categories_all', array( __CLASS__, 'category' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_filter( 'rest_request_before_callbacks', array( __CLASS__, 'preview_start' ), 10, 3 );
		add_filter( 'rest_request_after_callbacks', array( __CLASS__, 'preview_end' ) );
	}

	/**
	 * The editor script's data, only where a block editor loads.
	 *
	 * @return void
	 */
	public static function editor_assets() {
		wp_add_inline_script( self::EDITOR_SCRIPT, 'window.shopproofBlocks = ' . wp_json_encode( self::editor_data() ) . ';', 'before' );
	}

	/**
	 * The plugin's block folder.
	 *
	 * @return string
	 */
	public static function dir() {
		return SHOPPROOF_DIR . 'blocks/';
	}

	/**
	 * Register the editor script and every block from its block.json.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		$src = plugins_url( 'assets/js/shopproof-blocks.js', SHOPPROOF_FILE );
		wp_register_script(
			self::EDITOR_SCRIPT,
			'' === $src ? false : $src,
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			SHOPPROOF_VERSION,
			true
		);
		foreach ( array_keys( self::blocks() ) as $slug ) {
			register_block_type(
				self::dir() . $slug,
				array( 'render_callback' => self::callback( $slug ) )
			);
		}
	}

	/**
	 * What the editor script needs: which blocks show product details, and the texts shown in
	 * the editor when a block has nothing to show yet (so the owner knows why, and where to fill
	 * it in, instead of an empty box).
	 *
	 * @return array<string,mixed>
	 */
	public static function editor_data() {
		$data = array();
		foreach ( self::blocks() as $slug => $block ) {
			$data[ $slug ] = array(
				'product'  => $block['product'],
				'empty'    => self::empty_text( $slug ),
				'settings' => Shopproof_Admin::url( $block['tab'] ),
			);
		}
		return array(
			'blocks'  => $data,
			'link'    => __( 'Open the Shopproof page', 'shopproof' ),
			'layout'  => __( 'Layout', 'shopproof' ),
			'full'    => __( 'With heading', 'shopproof' ),
			'compact' => __( 'One line that opens', 'shopproof' ),
			'display' => __( 'Label', 'shopproof' ),
			'auto'    => __( 'As set for the product', 'shopproof' ),
			'nested'  => __( 'Small strip that opens', 'shopproof' ),
			'big'     => __( 'Full label', 'shopproof' ),
		);
	}

	/**
	 * The editor text for a block with nothing to show.
	 *
	 * @param string $slug Block slug.
	 * @return string
	 */
	public static function empty_text( $slug ) {
		$product = __( 'Shows the details of the product on the page. Nothing shows on products where they are not filled in.', 'shopproof' );
		$texts   = array(
			'withdrawal-form'   => __( 'The withdrawal form shows here for shoppers.', 'shopproof' ),
			'withdrawal-link'   => __( 'Nothing to show yet: choose your withdrawal page on the Shopproof page.', 'shopproof' ),
			'model-form'        => __( 'The EU model withdrawal form shows here.', 'shopproof' ),
			'cancel-form'       => __( 'Nothing to show yet: turn on the cancel button on the Shopproof page.', 'shopproof' ),
			'dispute-statement' => __( 'Nothing to show yet: choose your dispute resolution statement on the Shopproof page.', 'shopproof' ),
			'guarantee-notice'  => __( 'The EU notice on the legal guarantee shows here.', 'shopproof' ),
			'registrations'     => __( 'Nothing to show yet: add your registration numbers on the Shopproof page.', 'shopproof' ),
			'review-notice'     => __( 'Nothing to show yet: say how you check reviews on the Shopproof page.', 'shopproof' ),
		);
		return isset( $texts[ $slug ] ) ? $texts[ $slug ] : $product;
	}

	/**
	 * Add the Shopproof category to the inserter.
	 *
	 * @param array<int,array<string,mixed>> $categories Block categories.
	 * @return array<int,array<string,mixed>>
	 */
	public static function category( $categories ) {
		foreach ( $categories as $category ) {
			if ( isset( $category['slug'] ) && self::BLOCK_NAMESPACE === $category['slug'] ) {
				return $categories;
			}
		}
		$categories[] = array(
			'slug'  => self::BLOCK_NAMESPACE,
			'title' => __( 'Shopproof: EU shop rules', 'shopproof' ),
			'icon'  => null,
		);
		return $categories;
	}

	/**
	 * The render callback for one block.
	 *
	 * @param string $slug Block slug.
	 * @return callable
	 */
	public static function callback( $slug ) {
		return static function ( $attributes = array(), $content = '', $block = null ) use ( $slug ) {
			return self::render( $slug, is_array( $attributes ) ? $attributes : array(), $block );
		};
	}

	/**
	 * Render a block through its shortcode, so both always show the same thing.
	 *
	 * @param string       $slug       Block slug.
	 * @param array<mixed> $attributes Block attributes.
	 * @param mixed        $block      Block instance.
	 * @return string
	 */
	public static function render( $slug, array $attributes, $block = null ) {
		$blocks = self::blocks();
		if ( ! isset( $blocks[ $slug ] ) || ! shortcode_exists( $blocks[ $slug ]['tag'] ) ) {
			return '';
		}
		$def  = $blocks[ $slug ];
		$atts = array();
		foreach ( $def['atts'] as $from => $to ) {
			if ( isset( $attributes[ $from ] ) && is_string( $attributes[ $from ] ) && '' !== $attributes[ $from ] ) {
				$atts[ $to ] = $attributes[ $from ];
			}
		}
		if ( $def['product'] ) {
			$id = self::context_product( $block );
			if ( $id > 0 ) {
				$atts['id'] = (string) $id;
			} elseif ( ! isset( $GLOBALS['product'] ) || ! $GLOBALS['product'] instanceof WC_Product ) {
				return '';
			}
		}
		global $shortcode_tags;
		$callback = is_array( $shortcode_tags ) && isset( $shortcode_tags[ $def['tag'] ] ) ? $shortcode_tags[ $def['tag'] ] : null;
		if ( ! is_callable( $callback ) ) {
			return '';
		}
		$html = call_user_func( $callback, $atts, '', $def['tag'] );
		if ( ! is_string( $html ) || '' === trim( $html ) ) {
			return '';
		}
		if ( $def['product'] ) {
			Shopproof_Builders::shown( $slug, isset( $atts['id'] ) ? absint( $atts['id'] ) : 0 );
		}
		// The block supports wrapper only while WordPress renders a block (WordPress 6.5 fails on
		// it otherwise, for example for Elementor's widgets or a direct call).
		$rendering = class_exists( 'WP_Block_Supports' ) && is_array( WP_Block_Supports::$block_to_render );
		$wrapper   = function_exists( 'get_block_wrapper_attributes' ) && $block instanceof WP_Block && $rendering ? get_block_wrapper_attributes() : 'class="wp-block-shopproof-' . esc_attr( $slug ) . '"';
		return '<div ' . $wrapper . '>' . $html . '</div>';
	}

	/**
	 * The post the editor's block preview is for, while WordPress serves that preview.
	 *
	 * @var int
	 */
	private static $preview = 0;

	/**
	 * Before WordPress runs a REST request: note the post of a block renderer preview.
	 *
	 * @param mixed           $response Response so far.
	 * @param mixed           $handler  Route handler.
	 * @param WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public static function preview_start( $response, $handler, $request ) {
		unset( $handler );
		self::$preview = 0;
		if ( $request instanceof WP_REST_Request && 0 === strpos( $request->get_route(), '/wp/v2/block-renderer/' ) && is_numeric( $request->get_param( 'post_id' ) ) ) {
			self::$preview = absint( $request->get_param( 'post_id' ) );
		}
		return $response;
	}

	/**
	 * After a REST request: no preview any more.
	 *
	 * @param mixed $response Response.
	 * @return mixed
	 */
	public static function preview_end( $response ) {
		self::$preview = 0;
		return $response;
	}

	/**
	 * The product a block shows: from the block context (product template, Query Loop), or the
	 * product being edited when the editor asks for a preview.
	 *
	 * @param mixed $block Block instance.
	 * @return int Product ID, or 0.
	 */
	public static function context_product( $block ) {
		$id = 0;
		if ( $block instanceof WP_Block && isset( $block->context['postId'] ) && is_numeric( $block->context['postId'] ) ) {
			$id = absint( $block->context['postId'] );
		}
		// The editor preview (REST block renderer) passes the post being edited. Only there, and
		// only for someone who may edit that post, so no other request can show a draft product.
		if ( 0 === $id && self::$preview > 0 && current_user_can( 'edit_post', self::$preview ) ) {
			$id = self::$preview;
		}
		if ( $id > 0 && 'product' === get_post_type( $id ) ) {
			return $id;
		}
		return 0;
	}

	/**
	 * Whether the shop owner placed this block in the block template of the current page
	 * (for example the single product template). Shopproof then leaves that piece to the owner's
	 * block and does not place it again by itself.
	 *
	 * @param string $slug Block slug.
	 * @return bool
	 */
	public static function placed( $slug ) {
		global $_wp_current_template_content;
		if ( ! is_string( $_wp_current_template_content ) || '' === $_wp_current_template_content || ! function_exists( 'has_block' ) ) {
			return false;
		}
		if ( self::has_own( $slug, $_wp_current_template_content ) ) {
			return true;
		}
		// The block may sit in a template part or synced pattern the template includes.
		if ( false === strpos( $_wp_current_template_content, '<!-- wp:template-part' ) && false === strpos( $_wp_current_template_content, '<!-- wp:block ' ) && false === strpos( $_wp_current_template_content, '<!-- wp:pattern' ) ) {
			return false;
		}
		/**
		 * Expanded template content, by the template's hash.
		 *
		 * @var array<string,string> $expanded
		 */
		static $expanded = array();
		$key             = md5( $_wp_current_template_content );
		if ( ! isset( $expanded[ $key ] ) ) {
			$expanded[ $key ] = self::expand( $_wp_current_template_content, 0 );
		}
		return self::has_own( $slug, $expanded[ $key ] );
	}

	/**
	 * Block names that show a piece: Shopproof's own, and the Block Directory plugin's.
	 *
	 * @param string $slug Block slug.
	 * @return list<string>
	 */
	public static function names( $slug ) {
		$names = array( self::BLOCK_NAMESPACE . '/' . $slug );
		if ( isset( self::STANDALONE[ $slug ] ) ) {
			$names[] = self::STANDALONE[ $slug ];
		}
		return $names;
	}

	/**
	 * Whether block markup holds any block that shows the piece.
	 *
	 * @param string $slug    Block slug.
	 * @param string $content Block markup.
	 * @return bool
	 */
	private static function has_any( $slug, $content ) {
		foreach ( self::names( $slug ) as $name ) {
			if ( has_block( $name, $content ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether template markup holds a block that shows the piece for the page's own product. A
	 * block inside a Query Loop or Product Collection shows the products of that list instead,
	 * so it does not count.
	 *
	 * @param string $slug    Block slug.
	 * @param string $content Block markup.
	 * @return bool
	 */
	private static function has_own( $slug, $content ) {
		return self::has_any( $slug, $content ) && function_exists( 'parse_blocks' ) && self::in_blocks( self::names( $slug ), parse_blocks( $content ) );
	}

	/**
	 * Whether parsed blocks hold one of the names outside a Query Loop or Product Collection.
	 *
	 * @param string[]                 $names  Block names.
	 * @param array<int|string, mixed> $blocks Parsed blocks.
	 * @return bool
	 */
	private static function in_blocks( array $names, array $blocks ) {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			$name = isset( $block['blockName'] ) && is_string( $block['blockName'] ) ? $block['blockName'] : '';
			if ( in_array( $name, self::LISTS, true ) ) {
				continue;
			}
			if ( in_array( $name, $names, true ) ) {
				return true;
			}
			if ( isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) && self::in_blocks( $names, $block['innerBlocks'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Template content with its template parts and synced patterns written out, one level deep.
	 *
	 * @param string $content Block markup.
	 * @param int    $depth   Depth so far.
	 * @return string
	 */
	private static function expand( $content, $depth ) {
		if ( $depth > 1 || ! function_exists( 'parse_blocks' ) ) {
			return $content;
		}
		$out = $content;
		foreach ( self::refs( parse_blocks( $content ) ) as $ref ) {
			$inner = '';
			if ( 'core/template-part' === $ref['name'] && '' !== $ref['slug'] && function_exists( 'get_block_template' ) ) {
				$part  = get_block_template( get_stylesheet() . '//' . $ref['slug'], 'wp_template_part' );
				$inner = $part && is_string( $part->content ) ? $part->content : '';
			} elseif ( 'core/block' === $ref['name'] && $ref['ref'] > 0 ) {
				$post  = get_post( $ref['ref'] );
				$inner = $post instanceof WP_Post && 'wp_block' === $post->post_type ? $post->post_content : '';
			}
			if ( '' !== $inner ) {
				$out .= "\n" . self::expand( $inner, $depth + 1 );
			}
		}
		return $out;
	}

	/**
	 * Template parts and synced patterns used in parsed blocks, at any depth.
	 *
	 * @param array<mixed> $blocks Parsed blocks.
	 * @return list<array{name:string,slug:string,ref:int}>
	 */
	private static function refs( array $blocks ) {
		$refs = array();
		foreach ( $blocks as $block ) {
			// What sits inside a Query Loop or Product Collection shows the products of that list.
			if ( ! is_array( $block ) || ( isset( $block['blockName'] ) && in_array( $block['blockName'], self::LISTS, true ) ) ) {
				continue;
			}
			$name  = isset( $block['blockName'] ) && is_string( $block['blockName'] ) ? $block['blockName'] : '';
			$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
			if ( 'core/template-part' === $name || 'core/block' === $name ) {
				$refs[] = array(
					'name' => $name,
					'slug' => isset( $attrs['slug'] ) && is_string( $attrs['slug'] ) ? $attrs['slug'] : '',
					'ref'  => isset( $attrs['ref'] ) && is_numeric( $attrs['ref'] ) ? (int) $attrs['ref'] : 0,
				);
			}
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$refs = array_merge( $refs, self::refs( $block['innerBlocks'] ) );
			}
		}
		return $refs;
	}

	/**
	 * Whether content holds a piece as its shortcode or its block.
	 *
	 * @param string $content Post content.
	 * @param string $slug    Block slug.
	 * @return bool
	 */
	public static function content_has( $content, $slug ) {
		$blocks = self::blocks();
		if ( ! is_string( $content ) || '' === $content || ! isset( $blocks[ $slug ] ) ) {
			return false;
		}
		if ( has_shortcode( $content, $blocks[ $slug ]['tag'] ) ) {
			return true;
		}
		return function_exists( 'has_block' ) && self::has_any( $slug, $content );
	}

	/**
	 * The block markup for a page Shopproof creates.
	 *
	 * @param string $slug Block slug.
	 * @return string
	 */
	public static function markup( $slug ) {
		return '<!-- wp:' . self::BLOCK_NAMESPACE . '/' . $slug . ' /-->';
	}
}
