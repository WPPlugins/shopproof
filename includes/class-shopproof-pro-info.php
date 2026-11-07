<?php
/**
 * Short, factual mentions of the separate Shopproof Pro add-on.
 *
 * They appear only on Shopproof's own screens and on its own row on the Plugins screen, never as
 * a notice across the admin. Nothing in this plugin is locked or limited, and nothing is sent
 * anywhere: each mention is a plain link to shopproof.app. All of them disappear once the Pro
 * add-on is active.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pro mentions.
 */
class Shopproof_Pro_Info {

	/**
	 * Where each mention links to. No tracking parameters.
	 */
	const URL = 'https://shopproof.app/pro/';

	/**
	 * User meta flag: this user hid the Pro line on the Overview tab.
	 */
	const HIDE_META = 'shopproof_pro_line_hidden';

	/**
	 * Admin post action that hides the Overview line.
	 */
	const HIDE_ACTION = 'shopproof_hide_pro_line';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
		add_action( 'admin_post_' . self::HIDE_ACTION, array( __CLASS__, 'handle_hide' ) );
	}

	/**
	 * Whether the Pro add-on is active, in which case no mention is shown. The filter
	 * shopproof_pro_active lets a site (or a test) say otherwise.
	 *
	 * @return bool
	 */
	public static function pro_active() {
		return (bool) apply_filters( 'shopproof_pro_active', defined( 'SHOPPROOF_PRO_VERSION' ) );
	}

	/**
	 * A "Shopproof Pro" link under Shopproof's description on the Plugins screen.
	 *
	 * @param array<int|string, string> $meta Existing row meta links.
	 * @param string                    $file Plugin file of the row.
	 * @return array<int|string, string>
	 */
	public static function row_meta( $meta, $file ) {
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}
		if ( plugin_basename( SHOPPROOF_FILE ) !== $file || self::pro_active() ) {
			return $meta;
		}
		$meta['shopproof_pro'] = self::link( __( 'Shopproof Pro (paid add-on)', 'shopproof' ) );
		return $meta;
	}

	/**
	 * The link to shopproof.app/pro/, opening in a new tab.
	 *
	 * @param string $text Link text.
	 * @return string HTML.
	 */
	private static function link( $text ) {
		return '<a href="' . esc_url( self::URL ) . '" target="_blank" rel="noopener">' . esc_html( $text )
			. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'shopproof' ) . '</span></a>';
	}

	/**
	 * The box at the end of the Rules tab.
	 *
	 * @param array<mixed>|null $file The rules file in use, or null when it could not be loaded.
	 * @return void
	 */
	public static function render_rules_box( $file ) {
		// Without a rules file the tab already says so, and "This list holds..." would be wrong.
		if ( self::pro_active() || ! is_array( $file ) ) {
			return;
		}
		$count = ( isset( $file['pro_only_rules'] ) && is_int( $file['pro_only_rules'] ) ) ? $file['pro_only_rules'] : 0;
		?>
		<div class="shopproof-pro-info" style="max-width:720px;margin:24px 0 0;padding:12px 16px;background:#fff;border:1px solid #c3c4c7">
			<h3 style="margin-top:0"><?php esc_html_e( 'More rules with Shopproof Pro', 'shopproof' ); ?></h3>
			<p>
				<?php
				if ( $count > 1 ) {
					/* translators: %d: number of rules that only Shopproof Pro covers, always more than one */
					echo esc_html( sprintf( __( 'This list holds the rules behind the free features. Shopproof Pro, a paid add-on, covers %d more rules, for example packaging and electrical goods registrations, and Spain, Poland and Belgium.', 'shopproof' ), $count ) );
				} else {
					esc_html_e( 'This list holds the rules behind the free features. Shopproof Pro, a paid add-on, covers more rules, for example packaging and electrical goods registrations, and Spain, Poland and Belgium.', 'shopproof' );
				}
				?>
			</p>
			<p><?php esc_html_e( 'Pro emails you when a rule that affects your shop changes, and keeps a calendar of the dates that matter.', 'shopproof' ); ?></p>
			<p><?php esc_html_e( 'You do not need Pro. Everything in this plugin is free and works fully without it.', 'shopproof' ); ?></p>
			<p><?php echo wp_kses_post( self::link( __( 'See what Pro adds', 'shopproof' ) ) ); ?></p>
		</div>
		<?php
	}

	/**
	 * One quiet line at the end of the Overview tab, until this user hides it.
	 *
	 * @return void
	 */
	public static function render_overview_line() {
		if ( self::pro_active() || get_user_meta( get_current_user_id(), self::HIDE_META, true ) ) {
			return;
		}
		$hide = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::HIDE_ACTION ), self::HIDE_ACTION );
		?>
		<p class="shopproof-pro-line description" style="max-width:1100px;margin-top:24px">
			<?php esc_html_e( 'Want to hear when a rule changes? Shopproof Pro, a paid add-on, emails you and keeps outside proof of your log.', 'shopproof' ); ?>
			<?php echo wp_kses_post( self::link( __( 'See what Pro adds', 'shopproof' ) ) ); ?>
			|
			<a href="<?php echo esc_url( $hide ); ?>"><?php esc_html_e( 'Hide this line', 'shopproof' ); ?></a>
		</p>
		<?php
	}

	/**
	 * One line on the proof log page.
	 *
	 * @return void
	 */
	public static function render_proof_log_line() {
		if ( self::pro_active() ) {
			return;
		}
		?>
		<p class="shopproof-pro-line description">
			<?php esc_html_e( 'Shopproof Pro, a paid add-on, can stamp this log once a day outside your shop, so you can show it was in this state on that day.', 'shopproof' ); ?>
			<?php echo wp_kses_post( self::link( __( 'See what Pro adds', 'shopproof' ) ) ); ?>
		</p>
		<?php
	}

	/**
	 * Hide the Overview line for this user.
	 *
	 * @return void
	 */
	public static function handle_hide() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::HIDE_ACTION );
		update_user_meta( get_current_user_id(), self::HIDE_META, '1' );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : Shopproof_Admin::url( 'overview' ) );
		exit;
	}
}
