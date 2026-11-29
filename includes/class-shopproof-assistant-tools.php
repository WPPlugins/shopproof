<?php
/**
 * The tools an AI assistant may call (decision 0047, packages/assistant/tools.json).
 *
 * Reads go through the same functions as the admin screens, so the assistant and the Overview
 * always agree. Every change is previewed first and applied only with that preview's code, goes
 * through the same checks as the settings screens, is recorded here and in the proof log, and can
 * be undone. The assistant never changes orders, customer records or withdrawals, never sends an
 * email and never deletes anything.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tool handlers.
 */
class Shopproof_Assistant_Tools {

	/**
	 * Recorded changes, newest first.
	 */
	const CHANGES_OPTION = 'shopproof_assistant_changes';

	/**
	 * Database lock name for apply and undo.
	 */
	const LOCK = 'shopproof_assistant_change';

	/**
	 * Options row that is the lock on databases without named locks (see lock()).
	 */
	const LOCK_ROW = 'shopproof_assistant_change_lock';

	/**
	 * Seconds after which a lock row left behind by a crashed request no longer counts.
	 */
	const LOCK_SECONDS = 60;

	/**
	 * Token of the lock row this request holds, empty when it holds none or a named lock.
	 *
	 * @var string
	 */
	private static $lock_token = '';

	/**
	 * Most changes kept in the list (the proof log keeps them for its own retention).
	 */
	const CHANGES_KEPT = 100;

	/**
	 * Minutes a preview code works.
	 */
	const PREVIEW_MINUTES = 30;

	/**
	 * Settings the assistant may change. The own button text needs the owner's "I understand"
	 * tick on the settings screen, so it is not offered here.
	 *
	 * @return array<string,array{type:string,label:string,shoppers:bool,values?:list<string>,min?:int,max?:int}>
	 */
	public static function registry() {
		$own = self::own_registry();
		/**
		 * Settings an add-on (Shopproof Pro) lets the assistant read and change, keyed "pro_...".
		 * The add-on gives their values with shopproof_assistant_values and saves them on
		 * shopproof_assistant_save.
		 *
		 * @param array<string,array<string,mixed>> $extra Extra settings.
		 */
		$extra = apply_filters( 'shopproof_assistant_settings', array() );
		foreach ( is_array( $extra ) ? $extra : array() as $key => $spec ) {
			if ( is_string( $key ) && 0 === strpos( $key, 'pro_' ) && ! isset( $own[ $key ] ) && is_array( $spec )
				&& isset( $spec['type'], $spec['label'] ) && in_array( $spec['type'], array( 'bool', 'enum', 'list' ), true ) && is_string( $spec['label'] ) ) {
				$row = array(
					'type'     => $spec['type'],
					'label'    => $spec['label'],
					'shoppers' => ! empty( $spec['shoppers'] ),
				);
				if ( isset( $spec['values'] ) && is_array( $spec['values'] ) ) {
					$row['values'] = array_values( array_filter( $spec['values'], 'is_string' ) );
				}
				$own[ $key ] = $row;
			}
		}
		return $own;
	}

	/**
	 * Current values of every setting in registry(): the free plugin's settings and an add-on's.
	 *
	 * @return array<string,mixed>
	 */
	public static function values() {
		$values = Shopproof_Settings::all();
		$extra  = array_diff_key( self::registry(), self::own_registry() );
		/**
		 * Current values of the settings an add-on added with shopproof_assistant_settings.
		 *
		 * @param array<string,mixed> $values Values by key.
		 */
		$theirs = apply_filters( 'shopproof_assistant_values', array() );
		foreach ( array_keys( $extra ) as $key ) {
			$values[ $key ] = is_array( $theirs ) && array_key_exists( $key, $theirs ) ? $theirs[ $key ] : null;
		}
		return $values;
	}

	/**
	 * Save values: the free plugin's settings here, an add-on's through shopproof_assistant_save.
	 *
	 * @param array<string,mixed> $values New values by key.
	 * @return void
	 */
	private static function save_values( array $values ) {
		$own = array_intersect_key( $values, self::own_registry() );
		if ( array() !== $own ) {
			Shopproof_Settings::save( $own );
		}
		$rest = array_diff_key( $values, $own );
		if ( array() !== $rest ) {
			/**
			 * Save the add-on's settings the owner agreed to through the assistant.
			 *
			 * @param array<string,mixed> $rest New values by key.
			 */
			do_action( 'shopproof_assistant_save', $rest );
		}
	}

	/**
	 * Problems with a whole change that the add-on finds (for example a question left open).
	 *
	 * @param array<string,mixed> $after Every value as the change would leave it.
	 * @return list<string>
	 */
	private static function extra_errors( array $after ) {
		/**
		 * Problems with a change to the add-on's settings, in plain words for the assistant.
		 *
		 * @param list<string>        $errors Problems.
		 * @param array<string,mixed> $after  Every value as the change would leave it.
		 */
		$errors = apply_filters( 'shopproof_assistant_errors', array(), $after );
		return is_array( $errors ) ? array_values( array_filter( $errors, 'is_string' ) ) : array();
	}

	/**
	 * The free plugin's own settings for the assistant.
	 *
	 * @return array<string,array{type:string,label:string,shoppers:bool,values?:list<string>,min?:int,max?:int}>
	 */
	private static function own_registry() {
		return array(
			'country'          => array(
				'type'     => 'enum',
				'values'   => Shopproof_Rules::LAUNCH_COUNTRIES,
				'label'    => __( 'Country whose rules and wording the shop follows (EU for EU-wide only)', 'shopproof' ),
				'shoppers' => true,
			),
			'guarantee_notice' => array(
				'type'     => 'bool',
				'label'    => __( 'Legal guarantee notice on product pages', 'shopproof' ),
				'shoppers' => true,
			),
			'footer_link'      => array(
				'type'     => 'bool',
				'label'    => __( 'Withdrawal link in the footer', 'shopproof' ),
				'shoppers' => true,
			),
			'footer_scope'     => array(
				'type'     => 'enum',
				'values'   => Shopproof_Settings::FOOTER_SCOPES,
				'label'    => __( 'Where the footer link shows: all pages, or shop pages only', 'shopproof' ),
				'shoppers' => true,
			),
			'float_button'     => array(
				'type'     => 'enum',
				'values'   => Shopproof_Settings::FLOAT_BUTTON,
				'label'    => __( 'Floating withdrawal button: off, bottom right or bottom left', 'shopproof' ),
				'shoppers' => true,
			),
			'account_link'     => array(
				'type'     => 'bool',
				'label'    => __( 'Withdrawal link in the customer account', 'shopproof' ),
				'shoppers' => true,
			),
			'withdrawal_days'  => array(
				'type'     => 'int',
				'min'      => Shopproof_Settings::MIN_DAYS,
				'max'      => Shopproof_Settings::MAX_DAYS,
				'label'    => __( 'Withdrawal period in days (at least 14)', 'shopproof' ),
				'shoppers' => true,
			),
			'require_order'    => array(
				'type'     => 'bool',
				'label'    => __( 'Order number required on the withdrawal form', 'shopproof' ),
				'shoppers' => true,
			),
			'require_date'     => array(
				'type'     => 'bool',
				'label'    => __( 'Order date required on the withdrawal form', 'shopproof' ),
				'shoppers' => true,
			),
			'details_field'    => array(
				'type'     => 'enum',
				'values'   => Shopproof_Settings::DETAILS_MODES,
				'label'    => __( 'Extra information field on the withdrawal form', 'shopproof' ),
				'shoppers' => true,
			),
			'excluded_types'   => array(
				'type'     => 'list',
				'values'   => Shopproof_Settings::EXCLUDABLE_TYPES,
				'label'    => __( 'Product types without a right of withdrawal', 'shopproof' ),
				'shoppers' => true,
			),
			'exclusion_note'   => array(
				'type'     => 'text',
				'max'      => 300,
				'label'    => __( 'Note shown for products without a right of withdrawal', 'shopproof' ),
				'shoppers' => true,
			),
			'contact_email'    => array(
				'type'     => 'email',
				'label'    => __( 'Email address for withdrawals (empty: the shop email)', 'shopproof' ),
				'shoppers' => true,
			),
			'credit_line'      => array(
				'type'     => 'bool',
				'label'    => __( '"Withdrawal form by Shopproof" line under the form', 'shopproof' ),
				'shoppers' => true,
			),
		);
	}

	/**
	 * Run a tool.
	 *
	 * @param string                                                                                  $name     Tool name.
	 * @param array<mixed>                                                                            $args     Arguments.
	 * @param array{on:bool,changes:bool,details:bool,keys:array<string,array{created:int,user:int}>} $settings Assistant switches.
	 * @return array{ok:bool,data?:mixed,error?:string}
	 */
	public static function call( $name, array $args, array $settings ) {
		switch ( $name ) {
			case 'get_setup_status':
				return self::ok( self::setup_status() );
			case 'list_settings':
				return self::ok( self::list_settings() );
			case 'recommend_settings':
				return self::ok( array( 'switches' => Shopproof_Recommended::plan( Shopproof_Recommended::facts() ) ) );
			case 'preview_change':
				return self::preview( $args, $settings );
			case 'apply_change':
				return self::apply( $args, $settings );
			case 'list_changes':
				return self::ok( array( 'changes' => array_slice( self::changes(), 0, self::limit( $args, 20, 50 ) ) ) );
			case 'undo_change':
				return self::undo( $args, $settings );
			case 'list_withdrawals':
				return self::ok( self::withdrawals( $args, $settings['details'] ) );
			case 'get_withdrawal':
				return self::withdrawal( $args, $settings['details'] );
			case 'proof_log':
				return self::ok( self::proof_log( self::limit( $args, 20, 50 ) ) );
		}//end switch
		return self::fail( 'Unknown tool.' );
	}

	/**
	 * A successful result.
	 *
	 * @param mixed $data Data.
	 * @return array{ok:bool,data:mixed}
	 */
	private static function ok( $data ) {
		return array(
			'ok'   => true,
			'data' => $data,
		);
	}

	/**
	 * A failed result.
	 *
	 * @param string $error Plain explanation.
	 * @return array{ok:bool,error:string}
	 */
	private static function fail( $error ) {
		return array(
			'ok'    => false,
			'error' => $error,
		);
	}

	/**
	 * A limit argument within bounds.
	 *
	 * @param array<mixed> $args    Arguments.
	 * @param int          $fallback Default.
	 * @param int          $max     Largest.
	 * @return int
	 */
	private static function limit( array $args, $fallback, $max ) {
		$limit = isset( $args['limit'] ) && is_numeric( $args['limit'] ) ? (int) $args['limit'] : $fallback;
		return max( 1, min( $max, $limit ) );
	}

	/**
	 * Setup steps, the status line items and what one press would switch on.
	 *
	 * @return array<string,mixed>
	 */
	public static function setup_status() {
		$steps   = Shopproof_Overview::steps();
		$cards   = Shopproof_Overview::cards();
		$verdict = Shopproof_Verdict::build( $cards, $steps );
		$out     = array(
			'summary'           => $verdict['clear'] ? 'Nothing needs the owner right now.' : count( $verdict['items'] ) . ' things need the owner.',
			'needs_owner'       => array(),
			'steps'             => array(),
			'features'          => array(),
			'recommended'       => array_column( Shopproof_Recommended::plan( Shopproof_Recommended::facts() ), 'key' ),
			'withdrawal_page'   => Shopproof_Settings::withdrawal_page_ready() ? 'ready' : 'missing',
			'assistant_changes' => Shopproof_Assistant::settings()['changes'] ? 'allowed' : 'off: the owner must turn on Allow changes under WooCommerce > Shopproof > AI assistant',
			'note'              => 'Technical help, not legal advice. A check that did not run says Not checked; it is never a pass.',
		);
		foreach ( $verdict['items'] as $item ) {
			$out['needs_owner'][] = array(
				'title' => $item['title'],
				'text'  => $item['text'],
				'state' => $item['state'],
			);
		}
		foreach ( $steps as $step ) {
			$out['steps'][] = array(
				'key'      => $step['key'],
				'title'    => $step['title'],
				'done'     => $step['done'],
				'optional' => $step['optional'],
			);
		}
		foreach ( $cards as $card ) {
			$out['features'][] = array(
				'key'   => $card['key'],
				'title' => $card['title'],
				'state' => $card['unchecked'] ? 'not_checked' : $card['state'],
				'label' => $card['label'],
			);
		}
		return $out;
	}

	/**
	 * Every setting the assistant may change, with its value.
	 *
	 * @return array<string,mixed>
	 */
	public static function list_settings() {
		$current = self::values();
		$out     = array();
		foreach ( self::registry() as $key => $spec ) {
			$row = array(
				'key'          => $key,
				'value'        => $current[ $key ],
				'type'         => $spec['type'],
				'description'  => $spec['label'],
				'shoppers_see' => $spec['shoppers'],
			);
			if ( isset( $spec['values'] ) ) {
				$row['allowed'] = $spec['values'];
			}
			if ( isset( $spec['min'] ) ) {
				$row['min'] = $spec['min'];
			}
			if ( isset( $spec['max'] ) ) {
				$row['max'] = $spec['max'];
			}
			$out[] = $row;
		}
		return array(
			'settings'      => $out,
			'not_here'      => 'Own button wording, safety details per product, emails and legal texts stay on the Shopproof screens, where the owner confirms them.',
			'switch_on_via' => 'recommend_settings and preview_change switch_on',
		);
	}

	/**
	 * Check new values against the registry. Pure, so it is unit tested alone.
	 *
	 * @param array<string,array{type:string,label:string,shoppers:bool,values?:list<string>,min?:int,max?:int}> $registry Registry.
	 * @param array<string,mixed>                                                                                $current  Current values.
	 * @param array<mixed>                                                                                       $values   New values.
	 * @return array{changes:array<string,array{from:mixed,to:mixed}>,errors:list<string>}
	 */
	public static function check_values( array $registry, array $current, array $values ) {
		$changes = array();
		$errors  = array();
		foreach ( $values as $key => $value ) {
			if ( ! is_string( $key ) || ! isset( $registry[ $key ] ) ) {
				$errors[] = 'Unknown or not changeable here: ' . (string) $key;
				continue;
			}
			$spec = $registry[ $key ];
			$ok   = true;
			switch ( $spec['type'] ) {
				case 'bool':
					$ok = is_bool( $value );
					break;
				case 'enum':
					$ok = is_string( $value ) && in_array( $value, isset( $spec['values'] ) ? $spec['values'] : array(), true );
					break;
				case 'int':
					$ok = is_int( $value ) && $value >= ( isset( $spec['min'] ) ? $spec['min'] : PHP_INT_MIN ) && $value <= ( isset( $spec['max'] ) ? $spec['max'] : PHP_INT_MAX );
					break;
				case 'list':
					$allowed = isset( $spec['values'] ) ? $spec['values'] : array();
					$items   = is_array( $value ) ? array_values( array_filter( $value, 'is_string' ) ) : array();
					$ok      = is_array( $value ) && count( $items ) === count( $value ) && array() === array_diff( $items, $allowed );
					if ( $ok ) {
						$value = array_values( array_intersect( $allowed, $items ) );
					}
					break;
				case 'text':
					// Only text the settings screen would save unchanged, so the preview shows what is saved.
					$ok = is_string( $value ) && strlen( $value ) <= ( isset( $spec['max'] ) ? $spec['max'] : 300 ) && wp_strip_all_tags( $value ) === $value && sanitize_text_field( $value ) === $value;
					break;
				case 'email':
					$ok = is_string( $value ) && ( '' === $value || false !== is_email( $value ) );
					break;
				default:
					$ok = false;
			}//end switch
			if ( ! $ok ) {
				$errors[] = 'Not an allowed value for ' . $key . '.';
				continue;
			}
			$from = array_key_exists( $key, $current ) ? $current[ $key ] : null;
			if ( $from !== $value ) {
				$changes[ $key ] = array(
					'from' => $from,
					'to'   => $value,
				);
			}
		}//end foreach
		return array(
			'changes' => $changes,
			'errors'  => $errors,
		);
	}

	/**
	 * Plain lines for a change. Pure, so it is unit tested alone.
	 *
	 * @param array<string,array{type:string,label:string,shoppers:bool,values?:list<string>,min?:int,max?:int}> $registry Registry.
	 * @param array<string,array{from:mixed,to:mixed}>                                                           $changes  Setting changes.
	 * @param list<array{key:string,title:string,where:string,why:string}>                                       $switches Switches to turn on.
	 * @param bool                                                                                               $page     Whether the withdrawal page is created.
	 * @return list<array{text:string,shoppers_see:bool}>
	 */
	public static function describe( array $registry, array $changes, array $switches, $page ) {
		$show  = static function ( $value ) {
			if ( is_bool( $value ) ) {
				return $value ? 'on' : 'off';
			}
			if ( is_array( $value ) ) {
				$items = array();
				foreach ( $value as $item ) {
					$items[] = is_scalar( $item ) ? (string) $item : '';
				}
				return array() === $items ? 'none' : implode( ', ', $items );
			}
			if ( '' === $value || null === $value ) {
				return 'empty';
			}
			return is_scalar( $value ) ? (string) $value : '';
		};
		$lines = array();
		foreach ( $changes as $key => $change ) {
			$lines[] = array(
				'text'         => $registry[ $key ]['label'] . ': ' . $show( $change['from'] ) . ' -> ' . $show( $change['to'] ),
				'shoppers_see' => $registry[ $key ]['shoppers'],
			);
		}
		foreach ( $switches as $switch ) {
			$lines[] = array(
				'text'         => 'Switch on ' . $switch['title'] . '. ' . $switch['where'] . ' ' . $switch['why'],
				'shoppers_see' => true,
			);
		}
		if ( $page ) {
			$lines[] = array(
				'text'         => 'Create and publish the withdrawal page with the form customers use to withdraw.',
				'shoppers_see' => true,
			);
		}
		return $lines;
	}

	/**
	 * Check a change and keep it under a code for apply_change. Nothing is saved.
	 *
	 * @param array<mixed>                                                                            $args     Arguments.
	 * @param array{on:bool,changes:bool,details:bool,keys:array<string,array{created:int,user:int}>} $settings Assistant switches.
	 * @return array{ok:bool,data?:mixed,error?:string}
	 */
	public static function preview( array $args, array $settings ) {
		$registry = self::registry();
		$values   = isset( $args['settings'] ) && is_array( $args['settings'] ) ? $args['settings'] : array();
		$current  = self::values();
		$checked  = self::check_values( $registry, $current, $values );
		if ( array() !== $checked['changes'] ) {
			$after = $current;
			foreach ( $checked['changes'] as $key => $change ) {
				$after[ $key ] = $change['to'];
			}
			$checked['errors'] = array_merge( $checked['errors'], self::extra_errors( $after ) );
		}
		$plan     = Shopproof_Recommended::plan( Shopproof_Recommended::facts() );
		$keys     = isset( $args['switch_on'] ) && is_array( $args['switch_on'] ) ? array_values( array_filter( $args['switch_on'], 'is_string' ) ) : array();
		$switches = array();
		foreach ( $keys as $key ) {
			$found = null;
			foreach ( $plan as $item ) {
				if ( $item['key'] === $key ) {
					$found = $item;
				}
			}
			if ( null === $found ) {
				$checked['errors'][] = 'Not recommended for this shop, or already on: ' . $key . '.';
			} else {
				$switches[] = $found;
			}
		}
		$page = ! empty( $args['create_withdrawal_page'] );
		if ( $page && Shopproof_Settings::withdrawal_page_ready() ) {
			$checked['errors'][] = 'The withdrawal page is already set up.';
			$page                = false;
		}
		if ( array() !== $checked['errors'] ) {
			return self::fail( implode( ' ', $checked['errors'] ) );
		}
		if ( array() === $checked['changes'] && array() === $switches && ! $page ) {
			return self::fail( 'Nothing would change.' );
		}
		$code = wp_generate_password( 12, false, false );
		set_transient(
			'shopproof_assistant_preview_' . $code,
			array(
				'user'     => get_current_user_id(),
				'changes'  => $checked['changes'],
				'switches' => array_column( $switches, 'key' ),
				'page'     => $page,
			),
			self::PREVIEW_MINUTES * MINUTE_IN_SECONDS
		);
		return self::ok(
			array(
				'preview_code'  => $code,
				'will_change'   => self::describe( $registry, $checked['changes'], $switches, $page ),
				'next'          => $settings['changes']
					? 'Show these lines to the owner. Only after a clear yes, call apply_change with this preview_code.'
					: 'Changes are off. The owner must turn on Allow changes under WooCommerce > Shopproof > AI assistant first.',
				'works_minutes' => self::PREVIEW_MINUTES,
			)
		);
	}

	/**
	 * Save a previewed change, record it and log it.
	 *
	 * @param array<mixed>                                                                            $args     Arguments.
	 * @param array{on:bool,changes:bool,details:bool,keys:array<string,array{created:int,user:int}>} $settings Assistant switches.
	 * @return array{ok:bool,data?:mixed,error?:string}
	 */
	public static function apply( array $args, array $settings ) {
		if ( ! $settings['changes'] ) {
			return self::fail( 'Changes are off. The owner must turn on Allow changes under WooCommerce > Shopproof > AI assistant.' );
		}
		if ( ! self::lock() ) {
			return self::fail( 'Another change is being saved. Try again in a moment.' );
		}
		$result = self::apply_locked( $args );
		self::unlock();
		return self::log_after_unlock( $result, 'The change is saved and listed on the AI assistant tab.' );
	}

	/**
	 * Write the proof log entry of a change or undo once our lock is released: the proof log takes
	 * its own lock, and MySQL before 5.7.5 holds only one named lock per connection. If the entry
	 * cannot be written the change stays (as the owner's own changes do) and the answer says so,
	 * so the assistant never reports it as recorded.
	 *
	 * @param array{ok:bool,data?:mixed,error?:string,log?:array<string,mixed>} $result Answer from apply_locked or undo_locked.
	 * @param string                                                            $kept   What happened to the change when the log failed.
	 * @return array{ok:bool,data?:mixed,error?:string}
	 */
	private static function log_after_unlock( array $result, $kept ) {
		$log = isset( $result['log'] ) ? $result['log'] : null;
		unset( $result['log'] );
		if ( null !== $log && isset( $result['data'] ) && is_array( $result['data'] ) ) {
			$logged                      = Shopproof_Proof_Log::append( 'assistant', $log );
			$result['data']['proof_log'] = $logged ? 'recorded' : 'not recorded: the proof log could not be written. ' . $kept;
		}
		$out = array( 'ok' => $result['ok'] );
		if ( array_key_exists( 'data', $result ) ) {
			$out['data'] = $result['data'];
		}
		if ( isset( $result['error'] ) ) {
			$out['error'] = $result['error'];
		}
		return $out;
	}

	/**
	 * One change at a time: a database lock around apply and undo, so two calls cannot use the
	 * same preview code or overwrite each other's record in the change list.
	 *
	 * MySQL and MariaDB give a named lock (GET_LOCK answers 1, or 0 while another request holds
	 * it). Databases without named locks, such as the SQLite integration that WordPress Playground
	 * uses, answer something else (SQLite answers "1=1"); there a row in the options table is the
	 * lock: only one request can insert it, and a lock left behind by a crashed request runs out
	 * after LOCK_SECONDS.
	 *
	 * @return bool Whether the lock was taken.
	 */
	public static function lock() {
		global $wpdb;
		if ( ! $wpdb instanceof wpdb ) {
			return false;
		}
		self::$lock_token = '';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a named lock, not a data query.
		$got = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', self::LOCK ) );
		$got = is_scalar( $got ) ? (string) $got : '';
		if ( '1' === $got ) {
			return true;
		}
		if ( '0' === $got ) {
			return false;
		}
		return self::row_lock( $wpdb, 40 );
	}

	/**
	 * Take the lock as a row in the options table, for databases without named locks.
	 *
	 * @param wpdb $wpdb  Database.
	 * @param int  $tries Attempts, a quarter of a second apart.
	 * @return bool Whether the lock was taken.
	 */
	private static function row_lock( $wpdb, $tries ) {
		for ( $i = 0; $i < $tries; $i++ ) {
			$token = ( time() + self::LOCK_SECONDS ) . ':' . wp_generate_password( 12, false, false );
			// The insert is the lock: add_option checks first and then writes, so two requests could both pass.
			$sql   = $wpdb->prepare( "INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $wpdb->options, self::LOCK_ROW, $token );
			$added = is_string( $sql ) ? $wpdb->query( $sql ) : false; // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared just above.
			if ( 1 === $added ) {
				self::$lock_token = $token;
				return true;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- reads the lock row itself, never cached.
			$held = $wpdb->get_var( $wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, self::LOCK_ROW ) );
			if ( null === $held || ( is_string( $held ) && (int) $held < time() ) ) {
				// Released meanwhile, or left behind by a request that ended without releasing it.
				if ( is_string( $held ) ) {
					self::delete_row( $wpdb, $held );
				}
				continue;
			}
			if ( $i + 1 < $tries ) {
				usleep( 250000 );
			}
		}//end for
		return false;
	}

	/**
	 * Remove the lock row, only while it still holds this token.
	 *
	 * @param wpdb   $wpdb  Database.
	 * @param string $token Row value.
	 * @return void
	 */
	private static function delete_row( $wpdb, $token ) {
		$sql = $wpdb->prepare( 'DELETE FROM %i WHERE option_name = %s AND option_value = %s', $wpdb->options, self::LOCK_ROW, $token );
		if ( is_string( $sql ) ) {
			$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared just above.
		}
	}

	/**
	 * Release the lock.
	 *
	 * @return void
	 */
	public static function unlock() {
		global $wpdb;
		if ( ! $wpdb instanceof wpdb ) {
			return;
		}
		if ( '' !== self::$lock_token ) {
			self::delete_row( $wpdb, self::$lock_token );
			self::$lock_token = '';
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a named lock, not a data query.
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', self::LOCK ) );
	}

	/**
	 * Save a previewed change while holding the lock.
	 *
	 * @param array<mixed> $args Arguments.
	 * @return array{ok:bool,data?:mixed,error?:string,log?:array<string,mixed>}
	 */
	private static function apply_locked( array $args ) {
		$code    = isset( $args['preview_code'] ) && is_string( $args['preview_code'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', $args['preview_code'] ) : '';
		$preview = '' !== $code ? get_transient( 'shopproof_assistant_preview_' . $code ) : false;
		// The code is used up by deleting it; only the call whose delete worked goes on.
		if ( ! is_array( $preview ) || ! isset( $preview['user'] ) || get_current_user_id() !== $preview['user'] || ! delete_transient( 'shopproof_assistant_preview_' . $code ) ) {
			return self::fail( 'This preview code is unknown, was already used or has run out. Call preview_change again.' );
		}

		$registry = self::registry();
		$current  = self::values();
		$changes  = array();
		foreach ( isset( $preview['changes'] ) && is_array( $preview['changes'] ) ? $preview['changes'] : array() as $key => $change ) {
			if ( is_string( $key ) && isset( $registry[ $key ] ) && is_array( $change ) && array_key_exists( 'from', $change ) && array_key_exists( 'to', $change ) ) {
				$changes[ $key ] = array(
					'from' => $change['from'],
					'to'   => $change['to'],
				);
			}
		}
		// Values the shop changed since the preview make the preview stale.
		foreach ( $changes as $key => $change ) {
			if ( ! array_key_exists( $key, $current ) || $current[ $key ] !== $change['from'] ) {
				return self::fail( 'Settings changed since the preview. Call preview_change again.' );
			}
		}
		$before = array();
		foreach ( $changes as $key => $change ) {
			$before[ $key ] = $change['from'];
		}
		if ( array() !== $changes ) {
			self::save_values( array_map( static fn( $change ) => $change['to'], $changes ) );
		}
		$switched    = array();
		$switch_undo = array();
		$switch_keys = is_array( $preview['switches'] ) ? array_values( array_filter( $preview['switches'], 'is_string' ) ) : array();
		if ( array() !== $switch_keys ) {
			$switch_undo = self::switch_values( $switch_keys );
			// The owner's own Undo on the Overview stays as it is; this change has its own undo.
			$switched    = Shopproof_Recommended::apply( $switch_keys, false );
			$switch_undo = array_intersect_key( $switch_undo, array_flip( $switched ) );
		}
		$switch_after = array() !== $switched ? self::switch_values( $switched ) : array();
		$page_id      = 0;
		if ( ! empty( $preview['page'] ) && ! Shopproof_Settings::withdrawal_page_ready() ) {
			$labels  = Shopproof_Settings::labels();
			$created = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $labels['withdraw_button'],
					'post_content' => Shopproof_Blocks::markup( 'withdrawal-form' ),
				),
				true
			);
			if ( ! is_wp_error( $created ) && $created > 0 ) {
				$page_id                   = (int) $created;
				$before['withdrawal_page'] = $current['withdrawal_page'];
				Shopproof_Settings::save( array( 'withdrawal_page' => $page_id ) );
			}
		}

		$id     = gmdate( 'Ymd-His' ) . '-' . wp_generate_password( 4, false, false );
		$entry  = array(
			'id'       => $id,
			'time'     => time(),
			'user'     => get_current_user_id(),
			'lines'    => self::describe( $registry, $changes, array(), $page_id > 0 ),
			'before'   => $before,
			'after'    => array_map( static fn( $change ) => $change['to'], $changes ),
			'switches' => $switch_undo,
			'switched' => $switch_after,
			'page'     => $page_id,
			'undone'   => 0,
		);
		$titles = Shopproof_Recommended::titles();
		foreach ( $switched as $key ) {
			$entry['lines'][] = array(
				'text'         => 'Switched on ' . ( isset( $titles[ $key ] ) ? $titles[ $key ] : $key ) . '.',
				'shoppers_see' => true,
			);
		}
		self::record( $entry );
		$result        = self::ok(
			array(
				'change_id' => $id,
				'done'      => $entry['lines'],
				'undo'      => 'undo_change with this change_id puts the old values back.',
			)
		);
		$result['log'] = self::log_summary( $entry, $changes );
		return $result;
	}

	/**
	 * What the proof log keeps about a change: keys and plain values, never text the shop typed.
	 * Pure, so it is unit tested alone.
	 *
	 * @param array<string,mixed>                      $entry   Recorded change.
	 * @param array<string,array{from:mixed,to:mixed}> $changes Setting changes.
	 * @return array<string,mixed>
	 */
	public static function log_summary( array $entry, array $changes ) {
		$settings = array();
		foreach ( $changes as $key => $change ) {
			$plain            = static fn( $value ) => is_bool( $value ) || is_int( $value ) || ( is_string( $value ) && preg_match( '/^[a-z_-]{1,20}$/i', $value ) );
			$settings[ $key ] = $plain( $change['from'] ) && $plain( $change['to'] )
				? array(
					'from' => $change['from'],
					'to'   => $change['to'],
				)
				: 'changed';
		}
		return array(
			'by'       => 'ai_assistant',
			'change'   => isset( $entry['id'] ) ? $entry['id'] : '',
			'settings' => $settings,
			'switched' => isset( $entry['switches'] ) && is_array( $entry['switches'] ) ? array_keys( $entry['switches'] ) : array(),
			'page'     => ! empty( $entry['page'] ),
		);
	}

	/**
	 * The current values a recommended switch changes, for undo.
	 *
	 * @param array<int,string> $keys Switch keys.
	 * @return array<string,mixed>
	 */
	private static function switch_values( array $keys ) {
		$settings = Shopproof_Settings::all();
		$notes    = Shopproof_Notes::all();
		$prior    = Shopproof_Prior_Price::settings();
		$out      = array();
		foreach ( $keys as $key ) {
			switch ( $key ) {
				case 'guarantee':
					$out[ $key ] = $settings['guarantee_notice'];
					break;
				case 'price_notes':
					$out[ $key ] = array(
						'on'       => $notes['price']['on'],
						'tax'      => $notes['price']['tax'],
						'shipping' => $notes['price']['shipping'],
					);
					break;
				case 'prior_price':
					$out[ $key ] = $prior['on'];
					break;
				case 'delivery_line':
				case 'order_button':
				case 'digital':
					$out[ $key ] = (bool) $notes['checkout'][ $key ];
					break;
			}
		}//end foreach
		return $out;
	}

	/**
	 * Put back the values a switch had.
	 *
	 * @param string $key   Switch key.
	 * @param mixed  $value Old value.
	 * @return void
	 */
	private static function restore_switch( $key, $value ) {
		switch ( $key ) {
			case 'guarantee':
				Shopproof_Settings::save( array( 'guarantee_notice' => (bool) $value ) );
				break;
			case 'price_notes':
				$price = Shopproof_Notes::all()['price'];
				foreach ( is_array( $value ) ? $value : array() as $field => $old ) {
					$price[ $field ] = $old;
				}
				Shopproof_Notes::save( 'price', $price );
				break;
			case 'prior_price':
				$prior = get_option( Shopproof_Prior_Price::OPTION, array() );
				$prior = is_array( $prior ) ? $prior : array();
				update_option( Shopproof_Prior_Price::OPTION, array_merge( $prior, array( 'on' => (bool) $value ) ) );
				break;
			case 'delivery_line':
			case 'order_button':
			case 'digital':
				$checkout         = Shopproof_Notes::all()['checkout'];
				$checkout[ $key ] = (bool) $value;
				Shopproof_Notes::save( 'checkout', $checkout );
				break;
		}//end switch
	}

	/**
	 * Recorded changes, newest first.
	 *
	 * @return list<array<string,mixed>>
	 */
	public static function changes() {
		$list = get_option( self::CHANGES_OPTION, array() );
		$out  = array();
		foreach ( is_array( $list ) ? $list : array() as $entry ) {
			if ( is_array( $entry ) ) {
				$row = array();
				foreach ( $entry as $field => $value ) {
					$row[ (string) $field ] = $value;
				}
				$out[] = $row;
			}
		}
		return $out;
	}

	/**
	 * Add a change to the list.
	 *
	 * @param array<string,mixed> $entry Change.
	 * @return void
	 */
	private static function record( array $entry ) {
		$list = self::changes();
		array_unshift( $list, $entry );
		update_option( self::CHANGES_OPTION, array_slice( $list, 0, self::CHANGES_KEPT ), false );
	}

	/**
	 * Values to put back for an undo: only settings still as the change left them. Pure, so it is
	 * unit tested alone.
	 *
	 * @param array<mixed>        $before  Values before the change.
	 * @param array<mixed>        $after   Values the change set.
	 * @param array<string,mixed> $current Values now.
	 * @return array{restore:array<string,mixed>,kept:list<string>}
	 */
	public static function undo_values( array $before, array $after, array $current ) {
		$restore = array();
		$kept    = array();
		foreach ( $before as $key => $value ) {
			$key = (string) $key;
			if ( ! array_key_exists( $key, $current ) ) {
				continue;
			}
			if ( array_key_exists( $key, $after ) && $current[ $key ] !== $after[ $key ] ) {
				$kept[] = $key;
				continue;
			}
			$restore[ $key ] = $value;
		}
		return array(
			'restore' => $restore,
			'kept'    => $kept,
		);
	}

	/**
	 * Undo one change. Only values still as the change left them are put back.
	 *
	 * @param array<mixed>                                                                            $args     Arguments.
	 * @param array{on:bool,changes:bool,details:bool,keys:array<string,array{created:int,user:int}>} $settings Assistant switches.
	 * @return array{ok:bool,data?:mixed,error?:string}
	 */
	public static function undo( array $args, array $settings ) {
		if ( ! $settings['changes'] ) {
			return self::fail( 'Changes are off. The owner must turn on Allow changes under WooCommerce > Shopproof > AI assistant.' );
		}
		if ( ! self::lock() ) {
			return self::fail( 'Another change is being saved. Try again in a moment.' );
		}
		$result = self::undo_locked( $args );
		self::unlock();
		return self::log_after_unlock( $result, 'The undo is saved and listed on the AI assistant tab.' );
	}

	/**
	 * Undo one change while holding the lock.
	 *
	 * @param array<mixed> $args Arguments.
	 * @return array{ok:bool,data?:mixed,error?:string,log?:array<string,mixed>}
	 */
	private static function undo_locked( array $args ) {
		$id   = isset( $args['change_id'] ) && is_string( $args['change_id'] ) ? $args['change_id'] : '';
		$list = self::changes();
		foreach ( $list as $i => $entry ) {
			if ( ! isset( $entry['id'] ) || $id !== $entry['id'] ) {
				continue;
			}
			if ( ! empty( $entry['undone'] ) ) {
				return self::fail( 'This change was already undone.' );
			}
			$stored = isset( $entry['before'] ) && is_array( $entry['before'] ) ? $entry['before'] : array();
			$before = array();
			foreach ( $stored as $key => $value ) {
				if ( is_string( $key ) && 'withdrawal_page' !== $key ) {
					$before[ $key ] = $value;
				}
			}
			// Settings that are no longer offered (an add-on turned off or not licensed): nothing is
			// undone, so the change is never marked undone with some of its values still in place.
			$current = self::values();
			$gone    = array_keys( array_diff_key( $before, $current ) );
			if ( array() !== $gone ) {
				return self::fail( 'Not undone: these settings are not available now, so they cannot be put back: ' . implode( ', ', $gone ) . '. If they belong to an add-on such as Shopproof Pro, it must be active and licensed. Nothing was changed.' );
			}
			// Settings someone changed after the assistant stay as they are.
			$plan = self::undo_values( $before, isset( $entry['after'] ) && is_array( $entry['after'] ) ? $entry['after'] : array(), $current );
			if ( array() !== $plan['restore'] ) {
				// Settings that belong together (such as the three product questions) are put back
				// only together: when one was changed since, putting the others back could leave
				// a mix nobody chose.
				$whole = array_merge( $current, $plan['restore'] );
				$wrong = self::extra_errors( $whole );
				if ( array() !== $plan['kept'] && array() !== $wrong ) {
					return self::fail( 'Not undone: ' . implode( ', ', $plan['kept'] ) . ' changed again since, and the rest cannot be put back without it. Nothing was changed. Ask the owner what the settings should be now and make a new change instead.' );
				}
				self::save_values( $plan['restore'] );
			}
			$switches = isset( $entry['switches'] ) && is_array( $entry['switches'] ) ? $entry['switches'] : array();
			$switched = isset( $entry['switched'] ) && is_array( $entry['switched'] ) ? $entry['switched'] : array();
			$now      = self::switch_values( array_map( 'strval', array_keys( $switches ) ) );
			$back     = self::undo_values( $switches, $switched, $now );
			foreach ( $back['restore'] as $key => $value ) {
				self::restore_switch( $key, $value );
			}
			$kept = array();
			$left = array_merge( $plan['kept'], $back['kept'] );
			if ( array() !== $left ) {
				$kept[] = 'Changed again since, so left as they are: ' . implode( ', ', $left ) . '.';
			}
			if ( ! empty( $entry['page'] ) ) {
				// The page is left as it is: it may have been edited or linked since. It is no
				// longer the withdrawal page if it still was.
				$page = is_numeric( $entry['page'] ) ? (int) $entry['page'] : 0;
				if ( $page > 0 && Shopproof_Settings::all()['withdrawal_page'] === $page ) {
					Shopproof_Settings::save( array( 'withdrawal_page' => isset( $stored['withdrawal_page'] ) && is_numeric( $stored['withdrawal_page'] ) ? (int) $stored['withdrawal_page'] : 0 ) );
				}
				$kept[] = 'The page that was created is still published. Delete it under Pages if it is not needed.';
			}
			$list[ $i ]['undone'] = time();
			update_option( self::CHANGES_OPTION, $list, false );
			$result        = self::ok(
				array(
					'undone' => $id,
					'notes'  => $kept,
				)
			);
			$result['log'] = array(
				'by'     => 'ai_assistant',
				'undo'   => $id,
				'change' => $id,
			);
			return $result;
		}//end foreach
		return self::fail( 'No change with this id.' );
	}

	/**
	 * Hide customer details unless the owner allows them. Pure, so it is unit tested alone.
	 *
	 * @param array<string,string> $data    Withdrawal data.
	 * @param bool                 $details Whether names and emails may be shown.
	 * @return array<string,string>
	 */
	public static function mask( array $data, $details ) {
		$out = array();
		foreach ( array( 'reference', 'order', 'order_date', 'items', 'country', 'lang', 'received_at', 'order_match' ) as $field ) {
			$out[ $field ] = isset( $data[ $field ] ) ? $data[ $field ] : '';
		}
		if ( $details ) {
			$out['name']    = isset( $data['name'] ) ? $data['name'] : '';
			$out['email']   = isset( $data['email'] ) ? $data['email'] : '';
			$out['details'] = isset( $data['details'] ) ? $data['details'] : '';
		} else {
			$out['customer'] = 'hidden (the owner can turn on Include customer details)';
		}
		return $out;
	}

	/**
	 * One withdrawal for the assistant.
	 *
	 * @param int    $post_id Record.
	 * @param bool   $details Customer details allowed.
	 * @param string $today Shop day, Y-m-d.
	 * @return array<string,mixed>
	 */
	private static function withdrawal_row( $post_id, $details, $today ) {
		$row          = self::mask( Shopproof_Withdrawals::data( $post_id ), $details );
		$row['state'] = Shopproof_Status::state( $post_id );
		$clock        = Shopproof_Withdrawal_Clock::for_withdrawal( $post_id );
		if ( null !== $clock ) {
			$row['window_end']     = $clock['window_end'];
			$row['refund_due']     = $clock['refund_due'];
			$row['refund_overdue'] = self::overdue( $row['state'], $clock['refund_due'], $clock['refunded'], $today );
			$row['refunded']       = $clock['refunded'];
			$row['goods_back']     = $clock['goods_back'];
		}
		return $row;
	}

	/**
	 * Whether a refund is late. Pure, so it is unit tested alone.
	 *
	 * @param string $state      Status state.
	 * @param string $refund_due Due day, Y-m-d or empty.
	 * @param string $refunded   Refund day or empty.
	 * @param string $today      Today, Y-m-d.
	 * @return bool
	 */
	public static function overdue( $state, $refund_due, $refunded, $today ) {
		return 'refund_sent' !== $state && '' === $refunded && '' !== $refund_due && $refund_due < $today;
	}

	/**
	 * Withdrawals, newest first.
	 *
	 * @param array<mixed> $args    Arguments.
	 * @param bool         $details Customer details allowed.
	 * @return array<string,mixed>
	 */
	public static function withdrawals( array $args, $details ) {
		$state = isset( $args['state'] ) && is_string( $args['state'] ) ? $args['state'] : 'all';
		$limit = self::limit( $args, 20, 100 );
		$ids   = get_posts(
			array(
				'post_type'      => Shopproof_Withdrawals::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 'all' === $state ? $limit : 500,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);
		$today = wp_date( 'Y-m-d' );
		$today = is_string( $today ) ? $today : gmdate( 'Y-m-d' );
		$rows  = array();
		foreach ( $ids as $id ) {
			$row = self::withdrawal_row( (int) $id, $details, $today );
			if ( 'all' === $state || $row['state'] === $state || ( 'refund_overdue' === $state && ! empty( $row['refund_overdue'] ) ) ) {
				$rows[] = $row;
			}
			if ( count( $rows ) >= $limit ) {
				break;
			}
		}
		return array(
			'withdrawals'      => $rows,
			'customer_details' => $details ? 'shown' : 'hidden',
		);
	}

	/**
	 * One withdrawal by reference.
	 *
	 * @param array<mixed> $args    Arguments.
	 * @param bool         $details Customer details allowed.
	 * @return array{ok:bool,data?:mixed,error?:string}
	 */
	public static function withdrawal( array $args, $details ) {
		$reference = isset( $args['reference'] ) && is_string( $args['reference'] ) ? sanitize_text_field( $args['reference'] ) : '';
		if ( '' === $reference ) {
			return self::fail( 'Give the withdrawal reference.' );
		}
		$ids = get_posts(
			array(
				'post_type'      => Shopproof_Withdrawals::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one record by its reference.
				'meta_query'     => array(
					array(
						'key'   => Shopproof_Withdrawals::META_PREFIX . 'reference',
						'value' => $reference,
					),
				),
			)
		);
		if ( array() === $ids ) {
			return self::fail( 'No withdrawal with this reference.' );
		}
		$today = wp_date( 'Y-m-d' );
		return self::ok( self::withdrawal_row( (int) $ids[0], $details, is_string( $today ) ? $today : gmdate( 'Y-m-d' ) ) );
	}

	/**
	 * Latest proof log entries and the chain check.
	 *
	 * @param int $limit Entries.
	 * @return array<string,mixed>
	 */
	public static function proof_log( $limit ) {
		$check = Shopproof_Proof_Log::verify_all();
		$rows  = array();
		foreach ( array_slice( Shopproof_Proof_Log::latest(), 0, $limit ) as $row ) {
			$rows[] = array(
				'time'    => $row['created_at'],
				'type'    => Shopproof_Proof_Log::type_label( $row['type'] ),
				'summary' => json_decode( $row['summary'], true ),
			);
		}
		return array(
			'chain'   => $check['ok'] ? 'intact' : 'broken',
			'checked' => $check['checked'],
			'entries' => $rows,
		);
	}

	/**
	 * The lines of a recorded change in the admin's language. Built from what the change saved
	 * (settings before and after, switches, page), so the table follows the language of whoever
	 * reads it, not the language of the request that made the change. Entries without that data
	 * show the lines saved with them. Pure, so it is unit tested alone.
	 *
	 * @param array<mixed>                      $entry    Recorded change.
	 * @param array<string,array{label:string}> $registry Settings, from registry().
	 * @param array<string,string>              $titles   Switch names, from Shopproof_Recommended::titles().
	 * @return list<string>
	 */
	public static function display_lines( array $entry, array $registry, array $titles ) {
		$before   = isset( $entry['before'] ) && is_array( $entry['before'] ) ? $entry['before'] : array();
		$after    = isset( $entry['after'] ) && is_array( $entry['after'] ) ? $entry['after'] : array();
		$switched = isset( $entry['switched'] ) && is_array( $entry['switched'] ) ? array_keys( $entry['switched'] ) : array();
		$show     = static function ( $value ) {
			if ( is_bool( $value ) ) {
				return $value ? _x( 'on', 'setting value', 'shopproof' ) : _x( 'off', 'setting value', 'shopproof' );
			}
			if ( is_array( $value ) ) {
				$items = array_map( static fn( $item ) => is_scalar( $item ) ? (string) $item : '', $value );
				return array() === $items ? _x( 'none', 'setting value', 'shopproof' ) : implode( ', ', $items );
			}
			if ( '' === $value || null === $value ) {
				return _x( 'empty', 'setting value', 'shopproof' );
			}
			return is_scalar( $value ) ? (string) $value : '';
		};
		$lines    = array();
		foreach ( $after as $key => $to ) {
			if ( ! is_string( $key ) || ! isset( $registry[ $key ] ) ) {
				continue;
			}
			$from    = array_key_exists( $key, $before ) ? $before[ $key ] : null;
			$lines[] = sprintf(
				/* translators: 1: setting name, 2: value before, 3: value after */
				__( '%1$s: %2$s to %3$s', 'shopproof' ),
				$registry[ $key ]['label'],
				$show( $from ),
				$show( $to )
			);
		}
		foreach ( $switched as $key ) {
			if ( is_string( $key ) && isset( $titles[ $key ] ) ) {
				/* translators: %s: feature name, such as "Legal guarantee notice" */
				$lines[] = sprintf( __( 'Switched on: %s', 'shopproof' ), $titles[ $key ] );
			}
		}
		if ( ! empty( $entry['page'] ) ) {
			$lines[] = __( 'Created and published the withdrawal page.', 'shopproof' );
		}
		if ( array() !== $lines ) {
			return $lines;
		}
		foreach ( isset( $entry['lines'] ) && is_array( $entry['lines'] ) ? $entry['lines'] : array() as $line ) {
			if ( is_array( $line ) && isset( $line['text'] ) && is_string( $line['text'] ) ) {
				$lines[] = $line['text'];
			}
		}
		return $lines;
	}

	/**
	 * The change list on the AI assistant tab.
	 *
	 * @return void
	 */
	public static function render_changes() {
		$list = array_slice( self::changes(), 0, 20 );
		if ( array() === $list ) {
			echo '<p>' . esc_html__( 'No changes yet.', 'shopproof' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'When', 'shopproof' ) . '</th><th>' . esc_html__( 'What changed', 'shopproof' ) . '</th><th>' . esc_html__( 'Undone', 'shopproof' ) . '</th></tr></thead><tbody>';
		$registry = self::registry();
		$titles   = Shopproof_Recommended::titles();
		foreach ( $list as $entry ) {
			$lines  = array_map( 'esc_html', self::display_lines( is_array( $entry ) ? $entry : array(), $registry, $titles ) );
			$time   = isset( $entry['time'] ) && is_numeric( $entry['time'] ) ? (int) $entry['time'] : 0;
			$undone = isset( $entry['undone'] ) && is_numeric( $entry['undone'] ) ? (int) $entry['undone'] : 0;
			echo '<tr><td>' . esc_html( Shopproof_Assistant::day( $time, true ) ) . '</td><td>' . implode( '<br>', $lines ) . '</td><td>' . esc_html( $undone > 0 ? Shopproof_Assistant::day( $undone ) : __( 'No', 'shopproof' ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- lines escaped above.
		}
		echo '</tbody></table>';
	}
}
