<?php
/**
 * Withdrawal policy match check (decision 0039). Reads the shop's own withdrawal policy page (the
 * one chosen for the checkout policy box) and compares the withdrawal period and the contact email
 * in it with Shopproof's withdrawal options, so the form, the emails and the deadline clock say
 * the same as the policy. It works with any legal text provider, because it reads the page as
 * the shop publishes it. Nothing leaves the site.
 *
 * The patterns in assets/notes/policy-match.json are built from packages/widgets. The Shopify app
 * and the Shopware plugin have the same logic and run the same test cases.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Policy match check.
 */
class Shopproof_Policy_Match {

	const MATCH       = 'match';
	const DIFFERENT   = 'different';
	const NOT_FOUND   = 'not_found';
	const UNSURE      = 'unsure';
	const NOT_CHECKED = 'not_checked';
	const FOUND       = 'found';

	/**
	 * Unicode spaces turned into one plain space, the same set the JavaScript version uses.
	 */
	const SPACES = '/[\s\x{00a0}\x{2000}-\x{200a}\x{202f}\x{205f}\x{3000}\x{feff}]+/u';

	/**
	 * Loaded patterns.
	 *
	 * @var array{minLength:int,maxLength:int,numberWords:array<string,int>,days:list<string>,month:list<string>,email:string}|null
	 */
	private static $data = null;

	/**
	 * The patterns.
	 *
	 * @return array{minLength:int,maxLength:int,numberWords:array<string,int>,days:list<string>,month:list<string>,email:string}
	 */
	public static function data() {
		if ( null === self::$data ) {
			$raw        = file_get_contents( SHOPPROOF_DIR . 'assets/notes/policy-match.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file shipped with the plugin.
			$decoded    = is_string( $raw ) ? json_decode( $raw, true ) : null;
			self::$data = self::typed( is_array( $decoded ) ? $decoded : array() );
		}
		return self::$data;
	}

	/**
	 * Patterns with checked types and defaults.
	 *
	 * @param array<mixed> $raw Decoded JSON.
	 * @return array{minLength:int,maxLength:int,numberWords:array<string,int>,days:list<string>,month:list<string>,email:string}
	 */
	public static function typed( array $raw ) {
		$words = array();
		if ( isset( $raw['numberWords'] ) && is_array( $raw['numberWords'] ) ) {
			foreach ( $raw['numberWords'] as $word => $value ) {
				if ( is_string( $word ) && is_numeric( $value ) ) {
					$words[ $word ] = (int) $value;
				}
			}
		}
		return array(
			'minLength'   => isset( $raw['minLength'] ) && is_numeric( $raw['minLength'] ) ? (int) $raw['minLength'] : 200,
			'maxLength'   => isset( $raw['maxLength'] ) && is_numeric( $raw['maxLength'] ) ? (int) $raw['maxLength'] : 200000,
			'numberWords' => $words,
			'days'        => self::strings( $raw['days'] ?? null ),
			'month'       => self::strings( $raw['month'] ?? null ),
			'email'       => isset( $raw['email'] ) && is_string( $raw['email'] ) ? $raw['email'] : '[a-z0-9._%+-]+@[a-z0-9-]+(?:\.[a-z0-9-]+)*\.[a-z]{2,}',
		);
	}

	/**
	 * Only the strings of a list.
	 *
	 * @param mixed $values Value.
	 * @return list<string>
	 */
	private static function strings( $values ) {
		return is_array( $values ) ? array_values( array_filter( $values, 'is_string' ) ) : array();
	}

	/**
	 * Lower case, single spaces, number words as digits.
	 *
	 * @param string            $text Text.
	 * @param array<mixed>|null $data Patterns (tests pass their own).
	 * @return string
	 */
	public static function normalise( $text, $data = null ) {
		$data = null === $data ? self::data() : self::typed( $data );
		$t    = (string) $text;
		if ( class_exists( 'Normalizer' ) ) {
			$n = Normalizer::normalize( $t, Normalizer::FORM_C );
			$t = is_string( $n ) ? $n : $t;
		}
		$t = mb_strtolower( $t, 'UTF-8' );
		$t = str_replace( array( "\u{2018}", "\u{2019}" ), "'", $t );
		$t = trim( (string) preg_replace( self::SPACES, ' ', $t ) );
		if ( mb_strlen( $t, 'UTF-8' ) > $data['maxLength'] ) {
			$t = (string) mb_substr( $t, 0, $data['maxLength'], 'UTF-8' );
		}
		$words = array_keys( $data['numberWords'] );
		usort(
			$words,
			static function ( string $a, string $b ): int {
				return mb_strlen( $b, 'UTF-8' ) - mb_strlen( $a, 'UTF-8' );
			}
		);
		foreach ( $words as $word ) {
			$t = (string) preg_replace( '/\b' . $word . '\b/iu', (string) $data['numberWords'][ $word ], $t );
		}
		return $t;
	}

	/**
	 * Loaded online withdrawal sentence data.
	 *
	 * @var array{minPolicyWords:int,languages:array<string,array{copy:string,find:list<string>,variants:list<string>,policy_words:list<string>}>}|null
	 */
	private static $online = null;

	/**
	 * The online withdrawal sentence per language (rules EU-WD-02, DE-WD-02, AT-WD-02), built from
	 * packages/rules/data/strings/online-withdrawal-sentence.json.
	 *
	 * @param array<mixed>|null $raw Decoded JSON (tests pass their own).
	 * @return array{minPolicyWords:int,languages:array<string,array{copy:string,find:list<string>,variants:list<string>,policy_words:list<string>}>}
	 */
	public static function online_data( $raw = null ) {
		if ( null === $raw && null !== self::$online ) {
			return self::$online;
		}
		if ( null === $raw ) {
			$file = file_get_contents( SHOPPROOF_DIR . 'assets/notes/online-withdrawal.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file shipped with the plugin.
			$raw  = is_string( $file ) ? json_decode( $file, true ) : null;
			$raw  = is_array( $raw ) ? $raw : array();
		}
		$languages = array();
		foreach ( (array) ( $raw['languages'] ?? array() ) as $lang => $l ) {
			if ( ! is_string( $lang ) || ! is_array( $l ) || ! isset( $l['copy'] ) || ! is_string( $l['copy'] ) ) {
				continue;
			}
			$languages[ $lang ] = array(
				'copy'         => $l['copy'],
				'find'         => self::strings( $l['find'] ?? null ),
				'variants'     => self::strings( $l['variants'] ?? null ),
				'policy_words' => self::strings( $l['policy_words'] ?? null ),
			);
		}
		$out = array(
			'minPolicyWords' => isset( $raw['minPolicyWords'] ) && is_numeric( $raw['minPolicyWords'] ) ? (int) $raw['minPolicyWords'] : 2,
			'languages'      => $languages,
		);
		if ( func_num_args() === 0 ) {
			self::$online = $out;
		}
		return $out;
	}

	/**
	 * Does the policy say that the withdrawal function exists (the online withdrawal sentence of
	 * the model instructions, or another wording that names the function)? Found, not found (only
	 * for a withdrawal policy in a language the check knows well) or not checked.
	 *
	 * @param string            $text Plain text of the policy (HTML removed).
	 * @param array<mixed>|null $data Sentence data (tests pass their own).
	 * @return array{status:string,lang:string|null,reason:string|null}
	 */
	public static function online( $text, $data = null ) {
		$data = null === $data ? self::online_data() : self::online_data( $data );
		$t    = self::normalise( $text );
		if ( mb_strlen( $t, 'UTF-8' ) < self::data()['minLength'] ) {
			return array(
				'status' => self::NOT_CHECKED,
				'lang'   => null,
				'reason' => 'short',
			);
		}
		foreach ( $data['languages'] as $lang => $l ) {
			foreach ( $l['find'] as $part ) {
				if ( '' !== $part && false !== strpos( $t, $part ) ) {
					return array(
						'status' => self::FOUND,
						'lang'   => $lang,
						'reason' => null,
					);
				}
			}
			foreach ( $l['variants'] as $source ) {
				if ( preg_match( '/' . $source . '/iu', $t ) ) {
					return array(
						'status' => self::FOUND,
						'lang'   => $lang,
						'reason' => null,
					);
				}
			}
		}
		$best = null;
		$most = 0;
		foreach ( $data['languages'] as $lang => $l ) {
			$n = 0;
			foreach ( $l['policy_words'] as $word ) {
				$n += substr_count( $t, $word );
			}
			if ( $n > $most ) {
				$most = $n;
				$best = $lang;
			}
		}
		if ( null !== $best && $most >= $data['minPolicyWords'] ) {
			return array(
				'status' => self::NOT_FOUND,
				'lang'   => $best,
				'reason' => null,
			);
		}
		return array(
			'status' => self::NOT_CHECKED,
			'lang'   => null,
			'reason' => 'language',
		);
	}

	/**
	 * The official sentence to copy into the policy, with the address of the withdrawal page.
	 * English when the language is not in the data.
	 *
	 * @param string            $lang Language code (de, de_AT and de-AT all read as de).
	 * @param string            $url  Address of the withdrawal page.
	 * @param array<mixed>|null $data Sentence data (tests pass their own).
	 * @return string
	 */
	public static function online_sentence( $lang, $url, $data = null ) {
		$data = null === $data ? self::online_data() : self::online_data( $data );
		$code = strtolower( substr( (string) $lang, 0, 2 ) );
		$l    = $data['languages'][ $code ] ?? ( $data['languages']['en'] ?? null );
		if ( null === $l ) {
			return '';
		}
		$url = trim( (string) $url );
		return str_replace( '{url}', '' !== $url ? $url : '[URL]', $l['copy'] );
	}

	/**
	 * Compare a policy text with the settings.
	 *
	 * @param string            $text     Plain text of the policy (HTML removed).
	 * @param array<mixed>      $settings Keys days (int) and emails (list of addresses withdrawals go to).
	 * @param array<mixed>|null $data     Patterns (tests pass their own).
	 * @return array{checked:bool,period:array{status:string,found:list<int>,month:bool},email:array{status:string,found:list<string>}}
	 */
	public static function match( $text, array $settings, $data = null ) {
		$data = null === $data ? self::data() : self::typed( $data );
		$t    = self::normalise( $text, $data );
		if ( mb_strlen( $t, 'UTF-8' ) < $data['minLength'] ) {
			return array(
				'checked' => false,
				'period'  => array(
					'status' => self::NOT_CHECKED,
					'found'  => array(),
					'month'  => false,
				),
				'email'   => array(
					'status' => self::NOT_CHECKED,
					'found'  => array(),
				),
			);
		}
		$days = array();
		foreach ( $data['days'] as $source ) {
			if ( preg_match_all( '/' . $source . '/iu', $t, $m ) ) {
				foreach ( $m[1] as $n ) {
					if ( (int) $n > 0 ) {
						$days[ (int) $n ] = true;
					}
				}
			}
		}
		$days = array_keys( $days );
		sort( $days );
		$month = false;
		foreach ( $data['month'] as $source ) {
			if ( preg_match( '/' . $source . '/iu', $t ) ) {
				$month = true;
				break;
			}
		}
		if ( array() === $days && ! $month ) {
			$period = self::NOT_FOUND;
		} elseif ( 1 === count( $days ) && ! $month ) {
			$ours_days = isset( $settings['days'] ) && is_numeric( $settings['days'] ) ? (int) $settings['days'] : 0;
			$period    = $ours_days === $days[0] ? self::MATCH : self::DIFFERENT;
		} else {
			$period = self::UNSURE;
		}

		$found = array();
		if ( preg_match_all( '/' . $data['email'] . '/iu', $t, $m ) ) {
			$found = array_values( array_unique( $m[0] ) );
		}
		$ours = array();
		foreach ( (array) ( $settings['emails'] ?? array() ) as $address ) {
			$address = is_string( $address ) ? strtolower( trim( $address ) ) : '';
			if ( '' !== $address ) {
				$ours[] = $address;
			}
		}
		if ( array() === $found ) {
			$email = self::NOT_FOUND;
		} elseif ( array() === $ours ) {
			$email = self::UNSURE;
		} else {
			$email = array() !== array_intersect( $found, $ours ) ? self::MATCH : self::DIFFERENT;
		}

		return array(
			'checked' => true,
			'period'  => array(
				'status' => $period,
				'found'  => $days,
				'month'  => $month,
			),
			'email'   => array(
				'status' => $email,
				'found'  => $found,
			),
		);
	}

	/**
	 * Plain text of a page as visitors see it: blocks and shortcodes run (legal text plugins
	 * often fill the page from a shortcode), then the HTML is removed.
	 *
	 * @param int $page Page ID.
	 * @return string
	 */
	public static function page_text( $page ) {
		$post = get_post( $page );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}
		$html = (string) $post->post_content;
		if ( function_exists( 'do_blocks' ) ) {
			$html = do_blocks( $html );
		}
		$html = do_shortcode( $html );
		$text = wp_strip_all_tags( str_replace( '<', ' <', $html ) );
		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * The check for this shop: the chosen policy page, compared with the withdrawal options.
	 *
	 * @return array{page:int,url:string,days:int,email:string,result:array{checked:bool,period:array{status:string,found:list<int>,month:bool},email:array{status:string,found:list<string>}}|null,online:array{status:string,lang:string|null,reason:string|null}|null}
	 */
	public static function report() {
		$page     = (int) Shopproof_Notes::all()['checkout']['withdrawal_page'];
		$settings = Shopproof_Settings::all();
		$email    = Shopproof_Settings::contact_email();
		$out      = array(
			'page'   => 0,
			'url'    => '',
			'days'   => (int) $settings['withdrawal_days'],
			'email'  => $email,
			'result' => null,
			'online' => null,
		);
		if ( $page <= 0 || 'publish' !== get_post_status( $page ) ) {
			return $out;
		}
		$url           = get_permalink( $page );
		$text          = self::page_text( $page );
		$out['page']   = $page;
		$out['url']    = is_string( $url ) ? $url : '';
		$out['online'] = self::online( $text );
		$out['result'] = self::match(
			$text,
			array(
				'days'   => $out['days'],
				// Only the address withdrawals go to counts: the shop's sender address may be a
				// no-reply address that nobody reads.
				'emails' => array( $email ),
			)
		);
		return $out;
	}

	/**
	 * Address of the setting that chooses the withdrawal policy page.
	 *
	 * @return string
	 */
	public static function page_setting_url() {
		return Shopproof_Admin::url( 'checkout' ) . '#shopproof-withdrawal-policy-page';
	}

	/**
	 * The result lines for the withdrawal options form.
	 *
	 * @return void
	 */
	public static function render() {
		$report = self::report();
		$result = $report['result'];
		echo '<div id="shopproof-policy-match">';
		if ( null === $result ) {
			echo '<p>';
			printf(
				/* translators: %s: link to the setting */
				esc_html__( 'Not checked: no withdrawal policy page is chosen yet. %s, and Shopproof compares it with these options.', 'shopproof' ),
				'<a href="' . esc_url( self::page_setting_url() ) . '">' . esc_html__( 'Choose your withdrawal policy page', 'shopproof' ) . '</a>'
			);
			echo '</p>';
			$suggested = Shopproof_Legal_Text_Source::suggested_pages();
			if ( null !== $suggested ) {
				$titles = array();
				foreach ( $suggested['pages'] as $id ) {
					$titles[] = get_the_title( $id );
				}
				echo '<p>' . esc_html(
					sprintf(
						/* translators: 1: legal text provider, such as Händlerbund, 2: list of page titles */
						__( 'The %1$s plugin fills these pages: %2$s. If one of them is your withdrawal policy, choose it.', 'shopproof' ),
						$suggested['name'],
						implode( ', ', $titles )
					)
				) . '</p>';
			}
			echo '</div>';
			return;
		}//end if
		$page_link = '<a href="' . esc_url( $report['url'] ) . '">' . esc_html( get_the_title( $report['page'] ) ) . '</a>';
		echo '<p>';
		printf(
			/* translators: %s: link to the policy page */
			esc_html__( 'Shopproof read your withdrawal policy page %s and compared it with these options.', 'shopproof' ),
			$page_link // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
		echo '</p>';
		$source = Shopproof_Legal_Text_Source::for_page( $report['page'] );
		if ( null !== $source ) {
			echo '<p>' . esc_html( Shopproof_Legal_Text_Source::line( $source ) ) . '</p>';
		}
		if ( ! $result['checked'] ) {
			echo '<p>' . esc_html__( 'Not checked: the page has almost no text. If a plugin fills it in another way, compare the period and the email address yourself.', 'shopproof' ) . '</p></div>';
			return;
		}
		echo '<ul style="list-style:disc;margin-left:1.5em">';
		echo '<li>' . esc_html( self::period_line( $result['period'], $report['days'] ) ) . '</li>';
		echo '<li>' . esc_html( self::email_line( $result['email'], $report['email'] ) ) . '</li>';
		if ( null !== $report['online'] ) {
			echo '<li>' . esc_html( self::online_line( $report['online'] ) ) . '</li>';
		}
		echo '</ul>';
		if ( null !== $report['online'] && self::FOUND !== $report['online']['status'] ) {
			self::render_sentence( (string) ( $report['online']['lang'] ?? strtolower( substr( get_locale(), 0, 2 ) ) ), null === $source ? '' : $source['name'] );
		}
		echo '<p class="description">' . esc_html__( 'This reads the text only and can miss unusual wording. It is technical help, not legal advice: if the check is unsure, read your policy yourself.', 'shopproof' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Line for the withdrawal period.
	 *
	 * @param array{status:string,found:list<int>,month:bool} $period Result.
	 * @param int                                             $days   Shopproof's period.
	 * @return string
	 */
	public static function period_line( array $period, $days ) {
		switch ( $period['status'] ) {
			case self::MATCH:
				/* translators: %d: number of days */
				return sprintf( _n( 'Withdrawal period: matches, %d day in both.', 'Withdrawal period: matches, %d days in both.', $days, 'shopproof' ), $days );
			case self::DIFFERENT:
				return sprintf(
					/* translators: 1: days in the policy, 2: days in Shopproof */
					__( 'Withdrawal period: your policy says %1$d days, Shopproof uses %2$d days. Change one of them so they match.', 'shopproof' ),
					(int) $period['found'][0],
					$days
				);
			case self::UNSURE:
				return $period['month']
					? __( 'Withdrawal period: your policy gives it in months, so Shopproof cannot compare it. Check that the period above is the same.', 'shopproof' )
					: sprintf(
						/* translators: %s: list of numbers of days */
						__( 'Withdrawal period: your policy names more than one period (%s days). Check that the period above is the right one.', 'shopproof' ),
						implode( ', ', array_map( 'intval', $period['found'] ) )
					);
			default:
				return __( 'Withdrawal period: not found in your policy. Check it yourself.', 'shopproof' );
		}//end switch
	}

	/**
	 * Line for the contact email.
	 *
	 * @param array{status:string,found:list<string>} $email Result.
	 * @param string                                  $ours  Where withdrawals go.
	 * @return string
	 */
	public static function email_line( array $email, $ours ) {
		switch ( $email['status'] ) {
			case self::MATCH:
				return __( 'Email address: your policy names the address withdrawals go to.', 'shopproof' );
			case self::DIFFERENT:
				return sprintf(
					/* translators: 1: addresses in the policy, 2: Shopproof's contact email */
					__( 'Email address: your policy names %1$s, but withdrawals go to %2$s. Check that customers who write to the address in your policy reach you.', 'shopproof' ),
					implode( ', ', $email['found'] ),
					$ours
				);
			case self::UNSURE:
				return sprintf(
					/* translators: %s: addresses in the policy */
					__( 'Email address: your policy names %s, but Shopproof has no address for withdrawals to compare it with. Enter the contact email above.', 'shopproof' ),
					implode( ', ', $email['found'] )
				);
			default:
				return __( 'Email address: none found in your policy. Check that the page tells customers how to reach you.', 'shopproof' );
		}
	}

	/**
	 * Line for the online withdrawal sentence.
	 *
	 * @param array{status:string,lang:string|null,reason:string|null} $online Result.
	 * @return string
	 */
	public static function online_line( array $online ) {
		switch ( $online['status'] ) {
			case self::FOUND:
				return __( 'Online withdrawal: your policy says customers can also withdraw online.', 'shopproof' );
			case self::NOT_FOUND:
				return __( 'Online withdrawal: Shopproof could not find the sentence that says customers can also withdraw online and where. Since June 2026 the model withdrawal instructions include it. Add the sentence below, or check that your policy says it in other words.', 'shopproof' );
			default:
				return __( 'Online withdrawal: not checked, Shopproof cannot judge policies in this language. Check that your policy says customers can also withdraw online and where. The sentence below is the official one.', 'shopproof' );
		}
	}

	/**
	 * The official sentence to copy, with the address of the withdrawal page.
	 *
	 * @param string $lang     Language of the policy.
	 * @param string $provider Legal text provider whose plugin fills the page, or ''.
	 * @return void
	 */
	public static function render_sentence( $lang, $provider = '' ) {
		$sentence = self::online_sentence( $lang, Shopproof_Settings::withdrawal_url() );
		if ( '' === $sentence ) {
			return;
		}
		echo '<p><label for="shopproof-online-sentence">' . esc_html__( 'Official sentence for your withdrawal policy (Directive 2011/83/EU, model instructions):', 'shopproof' ) . '</label></p>';
		echo '<textarea id="shopproof-online-sentence" class="large-text" rows="4" readonly>' . esc_textarea( $sentence ) . '</textarea>';
		$hint = '' === $provider
			? __( 'Add it to the section on how to withdraw. If a legal text provider writes your policy, ask them to update it instead of editing their text.', 'shopproof' )
			/* translators: %s: legal text provider, such as Händlerbund */
			: sprintf( __( 'Your policy comes from %s: ask them to add it to their text, which their plugin keeps up to date.', 'shopproof' ), $provider );
		echo '<p class="description">' . esc_html( $hint ) . '</p>';
	}
}
