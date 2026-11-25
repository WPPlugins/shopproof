<?php
/**
 * Hazard labelling for hazardous chemicals sold online (CLP Regulation (EC) No 1272/2008, Art. 48a:
 * the offer shows the label elements clearly and visibly). The shop enters pictograms, the signal
 * word and statement codes per product; this class turns them into the official texts in the
 * shopper's language from assets/hazards/hazards.json, built from the reviewed rules data.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hazard codes, official texts and pictograms.
 */
class Shopproof_Hazards {

	const PICTOGRAMS = array( 'GHS01', 'GHS02', 'GHS03', 'GHS04', 'GHS05', 'GHS06', 'GHS07', 'GHS08', 'GHS09' );

	const SIGNAL_WORDS = array( 'danger', 'warning' );

	/**
	 * Page languages with the official hazard texts and the shop note texts (assets/hazards and
	 * assets/notes/texts.json).
	 */
	const LANGUAGES = array( 'en', 'de', 'fr', 'it', 'nl', 'es', 'pl', 'sv', 'da', 'fi', 'pt', 'hu', 'el' );

	/**
	 * Label languages outside the EU editions of CLP: official texts for some codes only (Norwegian,
	 * from Norway's EEA texts). A label that needs a code without one is shown in English as a whole.
	 */
	const PARTIAL_LANGUAGES = array( 'nb' );

	/**
	 * Page languages that read the Norwegian (bokmål) label texts: bokmål, nynorsk and plain "no".
	 */
	const NORWEGIAN = array( 'nb', 'nn', 'no' );

	/**
	 * Parsed assets/hazards/hazards.json, once per request.
	 *
	 * @var array{pictograms:array<string,array{file:string,name:array<string,string>}>,signal_words:array<string,array<string,string>>,hazard_statements:array<string,array<string,string>>,precautionary_statements:array<string,array<string,string>>,needs_own_text:list<string>}|null
	 */
	private static $data = null;

	/**
	 * Text by language (or by code) from decoded JSON: string keys and string values only.
	 *
	 * @param mixed $value Decoded JSON value.
	 * @return array<string,string>
	 */
	private static function strings( $value ) {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $key => $text ) {
			if ( is_string( $key ) && is_string( $text ) ) {
				$out[ $key ] = $text;
			}
		}
		return $out;
	}

	/**
	 * A table of texts by code, then language.
	 *
	 * @param mixed $value Decoded JSON value.
	 * @return array<string,array<string,string>>
	 */
	private static function table( $value ) {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $code => $texts ) {
			if ( is_string( $code ) ) {
				$out[ $code ] = self::strings( $texts );
			}
		}
		return $out;
	}

	/**
	 * The hazard data shipped with the plugin.
	 *
	 * @return array{pictograms:array<string,array{file:string,name:array<string,string>}>,signal_words:array<string,array<string,string>>,hazard_statements:array<string,array<string,string>>,precautionary_statements:array<string,array<string,string>>,needs_own_text:list<string>}
	 */
	public static function data() {
		if ( null !== self::$data ) {
			return self::$data;
		}
		$decoded    = wp_json_file_decode( SHOPPROOF_DIR . 'assets/hazards/hazards.json', array( 'associative' => true ) );
		$decoded    = is_array( $decoded ) ? $decoded : array();
		$pictograms = array();
		foreach ( isset( $decoded['pictograms'] ) && is_array( $decoded['pictograms'] ) ? $decoded['pictograms'] : array() as $code => $entry ) {
			if ( is_string( $code ) && is_array( $entry ) && isset( $entry['file'] ) && is_string( $entry['file'] ) ) {
				$pictograms[ $code ] = array(
					'file' => $entry['file'],
					'name' => self::strings( isset( $entry['name'] ) ? $entry['name'] : array() ),
				);
			}
		}
		$own = array();
		foreach ( isset( $decoded['needs_own_text'] ) && is_array( $decoded['needs_own_text'] ) ? $decoded['needs_own_text'] : array() as $code ) {
			if ( is_string( $code ) ) {
				$own[] = $code;
			}
		}
		self::$data = array(
			'pictograms'               => $pictograms,
			'signal_words'             => self::table( isset( $decoded['signal_words'] ) ? $decoded['signal_words'] : array() ),
			'hazard_statements'        => self::table( isset( $decoded['hazard_statements'] ) ? $decoded['hazard_statements'] : array() ),
			'precautionary_statements' => self::table( isset( $decoded['precautionary_statements'] ) ? $decoded['precautionary_statements'] : array() ),
			'needs_own_text'           => $own,
		);
		return self::$data;
	}

	/**
	 * Language of the official texts: the page language when we have it, else the language of the
	 * shop's country, else English. Same choice as the take-back text.
	 *
	 * @return string
	 */
	public static function language() {
		$page = strtolower( substr( determine_locale(), 0, 2 ) );
		if ( in_array( $page, self::LANGUAGES, true ) ) {
			return $page;
		}
		$lang = (string) array_search( Shopproof_Settings::all()['country'], Shopproof_Settings::LANGUAGE_COUNTRY, true );
		return '' !== $lang ? $lang : 'en';
	}

	/**
	 * Language of the hazard label: Norwegian on a Norwegian page, else language().
	 *
	 * @return string
	 */
	public static function label_language() {
		$page = strtolower( substr( determine_locale(), 0, 2 ) );
		return in_array( $page, self::NORWEGIAN, true ) ? 'nb' : self::language();
	}

	/**
	 * Whether every official statement the label needs has a text in the language. Always true for
	 * the EU languages; for Norwegian false when a code has no official Norwegian text.
	 *
	 * @param array<string,string> $data Safety data of the product.
	 * @param string               $lang Language.
	 * @return bool
	 */
	public static function complete( array $data, $lang ) {
		if ( ! in_array( $lang, self::PARTIAL_LANGUAGES, true ) ) {
			return true;
		}
		foreach ( array( 'hazard_statements', 'precautionary_statements' ) as $group ) {
			$table = self::group( $group );
			foreach ( self::parse( isset( $data[ $group ] ) ? $data[ $group ] : '' ) as $line ) {
				if ( '' === $line['text'] && isset( $table[ $line['code'] ] ) && ! isset( $table[ $line['code'] ][ $lang ] ) ) {
					return false;
				}
			}
		}
		return true;
	}

	/**
	 * Pictogram codes from text such as "GHS02, ghs07": known codes only, in the official order.
	 *
	 * @param mixed $value Text, or a list of codes from the product editor's checkboxes.
	 * @return string Codes joined with ", ".
	 */
	public static function clean_pictograms( $value ) {
		if ( is_array( $value ) ) {
			$value = implode( ',', array_filter( $value, 'is_string' ) );
		}
		if ( ! is_string( $value ) ) {
			return '';
		}
		$given = strtoupper( (string) preg_replace( '/\s+/', '', $value ) );
		$codes = array();
		foreach ( self::PICTOGRAMS as $code ) {
			if ( false !== strpos( ',' . $given . ',', ',' . $code . ',' ) ) {
				$codes[] = $code;
			}
		}
		return implode( ', ', $codes );
	}

	/**
	 * The signal word key ('danger' or 'warning'), or '' when there is none.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function clean_signal( $value ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return in_array( $value, self::SIGNAL_WORDS, true ) ? $value : '';
	}

	/**
	 * Statement lines: "H225" or "EUH208: Contains linalool. May produce an allergic reaction.".
	 * Codes are written the official way (upper case, "+" without spaces, as in P305+P351+P338).
	 *
	 * @param string $raw Text, one statement per line.
	 * @return list<array{code:string,text:string}>
	 */
	public static function parse( $raw ) {
		$lines = preg_split( '/\r\n|\r|\n/', $raw );
		$out   = array();
		foreach ( false === $lines ? array() : $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$parts = explode( ':', $line, 2 );
			$code  = strtoupper( (string) preg_replace( '/\s*\+\s*/', '+', trim( $parts[0] ) ) );
			if ( ! preg_match( '/^(EUH\d{3}A?|H\d{3}[A-Za-z]{0,2}|P\d{3})(\+(EUH\d{3}A?|H\d{3}|P\d{3}))*$/', $code ) ) {
				// Not a code: the whole line is the shop's own text.
				$out[] = array(
					'code' => '',
					'text' => $line,
				);
				continue;
			}
			$out[] = array(
				'code' => $code,
				'text' => isset( $parts[1] ) ? trim( $parts[1] ) : '',
			);
		}
		return $out;
	}

	/**
	 * The statements to show, in a language: the shop's own text where given, else the official
	 * text. Lines that have neither are left out (problems() lists them for the shop).
	 *
	 * @param string $raw   Text, one statement per line.
	 * @param string $group 'hazard_statements' or 'precautionary_statements'.
	 * @param string $lang  Language.
	 * @return list<array{code:string,text:string}>
	 */
	public static function statements( $raw, $group, $lang ) {
		$table = self::group( $group );
		$out   = array();
		foreach ( self::parse( $raw ) as $line ) {
			$text = $line['text'];
			if ( '' === $text && isset( $table[ $line['code'] ] ) ) {
				$texts = $table[ $line['code'] ];
				$text  = isset( $texts[ $lang ] ) ? $texts[ $lang ] : ( isset( $texts['en'] ) ? $texts['en'] : '' );
			}
			if ( '' !== $text ) {
				$out[] = array(
					'code' => $line['code'],
					'text' => $text,
				);
			}
		}
		return $out;
	}

	/**
	 * Official texts of one group, by code then language.
	 *
	 * @param string $group 'hazard_statements' or 'precautionary_statements'.
	 * @return array<string,array<string,string>>
	 */
	private static function group( $group ) {
		$data = self::data();
		return 'precautionary_statements' === $group ? $data['precautionary_statements'] : $data['hazard_statements'];
	}

	/**
	 * Lines the storefront cannot show, with the reason, for the product editor.
	 *
	 * @param string $raw   Text, one statement per line.
	 * @param string $group 'hazard_statements' or 'precautionary_statements'.
	 * @return list<string>
	 */
	public static function problems( $raw, $group ) {
		$data     = self::data();
		$problems = array();
		foreach ( self::parse( $raw ) as $line ) {
			if ( '' === $line['code'] || '' !== $line['text'] || isset( self::group( $group )[ $line['code'] ] ) ) {
				continue;
			}
			$problems[] = in_array( $line['code'], $data['needs_own_text'], true )
				/* translators: 1: statement code, for example P280, 2: example line */
				? sprintf( __( '%1$s needs your own words (it has a choice or a blank), for example "%2$s".', 'shopproof' ), $line['code'], $line['code'] . ': ...' )
				/* translators: %s: statement code */
				: sprintf( __( 'We do not know the code %s. Check it on the label, or write your own words after a colon.', 'shopproof' ), $line['code'] );
		}
		return $problems;
	}

	/**
	 * The hazard part of the storefront element's JSON, or null when the product has none.
	 *
	 * @param array<string,string> $data Safety data of the product.
	 * @param string               $lang Language.
	 * @return array{lang:string,pictograms:list<array{code:string,src:string,alt:string}>,signalWord:string,statements:list<array{code:string,text:string}>,precautions:list<array{code:string,text:string}>}|null
	 */
	public static function for_widget( array $data, $lang ) {
		// Never a label in two languages: Norwegian only when every official text has one.
		$lang       = self::complete( $data, $lang ) ? $lang : 'en';
		$table      = self::data();
		$pictograms = array();
		foreach ( explode( ',', self::clean_pictograms( isset( $data['hazard_pictograms'] ) ? $data['hazard_pictograms'] : '' ) ) as $code ) {
			$code = trim( $code );
			if ( '' === $code || ! isset( $table['pictograms'][ $code ] ) ) {
				continue;
			}
			$entry        = $table['pictograms'][ $code ];
			$file         = $entry['file'];
			$name         = isset( $entry['name'][ $lang ] ) ? $entry['name'][ $lang ] : $code;
			$pictograms[] = array(
				'code' => $code,
				'src'  => plugins_url( 'assets/hazards/' . $file, SHOPPROOF_FILE ),
				// The official symbol name in the shopper's language, from Annex V of CLP.
				'alt'  => $name . ' (' . $code . ')',
			);
		}
		$signal = self::clean_signal( isset( $data['hazard_signal'] ) ? $data['hazard_signal'] : '' );
		$word   = '' !== $signal && isset( $table['signal_words'][ $signal ][ $lang ] ) ? $table['signal_words'][ $signal ][ $lang ] : '';
		$hs     = self::statements( isset( $data['hazard_statements'] ) ? $data['hazard_statements'] : '', 'hazard_statements', $lang );
		$ps     = self::statements( isset( $data['precautionary_statements'] ) ? $data['precautionary_statements'] : '', 'precautionary_statements', $lang );
		if ( array() === $pictograms && '' === $word && array() === $hs && array() === $ps ) {
			return null;
		}
		return array(
			'lang'        => $lang,
			'pictograms'  => $pictograms,
			'signalWord'  => $word,
			'statements'  => $hs,
			'precautions' => $ps,
		);
	}

	/**
	 * Pictogram names in English, for the product editor.
	 *
	 * @return array<string,string>
	 */
	public static function pictogram_names() {
		$names = array();
		foreach ( self::data()['pictograms'] as $code => $entry ) {
			$names[ $code ] = isset( $entry['name']['en'] ) ? $entry['name']['en'] : $code;
		}
		return $names;
	}
}
