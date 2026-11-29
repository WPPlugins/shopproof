<?php
/**
 * Delivery and payment line (Directive 2011/83/EU, Article 8(3), and the national rules such as
 * § 312j(1) BGB): shop websites say at the latest at the start of the ordering process whether
 * there are delivery restrictions and which payment methods they take.
 *
 * When the shop turns it on, one short line in the page language says where the shop delivers
 * (its shipping countries, how many when there are more than 12, or worldwide when it ships to
 * every country), the shop's own words on
 * restrictions, and the titles of its active payment methods. It shows on the cart page right
 * above the Proceed to checkout button and at the top of the checkout. On the Cart and Checkout
 * blocks it sits right above the block. Same wording as the Shopify app's cart notes. Off by
 * default.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Delivery and payment line.
 */
class Shopproof_Delivery_Line {

	/**
	 * More countries than this read as a count.
	 */
	const MAX_LISTED = 12;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_proceed_to_checkout', array( __CLASS__, 'classic' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'classic' ), 20 );
		add_filter( 'render_block_woocommerce/cart', array( __CLASS__, 'before_block' ), 11 );
		add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'before_block' ), 11 );
	}

	/**
	 * Whether the shop turned the line on.
	 *
	 * @return bool
	 */
	public static function on() {
		return ! empty( Shopproof_Notes::all()['checkout']['delivery_line'] );
	}

	/**
	 * Names of the countries the shop ships to, or an empty list when shipping is off.
	 *
	 * @return list<string>
	 */
	public static function countries() {
		// Shipping switched off (Settings, General): older WooCommerce versions still return countries.
		if ( ! function_exists( 'WC' ) || ! WC()->countries instanceof WC_Countries || 'disabled' === get_option( 'woocommerce_ship_to_countries' ) ) {
			return array();
		}
		$names = array();
		foreach ( (array) WC()->countries->get_shipping_countries() as $name ) {
			if ( is_string( $name ) && '' !== $name ) {
				$names[] = html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES, 'UTF-8' );
			}
		}
		return $names;
	}

	/**
	 * Whether the shop ships to every country WooCommerce knows.
	 *
	 * @param array<int,string> $countries The shipping country names.
	 * @return bool
	 */
	public static function everywhere( array $countries ) {
		if ( ! function_exists( 'WC' ) || ! WC()->countries instanceof WC_Countries ) {
			return false;
		}
		$all = (array) WC()->countries->get_countries();
		return array() !== $all && count( $countries ) >= count( $all );
	}

	/**
	 * Titles of the payment methods the shop has switched on.
	 *
	 * @return list<string>
	 */
	public static function payments() {
		if ( ! function_exists( 'WC' ) ) {
			return array();
		}
		$titles = array();
		foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
			if ( ! $gateway instanceof WC_Payment_Gateway || 'yes' !== $gateway->enabled ) {
				continue;
			}
			$title = trim( html_entity_decode( wp_strip_all_tags( (string) $gateway->get_title() ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $title && ! in_array( $title, $titles, true ) ) {
				$titles[] = $title;
			}
		}
		return $titles;
	}

	/**
	 * The line as plain text, or '' when it is off or has nothing to say.
	 *
	 * @return string
	 */
	public static function text() {
		if ( ! self::on() ) {
			return '';
		}
		$parts     = array();
		$countries = self::countries();
		if ( count( $countries ) > self::MAX_LISTED && self::everywhere( $countries ) ) {
			// "We deliver to 250 countries" leaves a shopper guessing about their own country.
			$parts[] = Shopproof_Notes::t( 'notices.deliverWorld' );
		} elseif ( count( $countries ) > self::MAX_LISTED ) {
			$parts[] = Shopproof_Notes::t( 'notices.deliverCount', array( 'count' => (string) count( $countries ) ) );
		} elseif ( array() !== $countries ) {
			$parts[] = Shopproof_Notes::t( 'notices.deliverTo' ) . ' ' . implode( ', ', $countries ) . '.';
		}
		$note = Shopproof_Notes::all()['checkout']['delivery_note'];
		if ( '' !== $note ) {
			$parts[] = $note;
		}
		$payments = self::payments();
		if ( array() !== $payments ) {
			$parts[] = Shopproof_Notes::t( 'notices.payWith' ) . ' ' . implode( ', ', $payments ) . '.';
		}
		return implode( ' ', $parts );
	}

	/**
	 * The line as HTML, or ''.
	 *
	 * @return string
	 */
	public static function html() {
		// After the order is placed the line has nothing left to tell (block checkout renders the
		// thank-you page from the checkout page).
		if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
			return '';
		}
		$text = self::text();
		if ( '' === $text ) {
			return '';
		}
		Shopproof_Notes::enqueue_style();
		return '<p class="shopproof-delivery-line">' . esc_html( $text ) . '</p>';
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
	 * checkout. Inside the block the block's own script would replace it. Priority 11, after the
	 * import charges line (10), so this line ends up first, as on the classic pages.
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

	/**
	 * What the Overview says.
	 *
	 * @return array{state:string,text:string}
	 */
	public static function status() {
		if ( ! self::on() ) {
			return array(
				'state' => 'info',
				'text'  => __( 'Off. Shoppers must see where you deliver and how they can pay before they start to order. Turn on the line, or leave it off if your cart already says this.', 'shopproof' ),
			);
		}
		if ( '' === self::text() ) {
			return array(
				'state' => 'warn',
				'text'  => __( 'On, but there is nothing to show: no shipping countries and no payment methods are set up.', 'shopproof' ),
			);
		}
		return array(
			'state' => 'good',
			'text'  => __( 'Your cart and checkout say where you deliver and how shoppers can pay.', 'shopproof' ),
		);
	}
}
