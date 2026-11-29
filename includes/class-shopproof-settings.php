<?php
/**
 * Shop settings and the legal labels for the shop's country.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings stored in one option.
 */
class Shopproof_Settings {

	const OPTION = 'shopproof_settings';

	/**
	 * EU default wording, used when the rules file has none for a country (Directive 2023/2673).
	 */
	const EU_LABELS = array(
		'language'        => 'en',
		'withdraw_button' => 'Withdraw from contract here',
		'confirm_button'  => 'Confirm withdrawal',
	);

	/**
	 * The country whose reviewed wording is used for a page in each language (EU is the English
	 * wording of the Directive). Same as LANGUAGE_COUNTRY in packages/widgets/src/i18n.mjs.
	 */
	const LANGUAGE_COUNTRY = array(
		'en' => 'EU',
		'de' => 'DE',
		'fr' => 'FR',
		'it' => 'IT',
		'nl' => 'NL',
	);

	/**
	 * All settings, with defaults filled in.
	 *
	 * @return array{country:string,footer_link:bool,withdrawal_page:int,guarantee_notice:bool,prefer_withdrawal:bool,prefer_safety:bool,hide_other_safety:bool,prefer_price_notes:bool,withdrawal_form:string,withdrawal_days:int,footer_scope:string,account_link:bool,require_order:bool,require_date:bool,details_field:string,excluded_types:list<string>,excluded_cats:list<int>,exclusion_note:string,contact_email:string,button_wording:string,custom_withdraw:string,custom_confirm:string,credit_line:bool,float_button:string}
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		$country = isset( $stored['country'] ) && is_string( $stored['country'] ) ? $stored['country'] : self::default_country();
		if ( ! in_array( $country, Shopproof_Rules::LAUNCH_COUNTRIES, true ) ) {
			$country = 'EU';
		}
		return array(
			'country'            => $country,
			'footer_link'        => ! isset( $stored['footer_link'] ) || (bool) $stored['footer_link'],
			'withdrawal_page'    => isset( $stored['withdrawal_page'] ) && is_numeric( $stored['withdrawal_page'] ) ? (int) $stored['withdrawal_page'] : 0,
			'guarantee_notice'   => isset( $stored['guarantee_notice'] ) && (bool) $stored['guarantee_notice'],
			// Use Shopproof's withdrawal button and safety tab even when another plugin has its own.
			'prefer_withdrawal'  => isset( $stored['prefer_withdrawal'] ) && (bool) $stored['prefer_withdrawal'],
			'prefer_safety'      => isset( $stored['prefer_safety'] ) && (bool) $stored['prefer_safety'],
			// Switch assistant: hide Germanized's Product safety tab while Shopproof's is shown.
			'hide_other_safety'  => isset( $stored['hide_other_safety'] ) && (bool) $stored['hide_other_safety'],
			// Use Shopproof's price and delivery notes even when another plugin prints its own.
			'prefer_price_notes' => isset( $stored['prefer_price_notes'] ) && (bool) $stored['prefer_price_notes'],
			// Which form customers use while WooCommerce's own withdrawal form is on.
			'withdrawal_form'    => isset( $stored['withdrawal_form'] ) && in_array( $stored['withdrawal_form'], Shopproof_Core_Withdrawal::FORMS, true ) ? (string) $stored['withdrawal_form'] : 'woocommerce',
		) + self::withdrawal_options( $stored );
	}

	/**
	 * Smallest withdrawal period the law allows, and the largest the setting takes.
	 */
	const MIN_DAYS = 14;
	const MAX_DAYS = 365;

	/**
	 * Product types a shop can exclude from withdrawal (Art. 16 exceptions, for example sealed or
	 * custom-made goods). Labels are in excluded_type_names().
	 */
	const EXCLUDABLE_TYPES = array( 'virtual', 'downloadable', 'simple', 'variable', 'grouped', 'external' );

	/**
	 * Where the footer link shows: on every page, or only on shop pages (shop, product, cart,
	 * checkout and account).
	 */
	const FOOTER_SCOPES = array( 'all', 'shop' );

	/**
	 * The floating withdrawal button (decision 0052): off (the default), or the bottom corner it
	 * sits in. An extra to the footer link, never a replacement.
	 */
	const FLOAT_BUTTON = array( 'off', 'right', 'left' );

	/**
	 * The extra information field on the form: off, optional or required.
	 */
	const DETAILS_MODES = array( 'off', 'optional', 'required' );

	/**
	 * The withdrawal options with defaults filled in: what the shop can adjust about the form,
	 * links and period, in the same spirit as other withdrawal plugins.
	 *
	 * @param array<mixed> $stored Stored option.
	 * @return array{withdrawal_days:int,footer_scope:string,account_link:bool,require_order:bool,require_date:bool,details_field:string,excluded_types:list<string>,excluded_cats:list<int>,exclusion_note:string,contact_email:string,button_wording:string,custom_withdraw:string,custom_confirm:string,credit_line:bool,float_button:string}
	 */
	private static function withdrawal_options( array $stored ) {
		$days  = isset( $stored['withdrawal_days'] ) && is_numeric( $stored['withdrawal_days'] ) ? (int) $stored['withdrawal_days'] : self::MIN_DAYS;
		$scope = isset( $stored['footer_scope'] ) && in_array( $stored['footer_scope'], self::FOOTER_SCOPES, true ) ? (string) $stored['footer_scope'] : 'all';
		$mode  = isset( $stored['details_field'] ) && in_array( $stored['details_field'], self::DETAILS_MODES, true ) ? (string) $stored['details_field'] : 'off';
		$types = array();
		if ( isset( $stored['excluded_types'] ) && is_array( $stored['excluded_types'] ) ) {
			$types = array_values( array_intersect( self::EXCLUDABLE_TYPES, array_filter( $stored['excluded_types'], 'is_string' ) ) );
		}
		$cats = array();
		if ( isset( $stored['excluded_cats'] ) && is_array( $stored['excluded_cats'] ) ) {
			foreach ( $stored['excluded_cats'] as $cat ) {
				if ( is_numeric( $cat ) && (int) $cat > 0 ) {
					$cats[] = (int) $cat;
				}
			}
		}
		$note  = isset( $stored['exclusion_note'] ) && is_string( $stored['exclusion_note'] ) ? $stored['exclusion_note'] : '';
		$email = isset( $stored['contact_email'] ) && is_string( $stored['contact_email'] ) && is_email( $stored['contact_email'] ) ? $stored['contact_email'] : '';
		$own   = static function ( string $key ) use ( $stored ) {
			return isset( $stored[ $key ] ) && is_string( $stored[ $key ] ) ? $stored[ $key ] : '';
		};
		$words = '' !== $own( 'button_wording' ) ? $own( 'button_wording' ) : self::WORDING_AUTO;
		// Own text only counts when both texts are there.
		if ( self::WORDING_CUSTOM === $words && ( '' === $own( 'custom_withdraw' ) || '' === $own( 'custom_confirm' ) ) ) {
			$words = self::WORDING_AUTO;
		}
		return array(
			'withdrawal_days' => max( self::MIN_DAYS, min( self::MAX_DAYS, $days ) ),
			'footer_scope'    => $scope,
			'account_link'    => ! isset( $stored['account_link'] ) || (bool) $stored['account_link'],
			'require_order'   => isset( $stored['require_order'] ) && (bool) $stored['require_order'],
			'require_date'    => isset( $stored['require_date'] ) && (bool) $stored['require_date'],
			'details_field'   => $mode,
			'excluded_types'  => $types,
			'excluded_cats'   => array_values( array_unique( $cats ) ),
			'exclusion_note'  => $note,
			'contact_email'   => $email,
			'button_wording'  => $words,
			'custom_withdraw' => $own( 'custom_withdraw' ),
			'custom_confirm'  => $own( 'custom_confirm' ),
			// The "Withdrawal form by Shopproof" line: off until the owner turns it on.
			'credit_line'     => isset( $stored['credit_line'] ) && (bool) $stored['credit_line'],
			// The floating withdrawal button: off until the owner turns it on.
			'float_button'    => isset( $stored['float_button'] ) && in_array( $stored['float_button'], self::FLOAT_BUTTON, true ) ? (string) $stored['float_button'] : 'off',
		);
	}

	/**
	 * Button wording: automatic (the reviewed wording for the page language, see law_labels()),
	 * one of the reviewed wordings (keys of wording_choices()), or the shop's own text.
	 */
	const WORDING_AUTO   = 'auto';
	const WORDING_CUSTOM = 'custom';

	/**
	 * Longest own button text.
	 */
	const CUSTOM_MAX = 60;

	/**
	 * Names of the product types a shop can exclude.
	 *
	 * @return array<string,string>
	 */
	public static function excluded_type_names() {
		return array(
			'virtual'      => __( 'Virtual products', 'shopproof' ),
			'downloadable' => __( 'Downloadable products', 'shopproof' ),
			'simple'       => __( 'Simple products', 'shopproof' ),
			'variable'     => __( 'Variable products', 'shopproof' ),
			'grouped'      => __( 'Grouped products', 'shopproof' ),
			'external'     => __( 'External/Affiliate products', 'shopproof' ),
		);
	}

	/**
	 * Save settings. Unknown keys are dropped and values are checked.
	 *
	 * @param array<string,mixed> $values New values.
	 * @return void
	 */
	public static function save( array $values ) {
		$current = self::all();
		if ( isset( $values['country'] ) && is_string( $values['country'] ) && in_array( $values['country'], Shopproof_Rules::LAUNCH_COUNTRIES, true ) ) {
			$current['country'] = $values['country'];
		}
		if ( array_key_exists( 'footer_link', $values ) ) {
			$current['footer_link'] = (bool) $values['footer_link'];
		}
		if ( isset( $values['withdrawal_page'] ) && is_numeric( $values['withdrawal_page'] ) ) {
			$current['withdrawal_page'] = max( 0, (int) $values['withdrawal_page'] );
		}
		if ( array_key_exists( 'guarantee_notice', $values ) ) {
			$current['guarantee_notice'] = (bool) $values['guarantee_notice'];
		}
		foreach ( array( 'prefer_withdrawal', 'prefer_safety', 'hide_other_safety', 'prefer_price_notes', 'account_link', 'require_order', 'require_date', 'credit_line' ) as $key ) {
			if ( array_key_exists( $key, $values ) ) {
				$current[ $key ] = (bool) $values[ $key ];
			}
		}
		if ( isset( $values['withdrawal_form'] ) && in_array( $values['withdrawal_form'], Shopproof_Core_Withdrawal::FORMS, true ) ) {
			$current['withdrawal_form'] = (string) $values['withdrawal_form'];
		}
		if ( isset( $values['withdrawal_days'] ) && is_numeric( $values['withdrawal_days'] ) ) {
			$current['withdrawal_days'] = max( self::MIN_DAYS, min( self::MAX_DAYS, (int) $values['withdrawal_days'] ) );
		}
		if ( isset( $values['footer_scope'] ) && in_array( $values['footer_scope'], self::FOOTER_SCOPES, true ) ) {
			$current['footer_scope'] = (string) $values['footer_scope'];
		}
		if ( isset( $values['float_button'] ) && in_array( $values['float_button'], self::FLOAT_BUTTON, true ) ) {
			$current['float_button'] = (string) $values['float_button'];
		}
		if ( isset( $values['details_field'] ) && in_array( $values['details_field'], self::DETAILS_MODES, true ) ) {
			$current['details_field'] = (string) $values['details_field'];
		}
		if ( isset( $values['excluded_types'] ) && is_array( $values['excluded_types'] ) ) {
			$current['excluded_types'] = array_values( array_intersect( self::EXCLUDABLE_TYPES, array_filter( $values['excluded_types'], 'is_string' ) ) );
		}
		if ( isset( $values['excluded_cats'] ) && is_array( $values['excluded_cats'] ) ) {
			$cats = array();
			foreach ( $values['excluded_cats'] as $cat ) {
				if ( is_numeric( $cat ) && (int) $cat > 0 ) {
					$cats[] = (int) $cat;
				}
			}
			$current['excluded_cats'] = array_values( array_unique( $cats ) );
		}
		if ( isset( $values['exclusion_note'] ) && is_string( $values['exclusion_note'] ) ) {
			$note                      = sanitize_text_field( $values['exclusion_note'] );
			$current['exclusion_note'] = function_exists( 'mb_substr' ) ? mb_substr( $note, 0, 300 ) : substr( $note, 0, 300 );
		}
		if ( isset( $values['contact_email'] ) && is_string( $values['contact_email'] ) ) {
			$email                    = sanitize_email( $values['contact_email'] );
			$current['contact_email'] = is_email( $email ) ? $email : '';
		}
		foreach ( array( 'custom_withdraw', 'custom_confirm' ) as $key ) {
			if ( isset( $values[ $key ] ) && is_string( $values[ $key ] ) ) {
				$text            = trim( sanitize_text_field( $values[ $key ] ) );
				$current[ $key ] = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::CUSTOM_MAX ) : substr( $text, 0, self::CUSTOM_MAX );
			}
		}
		if ( isset( $values['button_wording'] ) && is_string( $values['button_wording'] ) ) {
			$words = $values['button_wording'];
			if ( self::WORDING_AUTO === $words || isset( self::wording_choices()[ $words ] ) ) {
				$current['button_wording'] = $words;
			} elseif ( self::WORDING_CUSTOM === $words && '' !== $current['custom_withdraw'] && '' !== $current['custom_confirm'] ) {
				// Own text needs the "I understand" tick, which the caller checks.
				$current['button_wording'] = $words;
			}
		}
		update_option( self::OPTION, $current );
	}

	/**
	 * A WordPress option that should hold text, or the fallback when it does not.
	 *
	 * @param string $name     Option name.
	 * @param string $fallback Value when the option is missing or not text.
	 * @return string
	 */
	public static function text_option( $name, $fallback = '' ) {
		$value = get_option( $name, $fallback );
		return is_string( $value ) && '' !== $value ? $value : $fallback;
	}

	/**
	 * The address shop emails are sent from: the WooCommerce sender, else the site admin.
	 *
	 * @return string
	 */
	public static function shop_email() {
		return self::text_option( 'woocommerce_email_from_address', self::text_option( 'admin_email' ) );
	}

	/**
	 * Where withdrawals go and customers reply to: the contact email set for withdrawals, else
	 * the shop email.
	 *
	 * @return string
	 */
	public static function contact_email() {
		$own = self::all()['contact_email'];
		return '' !== $own ? $own : self::shop_email();
	}

	/**
	 * The WooCommerce store country when it is a launch country, else EU.
	 *
	 * @return string
	 */
	public static function default_country() {
		$base    = self::text_option( 'woocommerce_default_country' );
		$country = strtoupper( substr( $base, 0, 2 ) );
		return in_array( $country, Shopproof_Rules::LAUNCH_COUNTRIES, true ) ? $country : 'EU';
	}

	/**
	 * Labels for the withdrawal link and the confirm button: the wording the shop chose, else
	 * the reviewed wording from law_labels(). The first letter is upper case, for display only.
	 *
	 * @return array{language:string,withdraw_button:string,confirm_button:string}
	 */
	public static function labels() {
		$settings = self::all();
		$words    = $settings['button_wording'];
		if ( self::WORDING_CUSTOM === $words ) {
			// The shop's own text is in the site language.
			return array(
				'language'        => strtolower( substr( get_locale(), 0, 2 ) ),
				'withdraw_button' => $settings['custom_withdraw'],
				'confirm_button'  => $settings['custom_confirm'],
			);
		}
		$choices = self::wording_choices();
		if ( isset( $choices[ $words ] ) ) {
			$choice = $choices[ $words ];
			return array(
				'language'        => $choice['language'],
				'withdraw_button' => self::capitalize( $choice['withdraw_button'] ),
				'confirm_button'  => self::capitalize( $choice['confirm_button'] ),
			);
		}
		return self::law_labels();
	}

	/**
	 * The reviewed wording of the shop's own country, whatever the site language. The warning for
	 * an own text quotes it, because that is the wording the country's law asks for.
	 *
	 * @return array{language:string,withdraw_button:string,confirm_button:string}
	 */
	public static function country_labels() {
		$country = self::all()['country'];
		$choices = self::wording_choices();
		if ( isset( $choices[ $country ] ) ) {
			$choice = $choices[ $country ];
		} else {
			$choice = self::EU_LABELS;
			foreach ( $choices as $candidate ) {
				if ( in_array( $country, $candidate['countries'], true ) ) {
					$choice = $candidate;
					break;
				}
			}
		}
		return array(
			'language'        => $choice['language'],
			'withdraw_button' => self::capitalize( $choice['withdraw_button'] ),
			'confirm_button'  => self::capitalize( $choice['confirm_button'] ),
		);
	}

	/**
	 * Whether the shop picked a wording instead of the automatic one.
	 *
	 * @return bool
	 */
	public static function wording_chosen() {
		return self::WORDING_AUTO !== self::all()['button_wording'];
	}

	/**
	 * The reviewed wordings a shop can pick, from the rules file: each country's wording and its
	 * reviewed alternatives, without repeats (Austria and Germany share one). Keys are the
	 * country code, with "-2", "-3" for alternatives.
	 *
	 * @return array<string,array{language:string,withdraw_button:string,confirm_button:string,countries:list<string>}>
	 */
	public static function wording_choices() {
		$file    = Shopproof_Rules::get();
		$strings = ( is_array( $file ) && isset( $file['strings'] ) && is_array( $file['strings'] ) ) ? $file['strings'] : array();
		/**
		 * Choices by key.
		 *
		 * @var array<string,array{language:string,withdraw_button:string,confirm_button:string,countries:list<string>}> $out
		 */
		$out  = array();
		$seen = array();
		foreach ( $strings as $code => $entry ) {
			if ( ! is_string( $code ) || ! is_array( $entry ) ) {
				continue;
			}
			$language = isset( $entry['language'] ) && is_string( $entry['language'] ) ? $entry['language'] : '';
			$pairs    = array( $entry );
			if ( isset( $entry['alternatives'] ) && is_array( $entry['alternatives'] ) ) {
				foreach ( $entry['alternatives'] as $alternative ) {
					if ( is_array( $alternative ) ) {
						$pairs[] = $alternative;
					}
				}
			}
			foreach ( $pairs as $i => $pair ) {
				$withdraw = isset( $pair['withdraw_button'] ) && is_string( $pair['withdraw_button'] ) ? $pair['withdraw_button'] : '';
				$confirm  = isset( $pair['confirm_button'] ) && is_string( $pair['confirm_button'] ) ? $pair['confirm_button'] : '';
				if ( '' === $language || '' === $withdraw || '' === $confirm ) {
					continue;
				}
				$same = strtolower( $withdraw . '|' . $confirm );
				if ( isset( $seen[ $same ], $out[ $seen[ $same ] ] ) ) {
					$known                 = $out[ $seen[ $same ] ];
					$known['countries'][]  = $code;
					$out[ $seen[ $same ] ] = $known;
					continue;
				}
				$key           = 0 === $i ? $code : $code . '-' . ( $i + 1 );
				$seen[ $same ] = $key;
				$out[ $key ]   = array(
					'language'        => $language,
					'withdraw_button' => $withdraw,
					'confirm_button'  => $confirm,
					'countries'       => array( $code ),
				);
			}//end foreach
		}//end foreach
		return $out;
	}

	/**
	 * Legal button labels from the reviewed rules file. They match the site language when there is
	 * wording in it, so an English site of an Austrian shop shows the English EU wording; otherwise
	 * the shop country's wording, else the EU wording. Same choice as labelsFor() in the widgets,
	 * which label the form's button. The first letter is upper case, for display only.
	 *
	 * @return array{language:string,withdraw_button:string,confirm_button:string}
	 */
	public static function law_labels() {
		$country = self::all()['country'];
		$file    = Shopproof_Rules::get();
		$strings = ( is_array( $file ) && isset( $file['strings'] ) && is_array( $file['strings'] ) ) ? $file['strings'] : array();
		$site    = strtolower( substr( get_locale(), 0, 2 ) );
		$mine    = isset( $strings[ $country ] ) && is_array( $strings[ $country ] ) ? $strings[ $country ] : array();
		$own     = isset( $mine['language'] ) && is_string( $mine['language'] ) ? $mine['language'] : 'en';
		$by_lang = self::language_labels();
		if ( ! isset( self::LANGUAGE_COUNTRY[ $site ] ) && $own !== $site && isset( $by_lang[ $site ] ) ) {
			// No reviewed national wording in the site language: the Directive's own wording in it.
			return array(
				'language'        => $site,
				'withdraw_button' => self::capitalize( $by_lang[ $site ]['withdraw_button'] ),
				'confirm_button'  => self::capitalize( $by_lang[ $site ]['confirm_button'] ),
			);
		}
		$code   = isset( self::LANGUAGE_COUNTRY[ $site ] ) && $own !== $site ? self::LANGUAGE_COUNTRY[ $site ] : $country;
		$entry  = isset( $strings[ $code ] ) && is_array( $strings[ $code ] ) ? $strings[ $code ] : array();
		$labels = self::EU_LABELS;
		foreach ( array_keys( $labels ) as $key ) {
			if ( isset( $entry[ $key ] ) && is_string( $entry[ $key ] ) && '' !== $entry[ $key ] ) {
				$labels[ $key ] = $entry[ $key ];
			}
		}
		foreach ( array( 'withdraw_button', 'confirm_button' ) as $key ) {
			$labels[ $key ] = self::capitalize( $labels[ $key ] );
		}
		return $labels;
	}

	/**
	 * First letter upper case, the rest unchanged.
	 *
	 * @param string $text Label.
	 * @return string
	 */
	private static function capitalize( $text ) {
		if ( '' === $text ) {
			return $text;
		}
		if ( function_exists( 'mb_substr' ) && function_exists( 'mb_strtoupper' ) ) {
			return mb_strtoupper( mb_substr( $text, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $text, 1, null, 'UTF-8' );
		}
		return ucfirst( $text );
	}

	/**
	 * URL of the withdrawal page, or '' when none is set or it is not published. While customers
	 * use WooCommerce's own withdrawal form, its page in My Account.
	 *
	 * @return string
	 */
	public static function withdrawal_url() {
		// WooCommerce's own withdrawal form is on: the links lead there instead of to a second form.
		if ( Shopproof_Core_Withdrawal::in_use() ) {
			return Shopproof_Core_Withdrawal::url();
		}
		$page_id = self::all()['withdrawal_page'];
		if ( $page_id <= 0 || 'publish' !== get_post_status( $page_id ) ) {
			return '';
		}
		$url = get_permalink( $page_id );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * Whether a page holds the withdrawal form: the Withdrawal form block or the
	 * [shopproof_withdrawal_form] shortcode in its content (also inside a Shortcode block), or in
	 * a synced pattern placed on it. A page with
	 * only the legal text is not enough, since customers must be able to withdraw there.
	 *
	 * @param int $page_id Page.
	 * @return bool
	 */
	public static function page_has_form( $page_id ) {
		$post = $page_id > 0 ? get_post( $page_id ) : null;
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		$found = self::content_has_form( $post->post_content, 0 );
		/**
		 * Whether the withdrawal page holds the form, for themes and builders that place the
		 * shortcode outside the page content.
		 *
		 * @param bool $found   Whether the form was found.
		 * @param int  $page_id Page.
		 */
		return (bool) apply_filters( 'shopproof_withdrawal_page_has_form', $found, $page_id );
	}

	/**
	 * Whether post content holds the form block or shortcode, looking one level into synced patterns.
	 *
	 * @param string $content Content.
	 * @param int    $depth   Pattern depth so far.
	 * @return bool
	 */
	private static function content_has_form( $content, $depth ) {
		if ( Shopproof_Blocks::content_has( $content, 'withdrawal-form' ) ) {
			return true;
		}
		if ( $depth > 0 || ! function_exists( 'parse_blocks' ) || false === strpos( $content, '<!-- wp:block' ) ) {
			return false;
		}
		foreach ( self::pattern_refs( parse_blocks( $content ) ) as $ref ) {
			$pattern = get_post( $ref );
			if ( $pattern instanceof WP_Post && 'wp_block' === $pattern->post_type && 'publish' === $pattern->post_status && self::content_has_form( $pattern->post_content, $depth + 1 ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Ids of the synced patterns in a list of parsed blocks, nested blocks included.
	 *
	 * @param array<mixed> $blocks Parsed blocks.
	 * @return list<int>
	 */
	private static function pattern_refs( array $blocks ) {
		$refs = array();
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			if ( isset( $block['blockName'], $block['attrs'] ) && 'core/block' === $block['blockName'] && is_array( $block['attrs'] ) && isset( $block['attrs']['ref'] ) && is_numeric( $block['attrs']['ref'] ) ) {
				$refs[] = (int) $block['attrs']['ref'];
			}
			if ( isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$refs = array_merge( $refs, self::pattern_refs( $block['innerBlocks'] ) );
			}
		}
		return $refs;
	}

	/**
	 * Whether the selected withdrawal page is published and holds the form, or customers use
	 * WooCommerce's own withdrawal form.
	 *
	 * @return bool
	 */
	public static function withdrawal_page_ready() {
		if ( Shopproof_Core_Withdrawal::in_use() ) {
			return '' !== Shopproof_Core_Withdrawal::url();
		}
		$page_id = self::all()['withdrawal_page'];
		return '' !== self::withdrawal_url() && self::page_has_form( $page_id );
	}

	/**
	 * The wording of Directive (EU) 2023/2673 in each official EU language (EUR-Lex), shipped in
	 * assets/notes/withdrawal-languages.json. Used only for a site language without a reviewed
	 * national wording.
	 *
	 * @return array<string,array{withdraw_button:string,confirm_button:string}>
	 */
	public static function language_labels() {
		if ( null !== self::$language_labels ) {
			return self::$language_labels;
		}
		$labels  = array();
		$decoded = wp_json_file_decode( SHOPPROOF_DIR . 'assets/notes/withdrawal-languages.json', array( 'associative' => true ) );
		$langs   = is_array( $decoded ) && isset( $decoded['languages'] ) && is_array( $decoded['languages'] ) ? $decoded['languages'] : array();
		foreach ( $langs as $lang => $entry ) {
			if ( is_string( $lang ) && is_array( $entry ) && isset( $entry['withdraw_button'], $entry['confirm_button'] ) && is_string( $entry['withdraw_button'] ) && is_string( $entry['confirm_button'] ) ) {
				$labels[ $lang ] = array(
					'withdraw_button' => $entry['withdraw_button'],
					'confirm_button'  => $entry['confirm_button'],
				);
			}
		}
		self::$language_labels = $labels;
		return $labels;
	}

	/**
	 * Loaded language labels.
	 *
	 * @var array<string,array{withdraw_button:string,confirm_button:string}>|null
	 */
	private static $language_labels = null;
}
