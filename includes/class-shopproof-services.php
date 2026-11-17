<?php
/**
 * Withdrawal for services, subscriptions and bookings (Directive 2011/83/EU).
 *
 * - Each product has a withdrawal type in the product editor: automatic, goods, service, or a
 *   dated leisure, travel, catering, accommodation or car hire service (Art. 16(l): usually no
 *   right of withdrawal). Automatic counts virtual products as services, virtual downloads as
 *   digital content and everything else as goods.
 * - The deadline clock counts an order of only services from the order day (Art. 9(2)(a)) and a
 *   subscription renewal from the subscription's first order (Art. 9(2)(b)(iii)).
 * - On each withdrawal, the box "Service already provided" suggests what the customer pays for
 *   the part provided until the withdrawal arrived (Art. 14(3)), or says they owe nothing when
 *   they did not ask for an early start (Art. 14(4)(a)). The merchant can record the day the
 *   service was fully provided (Art. 16(a)) and cancel a WooCommerce Subscriptions subscription.
 *
 * WooCommerce Subscriptions and WooCommerce Bookings are optional: every call to them is checked
 * first, so the shop works the same without them. Technical help, not legal advice.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Service, subscription and booking withdrawals.
 */
class Shopproof_Services {

	const META_KIND   = '_shopproof_withdrawal_kind';
	const KINDS       = array( 'goods', 'service', 'dated' );
	const NONCE       = 'shopproof_service';
	const CANCEL_ACTN = 'shopproof_cancel_subscription';
	const START       = '_shopproof_service_start';
	const END         = '_shopproof_service_end';
	const SHARE       = '_shopproof_service_share';
	const DONE        = '_shopproof_service_done';
	const BOOKINGS    = array( 'booking', 'accommodation-booking' );

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_field' ), 30 );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		$type = Shopproof_Withdrawals::POST_TYPE;
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_' . $type, array( __CLASS__, 'save' ) );
		add_action( 'admin_post_' . self::CANCEL_ACTN, array( __CLASS__, 'cancel_subscription' ) );
	}

	/**
	 * The withdrawal type the merchant chose for a product: '' (automatic), goods, service or dated.
	 * A variation follows its parent product.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return string
	 */
	public static function chosen_kind( $product ) {
		$main  = self::main_product( $product );
		$value = $main->get_meta( self::META_KIND, true );
		return is_string( $value ) && in_array( $value, self::KINDS, true ) ? $value : '';
	}

	/**
	 * What a product is for withdrawal: goods, service, dated (Art. 16(l)) or digital.
	 *
	 * @param mixed $product Product or variation.
	 * @return string
	 */
	public static function kind_of( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return 'goods';
		}
		$chosen = self::chosen_kind( $product );
		if ( '' !== $chosen ) {
			return $chosen;
		}
		if ( $product->is_virtual() ) {
			return $product->is_downloadable() ? 'digital' : 'service';
		}
		if ( in_array( self::main_product( $product )->get_type(), self::BOOKINGS, true ) ) {
			return 'service';
		}
		return 'goods';
	}

	/**
	 * The parent product of a variation, else the product itself.
	 *
	 * @param WC_Product $product Product.
	 * @return WC_Product
	 */
	private static function main_product( $product ) {
		if ( $product->get_parent_id() > 0 && function_exists( 'wc_get_product' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( $parent instanceof WC_Product ) {
				return $parent;
			}
		}
		return $product;
	}

	/**
	 * What a list of item kinds makes the contract: goods when any item is goods (a contract with
	 * goods and services is a sales contract, Art. 2(5)), dated when every item is a dated
	 * booking, else service (services, digital content or both).
	 *
	 * @param string[] $kinds Item kinds.
	 * @return string goods, service or dated.
	 */
	public static function contract_kind( array $kinds ) {
		if ( array() === $kinds || in_array( 'goods', $kinds, true ) ) {
			return 'goods';
		}
		if ( array() === array_diff( $kinds, array( 'dated' ) ) ) {
			return 'dated';
		}
		return 'service';
	}

	/**
	 * Product line items of an order with their withdrawal kind.
	 *
	 * @param WC_Order $order Order.
	 * @return list<array{item:WC_Order_Item_Product,kind:string}>
	 */
	public static function items( $order ) {
		$out = array();
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof WC_Order_Item_Product ) {
				$out[] = array(
					'item' => $item,
					'kind' => self::kind_of( $item->get_product() ),
				);
			}
		}
		return $out;
	}

	/**
	 * What an order is for withdrawal: goods, service or dated.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function order_kind( $order ) {
		$kinds = array();
		foreach ( self::items( $order ) as $row ) {
			$kinds[] = $row['kind'];
		}
		return self::contract_kind( $kinds );
	}

	/**
	 * Whether an order holds at least one service (not counting dated bookings or downloads).
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function has_service( $order ) {
		foreach ( self::items( $order ) as $row ) {
			if ( 'service' === $row['kind'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The order that started the contract: for a WooCommerce Subscriptions renewal order, the
	 * subscription's first order; else the order itself.
	 *
	 * @param WC_Order $order Order.
	 * @return WC_Order
	 */
	public static function contract_order( $order ) {
		$subscription = self::subscription_for_renewal( $order );
		if ( null !== $subscription && is_callable( array( $subscription, 'get_parent' ) ) ) {
			$parent = call_user_func( array( $subscription, 'get_parent' ) );
			if ( $parent instanceof WC_Order ) {
				return $parent;
			}
		}
		return $order;
	}

	/**
	 * The subscription a renewal order belongs to, or null.
	 *
	 * @param WC_Order $order Order.
	 * @return WC_Order|null A WC_Subscription (which extends WC_Order).
	 */
	private static function subscription_for_renewal( $order ) {
		if ( ! function_exists( 'wcs_order_contains_renewal' ) || ! function_exists( 'wcs_get_subscriptions_for_renewal_order' ) ) {
			return null;
		}
		if ( ! wcs_order_contains_renewal( $order ) ) {
			return null;
		}
		$found = wcs_get_subscriptions_for_renewal_order( $order );
		$first = is_array( $found ) ? reset( $found ) : null;
		return $first instanceof WC_Order ? $first : null;
	}

	/**
	 * The subscription an order started or renewed, or null without WooCommerce Subscriptions.
	 *
	 * @param WC_Order $order Order.
	 * @return WC_Order|null A WC_Subscription.
	 */
	public static function subscription_for( $order ) {
		$renewal = self::subscription_for_renewal( $order );
		if ( null !== $renewal ) {
			return $renewal;
		}
		if ( ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
			return null;
		}
		$found = wcs_get_subscriptions_for_order( $order, array( 'order_type' => array( 'parent' ) ) );
		$first = is_array( $found ) ? reset( $found ) : null;
		return $first instanceof WC_Order ? $first : null;
	}

	/**
	 * A subscription date as a day in the shop's time zone, or ''.
	 *
	 * @param WC_Order $subscription Subscription.
	 * @param string   $which        start, next_payment or end.
	 * @return string Y-m-d.
	 */
	private static function subscription_day( $subscription, $which ) {
		if ( ! is_callable( array( $subscription, 'get_time' ) ) ) {
			return '';
		}
		$time = call_user_func( array( $subscription, 'get_time' ), $which );
		return is_numeric( $time ) && (int) $time > 0 ? self::day( (int) $time ) : '';
	}

	/**
	 * Start and end of the order's WooCommerce Bookings bookings, as Unix times (0 when none).
	 *
	 * @param WC_Order $order Order.
	 * @return array{start:int,end:int}
	 */
	public static function booking_times( $order ) {
		$out = array(
			'start' => 0,
			'end'   => 0,
		);
		if ( ! is_callable( array( 'WC_Booking_Data_Store', 'get_booking_ids_from_order_id' ) ) || ! function_exists( 'get_wc_booking' ) ) {
			return $out;
		}
		$ids = call_user_func( array( 'WC_Booking_Data_Store', 'get_booking_ids_from_order_id' ), $order->get_id() );
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			$booking = is_numeric( $id ) ? get_wc_booking( (int) $id ) : false;
			if ( ! is_object( $booking ) || ! is_callable( array( $booking, 'get_start' ) ) || ! is_callable( array( $booking, 'get_end' ) ) ) {
				continue;
			}
			$start = call_user_func( array( $booking, 'get_start' ) );
			$end   = call_user_func( array( $booking, 'get_end' ) );
			if ( is_numeric( $start ) && (int) $start > 0 && ( 0 === $out['start'] || (int) $start < $out['start'] ) ) {
				$out['start'] = (int) $start;
			}
			if ( is_numeric( $end ) && (int) $end > $out['end'] ) {
				$out['end'] = (int) $end;
			}
		}
		return $out;
	}

	/**
	 * A Unix time as a day in the shop's time zone.
	 *
	 * @param int $time Unix time.
	 * @return string Y-m-d.
	 */
	private static function day( $time ) {
		return ( new DateTimeImmutable( '@' . $time ) )->setTimezone( wp_timezone() )->format( 'Y-m-d' );
	}

	/**
	 * Whether the customer asked for an early start and acknowledged the loss of the right on
	 * this order (both service boxes at checkout).
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function order_has_consent( $order ) {
		return Shopproof_Service_Consent::order_has_consent( $order );
	}

	/**
	 * Facts for the deadline clock (see Shopproof_Withdrawal_Clock::assess()).
	 *
	 * @param WC_Order $order   The contract's first order.
	 * @param int      $post_id Withdrawal record.
	 * @return array{kind?:string,concluded?:string,performed?:string,consent?:bool,exempt?:bool,digital_consent?:bool}
	 */
	public static function clock_facts( $order, $post_id ) {
		$kind = self::order_kind( $order );
		if ( 'dated' === $kind ) {
			return array( 'exempt' => true );
		}
		if ( 'service' !== $kind ) {
			return array();
		}
		$created = $order->get_date_created();
		if ( ! $created ) {
			return array();
		}
		return array(
			'kind'            => 'service',
			'concluded'       => self::day( $created->getTimestamp() ),
			'performed'       => self::performed_day( $order, $post_id ),
			'consent'         => self::order_has_consent( $order ),
			// Only digital content, with the consent and acknowledgement from checkout (Art. 16(m)).
			'digital_consent' => ! self::has_service( $order ) && Shopproof_Digital_Consent::order_has_consent( $order ),
		);
	}

	/**
	 * The day the service was fully provided: what the merchant entered, else the end of the
	 * order's bookings once it has passed, else ''.
	 *
	 * @param WC_Order $order   Order.
	 * @param int      $post_id Withdrawal record.
	 * @return string Y-m-d.
	 */
	public static function performed_day( $order, $post_id ) {
		$entered = Shopproof_Withdrawal_Clock::clean_date( get_post_meta( $post_id, self::DONE, true ) );
		if ( '' !== $entered ) {
			return $entered;
		}
		$times = self::booking_times( $order );
		return $times['end'] > 0 && $times['end'] <= time() ? self::day( $times['end'] ) : '';
	}

	/**
	 * Work out what the customer owes for a service, from plain facts (Art. 14(3) and (4)).
	 *
	 * Facts: price (what the services cost in the order, with tax), consent (early start asked
	 * and acknowledged), received (day the withdrawal arrived), start and end (the service
	 * period, '' when unknown), share (0 to 100 when the merchant entered the part provided,
	 * else null).
	 *
	 * @param array{price:float,consent:bool,received:string,start:string,end:string,share:float|null} $facts Facts.
	 * @return array{state:string,share:float,owed:float,refund:float,days:int,of:int}
	 *         state: no_consent (owes nothing), not_started (owes nothing), share (merchant's
	 *         share), days (time share), unknown (period needed).
	 */
	public static function owed( array $facts ) {
		$price = max( 0.0, $facts['price'] );
		$out   = array(
			'state'  => 'unknown',
			'share'  => 0.0,
			'owed'   => 0.0,
			'refund' => $price,
			'days'   => 0,
			'of'     => 0,
		);
		if ( ! $facts['consent'] ) {
			$out['state'] = 'no_consent';
			return $out;
		}
		if ( null !== $facts['share'] ) {
			$share = min( 100.0, max( 0.0, $facts['share'] ) ) / 100;
			$state = 'share';
		} elseif ( '' !== $facts['start'] && $facts['received'] < $facts['start'] ) {
			$out['state'] = 'not_started';
			return $out;
		} elseif ( '' !== $facts['start'] && '' !== $facts['end'] && $facts['end'] > $facts['start'] ) {
			$of          = Shopproof_Withdrawal_Clock::days_between( $facts['start'], $facts['end'] );
			$days        = min( $of, Shopproof_Withdrawal_Clock::days_between( $facts['start'], $facts['received'] ) );
			$share       = $days / $of;
			$state       = 'days';
			$out['days'] = $days;
			$out['of']   = $of;
		} else {
			return $out;
		}
		$owed          = round( $price * $share, 2 );
		$out['state']  = $state;
		$out['share']  = round( $share * 100, 1 );
		$out['owed']   = $owed;
		$out['refund'] = round( $price - $owed, 2 );
		return $out;
	}

	/**
	 * What the order's services cost, with tax, after any discount.
	 *
	 * @param WC_Order $order Order.
	 * @return float
	 */
	public static function service_price( $order ) {
		$sum = 0.0;
		foreach ( self::items( $order ) as $row ) {
			if ( 'service' === $row['kind'] ) {
				$sum += (float) $row['item']->get_total() + (float) $row['item']->get_total_tax();
			}
		}
		return round( $sum, 2 );
	}

	/**
	 * The service period suggested for the order: bookings first, then the subscription's
	 * current period, else from the order day with no end.
	 *
	 * @param WC_Order $order Order.
	 * @return array{start:string,end:string,source:string} source: booking, subscription or order.
	 */
	public static function suggested_period( $order ) {
		$times = self::booking_times( $order );
		if ( $times['start'] > 0 ) {
			return array(
				'start'  => self::day( $times['start'] ),
				'end'    => $times['end'] > 0 ? self::day( $times['end'] ) : '',
				'source' => 'booking',
			);
		}
		$subscription = self::subscription_for( $order );
		if ( null !== $subscription ) {
			$end = self::subscription_day( $subscription, 'next_payment' );
			return array(
				'start'  => self::subscription_day( $subscription, 'start' ),
				'end'    => '' !== $end ? $end : self::subscription_day( $subscription, 'end' ),
				'source' => 'subscription',
			);
		}
		$created = $order->get_date_created();
		return array(
			'start'  => $created ? self::day( $created->getTimestamp() ) : '',
			'end'    => '',
			'source' => 'order',
		);
	}

	/**
	 * Product editor: the withdrawal type, in the General panel.
	 *
	 * @return void
	 */
	public static function product_field() {
		global $product_object;
		woocommerce_wp_select(
			array(
				'id'          => 'shopproof_withdrawal_kind',
				'label'       => __( 'Right of withdrawal', 'shopproof' ),
				'value'       => $product_object instanceof WC_Product ? self::chosen_kind( $product_object ) : '',
				'options'     => array(
					''        => __( 'Automatic', 'shopproof' ),
					'goods'   => __( 'Goods: 14 days from delivery', 'shopproof' ),
					'service' => __( 'Service: 14 days from the order', 'shopproof' ),
					'dated'   => __( 'Leisure, travel, catering, accommodation or car hire on a fixed date: usually none', 'shopproof' ),
				),
				'description' => __( 'Automatic counts virtual products as services, virtual downloads as digital content and everything else as goods. Choose the fixed date type only for bookings such as an event ticket, a tour, a hotel night or a table on a set day. Technical help, not legal advice.', 'shopproof' ),
				'desc_tip'    => true,
			)
		);
	}

	/**
	 * Save the withdrawal type. WooCommerce checks the nonce and capability before this runs.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the nonce.
		if ( ! isset( $_POST['shopproof_withdrawal_kind'] ) || ! is_string( $_POST['shopproof_withdrawal_kind'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the nonce.
		$value = sanitize_key( wp_unslash( $_POST['shopproof_withdrawal_kind'] ) );
		if ( in_array( $value, self::KINDS, true ) ) {
			$product->update_meta_data( self::META_KIND, $value );
		} else {
			$product->delete_meta_data( self::META_KIND );
		}
	}

	/**
	 * The matched order of a withdrawal record, or null.
	 *
	 * @param int $post_id Withdrawal record.
	 * @return WC_Order|null
	 */
	private static function order_for( $post_id ) {
		$data  = Shopproof_Withdrawals::data( $post_id );
		$order = '' !== $data['order_id'] && function_exists( 'wc_get_order' ) ? wc_get_order( (int) $data['order_id'] ) : null;
		return $order instanceof WC_Order ? $order : null;
	}

	/**
	 * Show the box on withdrawals whose order holds a service.
	 *
	 * @param WP_Post $post Record.
	 * @return void
	 */
	public static function add_meta_box( $post ) {
		$order = $post instanceof WP_Post ? self::order_for( $post->ID ) : null;
		if ( null === $order ) {
			return;
		}
		$contract = self::contract_order( $order );
		if ( ! self::has_service( $contract ) && null === self::subscription_for( $order ) ) {
			return;
		}
		$title = self::has_service( $contract ) ? __( 'Service already provided', 'shopproof' ) : __( 'Subscription', 'shopproof' );
		add_meta_box( 'shopproof-service', $title, array( __CLASS__, 'render_meta_box' ), Shopproof_Withdrawals::POST_TYPE, 'side', 'default' );
	}

	/**
	 * A day in the shop's date format.
	 *
	 * @param string $day Y-m-d.
	 * @return string
	 */
	private static function show_date( $day ) {
		$date = new DateTimeImmutable( $day . ' 12:00:00', wp_timezone() );
		return (string) wp_date( Shopproof_Settings::text_option( 'date_format', 'Y-m-d' ), $date->getTimestamp() );
	}

	/**
	 * An amount in the order's currency, as plain text.
	 *
	 * @param float    $amount Amount.
	 * @param WC_Order $order  Order.
	 * @return string
	 */
	private static function money( $amount, $order ) {
		if ( function_exists( 'wc_price' ) ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
		}
		return number_format( $amount, 2 ) . ' ' . $order->get_currency();
	}

	/**
	 * The amount owed for a stored withdrawal, with the period it used.
	 *
	 * @param int      $post_id  Withdrawal record.
	 * @param WC_Order $contract The contract's first order.
	 * @param string   $received Day the withdrawal arrived.
	 * @return array{owed:array{state:string,share:float,owed:float,refund:float,days:int,of:int},start:string,end:string,share:string,source:string,price:float}
	 */
	public static function owed_for( $post_id, $contract, $received ) {
		$suggested = self::suggested_period( $contract );
		$start     = Shopproof_Withdrawal_Clock::clean_date( get_post_meta( $post_id, self::START, true ) );
		$end       = Shopproof_Withdrawal_Clock::clean_date( get_post_meta( $post_id, self::END, true ) );
		$share     = get_post_meta( $post_id, self::SHARE, true );
		$share     = is_numeric( $share ) ? (string) $share : '';
		$start     = '' !== $start ? $start : $suggested['start'];
		$end       = '' !== $end ? $end : $suggested['end'];
		$price     = self::service_price( $contract );
		if ( 0.0 === $price && 'subscription' === $suggested['source'] ) {
			$price = round( (float) $contract->get_total(), 2 );
		}
		return array(
			'owed'   => self::owed(
				array(
					'price'    => $price,
					'consent'  => self::order_has_consent( $contract ),
					'received' => $received,
					'start'    => $start,
					'end'      => $end,
					'share'    => '' !== $share ? (float) $share : null,
				)
			),
			'start'  => $start,
			'end'    => $end,
			'share'  => $share,
			'source' => $suggested['source'],
			'price'  => $price,
		);
	}

	/**
	 * Render the box.
	 *
	 * @param WP_Post $post Record.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		$order = self::order_for( $post->ID );
		$data  = Shopproof_Withdrawals::data( $post->ID );
		$time  = strtotime( $data['received_at'] );
		if ( null === $order || false === $time ) {
			return;
		}
		$contract = self::contract_order( $order );
		if ( ! self::has_service( $contract ) ) {
			echo '<div class="shopproof-clock-box">';
			self::render_subscription( $post->ID, $order );
			echo '</div>';
			return;
		}
		$received = self::day( $time );
		$calc     = self::owed_for( $post->ID, $contract, $received );
		$owed     = $calc['owed'];
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		echo '<div class="shopproof-clock-box">';

		// A late withdrawal owes no refund (see the deadline clock), so no amount is suggested.
		$clock = Shopproof_Withdrawal_Clock::for_withdrawal( $post->ID );
		if ( null !== $clock && 'late' === $clock['window'] ) {
			echo '<p>' . esc_html__( 'The withdrawal arrived after the withdrawal window, so Shopproof suggests no amount to pay or refund. Before you refuse it, check that the customer was told about the right of withdrawal: if not, the window is up to 12 months longer.', 'shopproof' ) . '</p>';
		} elseif ( 'no_consent' === $owed['state'] ) {
			// Shopproof only knows about requests made with its own service boxes, so a missing
			// record is said as such, never as a fact about what the customer did.
			echo '<p>' . esc_html__( 'Shopproof has no record on this order that the customer asked for the service to start within the 14 days. Without such a request, they owe nothing for what was provided so far: refund the full payment (Directive 2011/83/EU, Article 14(4)).', 'shopproof' ) . '</p>';
			if ( '' === Shopproof_Service_Consent::mode() ) {
				echo '<p>' . esc_html__( 'The service boxes are off under Cart and checkout, so Shopproof did not ask. If the customer made the request another way, for example in writing, check that record before you refund.', 'shopproof' ) . '</p>';
			} else {
				echo '<p>' . esc_html__( 'If the order was placed before the service boxes were on, or the customer made the request another way, check that record before you refund.', 'shopproof' ) . '</p>';
			}
		} else {
			echo '<p>' . esc_html__( 'The customer asked at checkout for the service to start within the 14 days and acknowledged that the right ends once it is fully provided.', 'shopproof' ) . '</p>';
			if ( 'not_started' === $owed['state'] ) {
				echo '<p><strong>' . esc_html__( 'The service had not started when the withdrawal arrived, so the customer owes nothing for it.', 'shopproof' ) . '</strong></p>';
			} elseif ( 'days' === $owed['state'] || 'share' === $owed['state'] ) {
				$basis = 'days' === $owed['state']
					/* translators: 1: days provided, 2: days in the period */
					? sprintf( _n( '%1$d of %2$d day provided', '%1$d of %2$d days provided', $owed['of'], 'shopproof' ), $owed['days'], $owed['of'] )
					/* translators: %s: percentage */
					: sprintf( __( '%s%% provided', 'shopproof' ), number_format_i18n( $owed['share'], 1 ) );
				/* translators: 1: amount the customer pays, 2: what the part provided is based on */
				echo '<p><strong>' . esc_html( sprintf( __( 'Suggested amount the customer pays: %1$s (%2$s).', 'shopproof' ), self::money( $owed['owed'], $contract ), $basis ) ) . '</strong></p>';
				/* translators: 1: suggested refund, 2: price of the services */
				echo '<p>' . esc_html( sprintf( __( 'Suggested refund for the service: %1$s of %2$s.', 'shopproof' ), self::money( $owed['refund'], $contract ), self::money( $calc['price'], $contract ) ) ) . '</p>';
			} else {
				echo '<p>' . esc_html__( 'Enter when the service started and when it ends, or the part already provided, to see the suggested amount.', 'shopproof' ) . '</p>';
			}
			echo '<p class="description">' . esc_html__( 'The amount is in proportion to what was provided until the withdrawal arrived, compared with the whole contract. If the price is excessive, the market value of what was provided counts instead (Article 14(3)).', 'shopproof' ) . '</p>';
		}//end if

		$sources = array(
			'booking'      => __( 'Taken from the booking.', 'shopproof' ),
			'subscription' => __( 'Taken from the subscription\'s current period.', 'shopproof' ),
			'order'        => '',
		);
		echo '<label for="shopproof-service-start">' . esc_html__( 'Service started on', 'shopproof' ) . '</label>';
		echo '<input type="date" id="shopproof-service-start" name="shopproof_service_start" value="' . esc_attr( $calc['start'] ) . '">';
		echo '<label for="shopproof-service-end">' . esc_html__( 'Service ends on', 'shopproof' ) . '</label>';
		echo '<input type="date" id="shopproof-service-end" name="shopproof_service_end" value="' . esc_attr( $calc['end'] ) . '" aria-describedby="shopproof-service-period-help">';
		echo '<p class="description" id="shopproof-service-period-help">' . esc_html( trim( $sources[ $calc['source'] ] . ' ' . __( 'For a service with a set length, such as a course or a membership.', 'shopproof' ) ) ) . '</p>';
		echo '<label for="shopproof-service-share">' . esc_html__( 'Or part provided, in %', 'shopproof' ) . '</label>';
		echo '<input type="number" min="0" max="100" step="0.1" id="shopproof-service-share" name="shopproof_service_share" value="' . esc_attr( $calc['share'] ) . '" aria-describedby="shopproof-service-share-help">';
		echo '<p class="description" id="shopproof-service-share-help">' . esc_html__( 'For services counted in parts, for example 3 of 10 lessons is 30. Leave empty to count days.', 'shopproof' ) . '</p>';
		$done = Shopproof_Withdrawal_Clock::clean_date( get_post_meta( $post->ID, self::DONE, true ) );
		echo '<label for="shopproof-service-done">' . esc_html__( 'Fully provided on', 'shopproof' ) . '</label>';
		echo '<input type="date" id="shopproof-service-done" name="shopproof_service_done" value="' . esc_attr( $done ) . '" aria-describedby="shopproof-service-done-help">';
		echo '<p class="description" id="shopproof-service-done-help">' . esc_html__( 'Only if you finished the whole service before the withdrawal arrived. With the customer\'s request and acknowledgement on record, the right of withdrawal then ends (Article 16(a)). Save with Update.', 'shopproof' ) . '</p>';

		self::render_subscription( $post->ID, $order );
		echo '<p class="description">' . esc_html__( 'Technical help, not legal advice. You decide what to refund.', 'shopproof' ) . '</p>';
		echo '</div>';
	}

	/**
	 * The subscription line and its cancel button.
	 *
	 * @param int      $post_id Withdrawal record.
	 * @param WC_Order $order   Matched order.
	 * @return void
	 */
	private static function render_subscription( $post_id, $order ) {
		$subscription = self::subscription_for( $order );
		if ( null === $subscription ) {
			return;
		}
		$number = $subscription->get_order_number();
		if ( $subscription->has_status( array( 'cancelled', 'expired', 'pending-cancel' ) ) ) {
			/* translators: %s: subscription number */
			echo '<p><strong>' . esc_html( sprintf( __( 'Subscription #%s is cancelled.', 'shopproof' ), $number ) ) . '</strong></p>';
			return;
		}
		/* translators: %s: subscription number */
		echo '<p>' . esc_html( sprintf( __( 'A withdrawal ends the whole contract, so subscription #%s should not renew.', 'shopproof' ), $number ) ) . '</p>';
		$url = wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::CANCEL_ACTN . '&withdrawal=' . $post_id ),
			self::CANCEL_ACTN . '_' . $post_id
		);
		/* translators: %s: subscription number */
		echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html( sprintf( __( 'Cancel subscription #%s', 'shopproof' ), $number ) ) . '</a></p>';
	}

	/**
	 * Cancel the withdrawal's subscription, with a note naming the withdrawal.
	 *
	 * @return void
	 */
	public static function cancel_subscription() {
		$id = isset( $_GET['withdrawal'] ) && is_string( $_GET['withdrawal'] ) ? absint( $_GET['withdrawal'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below with the id.
		if ( $id <= 0 || Shopproof_Withdrawals::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::CANCEL_ACTN . '_' . $id );
		$order        = self::order_for( $id );
		$subscription = null !== $order ? self::subscription_for( $order ) : null;
		if ( null !== $subscription && ! $subscription->has_status( array( 'cancelled', 'expired' ) ) ) {
			/* translators: %s: withdrawal reference */
			$subscription->update_status( 'cancelled', sprintf( __( 'Cancelled after withdrawal %s (Shopproof).', 'shopproof' ), get_the_title( $id ) ) );
		}
		$back = get_edit_post_link( $id, 'url' );
		wp_safe_redirect( is_string( $back ) ? $back : admin_url() );
		exit;
	}

	/**
	 * Save the service fields from the withdrawal screen.
	 *
	 * @param int $post_id Record.
	 * @return void
	 */
	public static function save( $post_id ) {
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) && is_string( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$order    = self::order_for( (int) $post_id );
		$contract = null !== $order ? self::contract_order( $order ) : null;
		$suggest  = null !== $contract ? self::suggested_period( $contract ) : array(
			'start' => '',
			'end'   => '',
		);
		$dates    = array(
			'shopproof_service_start' => array( self::START, $suggest['start'] ),
			'shopproof_service_end'   => array( self::END, $suggest['end'] ),
			'shopproof_service_done'  => array( self::DONE, '' ),
		);
		foreach ( $dates as $field => $target ) {
			$value = isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? Shopproof_Withdrawal_Clock::clean_date( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) ) : '';
			// The suggested date is not stored, so a later change to the booking still shows.
			if ( '' === $value || $value === $target[1] ) {
				delete_post_meta( $post_id, $target[0] );
			} else {
				update_post_meta( $post_id, $target[0], $value );
			}
		}
		$share = isset( $_POST['shopproof_service_share'] ) && is_string( $_POST['shopproof_service_share'] ) ? str_replace( ',', '.', sanitize_text_field( wp_unslash( $_POST['shopproof_service_share'] ) ) ) : '';
		if ( is_numeric( $share ) && (float) $share >= 0 && (float) $share <= 100 ) {
			update_post_meta( $post_id, self::SHARE, (string) round( (float) $share, 1 ) );
		} else {
			delete_post_meta( $post_id, self::SHARE );
		}
	}
}
