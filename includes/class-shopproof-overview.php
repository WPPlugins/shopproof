<?php
/**
 * Overview tab of the Shopproof page: a setup checklist for new shops and one status card per
 * feature, each with a link to the tab where it is fixed. Everything is read from this site, and
 * nothing leaves it; the link check's counts are saved in this site's own options.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shopproof overview.
 */
class Shopproof_Overview {

	/**
	 * Where the result of the last link check in the browser is kept.
	 */
	const PLACEMENT_OPTION = 'shopproof_placement_result';

	/**
	 * Ajax action that stores the link check result.
	 */
	const PLACEMENT_ACTION = 'shopproof_placement_result';

	/**
	 * User meta that hides the setup notice on the Plugins screen.
	 */
	const NOTICE_META = 'shopproof_setup_notice_hidden';

	/**
	 * Admin post action that hides the setup notice.
	 */
	const NOTICE_ACTION = 'shopproof_hide_setup_notice';

	/**
	 * Hook into the admin.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'wp_ajax_' . self::PLACEMENT_ACTION, array( __CLASS__, 'handle_placement_result' ) );
		add_action( 'admin_post_' . self::NOTICE_ACTION, array( __CLASS__, 'handle_hide_notice' ) );
		add_action( 'admin_notices', array( __CLASS__, 'setup_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'load-woocommerce_page_' . Shopproof_Admin::SLUG, array( __CLASS__, 'help_tabs' ) );
	}

	/**
	 * Short answers in the WordPress "Help" panel at the top right of the Shopproof page.
	 *
	 * @return array<string,array{title:string,text:string}>
	 */
	public static function help() {
		return array(
			'shopproof-start'         => array(
				'title' => __( 'Getting started', 'shopproof' ),
				'text'  => __( 'Start on the Overview tab. It lists the setup steps and shows what is done. Each step has a button that takes you to the right place.', 'shopproof' ),
			),
			'shopproof-withdrawal'    => array(
				'title' => __( 'Withdrawal button', 'shopproof' ),
				'text'  => __( 'EU law says customers must be able to cancel a purchase online with a button. This is called withdrawal. Shopproof adds a link on every page, a form and the emails. Create the withdrawal page, then check that customers can find the link.', 'shopproof' ),
			),
			'shopproof-safety'        => array(
				'title' => __( 'Product safety', 'shopproof' ),
				'text'  => __( 'Each product page must show who made the product. If the maker is outside the EU, it must also show a contact person in the EU. Enter these details once on the Product safety tab, once per brand, or for one product in the product editor.', 'shopproof' ),
			),
			'shopproof-registrations' => array(
				'title' => __( 'Registration numbers', 'shopproof' ),
				'text'  => __( 'Some countries require you to show a registration number, for example for electrical devices, batteries or packaging. If you do not sell these, you can skip this tab.', 'shopproof' ),
			),
			'shopproof-advice'        => array(
				'title' => __( 'Is this legal advice?', 'shopproof' ),
				'text'  => __( 'No. Shopproof gives technical help. If you are not sure what applies to your shop, ask a lawyer.', 'shopproof' ),
			),
		);
	}

	/**
	 * Add the help panel tabs on the Shopproof page.
	 *
	 * @return void
	 */
	public static function help_tabs() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}
		foreach ( self::help() as $id => $tab ) {
			$screen->add_help_tab(
				array(
					'id'      => $id,
					'title'   => $tab['title'],
					'content' => '<p>' . esc_html( $tab['text'] ) . '</p>',
				)
			);
		}
		$screen->set_help_sidebar( Shopproof_Contact::help_sidebar() );
	}

	/**
	 * Load the overview styles on the Overview tab only.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( 'woocommerce_page_' . Shopproof_Admin::SLUG !== $hook || 'overview' !== Shopproof_Admin::current_tab() ) {
			return;
		}
		wp_register_style( 'shopproof-overview', false, array(), SHOPPROOF_VERSION );
		wp_enqueue_style( 'shopproof-overview' );
		wp_add_inline_style( 'shopproof-overview', self::css() );
	}

	/**
	 * Store the result of a link check that ran in the merchant's browser. Only counts are kept.
	 *
	 * @return void
	 */
	public static function handle_placement_result() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( null, 403 );
		}
		check_ajax_referer( self::PLACEMENT_ACTION );
		$counts = array();
		foreach ( array( 'pass', 'warn', 'fail', 'skipped' ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
			$counts[ $key ] = isset( $_POST[ $key ] ) && is_numeric( $_POST[ $key ] ) ? max( 0, min( 100, (int) $_POST[ $key ] ) ) : 0;
		}
		self::save_placement( $counts );
		wp_send_json_success();
	}

	/**
	 * Save link check counts with the time.
	 *
	 * @param array<string,int> $counts Pages that passed, need a look, failed or were not checked.
	 * @return void
	 */
	public static function save_placement( array $counts ) {
		$result = array( 'time' => time() );
		foreach ( array( 'pass', 'warn', 'fail', 'skipped' ) as $key ) {
			$result[ $key ] = isset( $counts[ $key ] ) ? max( 0, (int) $counts[ $key ] ) : 0;
		}
		update_option( self::PLACEMENT_OPTION, $result, false );
	}

	/**
	 * The last link check, or null when it never ran.
	 *
	 * @return array{time:int,pass:int,warn:int,fail:int,skipped:int}|null
	 */
	public static function placement() {
		$stored = get_option( self::PLACEMENT_OPTION, null );
		if ( ! is_array( $stored ) || ! isset( $stored['time'] ) || ! is_numeric( $stored['time'] ) ) {
			return null;
		}
		$result = array( 'time' => (int) $stored['time'] );
		foreach ( array( 'pass', 'warn', 'fail', 'skipped' ) as $key ) {
			$result[ $key ] = isset( $stored[ $key ] ) && is_numeric( $stored[ $key ] ) ? (int) $stored[ $key ] : 0;
		}
		return $result;
	}

	/**
	 * Published products that show no manufacturer: none when the shop has a manufacturer for all
	 * products, otherwise those without their own and without a brand that has one.
	 *
	 * @return array{missing:int,total:int}
	 */
	public static function safety_counts() {
		$total = self::count_products( array() );
		if ( '' !== Shopproof_Safety::defaults()['manufacturer_name'] ) {
			return array(
				'missing' => 0,
				'total'   => $total,
			);
		}
		$key = Shopproof_Safety::META_PREFIX . 'manufacturer_name';
		// Products of a brand with a manufacturer show that one (Shopproof_Safety_Brands).
		$tax_query = array();
		foreach ( Shopproof_Safety_Brands::taxonomies() as $taxonomy ) {
			$with = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'fields'     => 'ids',
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- counted only on our own admin tab.
					'meta_key'   => $key,
				)
			);
			if ( is_array( $with ) && array() !== $with ) {
				$tax_query[] = array(
					'taxonomy' => $taxonomy,
					'terms'    => array_map( 'intval', $with ),
					'operator' => 'NOT IN',
				);
			}
		}
		$missing = self::count_products(
			array(
				'relation' => 'OR',
				array(
					'key'     => $key,
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => $key,
					'value' => '',
				),
			),
			$tax_query
		);
		return array(
			'missing' => $missing,
			'total'   => $total,
		);
	}

	/**
	 * Names of brands with products but no manufacturer yet, from every brand taxonomy Shopproof
	 * knows (brands plugins and brand attributes).
	 *
	 * @return list<string>
	 */
	public static function brands_without_details() {
		$out = array();
		foreach ( Shopproof_Safety_Brands::overview() as $brand ) {
			if ( ! $brand['set'] && $brand['count'] > 0 ) {
				$out[] = $brand['name'];
			}
		}
		return $out;
	}

	/**
	 * Count published products, optionally limited by a meta query.
	 *
	 * @param array<mixed> $meta_query Meta query, or an empty array for all.
	 * @param array<mixed> $tax_query  Taxonomy query, or an empty array for none.
	 * @return int
	 */
	private static function count_products( array $meta_query, array $tax_query = array() ) {
		$args = array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'fields'                 => 'ids',
			'posts_per_page'         => 1,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);
		if ( array() !== $meta_query ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- counted only on our own admin tab.
			$args['meta_query'] = $meta_query;
		}
		if ( array() !== $tax_query ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- counted only on our own admin tab.
			$args['tax_query'] = $tax_query;
		}
		$query = new WP_Query( $args );
		return (int) $query->found_posts;
	}

	/**
	 * Withdrawal records whose acknowledgement email could not be sent and was not sent later.
	 *
	 * @return int
	 */
	public static function unsent_receipts() {
		$query = new WP_Query(
			array(
				'post_type'              => Shopproof_Withdrawals::POST_TYPE,
				'post_status'            => 'any',
				'fields'                 => 'ids',
				'posts_per_page'         => 1,
				'update_post_term_cache' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- counted only on our own admin tab.
				'meta_key'               => Shopproof_Withdrawals::META_RECEIPT,
				'meta_value'             => 'no', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * All withdrawal records.
	 *
	 * @return int
	 */
	private static function withdrawal_count() {
		$counts = wp_count_posts( Shopproof_Withdrawals::POST_TYPE );
		$total  = 0;
		foreach ( get_object_vars( $counts ) as $count ) {
			$total += is_numeric( $count ) ? (int) $count : 0;
		}
		return $total;
	}

	/**
	 * Whether the shop entered any registration number or take-back setting.
	 *
	 * @return bool
	 */
	public static function registrations_set() {
		$settings = Shopproof_Registrations::settings();
		return array() !== $settings['numbers'] || $settings['batteries'] || $settings['weee'];
	}

	/**
	 * The setup steps, in order. Optional steps do not count towards "done".
	 *
	 * @return list<array{key:string,title:string,help:string,done:bool,optional:bool,url:string,action:string}>
	 */
	public static function steps() {
		$settings  = Shopproof_Settings::all();
		$placement = self::placement();
		$safety    = self::safety_counts();
		$page_set  = Shopproof_Settings::withdrawal_page_ready();
		$other     = array() !== Shopproof_Compat::withdrawal_providers() && ! $settings['prefer_withdrawal'];

		$steps = array();
		if ( ! $other ) {
			$steps[] = array(
				'key'      => 'page',
				'title'    => __( 'Create the withdrawal page', 'shopproof' ),
				'help'     => __( 'One click. The page holds the form customers use to withdraw.', 'shopproof' ),
				'done'     => $page_set,
				'optional' => false,
				'url'      => Shopproof_Admin::url( 'withdrawal' ),
				'action'   => $page_set ? '' : 'create_page',
			);
			$steps[] = array(
				'key'      => 'placement',
				'title'    => __( 'Check that customers can find the withdrawal link', 'shopproof' ),
				'help'     => __( 'We open your shop pages and look for the link. It takes about a minute.', 'shopproof' ),
				// Done only when the link was found on at least one page: a check where every page
				// was skipped or blocked proves nothing.
				'done'     => null !== $placement && 0 === $placement['fail'] && $placement['pass'] + $placement['warn'] > 0,
				'optional' => false,
				'url'      => Shopproof_Admin::url( 'withdrawal' ) . '#shopproof-placement',
				'action'   => '',
			);
		}//end if
		$steps[] = array(
			'key'      => 'safety',
			'title'    => __( 'Add who makes your products', 'shopproof' ),
			'help'     => __( 'Enter the manufacturer once for the whole shop. You can change it for single products.', 'shopproof' ),
			'done'     => 0 === $safety['missing'],
			'optional' => false,
			'url'      => Shopproof_Admin::url( 'safety' ),
			'action'   => '',
		);
		$steps[] = array(
			'key'      => 'guarantee',
			'title'    => __( 'Show the legal guarantee notice', 'shopproof' ),
			'help'     => __( 'An official EU notice on your product pages. Turn it on with one tick.', 'shopproof' ),
			'done'     => $settings['guarantee_notice'],
			'optional' => false,
			'url'      => Shopproof_Admin::url( 'safety' ),
			'action'   => '',
		);
		$steps[] = array(
			'key'      => 'registrations',
			'title'    => __( 'Add your registration numbers', 'shopproof' ),
			'help'     => __( 'Only if you sell electrical devices, batteries or packaging that needs a number.', 'shopproof' ),
			'done'     => self::registrations_set(),
			'optional' => true,
			'url'      => Shopproof_Admin::url( 'registrations' ),
			'action'   => '',
		);
		return $steps;
	}

	/**
	 * Whether every step that is not optional is done.
	 *
	 * @return bool
	 */
	public static function setup_done() {
		foreach ( self::steps() as $step ) {
			if ( ! $step['optional'] && ! $step['done'] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * The status cards: one per feature, with its state.
	 *
	 * @return list<array{key:string,title:string,state:string,label:string,text:string,url:string,link:string,unchecked:bool}>
	 */
	public static function cards() {
		$settings = Shopproof_Settings::all();
		$cards    = array();

		// Withdrawal button.
		$placement = self::placement();
		$other     = Shopproof_Compat::withdrawal_providers();
		if ( array() !== $other && ! $settings['prefer_withdrawal'] ) {
			$cards[] = self::card(
				'withdrawal',
				__( 'Withdrawal button', 'shopproof' ),
				'info',
				/* translators: %s: plugin names, for example "Germanized" */
				sprintf( __( 'Shown by %s. Shopproof adds no button of its own.', 'shopproof' ), implode( ', ', $other ) ),
				'withdrawal'
			);
		} elseif ( ! Shopproof_Settings::withdrawal_page_ready() ) {
			$card = self::card( 'withdrawal', __( 'Withdrawal button', 'shopproof' ), 'bad', __( 'No working withdrawal page yet, so customers cannot withdraw online.', 'shopproof' ), 'withdrawal', __( 'Fix this', 'shopproof' ) );
			// Never set up yet (a fresh install): a setup step, shown here but never mailed. A page that
			// was chosen and stopped working is mailed.
			$card['setup'] = ! Shopproof_Core_Withdrawal::in_use() && 0 === $settings['withdrawal_page'];
			$cards[]       = $card;
		} elseif ( Shopproof_Link_Check::missing_since( $placement ) > 0 ) {
			$gone = Shopproof_Link_Check::missing_since( $placement );
			/* translators: %d: number of shop pages */
			$cards[] = self::card( 'withdrawal', __( 'Withdrawal button', 'shopproof' ), 'bad', sprintf( _n( 'The weekly check did not find the withdrawal link on %d page. A theme or menu change may have removed it.', 'The weekly check did not find the withdrawal link on %d pages. A theme or menu change may have removed it.', $gone, 'shopproof' ), $gone ), 'withdrawal', __( 'Fix this', 'shopproof' ) );
		} elseif ( null === $placement ) {
			$cards[] = self::card( 'withdrawal', __( 'Withdrawal button', 'shopproof' ), 'todo', __( 'The page is ready. Check that customers can find the link on every page.', 'shopproof' ), 'withdrawal', __( 'Check my shop', 'shopproof' ) );
		} elseif ( $placement['fail'] > 0 ) {
			/* translators: %d: number of shop pages */
			$cards[] = self::card( 'withdrawal', __( 'Withdrawal button', 'shopproof' ), 'bad', sprintf( _n( 'The last check found a problem on %d page.', 'The last check found a problem on %d pages.', $placement['fail'], 'shopproof' ), $placement['fail'] ), 'withdrawal', __( 'Fix this', 'shopproof' ) );
		} elseif ( 0 === $placement['pass'] + $placement['warn'] ) {
			$cards[] = self::card( 'withdrawal', __( 'Withdrawal button', 'shopproof' ), 'warn', __( 'Not checked. The last check could not open any of your shop pages, so the link was not found. Run the check again.', 'shopproof' ), 'withdrawal', __( 'Check my shop', 'shopproof' ), true );
		} elseif ( $placement['warn'] > 0 || $placement['skipped'] > 0 ) {
			$cards[] = self::card( 'withdrawal', __( 'Withdrawal button', 'shopproof' ), 'warn', __( 'Working, but the last check found something to look at.', 'shopproof' ), 'withdrawal', __( 'See details', 'shopproof' ) );
		} else {
			/* translators: %d: number of shop pages */
			$cards[] = self::card( 'withdrawal', __( 'Withdrawal button', 'shopproof' ), 'good', sprintf( _n( 'Working. The link was found on the %d page we checked.', 'Working. The link was found on all %d pages we checked.', $placement['pass'], 'shopproof' ), $placement['pass'] ), 'withdrawal' );
		}//end if

		// Withdrawals received, and their refunds on a card of their own, so a failed receipt never
		// hides a refund deadline.
		$total   = self::withdrawal_count();
		$unsent  = self::unsent_receipts();
		$refunds = $total > 0 ? Shopproof_Withdrawal_Clock::refund_counts() : array(
			'overdue' => 0,
			'soon'    => 0,
			'open'    => 0,
		);
		$list    = admin_url( 'edit.php?post_type=' . Shopproof_Withdrawals::POST_TYPE );
		if ( $unsent > 0 ) {
			/* translators: %d: number of withdrawals */
			$cards[] = self::card( 'withdrawals', __( 'Withdrawals', 'shopproof' ), 'bad', sprintf( _n( 'The confirmation email to %d customer could not be sent. Please send it yourself.', 'The confirmation email to %d customers could not be sent. Please send it yourself.', $unsent, 'shopproof' ), $unsent ), $list, __( 'Open withdrawals', 'shopproof' ) );
		} elseif ( $total > 0 ) {
			/* translators: %d: number of withdrawals */
			$cards[] = self::card( 'withdrawals', __( 'Withdrawals', 'shopproof' ), 'good', sprintf( _n( '%d withdrawal received.', '%d withdrawals received.', $total, 'shopproof' ), $total ), $list, __( 'Open withdrawals', 'shopproof' ) );
		} else {
			$cards[] = self::card( 'withdrawals', __( 'Withdrawals', 'shopproof' ), 'info', __( 'None yet. They appear here when a customer uses the button.', 'shopproof' ), '' );
		}
		if ( $refunds['overdue'] > 0 ) {
			/* translators: %d: number of refunds */
			$cards[] = self::card( 'refunds', __( 'Refunds', 'shopproof' ), 'bad', sprintf( _n( '%d refund is due today or late.', '%d refunds are due today or late.', $refunds['overdue'], 'shopproof' ), $refunds['overdue'] ), $list, __( 'Open withdrawals', 'shopproof' ) );
		} elseif ( $refunds['soon'] > 0 ) {
			/* translators: %d: number of refunds */
			$cards[] = self::card( 'refunds', __( 'Refunds', 'shopproof' ), 'warn', sprintf( _n( '%d refund is due in the next 3 days.', '%d refunds are due in the next 3 days.', $refunds['soon'], 'shopproof' ), $refunds['soon'] ), $list, __( 'Open withdrawals', 'shopproof' ) );
		} elseif ( $refunds['open'] > 0 ) {
			/* translators: %d: number of withdrawals */
			$cards[] = self::card( 'refunds', __( 'Refunds', 'shopproof' ), 'todo', sprintf( _n( '%d withdrawal still waits for a refund. None is due in the next 3 days.', '%d withdrawals still wait for a refund. None is due in the next 3 days.', $refunds['open'], 'shopproof' ), $refunds['open'] ), $list, __( 'Open withdrawals', 'shopproof' ) );
		} elseif ( $total > 0 ) {
			$cards[] = self::card( 'refunds', __( 'Refunds', 'shopproof' ), 'good', __( 'No refund is waiting.', 'shopproof' ), $list );
		}

		// Product safety.
		$safety = self::safety_counts();
		if ( 0 === $safety['total'] ) {
			$cards[] = self::card( 'safety', __( 'Product safety', 'shopproof' ), 'info', __( 'No products yet.', 'shopproof' ), 'safety', __( 'Set up', 'shopproof' ) );
		} elseif ( $safety['missing'] > 0 ) {
			/* translators: 1: products without a manufacturer, 2: all products */
			$text = sprintf( _n( '%1$d of %2$d product shows no manufacturer.', '%1$d of %2$d products show no manufacturer.', $safety['total'], 'shopproof' ), $safety['missing'], $safety['total'] );
			// Brands from the catalogue (zero-thought item 6): fill each brand once, not each product.
			$brands = self::brands_without_details();
			if ( array() !== $brands ) {
				$names = implode( ', ', array_slice( $brands, 0, 3 ) ) . ( count( $brands ) > 3 ? ', …' : '' );
				/* translators: 1: number of brands, 2: brand names */
				$text .= ' ' . sprintf( _n( '%1$d brand in your products has no details yet (%2$s). Fill in each brand once and all its products show it.', '%1$d brands in your products have no details yet (%2$s). Fill in each brand once and all its products show it.', count( $brands ), 'shopproof' ), count( $brands ), $names );
			}
			$cards[] = self::card( 'safety', __( 'Product safety', 'shopproof' ), 'warn', $text, 'safety', __( 'Fix this', 'shopproof' ) );
		} else {
			$cards[] = self::card( 'safety', __( 'Product safety', 'shopproof' ), 'good', __( 'Every product shows its manufacturer.', 'shopproof' ), 'safety' );
		}

		// Legal guarantee notice.
		$cards[] = $settings['guarantee_notice']
			? self::card( 'guarantee', __( 'Legal guarantee notice', 'shopproof' ), 'good', __( 'Shown on your product pages.', 'shopproof' ), 'safety' )
			: self::card( 'guarantee', __( 'Legal guarantee notice', 'shopproof' ), 'warn', __( 'Off. EU law asks shops that sell goods to show it.', 'shopproof' ), 'safety', __( 'Turn on', 'shopproof' ) );

		// Registration numbers.
		$registrations = Shopproof_Registrations::settings();
		$numbers       = count( $registrations['numbers'] );
		$cards[]       = $numbers > 0
			/* translators: %d: number of registration numbers */
			? self::card( 'registrations', __( 'Registration numbers', 'shopproof' ), 'good', sprintf( _n( '%d number entered.', '%d numbers entered.', $numbers, 'shopproof' ), $numbers ), 'registrations' )
			: self::card( 'registrations', __( 'Registration numbers', 'shopproof' ), 'info', __( 'None entered. Needed only for electrical devices, batteries or packaging.', 'shopproof' ), 'registrations', __( 'Set up', 'shopproof' ) );

		// Price and delivery notes.
		$notes       = Shopproof_Notes::all();
		$price_other = Shopproof_Compat::price_note_providers();
		if ( array() !== $price_other && ! $settings['prefer_price_notes'] ) {
			/* translators: %s: plugin names, for example "Germanized" */
			$cards[] = self::card( 'price_notes', __( 'Price and delivery notes', 'shopproof' ), 'info', sprintf( __( 'Shown by %s. Shopproof adds no notes of its own.', 'shopproof' ), implode( ', ', $price_other ) ), 'product_pages' );
		} elseif ( $notes['price']['on'] ) {
			// Say what really shows: the switch can be on with both notes set to none.
			$shown   = Shopproof_Price_Notes::line_parts();
			$partial = 'DE' === $settings['country'] ? 'warn' : 'info';
			if ( $shown['vat'] && $shown['shipping'] ) {
				$cards[] = self::card( 'price_notes', __( 'Price and delivery notes', 'shopproof' ), 'good', __( 'VAT and shipping are shown below your prices.', 'shopproof' ), 'product_pages' );
			} elseif ( $shown['vat'] ) {
				$cards[] = self::card( 'price_notes', __( 'Price and delivery notes', 'shopproof' ), $partial, __( 'Only the VAT note shows. Shops in Germany must also say whether shipping costs extra.', 'shopproof' ), 'product_pages', __( 'Fix this', 'shopproof' ) );
			} elseif ( $shown['shipping'] ) {
				$cards[] = self::card( 'price_notes', __( 'Price and delivery notes', 'shopproof' ), $partial, __( 'Only the shipping note shows. Shops in Germany must also say that VAT is included.', 'shopproof' ), 'product_pages', __( 'Fix this', 'shopproof' ) );
			} else {
				$cards[] = self::card( 'price_notes', __( 'Price and delivery notes', 'shopproof' ), $partial, __( 'Switched on, but set to "No VAT note" and "No shipping note", so nothing shows below your prices.', 'shopproof' ), 'product_pages', __( 'Fix this', 'shopproof' ) );
			}
		} else {
			$cards[] = self::card( 'price_notes', __( 'Price and delivery notes', 'shopproof' ), 'DE' === $settings['country'] ? 'warn' : 'info', __( 'Off. Shops in Germany must show near the price that VAT is included and whether shipping costs extra.', 'shopproof' ), 'product_pages', __( 'Set up', 'shopproof' ) );
		}

		// Order button wording.
		$button  = Shopproof_Order_Button::status();
		$cards[] = self::card( 'order_button', __( 'Order button', 'shopproof' ), $button['state'], $button['text'], 'checkout', 'warn' === $button['state'] ? __( 'Fix this', 'shopproof' ) : '', ! empty( $button['unchecked'] ) );

		// Delivery and payment line.
		$line    = Shopproof_Delivery_Line::status();
		$cards[] = self::card( 'delivery_line', __( 'Delivery and payment line', 'shopproof' ), $line['state'], $line['text'], 'checkout', 'good' === $line['state'] ? '' : __( 'Set up', 'shopproof' ) );

		// Lowest price before a sale (decision 0040).
		$prior        = Shopproof_Prior_Price::counts();
		$prior_other  = Shopproof_Compat::prior_price_providers();
		$prior_set    = Shopproof_Prior_Price::settings();
		$prior_anchor = Shopproof_Admin::url( 'product_pages' ) . '#shopproof-prior-price';
		if ( array() !== $prior_other && ! $prior_set['prefer'] ) {
			/* translators: %s: plugin names */
			$cards[] = self::card( 'prior_price', __( 'Lowest price before a sale', 'shopproof' ), 'info', sprintf( __( 'Shown by %s. Shopproof records the price history and adds no line of its own.', 'shopproof' ), implode( ', ', $prior_other ) ), $prior_anchor );
		} elseif ( ! $prior_set['on'] ) {
			$cards[] = self::card( 'prior_price', __( 'Lowest price before a sale', 'shopproof' ), $prior['on_sale'] > 0 ? 'warn' : 'info', __( 'Off. When you reduce a price, EU rules ask you to show the lowest price of the 30 days before. Shopproof records your prices already.', 'shopproof' ), $prior_anchor, __( 'Set up', 'shopproof' ) );
		} elseif ( $prior['missing'] > 0 ) {
			/* translators: %d: number of products */
			$cards[] = self::card( 'prior_price', __( 'Lowest price before a sale', 'shopproof' ), 'warn', sprintf( _n( '%d product on sale shows no lowest price yet: Shopproof has less than 30 days of its prices. Type it in the product editor.', '%d products on sale show no lowest price yet: Shopproof has less than 30 days of their prices. Type it in the product editor.', $prior['missing'], 'shopproof' ), $prior['missing'] ), $prior_anchor, __( 'Fix this', 'shopproof' ) );
		} elseif ( $prior['higher'] > 0 && ! $prior_set['strike'] ) {
			/* translators: %d: number of products */
			$cards[] = self::card( 'prior_price', __( 'Lowest price before a sale', 'shopproof' ), 'warn', sprintf( _n( '%d product crosses out a regular price that is higher than its 30-day lowest price, so the reduction looks bigger than it is.', '%d products cross out a regular price that is higher than their 30-day lowest price, so the reduction looks bigger than it is.', $prior['higher'], 'shopproof' ), $prior['higher'] ), $prior_anchor, __( 'See details', 'shopproof' ) );
		} elseif ( $prior['capped'] ) {
			/* translators: %d: number of products checked */
			$cards[] = self::card( 'prior_price', __( 'Lowest price before a sale', 'shopproof' ), 'info', sprintf( __( 'On. Shopproof checked the first %d products on sale and each shows its lowest price. Your shop has more on sale, which were not checked here.', 'shopproof' ), $prior['on_sale'] ), $prior_anchor, __( 'See details', 'shopproof' ) );
		} else {
			$cards[] = self::card( 'prior_price', __( 'Lowest price before a sale', 'shopproof' ), 'good', __( 'Shown below every reduced price.', 'shopproof' ), $prior_anchor );
		}

		// Dispute resolution statement.
		if ( Shopproof_Dispute::placed() ) {
			$cards[] = self::card( 'dispute', __( 'Dispute statement', 'shopproof' ), 'good', __( 'Your statement is on your shop.', 'shopproof' ), 'checkout' );
		} elseif ( '' !== $notes['dispute']['choice'] ) {
			$cards[] = self::card( 'dispute', __( 'Dispute statement', 'shopproof' ), 'todo', __( 'Chosen. Now add it to your terms and legal notice pages.', 'shopproof' ), 'checkout', __( 'Show me how', 'shopproof' ) );
		} else {
			$cards[] = self::card( 'dispute', __( 'Dispute statement', 'shopproof' ), 'info', __( 'Not chosen. Shops in Germany with more than 10 employees, and shops in France, must name their consumer dispute resolution on their site.', 'shopproof' ), 'checkout', __( 'Set up', 'shopproof' ) );
		}

		// Proof log.
		$check = Shopproof_Proof_Log::verify_all();
		$last  = Shopproof_Proof_Log::last_snapshot_time();
		$log   = admin_url( 'admin.php?page=' . Shopproof_Proof_Log::SLUG );
		if ( ! $check['ok'] ) {
			$cards[] = self::card( 'proof', __( 'Proof log', 'shopproof' ), 'bad', __( 'An old entry was changed or deleted.', 'shopproof' ), $log, __( 'See details', 'shopproof' ) );
		} elseif ( 0 === $check['checked'] || ( null === $last && Shopproof_Proof_Log::first_snapshot_pending() ) ) {
			// A withdrawal or a setting change can be logged before the first daily entry is due.
			$cards[] = self::card( 'proof', __( 'Proof log', 'shopproof' ), 'info', __( 'The first daily entry is added within a few minutes.', 'shopproof' ), $log, __( 'Open proof log', 'shopproof' ) );
		} elseif ( null === $last || $last < time() - 2 * DAY_IN_SECONDS ) {
			$format = get_option( 'date_format' );
			$format = is_string( $format ) && '' !== $format ? $format : 'Y-m-d';
			$text   = null === $last
				? __( 'Not recording: there is no daily entry yet, although the log has other entries. Your site\'s scheduled tasks (WP-Cron) may not be running.', 'shopproof' )
				/* translators: %s: date of the newest daily entry */
				: sprintf( __( 'Not recording: the newest daily entry is from %s. Your site\'s scheduled tasks (WP-Cron) may not be running.', 'shopproof' ), (string) wp_date( $format, $last ) );
			$cards[] = self::card( 'proof', __( 'Proof log', 'shopproof' ), 'warn', $text, $log, __( 'See details', 'shopproof' ) );
		} else {
			/* translators: %d: number of entries */
			$cards[] = self::card( 'proof', __( 'Proof log', 'shopproof' ), 'good', sprintf( _n( 'Recording every day. %d entry, no changes found.', 'Recording every day. %d entries, no changes found.', $check['checked'], 'shopproof' ), $check['checked'] ), $log, __( 'Open proof log', 'shopproof' ) );
		}

		// Selling from outside the EU (decision 0041).
		$non_eu = Shopproof_Non_EU::card();
		if ( null !== $non_eu ) {
			$cards[] = self::card( 'non_eu', __( 'Selling into the EU from abroad', 'shopproof' ), $non_eu['state'], $non_eu['text'], Shopproof_Admin::url( 'overview' ) . '#shopproof-non-eu', __( 'See the list', 'shopproof' ) );
		}

		// Rules.
		$file  = Shopproof_Rules::get();
		$count = array_sum( Shopproof_Rules::summarize( $file ) );
		if ( null === $file ) {
			$cards[] = self::card( 'rules', __( 'Rules', 'shopproof' ), 'bad', __( 'The rules list could not be loaded.', 'shopproof' ), 'rules', __( 'Fix this', 'shopproof' ) );
		} else {
			// Zero-thought item 5: the rules keep themselves current once the owner pressed one button.
			$current = Shopproof_Keep_Current::card( Shopproof_Keep_Current::state(), $count, Shopproof_Rules::text( $file, 'version', '?' ), Shopproof_Rules::checked(), Shopproof_Rules::attempt() );
			$cards[] = '' !== $current['link']
				? self::card( 'rules', __( 'Rules', 'shopproof' ), $current['state'], $current['text'], Shopproof_Admin::url( 'overview' ) . '#shopproof-keep-current', $current['link'] )
				: self::card( 'rules', __( 'Rules', 'shopproof' ), $current['state'], $current['text'], 'rules', '', $current['unchecked'] );
		}

		/**
		 * Cards from add-ons, such as Shopproof Pro's rule alerts, in the same shape. A card whose
		 * state needs a person is listed in the answer on top too.
		 *
		 * @param list<array<string,mixed>> $cards The status cards.
		 */
		$more = apply_filters( 'shopproof_overview_cards', $cards );
		if ( ! is_array( $more ) ) {
			return $cards;
		}
		$out = array();
		foreach ( $more as $card ) {
			if ( ! is_array( $card ) || ! isset( $card['key'] ) || ! is_string( $card['key'] ) || '' === $card['key'] ) {
				continue;
			}
			$out[] = array(
				'key'       => $card['key'],
				'title'     => self::card_text( $card, 'title' ),
				'state'     => self::card_text( $card, 'state' ),
				'label'     => self::card_text( $card, 'label' ),
				'text'      => self::card_text( $card, 'text' ),
				'url'       => self::card_text( $card, 'url' ),
				'link'      => self::card_text( $card, 'link' ),
				'unchecked' => ! empty( $card['unchecked'] ),
				'setup'     => ! empty( $card['setup'] ),
			);
		}
		return $out;
	}

	/**
	 * One status card.
	 *
	 * @param string $key   Card key.
	 * @param string $title Title.
	 * @param string $state good, warn, bad, todo or info.
	 * @param string $text  One or two short sentences.
	 * @param string $where Tab key, or a full admin address, or '' for no link.
	 * @param string $link  Link text; empty for "Open".
	 * @param bool   $unchecked True when Shopproof could not check this, so the verdict lists it
	 *                          as "Not checked" and never as fine.
	 * @return array{key:string,title:string,state:string,label:string,text:string,url:string,link:string,unchecked:bool}
	 */
	private static function card( $key, $title, $state, $text, $where, $link = '', $unchecked = false ) {
		$labels = array(
			'good' => __( 'Done', 'shopproof' ),
			'warn' => __( 'Needs a look', 'shopproof' ),
			'bad'  => __( 'Needs action', 'shopproof' ),
			'todo' => __( 'To do', 'shopproof' ),
			'info' => '',
		);
		if ( '' === $where ) {
			$url = '';
		} elseif ( array_key_exists( $where, Shopproof_Admin::tabs() ) ) {
			$url = Shopproof_Admin::url( $where );
		} else {
			$url = $where;
		}
		return array(
			'key'       => $key,
			'title'     => $title,
			'state'     => $state,
			'label'     => $labels[ $state ],
			'text'      => $text,
			'url'       => $url,
			'link'      => '' !== $link ? $link : __( 'Open', 'shopproof' ),
			'unchecked' => $unchecked,
		);
	}

	/**
	 * A text field of a card an add-on gave, or "" when it is missing or not text.
	 *
	 * @param array<mixed> $card Card.
	 * @param string       $name Field name.
	 * @return string
	 */
	private static function card_text( array $card, $name ) {
		return isset( $card[ $name ] ) && is_string( $card[ $name ] ) ? $card[ $name ] : '';
	}

	/**
	 * The Overview tab.
	 *
	 * @return void
	 */
	public static function render() {
		$steps    = self::steps();
		$required = array_filter(
			$steps,
			static function ( $step ) {
				return ! $step['optional'];
			}
		);
		$done     = count(
			array_filter(
				$required,
				static function ( $step ) {
					return $step['done'];
				}
			)
		);
		$all      = count( $required );
		$names    = Shopproof_Admin::names();
		$settings = Shopproof_Settings::all();
		$cards    = self::cards();
		?>
		<div class="shopproof-overview">
			<p>
				<?php
				if ( Shopproof_Non_EU::applies() && 'EU' === $settings['country'] ) {
					/* translators: %s: country name, for example "United States" */
					echo esc_html( sprintf( __( 'Your store address is in %s, outside the EU. Shopproof uses the EU-wide wording, in the language of each page where it can.', 'shopproof' ), Shopproof_Non_EU::country_name( Shopproof_Non_EU::established() ) ) );
				} else {
					/* translators: %s: country name, for example "Austria" */
					echo esc_html( sprintf( __( 'Your shop country: %s.', 'shopproof' ), isset( $names[ $settings['country'] ] ) ? $names[ $settings['country'] ] : $settings['country'] ) );
				}
				?>
				<a href="<?php echo esc_url( Shopproof_Admin::url( 'withdrawal' ) ); ?>"><?php esc_html_e( 'Change', 'shopproof' ); ?></a>
			</p>
			<?php $switch_left = Shopproof_Switch::unfinished(); ?>
			<?php if ( array() !== $switch_left ) : ?>
				<div class="notice notice-info inline"><p>
					<?php
					$switch_from = implode( ', ', array_column( $switch_left, 'name' ) );
					$switch_copy = array();
					foreach ( $switch_left as $switch_one ) {
						if ( $switch_one['can_copy'] ) {
							$switch_copy[] = $switch_one['id'];
						}
					}
					if ( array( 'germanized' ) !== $switch_copy && array() !== $switch_copy ) {
						/* translators: %s: plugin names, for example "Omnibus" */
						echo esc_html( sprintf( __( 'Moving from %s? The switch assistant takes you through it step by step, in a safe order with an undo for every switch, and copies your product safety details or price history over.', 'shopproof' ), $switch_from ) );
					} elseif ( array() !== $switch_copy ) {
						/* translators: %s: plugin names, for example "Germanized" */
						echo esc_html( sprintf( __( 'Moving from %s? The switch assistant takes you through it step by step, in a safe order with an undo for every switch, and copies your product safety details from Germanized.', 'shopproof' ), $switch_from ) );
					} else {
						/* translators: %s: plugin names, for example "German Market" */
						echo esc_html( sprintf( __( 'Moving from %s? The switch assistant takes you through it step by step, in a safe order with an undo for every switch.', 'shopproof' ), $switch_from ) );
					}
					?>
					<a href="<?php echo esc_url( Shopproof_Switch::url() ); ?>"><?php esc_html_e( 'Open the switch assistant', 'shopproof' ); ?></a>
				</p></div>
			<?php endif; ?>
			<?php Shopproof_Verdict::render( Shopproof_Verdict::build( $cards, $steps ) ); ?>
			<?php Shopproof_Quiet_Email::render(); ?>
			<?php Shopproof_Keep_Current::render(); ?>
			<?php Shopproof_Recommended::render(); ?>
			<?php Shopproof_Answers::render(); ?>
			<?php Shopproof_Exclusion_Hints::render(); ?>
			<?php if ( $done < $all ) : ?>
				<div class="shopproof-card shopproof-setup">
					<h2><?php esc_html_e( 'Set up Shopproof', 'shopproof' ); ?></h2>
					<p>
						<?php
						/* translators: 1: steps done, 2: all steps */
						echo esc_html( sprintf( __( '%1$d of %2$d steps done.', 'shopproof' ), $done, $all ) );
						?>
					</p>
					<progress class="shopproof-setup__bar" max="<?php echo esc_attr( (string) $all ); ?>" value="<?php echo esc_attr( (string) $done ); ?>"><?php echo esc_html( $done . ' / ' . $all ); ?></progress>
					<ol class="shopproof-steps">
						<?php foreach ( $steps as $step ) : ?>
							<li class="<?php echo esc_attr( 'shopproof-step' . ( $step['done'] ? ' is-done' : '' ) ); ?>">
								<span class="shopproof-step__mark" aria-hidden="true"><?php echo $step['done'] ? '&#10003;' : ''; ?></span>
								<div>
									<strong><?php echo esc_html( $step['title'] ); ?></strong>
									<?php if ( $step['done'] ) : ?>
										<span class="screen-reader-text"><?php esc_html_e( '(done)', 'shopproof' ); ?></span>
									<?php elseif ( $step['optional'] ) : ?>
										<span class="shopproof-step__optional"><?php esc_html_e( '(optional)', 'shopproof' ); ?></span>
									<?php endif; ?>
									<?php if ( ! $step['done'] ) : ?>
										<p class="description"><?php echo esc_html( $step['help'] ); ?></p>
										<?php if ( 'create_page' === $step['action'] ) : ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<input type="hidden" name="action" value="shopproof_create_page" />
												<?php wp_nonce_field( 'shopproof_create_page' ); ?>
												<?php submit_button( __( 'Create the withdrawal page', 'shopproof' ), 'primary', 'submit', false ); ?>
											</form>
										<?php else : ?>
											<p><a class="button" href="<?php echo esc_url( $step['url'] ); ?>"><?php esc_html_e( 'Start', 'shopproof' ); ?></a></p>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endif; ?>
			<?php Shopproof_Non_EU::render(); ?>
			<h2><?php esc_html_e( 'Your shop at a glance', 'shopproof' ); ?></h2>
			<ul class="shopproof-cards">
				<?php foreach ( $cards as $card ) : ?>
					<li class="<?php echo esc_attr( 'shopproof-card shopproof-status is-' . $card['state'] ); ?>" data-card="<?php echo esc_attr( $card['key'] ); ?>">
						<h3>
							<?php echo esc_html( $card['title'] ); ?>
							<?php if ( '' !== $card['label'] ) : ?>
								<span class="shopproof-pill"><?php echo esc_html( $card['label'] ); ?></span>
							<?php endif; ?>
						</h3>
						<p><?php echo esc_html( $card['text'] ); ?></p>
						<?php if ( '' !== $card['url'] ) : ?>
							<p><a href="<?php echo esc_url( $card['url'] ); ?>"><?php echo esc_html( $card['link'] ); ?><span class="screen-reader-text"><?php echo esc_html( ': ' . $card['title'] ); ?></span></a></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php Shopproof_Review_Ask::render( $done >= $all ); ?>
			<?php Shopproof_Contact::render(); ?>
			<?php Shopproof_Pro_Info::render_overview_line(); ?>
		</div>
		<?php
	}

	/**
	 * Styles for the overview, in WordPress admin colours.
	 *
	 * @return string
	 */
	public static function css() {
		return Shopproof_Recommended::css() . Shopproof_Answers::css() . '.shopproof-card{background:#fff;border:1px solid #c3c4c7;padding:12px 16px;box-sizing:border-box}'
			. '.shopproof-setup{max-width:720px;margin:16px 0}'
			. '.shopproof-setup h2{margin:0 0 4px}'
			. '.shopproof-setup__bar{width:100%;max-width:320px;height:8px;accent-color:#00a32a}'
			. '.shopproof-steps{list-style:none;margin:12px 0 0;padding:0}'
			. '.shopproof-review-ask__actions{margin:1em 0;display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px}.shopproof-inline-form{display:inline;margin:0}'
			. '.shopproof-step{display:flex;gap:10px;align-items:flex-start;padding:8px 0;border-top:1px solid #f0f0f1}'
			. '.shopproof-step p{margin:4px 0}'
			. '.shopproof-step__mark{flex:none;width:20px;height:20px;border-radius:50%;border:2px solid #8c8f94;box-sizing:border-box;text-align:center;line-height:16px;font-size:12px;font-weight:600}'
			. '.shopproof-step.is-done .shopproof-step__mark{background:#00a32a;border-color:#00a32a;color:#fff}'
			. '.shopproof-step.is-done strong{font-weight:400;color:#50575e}'
			. '.shopproof-step__optional{color:#50575e}'
			. '.shopproof-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px;margin:12px 0;padding:0;list-style:none;max-width:1100px}'
			. '.shopproof-status{border-left-width:4px;margin:0}'
			. '.shopproof-status h3{margin:0 0 6px;font-size:14px}'
			. '.shopproof-status p{margin:4px 0}'
			. '.shopproof-status.is-good{border-left-color:#00a32a}'
			. '.shopproof-status.is-warn{border-left-color:#dba617}'
			. '.shopproof-status.is-bad{border-left-color:#d63638}'
			. '.shopproof-status.is-todo{border-left-color:#2271b1}'
			. '.shopproof-pill{display:inline-block;margin-left:6px;padding:0 8px;border-radius:10px;font-size:12px;font-weight:600;line-height:20px;vertical-align:middle}'
			. '.is-good .shopproof-pill{background:#edfaef;color:#005c12}'
			. '.is-warn .shopproof-pill{background:#fcf9e8;color:#614200}'
			. '.is-bad .shopproof-pill{background:#fcf0f1;color:#8a2424}'
			. '.is-todo .shopproof-pill{background:#f0f6fc;color:#0a4b78}'
			. '.shopproof-contact{max-width:720px;margin:24px 0 0}'
			. '.shopproof-contact h2{margin:0 0 4px}'
			. '.shopproof-contact p{margin:8px 0}'
			. '.shopproof-contact__copied{margin-left:6px;color:#005c12}'
			. '.shopproof-contact__error{color:#b32d2e}'
			. '.shopproof-contact h3{margin:16px 0 4px;font-size:14px}'
			. Shopproof_Verdict::css() . Shopproof_Quiet_Email::css() . Shopproof_Keep_Current::css();
	}

	/**
	 * A short notice on the Plugins screen and the dashboard until setup is done or the merchant
	 * closes it. It never redirects and never shows on other screens.
	 *
	 * @return void
	 */
	public static function setup_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'dashboard' ), true ) ) {
			return;
		}
		if ( get_user_meta( get_current_user_id(), self::NOTICE_META, true ) || self::setup_done() ) {
			return;
		}
		$hide = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::NOTICE_ACTION ), self::NOTICE_ACTION );
		?>
		<div class="notice notice-info">
			<p>
				<strong><?php esc_html_e( 'Set up Shopproof in a few short steps.', 'shopproof' ); ?></strong>
				<a class="button button-primary" href="<?php echo esc_url( Shopproof_Admin::url( 'overview' ) ); ?>"><?php esc_html_e( 'Start setup', 'shopproof' ); ?></a>
				<a href="<?php echo esc_url( $hide ); ?>"><?php esc_html_e( 'Hide this message', 'shopproof' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Hide the setup notice for this user.
	 *
	 * @return void
	 */
	public static function handle_hide_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::NOTICE_ACTION );
		update_user_meta( get_current_user_id(), self::NOTICE_META, '1' );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'plugins.php' ) );
		exit;
	}
}
