<?php
/**
 * Status page for customers: the acknowledgement email links to a page that shows where their
 * withdrawal stands (received, return arrived, refund sent). The shop moves the status on the
 * withdrawal's admin screen; a WooCommerce refund that refunds the whole matched order marks it as
 * refunded. A partial refund leaves the status alone, since it may not cover what is owed.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Withdrawal status for customers.
 */
class Shopproof_Status {

	const STATES       = array( 'received', 'return_arrived', 'refund_sent' );
	const META_STATE   = '_shopproof_status';
	const META_TIMES   = '_shopproof_status_times';
	const META_KEY     = '_shopproof_status_key';
	const QUERY_REF    = 'shopproof_withdrawal';
	const QUERY_KEY    = 'shopproof_key';
	const ADMIN_ACTN   = 'shopproof_withdrawal_status';
	const ORDER_ACTION = 'shopproof_return_arrived';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . Shopproof_Withdrawals::POST_TYPE, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'admin_post_' . self::ADMIN_ACTN, array( __CLASS__, 'save' ) );
		add_action( 'woocommerce_order_fully_refunded', array( __CLASS__, 'order_refunded' ), 10, 1 );
		add_action( 'woocommerce_order_partially_refunded', array( __CLASS__, 'order_partly_refunded' ), 10, 1 );
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'order_actions' ), 10, 2 );
		add_action( 'woocommerce_order_action_' . self::ORDER_ACTION, array( __CLASS__, 'order_return_arrived' ), 10, 1 );
		add_action( 'template_redirect', array( __CLASS__, 'private_page_headers' ) );
	}

	/**
	 * Step names, in order.
	 *
	 * @param string $lang Customer's language (Shopproof_Shopper_Text), '' for the site's.
	 * @return array<string,string>
	 */
	public static function labels( $lang = '' ) {
		return array(
			'received'       => Shopproof_Shopper_Text::get( 'Withdrawal received', __( 'Withdrawal received', 'shopproof' ), $lang ),
			'return_arrived' => Shopproof_Shopper_Text::get( 'Return arrived at the shop', __( 'Return arrived at the shop', 'shopproof' ), $lang ),
			'refund_sent'    => Shopproof_Shopper_Text::get( 'Refund sent', __( 'Refund sent', 'shopproof' ), $lang ),
		);
	}

	/**
	 * Start the status for a new withdrawal and return the customer's link to it ('' when the shop
	 * has no withdrawal page to show it on).
	 *
	 * @param int    $post_id     Withdrawal record.
	 * @param string $reference   Withdrawal reference.
	 * @param string $received_at Time received, ISO 8601.
	 * @return string
	 */
	public static function start( $post_id, $reference, $received_at ) {
		$key = wp_generate_password( 32, false, false );
		update_post_meta( $post_id, self::META_KEY, $key );
		update_post_meta( $post_id, self::META_STATE, 'received' );
		update_post_meta( $post_id, self::META_TIMES, array( 'received' => $received_at ) );
		return self::url( $reference, $key );
	}

	/**
	 * The customer's link for a reference and key.
	 *
	 * @param string $reference Withdrawal reference.
	 * @param string $key       Secret key.
	 * @return string
	 */
	public static function url( $reference, $key ) {
		$page = Shopproof_Settings::withdrawal_url();
		if ( '' === $page || '' === $key ) {
			return '';
		}
		return add_query_arg(
			array(
				self::QUERY_REF => rawurlencode( $reference ),
				self::QUERY_KEY => rawurlencode( $key ),
			),
			$page
		);
	}

	/**
	 * The customer's link for a stored withdrawal, or ''.
	 *
	 * @param int $post_id Withdrawal record.
	 * @return string
	 */
	public static function url_for( $post_id ) {
		$key = get_post_meta( $post_id, self::META_KEY, true );
		$ref = get_post_meta( $post_id, Shopproof_Withdrawals::META_PREFIX . 'reference', true );
		return is_string( $key ) && is_string( $ref ) ? self::url( $ref, $key ) : '';
	}

	/**
	 * Current state of a withdrawal.
	 *
	 * @param int $post_id Withdrawal record.
	 * @return string
	 */
	public static function state( $post_id ) {
		$state = get_post_meta( $post_id, self::META_STATE, true );
		return is_string( $state ) && in_array( $state, self::STATES, true ) ? $state : 'received';
	}

	/**
	 * Times each step was reached, ISO 8601.
	 *
	 * @param int $post_id Withdrawal record.
	 * @return array<string,string>
	 */
	public static function times( $post_id ) {
		$times = get_post_meta( $post_id, self::META_TIMES, true );
		$out   = array();
		if ( is_array( $times ) ) {
			foreach ( self::STATES as $state ) {
				if ( isset( $times[ $state ] ) && is_string( $times[ $state ] ) ) {
					$out[ $state ] = $times[ $state ];
				}
			}
		}
		return $out;
	}

	/**
	 * Move a withdrawal to a state. Going back clears the times of the later steps.
	 *
	 * @param int    $post_id Withdrawal record.
	 * @param string $state   New state.
	 * @param string $source  Who moved it: 'shop' (the merchant, in Shopproof), 'order_refund' (a
	 *                        refund on the WooCommerce order) or 'order_action' (the order's
	 *                        "Order actions" shortcut). Recorded in the proof log.
	 * @return bool Whether the state changed.
	 */
	public static function set( $post_id, $state, $source = 'shop' ) {
		if ( ! in_array( $state, self::STATES, true ) || self::state( $post_id ) === $state ) {
			return false;
		}
		$index = (int) array_search( $state, self::STATES, true );
		$times = self::times( $post_id );
		foreach ( self::STATES as $i => $name ) {
			if ( $i > $index ) {
				unset( $times[ $name ] );
			}
		}
		$times[ $state ] = gmdate( 'c' );
		update_post_meta( $post_id, self::META_STATE, $state );
		update_post_meta( $post_id, self::META_TIMES, $times );

		/**
		 * Fires when a withdrawal's status changes.
		 *
		 * @param int    $post_id Withdrawal record.
		 * @param string $state   New state.
		 * @param string $source  Who moved it (see set()).
		 */
		do_action( 'shopproof_withdrawal_status_changed', $post_id, $state, $source );
		return true;
	}

	/**
	 * A WooCommerce refund of the whole matched order means the refund was sent. WooCommerce calls
	 * this when the refunds on an order reach its total; the order is checked again so a call for
	 * a partial refund changes nothing.
	 *
	 * @param int $order_id Order.
	 * @return void
	 */
	public static function order_refunded( $order_id ) {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $order_id ) ) : null;
		if ( ! $order instanceof WC_Order || ! Shopproof_Withdrawal_Clock::order_fully_refunded( $order ) ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'      => Shopproof_Withdrawals::POST_TYPE,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 20,
				'meta_key'       => Shopproof_Withdrawals::META_PREFIX . 'order_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => (string) absint( $order_id ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		foreach ( $ids as $id ) {
			self::set( (int) $id, 'refund_sent', 'order_refund' );
		}
	}

	/**
	 * A partial WooCommerce refund that gives back every item a withdrawal names (by name and
	 * quantity, since the withdrawal arrived) means that withdrawal's refund was sent. Other
	 * partial refunds leave the status alone: they may not cover what is owed.
	 *
	 * @param int $order_id Order.
	 * @return void
	 */
	public static function order_partly_refunded( $order_id ) {
		foreach ( self::records_for_order( absint( $order_id ) ) as $id ) {
			if ( 'refund_sent' !== self::state( $id ) && Shopproof_Withdrawal_Clock::withdrawn_items_refunded( $id ) ) {
				self::set( $id, 'refund_sent', 'order_refund' );
			}
		}
	}

	/**
	 * A shortcut in the order's "Order actions" list (gap audit 22 Nov 2026, gap 8): when a
	 * withdrawal for this order still waits for the goods, the merchant can set "Return arrived"
	 * right where they check the parcel in, without opening the withdrawal. WooCommerce has no
	 * returns status of its own, so this stays a step the merchant takes.
	 *
	 * @param mixed $actions Order actions.
	 * @param mixed $order   Order (WooCommerce 7.5 and later pass it).
	 * @return mixed
	 */
	public static function order_actions( $actions, $order = null ) {
		if ( ! is_array( $actions ) ) {
			return $actions;
		}
		if ( ! $order instanceof WC_Order ) {
			global $theorder;
			$order = $theorder;
		}
		if ( $order instanceof WC_Order && array() !== self::waiting_for_goods( $order->get_id() ) ) {
			$actions[ self::ORDER_ACTION ] = __( 'Shopproof: the returned goods arrived (withdrawal)', 'shopproof' );
		}
		return $actions;
	}

	/**
	 * Run the order action: each withdrawal for the order still at "Received" moves to "Return
	 * arrived" (with the customer's email when it is on). Withdrawals further along stay.
	 *
	 * @param mixed $order Order.
	 * @return void
	 */
	public static function order_return_arrived( $order ) {
		if ( ! $order instanceof WC_Order || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$ids = self::waiting_for_goods( $order->get_id() );
		foreach ( $ids as $id ) {
			self::set( $id, 'return_arrived', 'order_action' );
		}
		if ( array() !== $ids ) {
			$order->add_order_note(
				/* translators: %d: number of withdrawals */
				sprintf( _n( 'Shopproof: %d withdrawal set to "Return arrived".', 'Shopproof: %d withdrawals set to "Return arrived".', count( $ids ), 'shopproof' ), count( $ids ) )
			);
		}
	}

	/**
	 * Withdrawals for an order that are still at "Received".
	 *
	 * @param int $order_id Order.
	 * @return array<int,int>
	 */
	public static function waiting_for_goods( $order_id ) {
		return array_values(
			array_filter(
				self::records_for_order( absint( $order_id ) ),
				static function ( $id ) {
					return 'received' === self::state( $id );
				}
			)
		);
	}

	/**
	 * Withdrawal records matched to an order.
	 *
	 * @param int $order_id Order.
	 * @return array<int,int>
	 */
	private static function records_for_order( $order_id ) {
		$ids = get_posts(
			array(
				'post_type'      => Shopproof_Withdrawals::POST_TYPE,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 20,
				'meta_key'       => Shopproof_Withdrawals::META_PREFIX . 'order_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => (string) $order_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return array_map( 'intval', $ids );
	}

	/**
	 * The withdrawal a status link points to, or 0.
	 *
	 * @param string $reference Reference from the link.
	 * @param string $key       Key from the link.
	 * @return int
	 */
	public static function find( $reference, $key ) {
		if ( '' === $reference || strlen( $key ) < 20 ) {
			return 0;
		}
		$ids = get_posts(
			array(
				'post_type'      => Shopproof_Withdrawals::POST_TYPE,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'meta_key'       => Shopproof_Withdrawals::META_PREFIX . 'reference', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $reference, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( array() === $ids ) {
			return 0;
		}
		$id     = (int) $ids[0];
		$stored = get_post_meta( $id, self::META_KEY, true );
		return is_string( $stored ) && '' !== $stored && hash_equals( $stored, $key ) ? $id : 0;
	}

	/**
	 * Reference and key from the current request, or null when it is no status link.
	 *
	 * @return array{0:string,1:string}|null
	 */
	private static function from_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a link from an email; the key is the check.
		if ( ! isset( $_GET[ self::QUERY_REF ], $_GET[ self::QUERY_KEY ] ) ) {
			return null;
		}
		$ref = wp_unslash( $_GET[ self::QUERY_REF ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked against a pattern below.
		$key = wp_unslash( $_GET[ self::QUERY_KEY ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked against a pattern below.
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$ref = is_string( $ref ) && 1 === preg_match( '/^W-[A-Z0-9]{8}$/', strtoupper( $ref ) ) ? strtoupper( $ref ) : '';
		$key = is_string( $key ) && 1 === preg_match( '/^[A-Za-z0-9]{20,64}$/', $key ) ? $key : '';
		return array( $ref, $key );
	}

	/**
	 * Status pages are private: not cached, not indexed, and the link is not passed on to other
	 * sites in the Referer header.
	 *
	 * @return void
	 */
	public static function private_page_headers() {
		if ( null === self::from_request() ) {
			return;
		}
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'Referrer-Policy: no-referrer' );
		}
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
	}

	/**
	 * The status page for the withdrawal form shortcode: null when the request is no status link,
	 * else the HTML to show instead of the form.
	 *
	 * @return string|null
	 */
	public static function shortcode_html() {
		$request = self::from_request();
		if ( null === $request ) {
			return null;
		}
		$id = self::find( $request[0], $request[1] );
		if ( 0 === $id ) {
			return '<section class="shopproof shopproof-withdrawal-status"><p>' . esc_html( Shopproof_Shopper_Text::get( 'This status link is not valid. Please use the link from your confirmation email, or contact the shop.', __( 'This status link is not valid. Please use the link from your confirmation email, or contact the shop.', 'shopproof' ), Shopproof_Shopper_Text::lang_for( array() ) ) ) . '</p></section>';
		}
		return self::render( $id );
	}

	/**
	 * Format a stored ISO time in the site's date format.
	 *
	 * @param string $iso Time.
	 * @return string
	 */
	private static function date( $iso ) {
		$when = strtotime( $iso );
		return false === $when ? '' : (string) wp_date( Shopproof_Settings::text_option( 'date_format', 'Y-m-d' ), $when );
	}

	/**
	 * The status page. Server-rendered and theme-styled; no script needed.
	 *
	 * @param int $id Withdrawal record.
	 * @return string
	 */
	public static function render( $id ) {
		$data    = Shopproof_Withdrawals::data( $id );
		$lang    = Shopproof_Shopper_Text::lang_for( $data );
		$state   = self::state( $id );
		$times   = self::times( $id );
		$current = (int) array_search( $state, self::STATES, true );
		$steps   = '';
		foreach ( array_values( self::labels( $lang ) ) as $i => $label ) {
			$name = self::STATES[ $i ];
			$done = $i <= $current;
			$when = $done && isset( $times[ $name ] ) ? self::date( $times[ $name ] ) : '';
			if ( $done ) {
				/* translators: %s: date */
				$detail = '' !== $when ? sprintf( Shopproof_Shopper_Text::get( 'done, %s', __( 'done, %s', 'shopproof' ), $lang ), $when ) : Shopproof_Shopper_Text::get( 'done', __( 'done', 'shopproof' ), $lang );
			} else {
				$detail = Shopproof_Shopper_Text::get( 'not yet', __( 'not yet', 'shopproof' ), $lang );
			}
			$steps .= sprintf(
				'<li%1$s><strong>%2$s</strong>: %3$s</li>',
				$i === $current ? ' aria-current="step"' : '',
				esc_html( $label ),
				esc_html( $detail )
			);
		}
		$lines = '' !== $data['items'] ? preg_split( '/\R/', $data['items'] ) : array( Shopproof_Shopper_Text::get( 'the whole order', __( 'the whole order', 'shopproof' ), $lang ) );
		$items = '';
		foreach ( is_array( $lines ) ? $lines : array() as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$items .= '<li>' . esc_html( $line ) . '</li>';
			}
		}
		$contact = Shopproof_Settings::contact_email();
		$order   = '' !== $data['order']
			/* translators: %s: order number as the customer typed it */
			? sprintf( Shopproof_Shopper_Text::get( 'Order %s. The shop updates this page as your return goes ahead.', __( 'Order %s. The shop updates this page as your return goes ahead.', 'shopproof' ), $lang ), $data['order'] )
			: Shopproof_Shopper_Text::get( 'The shop updates this page as your return goes ahead.', __( 'The shop updates this page as your return goes ahead.', 'shopproof' ), $lang );
		$question = is_email( $contact )
			/* translators: %s: shop email address */
			? sprintf( Shopproof_Shopper_Text::get( 'Questions? Reply to your confirmation email or write to %s.', __( 'Questions? Reply to your confirmation email or write to %s.', 'shopproof' ), $lang ), $contact )
			: Shopproof_Shopper_Text::get( 'Questions? Reply to your confirmation email.', __( 'Questions? Reply to your confirmation email.', 'shopproof' ), $lang );

		return sprintf(
			'<section class="shopproof shopproof-withdrawal-status"%7$s aria-labelledby="shopproof-status-heading"><h2 id="shopproof-status-heading">%1$s</h2><p>%2$s</p><ol class="shopproof-status-steps">%3$s</ol><h3>%4$s</h3><ul>%5$s</ul><p>%6$s</p>%8$s</section>',
			/* translators: %s: withdrawal reference */
			esc_html( sprintf( Shopproof_Shopper_Text::get( 'Your withdrawal %s', __( 'Your withdrawal %s', 'shopproof' ), $lang ), $data['reference'] ) ),
			esc_html( $order ),
			$steps,
			esc_html( Shopproof_Shopper_Text::get( 'Items', __( 'Items', 'shopproof' ), $lang ) ),
			$items,
			esc_html( $question ),
			// The page may be in another language than the customer's: mark the part (WCAG 3.1.2).
			'' !== $lang ? ' lang="' . esc_attr( $lang ) . '"' : '',
			// The opt-in credit line, last (escaped in Shopproof_Credit_Line::html()).
			Shopproof_Credit_Line::html( $lang )
		);
	}

	/**
	 * Status box on the withdrawal's admin screen. Each step has a link (with a nonce) to
	 * admin-post.php, so WordPress's own post saving never touches the private record.
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		add_meta_box(
			'shopproof-withdrawal-status',
			__( 'Customer status page', 'shopproof' ),
			array( __CLASS__, 'meta_box' ),
			Shopproof_Withdrawals::POST_TYPE,
			'side'
		);
	}

	/**
	 * Meta box content.
	 *
	 * @param mixed $post Post.
	 * @return void
	 */
	public static function meta_box( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$state = self::state( $post->ID );
		$times = self::times( $post->ID );
		echo '<p>' . esc_html__( 'The customer sees this on the page linked from their confirmation email. A WooCommerce refund of the whole matched order sets "Refund sent" by itself; after a partial refund, set it here once everything owed is refunded.', 'shopproof' ) . '</p>';
		echo '<ol>';
		foreach ( self::labels() as $name => $label ) {
			$when = isset( $times[ $name ] ) ? ' (' . self::date( $times[ $name ] ) . ')' : '';
			if ( $state === $name ) {
				/* translators: %s: status name */
				echo '<li aria-current="step"><strong>' . esc_html( sprintf( __( '%s: current status', 'shopproof' ), $label ) . $when ) . '</strong></li>';
				continue;
			}
			$set = wp_nonce_url(
				admin_url( 'admin-post.php?action=' . self::ADMIN_ACTN . '&withdrawal=' . $post->ID . '&status=' . $name ),
				self::ADMIN_ACTN . '_' . $post->ID
			);
			printf(
				'<li>%1$s<br><a class="button button-small" href="%2$s">%3$s</a></li>',
				esc_html( $label . $when ),
				esc_url( $set ),
				/* translators: %s: status name */
				esc_html( sprintf( __( 'Set to "%s"', 'shopproof' ), $label ) )
			);
		}
		echo '</ol>';
		$url = self::url_for( $post->ID );
		if ( '' !== $url ) {
			echo '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open the customer\'s status page', 'shopproof' ) . '</a></p>';
		}
	}

	/**
	 * Save the status from the meta box.
	 *
	 * @return void
	 */
	public static function save() {
		$id = isset( $_GET['withdrawal'] ) && is_string( $_GET['withdrawal'] ) ? absint( $_GET['withdrawal'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below with the id.
		if ( $id <= 0 || Shopproof_Withdrawals::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ADMIN_ACTN . '_' . $id );
		$state = isset( $_GET['status'] ) && is_string( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		self::set( $id, $state );
		$back = get_edit_post_link( $id, 'url' );
		wp_safe_redirect( is_string( $back ) ? $back : admin_url() );
		exit;
	}
}
