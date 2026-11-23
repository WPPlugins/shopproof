<?php
/**
 * The day an order was delivered, from shipment plugins that know it (gap audit 22 Nov 2026,
 * gap 14). Without it the deadline clock counts from the day the order was marked complete,
 * which is usually the day it shipped. Read only, nothing is stored, and nothing contacts another
 * server: these plugins already hold the carrier's answer in the shop's own database.
 *
 * - Germanized for WooCommerce and Shiptastic (formerly Germanized Shipments, by vendidero),
 *   including their DHL, Deutsche Post, DPD, GLS, Hermes and UPS integrations: each shipment of
 *   the order with status "delivered" and the carrier's delivered time in its tracking events.
 * - TrackShip for WooCommerce, which Advanced Shipment Tracking (zorem) uses for delivery
 *   updates: each tracking number's shipment status "delivered" and its last event time.
 * - Older Advanced Shipment Tracking versions that kept the TrackShip status in the order meta
 *   "shipment_status".
 *
 * The official DHL for WooCommerce plugin prints labels but does not store a delivered date, so
 * there is nothing to read from it. A split delivery counts only once every shipment is
 * delivered, and then from the last one, as Art. 9(2)(b)(ii) Directive 2011/83/EU says.
 * Other plugins can add a day with the filter shopproof_delivered_on.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Delivered days from shipment plugins.
 */
class Shopproof_Delivery_Sources {

	/**
	 * The day the last parcel of the order was delivered, and which plugin said so.
	 *
	 * @param WC_Order $order Order.
	 * @return array{day:string,source:string} Day as Y-m-d in the shop's time zone ('' when no plugin knows).
	 */
	public static function delivered( $order ) {
		$found = array(
			'day'    => '',
			'source' => '',
		);
		foreach ( array(
			'Germanized' => array( __CLASS__, 'from_shiptastic' ),
			'TrackShip'  => array( __CLASS__, 'from_trackship' ),
			'AST'        => array( __CLASS__, 'from_ast_meta' ),
		) as $source => $reader ) {
			try {
				$day = call_user_func( $reader, $order );
			} catch ( Throwable $e ) {
				// A plugin's own error must never break the withdrawal screens.
				$day = '';
			}
			if ( '' !== $day ) {
				$found = array(
					'day'    => $day,
					'source' => $source,
				);
				break;
			}
		}
		/**
		 * The day an order was delivered (Y-m-d in the shop's time zone), '' when unknown.
		 *
		 * @param string   $day   The day found so far.
		 * @param WC_Order $order The order.
		 */
		$day = Shopproof_Withdrawal_Clock::clean_date( (string) apply_filters( 'shopproof_delivered_on', $found['day'], $order ) );
		if ( $day !== $found['day'] ) {
			$found = array(
				'day'    => $day,
				'source' => '' !== $day ? 'other' : '',
			);
		}
		return $found;
	}

	/**
	 * The latest of some days, or '' when any is unknown (a parcel not yet delivered).
	 *
	 * @param array<int, string> $days Days as Y-m-d, '' for a parcel without a delivered day.
	 * @return string
	 */
	public static function last_of_all( array $days ) {
		if ( array() === $days || in_array( '', $days, true ) ) {
			return '';
		}
		sort( $days );
		return (string) end( $days );
	}

	/**
	 * A stored value as text, '' when it is not text.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function text( $value ) {
		return is_string( $value ) ? $value : '';
	}

	/**
	 * A time as a day in the shop's time zone.
	 *
	 * @param mixed $time DateTimeInterface, Unix time or a date string (UTC unless it says otherwise).
	 * @return string Y-m-d, '' when unreadable.
	 */
	public static function shop_day( $time ) {
		if ( $time instanceof DateTimeInterface ) {
			$stamp = $time->getTimestamp();
		} elseif ( is_int( $time ) || ( is_string( $time ) && ctype_digit( $time ) ) ) {
			$stamp = (int) $time;
		} elseif ( is_string( $time ) && '' !== trim( $time ) && 0 !== strpos( trim( $time ), '0000-00-00' ) ) {
			$stamp = strtotime( trim( $time ) . ( preg_match( '/(Z|[+-]\d{2}:?\d{2}|UTC|GMT)$/i', trim( $time ) ) ? '' : ' UTC' ) );
		} else {
			return '';
		}
		if ( false === $stamp || $stamp <= 0 ) {
			return '';
		}
		return ( new DateTimeImmutable( '@' . $stamp ) )->setTimezone( wp_timezone() )->format( 'Y-m-d' );
	}

	/**
	 * Germanized for WooCommerce and Shiptastic: every outgoing shipment delivered, with the
	 * carrier's delivered time from its tracking events.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function from_shiptastic( $order ) {
		if ( function_exists( 'wc_stc_get_shipments_by_order' ) ) {
			$shipments = wc_stc_get_shipments_by_order( $order );
		} elseif ( function_exists( 'wc_gzd_get_shipments_by_order' ) ) {
			$shipments = wc_gzd_get_shipments_by_order( $order );
		} else {
			return '';
		}
		if ( ! is_array( $shipments ) ) {
			return '';
		}
		$days = array();
		foreach ( $shipments as $shipment ) {
			if ( ! is_object( $shipment ) || ( method_exists( $shipment, 'get_type' ) && 'simple' !== $shipment->get_type() ) ) {
				continue;
			}
			if ( method_exists( $shipment, 'has_status' ) && $shipment->has_status( 'cancelled' ) ) {
				continue;
			}
			$day = '';
			if ( method_exists( $shipment, 'has_status' ) && $shipment->has_status( 'delivered' ) && method_exists( $shipment, 'get_remote_statuses' ) ) {
				foreach ( (array) $shipment->get_remote_statuses() as $status ) {
					if ( is_object( $status ) && method_exists( $status, 'is_delivered' ) && $status->is_delivered() && method_exists( $status, 'get_delivered_at' ) ) {
						$day = self::shop_day( $status->get_delivered_at() );
						if ( '' === $day && method_exists( $status, 'get_last_updated' ) ) {
							$day = self::shop_day( $status->get_last_updated() );
						}
						if ( '' !== $day ) {
							break;
						}
					}
				}
			}
			// A shipment marked delivered by hand has no carrier time: the day stays unknown.
			$days[] = $day;
		}//end foreach
		return self::last_of_all( $days );
	}

	/**
	 * TrackShip for WooCommerce: every tracking number of the order delivered, from its last event.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function from_trackship( $order ) {
		if ( ! function_exists( 'trackship_for_woocommerce' ) ) {
			return '';
		}
		$trackship = trackship_for_woocommerce();
		if ( ! is_object( $trackship ) || ! isset( $trackship->actions ) || ! is_object( $trackship->actions ) || ! method_exists( $trackship->actions, 'get_shipment_rows' ) ) {
			return '';
		}
		$rows = $trackship->actions->get_shipment_rows( $order->get_id() );
		if ( ! is_array( $rows ) ) {
			return '';
		}
		$days = array();
		foreach ( $rows as $row ) {
			if ( ! is_object( $row ) ) {
				continue;
			}
			$pending = isset( $row->pending_status ) ? self::text( $row->pending_status ) : '';
			$status  = '' !== $pending ? $pending : ( isset( $row->shipment_status ) ? self::text( $row->shipment_status ) : '' );
			if ( in_array( $status, array( 'label_cancelled', 'invalid_tracking' ), true ) ) {
				continue;
			}
			$days[] = 'delivered' === $status && isset( $row->last_event_time ) ? self::shop_day( self::text( $row->last_event_time ) ) : '';
		}
		return self::last_of_all( $days );
	}

	/**
	 * Advanced Shipment Tracking before TrackShip moved into its own plugin: the order meta
	 * "shipment_status", one entry per tracking number with status and status_date.
	 *
	 * @param WC_Order $order Order.
	 * @return string
	 */
	public static function from_ast_meta( $order ) {
		$entries = $order->get_meta( 'shipment_status', true );
		if ( ! is_array( $entries ) || array() === $entries ) {
			return '';
		}
		$days = array();
		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$status = isset( $entry['status'] ) ? self::text( $entry['status'] ) : '';
			$days[] = 'delivered' === $status && isset( $entry['status_date'] ) ? self::shop_day( $entry['status_date'] ) : '';
		}
		return self::last_of_all( $days );
	}
}
