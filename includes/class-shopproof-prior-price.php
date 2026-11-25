<?php
/**
 * 30-day lowest price on price reductions (Directive 98/6/EC Art. 6a, decision 0040).
 *
 * Shopproof keeps a price history of every product and variation in its own table: a row each
 * time the selling price changes, written when a product is saved (which also covers
 * WooCommerce's scheduled sales) and by a daily sweep that catches prices changed past the
 * product API. From it, the product page and every product list show one line right below a
 * reduced price: "Lowest price in the 30 days before the reduction: €89.99". The steps are the
 * same as the Shopify app's and the Shopware plugin's (packages/prior-price, vectors.json).
 *
 * Once a day the new history rows are sealed into the proof log (decision 0013), so the shop can
 * later show that the history was not changed.
 *
 * The line is off until the shop switches it on, so an update never changes a live shop. The
 * history is recorded from the update on, so it is there when the shop needs it.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Price history, the prior price, the line below the price, the product fields and the admin part.
 */
class Shopproof_Prior_Price {

	const TABLE         = 'shopproof_price_history';
	const DB_VERSION    = '1';
	const DB_OPTION     = 'shopproof_price_history_db';
	const OPTION        = 'shopproof_prior_price';
	const SEALED_OPTION = 'shopproof_price_history_sealed';
	const META_MANUAL   = '_shopproof_prior_price';
	const SWEEP_HOOK    = 'shopproof_price_sweep';
	const DAYS          = 30;
	const SEAL_CHUNK    = 2000;

	/**
	 * Time used instead of now, for tests.
	 *
	 * @var int|null
	 */
	public static $now = null;

	/**
	 * History rows read in this request, by product id.
	 *
	 * @var array<int,list<array{at:string,price:string}>>
	 */
	private static $cache = array();

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		self::maybe_install();
		add_action( 'woocommerce_after_product_object_save', array( __CLASS__, 'on_save' ) );
		add_action( self::SWEEP_HOOK, array( __CLASS__, 'run_sweep' ) );
		// Runs just before the proof log's daily snapshot, so the seal and the snapshot sit together.
		add_action( Shopproof_Proof_Log::CRON_HOOK, array( __CLASS__, 'daily' ), 5 );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'strike_html' ), 5, 2 );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 14, 2 );
		add_action( 'woocommerce_product_options_pricing', array( __CLASS__, 'product_fields' ), 6 );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );
		add_action( 'woocommerce_variation_options_pricing', array( __CLASS__, 'variation_fields' ), 6, 3 );
		add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save_variation' ), 10, 2 );
		add_action( 'admin_post_shopproof_prior_price', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_shopproof_price_history_csv', array( __CLASS__, 'handle_csv' ) );
	}

	/**
	 * The WordPress database object.
	 *
	 * @return wpdb
	 * @throws RuntimeException When WordPress has not set up its database.
	 */
	private static function db() {
		global $wpdb;
		if ( ! $wpdb instanceof wpdb ) {
			throw new RuntimeException( 'The WordPress database is not ready.' );
		}
		return $wpdb;
	}

	/**
	 * Full table name.
	 *
	 * @return string
	 */
	public static function table() {
		return self::db()->prefix . self::TABLE;
	}

	/**
	 * Now, as a Unix time.
	 *
	 * @return int
	 */
	public static function now() {
		return null !== self::$now ? self::$now : time();
	}

	/**
	 * Create the table once per schema version and sweep soon after, so every product gets its
	 * first price without waiting a day.
	 *
	 * @return void
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION === get_option( self::DB_OPTION ) ) {
			return;
		}
		$wpdb = self::db();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				product_id bigint(20) unsigned NOT NULL,
				recorded_at char(20) NOT NULL,
				price varchar(32) NOT NULL,
				PRIMARY KEY  (id),
				KEY product (product_id,id)
			) {$charset};"
		);
		update_option( self::DB_OPTION, self::DB_VERSION, false );
		if ( ! wp_next_scheduled( self::SWEEP_HOOK ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::SWEEP_HOOK );
		}
	}

	/**
	 * The shop's settings: whether the line shows, whether the 30-day low is crossed out instead
	 * of the regular price, and whether it shows next to another plugin's line.
	 *
	 * @return array{on:bool,strike:bool,prefer:bool}
	 */
	public static function settings() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		return array(
			'on'     => ! empty( $stored['on'] ),
			'strike' => ! empty( $stored['strike'] ),
			'prefer' => ! empty( $stored['prefer'] ),
		);
	}

	/**
	 * Whether the line shows on the shop: switched on, and not while another plugin shows the
	 * 30-day price, until the shop chooses Shopproof's.
	 *
	 * @return bool
	 */
	public static function active() {
		$settings = self::settings();
		return $settings['on'] && ( array() === Shopproof_Compat::prior_price_providers() || $settings['prefer'] );
	}

	/**
	 * A price as WooCommerce stores it ("19.99"), or '' when it is not one.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function clean_price( $value ) {
		if ( is_int( $value ) || is_float( $value ) ) {
			$value = (string) $value;
		}
		$text = is_string( $value ) ? str_replace( ',', '.', trim( $value ) ) : '';
		if ( 1 !== preg_match( '/^\d{1,12}(\.\d{1,6})?$/', $text ) ) {
			return '';
		}
		return $text;
	}

	/**
	 * Add a history row when the price differs from the last one recorded.
	 *
	 * @param int      $product_id Product or variation.
	 * @param mixed    $price      Selling price as stored.
	 * @param int|null $time       When the price started to apply; now when null.
	 * @return bool Whether a row was added.
	 */
	public static function record( $product_id, $price, $time = null ) {
		$price = self::clean_price( $price );
		if ( $product_id <= 0 || '' === $price ) {
			return false;
		}
		self::maybe_install();
		$wpdb = self::db();
		// The latest by time: rows copied from another plugin's history are older but come later.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table, the latest row must never come from a cache.
		$last = $wpdb->get_var( $wpdb->prepare( 'SELECT price FROM %i WHERE product_id = %d ORDER BY recorded_at DESC, id DESC LIMIT 1', self::table(), $product_id ) );
		if ( is_string( $last ) && (float) $last === (float) $price ) {
			return false;
		}
		unset( self::$cache[ $product_id ] );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- append-only history in its own table.
		return false !== $wpdb->insert(
			self::table(),
			array(
				'product_id'  => $product_id,
				'recorded_at' => gmdate( 'Y-m-d\TH:i:s\Z', null !== $time ? $time : self::now() ),
				'price'       => $price,
			),
			array( '%d', '%s', '%s' )
		);
	}

	/**
	 * Add price history from before Shopproof's own first row for a product, copied from another
	 * plugin. Only rows strictly older than the first row Shopproof already has are added (all rows
	 * when it has none), and none from the future, so running a copy again adds nothing twice and
	 * never changes what Shopproof recorded itself. A row the same as the one before it is left out.
	 *
	 * @param int                                $product_id Product or variation.
	 * @param list<array{time:int,price:string}> $rows       Each the price from "time" on.
	 * @return int Rows added.
	 */
	public static function add_older( $product_id, array $rows ) {
		if ( $product_id <= 0 ) {
			return 0;
		}
		self::maybe_install();
		$wpdb = self::db();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table, must be current.
		$first = $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(recorded_at) FROM %i WHERE product_id = %d', self::table(), $product_id ) );
		$limit = is_string( $first ) ? self::seconds( Shopproof_Proof_Log::time_text( $first ) ) : null;
		$limit = null !== $limit ? $limit : self::now() + 1;
		usort(
			$rows,
			static function ( $a, $b ) {
				return $a['time'] <=> $b['time'];
			}
		);
		$added = 0;
		$prev  = null;
		foreach ( $rows as $row ) {
			$price = self::clean_price( $row['price'] );
			if ( '' === $price || $row['time'] <= 0 || $row['time'] >= $limit || $row['time'] > self::now() ) {
				continue;
			}
			if ( null !== $prev && (float) $prev === (float) $price ) {
				continue;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- append-only history in its own table.
			$ok = false !== $wpdb->insert(
				self::table(),
				array(
					'product_id'  => $product_id,
					'recorded_at' => gmdate( 'Y-m-d\TH:i:s\Z', $row['time'] ),
					'price'       => $price,
				),
				array( '%d', '%s', '%s' )
			);
			if ( $ok ) {
				++$added;
				$prev = $price;
			}
		}//end foreach
		if ( $added > 0 ) {
			unset( self::$cache[ $product_id ] );
		}
		return $added;
	}

	/**
	 * Record the price whenever a product or variation is saved. A variable or grouped product's
	 * own price only sums up its children, so it is left out.
	 *
	 * @param mixed $product Saved product.
	 * @return void
	 */
	public static function on_save( $product ) {
		if ( ! $product instanceof WC_Product || $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) ) {
			return;
		}
		if ( in_array( $product->get_status( 'edit' ), array( 'trash', 'auto-draft' ), true ) ) {
			return;
		}
		self::record( $product->get_id(), $product->get_price( 'edit' ) );
	}

	/**
	 * Catch prices changed past the product API (direct database edits, some importers): compare
	 * every product's and variation's stored price with the last one recorded.
	 *
	 * @return int Rows added.
	 */
	public static function sweep() {
		self::maybe_install();
		$wpdb = self::db();
		// One price per item: variable and grouped parents keep several _price rows and are left out.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a daily sweep over WooCommerce's own price meta.
		$current = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID AS id, MIN(m.meta_value) AS price FROM %i p
				INNER JOIN %i m ON m.post_id = p.ID AND m.meta_key = '_price'
				WHERE p.post_type IN ('product', 'product_variation') AND p.post_status NOT IN ('trash', 'auto-draft')
				AND NOT EXISTS ( SELECT 1 FROM %i c WHERE c.post_parent = p.ID AND c.post_type = 'product_variation' )
				GROUP BY p.ID HAVING COUNT(m.meta_id) = 1",
				$wpdb->posts,
				$wpdb->postmeta,
				$wpdb->posts
			),
			ARRAY_A
		);
		// The latest row by time per product (copied rows are older but have later ids).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table.
		$latest = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT h.product_id AS id, h.price AS price FROM %i h WHERE NOT EXISTS ( SELECT 1 FROM %i n WHERE n.product_id = h.product_id AND ( n.recorded_at > h.recorded_at OR ( n.recorded_at = h.recorded_at AND n.id > h.id ) ) )',
				self::table(),
				self::table()
			),
			ARRAY_A
		);
		$known  = array();
		foreach ( is_array( $latest ) ? $latest : array() as $row ) {
			$known[ self::num( $row, 'id' ) ] = self::str( $row, 'price' );
		}
		$added = 0;
		foreach ( is_array( $current ) ? $current : array() as $row ) {
			$id    = self::num( $row, 'id' );
			$price = self::clean_price( $row['price'] );
			if ( '' === $price || ( isset( $known[ $id ] ) && (float) $known[ $id ] === (float) $price ) ) {
				continue;
			}
			if ( self::record( $id, $price ) ) {
				++$added;
			}
		}
		return $added;
	}

	/**
	 * A field of a database row as text.
	 *
	 * @param mixed  $row Row.
	 * @param string $key Field.
	 * @return string
	 */
	private static function str( $row, $key ) {
		return is_array( $row ) && isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';
	}

	/**
	 * A field of a database row as a whole number, 0 when it is not one.
	 *
	 * @param mixed  $row Row.
	 * @param string $key Field.
	 * @return int
	 */
	private static function num( $row, $key ) {
		return is_array( $row ) && isset( $row[ $key ] ) && is_numeric( $row[ $key ] ) ? (int) $row[ $key ] : 0;
	}

	/**
	 * The sweep as a scheduled task.
	 *
	 * @return void
	 */
	public static function run_sweep() {
		self::sweep();
	}

	/**
	 * Daily: sweep, then seal the new rows into the proof log.
	 *
	 * @return void
	 */
	public static function daily() {
		self::sweep();
		self::seal();
	}

	/**
	 * SHA-256 over history rows, in id order, one "id|product|time|price" line each.
	 *
	 * @param int $first First id.
	 * @param int $last  Last id.
	 * @return array{hash:string,rows:int}
	 */
	public static function rows_hash( $first, $last ) {
		$wpdb = self::db();
		$ctx  = hash_init( 'sha256' );
		$rows = 0;
		$from = $first;
		while ( $from <= $last ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table, read in chunks.
			$chunk = $wpdb->get_results( $wpdb->prepare( 'SELECT id, product_id, recorded_at, price FROM %i WHERE id >= %d AND id <= %d ORDER BY id ASC LIMIT %d', self::table(), $from, $last, self::SEAL_CHUNK ), ARRAY_A );
			if ( ! is_array( $chunk ) || array() === $chunk ) {
				break;
			}
			foreach ( $chunk as $row ) {
				hash_update( $ctx, self::num( $row, 'id' ) . '|' . self::num( $row, 'product_id' ) . '|' . Shopproof_Proof_Log::time_text( self::str( $row, 'recorded_at' ) ) . '|' . self::str( $row, 'price' ) . "\n" );
				++$rows;
				$from = self::num( $row, 'id' ) + 1;
			}
		}
		return array(
			'hash' => hash_final( $ctx ),
			'rows' => $rows,
		);
	}

	/**
	 * Seal the rows added since the last seal into the proof log: their count, first and last id
	 * and a hash over them. Nothing when there are no new rows.
	 *
	 * @param array<string,string> $extra More for the summary, such as where copied rows came from.
	 * @return bool Whether an entry was written.
	 */
	public static function seal( array $extra = array() ) {
		self::maybe_install();
		$wpdb   = self::db();
		$sealed = get_option( self::SEALED_OPTION, 0 );
		$sealed = is_numeric( $sealed ) ? (int) $sealed : 0;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table.
		$last = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) FROM %i', self::table() ) );
		if ( $last <= $sealed ) {
			return false;
		}
		$digest = self::rows_hash( $sealed + 1, $last );
		$ok     = Shopproof_Proof_Log::append(
			'prices',
			array(
				'first_id' => $sealed + 1,
				'last_id'  => $last,
				'rows'     => $digest['rows'],
				'sha256'   => $digest['hash'],
			) + $extra
		);
		if ( $ok ) {
			update_option( self::SEALED_OPTION, $last, false );
		}
		return $ok;
	}

	/**
	 * Check every seal in the proof log against the history rows as they are now.
	 *
	 * @return array{seals:int,broken:list<array{first_id:int,last_id:int}>}
	 */
	public static function verify_seals() {
		$seals  = 0;
		$broken = array();
		$after  = 0;
		do {
			$rows = Shopproof_Proof_Log::rows( $after, 500 );
			foreach ( $rows as $row ) {
				$after = $row['id'];
				if ( 'prices' !== $row['type'] ) {
					continue;
				}
				$summary = json_decode( $row['summary'], true );
				if ( ! is_array( $summary ) || ! isset( $summary['first_id'], $summary['last_id'], $summary['sha256'] ) ) {
					continue;
				}
				++$seals;
				$now = self::rows_hash( self::num( $summary, 'first_id' ), self::num( $summary, 'last_id' ) );
				if ( ! hash_equals( self::str( $summary, 'sha256' ), $now['hash'] ) ) {
					$broken[] = array(
						'first_id' => self::num( $summary, 'first_id' ),
						'last_id'  => self::num( $summary, 'last_id' ),
					);
				}
			}
			$got = count( $rows );
		} while ( 500 === $got );
		return array(
			'seals'  => $seals,
			'broken' => $broken,
		);
	}

	/**
	 * A product's history, oldest first.
	 *
	 * @param int $product_id Product or variation.
	 * @return list<array{at:string,price:string}>
	 */
	public static function history( $product_id ) {
		if ( isset( self::$cache[ $product_id ] ) ) {
			return self::$cache[ $product_id ];
		}
		self::maybe_install();
		$wpdb = self::db();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table, kept for the request in self::$cache.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT recorded_at, price FROM %i WHERE product_id = %d ORDER BY id ASC', self::table(), $product_id ), ARRAY_A );
		$out  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$out[] = array(
				'at'    => Shopproof_Proof_Log::time_text( self::str( $row, 'recorded_at' ) ),
				'price' => self::str( $row, 'price' ),
			);
		}
		self::$cache[ $product_id ] = $out;
		return $out;
	}

	/**
	 * "2026-11-22T10:00:00Z" as a Unix time, or null.
	 *
	 * @param mixed $at Time text.
	 * @return int|null
	 */
	private static function seconds( $at ) {
		if ( ! is_string( $at ) || 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $at ) ) {
			return null;
		}
		$time = strtotime( $at );
		return false === $time ? null : $time;
	}

	/**
	 * The lowest price of some history rows.
	 *
	 * @param list<array{t:int,price:string,n:float}> $rows Rows.
	 * @return string|null
	 */
	private static function lowest( array $rows ) {
		$low = null;
		foreach ( $rows as $row ) {
			if ( null === $low || $row['n'] < $low['n'] ) {
				$low = $row;
			}
		}
		return null === $low ? null : $low['price'];
	}

	/**
	 * The prior price from a price history: the same steps as packages/prior-price/index.mjs.
	 *
	 * @param array<mixed> $rows       Rows {at, price}, each the price from "at" until the next row.
	 * @param string       $created_at When the product was created ("Y-m-d\TH:i:s\Z"), or ''.
	 * @param int          $days       Window in days.
	 * @return array{status:string,price:string|null,since:string|null,start:string|null}
	 */
	public static function compute( array $rows, $created_at = '', $days = self::DAYS ) {
		$list = array();
		foreach ( $rows as $row ) {
			$time  = is_array( $row ) && isset( $row['at'] ) ? self::seconds( $row['at'] ) : null;
			$price = is_array( $row ) && isset( $row['price'] ) && is_scalar( $row['price'] ) ? self::str( $row, 'price' ) : '';
			if ( null === $time || '' === $price || ! is_numeric( $price ) ) {
				continue;
			}
			$list[] = array(
				't'     => $time,
				'price' => $price,
				'n'     => (float) $price,
			);
		}
		usort(
			$list,
			static function ( $a, $b ) {
				return $a['t'] <=> $b['t'];
			}
		);
		$nothing = array(
			'status' => 'none',
			'price'  => null,
			'since'  => null,
			'start'  => null,
		);
		if ( array() === $list ) {
			return $nothing;
		}
		$iso           = static function ( int $time ): string {
			return gmdate( 'Y-m-d\TH:i:s\Z', $time );
		};
		$first_seen    = $list[0]['t'];
		$created       = self::seconds( $created_at );
		$from_creation = null !== $created && $first_seen <= $created + DAY_IN_SECONDS;

		$start_index = -1;
		$size        = count( $list );
		for ( $i = $size - 1; $i > 0; $i-- ) {
			if ( $list[ $i ]['n'] < $list[ $i - 1 ]['n'] ) {
				$start_index = $i;
				break;
			}
		}
		$unknown           = $nothing;
		$unknown['status'] = 'unknown';

		if ( -1 === $start_index ) {
			if ( ! $from_creation ) {
				return $unknown;
			}
			return array(
				'status' => 'since',
				'price'  => self::lowest( $list ),
				'since'  => $iso( max( (int) $created, 0 ) ),
				'start'  => null,
			);
		}

		$start     = $list[ $start_index ]['t'];
		$from      = $start - $days * DAY_IN_SECONDS;
		$in_force  = -1;
		$candidate = array();
		for ( $i = 0; $i < $start_index; $i++ ) {
			if ( $list[ $i ]['t'] <= $from ) {
				$in_force = $i;
			}
		}
		for ( $i = max( $in_force, 0 ); $i < $start_index; $i++ ) {
			$candidate[] = $list[ $i ];
		}
		$low = self::lowest( $candidate );
		if ( $first_seen <= $from ) {
			return array(
				'status' => 'known',
				'price'  => $low,
				'since'  => null,
				'start'  => $iso( $start ),
			);
		}
		if ( $from_creation && $created > $from ) {
			return array(
				'status' => 'since',
				'price'  => $low,
				'since'  => $iso( (int) $created ),
				'start'  => $iso( $start ),
			);
		}
		$unknown['start'] = $iso( $start );
		return $unknown;
	}

	/**
	 * What Shopproof knows about a product's prior price.
	 *
	 * Status: off_sale (not reduced), known, since (newer than 30 days), manual (typed in the
	 * editor because the history is too short) or missing.
	 *
	 * @param WC_Product $product Product or variation (not a variable parent).
	 * @return array{status:string,price:string|null,since:string|null,start:string|null}
	 */
	public static function for_product( $product ) {
		$result = array(
			'status' => 'off_sale',
			'price'  => null,
			'since'  => null,
			'start'  => null,
		);
		if ( $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) || ! $product->is_on_sale( 'view' ) ) {
			return $result;
		}
		$created  = $product->get_date_created();
		$computed = self::compute( self::history( $product->get_id() ), null !== $created ? gmdate( 'Y-m-d\TH:i:s\Z', $created->getTimestamp() ) : '' );
		if ( in_array( $computed['status'], array( 'known', 'since' ), true ) ) {
			return $computed;
		}
		$manual = self::clean_price( Shopproof_Notes::meta( $product, self::META_MANUAL ) );
		if ( '' !== $manual ) {
			return array(
				'status' => 'manual',
				'price'  => $manual,
				'since'  => null,
				'start'  => $computed['start'],
			);
		}
		$result['status'] = 'missing';
		$result['start']  = $computed['start'];
		return $result;
	}

	/**
	 * A stored price as the shop shows it (with or without tax, as the shop's display setting
	 * says), as plain text, for example "€89.99".
	 *
	 * @param WC_Product $product Product.
	 * @param string     $price   Stored price.
	 * @return string
	 */
	public static function display_price( $product, $price ) {
		$shown = wc_get_price_to_display( $product, array( 'price' => (float) $price ) );
		return html_entity_decode( wp_strip_all_tags( wc_price( $shown ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * The shopper line for a product, or '' when there is none to show.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return string HTML.
	 */
	public static function note( $product ) {
		$prior = self::for_product( $product );
		if ( null === $prior['price'] ) {
			return '';
		}
		$price = self::display_price( $product, $prior['price'] );
		if ( 'since' === $prior['status'] && null !== $prior['since'] ) {
			$time   = strtotime( $prior['since'] );
			$format = get_option( 'date_format' );
			$date   = wp_date( is_string( $format ) && '' !== $format ? $format : 'j F Y', false !== $time ? $time : 0 );
			$text   = Shopproof_Notes::t(
				'notices.priorPriceSince',
				array(
					'date'  => is_string( $date ) ? $date : '',
					'price' => $price,
				)
			);
		} else {
			$text = Shopproof_Notes::t( 'notices.priorPrice', array( 'price' => $price ) );
		}
		if ( '' === $text ) {
			return '';
		}
		Shopproof_Notes::enqueue_style();
		return '<small class="shopproof-prior-price">' . esc_html( $text ) . '</small>';
	}

	/**
	 * The line right below every reduced price: product page, lists, product blocks and the
	 * chosen variation.
	 *
	 * @param mixed $html    Price HTML.
	 * @param mixed $product Product.
	 * @return mixed
	 */
	public static function price_html( $html, $product = null ) {
		if ( ! is_string( $html ) || '' === $html || ! $product instanceof WC_Product || ( is_admin() && ! wp_doing_ajax() ) || ! self::active() ) {
			return $html;
		}
		return $html . self::note( $product );
	}

	/**
	 * When the shop chose it, cross out the 30-day low instead of the regular price, so the
	 * reduction shoppers see is the one the law counts (CJEU C-330/23). Without a known prior
	 * price, or when it is not above the sale price, the theme's price stays as it is.
	 *
	 * @param mixed $html    Price HTML.
	 * @param mixed $product Product.
	 * @return mixed
	 */
	public static function strike_html( $html, $product = null ) {
		if ( ! is_string( $html ) || '' === $html || ! $product instanceof WC_Product || ( is_admin() && ! wp_doing_ajax() ) || ! self::active() || ! self::settings()['strike'] ) {
			return $html;
		}
		$prior = self::for_product( $product );
		if ( null === $prior['price'] ) {
			return $html;
		}
		$was = wc_get_price_to_display( $product, array( 'price' => (float) $prior['price'] ) );
		$now = wc_get_price_to_display( $product );
		if ( $was <= $now ) {
			return wc_price( $now ) . $product->get_price_suffix();
		}
		return wc_format_sale_price( (string) $was, (string) $now ) . $product->get_price_suffix();
	}

	/**
	 * Products and variations on sale, with what Shopproof would show, for the admin list and the
	 * Overview: up to 200.
	 *
	 * @return list<array{id:int,edit:int,name:string,status:string,price:string|null,regular:string,higher:bool}>
	 */
	public static function on_sale() {
		$ids          = array();
		self::$capped = false;
		foreach ( wc_get_product_ids_on_sale() as $raw_id ) {
			if ( ! is_numeric( $raw_id ) ) {
				continue;
			}
			if ( count( $ids ) >= 400 ) {
				self::$capped = true;
				break;
			}
			$ids[] = (int) $raw_id;
		}
		$out = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product instanceof WC_Product || $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) || ! $product->is_on_sale( 'view' ) ) {
				continue;
			}
			$prior   = self::for_product( $product );
			$regular = self::clean_price( $product->get_regular_price( 'edit' ) );
			$out[]   = array(
				'id'      => $id,
				'edit'    => $product->get_parent_id() > 0 ? $product->get_parent_id() : $id,
				'name'    => $product->get_name(),
				'status'  => $prior['status'],
				'price'   => $prior['price'],
				'regular' => $regular,
				// The crossed-out regular price is higher than the 30-day low: the shown reduction is bigger than the real one.
				'higher'  => null !== $prior['price'] && '' !== $regular && (float) $regular > (float) $prior['price'] + 0.000001,
			);
			if ( count( $out ) >= 200 ) {
				self::$capped = self::$capped || end( $ids ) !== $id;
				break;
			}
		}//end foreach
		return $out;
	}

	/**
	 * Whether the last on_sale() stopped before it saw every product on sale, so a count of 0
	 * missing means none missing among those checked, not in the whole shop.
	 *
	 * @var bool
	 */
	private static $capped = false;

	/**
	 * Counts for the Overview.
	 *
	 * @return array{on_sale:int,missing:int,higher:int,capped:bool}
	 */
	public static function counts() {
		$list = self::on_sale();
		return array(
			'capped'  => self::$capped,
			'on_sale' => count( $list ),
			'missing' => count(
				array_filter(
					$list,
					static function ( $item ) {
						return 'missing' === $item['status'];
					}
				)
			),
			'higher'  => count(
				array_filter(
					$list,
					static function ( $item ) {
						return $item['higher'];
					}
				)
			),
		);
	}

	/**
	 * The help line under the editor field: what Shopproof shows for this product now.
	 *
	 * @param WC_Product|null $product Product or variation.
	 * @return string
	 */
	private static function editor_status( $product ) {
		if ( ! $product instanceof WC_Product || 0 === $product->get_id() ) {
			return __( 'Shopproof records the price each time it changes. Fill this in only for a sale that started before Shopproof had 30 days of prices.', 'shopproof' );
		}
		$prior = self::for_product( $product );
		switch ( $prior['status'] ) {
			case 'known':
				/* translators: %s: price, for example "€89.99" */
				return sprintf( __( 'From the price history: %s. Shopproof uses that, not this field.', 'shopproof' ), self::display_price( $product, (string) $prior['price'] ) );
			case 'since':
				/* translators: %s: price, for example "€89.99" */
				return sprintf( __( 'This product is newer than 30 days. From the price history, the lowest price since it was added: %s.', 'shopproof' ), self::display_price( $product, (string) $prior['price'] ) );
			case 'manual':
				return __( 'Shopproof does not have 30 days of prices from before this sale yet, so it shows the price you typed here.', 'shopproof' );
			case 'missing':
				return __( 'Shopproof does not have 30 days of prices from before this sale, so the shop shows no lowest price for it. Type the lowest price you charged in the 30 days before the sale started.', 'shopproof' );
			default:
				return __( 'Not on sale. Shopproof records the price each time it changes, and shows the lowest price of the 30 days before a sale once one starts.', 'shopproof' );
		}
	}

	/**
	 * The field in the General panel, below the sale price.
	 *
	 * @return void
	 */
	public static function product_fields() {
		global $product_object;
		$product = $product_object instanceof WC_Product ? $product_object : null;
		echo '<div class="options_group shopproof-prior-price-fields">';
		woocommerce_wp_text_input(
			array(
				'id'          => 'shopproof_prior_price',
				'value'       => null !== $product ? Shopproof_Notes::meta( $product, self::META_MANUAL ) : '',
				/* translators: %s: currency symbol */
				'label'       => sprintf( __( 'Lowest price in the 30 days before this sale (%s)', 'shopproof' ), get_woocommerce_currency_symbol() ),
				'data_type'   => 'price',
				'desc_tip'    => false,
				'description' => self::editor_status( $product ),
			)
		);
		echo '</div>';
	}

	/**
	 * Save the field.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the product editor nonce.
		$raw = isset( $_POST['shopproof_prior_price'] ) && is_string( $_POST['shopproof_prior_price'] ) ? sanitize_text_field( wp_unslash( $_POST['shopproof_prior_price'] ) ) : null;
		if ( null === $raw ) {
			return;
		}
		$price = self::clean_price( wc_format_decimal( $raw ) );
		if ( '' === $price ) {
			$product->delete_meta_data( self::META_MANUAL );
		} else {
			$product->update_meta_data( self::META_MANUAL, $price );
		}
	}

	/**
	 * The field on each variation.
	 *
	 * @param mixed $loop           Variation index.
	 * @param mixed $variation_data Variation data.
	 * @param mixed $variation      Variation post.
	 * @return void
	 */
	public static function variation_fields( $loop, $variation_data, $variation ) {
		unset( $variation_data );
		$index   = is_numeric( $loop ) ? (int) $loop : 0;
		$product = $variation instanceof WP_Post ? wc_get_product( $variation->ID ) : null;
		$product = $product instanceof WC_Product ? $product : null;
		woocommerce_wp_text_input(
			array(
				'id'            => 'shopproof_prior_price_' . $index,
				'name'          => 'shopproof_prior_price[' . $index . ']',
				'value'         => null !== $product ? Shopproof_Notes::meta( $product, self::META_MANUAL ) : '',
				/* translators: %s: currency symbol */
				'label'         => sprintf( __( 'Lowest price in the 30 days before this sale (%s)', 'shopproof' ), get_woocommerce_currency_symbol() ),
				'data_type'     => 'price',
				'wrapper_class' => 'form-row form-row-full',
				'description'   => self::editor_status( $product ),
			)
		);
	}

	/**
	 * Save a variation's field.
	 *
	 * @param mixed $variation_id Variation id.
	 * @param mixed $loop         Variation index.
	 * @return void
	 */
	public static function save_variation( $variation_id, $loop ) {
		$index = is_numeric( $loop ) ? (int) $loop : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked the variations nonce.
		$all = isset( $_POST['shopproof_prior_price'] ) && is_array( $_POST['shopproof_prior_price'] ) ? map_deep( wp_unslash( $_POST['shopproof_prior_price'] ), 'sanitize_text_field' ) : null;
		if ( ! is_array( $all ) || ! isset( $all[ $index ] ) ) {
			return;
		}
		$variation = wc_get_product( is_numeric( $variation_id ) ? (int) $variation_id : 0 );
		if ( ! $variation instanceof WC_Product ) {
			return;
		}
		$price = self::clean_price( wc_format_decimal( sanitize_text_field( is_string( $all[ $index ] ) ? $all[ $index ] : '' ) ) );
		if ( '' === $price ) {
			$variation->delete_meta_data( self::META_MANUAL );
		} else {
			$variation->update_meta_data( self::META_MANUAL, $price );
		}
		$variation->save_meta_data();
	}

	/**
	 * Save the settings from the Product pages tab.
	 *
	 * @return void
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( 'shopproof_prior_price' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked just above.
		update_option(
			self::OPTION,
			array(
				'on'     => ! empty( $_POST['shopproof_prior_on'] ),
				'strike' => ! empty( $_POST['shopproof_prior_strike'] ),
				'prefer' => ! empty( $_POST['shopproof_prior_prefer'] ),
			)
		);
		// phpcs:enable
		wp_safe_redirect( Shopproof_Admin::url( 'product_pages', array( 'shopproof_notice' => 'prior_saved' ) ) . '#shopproof-prior-price' );
		exit;
	}

	/**
	 * CSV lines of the history: every product, or one product and its variations.
	 *
	 * @param int $product_id Product id, 0 for all.
	 * @return list<list<string>>
	 */
	public static function csv_rows( $product_id = 0 ) {
		self::maybe_install();
		$wpdb = self::db();
		$ids  = array();
		if ( $product_id > 0 ) {
			$product = wc_get_product( $product_id );
			$ids     = array( $product_id );
			if ( $product instanceof WC_Product ) {
				$ids = array_merge( $ids, array_map( 'intval', $product->get_children() ) );
			}
		}
		$lines = array( array( 'id', 'product_id', 'product', 'recorded_at_utc', 'price' ) );
		$after = 0;
		$names = array();
		do {
			if ( array() !== $ids ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- own table; one %d per id.
				$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, product_id, recorded_at, price FROM %i WHERE id > %d AND product_id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ') ORDER BY id ASC LIMIT 2000', array_merge( array( self::table(), $after ), $ids ) ), ARRAY_A );
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table, read in chunks.
				$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, product_id, recorded_at, price FROM %i WHERE id > %d ORDER BY id ASC LIMIT 2000', self::table(), $after ), ARRAY_A );
			}
			$rows = is_array( $rows ) ? $rows : array();
			foreach ( $rows as $row ) {
				$pid = self::num( $row, 'product_id' );
				if ( ! isset( $names[ $pid ] ) ) {
					$item          = wc_get_product( $pid );
					$names[ $pid ] = $item instanceof WC_Product ? $item->get_name() : '';
				}
				$lines[] = array( self::str( $row, 'id' ), (string) $pid, $names[ $pid ], Shopproof_Proof_Log::time_text( self::str( $row, 'recorded_at' ) ), self::str( $row, 'price' ) );
				$after   = self::num( $row, 'id' );
			}
			$got = count( $rows );
		} while ( 2000 === $got );
		return $lines;
	}

	/**
	 * Download the history as CSV.
	 *
	 * @return void
	 */
	public static function handle_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( 'shopproof_price_history_csv' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked just above.
		$product_id = isset( $_GET['product'] ) && is_numeric( $_GET['product'] ) ? (int) $_GET['product'] : 0;
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="shopproof-price-history' . ( $product_id > 0 ? '-' . $product_id : '' ) . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
		foreach ( self::csv_rows( $product_id ) as $line ) {
			echo Shopproof_Proof_Log::csv_line( $line ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV, escaped for CSV by csv_line.
		}
		exit;
	}

	/**
	 * Words for a status in the admin list.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private static function status_label( $status ) {
		$labels = array(
			'known'   => __( 'From the price history', 'shopproof' ),
			'since'   => __( 'Newer than 30 days: lowest since it was added', 'shopproof' ),
			'manual'  => __( 'Typed in the product editor', 'shopproof' ),
			'missing' => __( 'Missing: type it in the product editor', 'shopproof' ),
		);
		return isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
	}

	/**
	 * The section on the Product pages tab.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	public static function render_admin( $notice ) {
		$settings = self::settings();
		$others   = Shopproof_Compat::prior_price_providers();
		$list     = self::on_sale();
		?>
		<h2 id="shopproof-prior-price"><?php esc_html_e( 'Lowest price before a sale', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'When you reduce a price, EU price rules (Omnibus Directive) say shoppers must see the lowest price you charged in the 30 days before the reduction. Shopproof records every price change and shows that price in one line right below a reduced price, on product pages and in product lists, in the language of the page. Once a day it seals the new price changes into the proof log, so you can later show what your prices were.', 'shopproof' ); ?></p>
		<?php if ( 'prior_saved' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Saved.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shopproof_prior_price" />
			<?php wp_nonce_field( 'shopproof_prior_price' ); ?>
			<table class="form-table" role="presentation">
				<?php if ( array() !== $others ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Other plugins', 'shopproof' ); ?></th>
					<td>
						<label><input type="checkbox" name="shopproof_prior_prefer" value="1" <?php checked( $settings['prefer'] ); ?> /> <?php esc_html_e( 'Show the Shopproof line as well', 'shopproof' ); ?></label>
						<p class="description">
							<?php
							/* translators: %s: plugin names */
							echo esc_html( sprintf( __( '%s already shows a lowest price. To avoid showing it twice, Shopproof hides its line while this box is not ticked. The price history is recorded either way.', 'shopproof' ), implode( ', ', $others ) ) );
							?>
						</p>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'On the shop', 'shopproof' ); ?></th>
					<td>
						<label><input type="checkbox" name="shopproof_prior_on" value="1" <?php checked( $settings['on'] ); ?> /> <?php esc_html_e( 'Show the lowest price of the 30 days before a sale below reduced prices', 'shopproof' ); ?></label>
						<p class="description">
							<?php
							/* translators: %s: example line */
							echo esc_html( sprintf( __( 'For example: "%s"', 'shopproof' ), Shopproof_Notes::t( 'notices.priorPrice', array( 'price' => html_entity_decode( wp_strip_all_tags( wc_price( 89.99 ) ), ENT_QUOTES, 'UTF-8' ) ) ) ) );
							?>
						</p>
						<label style="display:block;margin-top:.5em"><input type="checkbox" name="shopproof_prior_strike" value="1" <?php checked( $settings['strike'] ); ?> /> <?php esc_html_e( 'Cross out the 30-day lowest price instead of the regular price', 'shopproof' ); ?></label>
						<p class="description"><?php esc_html_e( 'A reduction such as "-20%" must be worked out from the 30-day lowest price (EU Court of Justice, C-330/23). Your theme crosses out the regular price. With this ticked, Shopproof crosses out the 30-day lowest price instead, so the crossed-out price is the one the law counts. A sale badge with a percentage comes from your theme and still uses the regular price.', 'shopproof' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save lowest price settings', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
		if ( array() === $list ) {
			echo '<p>' . esc_html__( 'No product is on sale right now.', 'shopproof' ) . '</p>';
		} else {
			echo '<table class="widefat striped" style="max-width:60rem;margin-top:1em"><thead><tr><th>' . esc_html__( 'On sale', 'shopproof' ) . '</th><th>' . esc_html__( 'Lowest price before the sale', 'shopproof' ) . '</th><th>' . esc_html__( 'Where it comes from', 'shopproof' ) . '</th></tr></thead><tbody>';
			foreach ( $list as $item ) {
				$product = wc_get_product( $item['id'] );
				$link    = get_edit_post_link( $item['edit'] );
				$name    = is_string( $link ) && '' !== $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $item['name'] ) . '</a>' : esc_html( $item['name'] );
				$price   = null !== $item['price'] && $product instanceof WC_Product ? esc_html( self::display_price( $product, $item['price'] ) ) : '&ndash;';
				$warn    = $item['higher'] ? '<br /><strong>' . esc_html__( 'Your crossed-out regular price is higher than this. Shoppers see a bigger reduction than the real one.', 'shopproof' ) . '</strong>' : '';
				echo '<tr><td>' . $name . '</td><td>' . $price . $warn . '</td><td>' . esc_html( self::status_label( $item['status'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
			}
			echo '</tbody></table>';
		}
		$seals = self::verify_seals();
		if ( array() !== $seals['broken'] ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html(
				sprintf(
					/* translators: %d: number of seals */
					_n( '%d sealed part of the price history no longer matches its seal in the proof log. A recorded price was changed or deleted after it was sealed.', '%d sealed parts of the price history no longer match their seals in the proof log. Recorded prices were changed or deleted after they were sealed.', count( $seals['broken'] ), 'shopproof' ),
					count( $seals['broken'] )
				)
			) . '</p></div>';
		} elseif ( $seals['seals'] > 0 ) {
			/* translators: %d: number of seals */
			echo '<p>' . esc_html( sprintf( _n( 'Checked %d seal in the proof log: the price history matches.', 'Checked %d seals in the proof log: the price history matches.', $seals['seals'], 'shopproof' ), $seals['seals'] ) ) . '</p>';
		}
		$csv = wp_nonce_url( admin_url( 'admin-post.php?action=shopproof_price_history_csv' ), 'shopproof_price_history_csv' );
		echo '<p><a class="button" href="' . esc_url( $csv ) . '">' . esc_html__( 'Download the price history (CSV)', 'shopproof' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( 'Shopproof uses your selling price, as WooCommerce stores it. Belgium lets a step by step reduction keep the price before the first step; Shopproof treats each deeper step as a new reduction, as the EU rule does. Loyalty prices, coupons and bundle offers are not in the history; check those yourself. This is technical help, not legal advice.', 'shopproof' ) . '</p>';
	}
}
