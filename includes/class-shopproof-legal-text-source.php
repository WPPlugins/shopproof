<?php
/**
 * Where the withdrawal policy text comes from, when a legal text provider's plugin fills it
 * (decision 0048). Shopproof works alongside that plugin: it reads the page as published (see
 * Shopproof_Policy_Match), names the provider, and tells the merchant to fix a difference in
 * Shopproof's settings or with the provider, because the provider's plugin replaces edits on the
 * page. It never changes the provider's page or settings and contacts nobody.
 *
 * Known plugins (checked in their WordPress.org code, 24 Nov 2026):
 * - Händlerbund, "Haendlerbund API" (folder haendlerbund-api): writes each chosen document into
 *   a page on a daily sync (option haendlerbund_selected_page_ids, a map of document and
 *   language to page ID) or prints it with the [hb_api_doc] shortcode.
 * - IT-Recht Kanzlei, "Legal Texts Connector" (folder legal-texts-connector-it-recht-kanzlei):
 *   keeps the pushed text in its own options and prints it with [agb_revocation].
 * - janolaw, "janolaw AGB Hosting" (folder janolaw-agb-hosting): creates a page with
 *   [janolaw_widerrufsbelehrung] (or a language variant such as _de) and keeps its ID in the
 *   option janolaw_widerruf_page_id; the text is fetched when the page is shown.
 * - avalex (folder avalex): prints the text with [avalex_de_widerrufsbelehrung] and the other
 *   languages' variants.
 * - getLaw (folder getlaw-wp-api-client): prints the text with [getlaw text='widerruf'].
 * eRecht24's plugin has imprint and privacy texts only, and Protected Shops and Trusted Shops
 * have no WooCommerce plugin, so they are not listed. A plugin that is not active is ignored.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Legal text source.
 */
class Shopproof_Legal_Text_Source {

	/** The provider's plugin writes into the page on each sync. */
	const SYNC = 'sync';

	/** The page prints the provider's text with a shortcode. */
	const SHORTCODE = 'shortcode';

	/**
	 * Known providers. "pages_option" holds the page IDs the plugin fills (a nested array or one
	 * ID), "pages_how" says how it fills them, and "shortcode" finds a page that prints the text.
	 *
	 * @return array<string,array{name:string,plugin:string,pages_option:string,pages_how:string,shortcode:string}>
	 */
	public static function providers() {
		return array(
			'haendlerbund' => array(
				'name'         => 'Händlerbund',
				'plugin'       => 'haendlerbund-api/',
				'pages_option' => 'haendlerbund_selected_page_ids',
				'pages_how'    => self::SYNC,
				'shortcode'    => '/\[hb_api_doc\b/',
			),
			'itrecht'      => array(
				'name'         => 'IT-Recht Kanzlei',
				'plugin'       => 'legal-texts-connector-it-recht-kanzlei/',
				'pages_option' => '',
				'pages_how'    => self::SHORTCODE,
				'shortcode'    => '/\[agb_revocation\b/',
			),
			'janolaw'      => array(
				'name'         => 'janolaw',
				'plugin'       => 'janolaw-agb-hosting/',
				'pages_option' => 'janolaw_widerruf_page_id',
				'pages_how'    => self::SHORTCODE,
				'shortcode'    => '/\[janolaw_widerrufsbelehrung/',
			),
			'avalex'       => array(
				'name'         => 'avalex',
				'plugin'       => 'avalex/',
				'pages_option' => '',
				'pages_how'    => self::SHORTCODE,
				'shortcode'    => '/\[avalex_[a-z]{2}_widerrufsbelehrung\b/',
			),
			'getlaw'       => array(
				'name'         => 'getLaw',
				'plugin'       => 'getlaw-wp-api-client/',
				'pages_option' => '',
				'pages_how'    => self::SHORTCODE,
				'shortcode'    => '/\[getlaw\b[^\]]*\btext\s*=\s*["\']?widerruf\b/i',
			),
		);
	}

	/**
	 * Is a plugin from this folder active (on the site or the network)?
	 *
	 * @param string $dir Plugin folder with a trailing slash.
	 * @return bool
	 */
	private static function plugin_active( $dir ) {
		$active = get_option( 'active_plugins', array() );
		$files  = is_array( $active ) ? $active : array();
		if ( function_exists( 'is_multisite' ) && is_multisite() ) {
			$network = get_site_option( 'active_sitewide_plugins', array() );
			$files   = array_merge( $files, is_array( $network ) ? array_keys( $network ) : array() );
		}
		foreach ( $files as $file ) {
			if ( is_string( $file ) && 0 === strpos( $file, $dir ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Page IDs a provider's plugin fills, from its saved choice of pages (a nested array or one ID).
	 *
	 * @param string $option Option name, empty when the plugin keeps no pages.
	 * @return list<int>
	 */
	private static function synced_pages( $option ) {
		$ids = array();
		if ( '' === $option ) {
			return $ids;
		}
		$raw = get_option( $option, array() );
		if ( is_numeric( $raw ) ) {
			$raw = array( $raw );
		}
		if ( ! is_array( $raw ) ) {
			return $ids;
		}
		array_walk_recursive(
			$raw,
			static function ( $value ) use ( &$ids ) {
				if ( is_numeric( $value ) && (int) $value > 0 ) {
					$ids[] = (int) $value;
				}
			}
		);
		return array_values( array_unique( $ids ) );
	}

	/**
	 * The provider behind a page, or null when no known provider fills it.
	 *
	 * @param int $page Page ID.
	 * @return array{id:string,name:string,how:string}|null
	 */
	public static function for_page( $page ) {
		$page = (int) $page;
		if ( $page <= 0 ) {
			return null;
		}
		foreach ( self::providers() as $id => $p ) {
			if ( ! self::plugin_active( $p['plugin'] ) ) {
				continue;
			}
			if ( in_array( $page, self::synced_pages( $p['pages_option'] ), true ) ) {
				return array(
					'id'   => $id,
					'name' => $p['name'],
					'how'  => $p['pages_how'],
				);
			}
			$post = get_post( $page );
			if ( $post instanceof WP_Post && 1 === preg_match( $p['shortcode'], (string) $post->post_content ) ) {
				return array(
					'id'   => $id,
					'name' => $p['name'],
					'how'  => self::SHORTCODE,
				);
			}
		}
		return null;
	}

	/**
	 * Published pages a provider's plugin fills, for the hint when no withdrawal policy page is
	 * chosen yet.
	 *
	 * @return array{name:string,pages:list<int>}|null
	 */
	public static function suggested_pages() {
		foreach ( self::providers() as $p ) {
			if ( ! self::plugin_active( $p['plugin'] ) ) {
				continue;
			}
			$pages = array_values(
				array_filter(
					self::synced_pages( $p['pages_option'] ),
					static function ( int $id ): bool {
						return 'publish' === get_post_status( $id );
					}
				)
			);
			if ( array() !== $pages ) {
				return array(
					'name'  => $p['name'],
					'pages' => $pages,
				);
			}
		}
		return null;
	}

	/**
	 * The line that names the source on the withdrawal options form.
	 *
	 * @param array{id:string,name:string,how:string} $source Source.
	 * @return string
	 */
	public static function line( array $source ) {
		if ( self::SYNC === $source['how'] ) {
			return sprintf(
				/* translators: %1$s: legal text provider, such as Händlerbund */
				__( 'This page is filled by the %1$s plugin, which replaces its text at each update. Shopproof reads it as published, so it sees their changes. If something below differs, change Shopproof\'s settings above or ask %1$s, not the page.', 'shopproof' ),
				$source['name']
			);
		}
		return sprintf(
			/* translators: %1$s: legal text provider, such as Händlerbund */
			__( 'This page shows the text of the %1$s plugin. Shopproof reads it as published, so it sees their changes. If something below differs, change Shopproof\'s settings above or ask %1$s.', 'shopproof' ),
			$source['name']
		);
	}
}
