<?php
/**
 * Notes right below the price on the product page, as German shops show them (PAngV § 3 and
 * § 6, as Germanized does): "Incl. VAT, plus shipping" (with a link to the shipping costs page),
 * or the small business notice; the delivery time; the margin scheme notice and the known defects
 * of used goods. Same settings, wording and order as the Shopify app's Price and delivery notes
 * block.
 *
 * The VAT and shipping line is off until the shop switches it on, so an update never changes a
 * live shop. Delivery times, defects and the margin scheme show once the shop fills them in.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Price and delivery notes.
 */
class Shopproof_Price_Notes {

	const META_DELIVERY = '_shopproof_delivery_time';
	const META_MARGIN   = '_shopproof_margin_scheme';
	const META_DEFECTS  = '_shopproof_defects';

	/**
	 * Words for tax in the shop's own price suffix: then Shopproof leaves out its VAT words, as the
	 * Shopify block does next to a theme's tax line.
	 */
	const TAX_WORDS = '/\b(tax|taxes|vat|mwst|ust|steuer\w*|tva|taxe\w*|iva|imposte|btw|belasting\w*)\b/iu';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'summary_notes' ), 11 );
		add_filter( 'render_block_woocommerce/product-price', array( __CLASS__, 'after_price_block' ), 10, 3 );
		add_shortcode( 'shopproof_price_notes', array( __CLASS__, 'shortcode' ) );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'general_fields' ) );
		add_action( 'woocommerce_product_options_shipping', array( __CLASS__, 'shipping_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
	}

	/**
	 * Whether Shopproof prints its notes on product pages: not while another plugin shows its
	 * own price notes, until the shop chooses Shopproof's.
	 *
	 * @return bool
	 */
	public static function active() {
		return array() === Shopproof_Compat::price_note_providers() || Shopproof_Settings::all()['prefer_price_notes'];
	}

	/**
	 * Whether the shop's own WooCommerce price suffix already mentions tax.
	 *
	 * @return bool
	 */
	public static function suffix_has_tax() {
		$suffix = Shopproof_Settings::text_option( 'woocommerce_price_display_suffix' );
		return '' !== $suffix && wc_tax_enabled() && 1 === preg_match( self::TAX_WORDS, $suffix );
	}

	/**
	 * Which parts of the VAT and shipping line show on product pages (without a product's own
	 * margin scheme): a VAT part counts when Shopproof prints it or the shop's WooCommerce price
	 * suffix already mentions tax.
	 *
	 * @return array{vat:bool,shipping:bool}
	 */
	public static function line_parts() {
		$settings = Shopproof_Notes::all()['price'];
		if ( ! $settings['on'] ) {
			return array(
				'vat'      => false,
				'shipping' => false,
			);
		}
		return array(
			'vat'      => 'small' === $settings['tax'] || 'incl' === $settings['tax'],
			'shipping' => 'none' !== $settings['shipping'],
		);
	}

	/**
	 * The delivery time for a product: its own, else the shop's for the shopper's country, else
	 * the shop's default.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function delivery_time( $product ) {
		$own = Shopproof_Notes::meta( $product, self::META_DELIVERY );
		if ( '' === $own && $product->get_parent_id() > 0 ) {
			$own = Shopproof_Notes::meta( Shopproof_Notes::parent( $product ), self::META_DELIVERY );
		}
		if ( '' !== $own ) {
			return $own;
		}
		$times   = Shopproof_Notes::all()['price']['delivery'];
		$country = Shopproof_Notes::shopper_country();
		if ( isset( $times[ $country ] ) ) {
			return $times[ $country ];
		}
		return isset( $times['default'] ) ? $times['default'] : '';
	}

	/**
	 * The notes for a product, or '' when there is nothing to say.
	 *
	 * @param WC_Product $product Product.
	 * @return string HTML.
	 */
	public static function render( $product ) {
		$settings = Shopproof_Notes::all()['price'];
		$parent   = Shopproof_Notes::parent( $product );
		$lines    = array();
		if ( $settings['on'] ) {
			$parts = array();
			if ( 'small' === $settings['tax'] ) {
				$parts[] = esc_html( '' !== $settings['small_text'] ? $settings['small_text'] : Shopproof_Notes::t( 'notices.smallBusiness' ) );
			} elseif ( 'incl' === $settings['tax'] ) {
				if ( 'yes' === Shopproof_Notes::meta( $parent, self::META_MARGIN ) ) {
					$parts[] = esc_html( Shopproof_Notes::t( 'notices.marginScheme' ) );
				} elseif ( ! self::suffix_has_tax() ) {
					$parts[] = esc_html( Shopproof_Notes::t( 'notices.inclVat' ) );
				}
			}
			if ( 'free' === $settings['shipping'] ) {
				$parts[] = esc_html( Shopproof_Notes::t( 'notices.freeShipping' ) );
			} elseif ( 'plus' === $settings['shipping'] ) {
				$page    = $settings['shipping_page'] > 0 && 'publish' === get_post_status( $settings['shipping_page'] ) ? get_permalink( $settings['shipping_page'] ) : '';
				$words   = esc_html( Shopproof_Notes::t( 'notices.plusShipping' ) );
				$parts[] = is_string( $page ) && '' !== $page ? '<a href="' . esc_url( $page ) . '">' . $words . '</a>' : $words;
			}
			if ( array() !== $parts ) {
				$lines[] = implode( ', ', $parts );
			}
		}//end if
		$days = self::delivery_time( $product );
		if ( '' !== $days ) {
			$lines[] = esc_html( Shopproof_Notes::t( 'notices.deliveryTime', array( 'time' => $days ) ) );
		}
		$import = Shopproof_Import_Line::text();
		if ( '' !== $import ) {
			$lines[] = esc_html( $import );
		}
		$defects = Shopproof_Notes::meta( $parent, self::META_DEFECTS );
		if ( '' !== $defects ) {
			$lines[] = '<strong>' . esc_html( Shopproof_Notes::t( 'notices.defects' ) ) . '</strong> ' . nl2br( esc_html( $defects ) );
		}
		if ( array() === $lines ) {
			return '';
		}
		Shopproof_Notes::enqueue_style();
		return '<div class="shopproof shopproof-notes"><p class="shopproof-note">' . implode( '</p><p class="shopproof-note">', $lines ) . '</p></div>';
	}

	/**
	 * Classic product pages: right below the price (WooCommerce prints the price at 10).
	 *
	 * @return void
	 */
	public static function summary_notes() {
		global $product;
		if ( ! $product instanceof WC_Product || ! self::active() || Shopproof_Compat::in_block_template() || Shopproof_Blocks::placed( 'price-notes' ) ) {
			return;
		}
		echo self::render( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() escapes every value.
	}

	/**
	 * Block product pages: right below the product's own Price block.
	 *
	 * @param mixed $content  Rendered block.
	 * @param mixed $block    Parsed block.
	 * @param mixed $instance Block instance.
	 * @return mixed
	 */
	public static function after_price_block( $content, $block = null, $instance = null ) {
		unset( $block );
		$product = Shopproof_Compat::block_product( $instance );
		if ( ! is_string( $content ) || null === $product || ! self::active() || Shopproof_Blocks::placed( 'price-notes' ) ) {
			return $content;
		}
		return $content . self::render( $product );
	}

	/**
	 * [shopproof_price_notes id="123"]: the notes for a product, by default the current one.
	 *
	 * @param array<string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'id' => '' ), is_array( $atts ) ? $atts : array(), 'shopproof_price_notes' );
		$id      = is_string( $atts['id'] ) ? $atts['id'] : '';
		$product = '' !== $id ? wc_get_product( absint( $id ) ) : ( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null );
		return $product instanceof WC_Product ? self::render( $product ) : '';
	}

	/**
	 * Margin scheme and known defects in the General panel, for used goods.
	 *
	 * @return void
	 */
	public static function general_fields() {
		global $product_object;
		$product = $product_object instanceof WC_Product ? $product_object : null;
		echo '<div class="options_group shopproof-used-goods">';
		woocommerce_wp_checkbox(
			array(
				'id'          => 'shopproof_margin_scheme',
				'label'       => __( 'Margin scheme', 'shopproof' ),
				'value'       => null !== $product && 'yes' === Shopproof_Notes::meta( $product, self::META_MARGIN ) ? 'yes' : 'no',
				'description' => __( 'Sold under the margin scheme for second-hand goods: the note below the price says VAT is included but not shown separately.', 'shopproof' ),
			)
		);
		woocommerce_wp_textarea_input(
			array(
				'id'          => 'shopproof_defects',
				'label'       => __( 'Known defects', 'shopproof' ),
				'value'       => null !== $product ? Shopproof_Notes::meta( $product, self::META_DEFECTS ) : '',
				'description' => __( 'For used or B-stock goods: the defects the customer agrees to. Shown below the price.', 'shopproof' ),
				'desc_tip'    => true,
				'rows'        => 2,
			)
		);
		echo '</div>';
	}

	/**
	 * The delivery time in the Shipping panel.
	 *
	 * @return void
	 */
	public static function shipping_fields() {
		global $product_object;
		woocommerce_wp_text_input(
			array(
				'id'          => 'shopproof_delivery_time',
				'label'       => __( 'Delivery time', 'shopproof' ),
				'value'       => $product_object instanceof WC_Product ? Shopproof_Notes::meta( $product_object, self::META_DELIVERY ) : '',
				'placeholder' => __( 'For example: 2 to 4 working days', 'shopproof' ),
				'description' => __( 'Shown below the price. Leave empty to use the default from the Shopproof page, under Product pages.', 'shopproof' ),
				'desc_tip'    => true,
			)
		);
	}

	/**
	 * Save the fields. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the nonce.
		if ( ! isset( $_POST['shopproof_delivery_time'] ) && ! isset( $_POST['shopproof_defects'] ) ) {
			return;
			// Not the product editor form.
		}
		Shopproof_Notes::save_meta( $product, 'shopproof_delivery_time', self::META_DELIVERY, 100 );
		Shopproof_Notes::save_meta( $product, 'shopproof_defects', self::META_DEFECTS, 1000, true );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the nonce.
		if ( ! empty( $_POST['shopproof_margin_scheme'] ) ) {
			$product->update_meta_data( self::META_MARGIN, 'yes' );
		} else {
			$product->delete_meta_data( self::META_MARGIN );
		}
	}
}
