<?php
/**
 * Order button wording (Directive 2011/83/EU, Article 8(2), and the national rules such as
 * § 312j(3) BGB): the button that places the order must say that the order costs money. The law
 * names example words per language, for example "Zahlungspflichtig bestellen". WooCommerce's own
 * text is "Place order", and payment methods such as PayPal can change it to their own words.
 *
 * When the shop turns the setting on, the button shows the words the law names in the page
 * language, on the classic checkout (every payment method) and on the block checkout (through
 * WooCommerce's placeOrderButtonLabel checkout filter). Pages in a language without such words keep
 * WooCommerce's text. While Germanized or German Market is active, they set the button and
 * Shopproof leaves it alone. The Overview reads what the button says now.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Order button wording.
 */
class Shopproof_Order_Button {

	const SCRIPT = 'shopproof-order-button';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_order_button_text', array( __CLASS__, 'classic_text' ), 20 );
		add_filter( 'woocommerce_available_payment_gateways', array( __CLASS__, 'gateway_texts' ), 20 );
		add_action( 'woocommerce_blocks_checkout_enqueue_data', array( __CLASS__, 'block_script' ) );
	}

	/**
	 * Loaded words.
	 *
	 * @var array<string,string>|null
	 */
	private static $words = null;

	/**
	 * The words the law names, by language (assets/notes/order-button.json, built from the
	 * reviewed labels in packages/rules).
	 *
	 * @return array<string,string>
	 */
	public static function words() {
		if ( null === self::$words ) {
			self::$words = array();
			$decoded     = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/order-button.json', array( 'associative' => true ) );
			$languages   = is_array( $decoded ) && isset( $decoded['languages'] ) && is_array( $decoded['languages'] ) ? $decoded['languages'] : array();
			foreach ( $languages as $lang => $entry ) {
				if ( is_string( $lang ) && is_array( $entry ) && isset( $entry['label'] ) && is_string( $entry['label'] ) && '' !== $entry['label'] ) {
					self::$words[ $lang ] = $entry['label'];
				}
			}
		}
		return self::$words;
	}

	/**
	 * The words for a language, or '' when the law's words are not known in it.
	 *
	 * @param string $lang Language code, or '' for the page language.
	 * @return string
	 */
	public static function label( $lang = '' ) {
		$lang  = '' !== $lang ? $lang : strtolower( substr( determine_locale(), 0, 2 ) );
		$words = self::words();
		return isset( $words[ $lang ] ) ? $words[ $lang ] : '';
	}

	/**
	 * Whether another plugin sets the order button (Germanized, German Market).
	 *
	 * @return list<string> Plugin names.
	 */
	public static function providers() {
		return Shopproof_Compat::order_button_providers();
	}

	/**
	 * Whether Shopproof sets the button on this request.
	 *
	 * @return bool
	 */
	public static function active() {
		return Shopproof_Notes::all()['checkout']['order_button'] && array() === self::providers();
	}

	/**
	 * The classic checkout's button text.
	 *
	 * @param mixed $text WooCommerce's text.
	 * @return mixed
	 */
	public static function classic_text( $text ) {
		if ( ! self::active() ) {
			return $text;
		}
		$label = self::label();
		return '' !== $label ? $label : $text;
	}

	/**
	 * Payment methods with their own button text (for example "Proceed to PayPal") get the same
	 * words, because the classic checkout swaps the button text when the shopper picks one.
	 *
	 * @param mixed $gateways Available payment methods.
	 * @return mixed
	 */
	public static function gateway_texts( $gateways ) {
		if ( ! is_array( $gateways ) || is_admin() || ! self::active() ) {
			return $gateways;
		}
		$label = self::label();
		if ( '' === $label ) {
			return $gateways;
		}
		foreach ( $gateways as $gateway ) {
			if ( $gateway instanceof WC_Payment_Gateway && is_string( $gateway->order_button_text ) && '' !== $gateway->order_button_text ) {
				$gateway->order_button_text = $label;
			}
		}
		return $gateways;
	}

	/**
	 * The block checkout's button text, through WooCommerce's placeOrderButtonLabel filter.
	 *
	 * @return void
	 */
	public static function block_script() {
		if ( ! self::active() ) {
			return;
		}
		$label = self::label();
		if ( '' === $label || ! wp_script_is( 'wc-blocks-checkout', 'registered' ) ) {
			return;
		}
		wp_register_script( self::SCRIPT, false, array( 'wc-blocks-checkout' ), SHOPPROOF_VERSION, true );
		wp_add_inline_script( self::SCRIPT, self::script( $label ) );
		wp_enqueue_script( self::SCRIPT );
	}

	/**
	 * The inline script for the block checkout. Does nothing on WooCommerce versions without
	 * checkout filters.
	 *
	 * @param string $label Button text.
	 * @return string
	 */
	public static function script( $label ) {
		return '(function(){var c=window.wc&&window.wc.blocksCheckout;var r=c&&(c.registerCheckoutFilters||c.__experimentalRegisterCheckoutFilters);if(typeof r!=="function"){return;}var l=' . wp_json_encode( $label ) . ';r("shopproof",{placeOrderButtonLabel:function(){return l;}});})();';
	}

	/**
	 * What the order button says now in the shop language, for the Overview and the setup step:
	 * the classic text and, when the checkout page has the Checkout block, its own label ('' for
	 * WooCommerce's standard text, which this check cannot read in the shop language).
	 *
	 * @return array{lang:string,law:string,classic:string,block:bool,block_label:string}
	 */
	public static function current() {
		$lang     = Shopproof_Notes::shop_language();
		$switched = function_exists( 'switch_to_locale' ) && switch_to_locale( get_locale() );
		// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own button text, in its translation.
		$text = apply_filters( 'woocommerce_order_button_text', __( 'Place order', 'woocommerce' ) );
		if ( $switched ) {
			restore_previous_locale();
		}
		$page  = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'checkout' ) : 0;
		$post  = $page > 0 ? get_post( $page ) : null;
		$block = $post instanceof WP_Post && has_block( 'woocommerce/checkout', $post );
		return array(
			'lang'        => $lang,
			'law'         => self::label( $lang ),
			'classic'     => is_string( $text ) ? trim( wp_strip_all_tags( $text ) ) : '',
			'block'       => $block,
			'block_label' => $block && $post instanceof WP_Post ? self::block_label( parse_blocks( $post->post_content ) ) : '',
		);
	}

	/**
	 * The label saved on the Checkout block's actions block, or ''.
	 *
	 * @param array<mixed> $blocks Parsed blocks.
	 * @return string
	 */
	public static function block_label( array $blocks ) {
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			if ( isset( $block['blockName'] ) && 'woocommerce/checkout-actions-block' === $block['blockName'] ) {
				$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
				$label = isset( $attrs['placeOrderButtonLabel'] ) && is_string( $attrs['placeOrderButtonLabel'] ) ? trim( $attrs['placeOrderButtonLabel'] ) : '';
				if ( '' !== $label ) {
					return $label;
				}
			}
			if ( isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$inner = self::block_label( $block['innerBlocks'] );
				if ( '' !== $inner ) {
					return $inner;
				}
			}
		}
		return '';
	}

	/**
	 * Whether a button text is the law's words (case and spaces ignored).
	 *
	 * @param string $text Button text.
	 * @param string $law  The law's words.
	 * @return bool
	 */
	public static function matches( $text, $law ) {
		$norm = static function ( string $s ): string {
			return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) preg_replace( '/\s+/u', ' ', trim( $s ) ) ) : strtolower( (string) preg_replace( '/\s+/', ' ', trim( $s ) ) );
		};
		return '' !== $law && $norm( $text ) === $norm( $law );
	}

	/**
	 * The state of the order button for the Overview: info (another plugin sets it), good, warn.
	 *
	 * @return array{state:string,text:string,unchecked?:bool}
	 */
	public static function status() {
		$other = self::providers();
		if ( array() !== $other ) {
			return array(
				'state' => 'info',
				/* translators: %s: plugin names, for example "Germanized" */
				'text'  => sprintf( __( 'Set by %s. Shopproof leaves the order button alone.', 'shopproof' ), implode( ', ', $other ) ),
			);
		}
		$now = self::current();
		if ( '' === $now['law'] ) {
			return array(
				'state'     => 'warn',
				'text'      => __( 'Not checked: Shopproof has no wording for your shop language. Check that the order button says the order costs money.', 'shopproof' ),
				'unchecked' => true,
			);
		}
		if ( Shopproof_Notes::all()['checkout']['order_button'] ) {
			return array(
				'state' => 'good',
				/* translators: %s: button words, for example "Zahlungspflichtig bestellen" */
				'text'  => sprintf( __( 'The order button says "%s".', 'shopproof' ), $now['law'] ),
			);
		}
		$shown = $now['block'] ? $now['block_label'] : $now['classic'];
		if ( '' !== $shown && self::matches( $shown, $now['law'] ) ) {
			return array(
				'state' => 'good',
				/* translators: %s: button words */
				'text'  => sprintf( __( 'The order button says "%s".', 'shopproof' ), $shown ),
			);
		}
		if ( '' === $shown ) {
			return array(
				'state' => 'warn',
				/* translators: %s: button words the law names */
				'text'  => sprintf( __( 'Your Checkout block uses WooCommerce\'s standard button text ("Place order" in English). The law names "%s". Turn on the order button wording.', 'shopproof' ), $now['law'] ),
			);
		}
		return array(
			'state' => 'warn',
			/* translators: 1: what the button says now, 2: button words the law names */
			'text'  => sprintf( __( 'The order button says "%1$s". The law names "%2$s". Other words are only safe if they are as clear.', 'shopproof' ), $shown, $now['law'] ),
		);
	}
}
