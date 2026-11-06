<?php
/**
 * Item picker for the withdrawal form: lists an order's items with their product photos, so the
 * customer can tick what goes back instead of typing it.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * REST endpoint the withdrawal form asks for the items of an order.
 */
class Shopproof_Items {

	const REST_ROUTE = '/order-items';
	const RATE_LIMIT = 20;
	const MAX_ITEMS  = 100;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
	}

	/**
	 * Public endpoint, like the withdrawal form itself: customers do not have to log in.
	 *
	 * @return void
	 */
	public static function register_route() {
		register_rest_route(
			Shopproof_Withdrawals::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * The REST URL the form posts to.
	 *
	 * @return string
	 */
	public static function url() {
		return rest_url( Shopproof_Withdrawals::REST_NAMESPACE . self::REST_ROUTE );
	}

	/**
	 * The items of the order, when the order number and billing email match (the same check as
	 * WooCommerce's own order tracking form) or a one-tap order link is valid. Only names,
	 * quantities still open and photos are sent: no prices, addresses or other order details.
	 *
	 * @param WP_REST_Request<array<string,mixed>> $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle( $request ) {
		$not_found = new WP_Error( 'shopproof_not_found', __( 'No matching order.', 'shopproof' ), array( 'status' => 404 ) );
		if ( ! function_exists( 'wc_get_order' ) ) {
			return $not_found;
		}
		if ( ! self::within_rate_limit() ) {
			return new WP_Error( 'shopproof_rate_limited', __( 'Too many requests. Please try again later.', 'shopproof' ), array( 'status' => 429 ) );
		}

		$order = null;
		$token = self::text( $request->get_param( 'orderToken' ), 500 );
		// One-tap order links (signed, from the order email) identify the order without the email.
		if ( '' !== $token ) {
			$order = Shopproof_Withdrawals::order_from_token( $token );
		}
		if ( ! $order instanceof WC_Order ) {
			$number = self::text( $request->get_param( 'order' ), 100 );
			$email  = sanitize_email( self::text( $request->get_param( 'email' ), 200 ) );
			$order  = '' !== $number && is_email( $email ) ? Shopproof_Withdrawals::find_order( $number, $email ) : null;
		}
		if ( ! $order instanceof WC_Order ) {
			return $not_found;
		}

		$items = self::items( $order );
		$body  = array( 'items' => $items );
		// Items the shop excludes from withdrawal stay in the list, marked, with the reason.
		if ( in_array( true, array_column( $items, 'excluded' ), true ) ) {
			$body['excludedNote'] = Shopproof_Exclusions::note();
		}
		$response = new WP_REST_Response( $body, 200 );
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}

	/**
	 * A trimmed text value, or '' for anything else.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Maximum length.
	 * @return string
	 */
	private static function text( $value, $max ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = sanitize_text_field( $value );
		return trim( function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max ) );
	}

	/**
	 * Product lines of an order that are not fully refunded yet.
	 *
	 * @param WC_Order $order Order.
	 * @return list<array{id:string,name:string,quantity:int,image:string,excluded:bool}>
	 */
	public static function items( $order ) {
		$out = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$quantity = (int) $item->get_quantity() - absint( $order->get_qty_refunded_for_item( (int) $item_id ) );
			if ( $quantity <= 0 ) {
				continue;
			}
			$out[] = array(
				'id'       => (string) $item_id,
				'name'     => wp_strip_all_tags( $item->get_name() ),
				'quantity' => $quantity,
				'image'    => self::image( $item ),
				'excluded' => Shopproof_Exclusions::is_excluded( $item->get_product() ),
			);
			if ( count( $out ) >= self::MAX_ITEMS ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Thumbnail of the item's product (or variation), else WooCommerce's placeholder.
	 *
	 * @param WC_Order_Item_Product $item Order item.
	 * @return string
	 */
	private static function image( $item ) {
		$product  = $item->get_product();
		$image_id = $product instanceof WC_Product ? (int) $product->get_image_id() : 0;
		if ( $image_id <= 0 && $product instanceof WC_Product && $product->get_parent_id() > 0 ) {
			$parent   = wc_get_product( $product->get_parent_id() );
			$image_id = $parent instanceof WC_Product ? (int) $parent->get_image_id() : 0;
		}
		$url = $image_id > 0 ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : false;
		if ( ! is_string( $url ) || '' === $url ) {
			$url = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( 'woocommerce_thumbnail' ) : '';
		}
		return is_string( $url ) ? esc_url_raw( $url ) : '';
	}

	/**
	 * Allow a few lookups per connection per hour, so order numbers cannot be tried in bulk. The IP
	 * address is only kept as a one-way hash inside a transient that expires after an hour.
	 *
	 * @return bool
	 */
	private static function within_rate_limit() {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key   = 'shopproof_it_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
		$count = get_transient( $key );
		$count = is_numeric( $count ) ? (int) $count : 0;
		if ( $count >= self::RATE_LIMIT ) {
			return false;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}
}
