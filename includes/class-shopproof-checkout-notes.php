<?php
/**
 * Cart notes: a short description of each item under its name in the cart and checkout, and
 * checkboxes shoppers tick before they place the order (the withdrawal policy, the privacy
 * notice and up to three of the shop's own, as Germanized offers). The boxes sit right below
 * WooCommerce's own terms checkbox, where shoppers expect them. Which boxes were ticked, and
 * when, is saved on the order. Same wording as the Shopify app's Cart notes block.
 *
 * The terms box is WooCommerce's own (Settings, Advanced, Terms and conditions), so Shopproof
 * never shows a second one. A box is only shown once the shop chooses it.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart descriptions and checkout checkboxes.
 */
class Shopproof_Checkout_Notes {

	const META_DESCRIPTION = '_shopproof_cart_description';

	/**
	 * Order meta with the boxes the shopper ticked: list of {key, text, time}.
	 */
	const META_CHECKS = '_shopproof_checks';

	/**
	 * Namespace of the block checkout fields.
	 */
	const FIELD_PREFIX = 'shopproof/';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_filter( 'woocommerce_cart_item_name', array( __CLASS__, 'cart_item_name' ), 20, 2 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 20, 2 );
		foreach ( array( 'woocommerce_before_cart_contents', 'woocommerce_review_order_before_cart_contents', 'woocommerce_before_mini_cart_contents' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'classic_start' ) );
		}
		foreach ( array( 'woocommerce_after_cart_contents', 'woocommerce_review_order_after_cart_contents', 'woocommerce_mini_cart_contents' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'classic_end' ) );
		}
		add_action( 'woocommerce_checkout_after_terms_and_conditions', array( __CLASS__, 'checkboxes' ) );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_checks' ), 10, 2 );
		add_action( 'woocommerce_init', array( __CLASS__, 'register_block_fields' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'save_block_checks' ) );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'admin_order' ) );
	}

	/**
	 * The short cart description of a cart item, or ''.
	 *
	 * @param mixed $item Cart item.
	 * @return string
	 */
	public static function description( $item ) {
		if ( ! is_array( $item ) || ! isset( $item['data'] ) || ! $item['data'] instanceof WC_Product || ! Shopproof_Notes::all()['checkout']['descriptions'] ) {
			return '';
		}
		return Shopproof_Notes::meta( Shopproof_Notes::parent( $item['data'] ), self::META_DESCRIPTION );
	}

	/**
	 * Classic cart and checkout: the description on its own line under the item name.
	 *
	 * @param mixed $name Item name HTML.
	 * @param mixed $item Cart item.
	 * @return mixed
	 */
	public static function cart_item_name( $name, $item = null ) {
		$text = self::description( $item );
		if ( ! is_string( $name ) || '' === $text ) {
			return $name;
		}
		Shopproof_Notes::enqueue_style();
		return $name . '<small class="shopproof-cart-description">' . esc_html( $text ) . '</small>';
	}

	/**
	 * Block cart and checkout: the description as item details, shown under the item name. The classic templates use the name
	 * above instead.
	 *
	 * @param mixed $data Item data rows.
	 * @param mixed $item Cart item.
	 * @return mixed
	 */
	public static function item_data( $data, $item = null ) {
		$text = self::description( $item );
		if ( ! is_array( $data ) || '' === $text || self::$classic ) {
			return $data;
		}
		$data[] = array(
			'key'     => '',
			'value'   => $text,
			'display' => esc_html( $text ),
		);
		return $data;
	}

	/**
	 * Whether a classic cart, checkout or mini cart template is printing its items now. Those
	 * show the description through the item name instead.
	 *
	 * @var bool
	 */
	private static $classic = false;

	/**
	 * Mark the start and end of the classic templates' item lists.
	 *
	 * @return void
	 */
	public static function classic_start() {
		self::$classic = true;
	}

	/**
	 * End of a classic item list.
	 *
	 * @return void
	 */
	public static function classic_end() {
		self::$classic = false;
	}

	/**
	 * The boxes for this cart: key => label HTML. Policy boxes without their page are left out,
	 * and an own box limited to a tag shows only when a product in the cart has that tag.
	 *
	 * @param WC_Cart|null $cart Cart, or null for any cart (the block checkout's fixed fields).
	 * @param bool         $html Labels with links (classic checkout) or plain text (block).
	 * @return array<string,string>
	 */
	public static function boxes( $cart = null, $html = true ) {
		$settings = Shopproof_Notes::all()['checkout'];
		$out      = array();
		foreach ( $settings['boxes'] as $key ) {
			if ( 'withdrawal' === $key || 'privacy' === $key ) {
				$url = self::policy_url( $key );
				if ( '' === $url ) {
					continue;
				}
				$text  = Shopproof_Notes::t( 'notices.' . $key, array( 'link' => esc_url( $url ) ) );
				$label = $html ? wp_kses(
					$text,
					array(
						'a' => array(
							'href' => true,
						),
					)
				) : wp_strip_all_tags( $text );
			} else {
				$tag = isset( $settings['tags'][ $key ] ) ? $settings['tags'][ $key ] : '';
				if ( '' !== $tag && ( null === $cart || ! self::cart_has_tag( $cart, $tag ) ) ) {
					continue;
				}
				$label = $html ? esc_html( $settings['custom'][ $key ] ) : $settings['custom'][ $key ];
			}//end if
			$out[ $key ] = $label;
		}//end foreach
		return $out;
	}

	/**
	 * The page a policy box links to: the withdrawal policy page chosen on the Shopproof page,
	 * or WordPress's privacy policy page. '' when there is none.
	 *
	 * @param string $key 'withdrawal' or 'privacy'.
	 * @return string
	 */
	public static function policy_url( $key ) {
		if ( 'privacy' === $key ) {
			return get_privacy_policy_url();
		}
		$page = Shopproof_Notes::all()['checkout']['withdrawal_page'];
		if ( $page <= 0 || 'publish' !== get_post_status( $page ) ) {
			return '';
		}
		$url = get_permalink( $page );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * Whether a product in the cart has this tag (name or slug, any case).
	 *
	 * @param WC_Cart $cart Cart.
	 * @param string  $tag  Tag.
	 * @return bool
	 */
	public static function cart_has_tag( $cart, $tag ) {
		$tag = strtolower( $tag );
		foreach ( $cart->get_cart() as $item ) {
			$product = is_array( $item ) && isset( $item['data'] ) && $item['data'] instanceof WC_Product ? Shopproof_Notes::parent( $item['data'] ) : null;
			if ( null === $product ) {
				continue;
			}
			$terms = get_the_terms( $product->get_id(), 'product_tag' );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				if ( strtolower( $term->name ) === $tag || strtolower( $term->slug ) === $tag ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Classic checkout: the boxes right below WooCommerce's own terms checkbox.
	 *
	 * @return void
	 */
	public static function checkboxes() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart instanceof WC_Cart ) {
			return;
		}
		$boxes = self::boxes( WC()->cart );
		if ( array() === $boxes ) {
			return;
		}
		Shopproof_Notes::enqueue_style();
		echo '<div class="shopproof shopproof-checks">';
		foreach ( $boxes as $key => $label ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- keeps the tick after a failed checkout; WooCommerce checks the nonce on submit.
			$ticked = ! empty( $_POST[ 'shopproof_check_' . $key ] );
			echo '<p class="form-row validate-required shopproof-check"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="' . esc_attr( 'shopproof_check_' . $key ) . '" value="1" ' . checked( $ticked, true, false ) . ' /> <span>' . $label . '</span>&nbsp;<abbr class="required" title="' . esc_attr__( 'required', 'shopproof' ) . '">*</abbr></label></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- labels are escaped in boxes().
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
		if ( ! $errors instanceof WP_Error || ! function_exists( 'WC' ) || ! WC()->cart instanceof WC_Cart ) {
			return;
		}
		foreach ( array_keys( self::boxes( WC()->cart ) ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the checkout nonce.
			if ( empty( $_POST[ 'shopproof_check_' . $key ] ) ) {
				$errors->add( 'shopproof_check_' . $key, Shopproof_Notes::t( 'notices.checkError' ) );
			}
		}
	}

	/**
	 * Classic checkout: save which boxes were ticked, with their words and the time.
	 *
	 * @param mixed $order Order.
	 * @param mixed $data  Posted checkout data.
	 * @return void
	 */
	public static function save_checks( $order, $data = null ) {
		unset( $data );
		if ( ! $order instanceof WC_Order || ! function_exists( 'WC' ) || ! WC()->cart instanceof WC_Cart ) {
			return;
		}
		$checks = array();
		foreach ( self::boxes( WC()->cart, false ) as $key => $text ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the checkout nonce.
			if ( ! empty( $_POST[ 'shopproof_check_' . $key ] ) ) {
				$checks[] = array(
					'key'  => $key,
					'text' => $text,
					'time' => gmdate( 'c' ),
				);
			}
		}
		if ( array() !== $checks ) {
			$order->update_meta_data( self::META_CHECKS, $checks );
		}
	}

	/**
	 * Block checkout: each box as a required checkbox below the order notes, through
	 * WooCommerce's additional checkout fields (WooCommerce 8.9 and later). Labels are plain text
	 * there. Boxes limited to a tag cannot follow the cart in the block checkout and are left out.
	 *
	 * @return void
	 */
	public static function register_block_fields() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		$tags = Shopproof_Notes::all()['checkout']['tags'];
		foreach ( self::boxes( null, false ) as $key => $label ) {
			if ( isset( $tags[ $key ] ) ) {
				continue;
			}
			try {
				woocommerce_register_additional_checkout_field(
					array(
						'id'                         => self::FIELD_PREFIX . $key,
						'label'                      => $label,
						'location'                   => 'order',
						'type'                       => 'checkbox',
						'required'                   => true,
						'error_message'              => Shopproof_Notes::t( 'notices.checkError' ),
						'show_in_order_confirmation' => false,
					)
				);
			} catch ( Throwable $e ) {
				unset( $e );
				// An older WooCommerce that refuses a field option: the classic checkout still works.
			}
		}//end foreach
	}

	/**
	 * Block checkout: copy the ticked boxes into the same order record as the classic checkout.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public static function save_block_checks( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$checks = array();
		foreach ( self::boxes( null, false ) as $key => $text ) {
			$value = $order->get_meta( '_wc_other/' . self::FIELD_PREFIX . $key, true );
			if ( '1' === $value || 1 === $value || true === $value ) {
				$checks[] = array(
					'key'  => $key,
					'text' => $text,
					'time' => gmdate( 'c' ),
				);
			}
		}
		if ( array() !== $checks ) {
			$order->update_meta_data( self::META_CHECKS, $checks );
			$order->save_meta_data();
		}
	}

	/**
	 * The ticked boxes on the order screen, for the shop's records.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public static function admin_order( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$checks = $order->get_meta( self::META_CHECKS, true );
		if ( ! is_array( $checks ) || array() === $checks ) {
			return;
		}
		echo '<div class="form-field form-field-wide shopproof-order-checks"><h3>' . esc_html__( 'Ticked at checkout (Shopproof)', 'shopproof' ) . '</h3><ul>';
		foreach ( $checks as $check ) {
			if ( ! is_array( $check ) || ! isset( $check['text'], $check['time'] ) || ! is_string( $check['text'] ) || ! is_string( $check['time'] ) ) {
				continue;
			}
			$time = strtotime( $check['time'] );
			$when = false === $time ? false : wp_date( Shopproof_Settings::text_option( 'date_format', 'Y-m-d' ) . ' ' . Shopproof_Settings::text_option( 'time_format', 'H:i' ), $time );
			echo '<li>' . esc_html( $check['text'] ) . ' <small>(' . esc_html( false === $when ? $check['time'] : $when ) . ')</small></li>';
		}
		echo '</ul></div>';
	}

	/**
	 * The short cart description in the product editor's General panel.
	 *
	 * @return void
	 */
	public static function product_field() {
		global $product_object;
		woocommerce_wp_text_input(
			array(
				'id'          => 'shopproof_cart_description',
				'label'       => __( 'Description in the cart', 'shopproof' ),
				'value'       => $product_object instanceof WC_Product ? Shopproof_Notes::meta( $product_object, self::META_DESCRIPTION ) : '',
				'description' => __( 'One line about the item, shown under its name in the cart and at checkout, for example: Wool socks, size 42, dark blue.', 'shopproof' ),
				'desc_tip'    => true,
			)
		);
	}

	/**
	 * Save the field. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the nonce.
		if ( isset( $_POST['shopproof_cart_description'] ) ) {
			Shopproof_Notes::save_meta( $product, 'shopproof_cart_description', self::META_DESCRIPTION, 200 );
		}
	}
}
