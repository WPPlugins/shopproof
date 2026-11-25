<?php
/**
 * Suggested withdrawal exclusions (zero-thought plan item 7): goods in the shop's own catalogue
 * that look like one of the legal exceptions to the right of withdrawal (Art. 16 of Directive
 * 2011/83/EU), offered on the Overview for one tick each. Nothing is excluded for the shop: only
 * the ticked suggestions are saved, on the press, and whether an exception applies stays the
 * shop's call. A suggestion the shop does not want can be hidden for good.
 *
 * - Downloads (Art. 16(m)): only while the download consent boxes are on at checkout, because
 *   the exception needs the customer's consent and acknowledgement.
 * - Made to order or personalised goods (Art. 16(c)) and sealed hygiene goods (Art. 16(e)):
 *   product categories whose names say so, in the seven admin languages. Matched by name only,
 *   so each line names the category and the shop decides.
 *
 * Same lists as the Shopware plugin (Setup/ExclusionHints.php) and the Shopify app
 * (app/lib/exclusion-hints.js).
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Suggested withdrawal exclusions.
 */
class Shopproof_Exclusion_Hints {

	/**
	 * Admin post actions.
	 */
	const ACTION      = 'shopproof_exclusion_hints_apply';
	const HIDE_ACTION = 'shopproof_exclusion_hints_hide';

	/**
	 * Suggestions the shop hid for good.
	 */
	const HIDDEN_OPTION = 'shopproof_exclusion_hints_hidden';

	/**
	 * Most categories one card lists.
	 */
	const MAX = 10;

	/**
	 * Words in a category name, lower case, per exception.
	 */
	const WORDS = array(
		'custom'  => array(
			'personalised',
			'personalized',
			'personalisation',
			'personalization',
			'custom-made',
			'custom made',
			'made to order',
			'made-to-order',
			'bespoke',
			'engrav',
			'personalisiert',
			'personalisierung',
			'individualisiert',
			'maßanfertigung',
			'nach maß',
			'gravur',
			'graviert',
			'personnalisé',
			'personnalisation',
			'sur mesure',
			'gravure',
			'personalizzat',
			'su misura',
			'incisione',
			'gepersonaliseerd',
			'op maat',
			'maatwerk',
			'personalizad',
			'a medida',
			'grabado',
			'personalizowan',
			'na zamówienie',
			'na wymiar',
			'grawer',
		),
		'hygiene' => array(
			'hygiene',
			'cosmetic',
			'make-up',
			'makeup',
			'skincare',
			'underwear',
			'lingerie',
			'intimate',
			'kosmetik',
			'unterwäsche',
			'dessous',
			'cosmétique',
			'maquillage',
			'sous-vêtement',
			'hygiène',
			'trucco',
			'intimo',
			'igiene',
			'cosmetica',
			'ondergoed',
			'hygiëne',
			'cosmética',
			'maquillaje',
			'ropa interior',
			'lencería',
			'higiene',
			'kosmety',
			'makijaż',
			'bielizna',
			'higien',
		),
	);

	/**
	 * Hook into the admin.
	 *
	 * @return void
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_apply' ) );
		add_action( 'admin_post_' . self::HIDE_ACTION, array( __CLASS__, 'handle_hide' ) );
	}

	/**
	 * Which exception a category name looks like, or ''. Pure.
	 *
	 * @param string $name Category name.
	 * @return string custom, hygiene or ''.
	 */
	public static function kind_of( $name ) {
		$name = function_exists( 'mb_strtolower' ) ? mb_strtolower( $name, 'UTF-8' ) : strtolower( $name );
		foreach ( self::WORDS as $kind => $words ) {
			foreach ( $words as $word ) {
				if ( false !== strpos( $name, $word ) ) {
					return $kind;
				}
			}
		}
		return '';
	}

	/**
	 * What the catalogue and the settings say. Read only.
	 *
	 * @return array{downloads:bool,digital_on:bool,types:list<string>,cats:list<int>,hidden:list<string>,categories:list<array{id:int,name:string,count:int}>}
	 */
	public static function facts() {
		$settings   = Shopproof_Settings::all();
		$categories = array();
		$terms      = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( $term instanceof WP_Term ) {
					$categories[] = array(
						'id'    => (int) $term->term_id,
						'name'  => $term->name,
						'count' => (int) $term->count,
					);
				}
			}
		}
		$hidden = get_option( self::HIDDEN_OPTION, array() );
		$ids    = function_exists( 'wc_get_products' ) ? wc_get_products(
			array(
				'status'       => 'publish',
				'limit'        => 1,
				'return'       => 'ids',
				'downloadable' => true,
			)
		) : array();
		return array(
			'downloads'  => is_array( $ids ) && array() !== $ids,
			'digital_on' => Shopproof_Notes::all()['checkout']['digital'],
			'types'      => $settings['excluded_types'],
			'cats'       => $settings['excluded_cats'],
			'hidden'     => is_array( $hidden ) ? array_values( array_filter( $hidden, 'is_string' ) ) : array(),
			'categories' => $categories,
		);
	}

	/**
	 * The suggestions the facts call for, not yet excluded and not hidden. Pure.
	 *
	 * @param array<string,mixed> $facts From facts().
	 * @return list<array{key:string,kind:string,name:string,count:int}>
	 */
	public static function suggest( array $facts ) {
		$hidden = isset( $facts['hidden'] ) && is_array( $facts['hidden'] ) ? $facts['hidden'] : array();
		$types  = isset( $facts['types'] ) && is_array( $facts['types'] ) ? $facts['types'] : array();
		$cats   = isset( $facts['cats'] ) && is_array( $facts['cats'] ) ? $facts['cats'] : array();
		$out    = array();
		if ( ! empty( $facts['downloads'] ) && ! empty( $facts['digital_on'] ) && ! in_array( 'downloadable', $types, true ) && ! in_array( 'type:downloadable', $hidden, true ) ) {
			$out[] = array(
				'key'   => 'type:downloadable',
				'kind'  => 'download',
				'name'  => '',
				'count' => 0,
			);
		}
		$list = isset( $facts['categories'] ) && is_array( $facts['categories'] ) ? $facts['categories'] : array();
		foreach ( $list as $cat ) {
			if ( ! is_array( $cat ) || ! isset( $cat['id'], $cat['name'] ) || ! is_int( $cat['id'] ) || ! is_string( $cat['name'] ) ) {
				continue;
			}
			$key  = 'cat:' . $cat['id'];
			$kind = self::kind_of( $cat['name'] );
			if ( '' === $kind || in_array( $cat['id'], $cats, true ) || in_array( $key, $hidden, true ) || count( $out ) >= self::MAX ) {
				continue;
			}
			$out[] = array(
				'key'   => $key,
				'kind'  => $kind,
				'name'  => $cat['name'],
				'count' => isset( $cat['count'] ) && is_int( $cat['count'] ) ? $cat['count'] : 0,
			);
		}
		return $out;
	}

	/**
	 * Excludes the ticked suggestions that are still offered, adding to the shop's own lists.
	 *
	 * @param array<int,string> $keys Ticked keys.
	 * @return list<string> The keys that were saved.
	 */
	public static function apply( array $keys ) {
		$settings = Shopproof_Settings::all();
		$types    = $settings['excluded_types'];
		$cats     = $settings['excluded_cats'];
		$done     = array();
		foreach ( self::suggest( self::facts() ) as $hint ) {
			if ( ! in_array( $hint['key'], $keys, true ) ) {
				continue;
			}
			if ( 'type:downloadable' === $hint['key'] ) {
				$types[] = 'downloadable';
			} else {
				$cats[] = (int) substr( $hint['key'], 4 );
			}
			$done[] = $hint['key'];
		}
		if ( array() !== $done ) {
			Shopproof_Settings::save(
				array(
					'excluded_types' => $types,
					'excluded_cats'  => $cats,
				)
			);
		}
		return $done;
	}

	/**
	 * Hides every suggestion now shown, for good. Excludes nothing.
	 *
	 * @return int How many were hidden.
	 */
	public static function hide() {
		$facts  = self::facts();
		$keys   = array_column( self::suggest( $facts ), 'key' );
		$hidden = array_values( array_unique( array_merge( $facts['hidden'], $keys ) ) );
		update_option( self::HIDDEN_OPTION, $hidden, false );
		return count( $keys );
	}

	/**
	 * The press.
	 *
	 * @return void
	 */
	public static function handle_apply() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::ACTION );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is checked against the suggestions.
		$raw  = isset( $_POST['shopproof_exclusion_hints'] ) && is_array( $_POST['shopproof_exclusion_hints'] ) ? wp_unslash( $_POST['shopproof_exclusion_hints'] ) : array();
		$keys = array_values( array_map( 'sanitize_text_field', array_filter( $raw, 'is_string' ) ) );
		$done = self::apply( $keys );
		wp_safe_redirect( add_query_arg( 'shopproof_excluded', count( $done ), Shopproof_Admin::url( 'overview' ) ) . '#shopproof-exclusion-hints' );
		exit;
	}

	/**
	 * The "Don't suggest these again" press.
	 *
	 * @return void
	 */
	public static function handle_hide() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::HIDE_ACTION );
		self::hide();
		wp_safe_redirect( add_query_arg( 'shopproof_excluded', 'hidden', Shopproof_Admin::url( 'overview' ) ) . '#shopproof-exclusion-hints' );
		exit;
	}

	/**
	 * What one suggestion says.
	 *
	 * @param array{key:string,kind:string,name:string,count:int} $hint Suggestion.
	 * @return array{title:string,why:string}
	 */
	public static function words( array $hint ) {
		if ( 'download' === $hint['kind'] ) {
			return array(
				'title' => __( 'Downloadable products', 'shopproof' ),
				'why'   => __( 'Downloads, once the customer agreed that the download starts before the withdrawal period ends and confirmed that they lose the right to withdraw (Art. 16(m) of Directive 2011/83/EU). Your download consent boxes at checkout ask for both.', 'shopproof' ),
			);
		}
		/* translators: 1: category name, 2: number of products */
		$title = sprintf( _n( 'Category "%1$s" (%2$d product)', 'Category "%1$s" (%2$d products)', $hint['count'], 'shopproof' ), $hint['name'], $hint['count'] );
		if ( 'custom' === $hint['kind'] ) {
			return array(
				'title' => $title,
				'why'   => __( 'The name suggests goods made to the customer\'s specifications or clearly personalised (Art. 16(c) of Directive 2011/83/EU). Exclude it only if every product in it is made that way.', 'shopproof' ),
			);
		}
		return array(
			'title' => $title,
			'why'   => __( 'The name suggests sealed goods that cannot be returned for health or hygiene reasons once unsealed after delivery (Art. 16(e) of Directive 2011/83/EU). The exception covers only items whose seal was broken, so check each withdrawal.', 'shopproof' ),
		);
	}

	/**
	 * The card on the Overview, or nothing when there is nothing to suggest.
	 *
	 * @return void
	 */
	public static function render() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a note after the redirect.
		$note = isset( $_GET['shopproof_excluded'] ) && is_string( $_GET['shopproof_excluded'] ) ? sanitize_key( wp_unslash( $_GET['shopproof_excluded'] ) ) : '';
		if ( 'hidden' === $note ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'These suggestions will not be shown again. You can still exclude products on the Withdrawal button tab.', 'shopproof' ) . '</p></div>';
		} elseif ( '0' === $note ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Nothing excluded: tick the suggestions that fit your shop first.', 'shopproof' ) . '</p></div>';
		} elseif ( '' !== $note && absint( $note ) > 0 ) {
			$count = absint( $note );
			/* translators: %d: number of suggestions */
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( _n( 'Excluded %d suggestion from withdrawal. You can change it on the Withdrawal button tab.', 'Excluded %d suggestions from withdrawal. You can change them on the Withdrawal button tab.', $count, 'shopproof' ), $count ) ) . '</p></div>';
		}
		$hints = self::suggest( self::facts() );
		if ( array() === $hints ) {
			return;
		}
		?>
		<div class="shopproof-card shopproof-answers" id="shopproof-exclusion-hints">
			<h2><?php esc_html_e( 'Suggested withdrawal exclusions', 'shopproof' ); ?></h2>
			<p><?php esc_html_e( 'The law lets shops exclude some goods from withdrawal. Shopproof found these in your shop. Nothing is excluded for you: tick only what fits and save. Excluded items still show on the withdrawal form with your explanation, and your copy of each withdrawal names them, so you can check each case.', 'shopproof' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
				<?php wp_nonce_field( self::ACTION ); ?>
				<ul class="shopproof-answers__list">
					<?php foreach ( $hints as $hint ) : ?>
						<?php $words = self::words( $hint ); ?>
						<li>
							<label><input type="checkbox" name="shopproof_exclusion_hints[]" value="<?php echo esc_attr( $hint['key'] ); ?>" /> <strong><?php echo esc_html( $words['title'] ); ?></strong></label>
							<span class="description"><?php echo esc_html( $words['why'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php submit_button( __( 'Exclude the ticked', 'shopproof' ), 'secondary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="shopproof-exclusion-hints__hide">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::HIDE_ACTION ); ?>" />
				<?php wp_nonce_field( self::HIDE_ACTION ); ?>
				<?php submit_button( __( 'Do not suggest these again', 'shopproof' ), 'secondary', 'submit', false ); ?>
			</form>
			<p class="description"><?php esc_html_e( 'Whether an exception applies is your call. Technical help, not legal advice.', 'shopproof' ); ?></p>
		</div>
		<?php
	}
}
