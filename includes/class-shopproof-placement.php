<?php
/**
 * Placement check with live preview (decision 0024): the Shopproof admin page shows the shop's own
 * pages in a frame, outlines the withdrawal link and checks that shoppers can see and reach it and
 * that nothing floats over the theme's content. Everything runs in the merchant's browser on the
 * shop's own pages. Nothing leaves the site; only the pass, warn and fail counts are saved, on the
 * shop itself, for the Overview tab.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin placement check.
 */
class Shopproof_Placement {

	const SCRIPT = 'shopproof-placement';
	const STYLE  = 'shopproof-placement';
	const NONCE  = 'shopproof_preview';
	const PARAM  = 'shopproof_preview';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
	}

	/**
	 * True while the shop page is loaded into the admin preview by someone allowed to see it.
	 *
	 * @return bool
	 */
	public static function is_preview() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the value is the nonce, checked here.
		if ( ! isset( $_GET[ self::PARAM ] ) || ! is_string( $_GET[ self::PARAM ] ) ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the value is the nonce, checked here.
		$nonce = sanitize_key( wp_unslash( $_GET[ self::PARAM ] ) );
		return current_user_can( 'manage_woocommerce' ) && false !== wp_verify_nonce( $nonce, self::NONCE );
	}

	/**
	 * Hide the admin toolbar in the preview, so the page looks as shoppers see it.
	 *
	 * @param bool $show Whether WordPress would show the toolbar.
	 * @return bool
	 */
	public static function admin_bar( $show ) {
		return self::is_preview() ? false : (bool) $show;
	}

	/**
	 * Address of a shop page for the preview.
	 *
	 * @param string $url Page address.
	 * @return string
	 */
	public static function preview_url( $url ) {
		return add_query_arg( self::PARAM, wp_create_nonce( self::NONCE ), $url );
	}

	/**
	 * The shop pages the check opens. The withdrawal page itself needs no link to itself.
	 *
	 * @return array<int,array{key:string,label:string,url:string,expectLink:bool}>
	 */
	public static function pages() {
		$pages = array( self::page( 'home', __( 'Home page', 'shopproof' ), home_url( '/' ) ) );
		if ( function_exists( 'wc_get_products' ) ) {
			$products = wc_get_products(
				array(
					'status'     => 'publish',
					'visibility' => 'visible',
					'limit'      => 1,
					'orderby'    => 'date',
					'order'      => 'DESC',
					'return'     => 'ids',
				)
			);
			$first    = is_array( $products ) && isset( $products[0] ) && is_numeric( $products[0] ) ? (int) $products[0] : 0;
			$link     = $first > 0 ? get_permalink( $first ) : false;
			if ( is_string( $link ) && '' !== $link ) {
				$pages[] = self::page( 'product', __( 'Product page', 'shopproof' ), $link );
			}
		}
		if ( function_exists( 'wc_get_page_id' ) ) {
			$wc_pages = array(
				'shop'      => __( 'Shop page', 'shopproof' ),
				'cart'      => __( 'Cart', 'shopproof' ),
				'myaccount' => __( 'My account', 'shopproof' ),
			);
			foreach ( $wc_pages as $key => $label ) {
				$id   = wc_get_page_id( $key );
				$link = $id > 0 && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : false;
				if ( is_string( $link ) && '' !== $link ) {
					$pages[] = self::page( $key, $label, $link );
				}
			}
		}
		$withdrawal = Shopproof_Settings::withdrawal_url();
		if ( '' !== $withdrawal ) {
			$pages[] = self::page( 'withdrawal', __( 'Withdrawal page', 'shopproof' ), $withdrawal, false );
		}
		return $pages;
	}

	/**
	 * One page for the check, with its preview address.
	 *
	 * @param string $key         Page key.
	 * @param string $label       Name shown to the merchant.
	 * @param string $url         Page address.
	 * @param bool   $expect_link Whether the page should show the withdrawal link.
	 * @return array{key:string,label:string,url:string,expectLink:bool}
	 */
	private static function page( $key, $label, $url, $expect_link = true ) {
		return array(
			'key'        => $key,
			'label'      => $label,
			'url'        => self::preview_url( $url ),
			'expectLink' => $expect_link,
		);
	}

	/**
	 * Every reviewed withdrawal button label in the rules file, so other apps' buttons are spotted
	 * whatever language they use.
	 *
	 * @return array<int,string>
	 */
	public static function labels() {
		$labels  = array( Shopproof_Settings::labels()['withdraw_button'], Shopproof_Settings::EU_LABELS['withdraw_button'] );
		$file    = Shopproof_Rules::get();
		$strings = ( is_array( $file ) && isset( $file['strings'] ) && is_array( $file['strings'] ) ) ? $file['strings'] : array();
		foreach ( $strings as $entry ) {
			if ( is_array( $entry ) && isset( $entry['withdraw_button'] ) && is_string( $entry['withdraw_button'] ) && '' !== $entry['withdraw_button'] ) {
				$labels[] = $entry['withdraw_button'];
			}
		}
		return array_values( array_unique( $labels ) );
	}

	/**
	 * Text for the checks, translatable. Keys match PLACEMENT_TEXT in packages/widgets.
	 *
	 * @return array<string,string>
	 */
	public static function text() {
		return array(
			'and'           => __( 'and', 'shopproof' ),
			'area.footer'   => __( 'in the footer', 'shopproof' ),
			'area.header'   => __( 'in the header or menu', 'shopproof' ),
			'area.main'     => __( 'in the page content', 'shopproof' ),
			'area.account'  => __( 'in the account area', 'shopproof' ),
			'area.other'    => __( 'on the page', 'shopproof' ),
			/* translators: {areas}: where the link is, for example "in the footer" */
			'found.pass'    => __( 'Withdrawal link found {areas}.', 'shopproof' ),
			'found.fail'    => __( 'No withdrawal link on this page. Shoppers must find it on every page, for example in the footer.', 'shopproof' ),
			'found.skip'    => __( 'No withdrawal link on this page, which is fine here.', 'shopproof' ),
			'visible.pass'  => __( 'Shoppers see it without opening anything.', 'shopproof' ),
			/* translators: {areas}: where the hidden link is */
			'visible.warn'  => __( 'At this screen width the link is hidden {areas}, for example in a closed menu. Make sure it is also visible somewhere else, such as the footer.', 'shopproof' ),
			'clear.pass'    => __( 'Nothing covers the link.', 'shopproof' ),
			/* translators: {items}: what covers the link */
			'clear.warn'    => __( 'Something covers one of the links: {items}.', 'shopproof' ),
			/* translators: {items}: what covers the link */
			'clear.fail'    => __( 'Something covers the link: {items}. Shoppers cannot reach it.', 'shopproof' ),
			/* translators: {value}: contrast ratio, for example 7.1 */
			'contrast.pass' => __( 'Text contrast {value}:1 (the accessibility standard asks for at least 4.5:1).', 'shopproof' ),
			/* translators: {value}: contrast ratio, for example 2.8 */
			'contrast.warn' => __( 'The link is hard to read: text contrast is only {value}:1, and the accessibility standard (WCAG 2.2 AA) asks for 4.5:1. Choose a darker or lighter link colour in your theme settings.', 'shopproof' ),
			'contrast.skip' => __( 'Contrast not measured: an image or gradient sits behind the text.', 'shopproof' ),
			'floating.pass' => __( 'Nothing floats over your theme\'s content.', 'shopproof' ),
			/* translators: {items}: the floating elements */
			'floating.warn' => __( 'Something floats over your theme\'s content: {items}. This does not come from Shopproof. It comes from your theme or another plugin.', 'shopproof' ),
			'others.pass'   => __( 'No second withdrawal button found.', 'shopproof' ),
			/* translators: {items}: the other withdrawal buttons */
			'others.warn'   => __( 'We found another withdrawal button: {items}. Shoppers should see only one. Turn off the button in the other plugin.', 'shopproof' ),
			/* translators: {areas}: where on the page the link was found */
			'a11y.pass'     => __( 'Link to accessibility information found {areas}.', 'shopproof' ),
			'a11y.info'     => __( 'No link to accessibility information on this page. Most shops need an accessibility statement since 28 June 2025, usually linked in the footer; very small businesses are exempt.', 'shopproof' ),
		);
	}

	/**
	 * Text for the panel itself.
	 *
	 * @return array<string,string>
	 */
	public static function ui() {
		return array(
			'pass'         => __( 'Passed', 'shopproof' ),
			'warn'         => __( 'Check', 'shopproof' ),
			'fail'         => __( 'Problem', 'shopproof' ),
			'skip'         => __( 'Not checked', 'shopproof' ),
			'info'         => __( 'Note', 'shopproof' ),
			'loading'      => __( 'Loading the page...', 'shopproof' ),
			'blocked'      => __( 'We could not show this page in the preview. Your site or a security plugin may block previews, or the page sent you to another site. Open the page in a new tab and check it yourself.', 'shopproof' ),
			'blockedShort' => __( 'Could not open', 'shopproof' ),
			'error'        => __( 'Could not open', 'shopproof' ),
			'checking'     => __( 'Checking...', 'shopproof' ),
			'sweeping'     => __( 'Checking your pages on a computer and a phone...', 'shopproof' ),
			'swept'        => __( 'All pages checked.', 'shopproof' ),
			'page'         => __( 'Page', 'shopproof' ),
			'desktop'      => __( 'Desktop', 'shopproof' ),
			'phone'        => __( 'Phone', 'shopproof' ),
			'missing'      => __( 'No link', 'shopproof' ),
			'notNeeded'    => __( 'Not needed here', 'shopproof' ),
			'frameTitle'   => __( 'Preview of your shop page', 'shopproof' ),
		);
	}

	/**
	 * Load the script and styles on the Withdrawal button tab of the Shopproof page only, so the
	 * check runs only when that tab is open.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( 'woocommerce_page_' . Shopproof_Admin::SLUG !== $hook || 'withdrawal' !== Shopproof_Admin::current_tab() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		wp_register_style( self::STYLE, false, array(), SHOPPROOF_VERSION );
		wp_enqueue_style( self::STYLE );
		wp_add_inline_style( self::STYLE, self::css() );
		wp_enqueue_script( self::SCRIPT, plugins_url( 'assets/js/shopproof-placement.js', SHOPPROOF_FILE ), array(), SHOPPROOF_VERSION, true );
		$withdrawal = Shopproof_Settings::withdrawal_url();
		$path       = '' !== $withdrawal ? (string) wp_parse_url( $withdrawal, PHP_URL_PATH ) : '';
		$config     = array(
			'pages'  => self::pages(),
			'labels' => self::labels(),
			'paths'  => '' !== $path ? array( untrailingslashit( $path ) ) : array(),
			'text'   => self::text(),
			'ui'     => self::ui(),
			'save'   => array(
				'url'    => admin_url( 'admin-ajax.php' ),
				'action' => Shopproof_Overview::PLACEMENT_ACTION,
				'nonce'  => wp_create_nonce( Shopproof_Overview::PLACEMENT_ACTION ),
			),
		);
		wp_add_inline_script( self::SCRIPT, 'window.shopproofPlacement = ' . (string) wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Styles for the panel, scoped to it.
	 *
	 * @return string
	 */
	public static function css() {
		return '.shopproof-placement{max-width:1100px}'
			. '.shopproof-placement__controls{display:flex;flex-wrap:wrap;gap:12px 20px;align-items:center;margin:12px 0}'
			. '.shopproof-placement__controls fieldset{display:flex;gap:12px;align-items:center}'
			. '.shopproof-placement__layout{display:grid;grid-template-columns:minmax(260px,1fr) 2fr;gap:20px;align-items:start}'
			. '@media (max-width:960px){.shopproof-placement__layout{grid-template-columns:1fr}}'
			. '.shopproof-placement__stage{position:relative;overflow:hidden;border:1px solid #c3c4c7;background:#fff;min-height:200px}'
			. '.shopproof-placement__frame{position:absolute;top:0;left:0;background:#fff}'
			. '.shopproof-placement__checks{margin:0}'
			. '.shopproof-placement__check{display:flex;gap:8px;align-items:flex-start;margin:0 0 8px}'
			. '.shopproof-placement__icon{display:inline-flex;flex:none;width:20px;height:20px;border-radius:50%;align-items:center;justify-content:center;font-weight:700;font-size:12px;color:#fff;background:#646970}'
			. '.shopproof-placement .is-pass .shopproof-placement__icon{background:#00a32a}'
			. '.shopproof-placement .is-warn .shopproof-placement__icon{background:#996800}'
			. '.shopproof-placement .is-fail .shopproof-placement__icon{background:#d63638}'
			. '.shopproof-placement .is-info .shopproof-placement__icon{background:#2271b1}'
			. '.shopproof-placement__table{margin-top:16px}'
			. '.shopproof-placement__table td .shopproof-placement__icon{margin-right:6px;vertical-align:middle}';
	}

	/**
	 * The panel on the Shopproof page.
	 *
	 * @return void
	 */
	public static function render() {
		$pages = self::pages();
		?>
		<h2 id="shopproof-placement-heading"><?php esc_html_e( 'Check where the link appears', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'Here you see your shop pages as shoppers see them, on a computer and on a phone. The withdrawal link has a blue frame. Anything that covers your theme\'s content has a red dashed frame. You can click around your shop in the preview, and each page is checked again. The check runs in your browser. Nothing leaves your site; only the number of pages that passed is saved, for the Overview tab.', 'shopproof' ); ?></p>
		<div id="shopproof-placement" class="shopproof-placement" aria-labelledby="shopproof-placement-heading">
			<noscript><p><?php esc_html_e( 'The placement check needs JavaScript.', 'shopproof' ); ?></p></noscript>
			<div class="shopproof-placement__controls">
				<label for="shopproof-placement-page"><?php esc_html_e( 'Page', 'shopproof' ); ?></label>
				<select id="shopproof-placement-page" class="shopproof-placement__page">
					<?php foreach ( $pages as $page ) : ?>
						<option value="<?php echo esc_attr( $page['key'] ); ?>"><?php echo esc_html( $page['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Preview width', 'shopproof' ); ?></legend>
					<label><input type="radio" name="shopproof-placement-width" value="desktop" checked /> <?php esc_html_e( 'Desktop', 'shopproof' ); ?></label>
					<label><input type="radio" name="shopproof-placement-width" value="phone" /> <?php esc_html_e( 'Phone', 'shopproof' ); ?></label>
				</fieldset>
				<button type="button" class="button shopproof-placement__again"><?php esc_html_e( 'Check all pages again', 'shopproof' ); ?></button>
				<a class="shopproof-placement__open" href="<?php echo esc_url( $pages[0]['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open this page in a new tab', 'shopproof' ); ?></a>
			</div>
			<div class="shopproof-placement__layout">
				<div>
					<div class="shopproof-placement__results" aria-live="polite"></div>
					<p class="description shopproof-placement__status" aria-live="polite"></p>
					<div class="shopproof-placement__overview"></div>
				</div>
				<div class="shopproof-placement__stage"></div>
			</div>
			<p class="description"><?php esc_html_e( 'This is technical help, not legal advice. A cookie banner can show as a floating element until you close it in the preview. Then choose the page again to check it once more.', 'shopproof' ); ?></p>
		</div>
		<?php
	}
}
