<?php
/**
 * Working alongside other German and EU compliance plugins (Germanized, German Market, EU Order
 * Withdrawal Button), so customers never see two withdrawal buttons or two product safety tabs.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Detects other plugins that show the same things as Shopproof.
 */
class Shopproof_Compat {

	/**
	 * Other active plugins that add their own withdrawal button.
	 *
	 * @return list<string> Plugin names.
	 */
	public static function withdrawal_providers() {
		$found = array();
		// Germanized bundles vendidero's EU Order Withdrawal Button; both expose these functions.
		$page = function_exists( 'eu_owb_get_withdrawal_page_id' ) ? eu_owb_get_withdrawal_page_id() : 0;
		if ( ( is_int( $page ) || is_string( $page ) ) && 0 < (int) $page ) {
			$found[] = class_exists( 'WooCommerce_Germanized' ) ? 'Germanized' : 'EU Order Withdrawal Button';
		}
		if ( class_exists( 'Woocommerce_German_Market' ) ) {
			$found[] = 'German Market';
		}
		/**
		 * Other plugins that show their own withdrawal button.
		 *
		 * @param list<string> $found Plugin names.
		 */
		$filtered = apply_filters( 'shopproof_other_withdrawal_providers', $found );
		return is_array( $filtered ) ? array_values( array_filter( $filtered, 'is_string' ) ) : $found;
	}

	/**
	 * Other active plugins that show product safety (GPSR) details on product pages.
	 *
	 * @return list<string> Plugin names.
	 */
	public static function safety_providers() {
		$found = array();
		if ( class_exists( 'WooCommerce_Germanized' ) ) {
			$found[] = 'Germanized';
		}
		if ( class_exists( 'Woocommerce_German_Market' ) ) {
			$found[] = 'German Market';
		}
		if ( function_exists( 'gpsr_wc_display_fields' ) ) {
			$found[] = 'GPSR for WooCommerce';
		}
		/**
		 * Other plugins that show product safety details.
		 *
		 * @param list<string> $found Plugin names.
		 */
		$filtered = apply_filters( 'shopproof_other_safety_providers', $found );
		return is_array( $filtered ) ? array_values( array_filter( $filtered, 'is_string' ) ) : $found;
	}

	/**
	 * Other active plugins that print VAT, shipping and delivery time notes at the price.
	 *
	 * @return list<string> Plugin names.
	 */
	public static function price_note_providers() {
		$found = array();
		if ( class_exists( 'WooCommerce_Germanized' ) ) {
			$found[] = 'Germanized';
		}
		if ( class_exists( 'Woocommerce_German_Market' ) ) {
			$found[] = 'German Market';
		}
		/**
		 * Other plugins that show price notes.
		 *
		 * @param list<string> $found Plugin names.
		 */
		$filtered = apply_filters( 'shopproof_other_price_note_providers', $found );
		return is_array( $filtered ) ? array_values( array_filter( $filtered, 'is_string' ) ) : $found;
	}

	/**
	 * Other active plugins that set the text of the order button.
	 *
	 * @return list<string> Plugin names.
	 */
	public static function order_button_providers() {
		$found = array();
		if ( class_exists( 'WooCommerce_Germanized' ) ) {
			$found[] = 'Germanized';
		}
		if ( class_exists( 'Woocommerce_German_Market' ) ) {
			$found[] = 'German Market';
		}
		/**
		 * Other plugins that set the order button text.
		 *
		 * @param list<string> $found Plugin names.
		 */
		$filtered = apply_filters( 'shopproof_other_order_button_providers', $found );
		return is_array( $filtered ) ? array_values( array_filter( $filtered, 'is_string' ) ) : $found;
	}

	/**
	 * Other active plugins that show the 30-day lowest price before a reduction.
	 *
	 * @return list<string> Plugin names.
	 */
	public static function prior_price_providers() {
		$found  = array();
		$active = get_option( 'active_plugins', array() );
		$known  = array(
			'omnibus/'          => 'Omnibus',
			'wc-price-history/' => 'WC Price History',
		);
		foreach ( is_array( $active ) ? $active : array() as $file ) {
			foreach ( $known as $dir => $name ) {
				if ( is_string( $file ) && 0 === strpos( $file, $dir ) && ! in_array( $name, $found, true ) ) {
					$found[] = $name;
				}
			}
		}
		/**
		 * Other plugins that show the 30-day lowest price.
		 *
		 * @param list<string> $found Plugin names.
		 */
		$filtered = apply_filters( 'shopproof_other_prior_price_providers', $found );
		return is_array( $filtered ) ? array_values( array_filter( $filtered, 'is_string' ) ) : $found;
	}

	/**
	 * Whether Shopproof adds its withdrawal link automatically (footer, account, emails). Off while
	 * another plugin shows its own button, until the shop chooses Shopproof's. The shortcodes always
	 * work.
	 *
	 * @return bool
	 */
	public static function auto_withdrawal_links() {
		return array() === self::withdrawal_providers() || Shopproof_Settings::all()['prefer_withdrawal'];
	}

	/**
	 * Whether Shopproof adds its Product safety tab. Off while another plugin shows product safety
	 * details, until the shop chooses Shopproof's. The shortcode always works.
	 *
	 * @return bool
	 */
	public static function safety_tab() {
		return array() === self::safety_providers() || Shopproof_Settings::all()['prefer_safety'];
	}

	/**
	 * Whether WooCommerce's block product page is running the classic product summary hooks
	 * right now. It runs them all in one spot, above the short description, so blocks that
	 * belong next to the Add to cart button place themselves at that block instead. Only when
	 * the template really has an Add to cart block: a template with the Classic Template block
	 * runs the hooks in their usual order, and they must still print there.
	 *
	 * @return bool
	 */
	public static function in_block_template() {
		return doing_filter( 'render_block' ) && self::template_has_add_to_cart();
	}

	/**
	 * Whether the block template of this page has one of WooCommerce's Add to cart blocks.
	 *
	 * @return bool
	 */
	public static function template_has_add_to_cart() {
		global $_wp_current_template_content;
		if ( ! is_string( $_wp_current_template_content ) || '' === $_wp_current_template_content ) {
			return false;
		}
		foreach ( self::ADD_TO_CART_BLOCKS as $name ) {
			if ( has_block( $name, $_wp_current_template_content ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The product page's own product, when this block shows it. Add to cart blocks for other
	 * products on the page (related or embedded products) get nothing, and so do Add to cart
	 * blocks outside the template itself, where the classic hooks already placed everything.
	 *
	 * @param mixed $instance The block instance.
	 * @return WC_Product|null
	 */
	public static function block_product( $instance ) {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! self::template_has_add_to_cart() ) {
			return null;
		}
		$queried = get_queried_object_id();
		$context = $instance instanceof WP_Block && isset( $instance->context['postId'] ) ? $instance->context['postId'] : null;
		if ( $queried <= 0 || ( is_numeric( $context ) && (int) $context !== $queried ) ) {
			return null;
		}
		$product = wc_get_product( $queried );
		return $product instanceof WC_Product ? $product : null;
	}

	/**
	 * The Add to cart blocks of WooCommerce's block product page (older and newer name).
	 */
	const ADD_TO_CART_BLOCKS = array( 'woocommerce/add-to-cart-form', 'woocommerce/add-to-cart-with-options' );
}
