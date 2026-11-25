<?php
/**
 * The quiet email (zero-thought plan item 4): one email to the shop owner, only when something
 * on the Overview needs a person now. That is a card that says "Needs action" (a refund due today
 * or late, a customer confirmation that could not be sent, no working withdrawal page, a link
 * check that found a problem) or a refund due in the next 3 days. Setup steps, "Needs a look"
 * cards and anything Shopproof could not check stay on the Overview and never send an email.
 *
 * A daily check, so at most one email a day. The same list is not sent again within 7 days; a new
 * or changed item is sent the next day. The email goes through the shop's own mailer (wp_mail) to
 * the address that gets the withdrawal copies. On by default, with an off switch on the Overview.
 * Nothing is scheduled on activation: the daily check starts with the first visit to the admin.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Quiet email.
 */
class Shopproof_Quiet_Email {

	/**
	 * Daily cron hook.
	 */
	const CRON_HOOK = 'shopproof_quiet_email';

	/**
	 * Option: { off: bool, sent: { time: int, digest: string } }.
	 */
	const OPTION = 'shopproof_quiet_email';

	/**
	 * Admin post action of the switch.
	 */
	const ACTION = 'shopproof_quiet_email_switch';

	/**
	 * Days before the same list is sent again.
	 */
	const REPEAT_DAYS = 7;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'cron' ) );
		if ( is_admin() ) {
			add_action( 'admin_init', array( __CLASS__, 'schedule' ) );
			add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_switch' ) );
		}
	}

	/**
	 * Start the daily check on an admin visit, while the email is on.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( self::on() && false === wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Stop the daily check when the plugin is deactivated.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * The stored state.
	 *
	 * @return array{off:bool,sent:array{time:int,digest:string}}
	 */
	public static function state() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$sent   = isset( $stored['sent'] ) && is_array( $stored['sent'] ) ? $stored['sent'] : array();
		return array(
			'off'  => ! empty( $stored['off'] ),
			'sent' => array(
				'time'   => isset( $sent['time'] ) && is_int( $sent['time'] ) ? $sent['time'] : 0,
				'digest' => isset( $sent['digest'] ) && is_string( $sent['digest'] ) ? $sent['digest'] : '',
			),
		);
	}

	/**
	 * Whether the email is on.
	 *
	 * @return bool
	 */
	public static function on() {
		return ! self::state()['off'];
	}

	/**
	 * The Overview cards that need a person now. Pure.
	 *
	 * @param array<int,array<string,mixed>> $cards From Shopproof_Overview::cards().
	 * @return list<array{key:string,title:string,text:string,url:string}>
	 */
	public static function urgent( array $cards ) {
		$out = array();
		foreach ( $cards as $card ) {
			$state = isset( $card['state'] ) && is_string( $card['state'] ) ? $card['state'] : '';
			$key   = isset( $card['key'] ) && is_string( $card['key'] ) ? $card['key'] : '';
			// Not checked, or a setup step a fresh install still has open: shown, never mailed.
			if ( ! empty( $card['unchecked'] ) || ! empty( $card['setup'] ) ) {
				continue;
			}
			if ( 'bad' !== $state && ! ( 'refunds' === $key && 'warn' === $state ) ) {
				continue;
			}
			$out[] = array(
				'key'   => $key,
				'title' => isset( $card['title'] ) && is_string( $card['title'] ) ? $card['title'] : '',
				'text'  => isset( $card['text'] ) && is_string( $card['text'] ) ? $card['text'] : '',
				'url'   => isset( $card['url'] ) && is_string( $card['url'] ) ? $card['url'] : '',
			);
		}
		return $out;
	}

	/**
	 * A fingerprint of the list: the same items with the same words give the same digest. Pure.
	 *
	 * @param list<array{key:string,title:string,text:string,url:string}> $items From urgent().
	 * @return string
	 */
	public static function digest( array $items ) {
		$parts = array();
		foreach ( $items as $item ) {
			$parts[] = $item['key'] . "\t" . $item['text'];
		}
		sort( $parts );
		return hash( 'sha256', implode( "\n", $parts ) );
	}

	/**
	 * Whether to send now. Pure.
	 *
	 * @param list<array{key:string,title:string,text:string,url:string}> $items From urgent().
	 * @param array{off:bool,sent:array{time:int,digest:string}}          $state From state().
	 * @param int                                                         $now   Time.
	 * @return bool
	 */
	public static function due( array $items, array $state, $now ) {
		if ( $state['off'] || array() === $items ) {
			return false;
		}
		if ( self::digest( $items ) !== $state['sent']['digest'] ) {
			return true;
		}
		return $state['sent']['time'] <= $now - self::REPEAT_DAYS * DAY_IN_SECONDS;
	}

	/**
	 * Subject and body. Pure apart from translations.
	 *
	 * @param list<array{key:string,title:string,text:string,url:string}> $items    From urgent().
	 * @param string                                                      $shop     Shop name.
	 * @param string                                                      $overview Overview address.
	 * @return array{subject:string,body:string}
	 */
	public static function message( array $items, $shop, $overview ) {
		$count = count( $items );
		/* translators: 1: number of things, 2: shop name */
		$subject = sprintf( _n( '%1$d thing in %2$s needs you', '%1$d things in %2$s need you', $count, 'shopproof' ), $count, $shop );
		$lines   = array();
		foreach ( $items as $item ) {
			$line = $item['title'] . ': ' . $item['text'];
			if ( '' !== $item['url'] ) {
				$line .= "\n" . $item['url'];
			}
			$lines[] = $line;
		}
		$body = implode(
			"\n\n",
			array(
				__( 'Shopproof found something in your shop that needs a person:', 'shopproof' ),
				implode( "\n\n", $lines ),
				/* translators: %s: address of the Shopproof Overview */
				sprintf( __( 'Everything else is on the Shopproof Overview: %s', 'shopproof' ), $overview ),
				__( 'Shopproof sends this email only when something needs you, at most once a day. To stop it, untick "Email me when something needs me" on the Shopproof Overview. Technical help, not legal advice.', 'shopproof' ),
			)
		);
		return array(
			'subject' => $subject,
			'body'    => $body,
		);
	}

	/**
	 * The daily cron event.
	 *
	 * @return void
	 */
	public static function cron() {
		self::run();
	}

	/**
	 * The daily check.
	 *
	 * @param int|null $now Time, for tests.
	 * @return bool Whether an email was handed to the mailer.
	 */
	public static function run( $now = null ) {
		$now   = null === $now ? time() : (int) $now;
		$state = self::state();
		if ( $state['off'] ) {
			return false;
		}
		$items = self::urgent( Shopproof_Overview::cards() );
		if ( array() === $items ) {
			// Nothing open: the next problem is sent at once, even if it reads like an old one.
			if ( '' !== $state['sent']['digest'] ) {
				self::store( $state['off'], 0, '' );
			}
			return false;
		}
		if ( ! self::due( $items, $state, $now ) ) {
			return false;
		}
		$to = Shopproof_Settings::contact_email();
		if ( ! is_email( $to ) ) {
			return false;
		}
		$shop    = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$message = self::message( $items, '' !== $shop ? $shop : (string) wp_parse_url( home_url(), PHP_URL_HOST ), Shopproof_Admin::url( 'overview' ) );
		$sent    = (bool) wp_mail( $to, $message['subject'], $message['body'] );
		if ( $sent ) {
			self::store( false, $now, self::digest( $items ) );
		}
		return $sent;
	}

	/**
	 * Save the state.
	 *
	 * @param bool   $off    Switched off.
	 * @param int    $time   When the last email went out.
	 * @param string $digest Its list.
	 * @return void
	 */
	private static function store( $off, $time, $digest ) {
		update_option(
			self::OPTION,
			array(
				'off'  => (bool) $off,
				'sent' => array(
					'time'   => (int) $time,
					'digest' => (string) $digest,
				),
			),
			false
		);
	}

	/**
	 * The switch on the Overview.
	 *
	 * @return void
	 */
	public static function handle_switch() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::ACTION );
		$on    = isset( $_POST['shopproof_quiet_email'] ) && '1' === $_POST['shopproof_quiet_email'];
		$state = self::state();
		self::store( ! $on, $state['sent']['time'], $state['sent']['digest'] );
		if ( $on ) {
			self::schedule();
		} else {
			self::deactivate();
		}
		wp_safe_redirect( Shopproof_Admin::url( 'overview' ) . '#shopproof-quiet-email' );
		exit;
	}

	/**
	 * The switch, under the answer on top of the Overview.
	 *
	 * @return void
	 */
	public static function render() {
		$on = self::on();
		$to = Shopproof_Settings::contact_email();
		?>
		<form class="shopproof-quiet-email" id="shopproof-quiet-email" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
			<?php wp_nonce_field( self::ACTION ); ?>
			<label>
				<input type="checkbox" name="shopproof_quiet_email" value="1" <?php checked( $on ); ?> />
				<?php
				/* translators: %s: email address */
				echo esc_html( sprintf( __( 'Email me when something needs me (at most once a day, to %s)', 'shopproof' ), $to ) );
				?>
			</label>
			<?php submit_button( __( 'Save', 'shopproof' ), 'secondary small', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * Styles, added to the Overview styles.
	 *
	 * @return string
	 */
	public static function css() {
		return '.shopproof-quiet-email{margin:-8px 0 16px;max-width:720px}';
	}
}
