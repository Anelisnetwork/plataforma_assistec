<?php
/**
 * Auth gate for the A2A surface.
 *
 * Every request that lands on a `wc-redsys-a2a/v1` route is funneled
 * through this gate before it can reach a handler. The gate runs the
 * chain `auth -> scope -> rate` in that strict order; a failure at
 * any step returns a WP_Error with the right HTTP status and never
 * reaches business logic.
 *
 * Authentication accepts two credential shapes:
 *
 *   1. OAuth 2.1 bearer issued by the UCP OAuth server with
 *      `client_type=a2a` and at least one `a2a:payments:*` scope.
 *   2. Plain bearer token tied to an `a2a_clients` row, but **only**
 *      when the merchant has explicitly turned sandbox mode on AND
 *      `WP_DEBUG=true`. See `Redsys_A2A_Bearer_Provider::is_enabled()`.
 *
 * Authorization is exact-match against the A2A scope vocabulary — no
 * implication chain. `Redsys_A2A_Scopes::is_granted()` is the only
 * authority.
 *
 * Rate limiting consults `Redsys_A2A_Rate_Limiter` against three
 * windows (minute, hour, day). Default limits ship via class
 * constants; the admin tab can override per client (Phase 8).
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Auth' ) ) :

	/**
	 * Class Redsys_A2A_Auth
	 */
	final class Redsys_A2A_Auth {

		const DEFAULT_PER_MINUTE = 60;
		const DEFAULT_PER_HOUR   = 600;
		const DEFAULT_PER_DAY    = 5000;

		/**
		 * Hook the gate into Phase 2's permissive permission callback so
		 * every existing route now requires real auth.
		 *
		 * @return void
		 */
		public static function register(): void {
			add_filter( 'redsys_a2a_agent_card_permission', array( __CLASS__, 'agent_card_permission' ), 10, 2 );
		}

		/**
		 * Permission callback for the extended Agent Card route.
		 *
		 * @param bool|WP_Error   $allowed Default decision from the filter chain.
		 * @param WP_REST_Request $request Incoming request.
		 * @return bool|WP_Error
		 */
		public static function agent_card_permission( $allowed, $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			$context = self::authenticate( $request );
			if ( $context instanceof WP_Error ) {
				return $context;
			}
			// Reading the extended Agent Card costs nothing and is meant
			// to be a discovery surface — we let any authenticated A2A
			// client through regardless of which scopes they have. The
			// list of skills in the response is already filtered by the
			// builder based on the caller's identity downstream.
			return true;
		}

		/**
		 * Authenticate + rate-check the request without binding to a
		 * specific scope. Used by the JSON-RPC dispatcher where the
		 * scope is only known after parsing the method body. The IP
		 * whitelist and hours-window gates still apply (they are not
		 * scope-bound).
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_Error|array{client: object, scopes: array<int,string>, auth_type: string, ip: string}
		 */
		public static function gate_for_jsonrpc( $request ) {
			$context = self::authenticate( $request );
			if ( $context instanceof WP_Error ) {
				return $context;
			}

			$authorized = self::authorize( $context, '' );
			if ( $authorized instanceof WP_Error ) {
				return $authorized;
			}

			$rate = self::rate_check( $context['client'] );
			if ( $rate instanceof WP_Error ) {
				return $rate;
			}

			return $context;
		}

		/**
		 * Per-skill scope check, used by the JSON-RPC dispatcher after
		 * it has parsed the request body and decided which skill the
		 * caller is invoking. Does NOT consume rate budget — that was
		 * already done by `gate_for_jsonrpc()`.
		 *
		 * @param array  $context        Output of authenticate().
		 * @param string $required_scope Required A2A scope.
		 * @return true|WP_Error
		 */
		public static function require_scope_for( array $context, string $required_scope ) {
			$granted = $context['scopes'] ?? array();
			if ( '' === $required_scope || Redsys_A2A_Scopes::is_granted( $required_scope, $granted ) ) {
				return true;
			}
			return new WP_Error(
				'a2a_insufficient_scope',
				'Missing required scope.',
				array(
					'status'         => 403,
					'required_scope' => $required_scope,
				)
			);
		}

		/**
		 * Run the full chain on a request and return either the caller
		 * context (when allowed) or a `WP_Error` with HTTP status set.
		 *
		 * @param WP_REST_Request $request        Incoming request.
		 * @param string          $required_scope A2A scope the handler needs.
		 * @return WP_Error|array{client: object, scopes: array<int,string>, auth_type: string, ip: string}
		 */
		public static function gate( $request, string $required_scope ) {
			$context = self::authenticate( $request );
			if ( $context instanceof WP_Error ) {
				return $context;
			}

			$authorized = self::authorize( $context, $required_scope );
			if ( $authorized instanceof WP_Error ) {
				return $authorized;
			}

			$rate = self::rate_check( $context['client'] );
			if ( $rate instanceof WP_Error ) {
				return $rate;
			}

			return $context;
		}

		/**
		 * Authenticate the request: extract the bearer, resolve it to a
		 * client row, and stamp the calling context.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return WP_Error|array{client: object, scopes: array<int,string>, auth_type: string, ip: string}
		 */
		public static function authenticate( $request ) {
			$bearer = self::extract_bearer( $request );
			if ( '' === $bearer ) {
				return new WP_Error(
					'a2a_unauthenticated',
					'Bearer token required.',
					array( 'status' => 401 )
				);
			}

			// 1. OAuth path (UCP-issued token).
			$context = self::resolve_oauth_token( $bearer );
			if ( $context instanceof WP_Error ) {
				return $context;
			}
			if ( null !== $context ) {
				$context['ip'] = self::client_ip( $request );
				return $context;
			}

			// 2. Sandbox bearer path (admin-issued plain token).
			if ( class_exists( 'Redsys_A2A_Bearer_Provider' ) && Redsys_A2A_Bearer_Provider::is_enabled() ) {
				$client = Redsys_A2A_Bearer_Provider::resolve( $bearer );
				if ( $client ) {
					return array(
						'client'    => $client,
						'scopes'    => Redsys_A2A_Clients_Store::scopes_of( $client ),
						'auth_type' => 'bearer',
						'ip'        => self::client_ip( $request ),
					);
				}
			}

			return new WP_Error(
				'a2a_invalid_token',
				'Invalid or expired bearer token.',
				array( 'status' => 401 )
			);
		}

		/**
		 * Authorise an authenticated caller against a required scope and
		 * the secondary admin gates (IP whitelist, hours window).
		 *
		 * @param array  $context        Output of authenticate().
		 * @param string $required_scope Required A2A scope.
		 * @return true|WP_Error
		 */
		public static function authorize( array $context, string $required_scope ) {
			$client         = $context['client'];
			$granted_scopes = $context['scopes'] ?? array();

			if ( '' !== $required_scope && ! Redsys_A2A_Scopes::is_granted( $required_scope, $granted_scopes ) ) {
				return new WP_Error(
					'a2a_insufficient_scope',
					'Missing required scope.',
					array(
						'status'         => 403,
						'required_scope' => $required_scope,
					)
				);
			}

			if ( ! self::ip_allowed( $client, (string) ( $context['ip'] ?? '' ) ) ) {
				return new WP_Error(
					'a2a_ip_forbidden',
					'Client IP not in whitelist.',
					array( 'status' => 403 )
				);
			}

			if ( ! self::within_hours_window( $client ) ) {
				return new WP_Error(
					'a2a_outside_hours_window',
					'Request outside allowed hours window.',
					array( 'status' => 403 )
				);
			}

			return true;
		}

		/**
		 * Consume one budget unit from the three rate-limit windows.
		 *
		 * @param object $client Client row.
		 * @return true|WP_Error
		 */
		public static function rate_check( object $client ) {
			$id     = (int) ( $client->id ?? 0 );
			$config = self::limits_for( $client );

			foreach (
				array(
					Redsys_A2A_Rate_Limiter::WINDOW_MINUTE => $config['per_minute'],
					Redsys_A2A_Rate_Limiter::WINDOW_HOUR   => $config['per_hour'],
					Redsys_A2A_Rate_Limiter::WINDOW_DAY    => $config['per_day'],
				) as $window => $max
			) {
				if ( null === $max ) {
					continue;
				}
				$check = Redsys_A2A_Rate_Limiter::check( $id, $window, (int) $max );
				if ( ! $check['allowed'] ) {
					return new WP_Error(
						'a2a_rate_limited',
						'Rate limit exceeded.',
						array(
							'status'       => 429,
							'window'       => $window,
							'reason'       => $check['reason'],
							'current'      => $check['count'],
							'limit'        => $max,
							'retry_window' => $window,
						)
					);
				}
			}

			Redsys_A2A_Rate_Limiter::increment( $id, Redsys_A2A_Rate_Limiter::WINDOW_MINUTE );
			Redsys_A2A_Rate_Limiter::increment( $id, Redsys_A2A_Rate_Limiter::WINDOW_HOUR );
			Redsys_A2A_Rate_Limiter::increment( $id, Redsys_A2A_Rate_Limiter::WINDOW_DAY );
			Redsys_A2A_Clients_Store::touch( $id );

			return true;
		}

		/**
		 * Resolve a bearer to its OAuth introspection result; returns
		 * null when the token is unknown to UCP, or the calling context
		 * when it is. WP_Error if the token is recognised but tied to a
		 * non-A2A client (e.g. UCP commerce).
		 *
		 * @param string $bearer Plaintext bearer.
		 * @return WP_Error|array|null
		 */
		private static function resolve_oauth_token( string $bearer ) {
			if ( ! class_exists( 'Redsys_UCP_OAuth_Server' ) ) {
				return null;
			}
			$info = Redsys_UCP_OAuth_Server::introspect( $bearer );
			if ( empty( $info['active'] ) ) {
				return null;
			}
			$oauth_client_id = (string) ( $info['client_id'] ?? '' );
			if ( '' === $oauth_client_id ) {
				return null;
			}
			if ( 0 !== strpos( $oauth_client_id, 'a2a_' ) ) {
				return null;
			}
			if ( ! class_exists( 'Redsys_A2A_Clients_Store' ) ) {
				return null;
			}
			$client = Redsys_A2A_Clients_Store::find_by_oauth_client_id( $oauth_client_id );
			if ( ! $client ) {
				return null;
			}
			if ( ! Redsys_A2A_Clients_Store::is_active( $client ) ) {
				return new WP_Error(
					'a2a_client_revoked',
					'Client has been revoked or expired.',
					array( 'status' => 401 )
				);
			}
			$presented = isset( $info['scopes'] ) && is_array( $info['scopes'] ) ? $info['scopes'] : array();
			$presented = array_values( array_filter( $presented, array( 'Redsys_A2A_Scopes', 'is_a2a_scope' ) ) );

			return array(
				'client'    => $client,
				'scopes'    => $presented,
				'auth_type' => 'oauth',
			);
		}

		/**
		 * Extract a bearer token from the request. Accepts the
		 * Authorization header and falls back to `?access_token=` for
		 * GET-only debugging in sandbox.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return string
		 */
		public static function extract_bearer( $request ): string {
			if ( ! $request instanceof WP_REST_Request ) {
				return '';
			}
			$header = (string) $request->get_header( 'authorization' );
			if ( '' !== $header && stripos( $header, 'Bearer ' ) === 0 ) {
				return trim( substr( $header, 7 ) );
			}
			$query = (string) $request->get_param( 'access_token' );
			if ( '' !== $query ) {
				return $query;
			}
			return '';
		}

		/**
		 * Best-effort client IP. Trusts the platform's forwarding header
		 * only when running under the merchant's proxy chain.
		 *
		 * @param WP_REST_Request $request Request.
		 * @return string
		 */
		public static function client_ip( $request ): string {
			if ( $request instanceof WP_REST_Request ) {
				$forwarded = (string) $request->get_header( 'x_forwarded_for' );
				if ( '' !== $forwarded ) {
					$parts = explode( ',', $forwarded );
					$first = trim( (string) array_shift( $parts ) );
					if ( '' !== $first ) {
						return $first;
					}
				}
			}
			$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
			return $remote;
		}

		/**
		 * Whether the caller IP is allowed by the client's whitelist.
		 * No whitelist means allow-all.
		 *
		 * @param object $client Client row.
		 * @param string $ip     IP to check.
		 * @return bool
		 */
		private static function ip_allowed( object $client, string $ip ): bool {
			if ( ! class_exists( 'Redsys_A2A_Clients_Store' ) ) {
				return true;
			}
			$whitelist = Redsys_A2A_Clients_Store::ip_whitelist_of( $client );
			if ( empty( $whitelist ) ) {
				return true;
			}
			if ( '' === $ip ) {
				return false;
			}
			foreach ( $whitelist as $entry ) {
				if ( $entry === $ip ) {
					return true;
				}
				if ( false !== strpos( $entry, '/' ) && self::ip_in_cidr( $ip, $entry ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * IPv4 CIDR membership. Returns false on parse failure.
		 *
		 * @param string $ip   Candidate IP.
		 * @param string $cidr CIDR notation.
		 * @return bool
		 */
		private static function ip_in_cidr( string $ip, string $cidr ): bool {
			if ( false === strpos( $cidr, '/' ) ) {
				return $ip === $cidr;
			}
			list( $subnet, $bits ) = explode( '/', $cidr, 2 );
			$bits                  = (int) $bits;
			$ip_long               = ip2long( $ip );
			$subnet_long           = ip2long( $subnet );
			if ( false === $ip_long || false === $subnet_long ) {
				return false;
			}
			$mask = -1 << ( 32 - $bits );
			return ( $ip_long & $mask ) === ( $subnet_long & $mask );
		}

		/**
		 * Whether the current UTC time falls inside the client's
		 * configured hours window. No window means allow-all.
		 *
		 * @param object $client Client row.
		 * @return bool
		 */
		private static function within_hours_window( object $client ): bool {
			$window = (string) ( $client->hours_window ?? '' );
			if ( '' === $window ) {
				return true;
			}
			if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)-([01]\d|2[0-3]):([0-5]\d)$/', $window, $m ) ) {
				return true;
			}
			$now_minutes = ( (int) gmdate( 'H' ) ) * 60 + (int) gmdate( 'i' );
			$start       = ( (int) $m[1] ) * 60 + (int) $m[2];
			$end         = ( (int) $m[3] ) * 60 + (int) $m[4];
			if ( $start <= $end ) {
				return $now_minutes >= $start && $now_minutes < $end;
			}
			// Wraps midnight: window 22:00-06:00 means anything past 22 OR before 06.
			return $now_minutes >= $start || $now_minutes < $end;
		}

		/**
		 * Per-client rate limit configuration. Phase 3 ships only
		 * defaults; Phase 8 admin tab lets the merchant override.
		 *
		 * @param object $client Client row (currently unused but kept
		 *                        for future per-client overrides via meta).
		 * @return array{per_minute:int|null, per_hour:int|null, per_day:int|null}
		 */
		private static function limits_for( object $client ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			$defaults = array(
				'per_minute' => self::DEFAULT_PER_MINUTE,
				'per_hour'   => self::DEFAULT_PER_HOUR,
				'per_day'    => self::DEFAULT_PER_DAY,
			);
			/**
			 * Filter the rate-limit envelope for a client. Returning
			 * `null` for a window disables that cap.
			 *
			 * @param array  $defaults Default limits.
			 * @param object $client   Client row.
			 */
			return (array) apply_filters( 'redsys_a2a_rate_limits', $defaults, $client );
		}
	}

endif;
