<?php
/**
 * "Switch on what my shop needs": one press on the Overview switches on every Shopproof feature
 * the shop's own facts call for, at the default place each feature already uses, with one Undo.
 *
 * The facts are read from WooCommerce (shop country, physical and downloadable products, tax
 * settings, shipping countries and payment methods, other plugins that already do the job), never
 * asked. Only switches whose need follows from those facts are offered, and nothing changes until
 * the shop owner presses the button: never on activation, never in the background. Choices that
 * belong to the merchant (dispute statement, review checks, longer withdrawal periods,
 * exclusions, small business wording) are never made here.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Recommended switches.
 */
class Shopproof_Recommended {

	/**
	 * Where the values before the last press are kept, for Undo.
	 */
	const UNDO_OPTION = 'shopproof_recommended_undo';

	/**
	 * Admin post actions.
	 */
	const APPLY_ACTION = 'shopproof_recommended_apply';
	const UNDO_ACTION  = 'shopproof_recommended_undo';

	/**
	 * Countries whose shops must show near the price that VAT is included and whether shipping
	 * costs extra (Germany: PAngV; Austria: PrAG practice). The price notes card says the same.
	 */
	const PRICE_NOTE_COUNTRIES = array( 'DE', 'AT' );

	/**
	 * How long the Undo button stays after a press. Later, each switch is changed on its own tab.
	 */
	const UNDO_DAYS = 14;

	/**
	 * Hook into the admin.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_post_' . self::APPLY_ACTION, array( __CLASS__, 'handle_apply' ) );
		add_action( 'admin_post_' . self::UNDO_ACTION, array( __CLASS__, 'handle_undo' ) );
	}

	/**
	 * What WooCommerce and Shopproof already know about the shop. Read only.
	 *
	 * @return array<string,mixed>
	 */
	public static function facts() {
		$settings = Shopproof_Settings::all();
		$notes    = Shopproof_Notes::all();
		$prior    = Shopproof_Prior_Price::settings();
		$button   = Shopproof_Order_Button::status();
		return array(
			'country'        => $settings['country'],
			'goods'          => self::has_products( array( 'virtual' => false ) ),
			'downloads'      => self::has_products( array( 'downloadable' => true ) ),
			'taxes'          => 'yes' === get_option( 'woocommerce_calc_taxes' ),
			'prices_incl'    => 'yes' === get_option( 'woocommerce_prices_include_tax' ),
			'delivery_known' => array() !== Shopproof_Delivery_Line::countries() || array() !== Shopproof_Delivery_Line::payments(),
			'button_state'   => $button['state'],
			'button_checked' => empty( $button['unchecked'] ),
			'other_price'    => array() !== Shopproof_Compat::price_note_providers() && ! $settings['prefer_price_notes'],
			'other_prior'    => array() !== Shopproof_Compat::prior_price_providers() && ! $prior['prefer'],
			'guarantee_on'   => $settings['guarantee_notice'],
			'price_on'       => $notes['price']['on'],
			'prior_on'       => $prior['on'],
			'delivery_on'    => $notes['checkout']['delivery_line'],
			'button_on'      => $notes['checkout']['order_button'],
			'digital_on'     => $notes['checkout']['digital'],
		);
	}

	/**
	 * The name of each switch, for lists that show switches the shop turned on earlier.
	 *
	 * @return array<string,string>
	 */
	public static function titles() {
		return array(
			'guarantee'     => __( 'Legal guarantee notice', 'shopproof' ),
			'price_notes'   => __( 'VAT and shipping notes', 'shopproof' ),
			'prior_price'   => __( 'Lowest price before a sale', 'shopproof' ),
			'delivery_line' => __( 'Delivery and payment line', 'shopproof' ),
			'order_button'  => __( 'Order button wording', 'shopproof' ),
			'digital'       => __( 'Download consent at checkout', 'shopproof' ),
		);
	}

	/**
	 * The switches the facts call for and that are still off. Pure, so it is unit tested alone.
	 *
	 * @param array<string,mixed> $facts From facts().
	 * @return list<array{key:string,title:string,where:string,why:string}>
	 */
	public static function plan( array $facts ) {
		$plan = array();
		if ( ! empty( $facts['goods'] ) && empty( $facts['guarantee_on'] ) ) {
			$plan[] = array(
				'key'   => 'guarantee',
				'title' => __( 'Legal guarantee notice', 'shopproof' ),
				'where' => __( 'On product pages, below the price and Add to cart area.', 'shopproof' ),
				'why'   => __( 'EU law asks shops that sell goods to show it.', 'shopproof' ),
			);
		}
		// Only for prices that include VAT: net prices and small business wording are the shop's call.
		if ( in_array( $facts['country'], self::PRICE_NOTE_COUNTRIES, true ) && ! empty( $facts['taxes'] ) && ! empty( $facts['prices_incl'] )
			&& empty( $facts['other_price'] ) && empty( $facts['price_on'] ) ) {
			$plan[] = array(
				'key'   => 'price_notes',
				'title' => __( 'VAT and shipping notes', 'shopproof' ),
				'where' => __( 'Under the price on product pages: "incl. VAT, plus shipping".', 'shopproof' ),
				'why'   => __( 'German price rules ask for both near the price, and shops in Austria usually show them too.', 'shopproof' ),
			);
		}
		if ( ! empty( $facts['goods'] ) && empty( $facts['other_prior'] ) && empty( $facts['prior_on'] ) ) {
			$plan[] = array(
				'key'   => 'prior_price',
				'title' => __( 'Lowest price before a sale', 'shopproof' ),
				'where' => __( 'Next to reduced prices only. Products not on sale show nothing.', 'shopproof' ),
				'why'   => __( 'EU rules ask for the lowest price of the 30 days before a reduction.', 'shopproof' ),
			);
		}
		if ( ! empty( $facts['delivery_known'] ) && empty( $facts['delivery_on'] ) ) {
			$plan[] = array(
				'key'   => 'delivery_line',
				'title' => __( 'Delivery and payment line', 'shopproof' ),
				'where' => __( 'In the cart and on the checkout page, read from your shipping and payment settings.', 'shopproof' ),
				'why'   => __( 'Shoppers must see where you deliver and how they can pay before they order.', 'shopproof' ),
			);
		}
		// Only when Shopproof knows the words for the shop language and the button does not say them.
		if ( 'warn' === $facts['button_state'] && ! empty( $facts['button_checked'] ) && empty( $facts['button_on'] ) ) {
			$plan[] = array(
				'key'   => 'order_button',
				'title' => __( 'Order button wording', 'shopproof' ),
				'where' => __( 'The button that places the order says the words the law names for your shop language, for example "Zahlungspflichtig bestellen" in German.', 'shopproof' ),
				'why'   => __( 'The button must say that the order costs money.', 'shopproof' ),
			);
		}
		if ( ! empty( $facts['downloads'] ) && empty( $facts['digital_on'] ) ) {
			$plan[] = array(
				'key'   => 'digital',
				'title' => __( 'Download consent at checkout', 'shopproof' ),
				'where' => __( 'Two tick boxes at checkout, only when the cart has a download.', 'shopproof' ),
				'why'   => __( 'Without them, customers keep the right to withdraw after downloading.', 'shopproof' ),
			);
		}
		return $plan;
	}

	/**
	 * Switches on the planned features and keeps the values they had, for Undo.
	 *
	 * @param array<int,string> $keys      Plan keys to switch on.
	 * @param bool              $keep_undo Keep the values for the Overview's Undo. The AI assistant
	 *                                     passes false: it keeps its own undo, and the owner's last
	 *                                     press stays undoable.
	 * @return list<string> The keys that were switched on.
	 */
	public static function apply( array $keys, $keep_undo = true ) {
		$settings = Shopproof_Settings::all();
		$notes    = Shopproof_Notes::all();
		$prior    = get_option( Shopproof_Prior_Price::OPTION, array() );
		$prior    = is_array( $prior ) ? $prior : array();
		$undo     = array(
			'time' => time(),
			'keys' => array(),
		);
		$done     = array();
		foreach ( $keys as $key ) {
			switch ( $key ) {
				case 'guarantee':
					$undo['guarantee'] = $settings['guarantee_notice'];
					Shopproof_Settings::save( array( 'guarantee_notice' => true ) );
					break;
				case 'price_notes':
					$undo['price']     = $notes['price'];
					$price             = $notes['price'];
					$price['on']       = true;
					$price['tax']      = 'incl';
					$price['shipping'] = 'plus';
					$notes['price']    = $price;
					if ( array() !== Shopproof_Notes::save( 'price', $price ) ) {
						continue 2;
					}
					break;
				case 'prior_price':
					// Only the switch itself is kept for Undo: other lowest price settings the shop
					// changes after the press (strike through, preference) must survive an Undo.
					$undo['prior_on'] = ! empty( $prior['on'] );
					update_option( Shopproof_Prior_Price::OPTION, array_merge( $prior, array( 'on' => true ) ) );
					break;
				case 'delivery_line':
				case 'order_button':
				case 'digital':
					$field = 'delivery_line' === $key ? 'delivery_line' : ( 'order_button' === $key ? 'order_button' : 'digital' );
					if ( ! isset( $undo['checkout'] ) ) {
						$undo['checkout'] = array();
					}
					$checkout           = $notes['checkout'];
					$checkout[ $field ] = true;
					if ( array() !== Shopproof_Notes::save( 'checkout', $checkout ) ) {
						continue 2;
					}
					// Kept only once the save worked, so a failed switch is neither undone later
					// nor carried into the next checkout switch.
					$undo['checkout'][ $field ]  = $notes['checkout'][ $field ];
					$notes['checkout'][ $field ] = true;
					break;
				default:
					continue 2;
			}//end switch
			$done[] = $key;
		}//end foreach
		$undo['keys'] = $done;
		if ( array() !== $done && $keep_undo ) {
			update_option( self::UNDO_OPTION, $undo, false );
		}
		return $done;
	}

	/**
	 * Puts back the values from before the last press. Only the switches that press changed are
	 * touched; anything else the shop changed since stays as it is.
	 *
	 * @return bool Whether there was something to undo. False after the 14 days, when Undo is no
	 *              longer offered, and when there was no press.
	 */
	public static function undo() {
		if ( null === self::last() ) {
			return false;
		}
		$undo = get_option( self::UNDO_OPTION, null );
		if ( ! is_array( $undo ) ) {
			return false;
		}
		if ( array_key_exists( 'guarantee', $undo ) ) {
			Shopproof_Settings::save( array( 'guarantee_notice' => (bool) $undo['guarantee'] ) );
		}
		if ( isset( $undo['price'] ) && is_array( $undo['price'] ) ) {
			// Only the three fields the press set; other price settings changed since stay.
			$price = Shopproof_Notes::all()['price'];
			foreach ( array( 'on', 'tax', 'shipping' ) as $field ) {
				if ( array_key_exists( $field, $undo['price'] ) ) {
					$price[ $field ] = $undo['price'][ $field ];
				}
			}
			Shopproof_Notes::save( 'price', $price );
		}
		if ( array_key_exists( 'prior_on', $undo ) ) {
			$prior = get_option( Shopproof_Prior_Price::OPTION, array() );
			$prior = is_array( $prior ) ? $prior : array();
			update_option( Shopproof_Prior_Price::OPTION, array_merge( $prior, array( 'on' => (bool) $undo['prior_on'] ) ) );
		}
		if ( isset( $undo['checkout'] ) && is_array( $undo['checkout'] ) ) {
			$checkout = Shopproof_Notes::all()['checkout'];
			foreach ( $undo['checkout'] as $field => $value ) {
				if ( array_key_exists( $field, $checkout ) ) {
					$checkout[ $field ] = (bool) $value;
				}
			}
			Shopproof_Notes::save( 'checkout', $checkout );
		}
		delete_option( self::UNDO_OPTION );
		return true;
	}

	/**
	 * The last press, while it can be undone.
	 *
	 * @return array{time:int,keys:list<string>}|null
	 */
	public static function last() {
		$undo = get_option( self::UNDO_OPTION, null );
		if ( ! is_array( $undo ) || empty( $undo['keys'] ) || ! is_array( $undo['keys'] ) ) {
			return null;
		}
		$time = isset( $undo['time'] ) && is_int( $undo['time'] ) ? $undo['time'] : 0;
		if ( $time < time() - self::UNDO_DAYS * DAY_IN_SECONDS ) {
			return null;
		}
		return array(
			'time' => $time,
			'keys' => array_values( array_filter( $undo['keys'], 'is_string' ) ),
		);
	}

	/**
	 * The button press.
	 *
	 * @return void
	 */
	public static function handle_apply() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::APPLY_ACTION );
		$keys = array_column( self::plan( self::facts() ), 'key' );
		$done = self::apply( $keys );
		wp_safe_redirect( add_query_arg( 'shopproof_switched', count( $done ), Shopproof_Admin::url( 'overview' ) ) );
		exit;
	}

	/**
	 * The Undo press.
	 *
	 * @return void
	 */
	public static function handle_undo() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::UNDO_ACTION );
		$undone = self::undo();
		wp_safe_redirect( add_query_arg( 'shopproof_undone', $undone ? '1' : '0', Shopproof_Admin::url( 'overview' ) ) );
		exit;
	}

	/**
	 * The card on the Overview: what one press would switch on and where it shows, or, right
	 * after a press, what was switched on with an Undo button.
	 *
	 * @return void
	 */
	public static function render() {
		$plan = self::plan( self::facts() );
		$last = self::last();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a note after the redirect.
		$undone = isset( $_GET['shopproof_undone'] ) && is_string( $_GET['shopproof_undone'] ) ? sanitize_key( wp_unslash( $_GET['shopproof_undone'] ) ) : '';
		if ( '1' === $undone ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Undone. The switches are back as they were before the press.', 'shopproof' ) . '</p></div>';
		} elseif ( '0' === $undone ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Nothing to undo. Undo is offered for 14 days after a press; change each switch on its tab instead.', 'shopproof' ) . '</p></div>';
		}
		if ( array() === $plan && null === $last ) {
			return;
		}
		?>
		<div class="shopproof-card shopproof-recommended">
			<?php if ( array() !== $plan ) : ?>
				<h2><?php esc_html_e( 'Switch on what your shop needs', 'shopproof' ); ?></h2>
				<p><?php esc_html_e( 'Shopproof read your shop settings and products. One press switches on these, each in the place shops usually show it. You can undo it, or change each one on its tab.', 'shopproof' ); ?></p>
				<ul class="shopproof-recommended__list">
					<?php foreach ( $plan as $item ) : ?>
						<li>
							<strong><?php echo esc_html( $item['title'] ); ?></strong>
							<span class="shopproof-recommended__where"><?php echo esc_html( $item['where'] ); ?></span>
							<span class="description"><?php echo esc_html( $item['why'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::APPLY_ACTION ); ?>" />
					<?php wp_nonce_field( self::APPLY_ACTION ); ?>
					<?php submit_button( __( 'Switch these on', 'shopproof' ), 'primary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
			<?php if ( null !== $last ) : ?>
				<p class="shopproof-recommended__last">
					<?php
					/* translators: %d: number of features switched on */
					echo esc_html( sprintf( _n( 'You switched on %d feature with one press.', 'You switched on %d features with one press.', count( $last['keys'] ), 'shopproof' ), count( $last['keys'] ) ) );
					?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::UNDO_ACTION ); ?>" />
					<?php wp_nonce_field( self::UNDO_ACTION ); ?>
					<?php submit_button( __( 'Undo', 'shopproof' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'Choices only you can make, such as a longer withdrawal period or your dispute statement, are never switched on for you. Technical help, not legal advice.', 'shopproof' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Styles, added to the Overview styles.
	 *
	 * @return string
	 */
	public static function css() {
		return '.shopproof-recommended{max-width:720px;margin:16px 0;border-left:4px solid #2271b1}'
			. '.shopproof-recommended h2{margin:0 0 4px}'
			. '.shopproof-recommended__list{margin:8px 0 12px 20px;list-style:disc}'
			. '.shopproof-recommended__list li{margin:6px 0}'
			. '.shopproof-recommended__list span{display:block}';
	}

	/**
	 * Whether the shop has at least one published product matching the query.
	 *
	 * @param array<string,mixed> $args wc_get_products() arguments.
	 * @return bool
	 */
	private static function has_products( array $args ) {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return false;
		}
		$ids = wc_get_products(
			array_merge(
				array(
					'status' => 'publish',
					'limit'  => 1,
					'return' => 'ids',
				),
				$args
			)
		);
		return is_array( $ids ) && array() !== $ids;
	}
}
