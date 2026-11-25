<?php
/**
 * Ready-made answers (zero-thought plan item 10): the merchant choices that most shops answer
 * the same way, offered on the Overview with the answer already written out. The shop owner
 * ticks the ones that are true for the shop and presses one button. Nothing is ticked for them
 * and nothing is saved without the press, because only the owner knows whether the answer is
 * true. Each answer can be changed later on its tab.
 *
 * - Dispute statement: "We do not take part" (most small shops). Not offered to shops in France,
 *   where every shop must offer a consumer mediator.
 * - Review check notice: the answer that matches WooCommerce's own review settings, only when
 *   product reviews are on.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ready-made answers.
 */
class Shopproof_Answers {

	/**
	 * Admin post action.
	 */
	const ACTION = 'shopproof_answers_apply';

	/**
	 * Countries where the "we do not take part" answer is not offered: in France every shop must
	 * give consumers access to a mediator (Code de la consommation, Art. L612-1).
	 */
	const DISPUTE_NO_COUNTRIES = array( 'FR' );

	/**
	 * Hook into the admin.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_apply' ) );
	}

	/**
	 * What the shop has answered so far and what WooCommerce says about reviews. Read only.
	 *
	 * @return array{country:string,dispute:string,reviews:string,reviews_on:bool,review_answer:string}
	 */
	public static function facts() {
		$notes = Shopproof_Notes::all();
		$wc    = Shopproof_Review_Notice::woocommerce_settings();
		return array(
			'country'       => Shopproof_Settings::all()['country'],
			'dispute'       => $notes['dispute']['choice'],
			'reviews'       => $notes['reviews']['choice'],
			'reviews_on'    => $wc['enabled'],
			'review_answer' => Shopproof_Review_Notice::suggested(),
		);
	}

	/**
	 * The ready-made answers for the questions the shop has not answered yet. Pure.
	 *
	 * @param array<string,mixed> $facts From facts().
	 * @return list<array{key:string,group:string,choice:string,title:string,text_key:string,tick:string,why:string}>
	 */
	public static function offer( array $facts ) {
		$out = array();
		if ( empty( $facts['dispute'] ) && ! in_array( isset( $facts['country'] ) ? $facts['country'] : '', self::DISPUTE_NO_COUNTRIES, true ) ) {
			$out[] = array(
				'key'      => 'dispute',
				'group'    => 'dispute',
				'choice'   => 'no',
				'title'    => __( 'Dispute statement', 'shopproof' ),
				'text_key' => 'notices.disputeNo',
				'tick'     => __( 'True for my shop: we have not agreed to and are not obliged to take part.', 'shopproof' ),
				'why'      => __( 'Most small shops answer this way. Shops in Germany with more than 10 employees must say whether they take part (§ 36 VSBG). If an arbitration board or a trade association rule binds you, choose on the Cart and checkout tab instead.', 'shopproof' ),
			);
		}
		$answer = isset( $facts['review_answer'] ) && is_string( $facts['review_answer'] ) ? $facts['review_answer'] : '';
		if ( empty( $facts['reviews'] ) && ! empty( $facts['reviews_on'] ) && isset( Shopproof_Review_Notice::KEYS[ $answer ] ) ) {
			$out[] = array(
				'key'      => 'reviews',
				'group'    => 'reviews',
				'choice'   => $answer,
				'title'    => __( 'Review check notice', 'shopproof' ),
				'text_key' => Shopproof_Review_Notice::KEYS[ $answer ],
				'tick'     => __( 'True for my shop: our reviews are WooCommerce\'s own, not from another review plugin or service.', 'shopproof' ),
				'why'      => __( 'Read from your WooCommerce review settings. Shops that show reviews must say whether they check them; saying they are checked when they are not is banned.', 'shopproof' ),
			);
		}
		return $out;
	}

	/**
	 * Saves the ticked answers. Only answers still offered are saved, so a question the shop
	 * answered on its tab in the meantime keeps that answer.
	 *
	 * @param array<int,string> $keys Ticked answer keys.
	 * @return list<string> The keys that were saved.
	 */
	public static function apply( array $keys ) {
		$done = array();
		foreach ( self::offer( self::facts() ) as $answer ) {
			if ( ! in_array( $answer['key'], $keys, true ) ) {
				continue;
			}
			$values           = Shopproof_Notes::all()[ $answer['group'] ];
			$values['choice'] = $answer['choice'];
			if ( array() === Shopproof_Notes::save( $answer['group'], $values ) ) {
				$done[] = $answer['key'];
			}
		}
		return $done;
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
		check_admin_referer( self::ACTION );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitized below.
		$raw  = isset( $_POST['shopproof_answers'] ) && is_array( $_POST['shopproof_answers'] ) ? wp_unslash( $_POST['shopproof_answers'] ) : array();
		$keys = array_values( array_map( 'sanitize_key', array_filter( $raw, 'is_string' ) ) );
		$done = self::apply( $keys );
		wp_safe_redirect( add_query_arg( 'shopproof_answered', count( $done ), Shopproof_Admin::url( 'overview' ) ) . '#shopproof-answers' );
		exit;
	}

	/**
	 * The card on the Overview, or nothing when every question is answered.
	 *
	 * @return void
	 */
	public static function render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a note after the redirect.
		$answered = isset( $_GET['shopproof_answered'] ) && is_string( $_GET['shopproof_answered'] ) ? absint( $_GET['shopproof_answered'] ) : -1;
		if ( $answered > 0 ) {
			/* translators: %d: number of answers */
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( _n( 'Saved %d answer. You can change it on its tab.', 'Saved %d answers. You can change them on their tabs.', $answered, 'shopproof' ), $answered ) ) . '</p></div>';
		} elseif ( 0 === $answered ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Nothing saved: tick the answers that are true for your shop first.', 'shopproof' ) . '</p></div>';
		}
		$offer = self::offer( self::facts() );
		if ( array() === $offer ) {
			return;
		}
		$lang = Shopproof_Notes::shop_language();
		?>
		<div class="shopproof-card shopproof-answers" id="shopproof-answers">
			<h2><?php esc_html_e( 'Ready-made answers', 'shopproof' ); ?></h2>
			<p><?php esc_html_e( 'Only you know these, so nothing is ticked for you. Most shops answer them as written below. Tick each one that is true for your shop and save.', 'shopproof' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
				<?php wp_nonce_field( self::ACTION ); ?>
				<ul class="shopproof-answers__list">
					<?php foreach ( $offer as $answer ) : ?>
						<li>
							<strong><?php echo esc_html( $answer['title'] ); ?></strong>
							<span class="shopproof-answers__text">
								<?php
								/* translators: %s: the statement shoppers see */
								echo esc_html( sprintf( __( 'Shoppers see: "%s"', 'shopproof' ), Shopproof_Notes::t( $answer['text_key'], array(), $lang ) ) );
								?>
							</span>
							<span class="description"><?php echo esc_html( $answer['why'] ); ?></span>
							<label><input type="checkbox" name="shopproof_answers[]" value="<?php echo esc_attr( $answer['key'] ); ?>" /> <?php echo esc_html( $answer['tick'] ); ?></label>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php submit_button( __( 'Save the ticked answers', 'shopproof' ), 'secondary', 'submit', false ); ?>
			</form>
			<p class="description"><?php esc_html_e( 'You still add the dispute statement to your terms and legal notice pages yourself; the Cart and checkout tab shows how. Technical help, not legal advice.', 'shopproof' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Styles, added to the Overview styles.
	 *
	 * @return string
	 */
	public static function css() {
		return '.shopproof-answers{max-width:720px;margin:16px 0}'
			. '.shopproof-answers h2{margin:0 0 4px}'
			. '.shopproof-answers__list{margin:8px 0 12px}'
			. '.shopproof-answers__list li{margin:10px 0}'
			. '.shopproof-answers__list span,.shopproof-answers__list label{display:block;margin-top:2px}';
	}
}
