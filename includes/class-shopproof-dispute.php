<?php
/**
 * The consumer dispute resolution statement (Germany § 36 VSBG; similar duties in other EU
 * countries since the EU online dispute resolution platform closed on 20 July 2025): whether the
 * shop takes part in proceedings before a consumer arbitration board. The shop picks its
 * statement on the Shopproof page and adds it to its terms page and legal notice, as text or
 * with the [shopproof_dispute_statement] shortcode, which shows it in the page language. It is
 * never added to pages by itself, as that would put it on every page (owner decision, 7 Nov
 * 2026). Same choices and wording as the Shopify app.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dispute resolution statement.
 */
class Shopproof_Dispute {

	const SHORTCODE = 'shopproof_dispute_statement';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * The statement in the page language, or '' until the shop has picked one.
	 *
	 * @param bool   $html Link the board's name to its website (true) or plain text (false).
	 * @param string $lang Language code, or '' for the page language.
	 * @return string
	 */
	public static function text( $html = true, $lang = '' ) {
		$d = Shopproof_Notes::all()['dispute'];
		if ( '' === $d['choice'] ) {
			return '';
		}
		if ( 'no' === $d['choice'] ) {
			return $html ? esc_html( Shopproof_Notes::t( 'notices.disputeNo', array(), $lang ) ) : Shopproof_Notes::t( 'notices.disputeNo', array(), $lang );
		}
		$key = 'willing' === $d['choice'] ? 'notices.disputeWilling' : 'notices.disputeObliged';
		if ( ! $html ) {
			return Shopproof_Notes::t( $key, array( 'board' => $d['board'] . ( '' !== $d['url'] ? ', ' . $d['url'] : '' ) ), $lang );
		}
		$board = esc_html( $d['board'] );
		if ( '' !== $d['url'] ) {
			$board = '<a href="' . esc_url( $d['url'] ) . '">' . $board . '</a>';
		}
		// Escape the sentence around the placeholder, then put the escaped board in.
		return str_replace( esc_html( '{board}' ), $board, esc_html( Shopproof_Notes::t( $key, array( 'board' => '{board}' ), $lang ) ) );
	}

	/**
	 * [shopproof_dispute_statement]: the statement as a paragraph.
	 *
	 * @return string
	 */
	public static function shortcode() {
		$text = self::text();
		if ( '' === $text ) {
			return '';
		}
		Shopproof_Notes::enqueue_style();
		return '<p class="shopproof shopproof-dispute">' . $text . '</p>';
	}

	/**
	 * Published pages that hold the shortcode, for the status on the Shopproof page.
	 *
	 * @return list<int> Page IDs.
	 */
	public static function pages_with_shortcode() {
		$ids = array();
		// The shortcode, or the Dispute resolution statement block.
		foreach ( array( '[' . self::SHORTCODE, 'wp:shopproof/dispute-statement' ) as $search ) {
			$query = new WP_Query(
				array(
					'post_type'              => 'page',
					'post_status'            => 'publish',
					's'                      => $search,
					'fields'                 => 'ids',
					'posts_per_page'         => 5,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			foreach ( is_array( $query->posts ) ? $query->posts : array() as $id ) {
				$post = get_post( is_int( $id ) ? $id : 0 );
				if ( $post instanceof WP_Post && ! in_array( $post->ID, $ids, true ) && Shopproof_Blocks::content_has( $post->post_content, 'dispute-statement' ) ) {
					$ids[] = $post->ID;
				}
			}
		}
		return $ids;
	}

	/**
	 * Whether the statement is on the shop: a published page holds the shortcode, or the shop
	 * ticked that it pasted the text.
	 *
	 * @return bool
	 */
	public static function placed() {
		$d = Shopproof_Notes::all()['dispute'];
		return '' !== $d['choice'] && ( $d['pasted'] || array() !== self::pages_with_shortcode() );
	}
}
