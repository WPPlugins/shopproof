<?php
/**
 * Storefront pieces: the withdrawal page, and the "withdraw from contract here" link in the
 * footer, the account area and customer emails (Art. 11a Directive 2011/83/EU).
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes, links and the widgets script.
 */
class Shopproof_Storefront {

	const SCRIPT = 'shopproof-widgets';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_script' ) );
		add_shortcode( 'shopproof_withdrawal_form', array( __CLASS__, 'form_shortcode' ) );
		add_shortcode( 'shopproof_withdraw_link', array( __CLASS__, 'link_shortcode' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer_link' ) );
		add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'account_link' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'order_link' ) );
		add_action( 'woocommerce_email_customer_details', array( __CLASS__, 'email_link' ), 30, 4 );
	}

	/**
	 * Register the widgets script; it is only loaded on pages that use it.
	 *
	 * @return void
	 */
	public static function register_script() {
		$src = plugins_url( 'assets/js/shopproof-widgets.js', SHOPPROOF_FILE );
		if ( '' === $src ) {
			return;
		}
		wp_register_script(
			self::SCRIPT,
			$src,
			array(),
			SHOPPROOF_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Load the widgets script on this page.
	 *
	 * @return void
	 */
	public static function enqueue_script() {
		if ( ! wp_script_is( self::SCRIPT, 'registered' ) ) {
			self::register_script();
		}
		wp_enqueue_script( self::SCRIPT );
	}

	/**
	 * The withdrawal form. Without JavaScript, the noscript text tells the customer how to
	 * withdraw by email instead.
	 *
	 * @return string
	 */
	public static function form_shortcode() {
		// A link from the acknowledgement email shows the withdrawal's status instead of the form.
		$status = Shopproof_Status::shortcode_html();
		if ( null !== $status ) {
			return $status;
		}
		self::enqueue_script();
		$settings = Shopproof_Settings::all();
		$email    = Shopproof_Settings::contact_email();
		$fallback = sprintf(
			/* translators: %s: shop email address */
			__( 'To withdraw from your contract, email us at %s with your name, your order number and the items you are returning.', 'shopproof' ),
			$email
		);
		// The privacy notice is linked next to the confirm button when the site has one set.
		$privacy = get_privacy_policy_url();
		$extra   = '' === $privacy ? '' : ' privacy-url="' . esc_url( $privacy ) . '"';
		// With WooCommerce the shop finds the order from the email address or the signed link in
		// the order email, so the order number is optional and the form can fill itself in.
		// The shop can still ask for the order number; the form then marks it required.
		if ( function_exists( 'wc_get_order' ) ) {
			$extra .= $settings['require_order'] ? '' : ' order-optional';
			$extra .= ' prefill-url="' . esc_url( rest_url( Shopproof_Withdrawals::REST_NAMESPACE . Shopproof_Order_Link::PREFILL_ROUTE ) ) . '"';
			// Item picker: lists the order's items with photos once the order is known.
			$extra .= ' items-url="' . esc_url( Shopproof_Items::url() ) . '"';
		}
		// Shop options: a required order date, the extra information field, a longer period.
		$required = $settings['require_date'] ? array( 'orderDate' ) : array();
		if ( 'off' !== $settings['details_field'] ) {
			$extra .= ' details-field';
			if ( 'required' === $settings['details_field'] ) {
				$required[] = 'details';
			}
		}
		if ( array() !== $required ) {
			$extra .= ' required-fields="' . esc_attr( implode( ' ', $required ) ) . '"';
		}
		if ( $settings['withdrawal_days'] > Shopproof_Settings::MIN_DAYS ) {
			$extra .= ' withdrawal-days="' . esc_attr( (string) $settings['withdrawal_days'] ) . '"';
		}
		// The confirm button wording the shop picked, instead of the automatic one.
		if ( Shopproof_Settings::wording_chosen() ) {
			$labels = Shopproof_Settings::labels();
			$extra .= ' confirm-label="' . esc_attr( $labels['confirm_button'] ) . '" label-lang="' . esc_attr( $labels['language'] ) . '"';
		}
		return sprintf(
			'<shopproof-withdrawal-form country="%1$s" lang="%2$s" action="%3$s"%5$s></shopproof-withdrawal-form><noscript><p>%4$s</p></noscript>',
			esc_attr( $settings['country'] ),
			esc_attr( str_replace( '_', '-', get_locale() ) ),
			esc_url( rest_url( Shopproof_Withdrawals::REST_NAMESPACE . Shopproof_Withdrawals::REST_ROUTE ) ),
			esc_html( $fallback ),
			$extra
		);
	}

	/**
	 * The link as HTML, or '' when no withdrawal page is set up. For an order, the link is signed
	 * and opens the form with that order filled in.
	 *
	 * @param WC_Order|null $order Order, if the link is about one.
	 * @return string
	 */
	public static function link_html( $order = null ) {
		$url = $order instanceof WC_Order ? Shopproof_Order_Link::url( $order ) : Shopproof_Settings::withdrawal_url();
		if ( '' === $url ) {
			return '';
		}
		$labels = Shopproof_Settings::labels();
		$site   = strtolower( substr( get_locale(), 0, 2 ) );
		$lang   = $labels['language'] !== $site ? sprintf( ' lang="%s"', esc_attr( $labels['language'] ) ) : '';
		return sprintf( '<a class="shopproof-withdraw-link" href="%1$s"%2$s>%3$s</a>', esc_url( $url ), $lang, esc_html( $labels['withdraw_button'] ) );
	}

	/**
	 * Shortcode for placing the link anywhere, for example in a footer widget.
	 *
	 * @return string
	 */
	public static function link_shortcode() {
		return self::link_html();
	}

	/**
	 * Link at the end of every page, unless the shop placed it elsewhere and turned this off.
	 *
	 * @return void
	 */
	public static function footer_link() {
		$settings = Shopproof_Settings::all();
		if ( ! $settings['footer_link'] || ! Shopproof_Compat::auto_withdrawal_links() ) {
			return;
		}
		if ( 'shop' === $settings['footer_scope'] && ! self::is_shop_page() ) {
			return;
		}
		$link = self::link_html();
		if ( '' !== $link ) {
			echo '<p class="shopproof-footer-link">' . $link . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in link_html().
		}
	}

	/**
	 * Whether this is a shop page: shop, product, category, cart, checkout or account, and the
	 * withdrawal page itself.
	 *
	 * @return bool
	 */
	public static function is_shop_page() {
		$shop = ( function_exists( 'is_woocommerce' ) && is_woocommerce() )
			|| ( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_checkout' ) && is_checkout() )
			|| ( function_exists( 'is_account_page' ) && is_account_page() );
		$page = Shopproof_Settings::all()['withdrawal_page'];
		return $shop || ( $page > 0 && is_page( $page ) );
	}

	/**
	 * Whether the account area shows the link: the shop can turn this off.
	 *
	 * @return bool
	 */
	private static function account_links_on() {
		return Shopproof_Compat::auto_withdrawal_links() && Shopproof_Settings::all()['account_link'];
	}

	/**
	 * Link in the account dashboard and on each order page.
	 *
	 * @return void
	 */
	public static function account_link() {
		if ( ! self::account_links_on() ) {
			return;
		}
		$link = self::link_html();
		if ( '' !== $link ) {
			echo '<p class="shopproof-account-link">' . $link . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in link_html().
		}
	}

	/**
	 * Signed link on the order page in My Account and on the order received page.
	 *
	 * @param mixed $order The order.
	 * @return void
	 */
	public static function order_link( $order = null ) {
		if ( ! self::account_links_on() ) {
			return;
		}
		$link = self::link_html( $order instanceof WC_Order ? $order : null );
		if ( '' !== $link ) {
			echo '<p class="shopproof-account-link">' . $link . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in link_html().
		}
	}

	/**
	 * Link in emails to customers (never in emails to the shop). For an order email the link is
	 * signed, so one tap opens the form with the order filled in.
	 *
	 * @param mixed $order         The order.
	 * @param mixed $sent_to_admin Whether the email goes to the shop.
	 * @param mixed $plain_text    Whether the email is plain text.
	 * @param mixed $email         The email object.
	 * @return void
	 */
	public static function email_link( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		unset( $email );
		if ( $sent_to_admin || ! Shopproof_Compat::auto_withdrawal_links() ) {
			return;
		}
		$url = $order instanceof WC_Order ? Shopproof_Order_Link::url( $order ) : Shopproof_Settings::withdrawal_url();
		if ( '' === $url ) {
			return;
		}
		$label = Shopproof_Settings::labels()['withdraw_button'];
		if ( $plain_text ) {
			echo "\n" . esc_html( $label ) . ': ' . esc_url_raw( $url ) . "\n";
			return;
		}
		echo '<p><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></p>';
	}
}
