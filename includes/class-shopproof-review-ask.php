<?php
/**
 * A rare, quiet request for a WordPress.org review on the Overview tab.
 *
 * Same rules as the Shopify app (apps/shopify/app/lib/review-ask.js): it only follows a real
 * success, never blocks anything and never trades a feature for a review.
 * - It shows only on the Shopproof Overview tab, never as a notice on other screens.
 * - It waits until setup has been complete for 7 days, so the shop has seen Shopproof work.
 * - "Not now" hides it for 90 days; "Don't ask again" hides it for good.
 * - No reward, no discount, no "Do you like us?" filter first (WordPress.org guideline 11
 *   allows a dismissible request; filtered or rewarded reviews are not allowed anywhere).
 *
 * The record is one option with dates and a state; it holds no personal data and is removed on
 * uninstall.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Review request.
 */
class Shopproof_Review_Ask {

	/**
	 * Option with the record: setup_done_at, later_until (timestamps) and state ('' or 'never').
	 */
	const OPTION = 'shopproof_review_ask';

	/**
	 * Admin post action for the two buttons.
	 */
	const ACTION = 'shopproof_review_ask';

	/**
	 * Where reviews are written.
	 */
	const REVIEW_URL = 'https://wordpress.org/support/plugin/shopproof/reviews/#new-post';

	/**
	 * Days setup must have been complete before the first ask.
	 */
	const WAIT_DAYS = 7;

	/**
	 * Days "Not now" hides the request.
	 */
	const LATER_DAYS = 90;

	/**
	 * Hook into the admin.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	/**
	 * The stored record, with every key present.
	 *
	 * @return array{setup_done_at:int,later_until:int,state:string}
	 */
	public static function record() {
		$raw = get_option( self::OPTION, array() );
		return self::normalise( is_array( $raw ) ? $raw : array() );
	}

	/**
	 * A record with every key present and the right types.
	 *
	 * @param array<mixed> $raw Stored value.
	 * @return array{setup_done_at:int,later_until:int,state:string}
	 */
	public static function normalise( array $raw ) {
		return array(
			'setup_done_at' => isset( $raw['setup_done_at'] ) && is_numeric( $raw['setup_done_at'] ) ? max( 0, (int) $raw['setup_done_at'] ) : 0,
			'later_until'   => isset( $raw['later_until'] ) && is_numeric( $raw['later_until'] ) ? max( 0, (int) $raw['later_until'] ) : 0,
			'state'         => isset( $raw['state'] ) && 'never' === $raw['state'] ? 'never' : '',
		);
	}

	/**
	 * Whether to show the request now. Pure, so it can be tested without WordPress.
	 *
	 * @param array{setup_done_at:int,later_until:int,state:string} $record     The record.
	 * @param bool                                                  $setup_done Whether every required setup step is done.
	 * @param int                                                   $now        Unix time.
	 * @return bool
	 */
	public static function should_ask( array $record, $setup_done, $now ) {
		if ( 'never' === $record['state'] || ! $setup_done || 0 === $record['setup_done_at'] ) {
			return false;
		}
		if ( $now - $record['setup_done_at'] < self::WAIT_DAYS * DAY_IN_SECONDS ) {
			return false;
		}
		return $now >= $record['later_until'];
	}

	/**
	 * The record after the Overview was seen: notes when setup was first seen complete, and
	 * starts the wait again if setup became incomplete.
	 *
	 * @param array{setup_done_at:int,later_until:int,state:string} $record     The record.
	 * @param bool                                                  $setup_done Whether every required setup step is done.
	 * @param int                                                   $now        Unix time.
	 * @return array{setup_done_at:int,later_until:int,state:string}
	 */
	public static function seen( array $record, $setup_done, $now ) {
		if ( $setup_done && 0 === $record['setup_done_at'] ) {
			$record['setup_done_at'] = $now;
		} elseif ( ! $setup_done ) {
			$record['setup_done_at'] = 0;
		}
		return $record;
	}

	/**
	 * The record after a button: "later" or "never".
	 *
	 * @param array{setup_done_at:int,later_until:int,state:string} $record The record.
	 * @param string                                                $choice later or never.
	 * @param int                                                   $now    Unix time.
	 * @return array{setup_done_at:int,later_until:int,state:string}
	 */
	public static function answer( array $record, $choice, $now ) {
		if ( 'never' === $choice ) {
			$record['state'] = 'never';
		} elseif ( 'later' === $choice ) {
			$record['later_until'] = $now + self::LATER_DAYS * DAY_IN_SECONDS;
		}
		return $record;
	}

	/**
	 * The card on the Overview tab, when it is time. Called by Shopproof_Overview::render().
	 *
	 * @param bool $setup_done Whether every required setup step is done.
	 * @return void
	 */
	public static function render( $setup_done ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$record = self::record();
		$next   = self::seen( $record, $setup_done, time() );
		if ( $next !== $record ) {
			update_option( self::OPTION, $next, false );
		}
		if ( ! self::should_ask( $next, $setup_done, time() ) ) {
			return;
		}
		$url = admin_url( 'admin-post.php' );
		?>
		<div class="shopproof-card shopproof-review-ask">
			<h2><?php esc_html_e( 'Is Shopproof helping your shop?', 'shopproof' ); ?></h2>
			<p><?php esc_html_e( 'A short review on WordPress.org helps other shop owners find a free plugin they can trust. Every feature stays free whether you write one or not.', 'shopproof' ); ?></p>
			<div class="shopproof-review-ask__actions">
				<a class="button button-primary" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Write a review', 'shopproof' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'shopproof' ); ?></span></a>
				<?php
				foreach ( array(
					'later' => __( 'Not now', 'shopproof' ),
					'never' => __( 'Do not ask again', 'shopproof' ),
				) as $choice => $label ) :
					?>
					<form method="post" action="<?php echo esc_url( $url ); ?>" class="shopproof-inline-form">
						<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
						<input type="hidden" name="choice" value="<?php echo esc_attr( $choice ); ?>" />
						<?php wp_nonce_field( self::ACTION ); ?>
						<button type="submit" class="button button-link"><?php echo esc_html( $label ); ?></button>
					</form>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Saves "Not now" or "Do not ask again" and goes back to the Overview.
	 *
	 * @return void
	 */
	public static function handle() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::ACTION );
		$choice = isset( $_POST['choice'] ) && is_string( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';
		if ( in_array( $choice, array( 'later', 'never' ), true ) ) {
			update_option( self::OPTION, self::answer( self::record(), $choice, time() ), false );
		}
		wp_safe_redirect( Shopproof_Admin::url( 'overview' ) );
		exit;
	}
}
