<?php
/**
 * One-tap withdrawal: a signed link in the customer's order emails and on the My Account order
 * page opens the withdrawal form with that order already filled in.
 *
 * The link carries the order ID and an HMAC signature (shopproof_order, shopproof_key). The page
 * itself is the same for everyone, so page caches never hold a customer's details: the form asks
 * the prefill endpoint for them with the signature and sends the signed token with the
 * withdrawal, which then needs no order number or email check.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Signed withdrawal links for orders.
 */
class Shopproof_Order_Link {

	const PREFILL_ROUTE = '/withdrawals/prefill';
	const PARAM_ORDER   = 'shopproof_order';
	const PARAM_KEY     = 'shopproof_key';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
	}

	/**
	 * Public endpoint the form calls with the signature from the link.
	 *
	 * @return void
	 */
	public static function register_route() {
		register_rest_route(
			Shopproof_Withdrawals::REST_NAMESPACE,
			self::PREFILL_ROUTE,
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'prefill' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'order' => array(
						'type'     => 'string',
						'required' => true,
					),
					'key'   => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Signature for an order. It depends on the order's own secret key, so it cannot be worked
	 * out from the order number, and on the site's salt, so it is not the order key itself (which
	 * opens the order received page with the full order).
	 *
	 * @param WC_Order $order Order.
	 * @return string 32 hex characters, or '' when the order has no key.
	 */
	public static function signature( $order ) {
		$order_key = (string) $order->get_order_key();
		if ( '' === $order_key ) {
			return '';
		}
		return substr( hash_hmac( 'sha256', 'shopproof-withdraw|' . $order->get_id() . '|' . $order_key, wp_salt( 'auth' ) ), 0, 32 );
	}

	/**
	 * The order for an ID and signature, or null when they do not match.
	 *
	 * @param mixed $id        Order ID.
	 * @param mixed $signature Signature.
	 * @return WC_Order|null
	 */
	public static function verify( $id, $signature ) {
		if ( ! function_exists( 'wc_get_order' ) || ! is_scalar( $id ) || ! is_string( $signature ) || 32 !== strlen( $signature ) ) {
			return null;
		}
		$raw = trim( (string) $id );
		if ( '' === $raw || ! ctype_digit( $raw ) || (int) $raw <= 0 ) {
			return null;
		}
		$order = wc_get_order( (int) $raw );
		if ( ! $order instanceof WC_Order || 'shop_order' !== $order->get_type() ) {
			return null;
		}
		$expected = self::signature( $order );
		return '' !== $expected && hash_equals( $expected, strtolower( $signature ) ) ? $order : null;
	}

	/**
	 * Token the form sends with the withdrawal: "<order id>.<signature>".
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function token( $order ) {
		return $order->get_id() . '.' . self::signature( $order );
	}

	/**
	 * The order a token from the form stands for, or null.
	 *
	 * @param mixed $token Token.
	 * @return WC_Order|null
	 */
	public static function order_from_token( $token ) {
		if ( ! is_string( $token ) || 1 !== substr_count( $token, '.' ) ) {
			return null;
		}
		list( $id, $signature ) = explode( '.', $token );
		return self::verify( $id, $signature );
	}

	/**
	 * The withdrawal page address for an order, signed, or '' when there is no withdrawal page.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function url( $order ) {
		$page      = Shopproof_Settings::withdrawal_url();
		$signature = self::signature( $order );
		if ( '' === $page || '' === $signature ) {
			return $page;
		}
		return add_query_arg(
			array(
				self::PARAM_ORDER => $order->get_id(),
				self::PARAM_KEY   => $signature,
			),
			$page
		);
	}

	/**
	 * The order details for the form.
	 *
	 * @param WP_REST_Request<array<string,mixed>> $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function prefill( $request ) {
		$order = self::verify( $request->get_param( 'order' ), $request->get_param( 'key' ) );
		if ( ! $order ) {
			return new WP_Error( 'shopproof_link_invalid', __( 'This withdrawal link is not valid. Please fill in the form by hand.', 'shopproof' ), array( 'status' => 404 ) );
		}
		$created  = $order->get_date_created();
		$response = new WP_REST_Response(
			array(
				'name'      => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				'firstName' => $order->get_billing_first_name(),
				'lastName'  => $order->get_billing_last_name(),
				'email'     => $order->get_billing_email(),
				'order'     => (string) $order->get_order_number(),
				'orderDate' => $created ? $created->date( 'Y-m-d' ) : '',
				'token'     => self::token( $order ),
			),
			200
		);
		// Personal details: never kept by a browser or proxy cache.
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}
}
