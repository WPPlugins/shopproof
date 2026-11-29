<?php
/**
 * Sales tactics check (decision 0055, rules EU-UC-01 and EU-UC-02). Names the shop's active
 * plugins whose main job is a countdown, a stock or limited-time claim, a recent sales pop up or
 * imported reviews, on the Product pages tab, as worth checking. Never a verdict: a timer with a
 * real end, a real stock count, pop ups from real orders and reviews with a clear note on how
 * they are checked are all fine, and only the merchant knows.
 *
 * Reads only the list of active plugins. Nothing is stored and nothing leaves the site. The lists
 * in assets/notes/sales-tactics.json are built from packages/widgets/data/sales-tactics.json. The
 * Shopify app and the Shopware plugin have the same logic and run the same test cases
 * (packages/widgets/test/sales-tactics-cases.json).
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sales tactics check.
 */
class Shopproof_Sales_Tactics {

	const KINDS = array( 'urgency', 'social_proof', 'reviews' );

	/**
	 * Loaded lists.
	 *
	 * @var array{plugins:array<string,array{name:string,kind:string}>,patterns:array<string,string>}|null
	 */
	private static $data = null;

	/**
	 * The lists, read once. A missing or broken file gives no patterns, so the check says it
	 * could not run rather than "nothing found".
	 *
	 * @return array{plugins:array<string,array{name:string,kind:string}>,patterns:array<string,string>}
	 */
	public static function data() {
		if ( null === self::$data ) {
			$raw        = file_get_contents( SHOPPROOF_DIR . 'assets/notes/sales-tactics.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file shipped with the plugin.
			$decoded    = is_string( $raw ) ? json_decode( $raw, true ) : null;
			self::$data = self::typed( is_array( $decoded ) ? $decoded : array() );
		}
		return self::$data;
	}

	/**
	 * Lists with checked types, and one pattern per kind: whole words or phrases, any case, a
	 * space or hyphen between words. Same pattern as the JavaScript version.
	 *
	 * @param array<mixed> $raw Decoded JSON.
	 * @return array{plugins:array<string,array{name:string,kind:string}>,patterns:array<string,string>}
	 */
	public static function typed( array $raw ) {
		$plugins = array();
		foreach ( isset( $raw['woocommerce'] ) && is_array( $raw['woocommerce'] ) ? $raw['woocommerce'] : array() as $p ) {
			if ( is_array( $p ) && isset( $p['slug'], $p['name'], $p['kind'] ) && is_string( $p['slug'] ) && is_string( $p['name'] ) && in_array( $p['kind'], self::KINDS, true ) ) {
				$plugins[ $p['slug'] ] = array(
					'name' => $p['name'],
					'kind' => $p['kind'],
				);
			}
		}
		$patterns = array();
		$names    = isset( $raw['name_patterns'] ) && is_array( $raw['name_patterns'] ) ? $raw['name_patterns'] : array();
		foreach ( self::KINDS as $kind ) {
			$parts = array();
			foreach ( isset( $names[ $kind ] ) && is_array( $names[ $kind ] ) ? $names[ $kind ] : array() as $phrase ) {
				if ( is_string( $phrase ) && '' !== trim( $phrase ) ) {
					$parts[] = str_replace( array( '\\-', ' ' ), '[\\s-]?', preg_quote( self::nfc( $phrase ), '/' ) );
				}
			}
			if ( array() !== $parts ) {
				$patterns[ $kind ] = '/(?<![\\p{L}\\p{N}])(?:' . implode( '|', $parts ) . ')(?![\\p{L}\\p{N}])/iu';
			}
		}
		return array(
			'plugins'  => $plugins,
			'patterns' => $patterns,
		);
	}

	/**
	 * Text in NFC where PHP can do it.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function nfc( $text ) {
		if ( class_exists( 'Normalizer' ) ) {
			$n = Normalizer::normalize( $text, Normalizer::FORM_C );
			if ( is_string( $n ) ) {
				return $n;
			}
		}
		return $text;
	}

	/**
	 * The kind a plugin name suggests, or null.
	 *
	 * @param mixed $name Plugin name.
	 * @return string|null
	 */
	public static function kind_from_name( $name ) {
		$text = self::nfc( is_string( $name ) ? $name : '' );
		foreach ( self::data()['patterns'] as $kind => $re ) {
			if ( 1 === preg_match( $re, $text ) ) {
				return $kind;
			}
		}
		return null;
	}

	/**
	 * Known plugins among the given ones: the listed slugs first, then the names.
	 *
	 * @param array<mixed> $plugins List of array{slug?:string,name?:string}.
	 * @return list<array{id:string,name:string,kind:string}>
	 */
	public static function find( array $plugins ) {
		$known = self::data()['plugins'];
		$found = array();
		foreach ( $plugins as $p ) {
			if ( ! is_array( $p ) ) {
				continue;
			}
			$slug = isset( $p['slug'] ) && is_string( $p['slug'] ) ? strtolower( $p['slug'] ) : '';
			$name = isset( $p['name'] ) && is_string( $p['name'] ) ? $p['name'] : '';
			if ( '' !== $slug && isset( $known[ $slug ] ) ) {
				$found[] = array(
					'id'   => $slug,
					'name' => $known[ $slug ]['name'],
					'kind' => $known[ $slug ]['kind'],
				);
				continue;
			}
			$kind = self::kind_from_name( $name );
			if ( null !== $kind ) {
				$found[] = array(
					'id'   => '' !== $slug ? $slug : $name,
					'name' => $name,
					'kind' => $kind,
				);
			}
		}//end foreach
		return $found;
	}

	/**
	 * The site's active plugins (site and network wide), as slug and name.
	 *
	 * @return list<array{slug:string,name:string}>
	 */
	public static function active_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$active = get_option( 'active_plugins', array() );
		$active = is_array( $active ) ? $active : array();
		if ( is_multisite() ) {
			$network = get_site_option( 'active_sitewide_plugins', array() );
			$active  = array_merge( $active, is_array( $network ) ? array_keys( $network ) : array() );
		}
		$active = array_filter(
			$active,
			static function ( $file ) {
				return is_string( $file ) && '' !== $file;
			}
		);
		$all    = get_plugins();
		$list   = array();
		foreach ( array_unique( $active ) as $file ) {
			$dir    = dirname( $file );
			$slug   = '.' === $dir ? basename( $file, '.php' ) : $dir;
			$name   = isset( $all[ $file ]['Name'] ) && is_string( $all[ $file ]['Name'] ) ? $all[ $file ]['Name'] : '';
			$list[] = array(
				'slug' => $slug,
				'name' => $name,
			);
		}
		return $list;
	}

	/**
	 * Run the check. Null when the lists that come with the plugin could not be read: the tab then
	 * says "Not checked", never "nothing found".
	 *
	 * @return array{checked:int,found:list<array{id:string,name:string,kind:string}>}|null
	 */
	public static function check() {
		if ( array() === self::data()['patterns'] ) {
			return null;
		}
		$plugins = self::active_plugins();
		return array(
			'checked' => count( $plugins ),
			'found'   => self::find( $plugins ),
		);
	}
}
