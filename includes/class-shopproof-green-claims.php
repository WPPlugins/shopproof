<?php
/**
 * Green claims check (Directive (EU) 2024/825, UCPD Annex I points 4a and 4c). Looks for the
 * Directive's own example words for generic environmental claims ("eco-friendly", "klimaneutral",
 * ...) in the titles and descriptions of the shop's products, in all 24 official EU languages,
 * and lists them on the Product pages tab as worth checking. Never a verdict: a claim can be fine
 * with a recognised label or with its details on the same page, which only a person can judge.
 *
 * A match is set aside (counted, not listed) when one of the three words before it says the
 * opposite, when the sentence is about disposal, or, for generic and broad claims, when the same
 * sentence gives a percentage or names a recognised ecolabel. Nothing is stored and nothing leaves
 * the site.
 *
 * The word lists in assets/notes/green-claims.json are built from packages/rules (a reviewed
 * rules update). The Shopify app and the Shopware plugin have the same logic and run the same test
 * cases (packages/widgets/test/green-claims-cases.json).
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Green claims check.
 */
class Shopproof_Green_Claims {

	const KINDS = array( 'generic', 'broad', 'offsetting' );

	/**
	 * Characters that end a word's stem and may change with gender or number. Same set as the
	 * JavaScript version.
	 */
	const VOWELS = 'aeiouyàáâãäåæèéêëìíîïòóôõöøùúûüýőűœăąęėįųūαεηιουωάέήίόύώаеиоуыэюяъьі';

	/**
	 * Longest text read per field, in characters.
	 */
	const MAX_TEXT = 20000;

	/**
	 * Characters before and after a match in the excerpt.
	 */
	const AROUND = 50;

	/**
	 * Loaded word lists.
	 *
	 * @var array{max_products:int,percent:string,labels:list<string>,languages:array<string,array{terms:list<array{text:string,kind:string}>,not:list<string>,disposal:list<string>}>}|null
	 */
	private static $data = null;

	/**
	 * Compiled terms, see compile().
	 *
	 * @var array{terms:list<array{lang:string,langs:list<string>,text:string,kind:string,re:string,start:string,length:int,index:int,not:list<string>,disposal:list<string>}>,by_start:array<string,list<int>>}|null
	 */
	private static $compiled = null;

	/**
	 * The word lists shipped with the plugin.
	 *
	 * @return array{max_products:int,percent:string,labels:list<string>,languages:array<string,array{terms:list<array{text:string,kind:string}>,not:list<string>,disposal:list<string>}>}
	 */
	public static function data() {
		if ( null === self::$data ) {
			$raw        = file_get_contents( SHOPPROOF_DIR . 'assets/notes/green-claims.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file shipped with the plugin.
			$decoded    = is_string( $raw ) ? json_decode( $raw, true ) : null;
			self::$data = self::typed( is_array( $decoded ) ? $decoded : array() );
		}
		return self::$data;
	}

	/**
	 * Word lists with checked types. A missing or broken file gives no terms, so the check says
	 * it could not run rather than "nothing found".
	 *
	 * @param array<mixed> $raw Decoded JSON.
	 * @return array{max_products:int,percent:string,labels:list<string>,languages:array<string,array{terms:list<array{text:string,kind:string}>,not:list<string>,disposal:list<string>}>}
	 */
	public static function typed( array $raw ) {
		$languages = array();
		if ( isset( $raw['languages'] ) && is_array( $raw['languages'] ) ) {
			foreach ( $raw['languages'] as $lang => $l ) {
				if ( ! is_string( $lang ) || ! is_array( $l ) ) {
					continue;
				}
				$terms = array();
				foreach ( isset( $l['terms'] ) && is_array( $l['terms'] ) ? $l['terms'] : array() as $t ) {
					if ( is_array( $t ) && isset( $t['text'], $t['kind'] ) && is_string( $t['text'] ) && '' !== trim( $t['text'] ) && in_array( $t['kind'], self::KINDS, true ) ) {
						$terms[] = array(
							'text' => $t['text'],
							'kind' => $t['kind'],
						);
					}
				}
				$languages[ $lang ] = array(
					'terms'    => $terms,
					'not'      => self::strings( $l['not'] ?? null ),
					'disposal' => self::strings( $l['disposal'] ?? null ),
				);
			}
		}//end if
		$specific = isset( $raw['specific'] ) && is_array( $raw['specific'] ) ? $raw['specific'] : array();
		return array(
			'max_products' => isset( $raw['max_products'] ) && is_numeric( $raw['max_products'] ) ? max( 1, (int) $raw['max_products'] ) : 250,
			'percent'      => isset( $specific['percent'] ) && is_string( $specific['percent'] ) ? $specific['percent'] : '\d\s?%',
			'labels'       => self::strings( $specific['labels'] ?? null ),
			'languages'    => $languages,
		);
	}

	/**
	 * Only the strings of a list.
	 *
	 * @param mixed $value Value.
	 * @return list<string>
	 */
	private static function strings( $value ) {
		$out = array();
		foreach ( is_array( $value ) ? $value : array() as $item ) {
			if ( is_string( $item ) && '' !== $item ) {
				$out[] = $item;
			}
		}
		return $out;
	}

	/**
	 * Characters of a string.
	 *
	 * @param string $text Text.
	 * @return list<string>
	 */
	private static function chars( $text ) {
		$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $chars ) ? $chars : array();
	}

	/**
	 * Lower case.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/**
	 * The text as the check reads it: NFC, typographic apostrophes and dashes as plain ones,
	 * "CO₂" as "CO2", every kind of space as a plain space. One character for one.
	 *
	 * @param mixed $text Text.
	 * @return string
	 */
	public static function prepare( $text ) {
		$t = is_string( $text ) ? $text : '';
		if ( '' !== $t && class_exists( 'Normalizer' ) ) {
			$n = Normalizer::normalize( $t, Normalizer::FORM_C );
			$t = is_string( $n ) ? $n : $t;
		}
		if ( function_exists( 'mb_substr' ) && mb_strlen( $t, 'UTF-8' ) > self::MAX_TEXT ) {
			$t = mb_substr( $t, 0, self::MAX_TEXT, 'UTF-8' );
		}
		$t = (string) preg_replace( '/[\x{2018}\x{2019}\x{02bc}`\x{00b4}]/u', "'", $t );
		$t = (string) preg_replace( '/[\x{2010}-\x{2015}\x{2212}]/u', '-', $t );
		$t = str_replace( "\u{2082}", '2', $t );
		return (string) preg_replace( '/[\t\r\f\v\x{00a0}\x{2000}-\x{200a}\x{202f}\x{205f}\x{3000}\x{feff}]/u', ' ', $t );
	}

	/**
	 * The pattern for one word of a term: words of five or more letters may take an ending.
	 *
	 * @param string $word Lower case word.
	 * @return string
	 */
	private static function word_pattern( $word ) {
		if ( 'co2' === $word ) {
			return 'co\s?2';
		}
		$letters = self::chars( $word );
		if ( count( $letters ) < 5 ) {
			return preg_quote( $word, '/' );
		}
		$last = $letters[ count( $letters ) - 1 ];
		$stem = false !== strpos( self::VOWELS, $last ) ? implode( '', array_slice( $letters, 0, -1 ) ) : $word;
		return preg_quote( $stem, '/' ) . '\p{L}{0,4}';
	}

	/**
	 * The pattern for a term: its words in order, with or without a space or hyphen between them.
	 *
	 * @param string $text Term.
	 * @return string Without delimiters.
	 */
	public static function term_pattern( $text ) {
		$words = preg_split( '/[\s-]+/u', self::lower( self::prepare( $text ) ), -1, PREG_SPLIT_NO_EMPTY );
		$parts = array_map( array( __CLASS__, 'word_pattern' ), is_array( $words ) ? $words : array() );
		return '(?<![\p{L}\p{N}])' . implode( '[\s-]?', $parts ) . '(?![\p{L}\p{N}])';
	}

	/**
	 * The first one to three letters of a term, lower case, for the quick pre-check.
	 *
	 * @param string $text Term.
	 * @return string
	 */
	public static function term_start( $text ) {
		$words = preg_split( '/[^\p{L}\p{N}]+/u', self::lower( self::prepare( $text ) ), -1, PREG_SPLIT_NO_EMPTY );
		$first = is_array( $words ) && isset( $words[0] ) ? $words[0] : '';
		if ( 0 === strpos( $first, 'co2' ) ) {
			return 'co';
		}
		return implode( '', array_slice( self::chars( $first ), 0, 3 ) );
	}

	/**
	 * The first one, two and three letters of every word in a text, lower case.
	 *
	 * @param string $text Text.
	 * @return array<string,true>
	 */
	public static function word_starts( $text ) {
		$out   = array();
		$words = preg_split( '/[^\p{L}\p{N}]+/u', self::lower( $text ), -1, PREG_SPLIT_NO_EMPTY );
		foreach ( is_array( $words ) ? $words : array() as $w ) {
			$chars = self::chars( $w );
			$max   = min( 3, count( $chars ) );
			for ( $n = 1; $n <= $max; $n++ ) {
				$out[ implode( '', array_slice( $chars, 0, $n ) ) ] = true;
			}
		}
		return $out;
	}

	/**
	 * The terms compiled once: one entry per pattern, longest first. The same word in more than
	 * one language is checked once, with the opposite words and disposal stems of all of them.
	 *
	 * @param array{max_products:int,percent:string,labels:list<string>,languages:array<string,array{terms:list<array{text:string,kind:string}>,not:list<string>,disposal:list<string>}>}|null $data Word lists, default the shipped ones.
	 * @return array{terms:list<array{lang:string,langs:list<string>,text:string,kind:string,re:string,start:string,length:int,index:int,not:list<string>,disposal:list<string>}>,by_start:array<string,list<int>>}
	 */
	public static function compile( $data = null ) {
		if ( null === $data && null !== self::$compiled ) {
			return self::$compiled;
		}
		$lists      = null === $data ? self::data() : $data;
		$by_pattern = array();
		$index      = 0;
		foreach ( $lists['languages'] as $lang => $l ) {
			foreach ( $l['terms'] as $t ) {
				$source = self::term_pattern( $t['text'] );
				if ( isset( $by_pattern[ $source ] ) ) {
					$by_pattern[ $source ]['langs'][]  = (string) $lang;
					$by_pattern[ $source ]['not']      = array_merge( $by_pattern[ $source ]['not'], $l['not'] );
					$by_pattern[ $source ]['disposal'] = array_merge( $by_pattern[ $source ]['disposal'], $l['disposal'] );
					continue;
				}
				$by_pattern[ $source ] = array(
					'lang'     => (string) $lang,
					'langs'    => array( (string) $lang ),
					'text'     => $t['text'],
					'kind'     => $t['kind'],
					're'       => '/' . $source . '/iu',
					'start'    => self::term_start( $t['text'] ),
					'length'   => count( self::chars( $t['text'] ) ),
					'index'    => $index++,
					'not'      => $l['not'],
					'disposal' => $l['disposal'],
				);
			}//end foreach
		}//end foreach
		$terms = array_values( $by_pattern );
		usort(
			$terms,
			static function ( $a, $b ) {
				return array( $b['length'], $a['lang'], $a['index'] ) <=> array( $a['length'], $b['lang'], $b['index'] );
			}
		);
		$by_start = array();
		foreach ( $terms as $i => $t ) {
			$by_start[ $t['start'] ][] = $i;
		}
		$out = array(
			'terms'    => $terms,
			'by_start' => $by_start,
		);
		if ( null === $data ) {
			self::$compiled = $out;
		}
		return $out;
	}

	/**
	 * Sentences of a text: split at line breaks and after . ! ? ; followed by a space.
	 *
	 * @param string $text Prepared text.
	 * @return list<string>
	 */
	public static function sentences( $text ) {
		$out   = array();
		$parts = preg_split( '/\n+|(?<=[.!?;])\s+/u', $text );
		foreach ( is_array( $parts ) ? $parts : array() as $s ) {
			$s = trim( (string) preg_replace( '/ {2,}/', ' ', $s ) );
			if ( '' !== $s ) {
				$out[] = $s;
			}
		}
		return $out;
	}

	/**
	 * The three words before a byte position, lower case, without punctuation.
	 *
	 * @param string $sentence Sentence.
	 * @param int    $offset   Byte offset.
	 * @return list<string>
	 */
	private static function words_before( $sentence, $offset ) {
		$words = preg_split( '/\s+/u', self::lower( substr( $sentence, 0, $offset ) ), -1, PREG_SPLIT_NO_EMPTY );
		$out   = array();
		foreach ( is_array( $words ) ? $words : array() as $w ) {
			$w = (string) preg_replace( '/^[^\p{L}\p{N}\']+|[^\p{L}\p{N}\']+$/u', '', $w );
			if ( '' !== $w ) {
				$out[] = $w;
			}
		}
		return array_slice( $out, -3 );
	}

	/**
	 * A short excerpt around a match, cut at word boundaries, with "..." where it was cut.
	 *
	 * @param string $sentence Sentence.
	 * @param int    $start    Byte offset of the match.
	 * @param int    $end      Byte offset after the match.
	 * @return string
	 */
	public static function excerpt( $sentence, $start, $end ) {
		$chars = self::chars( $sentence );
		$len   = count( $chars );
		$from  = count( self::chars( substr( $sentence, 0, $start ) ) );
		$to    = $from + count( self::chars( substr( $sentence, $start, $end - $start ) ) );
		$a     = max( 0, $from - self::AROUND );
		$b     = min( $len, $to + self::AROUND );
		if ( $a > 0 ) {
			$space = self::index_of( $chars, $a );
			$a     = -1 !== $space && $space < $from ? $space + 1 : $from;
		}
		if ( $b < $len ) {
			$space = self::last_index_of( $chars, $b );
			$b     = $space >= $to ? $space : $to;
		}
		return ( $a > 0 ? '...' : '' ) . trim( implode( '', array_slice( $chars, $a, $b - $a ) ) ) . ( $b < $len ? '...' : '' );
	}

	/**
	 * First space at or after a position, or -1.
	 *
	 * @param list<string> $chars Characters.
	 * @param int          $from  Position.
	 * @return int
	 */
	private static function index_of( $chars, $from ) {
		$count = count( $chars );
		for ( $i = $from; $i < $count; $i++ ) {
			if ( ' ' === $chars[ $i ] ) {
				return $i;
			}
		}
		return -1;
	}

	/**
	 * Last space at or before a position, or -1.
	 *
	 * @param list<string> $chars Characters.
	 * @param int          $from  Position.
	 * @return int
	 */
	private static function last_index_of( $chars, $from ) {
		for ( $i = min( $from, count( $chars ) - 1 ); $i >= 0; $i-- ) {
			if ( ' ' === $chars[ $i ] ) {
				return $i;
			}
		}
		return -1;
	}

	/**
	 * Green claims in one text.
	 *
	 * @param mixed                                                                                                                                                                            $text Plain text.
	 * @param array{max_products:int,percent:string,labels:list<string>,languages:array<string,array{terms:list<array{text:string,kind:string}>,not:list<string>,disposal:list<string>}>}|null $data Word lists, default the shipped ones.
	 * @return array{found:list<array{term:string,kind:string,langs:list<string>,excerpt:string}>,aside:array{not:int,disposal:int,specific:int}}
	 */
	public static function scan_text( $text, $data = null ) {
		$lists    = null === $data ? self::data() : $data;
		$compiled = self::compile( $data );
		$found    = array();
		$aside    = array(
			'not'      => 0,
			'disposal' => 0,
			'specific' => 0,
		);
		$seen     = array();
		foreach ( self::sentences( self::prepare( $text ) ) as $sentence ) {
			// Only the terms that start like a word of the sentence, in the usual order.
			$candidates = array();
			foreach ( array_keys( self::word_starts( $sentence ) ) as $w ) {
				foreach ( $compiled['by_start'][ $w ] ?? array() as $i ) {
					$candidates[ $i ] = true;
				}
			}
			if ( array() === $candidates ) {
				continue;
			}
			ksort( $candidates );
			$lower    = self::lower( $sentence );
			$specific = 1 === preg_match( '/' . str_replace( '/', '\/', $lists['percent'] ) . '/iu', $sentence );
			foreach ( $lists['labels'] as $label ) {
				$specific = $specific || false !== strpos( $lower, $label );
			}
			$taken = array();
			foreach ( array_keys( $candidates ) as $i ) {
				$t = $compiled['terms'][ $i ];
				if ( ! preg_match_all( $t['re'], $sentence, $matches, PREG_OFFSET_CAPTURE ) ) {
					continue;
				}
				foreach ( $matches[0] as $m ) {
					$start = (int) $m[1];
					$end   = $start + strlen( $m[0] );
					foreach ( $taken as $x ) {
						if ( $start < $x['end'] && $end > $x['start'] ) {
							continue 2;
						}
					}
					$taken[] = array(
						'start' => $start,
						'end'   => $end,
						'i'     => $i,
					);
				}
			}
			usort(
				$taken,
				static function ( $a, $b ) {
					return $a['start'] <=> $b['start'];
				}
			);
			foreach ( $taken as $x ) {
				$t = $compiled['terms'][ $x['i'] ];
				if ( array() !== array_intersect( self::words_before( $sentence, $x['start'] ), $t['not'] ) ) {
					++$aside['not'];
				} elseif ( self::contains_any( $lower, $t['disposal'] ) ) {
					++$aside['disposal'];
				} elseif ( $specific && 'offsetting' !== $t['kind'] ) {
					++$aside['specific'];
				} elseif ( ! isset( $seen[ $t['text'] ] ) ) {
					$seen[ $t['text'] ] = true;
					$found[]            = array(
						'term'    => (string) $t['text'],
						'kind'    => (string) $t['kind'],
						'langs'   => $t['langs'],
						'excerpt' => self::excerpt( $sentence, $x['start'], $x['end'] ),
					);
				}
			}
		}//end foreach
		return array(
			'found' => $found,
			'aside' => $aside,
		);
	}

	/**
	 * Whether a lower case text contains any of the stems.
	 *
	 * @param string       $lower Lower case text.
	 * @param list<string> $stems Stems.
	 * @return bool
	 */
	private static function contains_any( $lower, $stems ) {
		foreach ( $stems as $stem ) {
			if ( false !== strpos( $lower, self::lower( $stem ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Green claims in a list of products.
	 *
	 * @param list<array{id:int|string,title:string,text:string}>                                                                                                                              $products Title and plain-text description.
	 * @param array{max_products:int,percent:string,labels:list<string>,languages:array<string,array{terms:list<array{text:string,kind:string}>,not:list<string>,disposal:list<string>}>}|null $data     Word lists, default the shipped ones.
	 * @return array{checked:int,products:list<array{id:int|string,title:string,found:list<array{term:string,kind:string,langs:list<string>,field:string,excerpt:string}>}>,aside:array{not:int,disposal:int,specific:int}}
	 */
	public static function scan_products( array $products, $data = null ) {
		$lists   = null === $data ? self::data() : $data;
		$out     = array();
		$aside   = array(
			'not'      => 0,
			'disposal' => 0,
			'specific' => 0,
		);
		$checked = 0;
		foreach ( $products as $p ) {
			if ( $checked >= $lists['max_products'] ) {
				break;
			}
			++$checked;
			$found = array();
			$terms = array();
			foreach ( array(
				'title'       => $p['title'],
				'description' => $p['text'],
			) as $field => $text ) {
				$r = self::scan_text( $text, $data );
				foreach ( $r['aside'] as $k => $n ) {
					$aside[ $k ] += $n;
				}
				foreach ( $r['found'] as $f ) {
					if ( isset( $terms[ $f['term'] ] ) ) {
						continue;
					}
					$terms[ $f['term'] ] = true;
					$f['field']          = $field;
					$found[]             = $f;
				}
			}
			if ( array() !== $found ) {
				$out[] = array(
					'id'    => $p['id'],
					'title' => $p['title'],
					'found' => $found,
				);
			}
		}//end foreach
		return array(
			'checked'  => $checked,
			'products' => $out,
			'aside'    => $aside,
		);
	}

	/**
	 * Plain text of product HTML: line breaks for blocks, no shortcodes, tags or entities.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function plain( $html ) {
		$html = strip_shortcodes( $html );
		$html = (string) preg_replace( '/<br\s*\/?>|<\/(p|li|div|h[1-6]|tr|td|th|dd|dt)>/i', "\n", $html );
		return html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * The shop's most recently changed published products, as the check reads them.
	 *
	 * @return array{total:int,products:list<array{id:int,title:string,text:string}>}
	 */
	public static function products() {
		$max   = self::data()['max_products'];
		$query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => $max,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$out   = array();
		foreach ( is_array( $query->posts ) ? $query->posts : array() as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$out[] = array(
				'id'    => (int) $post->ID,
				'title' => html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES, 'UTF-8' ),
				'text'  => self::plain( $post->post_excerpt . "\n" . $post->post_content ),
			);
		}
		return array(
			'total'    => (int) $query->found_posts,
			'products' => $out,
		);
	}

	/**
	 * Run the check on the shop's products. Null when the word lists could not be read.
	 *
	 * @return array{total:int,checked:int,products:list<array{id:int|string,title:string,found:list<array{term:string,kind:string,langs:list<string>,field:string,excerpt:string}>}>,aside:array{not:int,disposal:int,specific:int}}|null
	 */
	public static function check() {
		if ( array() === self::compile()['terms'] ) {
			return null;
		}
		$products = self::products();
		$result   = self::scan_products( $products['products'] );
		return array( 'total' => $products['total'] ) + $result;
	}
}
