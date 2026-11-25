<?php
/**
 * Admin screen under the WooCommerce menu.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shopproof admin page.
 */
class Shopproof_Admin {

	const SLUG = 'shopproof';

	/**
	 * The tab shown when none is asked for.
	 */
	const DEFAULT_TAB = 'overview';

	/**
	 * Tabs of the page, in order, with their names.
	 *
	 * @return array<string,string>
	 */
	public static function tabs() {
		return array(
			'overview'      => __( 'Overview', 'shopproof' ),
			'withdrawal'    => __( 'Withdrawal button', 'shopproof' ),
			'returns'       => __( 'Returns', 'shopproof' ),
			'safety'        => __( 'Product safety', 'shopproof' ),
			'product_pages' => __( 'Product pages', 'shopproof' ),
			'checkout'      => __( 'Cart and checkout', 'shopproof' ),
			'registrations' => __( 'Registration numbers', 'shopproof' ),
			'accessibility' => __( 'Accessibility', 'shopproof' ),
			'rules'         => __( 'Rules', 'shopproof' ),
			'assistant'     => __( 'AI assistant', 'shopproof' ),
		);
	}

	/**
	 * The tab asked for in the address, or the default one.
	 *
	 * @return string
	 */
	public static function current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		return array_key_exists( $tab, self::tabs() ) ? $tab : self::DEFAULT_TAB;
	}

	/**
	 * Address of one tab of the Shopproof page.
	 *
	 * @param string               $tab  Tab key.
	 * @param array<string,string> $args More query arguments, such as a notice.
	 * @return string
	 */
	public static function url( $tab = self::DEFAULT_TAB, array $args = array() ) {
		$tab = array_key_exists( $tab, self::tabs() ) ? $tab : self::DEFAULT_TAB;
		return add_query_arg(
			array_merge(
				array(
					'page' => self::SLUG,
					'tab'  => $tab,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Hook into the admin.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SHOPPROOF_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_post_shopproof_refresh', array( __CLASS__, 'handle_refresh' ) );
		add_action( 'admin_post_shopproof_rule_updates', array( __CLASS__, 'handle_rule_updates' ) );
		add_action( 'admin_post_shopproof_settings', array( __CLASS__, 'handle_settings' ) );
		add_action( 'admin_post_shopproof_create_page', array( __CLASS__, 'handle_create_page' ) );
		add_action( 'admin_post_shopproof_safety_defaults', array( __CLASS__, 'handle_safety_defaults' ) );
		add_action( 'admin_post_shopproof_returns', array( __CLASS__, 'handle_returns' ) );
		add_action( 'admin_post_shopproof_returns_test', array( __CLASS__, 'handle_returns_test' ) );
	}

	/**
	 * A "Settings" link on Shopproof's row on the Plugins screen, for users who can open the page.
	 *
	 * @param array<int|string, string> $links Existing links.
	 * @return array<int|string, string>
	 */
	public static function action_links( $links ) {
		if ( ! is_array( $links ) ) {
			$links = array();
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return $links;
		}
		$settings = '<a href="' . esc_url( self::url( 'overview' ) ) . '">' . esc_html__( 'Settings', 'shopproof' ) . '</a>';
		return array_merge( array( 'settings' => $settings ), $links );
	}

	/**
	 * Stop unless the user may manage WooCommerce and the nonce is valid.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private static function check( $action ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Back to a tab of the Shopproof page with a notice.
	 *
	 * @param string $notice Notice key.
	 * @param string $tab    Tab the form was on.
	 * @return void
	 */
	private static function back( $notice, $tab ) {
		wp_safe_redirect( self::url( $tab, array( 'shopproof_notice' => $notice ) ) );
		exit;
	}

	/**
	 * Save the withdrawal settings.
	 *
	 * @return void
	 */
	public static function handle_settings() {
		self::check( 'shopproof_settings' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check().
		$country = isset( $_POST['shopproof_country'] ) && is_string( $_POST['shopproof_country'] ) ? sanitize_key( wp_unslash( $_POST['shopproof_country'] ) ) : '';
		$page    = isset( $_POST['shopproof_withdrawal_page'] ) && is_string( $_POST['shopproof_withdrawal_page'] ) ? absint( wp_unslash( $_POST['shopproof_withdrawal_page'] ) ) : 0;
		$values  = array(
			'country'         => strtoupper( $country ),
			'withdrawal_page' => $page,
			'footer_link'     => ! empty( $_POST['shopproof_footer_link'] ),
		);
		// The choice between Shopproof and another plugin is only on the form when one is active.
		if ( isset( $_POST['shopproof_prefer_withdrawal_shown'] ) ) {
			$values['prefer_withdrawal'] = ! empty( $_POST['shopproof_prefer_withdrawal'] );
		}
		// The choice of form is only on the page while WooCommerce's own withdrawal form is on.
		if ( isset( $_POST['shopproof_withdrawal_form'] ) && is_string( $_POST['shopproof_withdrawal_form'] ) ) {
			$values['withdrawal_form'] = sanitize_key( wp_unslash( $_POST['shopproof_withdrawal_form'] ) );
		}
		// phpcs:enable
		Shopproof_Settings::save( $values );
		self::back( $page > 0 && ! Shopproof_Settings::page_has_form( $page ) ? 'saved_no_form' : 'saved', 'withdrawal' );
	}

	/**
	 * Save the returns tool settings.
	 *
	 * @return void
	 */
	public static function handle_returns() {
		self::check( 'shopproof_returns' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check().
		$values = array(
			'portal_url'  => isset( $_POST['shopproof_portal_url'] ) && is_string( $_POST['shopproof_portal_url'] ) ? sanitize_text_field( wp_unslash( $_POST['shopproof_portal_url'] ) ) : '',
			'webhook_url' => isset( $_POST['shopproof_webhook_url'] ) && is_string( $_POST['shopproof_webhook_url'] ) ? sanitize_text_field( wp_unslash( $_POST['shopproof_webhook_url'] ) ) : '',
			'new_secret'  => ! empty( $_POST['shopproof_new_secret'] ),
		);
		// phpcs:enable
		self::back( Shopproof_Returns::save( $values ) ? 'returns_saved' : 'returns_invalid', 'returns' );
	}

	/**
	 * Send a test withdrawal to the webhook.
	 *
	 * @return void
	 */
	public static function handle_returns_test() {
		self::check( 'shopproof_returns_test' );
		$result = Shopproof_Returns::send_test();
		wp_safe_redirect(
			self::url(
				'returns',
				array(
					'shopproof_notice' => $result['ok'] ? 'returns_test_ok' : 'returns_test_failed',
					'shopproof_code'   => (string) $result['code'],
				)
			)
		);
		exit;
	}

	/**
	 * Save the shop-wide product safety defaults.
	 *
	 * @return void
	 */
	public static function handle_safety_defaults() {
		self::check( 'shopproof_safety_defaults' );
		$values = array();
		foreach ( array_keys( Shopproof_Safety::PARTY_FIELDS ) as $field ) {
			$key = 'shopproof_safety_' . $field;
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked in check(); save_defaults() sanitizes by field type.
			$values[ $field ] = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		}
		Shopproof_Safety::save_defaults( $values );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in check().
		$display = isset( $_POST['shopproof_safety_display'] ) && is_string( $_POST['shopproof_safety_display'] ) ? sanitize_key( wp_unslash( $_POST['shopproof_safety_display'] ) ) : '';
		Shopproof_Safety::save_display( $display );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in check().
		$product_page = array( 'guarantee_notice' => ! empty( $_POST['shopproof_guarantee_notice'] ) );
		// The choice between Shopproof and another plugin is only on the form when one is active.
		if ( isset( $_POST['shopproof_prefer_safety_shown'] ) ) {
			$product_page['prefer_safety'] = ! empty( $_POST['shopproof_prefer_safety'] );
		}
		// phpcs:enable
		Shopproof_Settings::save( $product_page );
		self::back( 'safety_saved', 'safety' );
	}

	/**
	 * Create a published withdrawal page holding the form, and select it.
	 *
	 * @return void
	 */
	public static function handle_create_page() {
		self::check( 'shopproof_create_page' );
		$labels  = Shopproof_Settings::labels();
		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $labels['withdraw_button'],
				'post_content' => Shopproof_Blocks::markup( 'withdrawal-form' ),
			),
			true
		);
		if ( is_wp_error( $page_id ) ) {
			self::back( 'page_failed', 'withdrawal' );
			return;
		}
		Shopproof_Settings::save( array( 'withdrawal_page' => $page_id ) );
		self::back( 'page_created', 'withdrawal' );
	}

	/**
	 * Add the page under WooCommerce.
	 *
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Shopproof', 'shopproof' ),
			__( 'Shopproof', 'shopproof' ),
			'manage_woocommerce',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Names shown for each jurisdiction code.
	 *
	 * @return array<string,string>
	 */
	public static function names() {
		return array(
			'EU' => __( 'EU-wide', 'shopproof' ),
			'AT' => __( 'Austria', 'shopproof' ),
			'DE' => __( 'Germany', 'shopproof' ),
			'FR' => __( 'France', 'shopproof' ),
			'IT' => __( 'Italy', 'shopproof' ),
			'NL' => __( 'Netherlands', 'shopproof' ),
		);
	}

	/**
	 * Manual refresh from the admin page.
	 *
	 * @return void
	 */
	public static function handle_refresh() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( 'shopproof_refresh' );
		$ok = Shopproof_Rules::refresh();
		wp_safe_redirect( self::url( 'rules', array( 'shopproof_refreshed' => $ok ? '1' : '0' ) ) );
		exit;
	}

	/**
	 * Turn automatic daily rule updates on or off.
	 *
	 * @return void
	 */
	public static function handle_rule_updates() {
		self::check( 'shopproof_rule_updates' );
		$enabled = isset( $_POST['shopproof_rule_updates'] ) && 'yes' === $_POST['shopproof_rule_updates']; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in self::check().
		Shopproof_Rules::set_updates( $enabled );
		self::back( $enabled ? 'updates_on' : 'updates_off', 'rules' );
	}

	/**
	 * Render the page: the intro, the tabs and the open tab.
	 *
	 * @param string $tab Tab to show; empty to take it from the address.
	 * @return void
	 */
	public static function render( $tab = '' ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$tab        = is_string( $tab ) && array_key_exists( $tab, self::tabs() ) ? $tab : self::current_tab();
		$disclaimer = Shopproof_Rules::disclaimer( Shopproof_Rules::get() );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$notice = ( isset( $_GET['shopproof_notice'] ) && is_string( $_GET['shopproof_notice'] ) ) ? sanitize_key( wp_unslash( $_GET['shopproof_notice'] ) ) : '';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Shopproof', 'shopproof' ); ?></h1>
			<p><?php esc_html_e( 'Shopproof helps your shop follow EU consumer rules when you sell to other EU countries: the withdrawal button, product safety details, guarantee notices and more.', 'shopproof' ); ?></p>
			<p><em><?php echo esc_html( $disclaimer ); ?></em></p>
			<?php self::render_tabs( $tab ); ?>
			<?php
			switch ( $tab ) {
				case 'overview':
					Shopproof_Overview::render();
					break;
				case 'returns':
					self::render_returns( $notice );
					break;
				case 'safety':
					self::render_safety( $notice );
					break;
				case 'product_pages':
					Shopproof_Notes_Admin::render_product_pages( $notice );
					break;
				case 'checkout':
					Shopproof_Notes_Admin::render_checkout( $notice );
					break;
				case 'registrations':
					Shopproof_Registrations::render_settings( $notice );
					break;
				case 'accessibility':
					Shopproof_Accessibility_Info::render( $notice );
					break;
				case 'rules':
					self::render_rules( $notice );
					break;
				case 'assistant':
					Shopproof_Assistant::render( $notice );
					break;
				default:
					self::render_withdrawal( $notice );
			}//end switch
			?>
		</div>
		<?php
	}

	/**
	 * The row of tabs, as WooCommerce shows its own settings.
	 *
	 * @param string $current Open tab.
	 * @return void
	 */
	private static function render_tabs( $current ) {
		?>
		<nav class="nav-tab-wrapper woo-nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Shopproof sections', 'shopproof' ); ?>">
			<?php foreach ( self::tabs() as $key => $label ) : ?>
				<a href="<?php echo esc_url( self::url( $key ) ); ?>" class="<?php echo esc_attr( 'nav-tab' . ( $key === $current ? ' nav-tab-active' : '' ) ); ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * A closed "Why is this needed?" fold-out for a rule: its law, the date it applies from and a
	 * link to the official text. Nothing is shown for a rule that is missing or held for review.
	 *
	 * @param string $rule_id Rule id, for example EU-WD-01.
	 * @return string HTML.
	 */
	public static function why( $rule_id ) {
		$rule = null;
		foreach ( Shopproof_Rules::visible( Shopproof_Rules::get() ) as $candidate ) {
			if ( isset( $candidate['id'] ) && $rule_id === $candidate['id'] ) {
				$rule = $candidate;
				break;
			}
		}
		if ( null === $rule || ! isset( $rule['legal_basis'], $rule['source_url'], $rule['effective_from'] ) || ! is_string( $rule['legal_basis'] ) || ! is_string( $rule['source_url'] ) || ! is_string( $rule['effective_from'] ) || 0 !== strpos( $rule['source_url'], 'https://' ) ) {
			return '';
		}
		$date   = strtotime( $rule['effective_from'] );
		$format = get_option( 'date_format' );
		$when   = false === $date ? $rule['effective_from'] : (string) wp_date( is_string( $format ) && '' !== $format ? $format : 'j F Y', $date );
		$html   = '<details class="shopproof-why"><summary>' . esc_html__( 'Why is this needed?', 'shopproof' ) . '</summary><p>';
		/* translators: 1: name of the law, for example "Regulation (EU) 2023/988, Art. 19", 2: date */
		$html .= esc_html( sprintf( __( 'The law: %1$s. It applies from %2$s.', 'shopproof' ), $rule['legal_basis'], $when ) );
		$html .= ' <a href="' . esc_url( $rule['source_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Read the official text', 'shopproof' ) . '</a>';
		$html .= '</p><p>' . esc_html__( 'Shopproof gives technical help. It is not legal advice.', 'shopproof' ) . '</p></details>';
		return $html;
	}

	/**
	 * WooCommerce's own withdrawal form is on: what Shopproof adds to it, and which form customers
	 * use. Its own small form, so the choice saves on its own.
	 *
	 * @return void
	 */
	private static function render_core_withdrawal() {
		$settings = Shopproof_Settings::all();
		$features = admin_url( 'admin.php?page=wc-settings&tab=advanced&section=features' );
		$emails   = admin_url( 'admin.php?page=wc-settings&tab=email' );
		?>
		<div class="shopproof-core-withdrawal" style="border:1px solid #c3c4c7;background:#fff;padding:4px 16px;margin:16px 0;max-width:900px">
			<h3><?php esc_html_e( 'WooCommerce\'s own withdrawal form is on', 'shopproof' ); ?></h3>
			<p><?php esc_html_e( 'Shopproof works alongside it, so customers never see two forms. With WooCommerce\'s form, Shopproof:', 'shopproof' ); ?></p>
			<ul style="list-style:disc;padding-left:20px">
				<li><?php esc_html_e( 'links to it from every page, the account area and the order emails, with the national button wording (WooCommerce does not link it anywhere)', 'shopproof' ); ?></li>
				<li><?php esc_html_e( 'records every request under WooCommerce > Withdrawals, matched to its order, also when the customer left out the order number', 'shopproof' ); ?></li>
				<li><?php esc_html_e( 'runs the deadline clock from delivery with your own withdrawal period, and the 14-day refund clock', 'shopproof' ); ?></li>
				<li><?php esc_html_e( 'adds a status page link to WooCommerce\'s acknowledgement email, and sends the return arrived and refund sent emails', 'shopproof' ); ?></li>
				<li><?php esc_html_e( 'fills in WooCommerce\'s form from the link in the order email, and lists the order\'s items with photos when the customer withdraws from some items only', 'shopproof' ); ?></li>
				<li><?php esc_html_e( 'keeps each request in the proof log, and lets a customer who withdrew from some items withdraw from the others later', 'shopproof' ); ?></li>
			</ul>
			<?php if ( Shopproof_Core_Withdrawal::receipt_off() ) : ?>
				<div class="notice notice-error inline"><p>
					<?php
					printf(
						/* translators: %s: link to the WooCommerce email settings */
						esc_html__( 'WooCommerce\'s email "Order withdrawal request received" to customers is turned off, so customers get no confirmation of their withdrawal. Turn it on in %s.', 'shopproof' ),
						'<a href="' . esc_url( $emails ) . '">' . esc_html__( 'WooCommerce > Settings > Emails', 'shopproof' ) . '</a>'
					);
					?>
				</p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="shopproof_settings" />
				<input type="hidden" name="shopproof_country" value="<?php echo esc_attr( strtolower( $settings['country'] ) ); ?>" />
				<input type="hidden" name="shopproof_withdrawal_page" value="<?php echo esc_attr( (string) $settings['withdrawal_page'] ); ?>" />
				<?php if ( $settings['footer_link'] ) : ?>
					<input type="hidden" name="shopproof_footer_link" value="1" />
				<?php endif; ?>
				<?php wp_nonce_field( 'shopproof_settings' ); ?>
				<fieldset>
					<legend><strong><?php esc_html_e( 'Form customers use', 'shopproof' ); ?></strong></legend>
					<p><label><input type="radio" name="shopproof_withdrawal_form" value="woocommerce" <?php checked( $settings['withdrawal_form'], 'woocommerce' ); ?> /> <?php esc_html_e( 'WooCommerce\'s form, with everything above from Shopproof', 'shopproof' ); ?></label></p>
					<p><label><input type="radio" name="shopproof_withdrawal_form" value="shopproof" <?php checked( $settings['withdrawal_form'], 'shopproof' ); ?> /> <?php esc_html_e( 'Shopproof\'s form (shows your withdrawal period and your chosen button wording, no account page needed). Requests sent to WooCommerce\'s page are still recorded.', 'shopproof' ); ?></label></p>
				</fieldset>
				<?php submit_button( __( 'Save', 'shopproof' ), 'secondary', 'submit', false ); ?>
			</form>
			<p><a href="<?php echo esc_url( $features ); ?>"><?php esc_html_e( 'WooCommerce feature settings', 'shopproof' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * The Withdrawal button tab, with the link check.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	private static function render_withdrawal( $notice ) {
		$names    = self::names();
		$settings = Shopproof_Settings::all();
		$labels   = Shopproof_Settings::labels();
		$page_url = Shopproof_Settings::withdrawal_url();

		$other_withdrawal = Shopproof_Compat::withdrawal_providers();
		?>
		<h2><?php esc_html_e( 'Withdrawal button', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'Since 19 June 2026 (in Austria for contracts from 1 October 2026), customers must be able to withdraw from a purchase online with a clearly named button. They must also get a confirmation with the date and time. Shopproof adds the button, the form and the emails.', 'shopproof' ); ?></p>
		<?php echo self::why( 'EU-WD-01' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?>
		<?php if ( 'saved' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Settings saved.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'saved_no_form' === $notice ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'Settings saved. But the page you chose has no withdrawal form, so customers cannot withdraw there. Create a new withdrawal page below, or add [shopproof_withdrawal_form] to that page.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'page_created' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Withdrawal page created and published.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'page_failed' === $notice ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'The withdrawal page could not be created.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<?php if ( Shopproof_Core_Withdrawal::available() ) : ?>
			<?php self::render_core_withdrawal(); ?>
		<?php endif; ?>
		<?php if ( Shopproof_Core_Withdrawal::in_use() ) : ?>
			<?php if ( '' === $page_url ) : ?>
				<div class="notice notice-error inline"><p><?php esc_html_e( 'WooCommerce\'s withdrawal page needs the My account page. Set it under WooCommerce > Settings > Advanced > Page setup.', 'shopproof' ); ?></p></div>
			<?php else : ?>
				<p>
					<?php
					/* translators: %s: link to WooCommerce's withdrawal page */
					printf( esc_html__( 'Withdrawal page: %s', 'shopproof' ), '<strong>' . esc_html__( 'WooCommerce\'s withdrawal form', 'shopproof' ) . '</strong>' );
					echo ' <a href="' . esc_url( $page_url ) . '">' . esc_html__( 'View', 'shopproof' ) . '</a>';
					?>
				</p>
			<?php endif; ?>
		<?php elseif ( '' === $page_url ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'You have no withdrawal page yet. Click the button below and Shopproof creates and publishes it for you.', 'shopproof' ); ?></p></div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="shopproof_create_page" />
				<?php wp_nonce_field( 'shopproof_create_page' ); ?>
				<?php submit_button( __( 'Create the withdrawal page', 'shopproof' ), 'primary', 'submit', false ); ?>
			</form>
		<?php else : ?>
			<p>
				<?php
				$page_id   = (int) $settings['withdrawal_page'];
				$page_name = get_the_title( $page_id );
				$edit_url  = get_edit_post_link( $page_id, 'raw' );
				/* translators: %s: name of the withdrawal page */
				printf( esc_html__( 'Withdrawal page: %s', 'shopproof' ), '<strong>' . esc_html( '' !== $page_name ? $page_name : __( '(no title)', 'shopproof' ) ) . '</strong>' );
				echo ' <a href="' . esc_url( $page_url ) . '">' . esc_html__( 'View', 'shopproof' ) . '</a>';
				if ( is_string( $edit_url ) && '' !== $edit_url ) {
					echo ' | <a href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Edit', 'shopproof' ) . '</a>';
				}
				?>
			</p>
			<?php if ( ! Shopproof_Settings::page_has_form( (int) $settings['withdrawal_page'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php esc_html_e( 'Your withdrawal page has no withdrawal form, so customers cannot withdraw there. Create a new withdrawal page with the button below, or add [shopproof_withdrawal_form] to the page.', 'shopproof' ); ?></p></div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="shopproof_create_page" />
					<?php wp_nonce_field( 'shopproof_create_page' ); ?>
					<?php submit_button( __( 'Create the withdrawal page', 'shopproof' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shopproof_settings" />
			<?php wp_nonce_field( 'shopproof_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="shopproof-country"><?php esc_html_e( 'Button wording for', 'shopproof' ); ?></label></th>
					<td>
						<select id="shopproof-country" name="shopproof_country">
							<?php foreach ( $names as $code => $label ) : ?>
								<option value="<?php echo esc_attr( strtolower( $code ) ); ?>" <?php selected( $settings['country'], $code ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php
							/* translators: 1: withdraw button label, 2: confirm button label */
							echo esc_html( sprintf( __( 'Buttons read "%1$s" and "%2$s".', 'shopproof' ), $labels['withdraw_button'], $labels['confirm_button'] ) );
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-withdrawal-page"><?php esc_html_e( 'Withdrawal page', 'shopproof' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_pages(
							array(
								'name'              => 'shopproof_withdrawal_page',
								'id'                => 'shopproof-withdrawal-page',
								'selected'          => (int) $settings['withdrawal_page'],
								'show_option_none'  => esc_html__( 'None', 'shopproof' ),
								'option_none_value' => '0',
							)
						);
						?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Footer link', 'shopproof' ); ?></th>
					<td>
						<label><input type="checkbox" name="shopproof_footer_link" value="1" <?php checked( $settings['footer_link'] ); ?> /> <?php esc_html_e( 'Show the withdrawal link at the bottom of every page', 'shopproof' ); ?></label>
						<p class="description"><?php esc_html_e( 'Leave this on. Turn it off only if you add the link yourself with [shopproof_withdraw_link]. Customer emails always have the link too.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<?php if ( array() !== $other_withdrawal ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Other withdrawal button', 'shopproof' ); ?></th>
					<td>
						<input type="hidden" name="shopproof_prefer_withdrawal_shown" value="1" />
						<label><input type="checkbox" name="shopproof_prefer_withdrawal" value="1" <?php checked( $settings['prefer_withdrawal'] ); ?> /> <?php esc_html_e( 'Use the Shopproof withdrawal button instead', 'shopproof' ); ?></label>
						<p class="description">
							<?php
							/* translators: %s: plugin names, for example "Germanized" */
							echo esc_html( sprintf( __( '%s also adds a withdrawal button. Customers should see only one. While this box is not ticked, Shopproof adds no links of its own (its shortcodes still work). If you tick it, turn off the button in the other plugin\'s settings.', 'shopproof' ), implode( ', ', $other_withdrawal ) ) );
							?>
						</p>
					</td>
				</tr>
				<?php endif; ?>
			</table>
			<?php submit_button( __( 'Save settings', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<p><?php esc_html_e( 'You find the withdrawals customers send under WooCommerce > Withdrawals.', 'shopproof' ); ?></p>

		<?php Shopproof_Withdrawal_Options::render( $notice ); ?>
		<?php Shopproof_Cancel::render_settings( $notice ); ?>

		<?php Shopproof_Placement::render(); ?>
		<?php
	}

	/**
	 * The Returns tab.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	private static function render_returns( $notice ) {
		$returns = Shopproof_Returns::settings();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$code = isset( $_GET['shopproof_code'] ) && is_string( $_GET['shopproof_code'] ) ? absint( wp_unslash( $_GET['shopproof_code'] ) ) : 0;
		?>
		<h2 id="shopproof-returns"><?php esc_html_e( 'Returns', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'Do you use a returns tool, such as Sendcloud, Returnless, 8returns, AfterShip or ReturnGO? Then Shopproof can pass each withdrawal on to it. Both settings are optional.', 'shopproof' ); ?></p>
		<?php if ( 'returns_saved' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Returns settings saved.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'returns_invalid' === $notice ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'Please enter full addresses that start with https://.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'returns_test_ok' === $notice ) : ?>
			<div class="notice notice-success inline"><p>
				<?php
				/* translators: %d: HTTP status code */
				echo esc_html( sprintf( __( 'Test withdrawal sent. Your returns tool answered with status %d.', 'shopproof' ), $code ) );
				?>
			</p></div>
		<?php elseif ( 'returns_test_failed' === $notice ) : ?>
			<div class="notice notice-error inline"><p>
				<?php
				echo esc_html(
					$code > 0
						/* translators: %d: HTTP status code */
						? sprintf( __( 'The test withdrawal was not accepted. Your returns tool answered with status %d.', 'shopproof' ), $code )
						: __( 'The test withdrawal could not be sent. Check the address in "Send withdrawals automatically".', 'shopproof' )
				);
				?>
			</p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shopproof_returns" />
			<?php wp_nonce_field( 'shopproof_returns' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="shopproof-portal-url"><?php esc_html_e( 'Returns portal', 'shopproof' ); ?></label></th>
					<td>
						<input type="url" class="regular-text" id="shopproof-portal-url" name="shopproof_portal_url" value="<?php echo esc_attr( $returns['portal_url'] ); ?>" placeholder="https://" aria-describedby="shopproof-portal-url-help" />
						<p class="description" id="shopproof-portal-url-help"><?php esc_html_e( 'The web page where customers start a return in your returns tool. The email that confirms a withdrawal then sends customers there. Nothing is sent to the returns tool.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="shopproof-webhook-url"><?php esc_html_e( 'Send withdrawals automatically', 'shopproof' ); ?></label></th>
					<td>
						<input type="url" class="regular-text" id="shopproof-webhook-url" name="shopproof_webhook_url" value="<?php echo esc_attr( $returns['webhook_url'] ); ?>" placeholder="https://" aria-describedby="shopproof-webhook-url-help" />
						<p class="description" id="shopproof-webhook-url-help"><?php esc_html_e( 'Paste the address your returns tool gives you for this. It may be called "webhook URL". You can also use one from Zapier, Make or n8n. For each withdrawal, your shop sends the customer\'s name and email, the order number, the items and the time to this address. The data goes from your shop straight to the tool, not through Shopproof. Name the tool in your privacy policy.', 'shopproof' ); ?></p>
					</td>
				</tr>
				<?php if ( '' !== $returns['webhook_secret'] ) : ?>
				<tr>
					<th scope="row"><label for="shopproof-webhook-secret"><?php esc_html_e( 'Security key (advanced)', 'shopproof' ); ?></label></th>
					<td>
						<input type="text" class="regular-text code" id="shopproof-webhook-secret" value="<?php echo esc_attr( $returns['webhook_secret'] ); ?>" readonly aria-describedby="shopproof-webhook-secret-help" />
						<p class="description" id="shopproof-webhook-secret-help"><?php esc_html_e( 'Only needed if your returns tool asks for it. It lets the tool check that a withdrawal really came from your shop. For developers: each request carries an X-Shopproof-Signature header: t=<time>,v1=<HMAC-SHA256 of "<time>.<body>" with this secret>.', 'shopproof' ); ?></p>
						<label><input type="checkbox" name="shopproof_new_secret" value="1" /> <?php esc_html_e( 'Make a new key (the old one stops working)', 'shopproof' ); ?></label>
					</td>
				</tr>
				<?php endif; ?>
			</table>
			<?php submit_button( __( 'Save returns settings', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php if ( '' !== $returns['webhook_url'] ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:1em">
				<input type="hidden" name="action" value="shopproof_returns_test" />
				<?php wp_nonce_field( 'shopproof_returns_test' ); ?>
				<?php submit_button( __( 'Send a test withdrawal', 'shopproof' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>

		<?php
	}

	/**
	 * The Product safety tab: the block on product pages, shop-wide defaults and the guarantee notice.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	private static function render_safety( $notice ) {
		$settings     = Shopproof_Settings::all();
		$other_safety = Shopproof_Compat::safety_providers();
		?>
		<h2 id="shopproof-safety"><?php esc_html_e( 'Product safety', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'EU law (the General Product Safety Regulation, GPSR) says every product page must show who made the product. If the maker is outside the EU, the page must also show a contact person in the EU. The law calls this the "responsible person". Enter these details once here, or once per brand. To change them for one product, or to add warnings and hazard labels, open the product and go to its "Product safety" tab. Products without these details show nothing.', 'shopproof' ); ?></p>
		<?php echo self::why( 'EU-PS-01' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?>
		<?php if ( 'safety_saved' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Product safety settings saved.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<?php
		$safety_defaults = Shopproof_Safety::defaults();
		// Only into an empty default, so the shop's details never mix with another maker's.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only: fills fields the shop still has to save.
		$prefill = isset( $_GET['shopproof_prefill'] ) && 'shop' === $_GET['shopproof_prefill'] && '' === $safety_defaults['manufacturer_name'];
		if ( $prefill ) {
			foreach ( Shopproof_Safety_Brands::shop_details() as $field => $value ) {
				if ( '' === $safety_defaults[ $field ] ) {
					$safety_defaults[ $field ] = $value;
				}
			}
			?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Your shop\'s details are filled in as the manufacturer below. Check them, then save. Nothing is saved yet.', 'shopproof' ); ?></p></div>
			<?php
		} elseif ( '' === $safety_defaults['manufacturer_name'] ) {
			// On an empty form the quickest start comes first (as in the Shopify app, timed setup test 7 Nov 2026).
			?>
			<div class="card" style="max-width:48em">
				<h3><?php esc_html_e( 'Quick start', 'shopproof' ); ?></h3>
				<p><?php esc_html_e( 'Do you make your own products? Shopproof can fill in your shop\'s name, address, email and website as the manufacturer. Check them, then save.', 'shopproof' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( self::url( 'safety', array( 'shopproof_prefill' => 'shop' ) ) . '#shopproof-safety-defaults' ); ?>"><?php esc_html_e( 'Use my shop\'s details', 'shopproof' ); ?></a></p>
			</div>
			<?php
		}//end if
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shopproof_safety_defaults" />
			<?php wp_nonce_field( 'shopproof_safety_defaults' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'On product pages', 'shopproof' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'On product pages', 'shopproof' ); ?></legend>
							<label><input type="radio" name="shopproof_safety_display" value="compact" <?php checked( 'compact', Shopproof_Safety::display() ); ?> /> <?php esc_html_e( 'One short line near the Add to cart button. Shoppers click it to see the details. (Recommended)', 'shopproof' ); ?></label><br />
							<label><input type="radio" name="shopproof_safety_display" value="tab" <?php checked( 'tab', Shopproof_Safety::display() ); ?> /> <?php esc_html_e( 'A "Product safety" tab next to the description', 'shopproof' ); ?></label>
							<p class="description"><?php esc_html_e( 'Hazard symbols and statements are always shown in full. Advanced: to place the block yourself, use the shortcode [shopproof_product_safety layout="compact"].', 'shopproof' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<?php if ( array() !== $other_safety ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Other product safety details', 'shopproof' ); ?></th>
					<td>
						<input type="hidden" name="shopproof_prefer_safety_shown" value="1" />
						<label><input type="checkbox" name="shopproof_prefer_safety" value="1" <?php checked( $settings['prefer_safety'] ); ?> /> <?php esc_html_e( 'Show the Shopproof product safety block as well', 'shopproof' ); ?></label>
						<p class="description">
							<?php
							/* translators: %s: plugin names, for example "Germanized" */
							echo esc_html( sprintf( __( '%s can also show manufacturer and safety details. To avoid showing them twice, Shopproof hides its own block while this box is not ticked. The shortcode [shopproof_product_safety] still works.', 'shopproof' ), implode( ', ', $other_safety ) ) );
							?>
						</p>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Legal guarantee notice', 'shopproof' ); ?></th>
					<td>
						<label><input type="checkbox" name="shopproof_guarantee_notice" value="1" <?php checked( $settings['guarantee_notice'] ); ?> /> <?php esc_html_e( 'Show the EU legal guarantee notice on product pages', 'shopproof' ); ?></label>
						<p class="description"><?php esc_html_e( 'From 27 September 2026, shops that sell goods to EU consumers must show this official notice about the legal guarantee (Regulation (EU) 2025/1960). Shopproof shows it unchanged, in the language of the page if possible, otherwise in your shop country\'s language. Advanced: to place it somewhere else, use the shortcode [shopproof_guarantee_notice].', 'shopproof' ); ?></p>
						<?php echo self::why( 'EU-GU-01' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts. ?>
					</td>
				</tr>
				<tr id="shopproof-safety-defaults">
					<th scope="row" colspan="2" style="padding-bottom:0"><?php esc_html_e( 'Details for the whole shop', 'shopproof' ); ?></th>
				</tr>
				<?php
				$safety_labels = Shopproof_Safety::labels();
				foreach ( Shopproof_Safety::PARTY_FIELDS as $field => $type ) :
					$field_id = 'shopproof-safety-' . str_replace( '_', '-', $field );
					?>
					<tr>
						<th scope="row"><label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $safety_labels[ $field ] ); ?></label></th>
						<td>
							<?php if ( 'textarea' === $type ) : ?>
								<textarea id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( 'shopproof_safety_' . $field ); ?>" rows="3" class="large-text"><?php echo esc_textarea( $safety_defaults[ $field ] ); ?></textarea>
							<?php else : ?>
								<input type="<?php echo esc_attr( 'text' === $type ? 'text' : $type ); ?>" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( 'shopproof_safety_' . $field ); ?>" value="<?php echo esc_attr( $safety_defaults[ $field ] ); ?>" class="regular-text" />
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button( __( 'Save product safety settings', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<?php self::render_safety_brands(); ?>
		<?php Shopproof_Marketplace_Admin::render(); ?>

		<?php
	}

	/**
	 * Safety details per brand: the shop's brands, which have details, and links to add them.
	 *
	 * @return void
	 */
	private static function render_safety_brands() {
		?>
		<h2 id="shopproof-safety-brands"><?php esc_html_e( 'Details per brand', 'shopproof' ); ?></h2>
		<?php
		if ( array() === Shopproof_Safety_Brands::taxonomies() ) {
			echo '<p>' . esc_html__( 'Selling products from several makers? Update to WooCommerce 9.6 or later, which has Brands (Products, Brands). Give each product its brand, and you can enter the manufacturer and the EU responsible person once per brand.', 'shopproof' ) . '</p>';
			return;
		}
		$brands = Shopproof_Safety_Brands::overview();
		echo '<p>' . esc_html__( 'Selling products from several makers? Enter the manufacturer and the EU responsible person once per brand, on the brand\'s own page (Products, Brands). Products of that brand then show these details, unless a product has its own. Products without a brand use the details for the whole shop above.', 'shopproof' ) . '</p>';
		if ( array() !== Shopproof_Safety_Brands::attribute_taxonomies() ) {
			echo '<p>' . esc_html__( 'Brands kept as a product attribute (such as Brand, Marke or Hersteller, under Products, Attributes) are listed too.', 'shopproof' ) . '</p>';
		}
		if ( array() === $brands ) {
			echo '<p>' . esc_html__( 'Your shop has no brands yet.', 'shopproof' ) . '</p>';
			return;
		}
		$missing = 0;
		foreach ( $brands as $brand ) {
			$missing += $brand['set'] ? 0 : 1;
		}
		if ( $missing > 0 ) {
			/* translators: %d: number of brands */
			echo '<p>' . esc_html( sprintf( _n( '%d brand has no details yet. "Add details" opens the brand with its name already filled in as the manufacturer, so you only add the address and contact.', '%d brands have no details yet. "Add details" opens each brand with its name already filled in as the manufacturer, so you only add the address and contact.', $missing, 'shopproof' ), $missing ) ) . '</p>';
		}
		?>
		<table class="widefat striped" style="max-width:48em">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Brand', 'shopproof' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Products', 'shopproof' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Safety details', 'shopproof' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $brands as $brand ) : ?>
				<tr>
					<td><?php echo esc_html( $brand['name'] ); ?></td>
					<td><?php echo esc_html( number_format_i18n( $brand['count'] ) ); ?></td>
					<td>
						<?php
						$state = $brand['set'] ? __( 'Set', 'shopproof' ) : __( 'None yet', 'shopproof' );
						$label = $brand['set'] ? __( 'Edit', 'shopproof' ) : __( 'Add details', 'shopproof' );
						/* translators: %s: brand name */
						$aria = sprintf( $brand['set'] ? __( 'Edit the safety details of %s', 'shopproof' ) : __( 'Add the safety details of %s', 'shopproof' ), $brand['name'] );
						echo esc_html( $state );
						if ( '' !== $brand['url'] ) {
							echo ' &middot; <a href="' . esc_url( $brand['url'] ) . '" aria-label="' . esc_attr( $aria ) . '">' . esc_html( $label ) . '</a>';
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( count( $brands ) >= Shopproof_Safety_Brands::LIST_MAX ) : ?>
			<p class="description">
				<?php
				/* translators: %d: number of brands shown */
				echo esc_html( sprintf( __( 'The first %d brands are shown. Find the others under Products, Brands.', 'shopproof' ), Shopproof_Safety_Brands::LIST_MAX ) );
				?>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * The Rules tab: what is tracked and rule updates.
	 *
	 * @param string $notice Notice key from the redirect.
	 * @return void
	 */
	private static function render_rules( $notice ) {
		$file    = Shopproof_Rules::get();
		$names   = self::names();
		$version = Shopproof_Rules::text( $file, 'version' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$refreshed = ( isset( $_GET['shopproof_refreshed'] ) && is_string( $_GET['shopproof_refreshed'] ) ) ? sanitize_key( wp_unslash( $_GET['shopproof_refreshed'] ) ) : '';
		?>
		<h2><?php esc_html_e( 'Rules we track', 'shopproof' ); ?></h2>
		<?php if ( '1' === $refreshed ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Rules updated.', 'shopproof' ); ?></p></div>
		<?php elseif ( '0' === $refreshed ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'The rules could not be downloaded. The copy you already have is still in use.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<?php if ( 'updates_on' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Automatic rule updates are on.', 'shopproof' ); ?></p></div>
		<?php elseif ( 'updates_off' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Automatic rule updates are off.', 'shopproof' ); ?></p></div>
		<?php endif; ?>
		<?php if ( null === $file ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'The rules list could not be loaded. Use the button below to download it.', 'shopproof' ); ?></p></div>
		<?php else : ?>
			<table class="widefat striped" style="max-width:32em">
				<thead><tr><th scope="col"><?php esc_html_e( 'Region', 'shopproof' ); ?></th><th scope="col"><?php esc_html_e( 'Rules', 'shopproof' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( Shopproof_Rules::summarize( $file ) as $code => $count ) : ?>
					<tr><td><?php echo esc_html( isset( $names[ $code ] ) ? $names[ $code ] : $code ); ?></td><td><?php echo esc_html( number_format_i18n( $count ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( '' !== $version ) : ?>
				<p class="description">
					<?php
					/* translators: %s: rules version number */
					echo esc_html( sprintf( __( 'Rules version %s', 'shopproof' ), $version ) );
					?>
				</p>
			<?php endif; ?>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Rule updates', 'shopproof' ); ?></h3>
		<p><?php esc_html_e( 'Shopproof comes with a copy of the rules list and works without contacting any server. Rules change over time, so you can download a newer list from shopproof.app. The download sends no shop, customer or order data.', 'shopproof' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shopproof_rule_updates" />
			<?php wp_nonce_field( 'shopproof_rule_updates' ); ?>
			<label>
				<input type="checkbox" name="shopproof_rule_updates" value="yes" <?php checked( Shopproof_Rules::updates_enabled() ); ?> />
				<?php esc_html_e( 'Check for rule updates automatically once a day', 'shopproof' ); ?>
			</label>
			<?php submit_button( __( 'Save update setting', 'shopproof' ), 'secondary', 'submit', false ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="shopproof_refresh" />
			<?php wp_nonce_field( 'shopproof_refresh' ); ?>
			<?php submit_button( __( 'Check for rule updates now', 'shopproof' ), 'secondary' ); ?>
		</form>
		<?php
		Shopproof_Pro_Info::render_rules_box( $file );
	}
}
