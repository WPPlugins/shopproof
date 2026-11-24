<?php
/**
 * The one answer at the top of the Overview: either nothing needs the shop owner, or the list of
 * what does, by name. Built only from the status cards and setup steps, so it can never say more
 * than they do. A card that could not be checked is listed as "Not checked", never as fine, and
 * an open setup step always counts, so the answer never reads "nothing to do" while setup is open.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Overview verdict.
 */
class Shopproof_Verdict {

	/**
	 * Card states that need a person, most urgent first. "info" and "good" never do.
	 */
	const ORDER = array(
		'bad'       => 0,
		'unchecked' => 1,
		'warn'      => 2,
		'todo'      => 3,
	);

	/**
	 * Cards listed before everything else when they need a person: a refund deadline that is
	 * close or past cannot wait for the rest.
	 */
	const FIRST = array( 'refunds' );

	/**
	 * What needs the shop owner.
	 *
	 * @param array<int,array<string,mixed>> $cards From Shopproof_Overview::cards(). A card with
	 *                                               `unchecked` true could not be checked.
	 * @param array<int,array<string,mixed>> $steps From Shopproof_Overview::steps().
	 * @return array{clear:bool,items:list<array{key:string,title:string,text:string,url:string,link:string,label:string,state:string}>}
	 */
	public static function build( array $cards, array $steps ) {
		$items = array();
		$keys  = array();
		foreach ( $cards as $card ) {
			$state = '' !== self::text( $card, 'state' ) ? self::text( $card, 'state' ) : 'info';
			if ( ! empty( $card['unchecked'] ) ) {
				$state = 'unchecked';
			}
			if ( ! isset( self::ORDER[ $state ] ) ) {
				continue;
			}
			$key     = self::text( $card, 'key' );
			$keys[]  = $key;
			$items[] = array(
				'key'   => $key,
				'title' => self::text( $card, 'title' ),
				'text'  => self::text( $card, 'text' ),
				'url'   => self::text( $card, 'url' ),
				'link'  => self::text( $card, 'link' ),
				'label' => 'unchecked' === $state ? __( 'Not checked', 'shopproof' ) : ( self::text( $card, 'label' ) ),
				'state' => $state,
			);
		}

		// A setup step whose card says nothing (or has no card) still needs the owner.
		$step_cards = array(
			'page'      => 'withdrawal',
			'placement' => 'withdrawal',
			'safety'    => 'safety',
			'guarantee' => 'guarantee',
		);
		foreach ( $steps as $step ) {
			if ( ! empty( $step['optional'] ) || ! empty( $step['done'] ) ) {
				continue;
			}
			$key  = self::text( $step, 'key' );
			$card = isset( $step_cards[ $key ] ) ? $step_cards[ $key ] : $key;
			if ( in_array( $card, $keys, true ) ) {
				continue;
			}
			$keys[]  = $card;
			$items[] = array(
				'key'   => $card,
				'title' => self::text( $step, 'title' ),
				'text'  => self::text( $step, 'help' ),
				'url'   => self::text( $step, 'url' ),
				'link'  => __( 'Start', 'shopproof' ),
				'label' => __( 'To do', 'shopproof' ),
				'state' => 'todo',
			);
		}

		// Refund deadlines first, then most urgent first, card order kept inside each state (usort
		// is not stable before PHP 8).
		foreach ( $items as $index => $item ) {
			$items[ $index ]['position'] = $index;
			$items[ $index ]['first']    = in_array( $item['key'], self::FIRST, true ) && in_array( $item['state'], array( 'bad', 'warn' ), true ) ? 0 : 1;
		}
		usort(
			$items,
			static function ( $a, $b ) {
				$by_first = $a['first'] <=> $b['first'];
				if ( 0 !== $by_first ) {
					return $by_first;
				}
				$by_state = self::ORDER[ $a['state'] ] <=> self::ORDER[ $b['state'] ];
				return 0 !== $by_state ? $by_state : $a['position'] <=> $b['position'];
			}
		);
		foreach ( $items as $index => $item ) {
			unset( $items[ $index ]['position'], $items[ $index ]['first'] );
		}

		return array(
			'clear' => array() === $items,
			'items' => $items,
		);
	}

	/**
	 * A text field of a card or step, or "" when it is missing or not text.
	 *
	 * @param array<string,mixed> $from Card or step.
	 * @param string              $name Field name.
	 * @return string
	 */
	private static function text( array $from, $name ) {
		return isset( $from[ $name ] ) && is_scalar( $from[ $name ] ) ? (string) $from[ $name ] : '';
	}

	/**
	 * The verdict box. Plain text and links only, in the Overview's own styles.
	 *
	 * @param array{clear:bool,items:list<array<string,string>>} $verdict From build().
	 * @return void
	 */
	public static function render( array $verdict ) {
		$count = count( $verdict['items'] );
		?>
		<div class="<?php echo esc_attr( 'shopproof-card shopproof-verdict ' . ( $verdict['clear'] ? 'is-clear' : 'is-needs' ) ); ?>">
			<?php if ( $verdict['clear'] ) : ?>
				<h2><?php esc_html_e( 'Nothing for you to do right now', 'shopproof' ); ?></h2>
			<?php else : ?>
				<h2>
					<?php
					/* translators: %d: number of things that need the shop owner */
					echo esc_html( sprintf( _n( '%d thing needs you', '%d things need you', $count, 'shopproof' ), $count ) );
					?>
				</h2>
				<ol class="shopproof-verdict__list">
					<?php foreach ( $verdict['items'] as $item ) : ?>
						<li class="<?php echo esc_attr( 'is-' . $item['state'] ); ?>">
							<strong><?php echo esc_html( $item['title'] ); ?></strong>
							<?php if ( '' !== $item['label'] ) : ?>
								<span class="shopproof-pill"><?php echo esc_html( $item['label'] ); ?></span>
							<?php endif; ?>
							<span class="shopproof-verdict__text"><?php echo esc_html( $item['text'] ); ?></span>
							<?php if ( '' !== $item['url'] ) : ?>
								<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['link'] ); ?><span class="screen-reader-text"><?php echo esc_html( ': ' . $item['title'] ); ?></span></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'Shopproof sees your settings and shop pages. Your terms and other legal texts stay yours to check. Technical help, not legal advice.', 'shopproof' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Styles for the verdict box, added to the Overview styles.
	 *
	 * @return string
	 */
	public static function css() {
		return '.shopproof-verdict{max-width:720px;margin:16px 0;border-left-width:4px}'
			. '.shopproof-verdict.is-clear{border-left-color:#00a32a}'
			. '.shopproof-verdict.is-needs{border-left-color:#d63638}'
			. '.shopproof-verdict h2{margin:0 0 8px}'
			. '.shopproof-verdict__list{margin:0 0 8px 20px}'
			. '.shopproof-verdict__list li{margin:6px 0}'
			. '.shopproof-verdict__text{display:block}'
			. '.shopproof-verdict .is-bad .shopproof-pill{background:#fcf0f1;color:#8a2424}'
			. '.shopproof-verdict .is-unchecked .shopproof-pill,.shopproof-verdict .is-warn .shopproof-pill{background:#fcf9e8;color:#614200}'
			. '.shopproof-verdict .is-todo .shopproof-pill{background:#f0f6fc;color:#0a4b78}';
	}
}
