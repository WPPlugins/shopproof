<?php
/**
 * Early start of services at checkout (Directive 2011/83/EU, Articles 8(8), 14(3) and 16(a)).
 * When the shop turns it on and the cart holds a service (Shopproof_Services), shoppers see two
 * boxes: a request that the service starts before the withdrawal period ends, paying for the
 * part provided if they then withdraw, and an acknowledgement that the right ends once the
 * service is fully provided. Both are saved on the order with the time, next to the other
 * checkout boxes, and repeated in the customer's order emails.
 *
 * The shop chooses "optional" (the shopper decides; only both boxes together count as the
 * request) or "required" (the shop only sells with an early start). Without the request, the
 * customer owes nothing for the service if they withdraw (Article 14(4)(a)).
 *
 * Classic checkout: the boxes follow the cart. Block checkout (WooCommerce 9.9 and later): two
 * additional checkout fields, shown only when the cart holds one of the service products.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Service early start consent.
 */
class Shopproof_Service_Consent {

	const BOXES     = array( 'service_consent', 'service_ack' );
	const TEXT_KEYS = array(
		'service_consent' => 'consent',
		'service_ack'     => 'ack',
	);
	const MODES     = array( 'optional', 'required' );
	const IDS_CACHE = 'shopproof_service_ids';
	const MAX_IDS   = 2000;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_checkout_after_terms_and_conditions', array( __CLASS__, 'checkboxes' ), 21 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate' ), 21, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_checks' ), 21, 2 );
		add_action( 'woocommerce_init', array( __CLASS__, 'register_block_fields' ), 21 );
		add_action( 'woocommerce_blocks_validate_location_order_fields', array( __CLASS__, 'validate_block_pair' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'save_block_checks' ), 21 );
		add_action( 'woocommerce_email_order_meta', array( __CLASS__, 'email_confirmation' ), 21, 4 );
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
	 * The shopper texts by language (assets/notes/service-consent.json).
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function texts() {
		if ( null === self::$texts ) {
			self::$texts = array();
			$decoded     = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/service-consent.json', array( 'associative' => true ) );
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
	 * One text (consent, ack, confirm or pair) in the page language, else the shop country's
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
	 * The shop's choice: '' (off), optional or required.
	 *
	 * @return string
	 */
	public static function mode() {
		return Shopproof_Notes::all()['checkout']['services'];
	}

	/**
	 * Whether a cart holds a service.
	 *
	 * @param mixed $cart Cart.
	 * @return bool
	 */
	public static function cart_has_service( $cart ) {
		if ( ! $cart instanceof WC_Cart ) {
			return false;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( is_array( $item ) && isset( $item['data'] ) && $item['data'] instanceof WC_Product && 'service' === Shopproof_Services::kind_of( $item['data'] ) ) {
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
		return '' !== self::mode() && function_exists( 'WC' ) && self::cart_has_service( WC()->cart );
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
		$required = 'required' === self::mode();
		Shopproof_Notes::enqueue_style();
		echo '<div class="shopproof shopproof-checks shopproof-service-consent">';
		foreach ( self::boxes() as $key => $label ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- keeps the tick after a failed checkout; WooCommerce checks the nonce on submit.
			$ticked = ! empty( $_POST[ 'shopproof_check_' . $key ] );
			$mark   = $required ? '&nbsp;<abbr class="required" title="' . esc_attr__( 'required', 'shopproof' ) . '">*</abbr>' : '';
			echo '<p class="form-row' . ( $required ? ' validate-required' : '' ) . ' shopproof-check"><label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox"><input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="' . esc_attr( 'shopproof_check_' . $key ) . '" value="1" ' . checked( $ticked, true, false ) . ' /> <span>' . esc_html( $label ) . '</span>' . $mark . '</label></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $mark is built from escaped parts.
		}
		echo '</div>';
	}

	/**
	 * What is wrong with a pair of ticks: '' when fine, else the error text. Required: both.
	 * Optional: both or neither, because only both together are the request.
	 *
	 * @param string $mode    optional or required.
	 * @param bool   $consent Early start box ticked.
	 * @param bool   $ack     Acknowledgement box ticked.
	 * @return string
	 */
	public static function pair_error( $mode, $consent, $ack ) {
		if ( 'required' === $mode && ( ! $consent || ! $ack ) ) {
			return Shopproof_Notes::t( 'notices.checkError' );
		}
		if ( 'optional' === $mode && $consent !== $ack ) {
			return self::t( 'pair' );
		}
		return '';
	}

	/**
	 * Classic checkout: stop the order while the ticks do not fit the shop's choice.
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
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checked the checkout nonce.
		$error = self::pair_error( self::mode(), ! empty( $_POST['shopproof_check_service_consent'] ), ! empty( $_POST['shopproof_check_service_ack'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( '' !== $error ) {
			$errors->add( 'shopproof_check_service', $error );
		}
	}

	/**
	 * Add ticked boxes to the order's record of checkout boxes.
	 *
	 * @param WC_Order             $order  Order.
	 * @param array<string,string> $ticked key => text of the ticked boxes.
	 * @return void
	 */
	private static function record( $order, array $ticked ) {
		if ( count( $ticked ) !== count( self::BOXES ) ) {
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
	 * IDs of service products and variations, for the block checkout's field rules. Cached
	 * until a product changes; capped so the checkout page stays small.
	 *
	 * @return list<int>
	 */
	public static function service_ids() {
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
			$types = array_merge( array_keys( wc_get_product_types() ), array( 'variation' ) );
			$found = array_merge(
				self::find_ids(
					array(
						'virtual' => true,
						'type'    => $types,
					)
				),
				self::find_ids(
					array(
						'type'       => $types,
						'meta_key'   => Shopproof_Services::META_KIND, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- cached for a day.
						'meta_value' => 'service', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- cached for a day.
					)
				),
				self::find_ids( array( 'type' => Shopproof_Services::BOOKINGS ) )
			);
			foreach ( array_unique( $found ) as $id ) {
				$product = wc_get_product( $id );
				if ( $product instanceof WC_Product && 'service' === Shopproof_Services::kind_of( $product ) ) {
					$ids[] = $id;
				}
				// A variation of a product marked as a service is a service too.
				if ( $product instanceof WC_Product && 'service' === Shopproof_Services::chosen_kind( $product ) ) {
					foreach ( $product->get_children() as $child ) {
						$ids[] = (int) $child;
					}
				}
			}
		}//end if
		$ids = array_slice( array_values( array_filter( array_unique( $ids ) ) ), 0, self::MAX_IDS );
		set_transient( self::IDS_CACHE, $ids, DAY_IN_SECONDS );
		return $ids;
	}

	/**
	 * Published product IDs for a query.
	 *
	 * @param array<string,mixed> $args Query arguments.
	 * @return list<int>
	 */
	private static function find_ids( array $args ) {
		$found = wc_get_products(
			$args + array(
				'status' => 'publish',
				'limit'  => self::MAX_IDS,
				'return' => 'ids',
			)
		);
		$ids   = array();
		foreach ( is_array( $found ) ? $found : array() as $id ) {
			if ( is_numeric( $id ) ) {
				$ids[] = (int) $id;
			}
		}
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
	 * Block checkout: the two boxes as checkout fields, shown only when the cart holds one of
	 * the service products, and required then when the shop chose "required".
	 *
	 * @return void
	 */
	public static function register_block_fields() {
		$mode = self::mode();
		if ( '' === $mode || ! Shopproof_Digital_Consent::block_rules_supported() ) {
			return;
		}
		$ids = self::service_ids();
		if ( array() === $ids ) {
			return;
		}
		$has_service = array(
			'cart' => array(
				'properties' => array(
					'items' => array( 'contains' => array( 'enum' => $ids ) ),
				),
			),
		);
		$no_service  = array(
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
						'required'                   => 'required' === $mode ? $has_service : false,
						'hidden'                     => $no_service,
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
	 * Block checkout, optional mode: one box alone is not a request, so ask for both or neither.
	 *
	 * @param mixed $errors Errors.
	 * @param mixed $fields Field values by id.
	 * @return void
	 */
	public static function validate_block_pair( $errors, $fields = array() ) {
		if ( ! $errors instanceof WP_Error || ! is_array( $fields ) || 'optional' !== self::mode() ) {
			return;
		}
		$consent = Shopproof_Checkout_Notes::FIELD_PREFIX . 'service_consent';
		$ack     = Shopproof_Checkout_Notes::FIELD_PREFIX . 'service_ack';
		$error   = self::pair_error( 'optional', ! empty( $fields[ $consent ] ), ! empty( $fields[ $ack ] ) );
		if ( '' !== $error ) {
			$errors->add( 'shopproof_check_service', $error );
		}
	}

	/**
	 * Block checkout: copy the ticked boxes into the order's record of checkout boxes.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public static function save_block_checks( $order ) {
		if ( ! $order instanceof WC_Order || '' === self::mode() ) {
			return;
		}
		$ticked = array();
		foreach ( self::boxes() as $key => $text ) {
			$value = $order->get_meta( '_wc_other/' . Shopproof_Checkout_Notes::FIELD_PREFIX . $key, true );
			if ( '1' === $value || 1 === $value || true === $value ) {
				$ticked[ $key ] = $text;
			}
		}
		if ( count( $ticked ) === count( self::BOXES ) ) {
			self::record( $order, $ticked );
			$order->save_meta_data();
		}
	}

	/**
	 * Whether the shopper gave both on this order.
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
	 * Customer order emails: confirm the request and the acknowledgement.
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
		echo '<p class="shopproof-service-confirm">' . esc_html( $text ) . '</p>';
	}
}
