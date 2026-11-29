<?php
/**
 * Compliance proof log (decision 0013): an append-only, hash-chained record of what the shop's
 * compliance features showed each day and of every withdrawal received. It stays in the shop's
 * own database.
 *
 * Two hashes kept in options anchor the chain at both ends: the newest entry's hash (HEAD_OPTION,
 * written with every entry) and the hash of the last entry the retention removed (PRUNED_OPTION).
 * So the chain check also finds removed newest or oldest entries and an emptied table, not only
 * changed entries. Someone who can edit the database can still rewrite all of it; the log shows
 * changes, it cannot prevent them.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Proof log storage, daily snapshot, chain check, CSV download and admin page.
 */
class Shopproof_Proof_Log {

	const TABLE             = 'shopproof_proof_log';
	const DB_VERSION        = '2';
	const DB_OPTION         = 'shopproof_proof_log_db';
	const RETENTION_OPTION  = 'shopproof_proof_retention_days';
	const HEAD_OPTION       = 'shopproof_proof_log_head';
	const PRUNED_OPTION     = 'shopproof_proof_log_pruned';
	const DEFAULT_RETENTION = 730;
	const CRON_HOOK         = 'shopproof_proof_snapshot';
	const SLUG              = 'shopproof-proof-log';
	const LOCK              = 'shopproof_proof_log';
	const PAGE_SIZE         = 100;

	/**
	 * Hash the first entry points back to.
	 */
	const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

	/**
	 * Entry types. "anchor" records a receipt from Shopproof for the chain hash it stored
	 * (written by the Pro add-on, which sends that hash once a day). "prices" seals the price
	 * history rows added since the last one (decision 0040).
	 */
	const TYPES = array( 'snapshot', 'withdrawal', 'retention', 'anchor', 'prices', 'assistant', 'status' );

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		// On init, not plugins_loaded: scheduling reads the cron intervals, and WooCommerce names
		// its intervals with translated words. Before init that printed a "translation loading
		// triggered too early" notice on the first page after activation (stranger walkthrough,
		// 27 Nov 2026).
		add_action( 'init', array( __CLASS__, 'maybe_install' ), 1 );
		add_action( self::CRON_HOOK, array( __CLASS__, 'snapshot' ) );
		add_action( 'shopproof_withdrawal_received', array( __CLASS__, 'on_withdrawal' ), 10, 2 );
		add_action( 'shopproof_withdrawal_status_changed', array( __CLASS__, 'on_status' ), 20, 3 );
		add_action( 'shopproof_refund_date_entered', array( __CLASS__, 'on_refund_date' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_shopproof_proof_csv', array( __CLASS__, 'handle_csv' ) );
		add_action( 'admin_post_shopproof_proof_retention', array( __CLASS__, 'handle_retention' ) );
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
	 * One stored entry with every field as text, whatever the database driver returned.
	 *
	 * The time is always written as Y-m-d\TH:i:s\Z, but the SQLite driver WordPress uses on
	 * SQLite sites (such as WordPress Playground) stores such a value as Y-m-d H:i:s. That form is
	 * turned back here, so the chain check and the hash use the exact text that was hashed.
	 *
	 * @param mixed $row Row from the database.
	 * @return array{id:int,created_at:string,type:string,summary:string,prev_hash:string,hash:string}
	 */
	public static function row( $row ) {
		$row  = is_array( $row ) ? $row : array();
		$text = static function ( string $key ) use ( $row ): string {
			return isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';
		};
		return array(
			'id'         => isset( $row['id'] ) && is_numeric( $row['id'] ) ? (int) $row['id'] : 0,
			'created_at' => self::time_text( $text( 'created_at' ) ),
			'type'       => $text( 'type' ),
			'summary'    => $text( 'summary' ),
			'prev_hash'  => $text( 'prev_hash' ),
			'hash'       => $text( 'hash' ),
		);
	}

	/**
	 * The entry time in the form it was hashed in.
	 *
	 * @param string $value Time as the database returned it.
	 * @return string
	 */
	public static function time_text( $value ) {
		if ( 1 === preg_match( '/^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2})$/', $value, $m ) ) {
			return $m[1] . 'T' . $m[2] . 'Z';
		}
		return $value;
	}

	/**
	 * Full table name.
	 *
	 * @return string
	 */
	public static function table() {
		$wpdb = self::db();
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Create or upgrade the table and schedule the daily snapshot. Runs once per schema version,
	 * so updates from older plugin versions get the table without reactivating.
	 *
	 * @return void
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION === get_option( self::DB_OPTION ) ) {
			// Deactivating clears the schedule and the table stays, so reactivating must start the
			// daily entry again (stranger walkthrough, 27 Nov 2026: it stopped for good before).
			self::schedule();
			return;
		}
		$wpdb = self::db();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				created_at char(20) NOT NULL,
				type varchar(20) NOT NULL,
				summary longtext NOT NULL,
				prev_hash char(64) NOT NULL,
				hash char(64) NOT NULL,
				PRIMARY KEY  (id),
				KEY created_at (created_at)
			) {$charset};"
		);
		self::seed_anchors();
		update_option( self::DB_OPTION, self::DB_VERSION, false );
		self::schedule();
	}

	/**
	 * Schedule the daily entry when it is not scheduled.
	 *
	 * @return void
	 */
	private static function schedule() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Logs written before version 2 have no stored anchors. Take them from the log as it is when
	 * the plugin updates: the newest entry's hash, and the hash the oldest entry follows when the
	 * retention had already removed older ones. Changes made before the update are found by the
	 * hash check only, as before.
	 *
	 * @return void
	 */
	private static function seed_anchors() {
		if ( null !== self::anchor( self::HEAD_OPTION ) ) {
			return;
		}
		$wpdb  = self::db();
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table name, one row, run once per schema version.
		$newest = $wpdb->get_var( $wpdb->prepare( 'SELECT hash FROM %i ORDER BY id DESC LIMIT 1', $table ) );
		if ( ! is_string( $newest ) || 64 !== strlen( $newest ) ) {
			return;
		}
		update_option( self::HEAD_OPTION, $newest, false );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table name, one row, run once per schema version.
		$oldest = $wpdb->get_var( $wpdb->prepare( 'SELECT prev_hash FROM %i ORDER BY id ASC LIMIT 1', $table ) );
		if ( is_string( $oldest ) && 64 === strlen( $oldest ) && self::GENESIS !== $oldest ) {
			update_option( self::PRUNED_OPTION, $oldest, false );
		}
	}

	/**
	 * A stored anchor hash, or null when there is none.
	 *
	 * @param string $option HEAD_OPTION or PRUNED_OPTION.
	 * @return string|null
	 */
	public static function anchor( $option ) {
		$value = get_option( $option, '' );
		return is_string( $value ) && 1 === preg_match( '/^[0-9a-f]{64}$/', $value ) ? $value : null;
	}

	/**
	 * Whether the stored anchors match the log, so removing the newest entries or emptying the
	 * table is found too.
	 *
	 * @param bool        $head_seen Whether an entry with the HEAD hash was found in the chain.
	 * @param string|null $last      Newest entry's hash, null when the table is empty.
	 * @param string|null $head      Hash stored with every write, null before the first write.
	 * @param string|null $pruned    Hash of the last entry the retention removed, null before the first removal.
	 * @return bool
	 */
	public static function anchored( $head_seen, $last, $head, $pruned ) {
		if ( null === $head ) {
			return null === $last;
		}
		if ( null === $last ) {
			return null !== $pruned && hash_equals( $head, $pruned );
		}
		// An entry written while the check ran may follow the stored head; the hash check covers it.
		return $head_seen;
	}

	/**
	 * Stop the daily snapshot when the plugin is deactivated. The log itself stays.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * The hash of one entry: SHA-256 over the previous hash, the time, the type and the summary,
	 * one per line. Anyone can recompute it from the CSV download.
	 *
	 * @param string $prev_hash  Hash of the entry before.
	 * @param string $created_at Time in UTC, Y-m-d\TH:i:s\Z.
	 * @param string $type       Entry type.
	 * @param string $summary    Summary as stored (JSON).
	 * @return string
	 */
	public static function entry_hash( $prev_hash, $created_at, $type, $summary ) {
		return hash( 'sha256', $prev_hash . "\n" . $created_at . "\n" . $type . "\n" . $summary );
	}

	/**
	 * JSON the same way every time, so the hash of a summary is stable.
	 *
	 * @param array<string,mixed> $summary Summary.
	 * @return string
	 */
	public static function encode( array $summary ) {
		ksort( $summary );
		$json = wp_json_encode( $summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		return is_string( $json ) ? $json : '{}';
	}

	/**
	 * Check a run of entries, oldest first. Each entry's hash must match its content, and each
	 * entry must point at the one before it. The oldest kept entry is the starting point, since
	 * older entries may have been removed by the retention setting.
	 *
	 * @param array<int,array<string,mixed>> $rows Entries with id, created_at, type, summary, prev_hash, hash.
	 * @param string|null                    $prev Hash of the entry before the first row, when known.
	 * @return array{ok:bool,checked:int,broken_at:int,last:string|null}
	 */
	public static function verify( array $rows, $prev = null ) {
		$checked = 0;
		foreach ( $rows as $raw ) {
			$row      = self::row( $raw );
			$id       = $row['id'];
			$expected = self::entry_hash( $row['prev_hash'], $row['created_at'], $row['type'], $row['summary'] );
			if ( ! hash_equals( $expected, $row['hash'] ) || ( null !== $prev && ! hash_equals( $prev, $row['prev_hash'] ) ) ) {
				return array(
					'ok'        => false,
					'checked'   => $checked,
					'broken_at' => $id,
					'last'      => $prev,
				);
			}
			$prev = $row['hash'];
			++$checked;
		}
		return array(
			'ok'        => true,
			'checked'   => $checked,
			'broken_at' => 0,
			'last'      => $prev,
		);
	}

	/**
	 * Add an entry at the end of the chain. A database lock keeps two requests from both
	 * pointing at the same previous entry.
	 *
	 * @param string              $type    One of TYPES.
	 * @param array<string,mixed> $summary What happened, without direct personal identifiers.
	 * @return bool
	 */
	public static function append( $type, array $summary ) {
		$wpdb = self::db();
		if ( ! in_array( $type, self::TYPES, true ) ) {
			return false;
		}
		self::maybe_install();
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a named lock, not a data query.
		$locked = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', self::LOCK ) );
		if ( 1 !== $locked ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table name, nothing user supplied; the latest hash must never be cached.
		$last = $wpdb->get_var( $wpdb->prepare( 'SELECT hash FROM %i ORDER BY id DESC LIMIT 1', $table ) );
		// After the retention removed every entry, the chain goes on from the last one written.
		$head       = self::anchor( self::HEAD_OPTION );
		$prev       = is_string( $last ) && 64 === strlen( $last ) ? $last : ( null !== $head ? $head : self::GENESIS );
		$created_at = gmdate( 'Y-m-d\TH:i:s\Z' );
		$json       = self::encode( $summary );
		$hash       = self::entry_hash( $prev, $created_at, $type, $json );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- append-only log in its own table.
		$ok = false !== $wpdb->insert(
			$table,
			array(
				'created_at' => $created_at,
				'type'       => $type,
				'summary'    => $json,
				'prev_hash'  => $prev,
				'hash'       => $hash,
			),
			array( '%s', '%s', '%s', '%s', '%s' )
		);
		if ( $ok ) {
			update_option( self::HEAD_OPTION, $hash, false );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- releases the named lock.
		$release = $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', self::LOCK );
		if ( is_string( $release ) ) {
			$wpdb->query( $release ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared just above.
		}
		return $ok;
	}

	/**
	 * What a withdrawal adds to the log: the reference, time and country, and a hash of the
	 * record's details. No name, email address or order number, so the log holds no direct
	 * identifiers and a privacy erase of the record leaves the chain intact.
	 *
	 * @param array<string,mixed> $data Withdrawal data as stored.
	 * @param string              $reference Withdrawal reference.
	 * @return array<string,string>
	 */
	public static function withdrawal_summary( array $data, $reference ) {
		ksort( $data );
		$details = wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		return array(
			'reference'   => (string) $reference,
			'received_at' => isset( $data['received_at'] ) && is_scalar( $data['received_at'] ) ? (string) $data['received_at'] : '',
			'country'     => isset( $data['country'] ) && is_scalar( $data['country'] ) ? (string) $data['country'] : '',
			'record_hash' => hash( 'sha256', is_string( $details ) ? $details : '' ),
		);
	}

	/**
	 * Log a withdrawal as soon as it is stored.
	 *
	 * @param int                 $post_id Withdrawal record.
	 * @param array<string,mixed> $data    Withdrawal data.
	 * @return void
	 */
	public static function on_withdrawal( $post_id, $data ) {
		$stored    = get_post_meta( (int) $post_id, '_shopproof_reference', true );
		$reference = is_string( $stored ) ? $stored : '';
		self::append( 'withdrawal', self::withdrawal_summary( is_array( $data ) ? $data : array(), $reference ) );
	}

	/**
	 * What a status change adds to the log (decision 0051): the reference, the new status, when
	 * and by what it changed, and for a refund the day it was due, whether it was paid by then and
	 * the amounts on the order. No name, email address or order number.
	 *
	 * The on_time field is 'yes' when the refund day is on or before the due day, 'no' when after, and
	 * 'check' when after the 14 days while the goods were not marked back: the shop may wait for
	 * them or for proof of sending (Art. 13(3)), which Shopproof cannot see.
	 *
	 * @param int    $post_id Withdrawal record.
	 * @param string $state   New status: received, return_arrived, refund_sent or refund_paid
	 *                        (a refund day the merchant entered).
	 * @param string $source  shop, order_refund, order_action or entered.
	 * @param string $at      When, as ISO 8601 time or Y-m-d day.
	 * @return array<string,string>
	 */
	public static function status_summary( $post_id, $state, $source, $at ) {
		$stored  = get_post_meta( (int) $post_id, '_shopproof_reference', true );
		$summary = array(
			'reference' => is_string( $stored ) ? $stored : '',
			'status'    => (string) $state,
			'source'    => (string) $source,
			'at'        => (string) $at,
		);
		if ( ! in_array( $state, array( 'refund_sent', 'refund_paid' ), true ) ) {
			return $summary;
		}
		$clock = Shopproof_Withdrawal_Clock::for_withdrawal( (int) $post_id );
		if ( null !== $clock && '' !== $clock['refund_due'] ) {
			// The refund day in the shop's time zone: a refund at 00:30 Vienna time is that day, not
			// the day before in UTC. A day the merchant entered is already the shop's day.
			$at_day                = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $at ) ? (string) $at : Shopproof_Withdrawal_Clock::shop_day( (string) $at );
			$day                   = '' !== $clock['refunded'] ? $clock['refunded'] : $at_day;
			$summary['refund_day'] = $day;
			$summary['refund_due'] = $clock['refund_due'];
			if ( '' !== $day && $day <= $clock['refund_due'] ) {
				$summary['on_time'] = 'yes';
			} elseif ( '' === $day || ( 'order' !== $clock['basis'] && '' === $clock['goods_back'] ) ) {
				// Goods not marked back, or no delivery day known: the shop may have waited for the
				// goods or proof of sending (Article 13(3)), which Shopproof cannot see.
				$summary['on_time'] = 'check';
			} else {
				$summary['on_time'] = 'no';
			}
		}
		$money = Shopproof_Withdrawal_Clock::amounts_for( (int) $post_id );
		if ( null !== $money ) {
			$summary['refunded'] = number_format( $money['refunded'], 2, '.', '' );
			$summary['owed']     = null === $money['owed'] ? '' : number_format( $money['owed'], 2, '.', '' );
			$summary['currency'] = $money['currency'];
		}
		return $summary;
	}

	/**
	 * Log a status change.
	 *
	 * @param int    $post_id Withdrawal record.
	 * @param string $state   New status.
	 * @param string $source  Who moved it.
	 * @return void
	 */
	public static function on_status( $post_id, $state, $source = 'shop' ) {
		if ( ! is_numeric( $post_id ) || ! is_string( $state ) ) {
			return;
		}
		$times = Shopproof_Status::times( (int) $post_id );
		$at    = isset( $times[ $state ] ) ? $times[ $state ] : gmdate( 'c' );
		self::append( 'status', self::status_summary( (int) $post_id, $state, is_string( $source ) ? $source : 'shop', $at ) );
	}

	/**
	 * Log a refund day the merchant entered for a refund made outside WooCommerce.
	 *
	 * @param int    $post_id Withdrawal record.
	 * @param string $day     Y-m-d.
	 * @return void
	 */
	public static function on_refund_date( $post_id, $day ) {
		if ( ! is_numeric( $post_id ) || ! is_string( $day ) ) {
			return;
		}
		self::append( 'status', self::status_summary( (int) $post_id, 'refund_paid', 'entered', $day ) );
	}

	/**
	 * What the shop's compliance features show today.
	 *
	 * @return array<string,mixed>
	 */
	public static function snapshot_summary() {
		$settings = Shopproof_Settings::all();
		$rules    = Shopproof_Rules::get();
		$page_id  = (int) $settings['withdrawal_page'];
		$form     = Shopproof_Settings::page_has_form( $page_id );
		$defaults = Shopproof_Safety::defaults();

		$counts   = wp_count_posts( 'product' );
		$products = isset( $counts->publish ) && is_numeric( $counts->publish ) ? (int) $counts->publish : 0;
		// The same count the Overview shows: a product's own manufacturer, its brand's or the shop's.
		$safety       = Shopproof_Overview::safety_counts();
		$with_safety  = max( 0, $safety['total'] - $safety['missing'] );
		$shop_default = '' !== $defaults['manufacturer_name'];
		$registration = Shopproof_Registrations::settings();

		return array(
			'plugin_version'           => SHOPPROOF_VERSION,
			'rules_version'            => Shopproof_Rules::text( $rules, 'version', 'none' ),
			'shop_country'             => $settings['country'],
			// Live only when the page is published and customers can withdraw on it.
			'withdrawal_page_live'     => $page_id > 0 && 'publish' === get_post_status( $page_id ) && $form,
			'withdrawal_form_present'  => $form,
			'withdrawal_page_url'      => $page_id > 0 ? (string) get_permalink( $page_id ) : '',
			'footer_link'              => (bool) $settings['footer_link'],
			'guarantee_notice'         => (bool) $settings['guarantee_notice'],
			'products_published'       => $products,
			'products_with_safety'     => $shop_default ? $products : min( $with_safety, $products ),
			'safety_shop_default_set'  => $shop_default,
			'other_withdrawal_plugins' => array_values( Shopproof_Compat::withdrawal_providers() ),
			// The shop's own registration numbers are business data, recorded as shown to shoppers.
			'registration_numbers'     => $registration['numbers'],
			'takeback_batteries'       => $registration['batteries'],
			'takeback_weee'            => $registration['weee'],
			'takeback_one_for_one'     => $registration['one_for_one'],
			'registrations_product'    => $registration['product_page'],
			'registrations_footer'     => $registration['footer'],
			'prior_price_line'         => Shopproof_Prior_Price::active(),
			'prior_price_crossed_out'  => Shopproof_Prior_Price::active() && Shopproof_Prior_Price::settings()['strike'],
			'features'                 => self::feature_summary( $settings ),
			'placement_check'          => self::placement_summary(),
		);
	}

	/**
	 * What the other shop and shopper facing features were set to show, as they take effect:
	 * withdrawal options, checkout boxes and consent, order email lines, notes and statements.
	 * Settings only, no customer data; free text the shop typed is not repeated.
	 *
	 * @param array<string,mixed> $settings Shopproof_Settings::all().
	 * @return array<string,mixed>
	 */
	public static function feature_summary( array $settings ) {
		$notes  = Shopproof_Notes::all();
		$cancel = Shopproof_Cancel::settings();
		return array(
			'withdrawal_days'             => is_numeric( $settings['withdrawal_days'] ?? null ) ? (int) $settings['withdrawal_days'] : 0,
			'withdrawal_form'             => Shopproof_Core_Withdrawal::in_use() ? 'woocommerce' : 'shopproof',
			'footer_scope'                => is_string( $settings['footer_scope'] ?? null ) ? $settings['footer_scope'] : '',
			'account_link'                => ! empty( $settings['account_link'] ),
			'button_wording'              => is_string( $settings['button_wording'] ?? null ) ? $settings['button_wording'] : '',
			// Shopproof adds the link to order emails unless another withdrawal plugin does.
			'order_email_withdrawal_link' => Shopproof_Compat::auto_withdrawal_links() && '' !== Shopproof_Settings::withdrawal_url(),
			'order_email_legal_pages'     => $notes['checkout']['legal_emails'],
			'checkout_boxes'              => $notes['checkout']['boxes'],
			'checkout_descriptions'       => (bool) $notes['checkout']['descriptions'],
			'digital_consent'             => Shopproof_Digital_Consent::enabled(),
			'service_consent'             => Shopproof_Service_Consent::mode(),
			'cancel_button'               => '' !== Shopproof_Cancel::url(),
			'cancel_button_on'            => $cancel['on'],
			'price_notes'                 => $notes['price']['on'] && Shopproof_Price_Notes::active(),
			'price_notes_tax'             => $notes['price']['tax'],
			'price_notes_shipping'        => $notes['price']['shipping'],
			'deposit_types'               => count( $notes['deposit']['types'] ),
			'food_business_set'           => '' !== $notes['food']['business'],
			'dispute_statement'           => $notes['dispute']['choice'],
			'dispute_statement_placed'    => Shopproof_Dispute::placed(),
			'review_notice'               => $notes['reviews']['choice'],
		);
	}

	/**
	 * The last placement check that ran in the merchant's browser: when, and how many pages
	 * passed, need a look, failed or were not checked. Null when it never ran.
	 *
	 * @return array<string,int|string>|null
	 */
	public static function placement_summary() {
		$last = Shopproof_Overview::placement();
		if ( null === $last ) {
			return null;
		}
		return array(
			'checked_at' => gmdate( 'Y-m-d\TH:i:s\Z', $last['time'] ),
			'pass'       => $last['pass'],
			'warn'       => $last['warn'],
			'fail'       => $last['fail'],
			'skipped'    => $last['skipped'],
		);
	}

	/**
	 * Daily: record a snapshot and remove entries past the retention period.
	 *
	 * @return void
	 */
	public static function snapshot() {
		self::append( 'snapshot', self::snapshot_summary() );
		self::prune();
	}

	/**
	 * Days to keep, 0 for no limit.
	 *
	 * @return int
	 */
	public static function retention_days() {
		$value = get_option( self::RETENTION_OPTION, self::DEFAULT_RETENTION );
		return is_numeric( $value ) ? max( 0, (int) $value ) : self::DEFAULT_RETENTION;
	}

	/**
	 * Remove entries older than the retention period: every entry up to the newest one older than
	 * the period, so the chain keeps no gap, and store that entry's hash for the chain check.
	 *
	 * @return void
	 */
	public static function prune() {
		$wpdb = self::db();
		$days = self::retention_days();
		if ( 0 === $days ) {
			return;
		}
		$table  = self::table();
		$cutoff = gmdate( 'Y-m-d\TH:i:s\Z', time() - $days * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a named lock, not a data query.
		$locked = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', self::LOCK ) );
		if ( 1 !== $locked ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table name; must be read fresh.
		$cut = $wpdb->get_row( $wpdb->prepare( 'SELECT id, hash FROM %i WHERE created_at < %s ORDER BY id DESC LIMIT 1', $table, $cutoff ), ARRAY_A );
		if ( is_array( $cut ) && isset( $cut['id'], $cut['hash'] ) && is_numeric( $cut['id'] ) && is_string( $cut['hash'] ) && 64 === strlen( $cut['hash'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table name.
			$sql = $wpdb->prepare( 'DELETE FROM %i WHERE id <= %d', $table, (int) $cut['id'] );
			if ( is_string( $sql ) && false !== $wpdb->query( $sql ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared just above.
				update_option( self::PRUNED_OPTION, $cut['hash'], false );
			}
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- releases the named lock.
		$release = $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', self::LOCK );
		if ( is_string( $release ) ) {
			$wpdb->query( $release ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared just above.
		}
	}

	/**
	 * Entries, oldest first.
	 *
	 * @param int $after_id Return entries after this id.
	 * @param int $limit    How many.
	 * @return array<int,array{id:int,created_at:string,type:string,summary:string,prev_hash:string,hash:string}>
	 */
	public static function rows( $after_id = 0, $limit = 1000 ) {
		$wpdb  = self::db();
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table name; the log must be read fresh.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, created_at, type, summary, prev_hash, hash FROM %i WHERE id > %d ORDER BY id ASC LIMIT %d', $table, $after_id, $limit ), ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'row' ), array_values( $rows ) ) : array();
	}

	/**
	 * The UTC day of the first entry of a type, so a proof pack can tell "nothing happened" from
	 * "not recorded yet" (status entries exist only from 0.36.0 on, decision 0051).
	 *
	 * @param string $type Entry type.
	 * @return string Y-m-d, or '' when there is none.
	 */
	public static function first_day( $type ) {
		$wpdb = self::db();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table name, one row.
		$at = $wpdb->get_var( $wpdb->prepare( 'SELECT created_at FROM %i WHERE type = %s ORDER BY id ASC LIMIT 1', self::table(), (string) $type ) );
		return is_string( $at ) && '' !== $at ? substr( $at, 0, 10 ) : '';
	}

	/**
	 * When the newest daily snapshot was written, so the Overview can tell a running log from one
	 * whose daily task stopped (for example when WP-Cron does not run).
	 *
	 * @return int|null Unix time, or null when there is no snapshot yet.
	 */
	public static function last_snapshot_time() {
		$wpdb = self::db();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table name, one row.
		$at = $wpdb->get_var( $wpdb->prepare( 'SELECT created_at FROM %i WHERE type = %s ORDER BY id DESC LIMIT 1', self::table(), 'snapshot' ) );
		if ( ! is_string( $at ) || '' === $at ) {
			return null;
		}
		$time = strtotime( $at );
		return false === $time ? null : $time;
	}

	/**
	 * Whether the first daily entry is still on its way: it is scheduled and not more than an hour
	 * late. Until then a log with other entries but no daily one is not a sign that WP-Cron is
	 * broken.
	 *
	 * @return bool
	 */
	public static function first_snapshot_pending() {
		$next = wp_next_scheduled( self::CRON_HOOK );
		return false !== $next && $next > time() - HOUR_IN_SECONDS;
	}

	/**
	 * The latest entries for the admin page, newest first.
	 *
	 * @return array<int,array{id:int,created_at:string,type:string,summary:string,prev_hash:string,hash:string}>
	 */
	public static function latest() {
		$wpdb  = self::db();
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- own table name.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, created_at, type, summary, prev_hash, hash FROM %i ORDER BY id DESC LIMIT %d', $table, self::PAGE_SIZE ), ARRAY_A );
		return is_array( $rows ) ? array_map( array( __CLASS__, 'row' ), array_values( $rows ) ) : array();
	}

	/**
	 * Check the whole chain in batches: every entry's hash, the oldest entry against the last one
	 * the retention removed (or the start of the chain), and the newest against the stored head.
	 *
	 * @return array{ok:bool,checked:int,broken_at:int,last:string|null}
	 */
	public static function verify_all() {
		// Read the anchors first, so an entry written during the check cannot look like a gap.
		$head      = self::anchor( self::HEAD_OPTION );
		$pruned    = self::anchor( self::PRUNED_OPTION );
		$prev      = null !== $pruned ? $pruned : self::GENESIS;
		$after     = 0;
		$total     = 0;
		$last      = null;
		$head_seen = false;
		do {
			$rows   = self::rows( $after );
			$result = self::verify( $rows, $prev );
			$total += $result['checked'];
			if ( ! $result['ok'] ) {
				$result['checked'] = $total;
				return $result;
			}
			foreach ( $rows as $row ) {
				if ( null !== $head && hash_equals( $head, $row['hash'] ) ) {
					$head_seen = true;
				}
			}
			$more = ! empty( $rows );
			if ( $more ) {
				$prev  = $result['last'];
				$last  = $result['last'];
				$after = end( $rows )['id'];
			}
		} while ( $more );
		if ( ! self::anchored( $head_seen, $last, $head, $pruned ) ) {
			// The newest entries are missing, or the table was emptied: broken after the last one left.
			return array(
				'ok'        => false,
				'checked'   => $total,
				'broken_at' => $after + 1,
				'last'      => $last,
			);
		}
		return array(
			'ok'        => true,
			'checked'   => $total,
			'broken_at' => 0,
			'last'      => $last,
		);
	}

	/**
	 * Add the page under WooCommerce.
	 *
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Shopproof proof log', 'shopproof' ),
			__( 'Proof log', 'shopproof' ),
			'manage_woocommerce',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Download the whole log as CSV, with the columns needed to recompute every hash.
	 *
	 * @return void
	 */
	public static function handle_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( 'shopproof_proof_csv' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="shopproof-proof-log-' . gmdate( 'Y-m-d' ) . '.csv"' );
		echo self::csv_line( array( 'id', 'created_at', 'type', 'summary', 'prev_hash', 'hash' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML.
		$after = 0;
		do {
			$rows = self::rows( $after );
			foreach ( $rows as $row ) {
				echo self::csv_line( array( (string) $row['id'], $row['created_at'], $row['type'], $row['summary'], $row['prev_hash'], $row['hash'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML.
				$after = $row['id'];
			}
			$more = ! empty( $rows );
		} while ( $more );
		exit;
	}

	/**
	 * One CSV line, quoted as RFC 4180 asks. Cells that start like a spreadsheet formula get a
	 * leading apostrophe, so opening the file in a spreadsheet cannot run anything.
	 *
	 * @param array<int,string> $cells Cells.
	 * @return string
	 */
	public static function csv_line( array $cells ) {
		$out = array();
		foreach ( $cells as $cell ) {
			if ( '' !== $cell && in_array( $cell[0], array( '=', '+', '-', '@' ), true ) ) {
				$cell = "'" . $cell;
			}
			$out[] = '"' . str_replace( '"', '""', $cell ) . '"';
		}
		return implode( ',', $out ) . "\r\n";
	}

	/**
	 * Save the retention setting.
	 *
	 * @return void
	 */
	public static function handle_retention() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( 'shopproof_proof_retention' );
		$days = isset( $_POST['retention_days'] ) && is_numeric( $_POST['retention_days'] ) ? max( 0, (int) $_POST['retention_days'] ) : self::DEFAULT_RETENTION;
		$old  = self::retention_days();
		update_option( self::RETENTION_OPTION, $days, false );
		if ( $old !== $days ) {
			// A change to what is kept is itself part of the record.
			self::append(
				'retention',
				array(
					'from_days' => $old,
					'to_days'   => $days,
				)
			);
		}
		wp_safe_redirect( add_query_arg( 'shopproof_saved', '1', admin_url( 'admin.php?page=' . self::SLUG ) ) );
		exit;
	}

	/**
	 * Names for entry types.
	 *
	 * @param string $type Entry type.
	 * @return string
	 */
	public static function type_label( $type ) {
		$labels = array(
			'snapshot'   => __( 'Daily record', 'shopproof' ),
			'withdrawal' => __( 'Withdrawal received', 'shopproof' ),
			'retention'  => __( 'Retention changed', 'shopproof' ),
			'anchor'     => __( 'Stamped by Shopproof', 'shopproof' ),
			'prices'     => __( 'Price history sealed', 'shopproof' ),
			'assistant'  => __( 'Changed by AI assistant', 'shopproof' ),
			'status'     => __( 'Withdrawal status changed', 'shopproof' ),
		);
		return isset( $labels[ $type ] ) ? $labels[ $type ] : $type;
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$check = self::verify_all();
		$rows  = self::latest();
		$days  = self::retention_days();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Shopproof proof log', 'shopproof' ); ?></h1>
			<p><?php esc_html_e( 'A daily record of what your shop showed customers, and of every withdrawal. If anyone changes or deletes an old entry, you see a warning here. The record stays in your own database.', 'shopproof' ); ?></p>
			<?php if ( $check['ok'] ) : ?>
				<div class="notice notice-success inline"><p>
					<?php
					/* translators: %d: number of entries checked */
					echo esc_html( sprintf( _n( 'No changes found: %d entry checked.', 'No changes found: %d entries checked.', $check['checked'], 'shopproof' ), $check['checked'] ) );
					?>
				</p></div>
			<?php else : ?>
				<div class="notice notice-error inline"><p>
					<?php
					/* translators: %d: id of the first entry that does not match */
					echo esc_html( sprintf( __( 'Warning: entry %d, or the one before it, was changed or deleted after it was saved.', 'shopproof' ), $check['broken_at'] ) );
					?>
				</p></div>
			<?php endif; ?>

			<p>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=shopproof_proof_csv' ), 'shopproof_proof_csv' ) ); ?>"><?php esc_html_e( 'Download the full log (CSV)', 'shopproof' ); ?></a>
			</p>
			<?php Shopproof_Pro_Info::render_proof_log_line(); ?>

			<h2><?php esc_html_e( 'Latest entries', 'shopproof' ); ?></h2>
			<?php if ( ! $rows ) : ?>
				<p><?php esc_html_e( 'No entries yet. The first daily entry is added within a few minutes.', 'shopproof' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Entry', 'shopproof' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Time (UTC)', 'shopproof' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Type', 'shopproof' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Details', 'shopproof' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Hash', 'shopproof' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( (string) $row['id'] ); ?></td>
							<td><?php echo esc_html( $row['created_at'] ); ?></td>
							<td><?php echo esc_html( self::type_label( $row['type'] ) ); ?></td>
							<td><code style="white-space:pre-wrap;word-break:break-word"><?php echo esc_html( $row['summary'] ); ?></code></td>
							<td><code title="<?php echo esc_attr( $row['hash'] ); ?>"><?php echo esc_html( substr( $row['hash'], 0, 12 ) ); ?></code></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<h2><?php esc_html_e( 'How long to keep entries', 'shopproof' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="shopproof_proof_retention">
				<?php wp_nonce_field( 'shopproof_proof_retention' ); ?>
				<label for="shopproof-retention"><?php esc_html_e( 'Days to keep (0 = keep everything)', 'shopproof' ); ?></label>
				<input id="shopproof-retention" name="retention_days" type="number" min="0" step="1" value="<?php echo esc_attr( (string) $days ); ?>" class="small-text">
				<?php submit_button( __( 'Save', 'shopproof' ), 'secondary', 'submit', false ); ?>
			</form>

			<p><em><?php esc_html_e( 'The log is a technical record of what the plugin showed. It is not legal advice. You and your lawyer decide if it is enough proof in a specific case.', 'shopproof' ); ?></em></p>
		</div>
		<?php
	}
}
