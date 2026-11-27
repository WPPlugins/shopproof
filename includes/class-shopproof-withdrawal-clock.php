<?php
/**
 * Deadline clock for withdrawals: is a withdrawal inside the 14-day window, and when is the
 * refund due. Shown in the Withdrawals list and on each withdrawal. Technical help, not legal
 * advice: the merchant decides.
 *
 * The dates follow Directive 2011/83/EU and Regulation (EEC, Euratom) No 1182/71 on time limits:
 * - Window (Art. 9): 14 days from the day the customer received the goods (the last item of a
 *   split delivery). Day 1 is the day after delivery. A window that would end on a Saturday or
 *   Sunday runs to the next Monday (Art. 3(4) of 1182/71). Public holidays also extend it, but
 *   they differ by country and region, so the clock only says so. A withdrawal sent before
 *   delivery is always in time.
 * - Refund (Art. 13): within 14 days from the day the shop was told. The clock does not move
 *   this date past weekends, so it never shows a later date than the law may allow. For goods the
 *   shop may wait until they are back or the customer shows proof of sending them, whichever comes
 *   first (Art. 13(3)), unless it offered to collect them. So while goods are out, the clock says
 *   "waiting for the goods" after the 14 days instead of "overdue", and goods back later than the
 *   14 days make the refund due that day. The clock sees the goods back through the "Return
 *   arrived" status; it cannot see a proof of sending, so the text names it.
 * - Goods back (Art. 14): the customer sends the goods back within 14 days of withdrawing.
 *
 * Services, digital content and subscriptions (Shopproof_Services):
 * - An order of only services or digital content counts from the day it was placed (Art. 9(2)(a)
 *   and (c)). An order with any goods is a sales contract and counts from delivery (Art. 2(5)).
 * - A subscription to goods counts from the first delivery (Art. 9(2)(b)(iii)), so a renewal
 *   order uses its subscription's first order. Renewals never start a new window.
 * - A service fully provided before the withdrawal, with the customer's request to start early
 *   and acknowledgement on record, has no right of withdrawal (Art. 16(a)); an order of only
 *   dated leisure, travel, catering or accommodation services has none either (Art. 16(l)). The
 *   clock says "check" for both, never "late", because the merchant decides.
 *
 * When the merchant has not entered a delivery date, the carrier's delivered day from a shipment
 * plugin is used (Germanized or TrackShip, Shopproof_Delivery_Sources), and without one the date
 * the order was marked complete stands in for it. Completion usually means shipped, so the real window ends later: an
 * estimate can show "in time" safely, but it never shows "late", only "check".
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Window and refund dates for withdrawal records.
 */
class Shopproof_Withdrawal_Clock {

	const DAYS      = 14;
	const NONCE     = 'shopproof_clock';
	const DELIVERED = '_shopproof_delivered_on';
	const REFUNDED  = '_shopproof_refunded_on';
	const PERIOD    = '_shopproof_withdrawal_days';
	const SOON      = 3;
	const BATCH     = 200;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		$type = Shopproof_Withdrawals::POST_TYPE;
		add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'add_column' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_' . $type, array( __CLASS__, 'save' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'keep_private' ) );
		add_action( 'admin_notices', array( __CLASS__, 'list_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
	}

	/**
	 * A Y-m-d date, or '' when the value is not a real calendar date.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function clean_date( $value ) {
		if ( ! is_string( $value ) || 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', trim( $value ), $m ) ) {
			return '';
		}
		if ( ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return '';
		}
		return $m[1] . '-' . $m[2] . '-' . $m[3];
	}

	/**
	 * A date some days later.
	 *
	 * @param string $day  Y-m-d.
	 * @param int    $days Days to add.
	 * @return string Y-m-d.
	 */
	public static function add_days( $day, $days ) {
		$date = new DateTimeImmutable( $day . ' 00:00:00', new DateTimeZone( 'UTC' ) );
		return $date->modify( ( $days >= 0 ? '+' : '' ) . $days . ' days' )->format( 'Y-m-d' );
	}

	/**
	 * Whole days from one date to another (negative when the second is earlier).
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return int
	 */
	public static function days_between( $from, $to ) {
		$utc = new DateTimeZone( 'UTC' );
		$a   = new DateTimeImmutable( $from . ' 00:00:00', $utc );
		$b   = new DateTimeImmutable( $to . ' 00:00:00', $utc );
		return (int) round( ( $b->getTimestamp() - $a->getTimestamp() ) / 86400 );
	}

	/**
	 * The last day of the window for goods received on a day.
	 *
	 * @param string $delivered Y-m-d.
	 * @param int    $days      Length of the window: 14 by law, longer when the shop gives more.
	 * @return string Y-m-d.
	 */
	public static function window_end( $delivered, $days = self::DAYS ) {
		$end     = self::add_days( $delivered, max( self::DAYS, (int) $days ) );
		$weekday = (int) ( new DateTimeImmutable( $end . ' 00:00:00', new DateTimeZone( 'UTC' ) ) )->format( 'N' );
		if ( $weekday >= 6 ) {
			$end = self::add_days( $end, 8 - $weekday );
		}
		return $end;
	}

	/**
	 * Work out the clock from plain facts, so it can be tested without WordPress.
	 *
	 * Facts: received is the day the withdrawal arrived (shop time) and today the shop's today;
	 * delivered is the day the goods arrived ('' when unknown) and delivered_source 'entered',
	 * 'tracking' (a shipment plugin's carrier day, Shopproof_Delivery_Sources) or 'completed';
	 * not_shipped says the matching order is still open; refunded is the day the
	 * refund was paid in full ('' when not); partly_refunded is the day of the latest refund for
	 * part of the order made after the withdrawal arrived ('' when none). A partial
	 * refund does not stop the clock: it may not cover everything owed, so the merchant checks.
	 *
	 * The window is 14 days unless facts days says the shop gives longer; refund and goods-back
	 * dates always follow the 14 days of the law.
	 *
	 * goods_back is the day the goods came back to the shop ('' when not yet or unknown). While
	 * goods are out (a delivery day is known and the order is not only services), the refund may wait for
	 * them (Art. 13(3)): after the 14 days the refund is 'waiting', not 'overdue', and goods back
	 * after the 14 days move refund_due to that day.
	 *
	 * For services: kind 'service' counts the window from concluded (the order day) instead of
	 * delivery; performed is the day the service was fully provided ('' when not yet or unknown)
	 * and consent says the customer asked for an early start and acknowledged the loss of the
	 * right; exempt says every item is a dated booking (Art. 16(l)).
	 *
	 * @param array{received:string,today:string,delivered?:string,delivered_source?:string,not_shipped?:bool,refunded?:string,partly_refunded?:string,days?:int,kind?:string,concluded?:string,performed?:string,consent?:bool,exempt?:bool,digital_consent?:bool,goods_back?:string} $facts Facts, all days as Y-m-d.
	 * @return array{window:string,window_end:string,days_over:int,refund:string,refund_due:string,days_left:int,return_by:string,refunded:string,partly_refunded:string,basis:string,goods:bool,goods_back:string}
	 *         window: inside, before_delivery, late, check, unknown, performed, digital or exempt;
	 *         refund: paid, due, today, overdue, waiting (the 14 days are over but the goods are
	 *         not back, Art. 13(3)) or none (not owed while the withdrawal is late, or while the
	 *         right may not apply); basis: delivery or order; goods: the refund may wait for goods
	 *         to come back; goods_back: the day they did.
	 */
	public static function assess( array $facts ) {
		$received  = $facts['received'];
		$today     = $facts['today'];
		$delivered = isset( $facts['delivered'] ) ? $facts['delivered'] : '';
		$source    = isset( $facts['delivered_source'] ) ? $facts['delivered_source'] : '';
		$refunded  = isset( $facts['refunded'] ) ? $facts['refunded'] : '';
		$partly    = '' === $refunded && isset( $facts['partly_refunded'] ) ? $facts['partly_refunded'] : '';
		$service   = isset( $facts['kind'] ) && 'service' === $facts['kind'] && isset( $facts['concluded'] ) && '' !== $facts['concluded'];
		$performed = isset( $facts['performed'] ) ? $facts['performed'] : '';

		$window_end = '';
		$days_over  = 0;
		if ( ! empty( $facts['exempt'] ) ) {
			$window = 'exempt';
		} elseif ( $service && '' !== $performed && $performed <= $received && ! empty( $facts['consent'] ) ) {
			$window = 'performed';
		} elseif ( $service && ! empty( $facts['digital_consent'] ) ) {
			// Digital content with the consent and acknowledgement on record: the right ends once
			// the download started (Art. 16(m)). Shopproof cannot see that, so the merchant checks.
			$window = 'digital';
		} elseif ( $service ) {
			$window_end = self::window_end( $facts['concluded'], isset( $facts['days'] ) ? $facts['days'] : self::DAYS );
			if ( $received <= $window_end ) {
				$window = 'inside';
			} else {
				// The order day is certain, so a withdrawal after the window is late.
				$days_over = self::days_between( $window_end, $received );
				$window    = 'late';
			}
		} elseif ( '' !== $delivered ) {
			$window_end = self::window_end( $delivered, isset( $facts['days'] ) ? $facts['days'] : self::DAYS );
			if ( $received < $delivered ) {
				$window = 'before_delivery';
			} elseif ( $received <= $window_end ) {
				$window = 'inside';
			} else {
				$days_over = self::days_between( $window_end, $received );
				// An entered day or a carrier's delivered day is certain; completion is only an estimate.
				$window = in_array( $source, array( 'entered', 'tracking' ), true ) ? 'late' : 'check';
			}
		} elseif ( ! empty( $facts['not_shipped'] ) ) {
			$window = 'before_delivery';
		} else {
			$window = 'unknown';
		}//end if

		// Goods are out once they were delivered (or the order marked complete). Without a delivery
		// day the clock asks for one first, and an order of only services sends nothing back.
		$goods      = ! $service && '' !== $delivered;
		$goods_back = $goods && isset( $facts['goods_back'] ) ? $facts['goods_back'] : '';
		$refund_due = self::add_days( $received, self::DAYS );
		if ( '' !== $goods_back && $goods_back > $refund_due ) {
			// Goods back after the 14 days: the refund is due from that day (Art. 13(3)).
			$refund_due = $goods_back;
		}
		$days_left = self::days_between( $today, $refund_due );
		if ( '' !== $refunded ) {
			$refund = 'paid';
		} elseif ( in_array( $window, array( 'late', 'exempt', 'performed', 'digital' ), true ) ) {
			$refund = 'none';
		} elseif ( $days_left > 0 ) {
			$refund = 'due';
		} elseif ( $goods && '' === $goods_back ) {
			$refund = 'waiting';
		} elseif ( 0 === $days_left ) {
			$refund = 'today';
		} else {
			$refund = 'overdue';
		}

		return array(
			'window'          => $window,
			'window_end'      => $window_end,
			'days_over'       => $days_over,
			'refund'          => $refund,
			'refund_due'      => $refund_due,
			'days_left'       => $days_left,
			'return_by'       => self::add_days( $received, self::DAYS ),
			'refunded'        => $refunded,
			'partly_refunded' => $partly,
			'basis'           => $service ? 'order' : 'delivery',
			'goods'           => $goods,
			'goods_back'      => $goods_back,
		);
	}

	/**
	 * A UTC timestamp string as a day in the shop's time zone.
	 *
	 * @param string $iso ISO 8601 time.
	 * @return string Y-m-d, or '' when unreadable.
	 */
	public static function shop_day( $iso ) {
		$time = strtotime( $iso );
		if ( false === $time ) {
			return '';
		}
		return ( new DateTimeImmutable( '@' . $time ) )->setTimezone( wp_timezone() )->format( 'Y-m-d' );
	}

	/**
	 * The withdrawal period that applied when the withdrawal arrived. It is saved on the record
	 * then, so a later change to the setting does not move old deadlines. Records from before
	 * 0.22.0 have none and use the current setting.
	 *
	 * @param int $post_id Withdrawal record.
	 * @return int Days, at least 14.
	 */
	public static function period( $post_id ) {
		$stored = get_post_meta( $post_id, self::PERIOD, true );
		if ( is_numeric( $stored ) && (int) $stored >= self::DAYS ) {
			return (int) $stored;
		}
		return Shopproof_Settings::all()['withdrawal_days'];
	}

	/**
	 * The clock for a stored withdrawal, from its record, the matching order and the dates the
	 * merchant entered.
	 *
	 * @param int $post_id Withdrawal record.
	 * @return array{window:string,window_end:string,days_over:int,refund:string,refund_due:string,days_left:int,return_by:string,refunded:string,partly_refunded:string,basis:string,goods:bool,goods_back:string,delivered:string,delivered_source:string,delivered_by:string,refund_source:string}|null
	 *         Null when the record has no readable receipt time.
	 */
	public static function for_withdrawal( $post_id ) {
		$data     = Shopproof_Withdrawals::data( $post_id );
		$received = self::shop_day( $data['received_at'] );
		if ( '' === $received ) {
			return null;
		}

		$delivered     = self::clean_date( get_post_meta( $post_id, self::DELIVERED, true ) );
		$source        = '' !== $delivered ? 'entered' : '';
		$refunded      = self::clean_date( get_post_meta( $post_id, self::REFUNDED, true ) );
		$refund_source = '' !== $refunded ? 'entered' : '';
		$not_shipped   = false;
		$partly        = '';
		$service       = array();
		$delivered_by  = '';

		$order = ( '' !== $data['order_id'] && function_exists( 'wc_get_order' ) ) ? wc_get_order( (int) $data['order_id'] ) : null;
		if ( $order instanceof WC_Order ) {
			// A subscription renewal counts from its subscription's first order (Art. 9(2)(b)(iii)).
			$contract  = Shopproof_Services::contract_order( $order );
			$service   = Shopproof_Services::clock_facts( $contract, $post_id );
			$completed = $contract->get_date_completed();
			if ( '' === $delivered ) {
				// A shipment plugin that knows the carrier's delivered day (Germanized, TrackShip).
				$tracked = Shopproof_Delivery_Sources::delivered( $contract );
				if ( '' !== $tracked['day'] ) {
					$delivered    = $tracked['day'];
					$source       = 'tracking';
					$delivered_by = $tracked['source'];
				}
			}
			if ( '' === $delivered && $completed ) {
				$delivered = $completed->setTimezone( wp_timezone() )->format( 'Y-m-d' );
				$source    = 'completed';
			}
			$not_shipped = $contract->has_status( array( 'pending', 'on-hold', 'processing' ) );
			if ( '' === $refunded ) {
				$from_order = self::order_refund( $order, $received, (int) strtotime( $data['received_at'] ), $data['items'] );
				$refunded   = $from_order['full'];
				$partly     = $from_order['partly'];
				if ( '' !== $refunded || '' !== $partly ) {
					$refund_source = 'order';
				}
				if ( '' === $refunded && '' !== $from_order['items'] ) {
					// The refunds since the withdrawal cover every item the customer withdrew.
					$refunded      = $from_order['items'];
					$partly        = '';
					$refund_source = 'items';
				}
			}
		}//end if

		$clock = self::assess(
			array(
				'received'         => $received,
				'today'            => ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( 'Y-m-d' ),
				'delivered'        => $delivered,
				'delivered_source' => $source,
				'not_shipped'      => $not_shipped,
				'refunded'         => $refunded,
				'partly_refunded'  => $partly,
				'days'             => self::period( $post_id ),
				'goods_back'       => self::goods_back( $post_id ),
			) + $service
		);
		return $clock + array(
			'delivered'        => $delivered,
			'delivered_source' => $source,
			'delivered_by'     => $delivered_by,
			'refund_source'    => $refund_source,
		);
	}

	/**
	 * The day the goods came back, from the "Return arrived" status ('' when not reached).
	 *
	 * @param int $post_id Withdrawal record.
	 * @return string Y-m-d or ''.
	 */
	private static function goods_back( $post_id ) {
		$times = Shopproof_Status::times( $post_id );
		return isset( $times['return_arrived'] ) ? self::shop_day( $times['return_arrived'] ) : '';
	}

	/**
	 * Whether WooCommerce shows the whole order as refunded.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public static function order_fully_refunded( $order ) {
		if ( $order->has_status( 'refunded' ) ) {
			return true;
		}
		$total = (float) $order->get_total();
		return $total > 0 && (float) $order->get_total_refunded() >= $total - 0.005;
	}

	/**
	 * Refunds on an order, as days. full: the day of the latest refund when the whole order is
	 * refunded. partly: the day of the latest refund made after the withdrawal arrived, when only
	 * part of the order is refunded. A refund made before the withdrawal (a goodwill or shipping
	 * refund, even earlier the same day) never counts on its own.
	 *
	 * Items: the day of the latest refund since the withdrawal when those refunds give back every
	 * item the customer withdrew (by name and quantity, see withdrawn_items()), '' otherwise. The
	 * amount is the merchant's to check: a deduction for a loss in value can be lawful (Art. 14(2)).
	 *
	 * @param WC_Order $order       Order.
	 * @param string   $received    Day the withdrawal arrived, Y-m-d.
	 * @param int      $received_at Time the withdrawal arrived, Unix time.
	 * @param string   $items       What the customer withdrew, as the form stored it ('' for all).
	 * @return array{full:string,partly:string,items:string}
	 */
	private static function order_refund( $order, $received, $received_at, $items = '' ) {
		$latest   = '';
		$since    = '';
		$returned = array();
		foreach ( $order->get_refunds() as $refund ) {
			$created = $refund->get_date_created();
			if ( $created ) {
				$day    = $created->setTimezone( wp_timezone() )->format( 'Y-m-d' );
				$latest = $day > $latest ? $day : $latest;
				if ( $created->getTimestamp() >= $received_at ) {
					$since = $day > $since ? $day : $since;
					foreach ( $refund->get_items() as $line ) {
						$name              = self::item_key( $line->get_name() );
						$returned[ $name ] = ( isset( $returned[ $name ] ) ? $returned[ $name ] : 0 ) + abs( (int) $line->get_quantity() );
					}
				}
			}
		}
		$wanted = self::withdrawn_items( $items );
		if ( self::order_fully_refunded( $order ) ) {
			if ( '' === $latest ) {
				$modified = $order->get_date_modified();
				$latest   = $modified ? $modified->setTimezone( wp_timezone() )->format( 'Y-m-d' ) : $received;
			}
			return array(
				'full'   => $latest,
				'partly' => '',
				'items'  => '',
			);
		}
		$items_back = null !== $wanted && self::covers( $returned, $wanted );
		if ( $items_back ) {
			// Every item of the order withdrawn: the standard delivery cost is owed too
			// (Art. 13(1)), so item refunds without it stay a check for the merchant.
			$money = self::amounts( $order, $received_at, $items );
			if ( $money['delivery_open'] ) {
				$items_back = false;
			}
		}
		return array(
			'full'   => '',
			'partly' => $since,
			'items'  => $items_back ? $since : '',
		);
	}

	/**
	 * Money on the order for one withdrawal, for the amount check (shown, never enforced).
	 *
	 * The keys: refunded is what the refunds since the withdrawal arrived give back. items_price: what the
	 * customer paid for the withdrawn items (after discounts, with tax), null when the withdrawal
	 * names items the order does not have (free text). delivery: the order's delivery cost with
	 * tax. all_items: the withdrawal covers every item of the order, so the standard delivery cost
	 * is owed too (Directive 2011/83/EU, Article 13(1)). owed: items_price plus that delivery
	 * cost, null when items_price is. delivery_open: every item is withdrawn and refunded by
	 * name, the refunded shipping lines (delivery_back) do not give back the delivery cost, and the
	 * refunds together do not reach what is owed. A refund that gives back the full delivery but
	 * keeps a deduction from the items is not a delivery gap. The
	 * merchant decides: keeping only the extra cost of a dearer delivery the customer chose
	 * (Article 13(2)) or a deduction for a loss in value (Article 14(2)) can be right.
	 *
	 * @param WC_Order $order       Order.
	 * @param int      $received_at Time the withdrawal arrived, Unix time.
	 * @param string   $items       What the customer withdrew, as the form stored it ('' for all).
	 * @return array{refunded:float,items_price:float|null,delivery:float,delivery_back:float,all_items:bool,owed:float|null,delivery_open:bool,currency:string}
	 */
	public static function amounts( $order, $received_at, $items = '' ) {
		$refunded      = 0.0;
		$delivery_back = 0.0;
		$returned      = array();
		foreach ( $order->get_refunds() as $refund ) {
			$created = $refund->get_date_created();
			if ( $created && $created->getTimestamp() >= $received_at ) {
				$refunded += abs( (float) $refund->get_amount() );
				foreach ( $refund->get_items( 'shipping' ) as $ship ) {
					if ( $ship instanceof WC_Order_Item_Shipping ) {
						$delivery_back += abs( (float) $ship->get_total() ) + abs( (float) $ship->get_total_tax() );
					}
				}
				foreach ( $refund->get_items() as $line ) {
					$name              = self::item_key( $line->get_name() );
					$returned[ $name ] = ( isset( $returned[ $name ] ) ? $returned[ $name ] : 0 ) + abs( (int) $line->get_quantity() );
				}
			}
		}
		$delivery = (float) $order->get_shipping_total() + (float) $order->get_shipping_tax();
		$lines    = array();
		foreach ( $order->get_items() as $line ) {
			if ( ! $line instanceof WC_Order_Item_Product ) {
				continue;
			}
			$key           = self::item_key( $line->get_name() );
			$old           = isset( $lines[ $key ] ) ? $lines[ $key ] : array( 0, 0.0 );
			$lines[ $key ] = array(
				$old[0] + max( 0, (int) $line->get_quantity() ),
				$old[1] + (float) $line->get_total() + (float) $line->get_total_tax(),
			);
		}
		$wanted = '' === trim( (string) $items ) ? null : self::withdrawn_items( $items );
		if ( '' === trim( (string) $items ) ) {
			// The whole order: everything paid is owed, delivery included.
			$total       = (float) $order->get_total();
			$items_price = max( 0.0, $total - $delivery );
			$all_items   = true;
		} elseif ( null === $wanted ) {
			$items_price = null;
			$all_items   = false;
		} else {
			$items_price = 0.0;
			foreach ( $wanted as $name => $qty ) {
				if ( ! isset( $lines[ $name ] ) || $lines[ $name ][0] <= 0 ) {
					$items_price = null;
					break;
				}
				$items_price += $lines[ $name ][1] / $lines[ $name ][0] * min( $qty, $lines[ $name ][0] );
			}
			$all_items = null !== $items_price && array() !== $lines;
			foreach ( $lines as $name => $line ) {
				if ( ! isset( $wanted[ $name ] ) || $wanted[ $name ] < $line[0] ) {
					$all_items = false;
				}
			}
		}//end if
		$owed          = null === $items_price ? null : round( $items_price + ( $all_items ? $delivery : 0.0 ), 2 );
		$delivery_open = $all_items && $delivery > 0.005 && null !== $wanted && null !== $owed
			&& self::covers( $returned, $wanted ) && $delivery_back < $delivery - 0.005 && $refunded < $owed - 0.005;
		return array(
			'refunded'      => round( $refunded, 2 ),
			'items_price'   => null === $items_price ? null : round( $items_price, 2 ),
			'delivery'      => round( $delivery, 2 ),
			'delivery_back' => round( $delivery_back, 2 ),
			'all_items'     => $all_items,
			'owed'          => $owed,
			'delivery_open' => $delivery_open,
			'currency'      => (string) $order->get_currency(),
		);
	}

	/**
	 * The amounts for a stored withdrawal (see amounts()), null without a matching order or a
	 * readable receipt time.
	 *
	 * @param int $post_id Withdrawal record.
	 * @return array{refunded:float,items_price:float|null,delivery:float,delivery_back:float,all_items:bool,owed:float|null,delivery_open:bool,currency:string}|null
	 */
	public static function amounts_for( $post_id ) {
		$data  = Shopproof_Withdrawals::data( $post_id );
		$order = ( '' !== $data['order_id'] && function_exists( 'wc_get_order' ) ) ? wc_get_order( (int) $data['order_id'] ) : null;
		$at    = (int) strtotime( $data['received_at'] );
		if ( ! $order instanceof WC_Order || $at <= 0 ) {
			return null;
		}
		return self::amounts( $order, $at, $data['items'] );
	}

	/**
	 * A name for comparing order items: trimmed, single spaces, lower case.
	 *
	 * @param string $name Item name.
	 * @return string
	 */
	private static function item_key( $name ) {
		return strtolower( trim( (string) preg_replace( '/\s+/u', ' ', $name ) ) );
	}

	/**
	 * The items a withdrawal names, as item name => quantity. The item picker writes one line per
	 * item, "2 x Lamp"; a line without a quantity counts once. Null when the text is empty (the
	 * whole order) or too long to be a list of items.
	 *
	 * @param string $text What the customer withdrew.
	 * @return array<string,int>|null
	 */
	public static function withdrawn_items( $text ) {
		$split = preg_split( '/\R/u', (string) $text );
		$lines = array();
		foreach ( false === $split ? array() : $split as $line ) {
			if ( '' !== trim( $line ) ) {
				$lines[] = trim( $line );
			}
		}
		if ( array() === $lines || count( $lines ) > 100 ) {
			return null;
		}
		$items = array();
		foreach ( $lines as $line ) {
			$qty  = 1;
			$name = $line;
			if ( preg_match( '/^(\d{1,4})\s*x\s+(.+)$/u', $line, $m ) ) {
				$qty  = max( 1, (int) $m[1] );
				$name = $m[2];
			}
			$key           = self::item_key( $name );
			$items[ $key ] = ( isset( $items[ $key ] ) ? $items[ $key ] : 0 ) + $qty;
		}
		return $items;
	}

	/**
	 * Whether refunded items give back every withdrawn item in full.
	 *
	 * @param array<string,int> $returned Refunded item name => quantity.
	 * @param array<string,int> $wanted   Withdrawn item name => quantity.
	 * @return bool
	 */
	public static function covers( array $returned, array $wanted ) {
		foreach ( $wanted as $name => $qty ) {
			if ( ! isset( $returned[ $name ] ) || $returned[ $name ] < $qty ) {
				return false;
			}
		}
		return array() !== $wanted;
	}

	/**
	 * Whether the refunds on an order since a withdrawal give back every item it names. For the
	 * status (Shopproof_Status::order_partly_refunded).
	 *
	 * @param int $post_id Withdrawal record.
	 * @return bool
	 */
	public static function withdrawn_items_refunded( $post_id ) {
		$data  = Shopproof_Withdrawals::data( $post_id );
		$order = ( '' !== $data['order_id'] && function_exists( 'wc_get_order' ) ) ? wc_get_order( (int) $data['order_id'] ) : null;
		if ( ! $order instanceof WC_Order ) {
			return false;
		}
		$received = self::shop_day( $data['received_at'] );
		return '' !== $received && '' !== self::order_refund( $order, $received, (int) strtotime( $data['received_at'] ), $data['items'] )['items'];
	}

	/**
	 * An amount as plain text in the order's currency, such as "4,90 €".
	 *
	 * @param float  $amount   Amount.
	 * @param string $currency Currency code.
	 * @return string
	 */
	private static function money( $amount, $currency ) {
		if ( function_exists( 'wc_price' ) ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'currency' => $currency ) ) ), ENT_QUOTES, 'UTF-8' );
		}
		return number_format( $amount, 2 ) . ' ' . $currency;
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
	 * One-line window status and its tone (ok, warn, bad, none).
	 *
	 * @param array{window:string,window_end:string,days_over:int,refund:string,refund_due:string,days_left:int,return_by:string,refunded:string} $clock Clock.
	 * @return array{0:string,1:string}
	 */
	public static function window_text( array $clock ) {
		$end = '' !== $clock['window_end'] ? self::show_date( $clock['window_end'] ) : '';
		switch ( $clock['window'] ) {
			case 'before_delivery':
				return array( __( 'In time: sent before delivery', 'shopproof' ), 'ok' );
			case 'inside':
				/* translators: %s: last day of the withdrawal window */
				return array( sprintf( __( 'In time: window ends %s', 'shopproof' ), $end ), 'ok' );
			case 'late':
				/* translators: 1: number of days, 2: last day of the withdrawal window */
				return array( sprintf( _n( 'Late by %1$d day: window ended %2$s', 'Late by %1$d days: window ended %2$s', $clock['days_over'], 'shopproof' ), $clock['days_over'], $end ), 'bad' );
			case 'check':
				return array( __( 'Check: may be late, enter the delivery date', 'shopproof' ), 'warn' );
			case 'performed':
				return array( __( 'Check: service fully provided before the withdrawal, usually no right of withdrawal', 'shopproof' ), 'warn' );
			case 'digital':
				return array( __( 'Check: digital content with the customer\'s consent to an early download', 'shopproof' ), 'warn' );
			case 'exempt':
				return array( __( 'Check: dated booking, usually no right of withdrawal', 'shopproof' ), 'warn' );
			default:
				return array( __( 'Window unknown: enter the delivery date', 'shopproof' ), 'none' );
		}
	}

	/**
	 * One-line refund status and its tone (ok, warn, bad, none). A partial refund made since the
	 * withdrawal is named first, and the clock keeps running until the merchant checks it.
	 *
	 * @param array{window:string,window_end:string,days_over:int,refund:string,refund_due:string,days_left:int,return_by:string,refunded:string,partly_refunded?:string,goods?:bool,goods_back?:string} $clock Clock.
	 * @return array{0:string,1:string}
	 */
	public static function refund_text( array $clock ) {
		$line   = self::refund_line( $clock );
		$partly = isset( $clock['partly_refunded'] ) ? $clock['partly_refunded'] : '';
		if ( '' === $partly || 'paid' === $clock['refund'] || 'none' === $clock['refund'] ) {
			return $line;
		}
		/* translators: 1: date of the partial refund, 2: refund status such as "Refund due by 2026-11-16 (3 days left)" */
		$text = sprintf( __( 'Partly refunded %1$s, check: %2$s', 'shopproof' ), self::show_date( $partly ), $line[0] );
		return array( $text, 'bad' === $line[1] ? 'bad' : 'warn' );
	}

	/**
	 * The refund status line, leaving out any partial refund.
	 *
	 * @param array{window:string,window_end:string,days_over:int,refund:string,refund_due:string,days_left:int,return_by:string,refunded:string,partly_refunded?:string,goods?:bool,goods_back?:string} $clock Clock.
	 * @return array{0:string,1:string}
	 */
	private static function refund_line( array $clock ) {
		$due  = self::show_date( $clock['refund_due'] );
		$left = $clock['days_left'];
		$back = isset( $clock['goods_back'] ) && '' !== $clock['goods_back'] && $clock['goods_back'] === $clock['refund_due'];
		$wait = ! empty( $clock['goods'] ) && empty( $clock['goods_back'] );
		switch ( $clock['refund'] ) {
			case 'paid':
				/* translators: %s: date the refund was paid */
				return array( sprintf( __( 'Refunded %s', 'shopproof' ), self::show_date( $clock['refunded'] ) ), 'ok' );
			case 'none':
				if ( 'late' !== $clock['window'] ) {
					return array( __( 'No refund clock while you check whether the right applies', 'shopproof' ), 'none' );
				}
				return array( __( 'No refund clock while the withdrawal is late', 'shopproof' ), 'none' );
			case 'waiting':
				return array( __( 'Refund waits for the goods: due once they are back or the customer shows proof of sending', 'shopproof' ), 'warn' );
			case 'today':
				if ( $back ) {
					/* translators: %s: day the goods came back */
					return array( sprintf( __( 'Refund due today (goods back %s)', 'shopproof' ), $due ), 'bad' );
				}
				/* translators: %s: refund due date */
				return array( sprintf( __( 'Refund due today (%s)', 'shopproof' ), $due ), 'bad' );
			case 'overdue':
				if ( $back ) {
					/* translators: 1: number of days, 2: day the goods came back */
					return array( sprintf( _n( 'Refund overdue by %1$d day (goods back %2$s)', 'Refund overdue by %1$d days (goods back %2$s)', -$left, 'shopproof' ), -$left, $due ), 'bad' );
				}
				/* translators: 1: number of days, 2: refund due date */
				return array( sprintf( _n( 'Refund overdue by %1$d day (was due %2$s)', 'Refund overdue by %1$d days (was due %2$s)', -$left, 'shopproof' ), -$left, $due ), 'bad' );
			default:
				if ( $wait ) {
					/* translators: 1: refund due date, 2: number of days */
					return array( sprintf( _n( 'Refund due by %1$s (%2$d day left), or once the goods are back if later', 'Refund due by %1$s (%2$d days left), or once the goods are back if later', $left, 'shopproof' ), $due, $left ), $left <= self::SOON ? 'warn' : 'ok' );
				}
				/* translators: 1: refund due date, 2: number of days */
				return array( sprintf( _n( 'Refund due by %1$s (%2$d day left)', 'Refund due by %1$s (%2$d days left)', $left, 'shopproof' ), $due, $left ), $left <= self::SOON ? 'warn' : 'ok' );
		}//end switch
	}

	/**
	 * Add the Deadlines column after the title.
	 *
	 * @param array<string,string> $columns Columns.
	 * @return array<string,string>
	 */
	public static function add_column( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['shopproof_clock'] = __( 'Deadlines', 'shopproof' );
			}
		}
		if ( ! isset( $out['shopproof_clock'] ) ) {
			$out['shopproof_clock'] = __( 'Deadlines', 'shopproof' );
		}
		return $out;
	}

	/**
	 * A status line with a text marker, so the tone never rests on colour alone.
	 *
	 * @param array{0:string,1:string} $line Text and tone.
	 * @return string HTML.
	 */
	private static function badge( array $line ) {
		$marks = array(
			'ok'   => '✓',
			'warn' => '!',
			'bad'  => '✕',
			'none' => '?',
		);
		$tone  = isset( $marks[ $line[1] ] ) ? $line[1] : 'none';
		return '<span class="shopproof-clock shopproof-clock--' . esc_attr( $tone ) . '"><span class="shopproof-clock__mark" aria-hidden="true">' . esc_html( $marks[ $tone ] ) . '</span> ' . esc_html( $line[0] ) . '</span>';
	}

	/**
	 * Render the Deadlines column.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Record.
	 * @return void
	 */
	public static function render_column( $column, $post_id ) {
		if ( 'shopproof_clock' !== $column ) {
			return;
		}
		$clock = self::for_withdrawal( (int) $post_id );
		if ( null === $clock ) {
			echo '&ndash;';
			return;
		}
		echo self::badge( self::window_text( $clock ) ) . '<br>' . self::badge( self::refund_text( $clock ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
	}

	/**
	 * Styles for the badges, only on our own screens.
	 *
	 * @return void
	 */
	public static function enqueue_styles() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || Shopproof_Withdrawals::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_register_style( 'shopproof-clock', false, array(), SHOPPROOF_VERSION );
		wp_add_inline_style(
			'shopproof-clock',
			'.shopproof-clock{display:inline-block;margin:1px 0;padding:1px 8px;border-radius:3px;border-left:4px solid #8c8f94;background:#f6f7f7;color:#1d2327;line-height:1.6}'
			. '.shopproof-clock__mark{font-weight:700}'
			. '.shopproof-clock--ok{border-left-color:#00a32a;background:#edfaef}'
			. '.shopproof-clock--warn{border-left-color:#dba617;background:#fcf9e8}'
			. '.shopproof-clock--bad{border-left-color:#d63638;background:#fcf0f1}'
			. '.shopproof-clock-box p{margin:8px 0}.shopproof-clock-box label{display:block;font-weight:600;margin-top:12px}'
			. '.shopproof-clock-box .description{color:#50575e}'
		);
		wp_enqueue_style( 'shopproof-clock' );
	}

	/**
	 * Show the clock and the two date fields on the withdrawal screen.
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		add_meta_box( 'shopproof-clock', __( 'Deadline clock', 'shopproof' ), array( __CLASS__, 'render_meta_box' ), Shopproof_Withdrawals::POST_TYPE, 'side', 'high' );
	}

	/**
	 * The name of the plugin a delivered day came from, for the clock box.
	 *
	 * @param string $source Germanized, TrackShip, AST or other.
	 * @return string
	 */
	private static function source_name( $source ) {
		$names = array(
			'Germanized' => 'Germanized',
			'TrackShip'  => 'TrackShip',
			'AST'        => 'Advanced Shipment Tracking',
		);
		return isset( $names[ $source ] ) ? $names[ $source ] : __( 'a shipment plugin', 'shopproof' );
	}

	/**
	 * Render the clock box.
	 *
	 * @param WP_Post $post Record.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		$clock = self::for_withdrawal( $post->ID );
		echo '<div class="shopproof-clock-box">';
		if ( null === $clock ) {
			echo '<p>' . esc_html__( 'The time this withdrawal arrived is missing, so no deadlines can be shown.', 'shopproof' ) . '</p></div>';
			return;
		}
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );

		echo '<p>' . self::badge( self::window_text( $clock ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
		if ( 'tracking' === $clock['delivered_source'] && 'delivery' === $clock['basis'] ) {
			/* translators: 1: date, 2: plugin name such as Germanized or TrackShip */
			echo '<p class="description">' . esc_html( sprintf( __( 'Counted from %1$s, the delivery day %2$s recorded from the carrier. If the customer received the goods on another day, enter it below.', 'shopproof' ), self::show_date( $clock['delivered'] ), self::source_name( $clock['delivered_by'] ) ) ) . '</p>';
		}
		if ( 'completed' === $clock['delivered_source'] && 'delivery' === $clock['basis'] ) {
			/* translators: %s: date */
			echo '<p class="description">' . esc_html( sprintf( __( 'Counted from %s, when the order was marked complete. Customers usually receive goods a few days later, so the real window ends later.', 'shopproof' ), self::show_date( $clock['delivered'] ) ) ) . '</p>';
		}
		if ( 'order' === $clock['basis'] && in_array( $clock['window'], array( 'inside', 'late' ), true ) ) {
			echo '<p class="description">' . esc_html__( 'Counted from the day of the order, because the order holds only services or digital content.', 'shopproof' ) . '</p>';
		}
		if ( 'late' === $clock['window'] || 'check' === $clock['window'] ) {
			echo '<p class="description">' . esc_html__( 'Before you refuse: if the customer was not told about the right of withdrawal, the window is up to 12 months longer. Public holidays can also move the last day.', 'shopproof' ) . '</p>';
		}
		if ( 'performed' === $clock['window'] ) {
			echo '<p class="description">' . esc_html__( 'The customer asked you to start early and acknowledged that the right ends once the service is fully provided. If you did provide it in full before the withdrawal arrived, you may refuse it (Directive 2011/83/EU, Article 16(a)).', 'shopproof' ) . '</p>';
		}
		if ( 'digital' === $clock['window'] ) {
			echo '<p class="description">' . esc_html__( 'The order holds only digital content, and at checkout the customer agreed that the download may start before the withdrawal period ends and acknowledged that they then lose the right of withdrawal. If the download started before the withdrawal arrived, you may refuse it (Directive 2011/83/EU, Article 16(m)).', 'shopproof' ) . '</p>';
		}
		if ( 'exempt' === $clock['window'] ) {
			echo '<p class="description">' . esc_html__( 'You marked every item as a leisure, travel, catering, accommodation or car hire service on a fixed date. These usually have no right of withdrawal (Directive 2011/83/EU, Article 16(l)). Check the booking before you refuse.', 'shopproof' ) . '</p>';
		}
		echo '<p>' . self::badge( self::refund_text( $clock ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- badge() escapes.
		if ( 'paid' !== $clock['refund'] && 'none' !== $clock['refund'] && 'order' === $clock['basis'] ) {
			echo '<p class="description">' . esc_html__( 'Refund the payment, less any amount the customer owes for a service already provided (see Service already provided).', 'shopproof' ) . '</p>';
		} elseif ( 'paid' !== $clock['refund'] && 'none' !== $clock['refund'] ) {
			echo '<p class="description">' . esc_html__( 'Refund the payment, including standard delivery costs. For goods you may wait until they are back or the customer shows they sent them, whichever comes first, unless you offered to collect them (Directive 2011/83/EU, Article 13(3)). Set the status to Return arrived when the goods are back.', 'shopproof' ) . '</p>';
			/* translators: %s: date */
			echo '<p class="description">' . esc_html( sprintf( __( 'The customer should send the goods back by %s.', 'shopproof' ), self::show_date( $clock['return_by'] ) ) ) . '</p>';
		} elseif ( 'order' === $clock['refund_source'] ) {
			echo '<p class="description">' . esc_html__( 'Taken from the refund on the WooCommerce order.', 'shopproof' ) . '</p>';
		} elseif ( 'items' === $clock['refund_source'] ) {
			echo '<p class="description">' . esc_html__( 'The refunds on the WooCommerce order since the withdrawal give back every item the customer withdrew. Check that the amount covers what is owed.', 'shopproof' ) . '</p>';
		}
		$money = 'entered' === $clock['refund_source'] ? null : self::amounts_for( $post->ID );
		if ( null !== $money && 'paid' !== $clock['refund'] && $money['delivery_open'] ) {
			/* translators: %s: delivery cost of the order, such as 4.90 EUR */
			echo '<p class="description shopproof-check">' . esc_html( sprintf( __( 'Check: every withdrawn item is refunded on the order, but not yet the delivery cost (%s). The customer withdrew from every item, so the standard delivery cost is refunded too (Directive 2011/83/EU, Article 13(1)); you may keep only the extra cost of a dearer delivery the customer chose (Article 13(2)). Refund the rest on the order, or set the status to Refund sent yourself when the refund is complete.', 'shopproof' ), self::money( $money['delivery'], $money['currency'] ) ) ) . '</p>';
		} elseif ( null !== $money && 'items' === $clock['refund_source'] && null !== $money['owed'] && $money['refunded'] < $money['owed'] - 0.005 ) {
			/* translators: 1: amount refunded since the withdrawal, 2: amount the withdrawn items cost */
			echo '<p class="description shopproof-check">' . esc_html( sprintf( __( 'Check: %1$s refunded since the withdrawal, the withdrawn items cost %2$s. A deduction for a loss in value can be right (Directive 2011/83/EU, Article 14(2)); check the difference.', 'shopproof' ), self::money( $money['refunded'], $money['currency'] ), self::money( $money['owed'], $money['currency'] ) ) ) . '</p>';
		}
		if ( 'paid' !== $clock['refund'] && 'none' !== $clock['refund'] && 'order' !== $clock['basis'] ) {
			echo '<p class="description">' . esc_html__( 'The customer pays the direct cost of sending the goods back only if you told them so before the order (Directive 2011/83/EU, Article 14(1)).', 'shopproof' ) . '</p>';
		}
		if ( 'paid' !== $clock['refund'] && 'none' !== $clock['refund'] ) {
			$data  = Shopproof_Withdrawals::data( $post->ID );
			$order = ( '' !== $data['order_id'] && function_exists( 'wc_get_order' ) ) ? wc_get_order( (int) $data['order_id'] ) : null;
			if ( $order instanceof WC_Order ) {
				// WooCommerce has no address for its refund panel, so the order screen it sits on.
				echo '<p><a class="button" href="' . esc_url( $order->get_edit_order_url() ) . '">' . esc_html__( 'Refund on the order', 'shopproof' ) . '</a></p>';
				if ( '' !== $data['items'] ) {
					/* translators: %s: the items the customer withdrew, one per line */
					echo '<p class="description" style="white-space:pre-line">' . esc_html( sprintf( __( "On the order, select Refund and enter what the customer withdrew:\n%s", 'shopproof' ), $data['items'] ) ) . '</p>';
				} else {
					echo '<p class="description">' . esc_html__( 'On the order, select Refund. The customer withdrew from the whole order.', 'shopproof' ) . '</p>';
				}
			}
		}
		if ( '' !== $clock['partly_refunded'] && 'paid' !== $clock['refund'] && 'none' !== $clock['refund'] ) {
			echo '<p class="description">' . esc_html__( 'WooCommerce shows a refund for part of the order since the withdrawal arrived. Check that it covers everything owed. If the customer withdrew only some items and they are fully refunded, enter the refund date below. Refunds that name the withdrawn items on the order count by themselves.', 'shopproof' ) . '</p>';
		}

		$delivered = self::clean_date( get_post_meta( $post->ID, self::DELIVERED, true ) );
		$refunded  = self::clean_date( get_post_meta( $post->ID, self::REFUNDED, true ) );
		echo '<label for="shopproof-delivered-on">' . esc_html__( 'Delivered on', 'shopproof' ) . '</label>';
		echo '<input type="date" id="shopproof-delivered-on" name="shopproof_delivered_on" value="' . esc_attr( $delivered ) . '" aria-describedby="shopproof-delivered-help">';
		echo '<p class="description" id="shopproof-delivered-help">' . esc_html__( 'The day the customer received the goods (the last item, for split deliveries). Leave empty to use the day the order was marked complete.', 'shopproof' ) . '</p>';
		echo '<label for="shopproof-refunded-on">' . esc_html__( 'Refund paid on', 'shopproof' ) . '</label>';
		echo '<input type="date" id="shopproof-refunded-on" name="shopproof_refunded_on" value="' . esc_attr( $refunded ) . '" aria-describedby="shopproof-refunded-help">';
		echo '<p class="description" id="shopproof-refunded-help">' . esc_html__( 'Only needed for refunds made outside WooCommerce, such as a bank transfer. Save with Update.', 'shopproof' ) . '</p>';

		$days = self::period( $post->ID );
		$rule = self::DAYS === $days
			? __( 'Technical help, not legal advice. Dates follow the EU 14-day rules in your shop\'s time zone; check special cases and national holidays yourself.', 'shopproof' )
			/* translators: %d: number of days the shop gives for withdrawals */
			: sprintf( __( 'Technical help, not legal advice. The window uses the %d days your shop gives (Shopproof settings); refund and return dates follow the EU 14-day rules. Dates are in your shop\'s time zone; check special cases and national holidays yourself.', 'shopproof' ), $days );
		echo '<p class="description">' . esc_html( $rule ) . '</p>';
		echo '</div>';
	}

	/**
	 * Keep records private when the merchant saves the withdrawal screen. Shop managers cannot
	 * publish this post type, so WordPress would otherwise turn "Update" into "Pending Review".
	 * Trash and auto-drafts pass through.
	 *
	 * @param array<string,mixed> $data Post data about to be saved.
	 * @return array<string,mixed>
	 */
	public static function keep_private( $data ) {
		if ( isset( $data['post_type'], $data['post_status'] ) && Shopproof_Withdrawals::POST_TYPE === $data['post_type'] && in_array( $data['post_status'], array( 'publish', 'pending', 'draft', 'future' ), true ) ) {
			$data['post_status'] = 'private';
		}
		return $data;
	}

	/**
	 * Save the two dates from the withdrawal screen.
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
		$fields = array(
			'shopproof_delivered_on' => self::DELIVERED,
			'shopproof_refunded_on'  => self::REFUNDED,
		);
		$before = self::clean_date( get_post_meta( $post_id, self::REFUNDED, true ) );
		foreach ( $fields as $field => $key ) {
			$value = isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? self::clean_date( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) ) : '';
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
		$after = self::clean_date( get_post_meta( $post_id, self::REFUNDED, true ) );
		if ( '' !== $after && $after !== $before ) {
			/**
			 * Fires when the merchant enters the day a refund was paid outside WooCommerce.
			 *
			 * @param int    $post_id Withdrawal record.
			 * @param string $day     Day of the refund, Y-m-d.
			 */
			do_action( 'shopproof_refund_date_entered', (int) $post_id, $after );
		}
	}

	/**
	 * Refunds that are overdue or due within three days, and the other withdrawals that still
	 * wait for a refund, from every withdrawal whose refund is not yet marked as sent on the
	 * customer status page. Old withdrawals stay in, so the most overdue refunds never drop out.
	 * A withdrawal sent late or usually without a right runs no refund clock and is not counted
	 * here; the list shows it with its own badge. Records are read in pages to keep memory use low.
	 *
	 * @return array{overdue:int,soon:int,open:int}
	 */
	public static function refund_counts() {
		$ids  = array();
		$page = 1;
		do {
			$batch = get_posts(
				array(
					'post_type'              => Shopproof_Withdrawals::POST_TYPE,
					'post_status'            => 'any',
					'fields'                 => 'ids',
					'posts_per_page'         => self::BATCH,
					'paged'                  => $page,
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- only for the notice on our own list screen.
					'meta_query'             => array(
						'relation' => 'OR',
						array(
							'key'     => Shopproof_Status::META_STATE,
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => Shopproof_Status::META_STATE,
							'value'   => 'refund_sent',
							'compare' => '!=',
						),
					),
				)
			);
			$ids   = array_merge( $ids, $batch );
			$more  = count( $batch ) === self::BATCH;
			++$page;
		} while ( $more );
		$counts = array(
			'overdue' => 0,
			'soon'    => 0,
			'open'    => 0,
		);
		foreach ( $ids as $id ) {
			$clock = self::for_withdrawal( (int) $id );
			if ( null === $clock ) {
				continue;
			}
			if ( 'overdue' === $clock['refund'] || 'today' === $clock['refund'] ) {
				++$counts['overdue'];
			} elseif ( 'due' === $clock['refund'] && $clock['days_left'] <= self::SOON ) {
				++$counts['soon'];
			} elseif ( 'due' === $clock['refund'] || 'waiting' === $clock['refund'] ) {
				++$counts['open'];
			}
		}
		return $counts;
	}

	/**
	 * A short notice above the Withdrawals list when refunds need attention.
	 *
	 * @return void
	 */
	public static function list_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-' . Shopproof_Withdrawals::POST_TYPE !== $screen->id || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$counts = self::refund_counts();
		$parts  = array();
		if ( $counts['overdue'] > 0 ) {
			/* translators: %d: number of refunds */
			$parts[] = sprintf( _n( '%d refund is due today or overdue.', '%d refunds are due today or overdue.', $counts['overdue'], 'shopproof' ), $counts['overdue'] );
		}
		if ( $counts['soon'] > 0 ) {
			/* translators: 1: number of refunds, 2: number of days */
			$parts[] = sprintf( _n( '%1$d refund is due within %2$d days.', '%1$d refunds are due within %2$d days.', $counts['soon'], 'shopproof' ), $counts['soon'], self::SOON );
		}
		if ( array() === $parts ) {
			return;
		}
		$class = $counts['overdue'] > 0 ? 'notice-error' : 'notice-warning';
		echo '<div class="notice ' . esc_attr( $class ) . '"><p>' . esc_html( implode( ' ', $parts ) . ' ' . __( 'See the Deadlines column. Mark refunds made outside WooCommerce on the withdrawal.', 'shopproof' ) ) . '</p></div>';
	}
}
