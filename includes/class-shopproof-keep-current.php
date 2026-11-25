<?php
/**
 * Rules that arrive by themselves (zero-thought plan item 5). Shopproof ships with a copy of the
 * rules and contacts no server until the shop owner asks (WordPress.org rule), so new rules reach
 * a shop only with a plugin update or the daily rule check. One button on the Overview turns on
 * both at once: the daily rule check, and WordPress's own automatic updates for Shopproof. The
 * button is the owner's choice; nothing is switched on by itself. Each part can be turned off
 * where it always was: the Rules tab and the Plugins screen.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keep rules up to date.
 */
class Shopproof_Keep_Current {

	/**
	 * Admin post action of the button.
	 */
	const ACTION = 'shopproof_keep_current';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		}
	}

	/**
	 * This plugin's file as WordPress names it in the auto-update list.
	 *
	 * @return string
	 */
	public static function basename() {
		return plugin_basename( SHOPPROOF_FILE );
	}

	/**
	 * Whether WordPress lets the owner turn on automatic plugin updates here at all. Off when the
	 * site or host turned the feature off (for example with a constant or filter).
	 *
	 * @return bool
	 */
	public static function auto_updates_possible() {
		return function_exists( 'wp_is_auto_update_enabled_for_type' ) && wp_is_auto_update_enabled_for_type( 'plugin' );
	}

	/**
	 * Whether WordPress updates Shopproof by itself.
	 *
	 * @return bool
	 */
	public static function auto_updates_on() {
		$list = get_site_option( 'auto_update_plugins', array() );
		return is_array( $list ) && in_array( self::basename(), $list, true );
	}

	/**
	 * The state for the Overview. Pure apart from reading options.
	 *
	 * @return array{rules:bool,plugin:bool,plugin_possible:bool,current:bool}
	 */
	public static function state() {
		$possible = self::auto_updates_possible();
		$rules    = Shopproof_Rules::updates_enabled();
		$plugin   = self::auto_updates_on();
		return array(
			'rules'           => $rules,
			'plugin'          => $plugin,
			'plugin_possible' => $possible,
			// The daily rule check alone keeps the rules current; plugin updates add new features.
			'current'         => $rules,
		);
	}

	/** Seconds without a rule check that worked before the card says "Not checked". */
	const STALE = 2 * DAY_IN_SECONDS;

	/**
	 * The rules card of the Overview: what keeps the rules current, or the one step left. Never
	 * "Done" when the last check failed or no check worked in the last 2 days. Pure.
	 *
	 * @param array{rules:bool,plugin:bool,plugin_possible:bool,current:bool} $state   From state().
	 * @param int                                                             $count   Rules in the list.
	 * @param string                                                          $version Rules version.
	 * @param int                                                             $checked Time of the last good rule check, 0 when never.
	 * @param array{time:int,ok:bool}|null                                    $attempt The last rule check, from Shopproof_Rules::attempt().
	 * @param int|null                                                        $now     Time, for tests.
	 * @return array{state:string,text:string,link:string,unchecked:bool}
	 */
	public static function card( array $state, $count, $version, $checked, $attempt = null, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		/* translators: 1: number of rules, 2: version */
		$list = sprintf( __( '%1$d rules for the EU and the launch countries (version %2$s).', 'shopproof' ), $count, $version );
		if ( ! $state['current'] ) {
			return array(
				'state'     => 'todo',
				'text'      => $list . ' ' . __( 'New rules reach your shop only when you update Shopproof. Press "Keep rules up to date" and they arrive by themselves.', 'shopproof' ),
				'link'      => __( 'Keep rules up to date', 'shopproof' ),
				'unchecked' => false,
			);
		}
		$last_ok = max( 0, (int) $checked );
		if ( is_array( $attempt ) && $attempt['ok'] ) {
			$last_ok = max( $last_ok, $attempt['time'] );
		}
		$format = get_option( 'date_format' );
		$format = is_string( $format ) && '' !== $format ? $format : 'Y-m-d';
		if ( is_array( $attempt ) && ! $attempt['ok'] && $attempt['time'] >= $last_ok && $now - $attempt['time'] <= self::STALE ) {
			$date = wp_date( $format, $attempt['time'] );
			return array(
				'state'     => 'warn',
				'text'      => $list . ' ' . sprintf(
					/* translators: %s: date */
					__( 'The check for new rules on %s did not work, so new rules may be missing. Shopproof tries again by itself every day. If this stays, check that your site can reach shopproof.app.', 'shopproof' ),
					is_string( $date ) ? $date : ''
				),
				'link'      => '',
				'unchecked' => true,
			);
		}
		if ( 0 === $last_ok || $now - $last_ok > self::STALE ) {
			return array(
				'state'     => 'warn',
				'text'      => $list . ' ' . __( 'Not checked: the daily check for new rules has not worked in the last 2 days. WordPress runs it when someone visits your site; if your site uses a real cron job, check that it runs.', 'shopproof' ),
				'link'      => '',
				'unchecked' => true,
			);
		}
		$date = wp_date( $format, $last_ok );
		/* translators: %s: date */
		$when = is_string( $date ) ? ' ' . sprintf( __( 'Last checked on %s.', 'shopproof' ), $date ) : '';
		return array(
			'state'     => 'good',
			'text'      => $list . ' ' . __( 'New rules arrive by themselves. Nothing for you to do.', 'shopproof' ) . $when,
			'link'      => '',
			'unchecked' => false,
		);
	}

	/**
	 * The button: turns on the daily rule check and WordPress's automatic updates for Shopproof.
	 *
	 * @return void
	 */
	public static function handle() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::ACTION );
		if ( ! Shopproof_Rules::updates_enabled() ) {
			Shopproof_Rules::set_updates( true );
		}
		// The same list WordPress's own "Enable auto-updates" link on the Plugins screen changes.
		if ( current_user_can( 'update_plugins' ) && self::auto_updates_possible() && ! self::auto_updates_on() ) {
			$stored = get_site_option( 'auto_update_plugins', array() );
			$list   = array();
			foreach ( is_array( $stored ) ? $stored : array() as $one ) {
				if ( is_string( $one ) ) {
					$list[] = $one;
				}
			}
			$list[] = self::basename();
			update_site_option( 'auto_update_plugins', array_values( array_unique( $list ) ) );
		}
		wp_safe_redirect( Shopproof_Admin::url( 'overview' ) . '#shopproof-keep-current' );
		exit;
	}

	/**
	 * The button, under the quiet email switch, while the rules are not kept current.
	 *
	 * @return void
	 */
	public static function render() {
		$state = self::state();
		if ( $state['current'] ) {
			return;
		}
		$plugin = $state['plugin_possible'] && ! $state['plugin'] && current_user_can( 'update_plugins' );
		?>
		<form class="shopproof-keep-current" id="shopproof-keep-current" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
			<?php wp_nonce_field( self::ACTION ); ?>
			<p>
				<?php
				if ( $plugin ) {
					esc_html_e( 'Keep rules up to date: Shopproof checks once a day for new rules (it sends no shop, customer or order data) and WordPress updates Shopproof by itself. Turn either off on the Rules tab or the Plugins screen.', 'shopproof' );
				} else {
					esc_html_e( 'Keep rules up to date: Shopproof checks once a day for new rules. It sends no shop, customer or order data. Turn it off on the Rules tab.', 'shopproof' );
				}
				?>
			</p>
			<?php submit_button( __( 'Keep rules up to date', 'shopproof' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * Styles, added to the Overview styles.
	 *
	 * @return string
	 */
	public static function css() {
		return '.shopproof-keep-current{margin:0 0 16px;max-width:720px}.shopproof-keep-current p{margin:0 0 6px}';
	}
}
