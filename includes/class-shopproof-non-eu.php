<?php
/**
 * Shops established outside the EU (decision 0041): when the WooCommerce store address is outside
 * the EU and the EEA, the Overview says so and lists the extra EU duties for sellers from abroad
 * (rules with plugin_feature non_eu_setup), with what the shop has already filled in.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setup path for shops established outside the EU.
 */
class Shopproof_Non_EU {

	/**
	 * EU member states plus the EEA countries (Iceland, Liechtenstein, Norway), where EU product
	 * and consumer law applies through the EEA Agreement. A shop there is not treated as from abroad.
	 */
	const EEA = array( 'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'IS', 'LI', 'NO' );

	/**
	 * The rule feature the checklist reads.
	 */
	const FEATURE = 'non_eu_setup';

	/**
	 * Our guide for sellers outside the EU.
	 */
	const GUIDE = 'https://shopproof.app/sell-into-the-eu/';

	/**
	 * Where the shop is established: the WooCommerce store address country, or '' when unknown.
	 *
	 * @return string Two-letter country code or ''.
	 */
	public static function established() {
		$base    = get_option( 'woocommerce_default_country', '' );
		$country = is_string( $base ) ? strtoupper( substr( $base, 0, 2 ) ) : '';
		$country = apply_filters( 'shopproof_non_eu_established', $country );
		return is_string( $country ) && 1 === preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '';
	}

	/**
	 * Whether the shop is established outside the EU and EEA. Unknown counts as no: false alarms
	 * cost more trust than misses, and an EU shop without a store address must not see this.
	 *
	 * @return bool
	 */
	public static function applies() {
		$country = self::established();
		return '' !== $country && 'EU' !== $country && ! in_array( $country, self::EEA, true );
	}

	/**
	 * The country name for a code, from WooCommerce when it is loaded.
	 *
	 * @param string $code Two-letter code.
	 * @return string
	 */
	public static function country_name( $code ) {
		if ( function_exists( 'WC' ) ) {
			$wc = WC();
			if ( $wc->countries instanceof WC_Countries ) {
				$names = $wc->countries->get_countries();
				if ( isset( $names[ $code ] ) && is_string( $names[ $code ] ) ) {
					return html_entity_decode( $names[ $code ], ENT_QUOTES, 'UTF-8' );
				}
			}
		}
		return $code;
	}

	/**
	 * Whether the shop-wide EU responsible person is filled in on the Product safety tab.
	 *
	 * @return bool
	 */
	public static function responsible_person_set() {
		$defaults = Shopproof_Safety::defaults();
		return '' !== trim( $defaults['responsible_name'] ) && '' !== trim( $defaults['responsible_address'] );
	}

	/**
	 * Whether a default delivery time is set under Price and delivery notes.
	 *
	 * @return bool
	 */
	public static function default_delivery_set() {
		$times = Shopproof_Notes::all()['price']['delivery'];
		return isset( $times['default'] ) && '' !== trim( $times['default'] );
	}

	/**
	 * The checklist: one item per visible non_eu_setup rule, in rule order. Each item says what
	 * Shopproof can see. The responsible person and the import charges line with a default
	 * delivery time (decision 0054) can be checked here; the rest need a person, so they say
	 * "Check yourself", never "Done".
	 *
	 * @param array<mixed>|null $file Rules file.
	 * @return list<array{id:string,title:string,text:string,state:string,status:string,source:string,basis:string,url:string,link:string}>
	 */
	public static function items( $file ) {
		$items = array();
		foreach ( Shopproof_Rules::visible( $file ) as $rule ) {
			if ( self::FEATURE !== Shopproof_Rules::text( $rule, 'plugin_feature' ) || 'EU' !== Shopproof_Rules::text( $rule, 'jurisdiction' ) ) {
				continue;
			}
			$id    = Shopproof_Rules::text( $rule, 'id' );
			$state = 'todo';
			$text  = __( 'Check yourself. Shopproof cannot see this from your shop.', 'shopproof' );
			$url   = '';
			$link  = '';
			if ( 'EU-NE-01' === $id ) {
				$url  = Shopproof_Admin::url( 'safety' );
				$link = __( 'Open Product safety', 'shopproof' );
				if ( self::responsible_person_set() ) {
					$state = 'good';
					$text  = __( 'An EU responsible person is entered on the Product safety tab and shown on your product pages. Brands or products with their own responsible person can be set there too.', 'shopproof' );
				} else {
					$state = 'bad';
					$text  = __( 'No EU responsible person entered yet. Enter the name and address on the Product safety tab, and Shopproof shows them on every product page.', 'shopproof' );
				}
			}
			if ( 'EU-NE-04' === $id ) {
				$url   = Shopproof_Admin::url( 'product_pages' ) . '#shopproof-import';
				$link  = __( 'Open Price and delivery notes', 'shopproof' );
				$state = 'bad';
				if ( '' === Shopproof_Import_Line::choice() ) {
					$text = __( 'No import charges line yet. Under Price and delivery notes on the Product pages tab, choose whether import VAT and customs are paid at checkout or may be due on delivery. Shopproof then shows it below the price and in the cart.', 'shopproof' );
				} elseif ( ! self::default_delivery_set() ) {
					$text = __( 'The import charges line is on, but no default delivery time is set. Goods from outside the EU often take longer, so set one under Price and delivery notes.', 'shopproof' );
				} else {
					$state = 'good';
					$text  = __( 'The import charges line and a default delivery time are set. Shoppers in the EU see both below the price and in the cart.', 'shopproof' );
				}
			}
			$items[] = array(
				'id'     => $id,
				'title'  => Shopproof_Rules::text( $rule, 'requirement' ),
				'text'   => Shopproof_Rules::text( $rule, 'shop_must' ),
				'state'  => $state,
				'status' => $text,
				'source' => Shopproof_Rules::text( $rule, 'source_url' ),
				'basis'  => Shopproof_Rules::text( $rule, 'legal_basis' ),
				'url'    => $url,
				'link'   => $link,
			);
		}//end foreach
		return $items;
	}

	/**
	 * The Overview card: shown only for shops established outside the EU.
	 *
	 * @return array{state:string,text:string}|null
	 */
	public static function card() {
		if ( ! self::applies() ) {
			return null;
		}
		$items = self::items( Shopproof_Rules::get() );
		if ( array() === $items ) {
			return array(
				'state' => 'warn',
				'text'  => __( 'Not checked: the rules list on this site has no duties for sellers outside the EU yet. Check for rule updates on the Rules tab.', 'shopproof' ),
			);
		}
		$open = count(
			array_filter(
				$items,
				static function ( $item ) {
					return 'good' !== $item['state'];
				}
			)
		);
		return array(
			'state' => 0 === $open ? 'good' : 'todo',
			/* translators: 1: duties still to check, 2: all duties */
			'text'  => sprintf( __( 'Your store address is outside the EU. Extra duties for sellers from abroad still to check: %1$d of %2$d.', 'shopproof' ), $open, count( $items ) ),
		);
	}

	/**
	 * The checklist section on the Overview tab.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! self::applies() ) {
			return;
		}
		$country = self::established();
		$items   = self::items( Shopproof_Rules::get() );
		$labels  = array(
			'good' => __( 'Done', 'shopproof' ),
			'bad'  => __( 'Needs action', 'shopproof' ),
			'todo' => __( 'Check yourself', 'shopproof' ),
		);
		?>
		<div class="shopproof-card shopproof-non-eu" id="shopproof-non-eu">
			<h2><?php esc_html_e( 'Selling into the EU from abroad', 'shopproof' ); ?></h2>
			<p>
				<?php
				/* translators: %s: country name, for example "United States" */
				echo esc_html( sprintf( __( 'Your store address is in %s, outside the EU. EU consumer rules apply to your sales to EU buyers in the same way as for EU shops, so the withdrawal button and the other features work as usual. On top of that, these duties apply to sellers from outside the EU:', 'shopproof' ), self::country_name( $country ) ) );
				?>
			</p>
			<?php if ( array() === $items ) : ?>
				<p><?php esc_html_e( 'Not checked: the rules list on this site has no duties for sellers outside the EU yet. Check for rule updates on the Rules tab.', 'shopproof' ); ?></p>
			<?php else : ?>
				<ol class="shopproof-non-eu__list">
					<?php foreach ( $items as $item ) : ?>
						<li data-rule="<?php echo esc_attr( $item['id'] ); ?>">
							<strong><?php echo esc_html( $item['title'] ); ?></strong>
							<span class="shopproof-pill"><?php echo esc_html( $labels[ $item['state'] ] ); ?></span>
							<p><?php echo esc_html( $item['text'] ); ?></p>
							<p class="description"><?php echo esc_html( $item['status'] ); ?></p>
							<p class="description">
								<?php
								/* translators: %s: legal basis, for example "Regulation (EU) 2023/988, Art. 16" */
								echo esc_html( sprintf( __( 'Source: %s', 'shopproof' ), $item['basis'] ) );
								?>
								<a href="<?php echo esc_url( $item['source'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Official text', 'shopproof' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'shopproof' ); ?></span></a>
							</p>
							<?php if ( '' !== $item['url'] ) : ?>
								<p><a class="button" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['link'] ); ?></a></p>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
			<p>
				<?php esc_html_e( 'Shopproof cannot act as your EU responsible person, IOSS intermediary or GDPR representative: you appoint them yourself. This is technical help, not legal or tax advice.', 'shopproof' ); ?>
				<a href="<?php echo esc_url( self::GUIDE ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Guide for sellers outside the EU', 'shopproof' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'shopproof' ); ?></span></a>
			</p>
		</div>
		<?php
	}
}
