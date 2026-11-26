<?php
/**
 * WPBakery Page Builder: every Shopproof block is also a WPBakery element, in a Shopproof tab of
 * the Add element window, with the block's title, description and options. WPBakery elements are
 * shortcodes, so each element is the block's own shortcode and shows exactly what the block shows.
 *
 * WPBakery loads each element's settings only when its editor needs them (lean map), after the
 * block titles are registered and translated.
 *
 * Nothing here runs unless WPBakery is active.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * WPBakery elements.
 */
class Shopproof_WPBakery {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'vc_before_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register one element per block.
	 *
	 * @return void
	 */
	public static function register() {
		foreach ( array_keys( Shopproof_Blocks::blocks() ) as $slug ) {
			$tag = Shopproof_Blocks::blocks()[ $slug ]['tag'];
			if ( function_exists( 'vc_lean_map' ) ) {
				vc_lean_map(
					$tag,
					static function () use ( $slug ) {
						return self::element( $slug );
					}
				);
			} elseif ( function_exists( 'vc_map' ) ) {
				vc_map( self::element( $slug ) );
			}
		}
	}

	/**
	 * The element settings of a block, as vc_map() takes them.
	 *
	 * @param string $slug Block slug.
	 * @return array<string,mixed>
	 */
	public static function element( $slug ) {
		$blocks = Shopproof_Blocks::blocks();
		$meta   = Shopproof_Elementor::meta( $slug );
		$params = self::params( $slug );
		return array(
			'name'                    => $meta['title'],
			'base'                    => isset( $blocks[ $slug ] ) ? $blocks[ $slug ]['tag'] : '',
			'description'             => $meta['description'],
			'category'                => __( 'Shopproof: EU shop rules', 'shopproof' ),
			'icon'                    => 'dashicons dashicons-' . self::icon( $slug ),
			'show_settings_on_create' => array() !== $params,
			'params'                  => $params,
		);
	}

	/**
	 * The element's options: the same as the block's, under the shortcode's own attribute names.
	 *
	 * @param string $slug Block slug.
	 * @return list<array<string,mixed>>
	 */
	public static function params( $slug ) {
		if ( 'product-safety' === $slug ) {
			return array(
				self::dropdown(
					'layout',
					__( 'Layout', 'shopproof' ),
					array(
						'full'    => __( 'With heading', 'shopproof' ),
						'compact' => __( 'One line that opens', 'shopproof' ),
					),
					'full'
				),
			);
		}
		if ( 'durability-label' === $slug ) {
			return array(
				self::dropdown(
					'display',
					__( 'Label', 'shopproof' ),
					array(
						''       => __( 'As set for the product', 'shopproof' ),
						'nested' => __( 'Small strip that opens', 'shopproof' ),
						'full'   => __( 'Full label', 'shopproof' ),
					),
					''
				),
			);
		}
		return array();
	}

	/**
	 * A WPBakery dropdown: WPBakery lists the options as label => value.
	 *
	 * @param string               $name    Shortcode attribute.
	 * @param string               $heading Label.
	 * @param array<string,string> $options Value => label.
	 * @param string               $fallback Default value.
	 * @return array<string,mixed>
	 */
	private static function dropdown( $name, $heading, array $options, $fallback ) {
		return array(
			'type'        => 'dropdown',
			'heading'     => $heading,
			'param_name'  => $name,
			'value'       => array_flip( $options ),
			'std'         => $fallback,
			'save_always' => true,
		);
	}

	/**
	 * The block's dashicon.
	 *
	 * @param string $slug Block slug.
	 * @return string
	 */
	public static function icon( $slug ) {
		$type = WP_Block_Type_Registry::get_instance()->get_registered( Shopproof_Blocks::BLOCK_NAMESPACE . '/' . $slug );
		$icon = $type instanceof WP_Block_Type && is_string( $type->icon ) ? $type->icon : '';
		return '' !== $icon && 1 === preg_match( '/^[a-z0-9-]+$/', $icon ) ? $icon : 'shield';
	}
}
