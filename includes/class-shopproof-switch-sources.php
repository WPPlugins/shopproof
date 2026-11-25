<?php
/**
 * Data the switch assistant copies from two more plugins, read straight from the shop's own
 * database so it works while the other plugin is active and after it was turned off:
 *
 * - Omnibus by iWorks (WordPress.org slug "omnibus", 3.x): its price log, so a shop that switches
 *   keeps its 30-day lowest prices from the first day. Omnibus keeps one post of type
 *   iw_omnibus_price_log per change (post_parent = the product or variation, meta "price",
 *   "price_sale" and "timestamp"), or, before its own move to that log, one "_iwo_price_lowest"
 *   meta row per change on the product.
 * - GPSR for WooCommerce by WP Desk (slug "gpsr-for-woocommerce"): its manufacturer, importer,
 *   trade mark and usage instructions in "_gpsr_*" product meta.
 *
 * The other plugin's data is only read, never changed.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Readers and copy steps for Omnibus and GPSR for WooCommerce.
 */
class Shopproof_Switch_Sources {

	/**
	 * Omnibus's price log post type.
	 */
	const OMNIBUS_POST_TYPE = 'iw_omnibus_price_log';

	/**
	 * Omnibus's older price log, one meta row per change on the product.
	 */
	const OMNIBUS_META = '_iwo_price_lowest';

	/**
	 * Proof log name for rows copied from Omnibus.
	 */
	const OMNIBUS_SOURCE = 'Omnibus';

	/**
	 * Whether the shop has any Omnibus price log, active or not.
	 *
	 * @return bool
	 */
	public static function omnibus_has_data() {
		$wpdb = self::db();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one existence check on the switch page.
		$log = $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE post_type = %s LIMIT 1', $wpdb->posts, self::OMNIBUS_POST_TYPE ) );
		if ( null !== $log ) {
			return true;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one existence check on the switch page.
		return null !== $wpdb->get_var( $wpdb->prepare( 'SELECT 1 FROM %i WHERE meta_key = %s LIMIT 1', $wpdb->postmeta, self::OMNIBUS_META ) );
	}

	/**
	 * Whether the shop has any GPSR for WooCommerce details, active or not.
	 *
	 * @return bool
	 */
	public static function wpdesk_has_data() {
		$wpdb = self::db();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one existence check on the switch page.
		return null !== $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM %i WHERE meta_key IN ('_gpsr_manufacturer_name', '_gpsr_importer_name', '_gpsr_trademark', '_gpsr_instructions_text') AND meta_value <> '' LIMIT 1", $wpdb->postmeta ) );
	}

	/**
	 * WordPress's database object.
	 *
	 * @return wpdb
	 * @throws RuntimeException When WordPress has no database yet.
	 */
	private static function db() {
		global $wpdb;
		if ( ! $wpdb instanceof wpdb ) {
			throw new RuntimeException( 'The WordPress database is not ready.' );
		}
		return $wpdb;
	}

	/**
	 * A stored value as text: scalars as they are, anything else as ''.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private static function text( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * A price from another plugin as a number, or null when it is not a positive price.
	 *
	 * @param mixed $value Value.
	 * @return float|null
	 */
	private static function amount( $value ) {
		$price = Shopproof_Prior_Price::clean_price( self::text( $value ) );
		return '' !== $price && (float) $price > 0 ? (float) $price : null;
	}

	/**
	 * Price history rows from one Omnibus log entry: the selling price ("price", WooCommerce's
	 * current price when the entry was saved) from the time it was saved, and, when the entry
	 * carried a sale that had not started yet, the sale price from its start ("timestamp" is then
	 * the sale's start date).
	 *
	 * @param array<string,mixed> $entry Entry fields.
	 * @param int                 $saved When the entry was saved, 0 when unknown.
	 * @return list<array{time:int,price:string}>
	 */
	public static function omnibus_entry_rows( array $entry, $saved ) {
		$price = isset( $entry['price'] ) ? self::amount( $entry['price'] ) : null;
		$sale  = isset( $entry['price_sale'] ) ? self::amount( $entry['price_sale'] ) : null;
		$stamp = isset( $entry['timestamp'] ) && is_numeric( $entry['timestamp'] ) ? (int) $entry['timestamp'] : 0;
		// Entries without "price_sale" come from Omnibus before 2.5.4, where "price" could already be a
		// sale price that had not started. They are too old for a 30-day window anyway.
		if ( null === $price || ! array_key_exists( 'price_sale', $entry ) ) {
			return array();
		}
		$rows  = array();
		$saved = $saved > 0 ? $saved : $stamp;
		if ( $saved <= 0 ) {
			return array();
		}
		$waiting = null !== $sale && $sale < $price;
		if ( $waiting && $stamp > $saved ) {
			// Saved before a scheduled sale: the price at saving, then the sale from its start.
			$rows[] = array(
				'time'  => $saved,
				'price' => self::text( $entry['price'] ),
			);
			$rows[] = array(
				'time'  => $stamp,
				'price' => self::text( $entry['price_sale'] ),
			);
			return $rows;
		}
		if ( $waiting && $stamp > 0 && $stamp <= $saved ) {
			// The older log has no save time: "timestamp" is the sale start, so the sale price applies from it.
			$rows[] = array(
				'time'  => $stamp,
				'price' => self::text( $entry['price_sale'] ),
			);
			return $rows;
		}
		$rows[] = array(
			'time'  => $saved,
			'price' => self::text( $entry['price'] ),
		);
		return $rows;
	}

	/**
	 * Omnibus's price history for a product or variation, oldest first. Its newer log (one post
	 * per change) when there is one, otherwise its older meta rows.
	 *
	 * @param int $item_id Product or variation.
	 * @return list<array{time:int,price:string}>
	 */
	public static function omnibus_rows( $item_id ) {
		$wpdb = self::db();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- reads Omnibus's own log once per product during a copy.
		$posts = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_date_gmt FROM %i WHERE post_type = %s AND post_parent = %d AND post_status = 'publish' ORDER BY ID ASC", $wpdb->posts, self::OMNIBUS_POST_TYPE, $item_id ), ARRAY_A );
		$rows  = array();
		if ( is_array( $posts ) && array() !== $posts ) {
			foreach ( $posts as $post ) {
				$id    = isset( $post['ID'] ) && is_numeric( $post['ID'] ) ? (int) $post['ID'] : 0;
				$date  = isset( $post['post_date_gmt'] ) ? self::text( $post['post_date_gmt'] ) : '';
				$saved = '' !== $date && '0000-00-00 00:00:00' !== $date ? strtotime( $date . ' UTC' ) : false;
				$entry = array();
				foreach ( array( 'price', 'price_sale', 'timestamp' ) as $key ) {
					$value = get_post_meta( $id, $key, true );
					if ( '' !== $value && null !== $value ) {
						$entry[ $key ] = $value;
					} elseif ( 'price_sale' === $key && metadata_exists( 'post', $id, $key ) ) {
						$entry[ $key ] = '';
					}
				}
				$rows = array_merge( $rows, self::omnibus_entry_rows( $entry, false === $saved ? 0 : $saved ) );
			}
		} else {
			$entries = get_post_meta( $item_id, self::OMNIBUS_META, false );
			foreach ( is_array( $entries ) ? $entries : array() as $entry ) {
				if ( ! is_array( $entry ) ) {
					continue;
				}
				$fields = array();
				foreach ( $entry as $key => $value ) {
					if ( is_string( $key ) ) {
						$fields[ $key ] = $value;
					}
				}
				$rows = array_merge( $rows, self::omnibus_entry_rows( $fields, 0 ) );
			}
		}//end if
		usort(
			$rows,
			static function ( $a, $b ) {
				return $a['time'] <=> $b['time'];
			}
		);
		return $rows;
	}

	/**
	 * Copy Omnibus's price history into Shopproof's, for up to Shopproof_Switch::BATCH products and
	 * variations from $offset. Only history from before Shopproof's own first row of each item is
	 * added, so Shopproof's own records stay as they are and a second run adds nothing. The rows
	 * Shopproof had are sealed first, then the copied ones get a seal of their own that names
	 * Omnibus, so the proof log shows which rows were copied.
	 *
	 * @param int $offset Items already handled.
	 * @return array{copied:int,kept:int,none:int,next:int,rows:int} copied: items that got rows;
	 *         kept: items with an Omnibus history that was not older than Shopproof's; none: items
	 *         without an Omnibus history; next is 0 when every item is done.
	 */
	public static function copy_from_omnibus( $offset ) {
		$result = array(
			'copied' => 0,
			'kept'   => 0,
			'none'   => 0,
			'next'   => 0,
			'rows'   => 0,
		);
		$wpdb   = self::db();
		// Products and variations with their own price; variable and grouped parents are left out below.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- reads product IDs in batches.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM %i WHERE post_type IN ('product', 'product_variation') AND post_status NOT IN ('trash', 'auto-draft') ORDER BY ID ASC LIMIT %d OFFSET %d", $wpdb->posts, Shopproof_Switch::BATCH, max( 0, (int) $offset ) ) );
		$ids = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
		Shopproof_Prior_Price::seal();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product instanceof WC_Product || $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) ) {
				continue;
			}
			$rows = self::omnibus_rows( $id );
			if ( array() === $rows ) {
				++$result['none'];
				continue;
			}
			$added = Shopproof_Prior_Price::add_older( $id, $rows );
			if ( $added > 0 ) {
				++$result['copied'];
				$result['rows'] += $added;
			} else {
				++$result['kept'];
			}
		}
		if ( $result['rows'] > 0 ) {
			Shopproof_Prior_Price::seal( array( 'copied_from' => self::OMNIBUS_SOURCE ) );
		}
		$result['next'] = count( $ids ) === Shopproof_Switch::BATCH ? (int) $offset + Shopproof_Switch::BATCH : 0;
		return $result;
	}

	/**
	 * One contact block from GPSR for WooCommerce's separate fields: street, postcode and city,
	 * country and phone, one per line.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $party   manufacturer or importer.
	 * @return string
	 */
	private static function wpdesk_address( $product, $party ) {
		$get    = static function ( string $field ) use ( $product, $party ) {
			return self::text( $product->get_meta( '_gpsr_' . $party . '_' . $field, true ) );
		};
		$lines  = array( $get( 'address' ), trim( $get( 'postcode' ) . ' ' . $get( 'city' ) ), $get( 'country' ), $get( 'phone' ) );
		$output = array();
		foreach ( $lines as $line ) {
			if ( '' !== $line ) {
				$output[] = $line;
			}
		}
		return implode( "\n", $output );
	}

	/**
	 * GPSR for WooCommerce's details for a product, in Shopproof's fields, or null when it has none.
	 * The manufacturer always; the trade mark as the manufacturer's name when no name is set (GPSR
	 * Art. 19 allows a registered trade mark); the importer as the EU responsible person only when
	 * the shop asked for it; usage instructions as text into the warnings. Instruction files and
	 * certificates have no Shopproof field and are left out.
	 *
	 * @param WC_Product $product              Product.
	 * @param bool       $importer_responsible Copy the importer as the EU responsible person.
	 * @return array<string,string>|null
	 */
	public static function wpdesk_details( $product, $importer_responsible ) {
		$details = array();
		$name    = self::text( $product->get_meta( '_gpsr_manufacturer_name', true ) );
		if ( '' === $name ) {
			$name = self::text( $product->get_meta( '_gpsr_trademark', true ) );
		}
		$address = self::wpdesk_address( $product, 'manufacturer' );
		$email   = self::text( $product->get_meta( '_gpsr_manufacturer_email', true ) );
		if ( '' !== $name || '' !== $address || '' !== $email ) {
			$details['manufacturer_name']    = $name;
			$details['manufacturer_address'] = $address;
			$details['manufacturer_email']   = $email;
		}
		if ( $importer_responsible ) {
			$importer = self::text( $product->get_meta( '_gpsr_importer_name', true ) );
			$address  = self::wpdesk_address( $product, 'importer' );
			$email    = self::text( $product->get_meta( '_gpsr_importer_email', true ) );
			if ( '' !== $importer || '' !== $address || '' !== $email ) {
				$details['responsible_name']    = $importer;
				$details['responsible_address'] = $address;
				$details['responsible_email']   = $email;
			}
		}
		if ( 'text' === self::text( $product->get_meta( '_gpsr_instructions_type', true ) ) ) {
			$instructions = Shopproof_Switch::to_text( self::text( $product->get_meta( '_gpsr_instructions_text', true ) ) );
			if ( '' !== $instructions ) {
				$details['warnings'] = $instructions;
			}
		}
		$details = array_filter(
			$details,
			static function ( $value ) {
				return '' !== $value;
			}
		);
		return array() === $details ? null : $details;
	}

	/**
	 * Copy GPSR for WooCommerce's details into Shopproof's own product fields, for up to
	 * Shopproof_Switch::BATCH products from $offset, with the same rules as the Germanized copy: a
	 * product with any of its own Shopproof manufacturer or EU contact details keeps the whole set,
	 * and warnings are filled only when empty.
	 *
	 * @param int  $offset               Products already handled.
	 * @param bool $importer_responsible Copy the importer as the EU responsible person.
	 * @return array{copied:int,kept:int,none:int,next:int}
	 */
	public static function copy_from_wpdesk( $offset, $importer_responsible ) {
		$result = array(
			'copied' => 0,
			'kept'   => 0,
			'none'   => 0,
			'next'   => 0,
		);
		$ids    = wc_get_products(
			array(
				'limit'   => Shopproof_Switch::BATCH,
				'offset'  => max( 0, (int) $offset ),
				'orderby' => 'ID',
				'order'   => 'ASC',
				'status'  => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'type'    => array_keys( wc_get_product_types() ),
				'return'  => 'ids',
			)
		);
		$ids    = is_array( $ids ) ? $ids : array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$source = self::wpdesk_details( $product, $importer_responsible );
			if ( null === $source ) {
				++$result['none'];
				continue;
			}
			++$result[ Shopproof_Switch::apply_details( $product, $source ) ? 'copied' : 'kept' ];
		}
		$result['next'] = count( $ids ) === Shopproof_Switch::BATCH ? (int) $offset + Shopproof_Switch::BATCH : 0;
		return $result;
	}
}
