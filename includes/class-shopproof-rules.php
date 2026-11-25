<?php
/**
 * Ships, caches and filters the shared Shopproof rules file.
 *
 * The plugin ships with a copy of the rules list (assets/rules/rules.json), so it works without
 * contacting any server. Newer copies are downloaded only when the merchant asks: with the
 * "Check for rule updates" button, or after turning on automatic daily updates.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rules file access. The same file is used by the Shopify app.
 */
class Shopproof_Rules {

	const URL                = 'https://d3jn3nfc6dj1sm.cloudfront.net/rules/v1/rules.json';
	const OPTION             = 'shopproof_rules';
	const CRON_HOOK          = 'shopproof_refresh_rules';
	const ONCE_HOOK          = 'shopproof_refresh_rules_once';
	const UPDATES_OPTION     = 'shopproof_rule_updates';
	const CHECKED_OPTION     = 'shopproof_rules_checked';
	const ATTEMPT_OPTION     = 'shopproof_rules_attempt';
	const BUNDLED            = 'assets/rules/rules.json';
	const LAUNCH_COUNTRIES   = array( 'EU', 'AT', 'DE', 'FR', 'IT', 'NL' );
	const SUPPORTED_SCHEMA   = 1;
	const DEFAULT_DISCLAIMER = 'Technical information to help shops comply. Not legal advice.';

	/**
	 * The bundled copy of the rules, parsed once per request.
	 *
	 * @var array<mixed>|null|false False until loaded.
	 */
	private static $bundled = false;

	/**
	 * On activation, resume automatic updates only if the merchant turned them on before.
	 * Activation never contacts the server.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( self::updates_enabled() && ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * After an update from a version that kept no record of rule checks, a shop that turned rule
	 * updates on before would see "Not checked" until the next daily check. On the first admin visit
	 * the check runs once in the background instead. Only when the owner turned updates on.
	 *
	 * @return void
	 */
	public static function catch_up() {
		if ( self::updates_enabled() && null === self::attempt() && ! wp_next_scheduled( self::ONCE_HOOK ) ) {
			wp_schedule_single_event( time(), self::ONCE_HOOK );
		}
	}

	/**
	 * Stop the daily refresh. The cached copy stays until uninstall.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
		wp_clear_scheduled_hook( self::ONCE_HOOK );
	}

	/**
	 * Whether the merchant turned on automatic daily rule updates.
	 *
	 * @return bool
	 */
	public static function updates_enabled() {
		return 'yes' === get_option( self::UPDATES_OPTION, 'no' );
	}

	/**
	 * Turn automatic daily rule updates on or off. Turning them on also checks once now,
	 * since the merchant has just asked for updates.
	 *
	 * @param bool $enabled On or off.
	 * @return void
	 */
	public static function set_updates( $enabled ) {
		update_option( self::UPDATES_OPTION, $enabled ? 'yes' : 'no', false );
		wp_clear_scheduled_hook( self::CRON_HOOK );
		if ( $enabled ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::CRON_HOOK );
			self::refresh();
		}
	}

	/**
	 * Daily cron callback. Actions must not return a value.
	 *
	 * @return void
	 */
	public static function scheduled_refresh() {
		if ( self::updates_enabled() ) {
			self::refresh();
		}
	}

	/**
	 * Download the rules file and store it if it is valid. A failed download keeps the last good
	 * copy. Every try is recorded, so the Overview never shows the rules as fine after a failure.
	 *
	 * @return bool True when a new copy was stored.
	 */
	public static function refresh() {
		$ok = self::download();
		update_option(
			self::ATTEMPT_OPTION,
			array(
				'time' => time(),
				'ok'   => $ok,
			),
			false
		);
		return $ok;
	}

	/**
	 * The last rule check, null when none was recorded.
	 *
	 * @param mixed $value Stored value, read from the option when null.
	 * @return array{time:int,ok:bool}|null
	 */
	public static function attempt( $value = null ) {
		$value = null === $value ? get_option( self::ATTEMPT_OPTION, null ) : $value;
		if ( ! is_array( $value ) || ! isset( $value['time'], $value['ok'] ) || ! is_int( $value['time'] ) || ! is_bool( $value['ok'] ) ) {
			return null;
		}
		return array(
			'time' => $value['time'],
			'ok'   => $value['ok'],
		);
	}

	/**
	 * One download.
	 *
	 * @return bool
	 */
	private static function download() {
		$response = wp_remote_get(
			self::URL,
			array(
				'timeout' => 10,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}
		$file = self::parse( wp_remote_retrieve_body( $response ) );
		if ( null === $file ) {
			return false;
		}
		update_option( self::OPTION, $file, false );
		update_option( self::CHECKED_OPTION, time(), false );
		return true;
	}

	/**
	 * Time of the last rule check that brought a usable list, 0 when never.
	 *
	 * @return int
	 */
	public static function checked() {
		$time = get_option( self::CHECKED_OPTION, 0 );
		return is_numeric( $time ) ? max( 0, (int) $time ) : 0;
	}

	/**
	 * Decode and sanity check a rules file.
	 *
	 * The file comes from the network, so nothing in it is trusted: the schema must be the
	 * integer this code understands and every rule must be an object.
	 *
	 * @param string $body Raw JSON.
	 * @return array<mixed>|null The decoded file, or null if it is not usable.
	 */
	public static function parse( $body ) {
		$file = json_decode( (string) $body, true );
		if ( ! is_array( $file ) || ! isset( $file['rules'] ) || ! is_array( $file['rules'] ) ) {
			return null;
		}
		if ( ! isset( $file['schema'] ) || self::SUPPORTED_SCHEMA !== $file['schema'] ) {
			return null;
		}
		foreach ( $file['rules'] as $rule ) {
			if ( ! is_array( $rule ) ) {
				return null;
			}
		}
		return $file;
	}

	/**
	 * The rules file in use: the downloaded copy when it is at least as new as the bundled
	 * one, otherwise the copy that ships with the plugin. Null only if neither is usable.
	 *
	 * @return array<mixed>|null
	 */
	public static function get() {
		$stored  = get_option( self::OPTION, null );
		$stored  = is_array( $stored ) ? $stored : null;
		$bundled = self::bundled();
		if ( null === $stored || null === $bundled ) {
			return null === $stored ? $bundled : $stored;
		}
		return version_compare( self::text( $stored, 'version', '0' ), self::text( $bundled, 'version', '0' ), '>=' ) ? $stored : $bundled;
	}

	/**
	 * The rules file that ships with the plugin, or null if it is missing or invalid.
	 *
	 * @return array<mixed>|null
	 */
	public static function bundled() {
		if ( false === self::$bundled ) {
			$path          = SHOPPROOF_DIR . self::BUNDLED;
			$body          = is_readable( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file inside the plugin.
			self::$bundled = false === $body ? null : self::parse( $body );
		}
		return self::$bundled;
	}

	/**
	 * Rules a merchant may see: never ones held for review. A rule is held when it is marked for
	 * review, its status is pending_check, its confidence is low or it is unverified, even if the
	 * file says otherwise elsewhere (the same holds the rules validator enforces).
	 *
	 * @param array<mixed>|null $file Rules file.
	 * @return list<array<mixed>>
	 */
	public static function visible( $file ) {
		$rules = ( is_array( $file ) && isset( $file['rules'] ) && is_array( $file['rules'] ) ) ? $file['rules'] : array();
		$shown = array();
		foreach ( $rules as $rule ) {
			if ( is_array( $rule ) && ! self::held( $rule ) ) {
				$shown[] = $rule;
			}
		}
		return $shown;
	}

	/**
	 * Whether a rule is held for review and must not be shown.
	 *
	 * @param array<mixed> $rule Rule.
	 * @return bool
	 */
	public static function held( array $rule ) {
		if ( ! array_key_exists( 'review_required', $rule ) || false !== $rule['review_required'] ) {
			return true;
		}
		$holds = array(
			'status'       => 'pending_check',
			'confidence'   => 'low',
			'verification' => 'unverified',
		);
		foreach ( $holds as $key => $held ) {
			if ( isset( $rule[ $key ] ) && $held === $rule[ $key ] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Count visible rules per jurisdiction, in launch order.
	 *
	 * @param array<mixed>|null $file Rules file.
	 * @return array<string,int>
	 */
	public static function summarize( $file ) {
		$counts = array_fill_keys( self::LAUNCH_COUNTRIES, 0 );
		foreach ( self::visible( $file ) as $rule ) {
			$jurisdiction            = ( isset( $rule['jurisdiction'] ) && is_string( $rule['jurisdiction'] ) ) ? $rule['jurisdiction'] : '';
			$counts[ $jurisdiction ] = ( isset( $counts[ $jurisdiction ] ) ? $counts[ $jurisdiction ] : 0 ) + 1;
		}
		return $counts;
	}

	/**
	 * A text field of the rules file, or the fallback when it is missing or not text.
	 *
	 * @param array<mixed>|null $file     Rules file.
	 * @param string            $key      Field name, such as 'version' or 'disclaimer'.
	 * @param string            $fallback Value to use when the field is unusable.
	 * @return string
	 */
	public static function text( $file, $key, $fallback = '' ) {
		if ( is_array( $file ) && isset( $file[ $key ] ) && is_string( $file[ $key ] ) && '' !== $file[ $key ] ) {
			return $file[ $key ];
		}
		return $fallback;
	}

	/**
	 * The rules file's note shown above the rules, in the admin's language when it is the
	 * standard note (the rules file is English only).
	 *
	 * @param array<mixed>|null $file Rules file.
	 * @return string
	 */
	public static function disclaimer( $file ) {
		$text = self::text( $file, 'disclaimer', self::DEFAULT_DISCLAIMER );
		return self::DEFAULT_DISCLAIMER === $text ? __( 'Technical information to help shops comply. Not legal advice.', 'shopproof' ) : $text;
	}
}
