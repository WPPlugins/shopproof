<?php
/**
 * Loads the admin translations that ship with the plugin (decision 0044).
 *
 * WordPress.org has no language packs for Shopproof: its volunteer teams do not take
 * AI-assisted translations. So the plugin brings its own files in languages/ for German,
 * French, Italian, Dutch, Spanish and Polish, and this class loads them for the language of
 * the screen (the user's language in the admin, the site language in the shop and in emails).
 *
 * Regional variants use the file of their language: de_AT uses de_DE, de_DE_formal has its own
 * build (formal WooCommerce page names), the Swiss locales use de_CH (written with "ss"), fr_BE uses fr_FR, nl_BE uses nl_NL, and so on.
 * A WordPress.org language pack, if one ever exists, comes first; our file fills its gaps.
 *
 * Shopper texts in the customer's own language still come from Shopproof_Shopper_Text.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bundled translations for Shopproof and Shopproof Pro.
 */
class Shopproof_I18n {

	/**
	 * Locales that have their own file, by language. The first one is the default.
	 */
	const FILES = array(
		'de' => array( 'de_DE', 'de_DE_formal', 'de_CH' ),
		'fr' => array( 'fr_FR' ),
		'it' => array( 'it_IT' ),
		'nl' => array( 'nl_NL' ),
		'es' => array( 'es_ES' ),
		'pl' => array( 'pl_PL' ),
	);

	/**
	 * Text domains and their languages folder, registered by each plugin.
	 *
	 * @var array<string,string>
	 */
	private static $domains = array();

	/**
	 * Hooks the loader for the free plugin.
	 */
	public static function init(): void {
		self::register( 'shopproof', SHOPPROOF_DIR . 'languages' );
		add_action( 'init', array( __CLASS__, 'load_all' ), 1 );
		add_action( 'change_locale', array( __CLASS__, 'switch_to' ) );
	}

	/**
	 * Adds a text domain whose files live in a plugin's languages folder.
	 *
	 * @param string $domain Text domain.
	 * @param string $dir    Folder with <domain>-<locale>.mo and .l10n.php files.
	 */
	public static function register( $domain, $dir ): void {
		self::$domains[ $domain ] = rtrim( $dir, '/\\' );
		if ( did_action( 'init' ) ) {
			self::load( $domain, self::current_locale() );
		}
	}

	/**
	 * Reloads every registered domain for the locale WordPress just switched to or back to (for
	 * example a customer email in the shop's language sent from an admin screen in another
	 * language). The new locale comes from the hook, because determine_locale() still returns
	 * the admin user's language in the admin.
	 *
	 * @param mixed $locale Locale passed by change_locale.
	 */
	public static function switch_to( $locale ): void {
		$locale = is_string( $locale ) && '' !== $locale ? $locale : self::current_locale();
		foreach ( array_keys( self::$domains ) as $domain ) {
			self::load( $domain, $locale );
		}
	}

	/**
	 * The language of the current screen: the switched locale while switch_to_locale() is in
	 * effect, otherwise determine_locale().
	 *
	 * @return string
	 */
	public static function current_locale() {
		if ( function_exists( 'is_locale_switched' ) && is_locale_switched() ) {
			return get_locale();
		}
		return determine_locale();
	}

	/**
	 * Loads every registered domain for the current language.
	 */
	public static function load_all(): void {
		$locale = self::current_locale();
		foreach ( array_keys( self::$domains ) as $domain ) {
			self::load( $domain, $locale );
		}
	}

	/**
	 * The bundled file locale for a WordPress locale, or '' for English and languages we do
	 * not ship.
	 *
	 * @param string $locale WordPress locale such as de_AT or pl_PL.
	 * @return string
	 */
	public static function file_locale( $locale ) {
		$lang = strtolower( substr( (string) $locale, 0, 2 ) );
		if ( ! isset( self::FILES[ $lang ] ) ) {
			return '';
		}
		$files = self::FILES[ $lang ];
		if ( 'de' === $lang && 0 === strpos( (string) $locale, 'de_CH' ) ) {
			return 'de_CH';
		}
		return in_array( $locale, $files, true ) ? $locale : $files[0];
	}

	/**
	 * Loads one domain for a locale: a WordPress.org language pack first, if there is one, then
	 * the bundled file for any text the pack does not have.
	 *
	 * @param string $domain Text domain.
	 * @param string $locale WordPress locale.
	 * @return bool Whether the bundled file was loaded.
	 */
	public static function load( $domain, $locale ) {
		if ( ! isset( self::$domains[ $domain ] ) ) {
			return false;
		}
		$filtered = apply_filters( 'plugin_locale', $locale, $domain );
		$locale   = is_string( $filtered ) ? $filtered : $locale;
		// Start clean, so a language switch (for example an email in the shop's language) does
		// not keep texts of the previous language. Reloadable: WordPress may still load a
		// language pack for a language we do not ship.
		unload_textdomain( $domain, true );
		$file = self::file_locale( $locale );
		if ( '' === $file ) {
			return false;
		}
		$mo = self::$domains[ $domain ] . '/' . $domain . '-' . $file . '.mo';
		if ( ! is_readable( $mo ) ) {
			return false;
		}
		$pack = WP_LANG_DIR . '/plugins/' . $domain . '-' . $locale . '.mo';
		if ( is_readable( $pack ) || is_readable( substr( $pack, 0, -3 ) . '.l10n.php' ) ) {
			load_textdomain( $domain, $pack, $locale );
		}
		// WordPress 6.5+ reads the .l10n.php file next to the .mo file when it exists.
		return load_textdomain( $domain, $mo, $locale );
	}
}
