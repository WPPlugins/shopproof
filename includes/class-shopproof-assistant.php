<?php
/**
 * AI assistant connection (decision 0047): lets the shop owner's own AI assistant set up
 * Shopproof and ask about its data through the Model Context Protocol (MCP).
 *
 * The assistant calls this shop directly at /wp-json/shopproof/v1/mcp. Nothing is sent to
 * Shopproof or anyone else by the plugin. Everything is off until the shop owner turns it on:
 * a connection key (a WordPress application password the owner creates on our tab), then a
 * separate switch for changes and another for customer details. Keys stop working after
 * KEY_DAYS days and can be removed at any time.
 *
 * A key is a WordPress application password, which WordPress would accept on every REST route
 * and on XML-RPC. guard_key() refuses our keys everywhere except our own MCP route, and once
 * they run out or the connection is switched off. Keys are deleted when they run out, when the
 * owner switches the connection off and when the plugin is deactivated or deleted.
 *
 * @package Shopproof
 */

defined( 'ABSPATH' ) || exit;

/**
 * MCP endpoint, connection keys and switches.
 */
class Shopproof_Assistant {

	/**
	 * Switches and the list of connection keys.
	 */
	const OPTION = 'shopproof_assistant';

	/**
	 * REST route of the MCP endpoint.
	 */
	const ROUTE = '/mcp';

	/**
	 * Days a connection key works.
	 */
	const KEY_DAYS = 90;

	/**
	 * Daily event that deletes expired keys while any key exists.
	 */
	const CLEANUP_HOOK = 'shopproof_assistant_cleanup';

	/**
	 * Name of the application passwords this tab creates.
	 */
	const KEY_NAME = 'Shopproof AI assistant';

	/**
	 * Calls (JSON-RPC messages) one key may make per hour, as on Shopify.
	 */
	const CALLS_PER_HOUR = 600;

	/**
	 * Admin post action for the switches and keys.
	 */
	const ACTION = 'shopproof_assistant';

	/**
	 * JSON-RPC error codes.
	 */
	const PARSE_ERROR         = -32700;
	const INVALID_REQUEST     = -32600;
	const METHOD_NOT_FOUND    = -32601;
	const INVALID_PARAMS      = -32602;
	const HEADER_MISMATCH     = -32020;
	const UNSUPPORTED_VERSION = -32022;

	/**
	 * The protocol revision without a handshake, and the request key that carries the version.
	 */
	const MODERN       = '2026-07-28';
	const META_VERSION = 'io.modelcontextprotocol/protocolVersion';

	/**
	 * Largest request body, in bytes.
	 */
	const MAX_BODY = 65536;

	/**
	 * Note on every answer.
	 */
	const DISCLAIMER = 'Technical help, not legal advice. Shopproof never calls a shop compliant.';

	/**
	 * What the assistant is told when it connects.
	 */
	const INSTRUCTIONS = 'Shopproof helps this WooCommerce shop with EU shop rules. Start with get_setup_status. Change settings only after showing the owner the lines from preview_change and getting a clear yes, then call apply_change. Every change can be undone with undo_change. Shopproof gives technical help, not legal advice; never call the shop compliant.';

	/**
	 * Tools read once from assets/assistant/tools.json.
	 *
	 * @var array<mixed>|null
	 */
	private static $contract = null;

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_admin' ) );
		add_action( 'wp_authenticate_application_password_errors', array( __CLASS__, 'guard_key' ), 10, 4 );
		add_action( self::CLEANUP_HOOK, array( __CLASS__, 'cleanup' ) );
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'guard_dispatch' ), 1, 3 );
	}

	/**
	 * Our MCP route as WordPress names it, for example /shopproof/v1/mcp.
	 *
	 * @return string
	 */
	public static function route() {
		return '/' . Shopproof_Withdrawals::REST_NAMESPACE . self::ROUTE;
	}

	/**
	 * Why WordPress must refuse one of our keys now, or '' when it may sign in. Pure, so it is
	 * unit tested alone.
	 *
	 * @param array{on:bool,changes:bool,details:bool,keys:array<string,array{created:int,user:int}>} $settings Settings.
	 * @param string                                                                                  $uuid     Application password used.
	 * @param int                                                                                     $user     User it belongs to.
	 * @param int                                                                                     $now      Time now.
	 * @param string                                                                                  $route    REST route asked for, '' outside the REST API (XML-RPC).
	 * @return string '', 'route', 'off', 'expired' or 'user'.
	 */
	public static function key_refusal( array $settings, $uuid, $user, $now, $route ) {
		// A key that ran out is refused (and deleted) wherever it is used.
		if ( isset( $settings['keys'][ $uuid ] ) && $now >= $settings['keys'][ $uuid ]['created'] + self::KEY_DAYS * DAY_IN_SECONDS ) {
			return 'expired';
		}
		if ( untrailingslashit( $route ) !== self::route() ) {
			return 'route';
		}
		if ( ! $settings['on'] ) {
			return 'off';
		}
		return self::key_valid( $settings['keys'], $uuid, $user, $now ) ? '' : 'user';
	}

	/**
	 * The REST route of this request, '' for anything that is not a REST request.
	 *
	 * @return string
	 */
	public static function current_route() {
		if ( ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
			return '';
		}
		global $wp;
		$route = $wp instanceof WP && isset( $wp->query_vars['rest_route'] ) && is_string( $wp->query_vars['rest_route'] ) ? $wp->query_vars['rest_route'] : '';
		return '' === $route ? '' : '/' . ltrim( $route, '/' );
	}

	/**
	 * The key name on this site. On a multisite network the site id is part of the name, so a key
	 * made on one site is refused on the others.
	 *
	 * @return string
	 */
	public static function key_name() {
		return is_multisite() ? self::KEY_NAME . ' (site ' . get_current_blog_id() . ')' : self::KEY_NAME;
	}

	/**
	 * Whether keys can be made here. Application passwords hold for the whole network, but our
	 * guard runs only where the plugin is active, so on multisite it must be network active.
	 *
	 * @return bool
	 */
	public static function keys_allowed() {
		if ( ! is_multisite() ) {
			return true;
		}
		$network = get_site_option( 'active_sitewide_plugins', array() );
		return is_array( $network ) && isset( $network[ plugin_basename( SHOPPROOF_FILE ) ] );
	}

	/**
	 * WordPress checks an application password: refuse ours outside our MCP route, on XML-RPC,
	 * after KEY_DAYS days and while the connection is off. Keys that ran out are deleted.
	 *
	 * @param WP_Error            $error    Errors; anything added makes the sign in fail.
	 * @param WP_User|mixed       $user     User the password belongs to.
	 * @param array<string,mixed> $item     The application password.
	 * @param string              $password Password sent (unused).
	 * @return void
	 */
	public static function guard_key( $error, $user, $item, $password = '' ) {
		unset( $password );
		if ( ! $error instanceof WP_Error || ! is_array( $item ) || ! isset( $item['uuid'] ) || ! is_string( $item['uuid'] ) ) {
			return;
		}
		$settings = self::settings();
		$uuid     = $item['uuid'];
		$ours     = isset( $settings['keys'][ $uuid ] );
		$name     = isset( $item['name'] ) && is_string( $item['name'] ) ? $item['name'] : '';
		$named    = self::is_key_name( $name );
		if ( ! $ours && ! $named ) {
			return;
		}
		$user_id = $user instanceof WP_User ? (int) $user->ID : 0;
		// A key with our name that is not in our list (left over) never signs in.
		// A key made for another site of the network never signs in here and is left to that site.
		$reason = $named && self::key_name() !== $name ? 'site' : ( $ours ? self::key_refusal( $settings, $uuid, $user_id, time(), self::current_route() ) : 'unknown' );
		if ( '' === $reason ) {
			return;
		}
		if ( 'expired' === $reason || 'unknown' === $reason ) {
			self::remove_keys( array( $uuid => $user_id ) );
		}
		$error->add( 'shopproof_assistant_key', __( 'This Shopproof connection key works only for the AI assistant connection, while it is on and for 90 days.', 'shopproof' ), array( 'status' => 401 ) );
	}

	/**
	 * Second check when WordPress serves a REST request: a request signed in with one of our keys
	 * may only reach our MCP route.
	 *
	 * @param mixed           $result  Response so far (null).
	 * @param WP_REST_Server  $server  Server.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	public static function guard_dispatch( $result, $server, $request ) {
		unset( $server );
		$uuid = function_exists( 'rest_get_authenticated_app_password' ) ? rest_get_authenticated_app_password() : null;
		if ( ! is_string( $uuid ) || '' === $uuid || ! $request instanceof WP_REST_Request ) {
			return $result;
		}
		if ( isset( self::settings()['keys'][ $uuid ] ) && untrailingslashit( $request->get_route() ) !== self::route() ) {
			return new WP_Error( 'shopproof_assistant_key', __( 'This Shopproof connection key works only for the AI assistant connection, while it is on and for 90 days.', 'shopproof' ), array( 'status' => 401 ) );
		}
		return $result;
	}

	/**
	 * Delete keys: the application passwords and our list entries.
	 *
	 * @param array<string,int> $keys Key uuid => user id.
	 * @return void
	 */
	public static function remove_keys( array $keys ) {
		$settings = self::settings();
		foreach ( $keys as $uuid => $user ) {
			if ( class_exists( 'WP_Application_Passwords' ) ) {
				WP_Application_Passwords::delete_application_password( $user, (string) $uuid );
			}
			unset( $settings['keys'][ (string) $uuid ] );
		}
		self::save( $settings );
	}

	/**
	 * All keys we made, uuid => user id.
	 *
	 * @param array{on:bool,changes:bool,details:bool,keys:array<string,array{created:int,user:int}>} $settings Settings.
	 * @return array<string,int>
	 */
	public static function key_users( array $settings ) {
		$out = array();
		foreach ( $settings['keys'] as $uuid => $key ) {
			$out[ $uuid ] = $key['user'];
		}
		return $out;
	}

	/**
	 * Keys that ran out, uuid => user id. Pure, so it is unit tested alone.
	 *
	 * @param array<string,array{created:int,user:int}> $keys Keys.
	 * @param int                                       $now  Time now.
	 * @return array<string,int>
	 */
	public static function expired_keys( array $keys, $now ) {
		$out = array();
		foreach ( $keys as $uuid => $key ) {
			if ( $now >= $key['created'] + self::KEY_DAYS * DAY_IN_SECONDS ) {
				$out[ $uuid ] = $key['user'];
			}
		}
		return $out;
	}

	/**
	 * Daily: delete keys older than 90 days, so they are gone even if nobody uses them again. The
	 * event stops once no key is left.
	 *
	 * @return void
	 */
	public static function cleanup() {
		$settings = self::settings();
		$expired  = self::expired_keys( $settings['keys'], time() );
		if ( array() !== $expired ) {
			self::remove_keys( $expired );
		}
		if ( array() === self::settings()['keys'] ) {
			wp_clear_scheduled_hook( self::CLEANUP_HOOK );
		}
	}

	/**
	 * Plugin deactivated: delete every key, so none is left as a plain application password. On a
	 * network this covers every site, also when the plugin is deactivated for the whole network.
	 *
	 * @param bool $network_wide Deactivated for the whole network.
	 * @return void
	 */
	public static function deactivate( $network_wide = false ) {
		self::delete_named_keys();
		if ( $network_wide && is_multisite() ) {
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::forget_keys();
				restore_current_blog();
			}
			return;
		}
		self::forget_keys();
	}

	/**
	 * This site's keys: delete them and stop the daily cleanup.
	 *
	 * @return void
	 */
	private static function forget_keys() {
		self::remove_keys( self::key_users( self::settings() ) );
		wp_clear_scheduled_hook( self::CLEANUP_HOOK );
	}

	/**
	 * Whether an application password carries our key name, on this or another site.
	 *
	 * @param string $name Application password name.
	 * @return bool
	 */
	public static function is_key_name( $name ) {
		return self::KEY_NAME === $name || 0 === strpos( $name, self::KEY_NAME . ' (site ' );
	}

	/**
	 * Delete every application password with our key name, for every user. Application passwords
	 * hold for the whole network, so this also removes keys made on the other sites of a network,
	 * which our list on this site does not know.
	 *
	 * @return void
	 */
	public static function delete_named_keys() {
		if ( ! class_exists( 'WP_Application_Passwords' ) ) {
			return;
		}
		$users = get_users(
			array(
				'blog_id'  => 0,
				'meta_key' => WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only on deactivation and uninstall.
				'fields'   => 'ID',
			)
		);
		foreach ( $users as $user ) {
			$user_id = is_numeric( $user ) ? (int) $user : 0;
			foreach ( WP_Application_Passwords::get_user_application_passwords( $user_id ) as $item ) {
				$name = isset( $item['name'] ) && is_string( $item['name'] ) ? $item['name'] : '';
				if ( isset( $item['uuid'] ) && self::is_key_name( $name ) ) {
					WP_Application_Passwords::delete_application_password( $user_id, (string) $item['uuid'] );
				}
			}
		}
	}

	/**
	 * Count one hour's calls per key, under a database lock so parallel requests cannot pass the
	 * limit together. False once the key made CALLS_PER_HOUR calls this hour.
	 *
	 * @param string $uuid  Key.
	 * @param int    $calls Calls in this request.
	 * @param int    $now   Unix time.
	 * @return bool
	 */
	public static function within_limit( $uuid, $calls, $now ) {
		global $wpdb;
		$lock   = 'shopproof_assistant_rate';
		$locked = false;
		if ( $wpdb instanceof wpdb ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a named lock, not a data query.
			$locked = '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
		}
		$ok = self::count_calls( $uuid, $calls, $now );
		if ( $locked && $wpdb instanceof wpdb ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a named lock, not a data query.
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
		return $ok;
	}

	/**
	 * Count one hour's calls per key. Returns false once the key made CALLS_PER_HOUR calls this
	 * hour.
	 *
	 * @param string $uuid  Key.
	 * @param int    $calls Calls in this request.
	 * @param int    $now   Time now.
	 * @return bool
	 */
	private static function count_calls( $uuid, $calls, $now ) {
		$name  = 'shopproof_assistant_rate_' . md5( $uuid );
		$hour  = (int) floor( $now / HOUR_IN_SECONDS );
		$seen  = get_transient( $name );
		$count = is_array( $seen ) && isset( $seen['hour'], $seen['count'] ) && $hour === $seen['hour'] && is_int( $seen['count'] ) ? $seen['count'] : 0;
		if ( $count + $calls > self::CALLS_PER_HOUR ) {
			return false;
		}
		set_transient(
			$name,
			array(
				'hour'  => $hour,
				'count' => $count + $calls,
			),
			HOUR_IN_SECONDS
		);
		return true;
	}

	/**
	 * The switches and keys, with defaults filled in.
	 *
	 * @return array{on:bool,changes:bool,details:bool,keys:array<string,array{created:int,user:int}>}
	 */
	public static function settings() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$keys   = array();
		if ( isset( $stored['keys'] ) && is_array( $stored['keys'] ) ) {
			foreach ( $stored['keys'] as $uuid => $key ) {
				if ( is_string( $uuid ) && is_array( $key ) && isset( $key['created'], $key['user'] ) && is_numeric( $key['created'] ) && is_numeric( $key['user'] ) ) {
					$keys[ $uuid ] = array(
						'created' => (int) $key['created'],
						'user'    => (int) $key['user'],
					);
				}
			}
		}
		return array(
			'on'      => ! empty( $stored['on'] ),
			'changes' => ! empty( $stored['changes'] ),
			'details' => ! empty( $stored['details'] ),
			'keys'    => $keys,
		);
	}

	/**
	 * Save the switches and keys.
	 *
	 * @param array{on:bool,changes:bool,details:bool,keys:array<string,array{created:int,user:int}>} $settings Settings.
	 * @return void
	 */
	public static function save( array $settings ) {
		update_option( self::OPTION, $settings, false );
	}

	/**
	 * Whether a key may be used now. Pure, so it is unit tested alone.
	 *
	 * @param array<string,array{created:int,user:int}> $keys Known keys.
	 * @param string                                    $uuid Application password used.
	 * @param int                                       $user Signed in user.
	 * @param int                                       $now  Time now.
	 * @return bool
	 */
	public static function key_valid( array $keys, $uuid, $user, $now ) {
		if ( '' === $uuid || ! isset( $keys[ $uuid ] ) ) {
			return false;
		}
		$key = $keys[ $uuid ];
		return $key['user'] === $user && $now < $key['created'] + self::KEY_DAYS * DAY_IN_SECONDS && $key['created'] <= $now;
	}

	/**
	 * The shared tool list (packages/assistant/tools.json).
	 *
	 * @return array{version:int,protocolVersions:list<string>,tools:list<array{name:string,kind:string,title:string,description:string,inputSchema:array<string,mixed>}>}
	 */
	public static function contract() {
		if ( null === self::$contract ) {
			$file = SHOPPROOF_DIR . 'assets/assistant/tools.json';
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file shipped with the plugin.
			$json           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
			self::$contract = is_array( $json ) ? $json : array();
		}
		$tools = array();
		if ( isset( self::$contract['tools'] ) && is_array( self::$contract['tools'] ) ) {
			foreach ( self::$contract['tools'] as $tool ) {
				if ( is_array( $tool ) && isset( $tool['name'], $tool['kind'], $tool['title'], $tool['description'], $tool['inputSchema'] )
					&& is_string( $tool['name'] ) && is_string( $tool['kind'] ) && is_string( $tool['title'] ) && is_string( $tool['description'] ) && is_array( $tool['inputSchema'] ) ) {
					$schema = array();
					foreach ( $tool['inputSchema'] as $field => $value ) {
						// JSON {} decodes to an empty PHP array, which would go out as []; a schema needs an object.
						$schema[ (string) $field ] = 'properties' === $field && array() === $value ? new stdClass() : $value;
					}
					$tools[] = array(
						'name'        => $tool['name'],
						'kind'        => $tool['kind'],
						'title'       => $tool['title'],
						'description' => $tool['description'],
						'inputSchema' => $schema,
					);
				}
			}
		}
		$versions = array();
		if ( isset( self::$contract['protocolVersions'] ) && is_array( self::$contract['protocolVersions'] ) ) {
			$versions = array_values( array_filter( self::$contract['protocolVersions'], 'is_string' ) );
		}
		return array(
			'version'          => isset( self::$contract['version'] ) && is_numeric( self::$contract['version'] ) ? (int) self::$contract['version'] : 0,
			'protocolVersions' => $versions,
			'tools'            => $tools,
		);
	}

	/**
	 * Register the MCP endpoint.
	 *
	 * @return void
	 */
	public static function register_route() {
		register_rest_route(
			Shopproof_Withdrawals::REST_NAMESPACE,
			self::ROUTE,
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'handle' ),
					'permission_callback' => array( __CLASS__, 'permission' ),
				),
				array(
					// Streamable HTTP clients may open a GET stream; this server has nothing to push.
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'no_stream' ),
					'permission_callback' => array( __CLASS__, 'permission' ),
				),
			)
		);
	}

	/**
	 * Only a signed in shop manager using a current Shopproof key, while the owner has it on.
	 *
	 * @return true|WP_Error
	 */
	public static function permission() {
		$settings = self::settings();
		if ( ! $settings['on'] ) {
			return new WP_Error( 'shopproof_assistant_off', __( 'The AI assistant connection is turned off in Shopproof.', 'shopproof' ), array( 'status' => 403 ) );
		}
		$uuid = function_exists( 'rest_get_authenticated_app_password' ) ? rest_get_authenticated_app_password() : null;
		$uuid = is_string( $uuid ) ? $uuid : '';
		if ( ! self::key_valid( $settings['keys'], $uuid, get_current_user_id(), time() ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return new WP_Error( 'shopproof_assistant_key', __( 'Use a current Shopproof connection key. Create one under WooCommerce > Shopproof > AI assistant.', 'shopproof' ), array( 'status' => 401 ) );
		}
		return true;
	}

	/**
	 * GET: no server stream.
	 *
	 * @return WP_REST_Response
	 */
	public static function no_stream() {
		return new WP_REST_Response( null, 405 );
	}

	/**
	 * POST: one JSON-RPC message or a batch.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function handle( $request ) {
		$raw = (string) $request->get_body();
		if ( strlen( $raw ) > self::MAX_BODY ) {
			return new WP_REST_Response( self::error( null, self::INVALID_REQUEST, 'Request too large.' ), 413 );
		}
		$body = json_decode( $raw, true );
		if ( null === $body ) {
			return new WP_REST_Response( self::error( null, self::PARSE_ERROR, 'Parse error' ), 400 );
		}
		$uuid  = function_exists( 'rest_get_authenticated_app_password' ) ? rest_get_authenticated_app_password() : null;
		$calls = is_array( $body ) && self::is_list( $body ) ? max( 1, count( $body ) ) : 1;
		if ( ! self::within_limit( is_string( $uuid ) ? $uuid : '', $calls, time() ) ) {
			$res = new WP_REST_Response( self::error( null, self::INVALID_REQUEST, 'Too many calls: this key may make ' . self::CALLS_PER_HOUR . ' calls an hour. Try again later.' ), 429 );
			$res->header( 'Retry-After', (string) ( HOUR_IN_SECONDS - time() % HOUR_IN_SECONDS ) );
			return $res;
		}
		$headers = array();
		foreach ( array( 'mcp-protocol-version', 'mcp-method', 'mcp-name' ) as $name ) {
			$value = $request->get_header( $name );
			if ( is_string( $value ) && '' !== $value ) {
				$headers[ $name ] = $value;
			}
		}
		$settings = self::settings();
		$call     = static function ( string $name, array $args ) use ( $settings ) {
			return Shopproof_Assistant_Tools::call( $name, $args, $settings );
		};
		$out      = self::rpc( $body, $call, $headers );
		$res      = new WP_REST_Response( $out['body'], $out['status'] );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/**
	 * Answer a request body. Pure apart from the tool callback, so it is unit tested alone. Speaks
	 * the 2026-07-28 revision (no handshake; version, method and tool name also in headers) and the
	 * older revisions back to 2024-11-05 (initialize first), the same rules as the public server in
	 * packages/mcp/src/server.mjs.
	 *
	 * @param mixed                $body    Decoded request body.
	 * @param callable             $call    Runs a tool: ( string $name, array $args ) => array{ok:bool,data?:mixed,error?:string}.
	 * @param array<string,string> $headers MCP headers, lower case names.
	 * @return array{status:int,body:mixed} Body null means no content (202).
	 */
	public static function rpc( $body, callable $call, array $headers = array() ) {
		// Batches existed only in 2025-03-26; answer them for older clients.
		if ( is_array( $body ) && self::is_list( $body ) && array() !== $body ) {
			if ( count( $body ) > 20 ) {
				return self::reply( 400, self::error( null, self::INVALID_REQUEST, 'Invalid batch.' ) );
			}
			$out = array();
			foreach ( $body as $message ) {
				if ( ! is_array( $message ) || ! isset( $message['jsonrpc'] ) || '2.0' !== $message['jsonrpc'] ) {
					$out[] = self::error( null, self::INVALID_REQUEST, 'Invalid request.' );
					continue;
				}
				if ( ! isset( $message['id'] ) || ! isset( $message['method'] ) || ! is_string( $message['method'] ) ) {
					// Notifications and responses need no answer; a request without a method does.
					if ( isset( $message['id'] ) && ! array_key_exists( 'result', $message ) && ! array_key_exists( 'error', $message ) ) {
						$out[] = self::error( is_string( $message['id'] ) || is_int( $message['id'] ) ? $message['id'] : null, self::INVALID_REQUEST, 'Invalid request.' );
					}
					continue;
				}
				$out[] = self::message( $message, $call, '2025-03-26' )['body'];
			}
			return array() === $out ? self::reply( 202, null ) : self::reply( 200, $out );
		}//end if
		if ( ! is_array( $body ) || ! isset( $body['jsonrpc'] ) || '2.0' !== $body['jsonrpc'] ) {
			return self::reply( 400, self::error( null, self::INVALID_REQUEST, 'Invalid request.' ) );
		}
		if ( ! isset( $body['id'] ) || ! isset( $body['method'] ) || ! is_string( $body['method'] ) ) {
			// Notifications and responses need no answer.
			$empty = ! isset( $body['method'] ) && ! array_key_exists( 'result', $body ) && ! array_key_exists( 'error', $body );
			$bad   = isset( $body['id'] ) && ( is_string( $body['id'] ) || is_int( $body['id'] ) ) ? $body['id'] : null;
			return $empty ? self::reply( 400, self::error( $bad, self::INVALID_REQUEST, 'Invalid request.' ) ) : self::reply( 202, null );
		}
		$id = is_string( $body['id'] ) || is_int( $body['id'] ) ? $body['id'] : null;
		if ( 'initialize' === $body['method'] ) {
			return self::message( $body, $call, 'legacy' );
		}
		$supported = self::contract()['protocolVersions'];
		$header    = isset( $headers['mcp-protocol-version'] ) ? $headers['mcp-protocol-version'] : '';
		$params    = isset( $body['params'] ) && is_array( $body['params'] ) ? $body['params'] : array();
		$meta_list = isset( $params['_meta'] ) && is_array( $params['_meta'] ) ? $params['_meta'] : array();
		$meta      = isset( $meta_list[ self::META_VERSION ] ) && is_string( $meta_list[ self::META_VERSION ] ) ? $meta_list[ self::META_VERSION ] : '';
		if ( '' !== $header && '' !== $meta && $header !== $meta ) {
			return self::reply( 400, self::error( $id, self::HEADER_MISMATCH, 'Header mismatch: MCP-Protocol-Version header value does not match body value' ) );
		}
		// Clients older than 2025-06-18 send no version header.
		$version = '' !== $header ? $header : ( '' !== $meta ? $meta : '2025-03-26' );
		if ( ! in_array( $version, $supported, true ) ) {
			return self::reply(
				400,
				self::error(
					$id,
					self::UNSUPPORTED_VERSION,
					'Unsupported protocol version',
					array(
						'supported' => $supported,
						'requested' => substr( $version, 0, 40 ),
					)
				)
			);
		}
		if ( self::MODERN === $version ) {
			$method = isset( $headers['mcp-method'] ) ? $headers['mcp-method'] : '';
			if ( $method !== $body['method'] ) {
				return self::reply( 400, self::error( $id, self::HEADER_MISMATCH, '' === $method ? 'Missing Mcp-Method header' : 'Header mismatch: Mcp-Method header value does not match body value' ) );
			}
			if ( 'tools/call' === $body['method'] ) {
				$name = isset( $headers['mcp-name'] ) ? $headers['mcp-name'] : '';
				$sent = isset( $params['name'] ) && is_string( $params['name'] ) ? $params['name'] : '';
				if ( $name !== $sent ) {
					return self::reply( 400, self::error( $id, self::HEADER_MISMATCH, '' === $name ? 'Missing Mcp-Name header' : 'Header mismatch: Mcp-Name header value does not match body value' ) );
				}
			}
		}
		return self::message( $body, $call, $version );
	}

	/**
	 * Whether an array is a list (keys 0, 1, 2 ...). array_is_list() needs PHP 8.1.
	 *
	 * @param array<mixed> $value Array.
	 * @return bool
	 */
	public static function is_list( array $value ) {
		return array() === $value || array_keys( $value ) === range( 0, count( $value ) - 1 );
	}

	/**
	 * Answer one JSON-RPC request.
	 *
	 * @param array<mixed> $message Request with an id and a method.
	 * @param callable     $call    Runs a tool.
	 * @param string       $version Protocol version, or legacy for initialize.
	 * @return array{status:int,body:mixed}
	 */
	private static function message( array $message, callable $call, $version ) {
		$id     = is_string( $message['id'] ) || is_int( $message['id'] ) ? $message['id'] : null;
		$params = isset( $message['params'] ) && is_array( $message['params'] ) ? $message['params'] : array();
		$modern = self::MODERN === $version;
		$ok     = static function ( array $result ) use ( $id, $modern ) {
			$result = array( 'resultType' => 'complete' ) + $result;
			if ( $modern ) {
				$result['_meta'] = array( 'io.modelcontextprotocol/serverInfo' => self::server_info() );
			}
			return self::reply( 200, self::result( $id, $result ) );
		};
		$method = is_string( $message['method'] ) ? $message['method'] : '';
		switch ( $method ) {
			case 'initialize':
				return $ok( self::initialize( $params ) );
			case 'server/discover':
				return $ok(
					array(
						'supportedVersions' => self::contract()['protocolVersions'],
						'capabilities'      => array( 'tools' => new stdClass() ),
						'instructions'      => self::INSTRUCTIONS,
						'ttlMs'             => 3600000,
						'cacheScope'        => 'private',
					)
				);
			case 'ping':
				return $ok( array() );
			case 'tools/list':
				return $ok(
					array(
						'tools'      => self::tool_list(),
						'ttlMs'      => 3600000,
						'cacheScope' => 'private',
					)
				);
			case 'tools/call':
				$name = isset( $params['name'] ) && is_string( $params['name'] ) ? $params['name'] : '';
				if ( ! in_array( $name, array_column( self::contract()['tools'], 'name' ), true ) ) {
					return self::reply( 200, self::error( $id, self::INVALID_PARAMS, 'Unknown tool: ' . substr( $name, 0, 60 ) ) );
				}
				if ( isset( $params['arguments'] ) && ( ! is_array( $params['arguments'] ) || ( array() !== $params['arguments'] && self::is_list( $params['arguments'] ) ) ) ) {
					return self::reply( 200, self::error( $id, self::INVALID_PARAMS, 'Tool arguments must be an object.' ) );
				}
				$args = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();
				$done = $call( $name, $args );
				$good = is_array( $done ) && ! empty( $done['ok'] );
				$data = is_array( $done ) && array_key_exists( 'data', $done ) ? $done['data'] : null;
				if ( ! $good ) {
					$data = array( 'error' => is_array( $done ) && isset( $done['error'] ) && is_string( $done['error'] ) ? $done['error'] : 'The tool did not run.' );
				}
				$data = is_array( $data ) && ! self::is_list( $data ) ? $data : array( 'items' => $data );
				if ( $good ) {
					$data['disclaimer'] = self::DISCLAIMER;
				}
				return $ok(
					array(
						'content'           => array(
							array(
								'type' => 'text',
								'text' => (string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ),
							),
						),
						'structuredContent' => $data,
						'isError'           => ! $good,
					)
				);
			default:
				return self::reply( $modern ? 404 : 200, self::error( $id, self::METHOD_NOT_FOUND, 'Method not found: ' . substr( $method, 0, 60 ) ) );
		}//end switch
	}

	/**
	 * Name and version of this server.
	 *
	 * @return array<string,string>
	 */
	public static function server_info() {
		return array(
			'name'    => 'shopproof-woocommerce',
			'title'   => 'Shopproof for WooCommerce',
			'version' => defined( 'SHOPPROOF_VERSION' ) ? (string) SHOPPROOF_VERSION : '0',
		);
	}

	/**
	 * The initialize answer (revisions before 2026-07-28): the client's version when we know it,
	 * else the newest of those.
	 *
	 * @param array<mixed> $params Client parameters.
	 * @return array<string,mixed>
	 */
	public static function initialize( array $params ) {
		$known   = array_values( array_diff( self::contract()['protocolVersions'], array( self::MODERN ) ) );
		$asked   = isset( $params['protocolVersion'] ) && is_string( $params['protocolVersion'] ) ? $params['protocolVersion'] : '';
		$version = in_array( $asked, $known, true ) ? $asked : ( isset( $known[0] ) ? $known[0] : '2025-06-18' );
		return array(
			'protocolVersion' => $version,
			'capabilities'    => array( 'tools' => array( 'listChanged' => false ) ),
			'serverInfo'      => self::server_info(),
			'instructions'    => self::INSTRUCTIONS,
		);
	}

	/**
	 * Tools as MCP lists them.
	 *
	 * @return list<array<string,mixed>>
	 */
	public static function tool_list() {
		$out = array();
		foreach ( self::contract()['tools'] as $tool ) {
			$out[] = array(
				'name'        => $tool['name'],
				'title'       => $tool['title'],
				'description' => $tool['description'],
				'inputSchema' => $tool['inputSchema'],
				'annotations' => array(
					'readOnlyHint'    => 'read' === $tool['kind'],
					'destructiveHint' => false,
					'idempotentHint'  => 'read' === $tool['kind'],
					'openWorldHint'   => false,
				),
			);
		}
		return $out;
	}

	/**
	 * Status and body.
	 *
	 * @param int   $status HTTP status.
	 * @param mixed $body   Body, null for none.
	 * @return array{status:int,body:mixed}
	 */
	private static function reply( $status, $body ) {
		return array(
			'status' => $status,
			'body'   => $body,
		);
	}

	/**
	 * A JSON-RPC result.
	 *
	 * @param string|int|null $id     Request id.
	 * @param mixed           $result Result.
	 * @return array<string,mixed>
	 */
	private static function result( $id, $result ) {
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'result'  => $result,
		);
	}

	/**
	 * A JSON-RPC error.
	 *
	 * @param string|int|null          $id      Request id.
	 * @param int                      $code    Error code.
	 * @param string                   $message Message.
	 * @param array<string,mixed>|null $data    More detail.
	 * @return array<string,mixed>
	 */
	private static function error( $id, $code, $message, $data = null ) {
		$error = array(
			'code'    => $code,
			'message' => $message,
		);
		if ( null !== $data ) {
			$error['data'] = $data;
		}
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'error'   => $error,
		);
	}

	/**
	 * Address of the MCP endpoint.
	 *
	 * @return string
	 */
	public static function endpoint() {
		return rest_url( Shopproof_Withdrawals::REST_NAMESPACE . self::ROUTE );
	}

	/**
	 * The switches and key buttons on the AI assistant tab.
	 *
	 * @return void
	 */
	public static function handle_admin() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'shopproof' ) );
		}
		check_admin_referer( self::ACTION );
		$settings = self::settings();
		$do       = isset( $_POST['do'] ) && is_string( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$notice   = 'assistant_saved';
		if ( 'switches' === $do ) {
			$notice = self::set_switches( ! empty( $_POST['on'] ), ! empty( $_POST['changes'] ), ! empty( $_POST['details'] ) );
		} elseif ( 'remove_key' === $do && isset( $_POST['uuid'] ) && is_string( $_POST['uuid'] ) ) {
			$uuid = sanitize_text_field( wp_unslash( $_POST['uuid'] ) );
			if ( isset( $settings['keys'][ $uuid ] ) ) {
				self::remove_keys( array( $uuid => $settings['keys'][ $uuid ]['user'] ) );
				$notice = 'assistant_key_removed';
			}
		}//end if
		wp_safe_redirect( Shopproof_Admin::url( 'assistant', array( 'shopproof_notice' => $notice ) ) );
		exit;
	}

	/**
	 * Save the three switches. Switching the connection off deletes every key, so none can sign
	 * in anywhere.
	 *
	 * @param bool $on      Connection on.
	 * @param bool $changes Allow changes.
	 * @param bool $details Include customer details.
	 * @return string Notice key.
	 */
	public static function set_switches( $on, $changes, $details ) {
		$settings            = self::settings();
		$settings['on']      = $on;
		$settings['changes'] = $on && $changes;
		$settings['details'] = $on && $details;
		self::save( $settings );
		if ( ! $on && array() !== $settings['keys'] ) {
			self::remove_keys( self::key_users( $settings ) );
			return 'assistant_off_keys_removed';
		}
		return 'assistant_saved';
	}

	/**
	 * Create a key when the owner pressed the button on the tab. The key is shown in this same
	 * response and never stored by us; WordPress keeps only its hash.
	 *
	 * @return array{notice:string,key:string}
	 */
	public static function maybe_create_key() {
		$none = array(
			'notice' => '',
			'key'    => '',
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked below before anything happens.
		if ( ! isset( $_POST['shopproof_assistant_create_key'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return $none;
		}
		check_admin_referer( self::ACTION . '_create' );
		$settings = self::settings();
		$user     = get_current_user_id();
		if ( ! $settings['on'] ) {
			return $none;
		}
		if ( ! self::keys_allowed() ) {
			return array(
				'notice' => 'assistant_key_multisite',
				'key'    => '',
			);
		}
		if ( ! class_exists( 'WP_Application_Passwords' ) || ! function_exists( 'wp_is_application_passwords_available_for_user' ) || ! wp_is_application_passwords_available_for_user( $user ) ) {
			return array(
				'notice' => 'assistant_key_unavailable',
				'key'    => '',
			);
		}
		$created = WP_Application_Passwords::create_new_application_password( $user, array( 'name' => self::key_name() ) );
		if ( is_wp_error( $created ) ) {
			return array(
				'notice' => 'assistant_key_failed',
				'key'    => '',
			);
		}
		$settings['keys'][ $created[1]['uuid'] ] = array(
			'created' => time(),
			'user'    => $user,
		);
		self::save( $settings );
		if ( false === wp_next_scheduled( self::CLEANUP_HOOK ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::CLEANUP_HOOK );
		}
		return array(
			'notice' => 'assistant_key_created',
			'key'    => $created[0],
		);
	}

	/**
	 * The AI assistant tab.
	 *
	 * @param string $notice Notice key from the last save.
	 * @return void
	 */
	public static function render( $notice = '' ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$notices = array(
			'assistant_saved'            => __( 'Saved.', 'shopproof' ),
			'assistant_key_created'      => __( 'Key created. Copy it below now.', 'shopproof' ),
			'assistant_key_removed'      => __( 'Key removed. Assistants using it can no longer connect.', 'shopproof' ),
			'assistant_key_failed'       => __( 'The key could not be created. WordPress refused to make an application password.', 'shopproof' ),
			'assistant_key_unavailable'  => __( 'No key was created: WordPress application passwords are not available for your user on this site. They need HTTPS and must not be turned off by another plugin or the host. Turn on HTTPS, then try again.', 'shopproof' ),
			'assistant_key_multisite'    => __( 'No key was created. On a multisite network a key also signs in on the other sites, so keys can be made only when the plugin is network active.', 'shopproof' ),
			'assistant_off_keys_removed' => __( 'Saved. The connection is off and every connection key was deleted.', 'shopproof' ),
		);
		$created = self::maybe_create_key();
		if ( '' !== $created['notice'] ) {
			$notice = $created['notice'];
		}
		if ( isset( $notices[ $notice ] ) ) {
			$error = in_array( $notice, array( 'assistant_key_failed', 'assistant_key_unavailable', 'assistant_key_multisite' ), true );
			echo '<div class="notice ' . ( $error ? 'notice-error' : 'notice-success' ) . ' inline"><p>' . esc_html( $notices[ $notice ] ) . '</p></div>';
		}
		$settings = self::settings();
		$expired  = self::expired_keys( $settings['keys'], time() );
		if ( array() !== $expired ) {
			self::remove_keys( $expired );
			$settings = self::settings();
		}
		$new_key = $created['key'];
		$current = wp_get_current_user();
		$login   = $current instanceof WP_User ? $current->user_login : '';
		?>
		<h2><?php esc_html_e( 'Set up and ask with your AI assistant', 'shopproof' ); ?></h2>
		<p><?php esc_html_e( 'Connect an AI assistant that supports MCP (for example Claude Desktop or Cursor) and let it set up Shopproof for you, or ask it about your withdrawals and proof log. The assistant talks to this shop directly; Shopproof does not see or keep what it reads. Technical help, not legal advice.', 'shopproof' ); ?></p>
		<p><?php esc_html_e( 'Whatever the assistant reads is sent to the AI service you use, under that service\'s terms. Changes are shown to you first, recorded in the proof log and can be undone below.', 'shopproof' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( self::ACTION ); ?>
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
			<input type="hidden" name="do" value="switches" />
			<fieldset>
				<p><label><input type="checkbox" name="on" value="1" <?php checked( $settings['on'] ); ?> /> <?php esc_html_e( 'Let AI assistants connect to Shopproof (read only)', 'shopproof' ); ?></label></p>
				<p><label><input type="checkbox" name="changes" value="1" <?php checked( $settings['changes'] ); ?> /> <?php esc_html_e( 'Allow changes: the assistant may change Shopproof settings after you agree to its preview', 'shopproof' ); ?></label></p>
				<p><label><input type="checkbox" name="details" value="1" <?php checked( $settings['details'] ); ?> /> <?php esc_html_e( 'Include customer details: names and email addresses in withdrawal answers. Off: the assistant sees dates, states and counts only.', 'shopproof' ); ?></label></p>
			</fieldset>
			<?php submit_button( __( 'Save', 'shopproof' ), 'primary', 'submit', false ); ?>
		</form>
		<h3><?php esc_html_e( 'Connection keys', 'shopproof' ); ?></h3>
		<?php if ( '' !== $new_key ) : ?>
				<div class="notice notice-success inline">
					<p><strong><?php esc_html_e( 'Copy this now. It is shown only once.', 'shopproof' ); ?></strong></p>
					<p><?php esc_html_e( 'Address', 'shopproof' ); ?>: <code><?php echo esc_html( self::endpoint() ); ?></code></p>
					<p><?php esc_html_e( 'User name', 'shopproof' ); ?>: <code><?php echo esc_html( $login ); ?></code></p>
					<p><?php esc_html_e( 'Key', 'shopproof' ); ?>: <code><?php echo esc_html( $new_key ); ?></code></p>
					<p><?php esc_html_e( 'Your assistant signs in with the user name and key (HTTP Basic). For Claude Desktop or Cursor, add this server:', 'shopproof' ); ?></p>
					<pre><?php echo esc_html( self::client_config( $login, $new_key ) ); ?></pre>
				</div>
		<?php endif; ?>
			<?php if ( array() === $settings['keys'] ) : ?>
				<p><?php esc_html_e( 'No keys yet.', 'shopproof' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Created', 'shopproof' ); ?></th><th><?php esc_html_e( 'Works until', 'shopproof' ); ?></th><th></th></tr></thead>
					<tbody>
					<?php foreach ( $settings['keys'] as $uuid => $key ) : ?>
						<tr>
							<td><?php echo esc_html( self::day( $key['created'] ) ); ?></td>
							<td><?php echo esc_html( self::day( $key['created'] + self::KEY_DAYS * DAY_IN_SECONDS ) ); ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( self::ACTION ); ?>
									<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>" />
									<input type="hidden" name="do" value="remove_key" />
									<input type="hidden" name="uuid" value="<?php echo esc_attr( $uuid ); ?>" />
									<?php submit_button( __( 'Remove', 'shopproof' ), 'secondary small', 'submit', false ); ?>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<?php if ( ! self::keys_allowed() ) : ?>
			<p><?php esc_html_e( 'On a multisite network a key also signs in on the other sites, so keys can be made only when the plugin is network active.', 'shopproof' ); ?></p>
			<?php elseif ( $settings['on'] ) : ?>
			<form method="post" action="<?php echo esc_url( Shopproof_Admin::url( 'assistant' ) ); ?>">
				<?php wp_nonce_field( self::ACTION . '_create' ); ?>
				<input type="hidden" name="shopproof_assistant_create_key" value="1" />
				<?php
				/* translators: %d: number of days */
				submit_button( sprintf( __( 'Create a connection key (works for %d days)', 'shopproof' ), self::KEY_DAYS ), 'secondary', 'submit', false );
				?>
			</form>
			<?php else : ?>
			<p><?php esc_html_e( 'Turn the connection on to create a key. Switching it off deletes every key.', 'shopproof' ); ?></p>
			<?php endif; ?>
			<h3><?php esc_html_e( 'Changes made by assistants', 'shopproof' ); ?></h3>
			<?php Shopproof_Assistant_Tools::render_changes(); ?>
		<?php
	}

	/**
	 * A time as the site shows dates.
	 *
	 * @param int  $time      Unix time.
	 * @param bool $with_time Add the time of day.
	 * @return string
	 */
	public static function day( $time, $with_time = false ) {
		$format = Shopproof_Settings::text_option( 'date_format', 'Y-m-d' );
		if ( $with_time ) {
			$format .= ' ' . Shopproof_Settings::text_option( 'time_format', 'H:i' );
		}
		$text = wp_date( $format, $time );
		return is_string( $text ) ? $text : gmdate( 'Y-m-d', $time );
	}

	/**
	 * Ready-to-paste client settings (mcp-remote bridge with a Basic sign-in header).
	 *
	 * @param string $login User name.
	 * @param string $key   Application password.
	 * @return string
	 */
	public static function client_config( $login, $key ) {
		$config = array(
			'mcpServers' => array(
				'shopproof' => array(
					'command' => 'npx',
					'args'    => array( '-y', 'mcp-remote', self::endpoint(), '--header', 'Authorization:${SHOPPROOF_AUTH}' ),
					'env'     => array(
						// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic sign-in.
						'SHOPPROOF_AUTH' => 'Basic ' . base64_encode( $login . ':' . str_replace( ' ', '', $key ) ),
					),
				),
			),
		);
		return (string) wp_json_encode( $config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}
}
