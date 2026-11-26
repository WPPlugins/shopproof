<?php
/**
 * Elementor: every Shopproof block is also an Elementor widget, in a Shopproof group of the
 * widget panel, found by the same search words. Each widget shows exactly what its block and
 * shortcode show.
 *
 * Elementor Pro's product templates draw the product page with their own widgets and skip the
 * WooCommerce spots where Shopproof places the product safety line, the durability label and the
 * price notes. On those pages the pieces follow Elementor's own Add to cart and Price widgets
 * instead, in the same order as on a WooCommerce product page, unless the shop owner placed the
 * Shopproof widget for that piece in the template.
 *
 * Nothing here runs unless Elementor is active.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elementor widgets and placements.
 */
class Shopproof_Elementor {

	const CATEGORY = 'shopproof';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
		add_filter( 'elementor/widget/render_content', array( __CLASS__, 'after_widget' ), 10, 2 );
	}

	/**
	 * The Shopproof group in the widget panel.
	 *
	 * @param mixed $manager Elementor's elements manager.
	 * @return void
	 */
	public static function category( $manager ) {
		if ( is_object( $manager ) && method_exists( $manager, 'add_category' ) ) {
			$manager->add_category(
				self::CATEGORY,
				array(
					'title' => __( 'Shopproof: EU shop rules', 'shopproof' ),
					'icon'  => 'eicon-lock-user',
				)
			);
		}
	}

	/**
	 * Register one widget per block.
	 *
	 * @param mixed $manager Elementor's widgets manager.
	 * @return void
	 */
	public static function widgets( $manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $manager ) || ! method_exists( $manager, 'register' ) ) {
			return;
		}
		require_once __DIR__ . '/class-shopproof-elementor-widget.php';
		foreach ( array_keys( Shopproof_Blocks::blocks() ) as $slug ) {
			$manager->register( new Shopproof_Elementor_Widget( array(), array( Shopproof_Elementor_Widget::ARG => $slug ) ) );
		}
	}

	/**
	 * Title, description and search words of a block, as registered (and translated) from its
	 * block.json.
	 *
	 * @param string $slug Block slug.
	 * @return array{title:string,description:string,keywords:list<string>}
	 */
	public static function meta( $slug ) {
		$type = WP_Block_Type_Registry::get_instance()->get_registered( Shopproof_Blocks::BLOCK_NAMESPACE . '/' . $slug );
		$out  = array(
			'title'       => $slug,
			'description' => '',
			'keywords'    => array(),
		);
		if ( ! $type instanceof WP_Block_Type ) {
			return self::meta_from_file( $slug, $out );
		}
		$out['title']       = '' !== $type->title ? $type->title : $slug;
		$out['description'] = $type->description;
		foreach ( $type->keywords as $keyword ) {
			if ( is_string( $keyword ) ) {
				$out['keywords'][] = $keyword;
			}
		}
		return $out;
	}

	/**
	 * Title, description and search words read from the block.json, for an editor that asks
	 * before the blocks are registered.
	 *
	 * @param string                                                       $slug Block slug.
	 * @param array{title:string,description:string,keywords:list<string>} $out  Defaults.
	 * @return array{title:string,description:string,keywords:list<string>}
	 */
	public static function meta_from_file( $slug, array $out ) {
		if ( ! isset( Shopproof_Blocks::blocks()[ $slug ] ) ) {
			return $out;
		}
		$json = wp_json_file_decode( Shopproof_Blocks::dir() . $slug . '/block.json', array( 'associative' => true ) );
		if ( ! is_array( $json ) ) {
			return $out;
		}
		if ( isset( $json['title'] ) && is_string( $json['title'] ) && '' !== $json['title'] ) {
			$out['title'] = translate_with_gettext_context( $json['title'], 'block title', 'shopproof' ); // phpcs:ignore WordPress.WP.I18n -- the block.json texts, extracted with this context.
		}
		if ( isset( $json['description'] ) && is_string( $json['description'] ) ) {
			$out['description'] = translate_with_gettext_context( $json['description'], 'block description', 'shopproof' ); // phpcs:ignore WordPress.WP.I18n -- the block.json texts, extracted with this context.
		}
		foreach ( isset( $json['keywords'] ) && is_array( $json['keywords'] ) ? $json['keywords'] : array() as $keyword ) {
			if ( is_string( $keyword ) ) {
				$out['keywords'][] = $keyword;
			}
		}
		return $out;
	}

	/**
	 * Whether the page is shown in Elementor's editor.
	 *
	 * @return bool
	 */
	public static function editing() {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}
		$editor = \Elementor\Plugin::$instance->editor;
		return is_object( $editor ) && method_exists( $editor, 'is_edit_mode' ) && (bool) $editor->is_edit_mode();
	}

	/**
	 * The product pieces Shopproof places next to Elementor's own product widgets, by widget name:
	 * block slug and whether it goes before or after the widget.
	 *
	 * @return array<string,list<array{0:string,1:string}>>
	 */
	public static function anchors() {
		return array(
			'woocommerce-product-price'       => array( array( 'price-notes', 'after' ) ),
			'woocommerce-product-add-to-cart' => array(
				array( 'durability-label', 'before' ),
				array( 'product-safety', 'after' ),
			),
		);
	}

	/**
	 * After Elementor draws one of its product widgets on a product page that did not run the
	 * WooCommerce product summary: add the pieces that belong next to it.
	 *
	 * @param mixed $content Widget HTML.
	 * @param mixed $widget  The widget.
	 * @return mixed
	 */
	public static function after_widget( $content, $widget ) {
		if ( ! is_string( $content ) || ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) ) {
			return $content;
		}
		$name    = $widget->get_name();
		$anchors = self::anchors();
		if ( ! is_string( $name ) || ! isset( $anchors[ $name ] ) || did_action( 'woocommerce_single_product_summary' ) ) {
			return $content;
		}
		$product = Shopproof_Builders::page_product();
		if ( null === $product ) {
			return $content;
		}
		foreach ( $anchors[ $name ] as $anchor ) {
			list( $slug, $side ) = $anchor;
			// Shopproof_Builders places the piece once, and not where the owner placed it. When
			// the widget drew WooCommerce's own template, the piece is already inside it.
			$html = Shopproof_Builders::claim( $slug, $product );
			if ( '' === $html ) {
				continue;
			}
			$content = 'before' === $side ? $html . $content : $content . $html;
		}
		return $content;
	}

	/**
	 * Whether the shop owner put the Shopproof widget for this piece in the Elementor template or
	 * page being drawn.
	 *
	 * @param string $slug Block slug.
	 * @return bool
	 */
	public static function owner_placed( $slug ) {
		if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
			return false;
		}
		$documents = \Elementor\Plugin::$instance->documents;
		if ( ! is_object( $documents ) || ! method_exists( $documents, 'get_current' ) ) {
			return false;
		}
		$document = $documents->get_current();
		if ( ! is_object( $document ) || ! method_exists( $document, 'get_elements_data' ) ) {
			return false;
		}
		$data = $document->get_elements_data();
		return is_array( $data ) && self::has_widget( $data, self::widget_name( $slug ) );
	}

	/**
	 * The Elementor widget name of a block.
	 *
	 * @param string $slug Block slug.
	 * @return string
	 */
	public static function widget_name( $slug ) {
		return 'shopproof-' . $slug;
	}

	/**
	 * Whether Elementor element data holds a widget, at any depth.
	 *
	 * @param array<mixed> $elements Element data.
	 * @param string       $name     Widget name.
	 * @return bool
	 */
	public static function has_widget( array $elements, $name ) {
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['widgetType'] ) && $name === $element['widgetType'] ) {
				return true;
			}
			if ( isset( $element['elements'] ) && is_array( $element['elements'] ) && self::has_widget( $element['elements'], $name ) ) {
				return true;
			}
		}
		return false;
	}
}
