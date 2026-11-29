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
		// The footer link goes inside the theme's own footer where we know how: block themes
		// (the footer template part) and Storefront. Other themes get it after their footer.
		add_filter( 'render_block_core/template-part', array( __CLASS__, 'footer_in_template_part' ), 10, 2 );
		add_action( 'storefront_footer', array( __CLASS__, 'footer_in_storefront' ), 25 );
		add_action( 'wp_footer', array( __CLASS__, 'footer_link' ) );
		add_action( 'wp_footer', array( __CLASS__, 'float_button' ), 5 );
		// Shops without a menu of their own list every page in the header. The withdrawal page
		// belongs in the footer, not next to Shop and Cart.
		add_filter( 'wp_page_menu_args', array( __CLASS__, 'exclude_from_page_menus' ) );
		add_filter( 'widget_pages_args', array( __CLASS__, 'exclude_from_page_menus' ) );
		add_filter( 'render_block_core/page-list', array( __CLASS__, 'drop_from_page_list' ) );
		add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'account_link' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'order_link' ) );
		// HTML emails: at the very end, after the shop's own closing words and contact address.
		// Plain text emails have no such hook, so the link follows the customer details there.
		add_action( 'woocommerce_email_footer', array( __CLASS__, 'email_footer_link' ), 5 );
		add_action( 'woocommerce_email_customer_details', array( __CLASS__, 'email_link' ), 30, 4 );
		add_action( 'woocommerce_email_header', array( __CLASS__, 'email_start' ), 1 );
		add_filter( 'woocommerce_mail_content', array( __CLASS__, 'email_fallback' ) );
	}

	/**
	 * Whether the footer link was already printed inside the theme's footer on this page.
	 *
	 * @var bool
	 */
	private static $footer_done = false;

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
		// The withdrawal page: load the heading style in the head, so nothing jumps.
		$page = Shopproof_Settings::all()['withdrawal_page'];
		if ( $page > 0 && is_page( $page ) ) {
			self::titled_assets();
		}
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
		// Shop options: a required order date, the extra information field, the period.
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
		// The period, always: the form states the legal 14 days, or the shop's longer period, so
		// shoppers and AI agents reading the page see it (not only the order emails).
		$extra .= ' withdrawal-days="' . esc_attr( (string) $settings['withdrawal_days'] ) . '"';
		// The confirm button wording the shop picked, instead of the automatic one.
		if ( Shopproof_Settings::wording_chosen() ) {
			$labels = Shopproof_Settings::labels();
			$extra .= ' confirm-label="' . esc_attr( $labels['confirm_button'] ) . '" label-lang="' . esc_attr( $labels['language'] ) . '"';
		}
		// On the withdrawal page itself the page title already says what the form is for, so the
		// form's own heading is hidden until it turns into the "received" heading.
		$wrapper = 'shopproof-withdrawal-wrap';
		if ( $settings['withdrawal_page'] > 0 && is_page( $settings['withdrawal_page'] ) ) {
			$wrapper .= ' shopproof-withdrawal-wrap--titled';
			self::titled_assets();
		}
		// The wrapper is a block, so the theme's content width and margins apply to the form.
		return sprintf(
			'<div class="%6$s"><shopproof-withdrawal-form country="%1$s" lang="%2$s" action="%3$s"%5$s></shopproof-withdrawal-form><noscript><p>%4$s</p></noscript></div>',
			esc_attr( $settings['country'] ),
			esc_attr( str_replace( '_', '-', get_locale() ) ),
			esc_url( rest_url( Shopproof_Withdrawals::REST_NAMESPACE . Shopproof_Withdrawals::REST_ROUTE ) ),
			esc_html( $fallback ),
			$extra,
			esc_attr( $wrapper )
		);
	}

	/**
	 * The style that hides the form's heading under the page title (still read by screen
	 * readers), and the script that shows it again once the withdrawal is received, or right
	 * away when the theme or page builder hides the page title, so the page always has a
	 * visible heading.
	 *
	 * @return void
	 */
	public static function titled_assets() {
		if ( ! wp_style_is( 'shopproof-withdrawal', 'registered' ) ) {
			wp_register_style( 'shopproof-withdrawal', false, array(), SHOPPROOF_VERSION );
			wp_add_inline_style( 'shopproof-withdrawal', '.shopproof-withdrawal-wrap--titled section.shopproof-withdrawal > :first-child{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}' );
			// Before the widgets script, so that script can still load deferred.
			wp_add_inline_script( self::SCRIPT, self::TITLED_SCRIPT, 'before' );
		}
		wp_enqueue_style( 'shopproof-withdrawal' );
	}

	/**
	 * Shows the form's own heading when no page title is visible, and after a withdrawal.
	 */
	const TITLED_SCRIPT = '(function(){function show(w){w.classList.remove("shopproof-withdrawal-wrap--titled");}function check(){var t=false;document.querySelectorAll("h1").forEach(function(h){if(!h.closest(".shopproof-withdrawal-wrap")&&h.offsetWidth>1&&h.offsetHeight>1){t=true;}});if(!t){document.querySelectorAll(".shopproof-withdrawal-wrap--titled").forEach(show);}}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",check);}else{check();}document.addEventListener("shopproof:withdrawn",function(e){var w=e.target.closest&&e.target.closest(".shopproof-withdrawal-wrap--titled");if(w){show(w);}});})();';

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
	 * The footer line, or '' when the shop turned it off, another plugin handles withdrawals,
	 * there is no withdrawal page, or the shop limited it to shop pages and this is not one.
	 *
	 * @return string
	 */
	public static function footer_html() {
		$settings = Shopproof_Settings::all();
		$links    = array();
		if ( $settings['footer_link'] && Shopproof_Compat::auto_withdrawal_links() && ( 'shop' !== $settings['footer_scope'] || self::is_shop_page() ) && ! Shopproof_Blocks::placed( 'withdrawal-link' ) ) {
			$links[] = self::link_html();
		}
		// The cancel button must be easy to reach on every page (Section 312k BGB), so the shop scope does not apply to it.
		$links[] = Shopproof_Cancel::link_html();
		$links   = array_values( array_filter( $links ) );
		return array() === $links ? '' : '<p class="shopproof-footer-link">' . implode( ' <span aria-hidden="true">&middot;</span> ', $links ) . '</p>';
	}

	/**
	 * Block themes: the link goes at the end of the footer template part, lined up with the
	 * footer's own content and in its small text size.
	 *
	 * @param string              $content Rendered template part.
	 * @param array<string,mixed> $block   The block.
	 * @return string
	 */
	public static function footer_in_template_part( $content, $block ) {
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$slug  = isset( $attrs['slug'] ) && is_string( $attrs['slug'] ) ? $attrs['slug'] : '';
		$tag   = isset( $attrs['tagName'] ) && is_string( $attrs['tagName'] ) ? $attrs['tagName'] : '';
		$area  = isset( $attrs['area'] ) && is_string( $attrs['area'] ) ? $attrs['area'] : '';
		if ( self::$footer_done || ! is_string( $content ) || ( 'footer' !== $area && 'footer' !== $tag && 0 !== strpos( $slug, 'footer' ) ) ) {
			return $content;
		}
		$end = strrpos( $content, '</' );
		if ( false === $end ) {
			return $content;
		}
		$html = self::footer_html();
		if ( '' === $html ) {
			return $content;
		}
		self::$footer_done = true;
		$html              = str_replace( '<p class="shopproof-footer-link">', '<p class="shopproof-footer-link alignwide has-small-font-size">', $html );
		$line              = '<div class="wp-block-group has-global-padding is-layout-constrained" style="padding-bottom:var(--wp--preset--spacing--40, 1.5rem)">' . $html . '</div>';
		return substr( $content, 0, $end ) . $line . substr( $content, $end );
	}

	/**
	 * Storefront theme: the link goes in the footer, under the copyright line.
	 *
	 * @return void
	 */
	public static function footer_in_storefront() {
		$html = self::footer_html();
		if ( '' === $html || self::$footer_done ) {
			return;
		}
		self::$footer_done = true;
		echo '<div class="site-info shopproof-footer-site-info">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in link_html().
	}

	/**
	 * Other themes: a centred line after the theme's footer, with room around it, so it reads
	 * as part of the page end and not as a stray link at the window edge.
	 *
	 * @return void
	 */
	public static function footer_link() {
		if ( self::$footer_done ) {
			return;
		}
		$html = self::footer_html();
		if ( '' !== $html ) {
			echo str_replace( '<p class="shopproof-footer-link">', '<p class="shopproof-footer-link" style="text-align:center;font-size:0.875em;margin:0;padding:1em 1.5em;">', $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in link_html().
		}
	}

	/**
	 * The floating withdrawal button (decision 0052), when the owner turned it on. The script
	 * places it in the chosen corner; without JavaScript it stays hidden and the footer link does
	 * the job. Never on the checkout or the withdrawal page, and not while another plugin handles
	 * withdrawals.
	 *
	 * @return void
	 */
	public static function float_button() {
		$settings = Shopproof_Settings::all();
		if ( 'off' === $settings['float_button'] || ! Shopproof_Compat::auto_withdrawal_links() ) {
			return;
		}
		if ( ( function_exists( 'is_checkout' ) && is_checkout() ) || ( $settings['withdrawal_page'] > 0 && is_page( $settings['withdrawal_page'] ) ) ) {
			return;
		}
		$link = self::link_html();
		if ( '' === $link ) {
			return;
		}
		$src = plugins_url( 'assets/js/shopproof-withdraw-float.js', SHOPPROOF_FILE );
		if ( '' !== $src ) {
			wp_enqueue_script(
				'shopproof-withdraw-float',
				$src,
				array(),
				SHOPPROOF_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
		printf(
			'<div class="shopproof-float" data-side="%1$s" data-button-class="button wp-element-button" hidden>%2$s</div>',
			esc_attr( $settings['float_button'] ),
			$link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in link_html().
		);
	}

	/**
	 * Leave the withdrawal page out of the page lists that themes show when the shop has not
	 * made a menu (the header of a new shop). A menu the shop makes itself is never changed.
	 *
	 * @param mixed $args Page menu or Pages widget arguments.
	 * @return mixed
	 */
	public static function exclude_from_page_menus( $args ) {
		$page = self::page_to_hide();
		if ( 0 === $page || ! is_array( $args ) ) {
			return $args;
		}
		$exclude = isset( $args['exclude'] ) ? $args['exclude'] : '';
		if ( is_array( $exclude ) ) {
			$exclude[]       = $page;
			$args['exclude'] = $exclude;
			return $args;
		}
		$exclude         = is_scalar( $exclude ) ? (string) $exclude : '';
		$args['exclude'] = trim( $exclude . ',' . $page, ',' );
		return $args;
	}

	/**
	 * Block themes without a menu show a Page List block in the header: drop the withdrawal
	 * page's item from it. Only a page without sub pages is dropped, with its whole list item.
	 *
	 * @param mixed $content Rendered Page List block.
	 * @return mixed
	 */
	public static function drop_from_page_list( $content ) {
		$page = self::page_to_hide();
		$url  = $page > 0 ? get_permalink( $page ) : false;
		if ( ! is_string( $content ) || ! is_string( $url ) ) {
			return $content;
		}
		$pattern = '#<li\b[^>]*>\s*<a\b[^>]*\bhref="' . preg_quote( esc_url( $url ), '#' ) . '"[^>]*>(?:(?!</a>).)*</a>\s*</li>#s';
		$result  = preg_replace( $pattern, '', $content );
		return is_string( $result ) ? $result : $content;
	}

	/**
	 * The withdrawal page, when the footer link is on, so the page is reachable from every page
	 * without being in the header.
	 *
	 * @return int
	 */
	private static function page_to_hide() {
		$settings = Shopproof_Settings::all();
		if ( ! $settings['footer_link'] || 'all' !== $settings['footer_scope'] || ! Shopproof_Compat::auto_withdrawal_links() ) {
			return 0;
		}
		return $settings['withdrawal_page'];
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
	 * The link for an order email, '' when it does not belong there: emails to the shop, or no
	 * withdrawal page, or another plugin handles withdrawals. For an order the link is signed,
	 * so one tap opens the form with the order filled in.
	 *
	 * @param mixed $order The order.
	 * @return string
	 */
	private static function email_url( $order ) {
		if ( ! Shopproof_Compat::auto_withdrawal_links() ) {
			return '';
		}
		return $order instanceof WC_Order ? Shopproof_Order_Link::url( $order ) : Shopproof_Settings::withdrawal_url();
	}

	/**
	 * The sentence after the email link, in the link's language, as the Shopify app words it
	 * (owner decision, 7 Nov 2026): a short question, then the period. {days} is the shop's
	 * withdrawal period.
	 */
	const EMAIL_SENTENCE = array(
		'en' => array( 'Changed your mind?', 'You can withdraw within {days} days.' ),
		'de' => array( 'Sie haben es sich anders überlegt?', 'Sie können innerhalb von {days} Tagen widerrufen.' ),
		'fr' => array( "Vous avez changé d'avis\u{00A0}?", 'Vous pouvez vous rétracter dans un délai de {days} jours.' ),
		'it' => array( 'Hai cambiato idea?', 'Puoi recedere entro {days} giorni.' ),
		'nl' => array( 'Van gedachten veranderd?', 'U kunt binnen {days} dagen herroepen.' ),
		'es' => array( '¿Ha cambiado de opinión?', 'Puede desistir del contrato en un plazo de {days} días.' ),
		'pl' => array( 'Zmiana zdania?', 'Od umowy można odstąpić w ciągu {days} dni.' ),
		'sv' => array( 'Har du ångrat dig?', 'Du kan ångra köpet inom {days} dagar.' ),
		'da' => array( 'Fortryder du?', 'Du kan fortryde inden for {days} dage.' ),
		'fi' => array( 'Muutitko mielesi?', 'Voit peruuttaa sopimuksen {days} päivän kuluessa.' ),
		'pt' => array( 'Mudou de ideias?', 'Pode retratar-se do contrato no prazo de {days} dias.' ),
		'hu' => array( 'Meggondolta magát?', '{days} napon belül elállhat a szerződéstől.' ),
		'el' => array( 'Αλλάξατε γνώμη;', 'Μπορείτε να υπαναχωρήσετε εντός {days} ημερών.' ),
	);

	/**
	 * The emails where the reminder fits: the order is on its way or has arrived. Refund,
	 * cancelled, failed and note emails keep only the link.
	 */
	const REMINDER_EMAILS = array( 'customer_processing_order', 'customer_on_hold_order', 'customer_completed_order', 'customer_invoice' );

	/**
	 * The question and the period sentence in the language of the withdrawal link, or null for
	 * a language without reviewed wording, a wording the shop wrote itself, an email where it
	 * does not fit, or an order whose items are all excluded from withdrawal (then the shopper
	 * cannot withdraw, so the email must not say so).
	 *
	 * @param mixed $order The order, if the email is about one.
	 * @param mixed $email The email object, if known.
	 * @return array{0:string,1:string}|null
	 */
	public static function email_reminder( $order = null, $email = null ) {
		$settings = Shopproof_Settings::all();
		$language = Shopproof_Settings::labels()['language'];
		if ( 'custom' === $settings['button_wording'] || ! isset( self::EMAIL_SENTENCE[ $language ] ) || ! self::reminder_fits( $order, $email ) ) {
			return null;
		}
		list( $question, $period ) = self::EMAIL_SENTENCE[ $language ];
		return array( $question, str_replace( '{days}', (string) $settings['withdrawal_days'], $period ) );
	}

	/**
	 * Whether the reminder fits this email and order.
	 *
	 * @param mixed $order The order, if the email is about one.
	 * @param mixed $email The email object, if known.
	 * @return bool
	 */
	private static function reminder_fits( $order, $email ) {
		if ( $email instanceof WC_Email ) {
			if ( ! in_array( $email->id, self::REMINDER_EMAILS, true ) ) {
				return false;
			}
		} elseif ( $order instanceof WC_Order && ! in_array( $order->get_status(), array( 'processing', 'on-hold', 'completed' ), true ) ) {
			return false;
		}
		if ( ! $order instanceof WC_Order ) {
			return true;
		}
		$items = 0;
		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			++$items;
			if ( ! Shopproof_Exclusions::is_excluded( $item->get_product() ) ) {
				return true;
			}
		}
		return 0 === $items;
	}

	/**
	 * The order of an HTML customer email whose link is still to come, set at the customer
	 * details and cleared once the link is printed.
	 *
	 * @var array{0:mixed,1:mixed}|null
	 */
	private static $email_pending = null;

	/**
	 * HTML customer order emails: the link at the very end of the message, after the shop's own
	 * closing words and contact address, with a short reminder that links to the same place.
	 *
	 * @param mixed $email The email object.
	 * @return void
	 */
	public static function email_footer_link( $email = null ) {
		if ( ! $email instanceof WC_Email || ! $email->is_customer_email() || ! $email->object instanceof WC_Order || 'plain' === $email->get_email_type() ) {
			return;
		}
		self::$email_pending = null;
		echo self::email_link_html( $email->object, $email ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in email_link_html().
	}

	/**
	 * The HTML of the email link and reminder, '' when there is no link.
	 *
	 * @param mixed $order The order.
	 * @param mixed $email The email object, if known.
	 * @return string
	 */
	public static function email_link_html( $order, $email = null ) {
		$url = self::email_url( $order );
		if ( '' === $url ) {
			return '';
		}
		$labels   = Shopproof_Settings::labels();
		$reminder = self::email_reminder( $order, $email );
		$site     = strtolower( substr( determine_locale(), 0, 2 ) );
		$lang     = $labels['language'] !== $site ? ' lang="' . esc_attr( $labels['language'] ) . '"' : '';
		$html     = '<p class="shopproof-email-link"' . $lang . ' style="margin-top:2em;"><a href="' . esc_url( $url ) . '">' . esc_html( $labels['withdraw_button'] ) . '</a>';
		if ( null !== $reminder ) {
			// One line, for example: Withdraw from contract here. Changed your mind? You can withdraw within 14 days.
			$html .= '. ' . esc_html( $reminder[0] ) . ' <a href="' . esc_url( $url ) . '">' . esc_html( $reminder[1] ) . '</a>';
		}
		return $html . '</p>';
	}

	/**
	 * A new email starts: forget any order left from one that was not sent.
	 *
	 * @return void
	 */
	public static function email_start() {
		self::$email_pending = null;
	}

	/**
	 * Email layouts that never run the footer hook (some email customizer plugins, very old
	 * template overrides) still get the link, at the end of the message.
	 *
	 * @param mixed $message The finished email body.
	 * @return mixed
	 */
	public static function email_fallback( $message ) {
		$pending             = self::$email_pending;
		self::$email_pending = null;
		if ( null === $pending || ! is_string( $message ) || false !== strpos( $message, 'shopproof-email-link' ) || ! $pending[0] instanceof WC_Order ) {
			return $message;
		}
		// Only into the email about that order.
		if ( false === strpos( $message, (string) $pending[0]->get_order_number() ) ) {
			return $message;
		}
		$html = self::email_link_html( $pending[0], $pending[1] );
		if ( '' === $html ) {
			return $message;
		}
		$end = strripos( $message, '</body>' );
		return false === $end ? $message . $html : substr( $message, 0, $end ) . $html . substr( $message, $end );
	}

	/**
	 * Plain text customer emails (never emails to the shop): the link after the customer
	 * details, since plain text emails have no hook further down. HTML emails get it from
	 * email_footer_link().
	 *
	 * @param mixed $order         The order.
	 * @param mixed $sent_to_admin Whether the email goes to the shop.
	 * @param mixed $plain_text    Whether the email is plain text.
	 * @param mixed $email         The email object.
	 * @return void
	 */
	public static function email_link( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		if ( $sent_to_admin ) {
			return;
		}
		if ( ! $plain_text ) {
			// The link comes at the footer; remember the order in case this layout has none.
			self::$email_pending = $order instanceof WC_Order ? array( $order, $email ) : null;
			return;
		}
		$url = self::email_url( $order );
		if ( '' === $url ) {
			return;
		}
		$label    = Shopproof_Settings::labels()['withdraw_button'];
		$reminder = self::email_reminder( $order, $email );
		// Plain text has no links, so the address follows the label and the sentence comes after.
		// No HTML escaping here: plain text emails show entities literally, or strip them.
		echo "\n" . self::plain( $label ) . ': ' . esc_url_raw( $url ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text email, tags stripped in plain().
		if ( null !== $reminder ) {
			echo self::plain( $reminder[0] . ' ' . $reminder[1] ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text email, tags stripped in plain().
		}
	}

	/**
	 * Text for a plain text email: no tags, no HTML entities.
	 *
	 * @param string $text The text.
	 * @return string
	 */
	private static function plain( $text ) {
		return html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	}
}
