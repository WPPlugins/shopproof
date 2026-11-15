<?php
/**
 * Digital content consent at checkout (Directive 2011/83/EU, Article 16(m)). When the shop turns
 * it on and the cart holds a downloadable product, shoppers tick two boxes before they order:
 * that the shop may start supplying the download before the withdrawal period ends, and that they
 * then lose their right of withdrawal. Both are saved on the order with the time, next to the
 * other checkout boxes, and repeated in the customer's order emails, as Article 8(7) asks.
 *
 * Classic checkout: the boxes follow the cart. Block checkout (WooCommerce 9.9 and later): two
 * additional checkout fields that are only shown and required when the cart holds a downloadable
 * product, through WooCommerce's conditional field rules.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Digital content consent.
 */
class Shopproof_Digital_Consent {

	const BOXES     = array( 'digital_consent', 'digital_ack' );
	const TEXT_KEYS = array(
		'digital_consent' => 'consent',
		'digital_ack'     => 'ack',
	);
	const IDS_CACHE = 'shopproof_digital_ids';
	const MAX_IDS   = 2000;
	const BLOCK_WC  = '9.9';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_checkout_after_terms_and_conditions', array( __CLASS__, 'checkboxes' ), 20 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_checks' ), 20, 2 );
		add_action( 'woocommerce_init', array( __CLASS__, 'register_block_fields' ), 20 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'save_block_checks' ), 20 );
		add_action( 'woocommerce_email_order_meta', array( __CLASS__, 'email_confirmation' ), 20, 4 );
		foreach ( array( 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_update_product_variation', 'woocommerce_new_product_variation', 'woocommerce_delete_product', 'woocommerce_trash_product' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'forget_ids' ) );
		}
	}

	/**
	 * Loaded texts.
	 *
	 * @var array<string,array<string,string>>|null
	 */
	private static $texts = null;

	/**
	 * The shopper texts by language (assets/notes/digital-consent.json).
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function texts() {
		if ( null === self::$texts ) {
			self::$texts = array();
			$decoded     = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/digital-consent.json', array( 'associative' => true ) );
			foreach ( is_array( $decoded ) ? $decoded : array() as $lang => $table ) {
				if ( ! is_string( $lang ) || ! is_array( $table ) ) {
					continue;
				}
				foreach ( $table as $key => $text ) {
					if ( is_string( $key ) && is_string( $text ) ) {
						self::$texts[ $lang ][ $key ] = $text;
					}
				}
			}
		}
		return self::$texts;
	}

	/**
	 * One text (consent, ack or confirm) in the page language, else the shop country's
	 * language, else English.
	 *
	 * @param string $key  Text key.
	 * @param string $lang Language code, or '' for automatic.
	 * @return string
	 */
	public static function t( $key, $lang = '' ) {
		$texts = self::texts();
		$tries = array( $lang, strtolower( substr( determine_locale(), 0, 2 ) ), (string) array_search( Shopproof_Settings::all()['country'], Shopproof_Settings::LANGUAGE_COUNTRY, true ), 'en' );
		foreach ( $tries as $try ) {
			if ( '' !== $try && isset( $texts[ $try ][ $key ] ) ) {
				return $texts[ $try ][ $key ];
			}
		}
		return '';
	}

	/**
	 * Whether the shop turned the consent on.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return Shopproof_Notes::all()['checkout']['digital'];
	}

	/**
	 * Whether a cart holds a downloadable product.
	 *
	 * @param mixed $cart Cart.
	 * @return bool
	 */
	public static function cart_has_digital( $cart ) {
		if ( ! $cart instanceof WC_Cart ) {
			return false;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( is_array( $item ) && isset( $item['data'] ) && $item['data'] instanceof WC_Product && $item['data']->is_downloadable() ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The two boxes: key => plain text in the page language.
	 *
	 * @return array<string,string>
	 */
	public static function boxes() {
		$out = array();
		foreach ( self::TEXT_KEYS as $key => $text ) {
			$out[ $key ] = self::t( $text );
		}
		return $out;
	}

	/**
	 * Whether the boxes apply to the current classic checkout.
	 *
	 * @return bool
	 */
	private static function applies() {
		return self::enabled() && function_exists( 'WC' ) && self::cart_has_digital( WC()->cart );
	}

	/**
	 * Classic checkout: the two boxes below the other checkout boxes.
	 *
	 * @return void
	 */
	public static function checkboxes() {
		if ( ! self::applies() ) {
			return;
		}
		Shopproof_Notes::enqueue_style();
		echo '<div class="shopproof shopproof-checks shopproof-digital-consent">';
		foreach ( self::boxes() as $key => $label ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- keeps the tick after a failed checkout; WooCommerce checks the nonce on submit.
			$ticked = ! empty( $_POST[ 'shopproof_check_' . $key ] );
			echo '<p class="form-row validate-required shopproof-check"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="' . esc_attr( 'shopproof_check_' . $key ) . '" value="1" ' . checked( $ticked, true, false ) . ' /> <span>' . esc_html( $label ) . '</span>&nbsp;<abbr class="required" title="' . esc_attr__( 'required', 'shopproof' ) . '">*</abbr></label></p>';
		}
		echo '</div>';
	}

	/**
	 * Classic checkout: stop the order while a box is not ticked.
	 *
	 * @param mixed $data   Posted checkout data.
	 * @param mixed $errors Errors.
	 * @return void
	 */
	public static function validate( $data, $errors = null ) {
		unset( $data );
		if ( ! $errors instanceof WP_Error || ! self::applies() ) {
			return;
		}
		foreach ( self::BOXES as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the checkout nonce.
			if ( empty( $_POST[ 'shopproof_check_' . $key ] ) ) {
				$errors->add( 'shopproof_check_' . $key, Shopproof_Notes::t( 'notices.checkError' ) );
			}
		}
	}

	/**
	 * Add ticked boxes to the order's record of checkout boxes.
	 *
	 * @param WC_Order             $order Order.
	 * @param array<string,string> $ticked key => text of the ticked boxes.
	 * @return void
	 */
	private static function record( $order, array $ticked ) {
		if ( array() === $ticked ) {
			return;
		}
		$checks = $order->get_meta( Shopproof_Checkout_Notes::META_CHECKS, true );
		$checks = is_array( $checks ) ? $checks : array();
		foreach ( $ticked as $key => $text ) {
			$checks[] = array(
				'key'  => $key,
				'text' => $text,
				'time' => gmdate( 'c' ),
			);
		}
		$order->update_meta_data( Shopproof_Checkout_Notes::META_CHECKS, $checks );
	}

	/**
	 * Classic checkout: save the ticked boxes with their words and the time.
	 *
	 * @param mixed $order Order.
	 * @param mixed $data  Posted checkout data.
	 * @return void
	 */
	public static function save_checks( $order, $data = null ) {
		unset( $data );
		if ( ! $order instanceof WC_Order || ! self::applies() ) {
			return;
		}
		$ticked = array();
		foreach ( self::boxes() as $key => $text ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the checkout nonce.
			if ( ! empty( $_POST[ 'shopproof_check_' . $key ] ) ) {
				$ticked[ $key ] = $text;
			}
		}
		self::record( $order, $ticked );
	}

	/**
	 * IDs of downloadable products and variations, for the block checkout's field rules. Cached
	 * until a product changes; capped so the checkout page stays small.
	 *
	 * @return list<int>
	 */
	public static function digital_ids() {
		$cached = get_transient( self::IDS_CACHE );
		if ( is_array( $cached ) ) {
			$ids = array();
			foreach ( $cached as $id ) {
				if ( is_numeric( $id ) ) {
					$ids[] = (int) $id;
				}
			}
			return $ids;
		}
		$ids = array();
		if ( function_exists( 'wc_get_products' ) ) {
			$found = wc_get_products(
				array(
					'downloadable' => true,
					'status'       => 'publish',
					'type'         => array_merge( array_keys( wc_get_product_types() ), array( 'variation' ) ),
					'limit'        => self::MAX_IDS,
					'return'       => 'ids',
				)
			);
			foreach ( is_array( $found ) ? $found : array() as $id ) {
				$ids[] = (int) ( is_numeric( $id ) ? $id : 0 );
			}
		}
		$ids = array_values( array_filter( array_unique( $ids ) ) );
		set_transient( self::IDS_CACHE, $ids, DAY_IN_SECONDS );
		return $ids;
	}

	/**
	 * Forget the cached IDs after a product changes.
	 *
	 * @return void
	 */
	public static function forget_ids() {
		delete_transient( self::IDS_CACHE );
	}

	/**
	 * Whether this WooCommerce supports conditional checkout field rules.
	 *
	 * @return bool
	 */
	public static function block_rules_supported() {
		return defined( 'WC_VERSION' ) && version_compare( (string) WC_VERSION, self::BLOCK_WC, '>=' ) && function_exists( 'woocommerce_register_additional_checkout_field' );
	}

	/**
	 * Block checkout: the two boxes as checkout fields, shown and required only when the cart
	 * holds one of the downloadable products.
	 *
	 * @return void
	 */
	public static function register_block_fields() {
		if ( ! self::enabled() || ! self::block_rules_supported() ) {
			return;
		}
		$ids = self::digital_ids();
		if ( array() === $ids ) {
			return;
		}
		$has_digital = array(
			'cart' => array(
				'properties' => array(
					'items' => array( 'contains' => array( 'enum' => $ids ) ),
				),
			),
		);
		$no_digital  = array(
			'cart' => array(
				'properties' => array(
					'items' => array( 'not' => array( 'contains' => array( 'enum' => $ids ) ) ),
				),
			),
		);
		foreach ( self::boxes() as $key => $label ) {
			try {
				woocommerce_register_additional_checkout_field(
					array(
						'id'                         => Shopproof_Checkout_Notes::FIELD_PREFIX . $key,
						'label'                      => $label,
						'location'                   => 'order',
						'type'                       => 'checkbox',
						'required'                   => $has_digital,
						'hidden'                     => $no_digital,
						'error_message'              => Shopproof_Notes::t( 'notices.checkError' ),
						'show_in_order_confirmation' => false,
					)
				);
			} catch ( Throwable $e ) {
				unset( $e );
				// WooCommerce refused the field: the classic checkout still asks.
			}
		}
	}

	/**
	 * Block checkout: copy the ticked boxes into the order's record of checkout boxes.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public static function save_block_checks( $order ) {
		if ( ! $order instanceof WC_Order || ! self::enabled() ) {
			return;
		}
		$ticked = array();
		foreach ( self::boxes() as $key => $text ) {
			$value = $order->get_meta( '_wc_other/' . Shopproof_Checkout_Notes::FIELD_PREFIX . $key, true );
			if ( '1' === $value || 1 === $value || true === $value ) {
				$ticked[ $key ] = $text;
			}
		}
		if ( array() !== $ticked ) {
			self::record( $order, $ticked );
			$order->save_meta_data();
		}
	}

	/**
	 * Whether the shopper gave both consents on this order.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function order_has_consent( $order ) {
		$checks = $order->get_meta( Shopproof_Checkout_Notes::META_CHECKS, true );
		$keys   = array();
		foreach ( is_array( $checks ) ? $checks : array() as $check ) {
			if ( is_array( $check ) && isset( $check['key'] ) && is_string( $check['key'] ) ) {
				$keys[] = $check['key'];
			}
		}
		return array() === array_diff( self::BOXES, $keys );
	}

	/**
	 * Customer order emails: confirm the consent and the acknowledgement (Article 8(7)(b)).
	 *
	 * @param mixed $order         Order.
	 * @param mixed $sent_to_admin Whether the email goes to the shop.
	 * @param mixed $plain_text    Plain text email.
	 * @param mixed $email         Email object.
	 * @return void
	 */
	public static function email_confirmation( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		unset( $email );
		if ( $sent_to_admin || ! $order instanceof WC_Order || ! self::order_has_consent( $order ) ) {
			return;
		}
		$text = self::t( 'confirm' );
		if ( $plain_text ) {
			echo "\n" . esc_html( $text ) . "\n";
			return;
		}
		echo '<p class="shopproof-digital-confirm">' . esc_html( $text ) . '</p>';
	}
}
