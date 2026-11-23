<?php
/**
 * Shopper-facing texts of the withdrawal emails and the status page in the shopper's language.
 *
 * WordPress translations follow the site language, and WordPress.org has no language packs for
 * the plugin yet, so without this a German shop would send its customers English emails. The
 * texts live in assets/notes/shopper-texts.json, keyed by the English text in the code, for the
 * 23 official EU languages other than English. The language is the one the customer used on the
 * withdrawal form; without one, the page or site language; English and any text missing from
 * the file use the WordPress translation as before.
 *
 * Texts the shop wrote itself in the email settings stay as the shop wrote them.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Picks shopper texts by language.
 */
class Shopproof_Shopper_Text {

	/**
	 * Parsed file, once per request.
	 *
	 * @var array<string,array<string,string>>|null
	 */
	private static $table = null;

	/**
	 * Language tables keyed by language code.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function table() {
		if ( null === self::$table ) {
			self::$table = array();
			$decoded     = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/shopper-texts.json', array( 'associative' => true ) );
			if ( is_array( $decoded ) && isset( $decoded['languages'] ) && is_array( $decoded['languages'] ) ) {
				foreach ( $decoded['languages'] as $lang => $texts ) {
					if ( ! is_string( $lang ) || ! is_array( $texts ) ) {
						continue;
					}
					$clean = array();
					foreach ( $texts as $english => $text ) {
						if ( is_string( $english ) && is_string( $text ) ) {
							$clean[ $english ] = $text;
						}
					}
					self::$table[ $lang ] = $clean;
				}
			}
		}
		return self::$table;
	}

	/**
	 * Base language code of a tag such as "de-AT" or "pt_PT", or ''.
	 *
	 * @param mixed $tag Language tag.
	 * @return string
	 */
	public static function base( $tag ) {
		if ( ! is_string( $tag ) ) {
			return '';
		}
		$parts = preg_split( '/[-_]/', strtolower( trim( $tag ) ) );
		$base  = is_array( $parts ) && isset( $parts[0] ) ? $parts[0] : '';
		return 1 === preg_match( '/^[a-z]{2,3}$/', $base ) ? $base : '';
	}

	/**
	 * Language for a withdrawal: the form's language when Shopproof has it, else the current
	 * page or site language when Shopproof has that, else '' (WordPress translation).
	 *
	 * @param array<string,mixed> $data Withdrawal data.
	 * @return string
	 */
	public static function lang_for( array $data ) {
		$known = array_merge( array( 'en' ), array_keys( self::table() ) );
		$form  = self::base( isset( $data['lang'] ) ? $data['lang'] : '' );
		if ( in_array( $form, $known, true ) ) {
			return $form;
		}
		$site = self::base( function_exists( 'determine_locale' ) ? determine_locale() : get_locale() );
		return in_array( $site, $known, true ) ? $site : '';
	}

	/**
	 * The text in a language.
	 *
	 * @param string $english    The English text, as in the code.
	 * @param string $translated The WordPress translation of it (from __()), used for English and
	 *                           for anything the file does not have.
	 * @param string $lang       Language code from lang_for(), or '' for the WordPress translation.
	 * @return string
	 */
	public static function get( $english, $translated, $lang ) {
		if ( '' === $lang ) {
			return $translated;
		}
		if ( 'en' === $lang ) {
			// An English-speaking customer of a shop whose site language is another one.
			return $english;
		}
		$table = self::table();
		return isset( $table[ $lang ][ $english ] ) ? $table[ $lang ][ $english ] : $translated;
	}
}
