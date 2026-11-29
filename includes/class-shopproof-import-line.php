<?php
/**
 * Import charges line (decision 0054, rule EU-NE-04): shops that ship from outside the EU say
 * before the order whether import VAT and customs are included in the price or may be due on
 * delivery (Directive 2011/83/EU, Article 6(1)(e), with Article 8(2) for the order page).
 *
 * The shop chooses one of two lines on the Product pages tab. It shows below the price with the
 * price and delivery notes, in the cart (right above the Proceed to checkout button on the classic
 * cart, above the Cart block) and at the top of the checkout, in the page language. Shoppers
 * whose country is known and outside the EU and EEA see nothing; a shopper whose country is not
 * known yet sees it, because the line is true for every buyer and the duty is to say it before the
 * order. Same wording as the Shopify app. Off by default.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Import charges line.
 */
class Shopproof_Import_Line {

	/**
	 * The two choices besides off.
	 */
	const CHOICES = array( 'checkout', 'delivery' );

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_proceed_to_checkout', array( __CLASS__, 'classic' ), 6 );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'classic' ), 21 );
		add_filter( 'render_block_woocommerce/cart', array( __CLASS__, 'before_block' ) );
		add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'before_block' ) );
	}

	/**
	 * The shop's choice: '', 'checkout' or 'delivery'.
	 *
	 * @return string
	 */
	public static function choice() {
		$price = Shopproof_Notes::all()['price'];
		return in_array( $price['import'], self::CHOICES, true ) ? $price['import'] : '';
	}

	/**
	 * The shopper's country from the cart or account, '' when not known yet. Unlike
	 * Shopproof_Notes::shopper_country() this never counts the store address: for a shop outside
	 * the EU that would hide the line from every new visitor. WooCommerce itself fills a guest's
	 * country with the store country while "Default customer location" is "Shop country/region"
	 * (the default), so that country counts as not known: the shopper may not have chosen it.
	 *
	 * @return string
	 */
	public static function shopper_country() {
		if ( ! function_exists( 'WC' ) || ! WC()->customer instanceof WC_Customer ) {
			return '';
		}
		$country = WC()->customer->get_shipping_country();
		if ( '' === $country ) {
			$country = WC()->customer->get_billing_country();
		}
		$country = strtoupper( (string) $country );
		if ( '' !== $country && 'base' === get_option( 'woocommerce_default_customer_address', 'base' ) && function_exists( 'wc_get_base_location' ) ) {
			$base = wc_get_base_location();
			if ( isset( $base['country'] ) && is_string( $base['country'] ) && strtoupper( $base['country'] ) === $country ) {
				return '';
			}
		}
		return $country;
	}

	/**
	 * The line as plain text, or '' when it is off or the shopper is known to be outside the EU and EEA.
	 *
	 * @return string
	 */
	public static function text() {
		$choice = self::choice();
		if ( '' === $choice ) {
			return '';
		}
		$country = self::shopper_country();
		if ( '' !== $country && ! in_array( $country, Shopproof_Non_EU::EEA, true ) ) {
			return '';
		}
		return Shopproof_Notes::t( 'checkout' === $choice ? 'notices.importCheckout' : 'notices.importDelivery' );
	}

	/**
	 * The cart and checkout line as HTML, or ''.
	 *
	 * @return string
	 */
	public static function html() {
		if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
			return '';
		}
		$text = self::text();
		if ( '' === $text ) {
			return '';
		}
		Shopproof_Notes::enqueue_style();
		return '<p class="shopproof-delivery-line" data-shopproof-import>' . esc_html( $text ) . '</p>';
	}

	/**
	 * Classic cart and checkout.
	 *
	 * @return void
	 */
	public static function classic() {
		echo self::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in html().
	}

	/**
	 * Cart and Checkout blocks: the line right above the block, so at the top of the cart and of the
	 * checkout. Inside the block the block's own script would replace it.
	 *
	 * @param mixed $content Block HTML.
	 * @return mixed
	 */
	public static function before_block( $content ) {
		if ( ! is_string( $content ) || '' === $content ) {
			return $content;
		}
		return self::html() . $content;
	}
}
