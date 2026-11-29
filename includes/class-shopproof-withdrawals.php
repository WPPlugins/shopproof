<?php
/**
 * Withdrawals sent through the storefront form: REST endpoint, storage, order note,
 * acknowledgement emails and personal data export and erasure.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Withdrawal records, kept as a private post type listed under WooCommerce.
 */
class Shopproof_Withdrawals {

	const POST_TYPE      = 'shopproof_withdrawal';
	const REST_NAMESPACE = 'shopproof/v1';
	const REST_ROUTE     = '/withdrawals';
	const RATE_LIMIT     = 10;
	const SITE_ALERT     = 20;
	const SITE_LIMIT     = 100;
	const SITE_COUNTER   = 'shopproof_withdrawals_hour';
	const META_PREFIX    = '_shopproof_';
	const FIELDS         = array( 'name', 'email', 'order', 'order_date', 'items', 'details', 'country', 'lang', 'received_at', 'order_id', 'order_match' );
	const META_RECEIPT   = '_shopproof_receipt_sent';
	const RESEND_ACTION  = 'shopproof_resend_receipt';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'admin_post_' . self::RESEND_ACTION, array( __CLASS__, 'handle_resend' ) );
		add_action( 'admin_notices', array( __CLASS__, 'receipt_notice' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'add_receipt_column' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_receipt_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . self::POST_TYPE, array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_states' ), 10, 2 );
	}

	/**
	 * A withdrawal is a record of what the customer sent: no Quick Edit of its title, date or status.
	 *
	 * @param mixed $actions Row actions.
	 * @param mixed $post    The post.
	 * @return mixed
	 */
	public static function row_actions( $actions, $post ) {
		if ( is_array( $actions ) && $post instanceof WP_Post && self::POST_TYPE === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'] );
		}
		return $actions;
	}

	/**
	 * No bulk edit of withdrawal records either.
	 *
	 * @param mixed $actions Bulk actions.
	 * @return mixed
	 */
	public static function bulk_actions( $actions ) {
		if ( is_array( $actions ) ) {
			unset( $actions['edit'] );
		}
		return $actions;
	}

	/**
	 * In the list: no "Private" after every record (they all are), and a note when another
	 * withdrawal names the same order, so a customer who sent the form twice is not refunded twice.
	 *
	 * @param mixed $states Post states.
	 * @param mixed $post   The post.
	 * @return mixed
	 */
	public static function post_states( $states, $post ) {
		if ( ! is_array( $states ) || ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type ) {
			return $states;
		}
		unset( $states['private'] );
		$data   = self::data( $post->ID );
		$others = self::others_for_order( $data['order_id'], $data['reference'] );
		if ( array() !== $others ) {
			/* translators: %s: references of the other withdrawals, such as W-AB12CD34 */
			$states['shopproof_same_order'] = sprintf( __( 'Same order as %s', 'shopproof' ), implode( ', ', $others ) );
		}
		return $states;
	}

	/**
	 * References of the other withdrawals matched to the same order.
	 *
	 * @param string $order_id  WooCommerce order ID, '' when not matched.
	 * @param string $reference This withdrawal's reference, left out.
	 * @return list<string>
	 */
	public static function others_for_order( $order_id, $reference ) {
		if ( '' === $order_id ) {
			return array();
		}
		$ids = get_posts(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'any',
				'fields'      => 'ids',
				'numberposts' => 20,
				'orderby'     => 'ID',
				'order'       => 'ASC',
				'meta_key'    => self::META_PREFIX . 'order_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a shop has few withdrawals.
				'meta_value'  => $order_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- a shop has few withdrawals.
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$ref = get_post_meta( (int) $id, self::META_PREFIX . 'reference', true );
			if ( is_string( $ref ) && '' !== $ref && $ref !== $reference ) {
				$out[] = $ref;
			}
		}
		return $out;
	}

	/**
	 * Private records, readable by shop managers, never created by hand.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Withdrawals', 'shopproof' ),
					'singular_name' => __( 'Withdrawal', 'shopproof' ),
					'menu_name'     => __( 'Withdrawals', 'shopproof' ),
					'all_items'     => __( 'Withdrawals', 'shopproof' ),
					'edit_item'     => __( 'Withdrawal', 'shopproof' ),
					'search_items'  => __( 'Search withdrawals', 'shopproof' ),
					'not_found'     => __( 'No withdrawals yet.', 'shopproof' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'woocommerce',
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'map_meta_cap'    => false,
				'capabilities'    => array(
					'create_posts'           => 'do_not_allow',
					'edit_post'              => 'manage_woocommerce',
					'read_post'              => 'manage_woocommerce',
					'delete_post'            => 'manage_woocommerce',
					'edit_posts'             => 'manage_woocommerce',
					'edit_others_posts'      => 'manage_woocommerce',
					'delete_posts'           => 'manage_woocommerce',
					'delete_others_posts'    => 'manage_woocommerce',
					'publish_posts'          => 'do_not_allow',
					'read_private_posts'     => 'manage_woocommerce',
					'delete_private_posts'   => 'manage_woocommerce',
					'delete_published_posts' => 'manage_woocommerce',
					'edit_published_posts'   => 'manage_woocommerce',
					'edit_private_posts'     => 'manage_woocommerce',
				),
				'rewrite'         => false,
				'query_var'       => false,
				'capability_type' => 'post',
			)
		);
	}

	/**
	 * Public endpoint: customers withdraw without logging in, as the law requires.
	 *
	 * @return void
	 */
	public static function register_route() {
		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * A text parameter from the request, trimmed and cut to a length.
	 *
	 * @param WP_REST_Request<array<string,mixed>> $request Request.
	 * @param string                               $key     Parameter.
	 * @param int                                  $max     Maximum length.
	 * @param bool                                 $multi   Keep line breaks.
	 * @return string
	 */
	private static function param( $request, $key, $max, $multi = false ) {
		$value = $request->get_param( $key );
		if ( ! is_string( $value ) ) {
			return '';
		}
		$value = $multi ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		return trim( function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max ) );
	}

	/**
	 * Store a withdrawal and send the acknowledgement.
	 *
	 * @param WP_REST_Request<array<string,mixed>> $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle( $request ) {
		$data = array(
			'name'       => self::param( $request, 'name', 200 ),
			'email'      => sanitize_email( self::param( $request, 'email', 200 ) ),
			'order'      => self::param( $request, 'order', 100 ),
			'order_date' => self::param( $request, 'orderDate', 20 ),
			'items'      => self::param( $request, 'items', 2000, true ),
			'details'    => self::param( $request, 'details', 2000, true ),
			'country'    => strtoupper( self::param( $request, 'country', 2 ) ),
			'lang'       => self::param( $request, 'lang', 20 ),
		);

		// Spam trap filled in: answer like a success so bots learn nothing, store nothing.
		if ( '' !== self::param( $request, 'website', 200 ) ) {
			return new WP_REST_Response(
				array(
					'receivedAt' => gmdate( 'c' ),
					'reference'  => self::reference(),
					'receipt'    => true,
				),
				201
			);
		}

		// The order number is optional: the shop finds the order from the signed link or the
		// email address. The answer is the same whether or not an order matches, so the form
		// cannot be used to find out who shops here.
		if ( '' === $data['name'] || ! is_email( $data['email'] ) ) {
			return new WP_Error( 'shopproof_invalid', __( 'Your name and a valid email address are required.', 'shopproof' ), array( 'status' => 400 ) );
		}
		$missing = self::missing_fields( $data, $request->get_param( 'orderToken' ) );
		if ( '' !== $missing ) {
			return new WP_Error( 'shopproof_invalid', $missing, array( 'status' => 400 ) );
		}
		// The extra information field only counts when the shop shows it.
		if ( 'off' === Shopproof_Settings::all()['details_field'] ) {
			$data['details'] = '';
		}

		if ( ! self::within_rate_limit() ) {
			return new WP_Error( 'shopproof_rate_limited', __( 'Too many withdrawals from this connection. Please try again later or email the shop.', 'shopproof' ), array( 'status' => 429 ) );
		}

		// Site-wide cap, so the form cannot be used to flood inboxes from many connections.
		$site_count = self::site_count();
		if ( $site_count >= self::SITE_LIMIT ) {
			return new WP_Error( 'shopproof_rate_limited', __( 'The withdrawal form is very busy. Please try again later or email the shop.', 'shopproof' ), array( 'status' => 429 ) );
		}

		$reference                           = self::reference();
		$data['received_at']                 = gmdate( 'c' );
		list( $order, $data['order_match'] ) = self::match_order( $data['order'], $data['email'], $request->get_param( 'orderToken' ) );
		if ( $order && '' === $data['order'] ) {
			$data['order'] = (string) $order->get_order_number();
		}
		$data['order_id'] = $order ? (string) $order->get_id() : '';

		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'private',
				'post_title'  => '' === $data['order']
					/* translators: %s: withdrawal reference */
					? sprintf( __( '%s: no order number', 'shopproof' ), $reference )
					/* translators: 1: withdrawal reference, 2: order number as the customer typed it */
					: sprintf( __( '%1$s: order %2$s', 'shopproof' ), $reference, $data['order'] ),
				'meta_input'  => self::meta( $data + array( 'reference' => $reference ) ),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return new WP_Error( 'shopproof_store_failed', __( 'The withdrawal could not be saved. Please email the shop.', 'shopproof' ), array( 'status' => 500 ) );
		}

		if ( $order ) {
			$order->add_order_note(
				/* translators: %s: withdrawal reference */
				sprintf( __( 'The customer withdrew from this order with the Shopproof withdrawal form (reference %s).', 'shopproof' ), $reference )
			);
		}

		update_post_meta( (int) $post_id, Shopproof_Withdrawal_Clock::PERIOD, Shopproof_Settings::all()['withdrawal_days'] );
		$status_url = Shopproof_Status::start( (int) $post_id, $reference, $data['received_at'] );
		$sent       = self::send_emails( $reference, $data, $status_url );
		update_post_meta( (int) $post_id, self::META_RECEIPT, $sent ? 'yes' : 'no' );
		self::count_for_site( $site_count );

		/**
		 * Fires after a withdrawal is stored and acknowledged.
		 *
		 * @param int                  $post_id Withdrawal record.
		 * @param array<string,string> $data    Withdrawal data.
		 */
		do_action( 'shopproof_withdrawal_received', $post_id, $data );

		// receipt false: the acknowledgement email could not be sent, so the form asks the customer
		// to save or print the confirmation shown on screen.
		return new WP_REST_Response(
			array(
				'receivedAt' => $data['received_at'],
				'reference'  => $reference,
				'receipt'    => $sent,
			),
			201
		);
	}

	/**
	 * Fields the shop made required that are empty, as a message, or ''. A signed link from the
	 * order email stands in for the order number, since it names the order for certain.
	 *
	 * @param array<string,string> $data  Withdrawal data.
	 * @param mixed                $token Signed token from the form, if any.
	 * @return string
	 */
	private static function missing_fields( array $data, $token ) {
		$settings = Shopproof_Settings::all();
		if ( $settings['require_order'] && '' === $data['order'] && null === Shopproof_Order_Link::order_from_token( $token ) ) {
			return __( 'Please enter your order number.', 'shopproof' );
		}
		if ( $settings['require_date'] && '' === $data['order_date'] ) {
			return __( 'Please enter your order date.', 'shopproof' );
		}
		if ( 'required' === $settings['details_field'] && '' === $data['details'] ) {
			return __( 'Please fill in the additional information field.', 'shopproof' );
		}
		return '';
	}

	/**
	 * Meta fields for a record.
	 *
	 * @param array<string,string> $data Withdrawal data.
	 * @return array<string,string>
	 */
	private static function meta( array $data ) {
		$meta = array();
		foreach ( $data as $key => $value ) {
			$meta[ self::META_PREFIX . $key ] = $value;
		}
		return $meta;
	}

	/**
	 * A short reference the customer can quote.
	 *
	 * @return string
	 */
	private static function reference() {
		return 'W-' . strtoupper( wp_generate_password( 8, false, false ) );
	}

	/**
	 * The current hour window, or null when there is none or it is over.
	 *
	 * @return array{start:int,count:int}|null
	 */
	private static function site_window() {
		$window = get_transient( self::SITE_COUNTER );
		if ( ! is_array( $window ) || ! isset( $window['start'], $window['count'] ) || ! is_int( $window['start'] ) || ! is_int( $window['count'] ) ) {
			return null;
		}
		if ( time() - $window['start'] >= HOUR_IN_SECONDS ) {
			return null;
		}
		return array(
			'start' => $window['start'],
			'count' => $window['count'],
		);
	}

	/**
	 * Withdrawals received on this site in the current hour window.
	 *
	 * @return int
	 */
	private static function site_count() {
		$window = self::site_window();
		return null === $window ? 0 : $window['count'];
	}

	/**
	 * Count one more withdrawal for the site, and email the shop once when the hour reaches
	 * SITE_ALERT withdrawals, since someone may be misusing the form.
	 *
	 * @param int $before Count before this withdrawal.
	 * @return void
	 */
	private static function count_for_site( $before ) {
		$window = self::site_window();
		$count  = $before + 1;
		set_transient(
			self::SITE_COUNTER,
			array(
				'start' => null === $window ? time() : $window['start'],
				'count' => $count,
			),
			HOUR_IN_SECONDS
		);
		$shop_mail = Shopproof_Settings::contact_email();
		if ( self::SITE_ALERT === $count && is_email( $shop_mail ) ) {
			wp_mail(
				$shop_mail,
				__( 'Unusual number of withdrawals in the last hour', 'shopproof' ),
				sprintf(
					/* translators: %d: number of withdrawals */
					__( "Your withdrawal form received %d withdrawals in the last hour. This can be a busy day, or someone may be misusing the form. Please check WooCommerce > Withdrawals.\n\nAbove 100 an hour the form asks people to try again later or email you.", 'shopproof' ),
					$count
				)
			);
		}
	}

	/**
	 * Allow a handful of withdrawals per connection per hour. The IP address is only kept as a
	 * one-way hash inside a transient that expires after an hour.
	 *
	 * @return bool
	 */
	private static function within_rate_limit() {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key   = 'shopproof_wd_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
		$count = get_transient( $key );
		$count = is_numeric( $count ) ? (int) $count : 0;
		if ( $count >= self::RATE_LIMIT ) {
			return false;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * The order the withdrawal is about, and how it was found:
	 * - "link": the signed token from the order email or account page (only when the order number
	 *   field is empty or still shows that order);
	 * - "number": order number and billing email match;
	 * - "latest": no order number given, the latest paid or on-hold order for the email address;
	 * - "none": no order found.
	 *
	 * @param string $number Order number as typed, may be ''.
	 * @param string $email  Customer email.
	 * @param mixed  $token  Signed token from the form, if any.
	 * @return array{0:WC_Order|null,1:string}
	 */
	public static function match_order( $number, $email, $token ) {
		$linked = Shopproof_Order_Link::order_from_token( $token );
		if ( $linked && ( '' === $number || ltrim( $number, "# \t" ) === ltrim( (string) $linked->get_order_number(), '#' ) ) ) {
			return array( $linked, 'link' );
		}
		if ( '' !== $number ) {
			$order = self::find_order( $number, $email );
			return array( $order, $order ? 'number' : 'none' );
		}
		$order = self::latest_order( $email );
		return array( $order, $order ? 'latest' : 'none' );
	}

	/**
	 * The order a signed token from the form stands for (for other features of the form).
	 *
	 * @param mixed $token Token.
	 * @return WC_Order|null
	 */
	public static function order_from_token( $token ) {
		return Shopproof_Order_Link::order_from_token( $token );
	}

	/**
	 * The customer's latest paid or on-hold order for a billing email address.
	 *
	 * @param string $email Customer email.
	 * @return WC_Order|null
	 */
	private static function latest_order( $email ) {
		if ( ! function_exists( 'wc_get_orders' ) || ! function_exists( 'wc_get_is_paid_statuses' ) ) {
			return null;
		}
		$orders = wc_get_orders(
			array(
				'billing_email' => $email,
				'type'          => 'shop_order',
				'status'        => array_merge( wc_get_is_paid_statuses(), array( 'on-hold' ) ),
				'limit'         => 1,
				'orderby'       => 'date',
				'order'         => 'DESC',
			)
		);
		$order  = is_array( $orders ) ? reset( $orders ) : null;
		return $order instanceof WC_Order && strtolower( $order->get_billing_email() ) === strtolower( $email ) ? $order : null;
	}

	/**
	 * How the order was found, in a line for each email, or '' when there is nothing to add.
	 *
	 * @param array<string,string> $data     Withdrawal data.
	 * @param bool                 $for_shop Line for the shop's copy rather than the customer.
	 * @param string               $lang     Customer's language (Shopproof_Shopper_Text), '' for the site's.
	 * @return string
	 */
	public static function match_line( array $data, $for_shop, $lang = '' ) {
		$match = isset( $data['order_match'] ) ? $data['order_match'] : '';
		if ( 'latest' === $match ) {
			return $for_shop
				/* translators: %s: order number */
				? sprintf( __( 'No order number was given. The withdrawal was matched to the latest order for this email address (%s). Please check with the customer if they have several orders.', 'shopproof' ), $data['order'] )
				/* translators: %s: order number */
				: sprintf( Shopproof_Shopper_Text::get( 'No order number was given, so your withdrawal was matched to your latest order, %s. If you meant another order, please reply to this email with its number.', __( 'No order number was given, so your withdrawal was matched to your latest order, %s. If you meant another order, please reply to this email with its number.', 'shopproof' ), $lang ), $data['order'] );
		}
		if ( 'none' === $match && '' === $data['order'] ) {
			return $for_shop
				? __( 'No order number was given and no order matches this email address. Please ask the customer which order they mean.', 'shopproof' )
				: Shopproof_Shopper_Text::get( 'No order number was given and no order was found for this email address. Please reply to this email with your order number.', __( 'No order number was given and no order was found for this email address. Please reply to this email with your order number.', 'shopproof' ), $lang );
		}
		if ( 'link' === $match && $for_shop ) {
			return __( 'The customer used the withdrawal link from their order email or account, so the order is certain.', 'shopproof' );
		}
		return '';
	}

	/**
	 * The order the customer means, when the number and billing email match.
	 *
	 * @param string $number Order number as typed, for example "#1001".
	 * @param string $email  Customer email.
	 * @return WC_Order|null
	 */
	public static function find_order( $number, $email ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return null;
		}
		$id = absint( ltrim( $number, "# \t" ) );
		if ( $id <= 0 ) {
			return null;
		}
		$order = wc_get_order( $id );
		if ( ! $order instanceof WC_Order ) {
			return null;
		}
		return strtolower( $order->get_billing_email() ) === strtolower( $email ) ? $order : null;
	}

	/**
	 * The withdrawal's content as lines of text, for the emails and the admin screen.
	 *
	 * @param array<string,string> $data Withdrawal data.
	 * @param string               $lang Customer's language (Shopproof_Shopper_Text), '' for the site's.
	 * @return string
	 */
	public static function summary( array $data, $lang = '' ) {
		$lines = array(
			Shopproof_Shopper_Text::get( 'Name', __( 'Name', 'shopproof' ), $lang ) . ': ' . $data['name'],
			Shopproof_Shopper_Text::get( 'Email address', __( 'Email address', 'shopproof' ), $lang ) . ': ' . $data['email'],
			Shopproof_Shopper_Text::get( 'Order number', __( 'Order number', 'shopproof' ), $lang ) . ': ' . ( '' !== $data['order'] ? $data['order'] : Shopproof_Shopper_Text::get( 'not given', __( 'not given', 'shopproof' ), $lang ) ),
		);
		if ( '' !== $data['order_date'] ) {
			$lines[] = Shopproof_Shopper_Text::get( 'Order date', __( 'Order date', 'shopproof' ), $lang ) . ': ' . $data['order_date'];
		}
		$lines[] = Shopproof_Shopper_Text::get( 'Items', __( 'Items', 'shopproof' ), $lang ) . ': ' . ( '' !== $data['items'] ? $data['items'] : Shopproof_Shopper_Text::get( 'the whole order', __( 'the whole order', 'shopproof' ), $lang ) );
		if ( isset( $data['details'] ) && '' !== $data['details'] ) {
			$lines[] = Shopproof_Shopper_Text::get( 'Additional information', __( 'Additional information', 'shopproof' ), $lang ) . ': ' . $data['details'];
		}
		return implode( "\n", $lines );
	}

	/**
	 * The line with the date and time a withdrawal arrived, for the emails.
	 *
	 * @param array<string,string> $data Withdrawal data.
	 * @param string               $lang Customer's language (Shopproof_Shopper_Text), '' for the site's.
	 * @return string
	 */
	public static function received_line( array $data, $lang = '' ) {
		list( $date, $time ) = self::when( $data );
		/* translators: 1: date, 2: time */
		return sprintf( Shopproof_Shopper_Text::get( 'Withdrawal received on %1$s at %2$s.', __( 'Withdrawal received on %1$s at %2$s.', 'shopproof' ), $lang ), $date, $time );
	}

	/**
	 * Date and time a withdrawal arrived, in the shop's formats.
	 *
	 * @param array<string,string> $data Withdrawal data.
	 * @return array{0:string,1:string}
	 */
	private static function when( array $data ) {
		$when = strtotime( $data['received_at'] );
		return array(
			(string) wp_date( Shopproof_Settings::text_option( 'date_format', 'Y-m-d' ), false === $when ? null : $when ),
			(string) wp_date( Shopproof_Settings::text_option( 'time_format', 'H:i' ), false === $when ? null : $when ),
		);
	}

	/**
	 * Acknowledgement to the customer on a durable medium (email), with content, date and time,
	 * and a copy to the shop that says whether the acknowledgement went out.
	 *
	 * @param string               $reference  Withdrawal reference.
	 * @param array<string,string> $data       Withdrawal data.
	 * @param string               $status_url Customer's status page, or ''.
	 * @return bool Whether the customer's acknowledgement was handed to the mail system.
	 */
	private static function send_emails( $reference, array $data, $status_url = '' ) {
		$sent = self::send_receipt( $reference, $data, $status_url );
		if ( null !== Shopproof_Emails::send_shop_copy( $data + array( 'reference' => $reference ), $sent ) ) {
			return $sent;
		}
		$shop_mail = Shopproof_Settings::contact_email();
		if ( ! is_email( $shop_mail ) ) {
			return $sent;
		}
		list( $date, $time ) = self::when( $data );
		$summary             = self::summary( $data );
		$shop_match          = self::match_line( $data, true );
		$note                = $sent
			? __( 'The customer has been sent an acknowledgement. See WooCommerce > Withdrawals.', 'shopproof' )
			: __( 'Important: the acknowledgement email to the customer could not be sent. Please send it yourself, or use "Send the acknowledgement again" on the withdrawal under WooCommerce > Withdrawals. The customer should get it without delay.', 'shopproof' );
		wp_mail(
			$shop_mail,
			$sent
				/* translators: %s: reference */
				? sprintf( __( 'New withdrawal %s', 'shopproof' ), $reference )
				/* translators: %s: reference */
				: sprintf( __( 'New withdrawal %s: acknowledgement not sent', 'shopproof' ), $reference ),
			sprintf(
				/* translators: 1: date, 2: time, 3: withdrawal details, 4: whether the customer was sent an acknowledgement */
				__( "A customer withdrew on %1\$s at %2\$s.\n\n%3\$s\n\n%4\$s", 'shopproof' ),
				$date,
				$time,
				'' === $shop_match ? $summary : $summary . "\n\n" . $shop_match,
				$note
			),
			array( 'Reply-To: ' . $data['email'] )
		);
		return $sent;
	}

	/**
	 * The acknowledgement email to the customer.
	 *
	 * @param string               $reference  Withdrawal reference.
	 * @param array<string,string> $data       Withdrawal data.
	 * @param string               $status_url Customer's status page, or ''.
	 * @return bool Whether wp_mail() accepted it.
	 */
	private static function send_receipt( $reference, array $data, $status_url = '' ) {
		$woo = Shopproof_Emails::send_receipt( array( 'reference' => $reference ) + $data, $status_url );
		if ( null !== $woo ) {
			return $woo;
		}
		$shop                = wp_specialchars_decode( Shopproof_Settings::text_option( 'blogname' ), ENT_QUOTES );
		$shop_mail           = Shopproof_Settings::contact_email();
		list( $date, $time ) = self::when( $data );
		$summary             = self::summary( $data );

		$customer_body = sprintf(
			/* translators: 1: customer name, 2: shop name, 3: date, 4: time, 5: withdrawal details, 6: reference */
			__( "Hello %1\$s,\n\n%2\$s received your withdrawal on %3\$s at %4\$s.\n\n%5\$s\n\nReference: %6\$s\n\nThis email confirms that your withdrawal was received. %2\$s will check it and contact you about the next steps.", 'shopproof' ),
			$data['name'],
			$shop,
			$date,
			$time,
			$summary,
			$reference
		);
		$customer_match = self::match_line( $data, false );
		if ( '' !== $customer_match ) {
			$customer_body .= "\n\n" . $customer_match;
		}
		if ( '' !== $status_url ) {
			/* translators: %s: link to the customer's status page */
			$customer_body .= "\n\n" . sprintf( __( 'Follow your withdrawal (received, return arrived, refund sent): %s', 'shopproof' ), $status_url );
		}
		$return_line = Shopproof_Returns::customer_email_line();
		if ( '' !== $return_line ) {
			$customer_body .= "\n\n" . $return_line;
		}
		// The opt-in credit line, last.
		$credit = Shopproof_Credit_Line::plain();
		if ( '' !== $credit ) {
			$customer_body .= "\n\n" . $credit;
		}
		return (bool) wp_mail(
			$data['email'],
			/* translators: 1: shop name, 2: reference */
			sprintf( __( '%1$s: we received your withdrawal (%2$s)', 'shopproof' ), $shop, $reference ),
			$customer_body,
			is_email( $shop_mail ) ? array( 'Reply-To: ' . $shop_mail ) : array()
		);
	}

	/**
	 * Whether the acknowledgement went out: yes, no, or '' for records from before 0.16.1.
	 *
	 * @param int $post_id Record.
	 * @return string
	 */
	public static function receipt_state( $post_id ) {
		$state = get_post_meta( $post_id, self::META_RECEIPT, true );
		return 'yes' === $state || 'no' === $state ? $state : '';
	}

	/**
	 * Warning text for a record whose acknowledgement could not be sent.
	 *
	 * @return string
	 */
	private static function receipt_warning() {
		return __( 'Acknowledgement email could not be sent: send it yourself.', 'shopproof' );
	}

	/**
	 * Link that sends the acknowledgement again, with a nonce.
	 *
	 * @param int $post_id Record.
	 * @return string
	 */
	private static function resend_url( $post_id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::RESEND_ACTION . '&withdrawal=' . $post_id ), self::RESEND_ACTION . '_' . $post_id );
	}

	/**
	 * Send the acknowledgement again from the withdrawal screen.
	 *
	 * @return void
	 */
	public static function handle_resend() {
		$id = isset( $_GET['withdrawal'] ) && is_string( $_GET['withdrawal'] ) ? absint( $_GET['withdrawal'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below with the id.
		if ( $id <= 0 || self::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::RESEND_ACTION . '_' . $id );
		$data = self::data( $id );
		$sent = is_email( $data['email'] ) && self::send_receipt( $data['reference'], $data, Shopproof_Status::url_for( $id ) );
		update_post_meta( $id, self::META_RECEIPT, $sent ? 'yes' : 'no' );
		$back = get_edit_post_link( $id, 'url' );
		wp_safe_redirect( add_query_arg( 'shopproof_receipt', $sent ? 'sent' : 'failed', is_string( $back ) ? $back : admin_url() ) );
		exit;
	}

	/**
	 * Result of a resend, on the withdrawal screen.
	 *
	 * @return void
	 */
	public static function receipt_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$result = isset( $_GET['shopproof_receipt'] ) && is_string( $_GET['shopproof_receipt'] ) ? sanitize_key( wp_unslash( $_GET['shopproof_receipt'] ) ) : '';
		if ( ! $screen || self::POST_TYPE !== $screen->post_type || '' === $result || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		if ( 'sent' === $result ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Acknowledgement email sent again.', 'shopproof' ) . '</p></div>';
		} else {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The acknowledgement email could still not be sent. Check your site\'s email setup, or send it to the customer yourself.', 'shopproof' ) . '</p></div>';
		}
	}

	/**
	 * Add the Acknowledgement column at the end of the list.
	 *
	 * @param array<string,string> $columns Columns.
	 * @return array<string,string>
	 */
	public static function add_receipt_column( $columns ) {
		$columns['shopproof_receipt'] = __( 'Acknowledgement', 'shopproof' );
		return $columns;
	}

	/**
	 * Render the Acknowledgement column.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Record.
	 * @return void
	 */
	public static function render_receipt_column( $column, $post_id ) {
		if ( 'shopproof_receipt' !== $column ) {
			return;
		}
		$state = self::receipt_state( (int) $post_id );
		if ( 'no' === $state ) {
			echo '<strong>' . esc_html( self::receipt_warning() ) . '</strong>';
		} elseif ( 'yes' === $state ) {
			esc_html_e( 'Sent by email', 'shopproof' );
		} else {
			echo '&ndash;';
		}
	}

	/**
	 * Stored data for a record.
	 *
	 * @param int $post_id Record.
	 * @return array<string,string>
	 */
	public static function data( $post_id ) {
		$data = array();
		foreach ( array_merge( array( 'reference' ), self::FIELDS ) as $field ) {
			$value          = get_post_meta( $post_id, self::META_PREFIX . $field, true );
			$data[ $field ] = is_string( $value ) ? $value : '';
		}
		return $data;
	}

	/**
	 * Show the withdrawal on its admin screen.
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		add_meta_box(
			'shopproof-withdrawal',
			__( 'Withdrawal', 'shopproof' ),
			static function ( $post ) {
				if ( ! $post instanceof WP_Post ) {
					return;
				}
				$data = self::data( $post->ID );
				echo '<p style="white-space:pre-line">' . esc_html( self::summary( $data ) ) . '</p>';
				/* translators: %s: date and time in UTC */
				echo '<p>' . esc_html( sprintf( __( 'Received (UTC): %s', 'shopproof' ), $data['received_at'] ) ) . '</p>';
				if ( '' !== $data['order_id'] && function_exists( 'wc_get_order' ) ) {
					$order = wc_get_order( (int) $data['order_id'] );
					if ( $order instanceof WC_Order ) {
						echo '<p><a href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html__( 'Open the order', 'shopproof' ) . '</a></p>';
						Shopproof_Business_Hint::render( $order );
					}
				}
				$returns = Shopproof_Returns::status_text( $post->ID );
				if ( '' !== $returns ) {
					echo '<p>' . esc_html( $returns ) . '</p>';
				}
				$receipt = self::receipt_state( $post->ID );
				if ( 'no' === $receipt ) {
					echo '<div class="notice notice-error inline"><p><strong>' . esc_html( self::receipt_warning() ) . '</strong> ' . esc_html__( 'The customer must get an acknowledgement on a durable medium, such as email, without delay.', 'shopproof' ) . '</p>';
					echo '<p><a class="button" href="' . esc_url( self::resend_url( $post->ID ) ) . '">' . esc_html__( 'Send the acknowledgement again', 'shopproof' ) . '</a></p></div>';
				} elseif ( 'yes' === $receipt ) {
					echo '<p>' . esc_html__( 'Acknowledgement email sent to the customer.', 'shopproof' ) . '</p>';
				}
			},
			self::POST_TYPE,
			'normal'
		);
	}

	/**
	 * Records for an email address.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page number, from 1.
	 * @return list<int>
	 */
	private static function ids_for_email( $email, $page ) {
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 50,
				'paged'          => max( 1, $page ),
				'meta_key'       => self::META_PREFIX . 'email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return array_values( array_map( 'intval', $ids ) );
	}

	/**
	 * Register the personal data exporter.
	 *
	 * @param array<string,mixed> $exporters Exporters.
	 * @return array<string,mixed>
	 */
	public static function register_exporter( $exporters ) {
		$exporters['shopproof-withdrawals'] = array(
			'exporter_friendly_name' => __( 'Shopproof withdrawals', 'shopproof' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	/**
	 * Register the personal data eraser.
	 *
	 * @param array<string,mixed> $erasers Erasers.
	 * @return array<string,mixed>
	 */
	public static function register_eraser( $erasers ) {
		$erasers['shopproof-withdrawals'] = array(
			'eraser_friendly_name' => __( 'Shopproof withdrawals', 'shopproof' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	/**
	 * Export withdrawals for an email address.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array{data:list<array<string,mixed>>,done:bool}
	 */
	public static function export( $email, $page = 1 ) {
		$ids   = self::ids_for_email( $email, (int) $page );
		$items = array_map( array( __CLASS__, 'export_item' ), $ids );
		return array(
			'data' => $items,
			'done' => count( $ids ) < 50,
		);
	}

	/**
	 * One record in the personal data export.
	 *
	 * @param int $id Record.
	 * @return array<string,mixed>
	 */
	private static function export_item( $id ) {
		$data     = self::data( $id );
		$fields   = array(
			array(
				'name'  => __( 'Reference', 'shopproof' ),
				'value' => $data['reference'],
			),
			array(
				'name'  => __( 'Received (UTC)', 'shopproof' ),
				'value' => $data['received_at'],
			),
			array(
				'name'  => __( 'Details', 'shopproof' ),
				'value' => self::summary( $data ),
			),
		);
		$fields[] = array(
			'name'  => __( 'Status', 'shopproof' ),
			'value' => Shopproof_Status::labels()[ Shopproof_Status::state( $id ) ],
		);
		// Dates the shop entered for the deadline clock.
		$dates = array(
			Shopproof_Withdrawal_Clock::DELIVERED => __( 'Delivered on', 'shopproof' ),
			Shopproof_Withdrawal_Clock::REFUNDED  => __( 'Refund paid on', 'shopproof' ),
			Shopproof_Services::START             => __( 'Service started on', 'shopproof' ),
			Shopproof_Services::END               => __( 'Service ends on', 'shopproof' ),
			Shopproof_Services::DONE              => __( 'Fully provided on', 'shopproof' ),
		);
		foreach ( $dates as $key => $label ) {
			$value = Shopproof_Withdrawal_Clock::clean_date( get_post_meta( $id, $key, true ) );
			if ( '' !== $value ) {
				$fields[] = array(
					'name'  => $label,
					'value' => $value,
				);
			}
		}
		return array(
			'group_id'    => 'shopproof-withdrawals',
			'group_label' => __( 'Withdrawals', 'shopproof' ),
			'item_id'     => 'shopproof-withdrawal-' . $id,
			'data'        => $fields,
		);
	}

	/**
	 * Erase withdrawals for an email address.
	 *
	 * Withdrawal records are evidence the shop may have to keep. They are removed only when the
	 * shop runs an erasure request, which is the shop's decision to make.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array{items_removed:bool,items_retained:bool,messages:list<string>,done:bool}
	 */
	public static function erase( $email, $page = 1 ) {
		unset( $page );
		// Always page 1: deleting shifts the remaining records forward.
		$ids = self::ids_for_email( $email, 1 );
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
		return array(
			'items_removed'  => count( $ids ) > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $ids ) < 50,
		);
	}
}
