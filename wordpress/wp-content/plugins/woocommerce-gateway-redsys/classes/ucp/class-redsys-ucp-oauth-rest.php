<?php
/**
 * REST endpoints for the UCP OAuth 2.0 server.
 *
 * Routes registered under namespace `redsys-ucp/oauth/v1`:
 * - GET  /authorize       Render consent screen.
 * - POST /authorize       Accept consent and redirect with code.
 * - POST /token           Authorization-code or refresh-token grant.
 * - POST /revoke          RFC 7009 revocation.
 * - POST /introspect      RFC 7662 introspection.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_UCP_OAuth_REST' ) ) :

	/**
	 * Class Redsys_UCP_OAuth_REST
	 */
	final class Redsys_UCP_OAuth_REST {

		const NAMESPACE = 'redsys-ucp/oauth/v1';

		/**
		 * Register the REST routes.
		 *
		 * @return void
		 */
		public function register_routes(): void {
			register_rest_route(
				self::NAMESPACE,
				'/authorize',
				array(
					array(
						'methods'             => WP_REST_Server::READABLE,
						'callback'            => array( $this, 'authorize_get' ),
						'permission_callback' => array( $this, 'public_endpoint_permission' ),
					),
					array(
						'methods'             => WP_REST_Server::CREATABLE,
						'callback'            => array( $this, 'authorize_post' ),
						'permission_callback' => array( $this, 'public_endpoint_permission' ),
					),
				)
			);

			register_rest_route(
				self::NAMESPACE,
				'/token',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'token' ),
					'permission_callback' => array( $this, 'public_endpoint_permission' ),
				)
			);

			register_rest_route(
				self::NAMESPACE,
				'/revoke',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'revoke' ),
					'permission_callback' => array( $this, 'public_endpoint_permission' ),
				)
			);

			register_rest_route(
				self::NAMESPACE,
				'/introspect',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'introspect' ),
					'permission_callback' => array( $this, 'public_endpoint_permission' ),
				)
			);

			// Dynamic Client Registration (RFC 7591). Lets agents self-register
			// a client without admin intervention. Gated by the merchant via
			// the `redsys_ucp_dcr_enabled` option (default ON).
			register_rest_route(
				self::NAMESPACE,
				'/register',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'register_client' ),
					'permission_callback' => array( $this, 'public_endpoint_permission' ),
				)
			);
		}

		/**
		 * Permission callback for the public OAuth 2.0 endpoints.
		 *
		 * The authorize, token, revoke, introspect and dynamic-registration
		 * endpoints must be reachable without a WordPress session by design:
		 * they are the OAuth surface that issues and validates credentials in
		 * the first place. Each handler enforces its own protocol-level checks
		 * (PKCE, client authentication, signed/expiring codes and tokens). A
		 * named callback is used instead of `__return_true` to make the public
		 * access model explicit.
		 *
		 * @return true
		 */
		public function public_endpoint_permission(): bool {
			return true;
		}

		/**
		 * POST /oauth/v1/register — Dynamic Client Registration (RFC 7591).
		 *
		 * Accepts the standard RFC 7591 request body (`client_name`,
		 * `redirect_uris`, `scope`, `grant_types`, `token_endpoint_auth_method`)
		 * and returns the canonical 201 response with `client_id`,
		 * `client_secret` (omitted for public/PKCE-only clients) and the issued
		 * timestamps. Without this endpoint, every agent integration would
		 * require the merchant to hand-create a client from the admin UI,
		 * which does not scale to "any agent that discovers my store".
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function register_client( WP_REST_Request $request ) {
			if ( ! class_exists( 'Redsys_UCP_Installer' ) || ! Redsys_UCP_Installer::is_dcr_enabled() ) {
				return new WP_Error(
					'registration_disabled',
					'Dynamic Client Registration is disabled on this site. The merchant must create the client manually.',
					array( 'status' => 403 )
				);
			}

			$body = $request->get_json_params();
			if ( ! is_array( $body ) ) {
				$body = $request->get_params();
			}

			$client_name   = isset( $body['client_name'] ) ? sanitize_text_field( (string) $body['client_name'] ) : '';
			$redirect_uris = $body['redirect_uris'] ?? array();
			$scope         = isset( $body['scope'] ) ? (string) $body['scope'] : '';
			$grant_types   = $body['grant_types'] ?? array( 'authorization_code', 'refresh_token' );
			$auth_method   = isset( $body['token_endpoint_auth_method'] ) ? sanitize_text_field( (string) $body['token_endpoint_auth_method'] ) : 'client_secret_post';

			if ( '' === $client_name ) {
				return new WP_Error(
					'invalid_client_metadata',
					'client_name is required.',
					array( 'status' => 400 )
				);
			}
			if ( empty( $redirect_uris ) ) {
				return new WP_Error(
					'invalid_redirect_uri',
					'redirect_uris is required and must contain at least one URI.',
					array( 'status' => 400 )
				);
			}

			$is_public = 'none' === $auth_method;

			$result = Redsys_UCP_OAuth_Server::register_client(
				array(
					'name'           => $client_name,
					'redirect_uris'  => $redirect_uris,
					'allowed_scopes' => '' !== $scope ? $scope : array( 'commerce:checkout:read', 'commerce:checkout:write', 'commerce:catalog:read', 'commerce:orders:read' ),
					'grant_types'    => is_array( $grant_types ) ? implode( ',', $grant_types ) : (string) $grant_types,
					'is_public'      => $is_public,
				)
			);

			if ( empty( $result['client_id'] ) ) {
				return new WP_Error(
					'registration_failed',
					'Could not register the client. Try again or contact the merchant.',
					array( 'status' => 500 )
				);
			}

			$now = time();

			$response_body = array(
				'client_id'                  => $result['client_id'],
				'client_id_issued_at'        => $now,
				'client_secret_expires_at'   => 0,
				'client_name'                => $client_name,
				'redirect_uris'              => is_array( $redirect_uris ) ? array_values( array_filter( array_map( 'esc_url_raw', $redirect_uris ) ) ) : array( esc_url_raw( (string) $redirect_uris ) ),
				'grant_types'                => is_array( $grant_types ) ? array_values( $grant_types ) : array( $grant_types ),
				'response_types'             => array( 'code' ),
				'token_endpoint_auth_method' => $is_public ? 'none' : $auth_method,
				'scope'                      => $scope,
			);
			if ( ! $is_public && ! empty( $result['client_secret'] ) ) {
				$response_body['client_secret'] = $result['client_secret'];
			}

			return new WP_REST_Response( $response_body, 201 );
		}

		/**
		 * GET /authorize: render the consent UI.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function authorize_get( WP_REST_Request $request ) {
			$response_type = (string) $request->get_param( 'response_type' );
			if ( 'code' !== $response_type ) {
				return new WP_Error( 'unsupported_response_type', 'Only response_type=code is supported.', array( 'status' => 400 ) );
			}

			$client_id    = (string) $request->get_param( 'client_id' );
			$redirect_uri = (string) $request->get_param( 'redirect_uri' );
			$scope        = (string) $request->get_param( 'scope' );
			$state        = (string) $request->get_param( 'state' );
			$challenge    = (string) $request->get_param( 'code_challenge' );
			$method       = (string) $request->get_param( 'code_challenge_method' );

			$client = Redsys_UCP_OAuth_Server::get_client( $client_id );
			if ( ! $client || empty( $client->enabled ) ) {
				return new WP_Error( 'invalid_client', 'Unknown client.', array( 'status' => 400 ) );
			}
			if ( ! Redsys_UCP_OAuth_Server::is_valid_redirect_uri( $client, $redirect_uri ) ) {
				return new WP_Error( 'invalid_redirect_uri', 'Redirect URI is not registered for this client.', array( 'status' => 400 ) );
			}
			if ( 1 === (int) $client->is_public && '' === $challenge ) {
				return new WP_Error( 'pkce_required', 'PKCE is required for public clients.', array( 'status' => 400 ) );
			}

			if ( ! is_user_logged_in() ) {
				$login = wp_login_url( add_query_arg( $_GET, rest_url( self::NAMESPACE . '/authorize' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				wp_safe_redirect( $login );
				exit;
			}

			$scopes_requested = array_filter( preg_split( '/[\s,]+/', $scope ) );
			$scopes_granted   = Redsys_UCP_OAuth_Server::intersect_allowed_scopes( $client, $scopes_requested );

			$consent_nonce = wp_create_nonce( 'redsys_ucp_oauth_consent_' . $client_id );

			ob_start();
			$this->render_consent_page(
				array(
					'client'                => $client,
					'redirect_uri'          => $redirect_uri,
					'scopes'                => $scopes_granted,
					'state'                 => $state,
					'code_challenge'        => $challenge,
					'code_challenge_method' => $method,
					'consent_nonce'         => $consent_nonce,
				)
			);
			$html = ob_get_clean();

			$response = new WP_REST_Response( $html, 200 );
			$response->header( 'Content-Type', 'text/html; charset=utf-8' );
			return $response;
		}

		/**
		 * Render the HTML consent page.
		 *
		 * @param array $data View data.
		 * @return void
		 */
		private function render_consent_page( array $data ): void {
			$client       = $data['client'];
			$redirect_uri = (string) $data['redirect_uri'];
			$scopes       = (array) $data['scopes'];
			$state        = (string) $data['state'];
			$challenge    = (string) $data['code_challenge'];
			$method       = (string) $data['code_challenge_method'];
			$consent      = (string) $data['consent_nonce'];

			$descriptions = array(
				'commerce:checkout:read'  => __( 'View your shopping carts on this site.', 'woocommerce-redsys' ),
				'commerce:checkout:write' => __( 'Build and complete shopping carts on your behalf.', 'woocommerce-redsys' ),
				'commerce:catalog:read'   => __( 'Read the product catalog of this site.', 'woocommerce-redsys' ),
				'commerce:orders:read'    => __( 'See your past orders on this site.', 'woocommerce-redsys' ),
				'commerce:orders:write'   => __( 'Cancel or refund your orders.', 'woocommerce-redsys' ),
				'commerce:identity:link'  => __( 'Link your account here with the agent.', 'woocommerce-redsys' ),
			);

			$action_url = esc_url( rest_url( self::NAMESPACE . '/authorize' ) );
			$client_id  = esc_attr( (string) $client->client_id );
			$client_nm  = esc_html( (string) $client->name );

			echo '<!doctype html><html><head><meta charset="utf-8">';
			echo '<title>' . esc_html__( 'Authorize agent access', 'woocommerce-redsys' ) . '</title>';
			echo '<style>body{font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;max-width:520px;margin:60px auto;padding:24px;color:#1f2328;background:#f6f8fa}h1{font-size:20px;margin-bottom:8px}.card{background:#fff;border:1px solid #d0d7de;border-radius:8px;padding:24px}.scopes{margin:16px 0;padding:0;list-style:none}.scopes li{padding:8px 0;border-bottom:1px solid #eee}.scopes li:last-child{border-bottom:none}button{padding:10px 18px;border-radius:6px;border:1px solid #1f883d;background:#1f883d;color:#fff;cursor:pointer;font-size:14px;margin-right:8px}.cancel{background:#fff;color:#1f2328;border-color:#d0d7de}</style>';
			echo '</head><body>';
			echo '<div class="card">';
			echo '<h1>' . esc_html( sprintf( /* translators: %s: client name */ __( 'Authorize %s', 'woocommerce-redsys' ), $client_nm ) ) . '</h1>';
			echo '<p>' . esc_html__( 'This agent is asking permission to:', 'woocommerce-redsys' ) . '</p>';
			echo '<ul class="scopes">';
			foreach ( $scopes as $scope ) {
				$desc = isset( $descriptions[ $scope ] ) ? $descriptions[ $scope ] : $scope;
				echo '<li><strong>' . esc_html( $scope ) . '</strong><br><small>' . esc_html( $desc ) . '</small></li>';
			}
			echo '</ul>';
			echo '<form method="post" action="' . esc_url( $action_url ) . '">';
			echo '<input type="hidden" name="client_id" value="' . esc_attr( $client_id ) . '">';
			echo '<input type="hidden" name="redirect_uri" value="' . esc_attr( $redirect_uri ) . '">';
			echo '<input type="hidden" name="scope" value="' . esc_attr( implode( ' ', $scopes ) ) . '">';
			echo '<input type="hidden" name="state" value="' . esc_attr( $state ) . '">';
			echo '<input type="hidden" name="code_challenge" value="' . esc_attr( $challenge ) . '">';
			echo '<input type="hidden" name="code_challenge_method" value="' . esc_attr( $method ) . '">';
			echo '<input type="hidden" name="_consent_nonce" value="' . esc_attr( $consent ) . '">';
			echo '<button type="submit" name="decision" value="allow">' . esc_html__( 'Authorize', 'woocommerce-redsys' ) . '</button>';
			echo '<button type="submit" name="decision" value="deny" class="cancel">' . esc_html__( 'Deny', 'woocommerce-redsys' ) . '</button>';
			echo '</form>';
			echo '</div></body></html>';
		}

		/**
		 * POST /authorize: capture the user's decision and either issue a
		 * code or redirect with `error=access_denied`.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function authorize_post( WP_REST_Request $request ) {
			if ( ! is_user_logged_in() ) {
				return new WP_Error( 'login_required', 'Login required.', array( 'status' => 401 ) );
			}

			$client_id    = (string) $request->get_param( 'client_id' );
			$redirect_uri = (string) $request->get_param( 'redirect_uri' );
			$scope        = (string) $request->get_param( 'scope' );
			$state        = (string) $request->get_param( 'state' );
			$challenge    = (string) $request->get_param( 'code_challenge' );
			$method       = (string) $request->get_param( 'code_challenge_method' );
			$decision     = (string) $request->get_param( 'decision' );
			$nonce        = (string) $request->get_param( '_consent_nonce' );

			if ( ! wp_verify_nonce( $nonce, 'redsys_ucp_oauth_consent_' . $client_id ) ) {
				return new WP_Error( 'invalid_consent', 'Invalid consent token.', array( 'status' => 400 ) );
			}

			$client = Redsys_UCP_OAuth_Server::get_client( $client_id );
			if ( ! $client || empty( $client->enabled ) ) {
				return new WP_Error( 'invalid_client', 'Unknown client.', array( 'status' => 400 ) );
			}
			if ( ! Redsys_UCP_OAuth_Server::is_valid_redirect_uri( $client, $redirect_uri ) ) {
				return new WP_Error( 'invalid_redirect_uri', 'Redirect URI is not registered for this client.', array( 'status' => 400 ) );
			}

			if ( 'allow' !== $decision ) {
				// RFC 9207: iss MUST be returned on every authorization
				// response, including error responses, so the platform's
				// Mix-Up Defense check has the same input regardless of
				// outcome.
				$denied_issuer = class_exists( 'Redsys_UCP_OAuth_Metadata' )
					? Redsys_UCP_OAuth_Metadata::issuer()
					: untrailingslashit( home_url( '/' ) );
				$qs            = http_build_query(
					array_filter(
						array(
							'error'             => 'access_denied',
							'error_description' => 'User denied authorization.',
							'state'             => $state,
							'iss'               => $denied_issuer,
						)
					)
				);
				wp_safe_redirect( $redirect_uri . ( false === strpos( $redirect_uri, '?' ) ? '?' : '&' ) . $qs );
				exit;
			}

			$scopes = preg_split( '/[\s,]+/', trim( $scope ) );
			$scopes = Redsys_UCP_OAuth_Server::intersect_allowed_scopes( $client, is_array( $scopes ) ? $scopes : array() );

			$code = Redsys_UCP_OAuth_Server::issue_code(
				array(
					'client_id'             => $client_id,
					'user_id'               => get_current_user_id(),
					'redirect_uri'          => $redirect_uri,
					'scopes'                => $scopes,
					'code_challenge'        => $challenge,
					'code_challenge_method' => $method,
				)
			);

			// RFC 9207 Mix-Up Defense: include `iss` so the platform can
			// verify the response originated from the issuer it discovered
			// during account linking. The UCP identity_linking spec
			// (ucp.dev/2026-04-08/specification/identity-linking) makes
			// this mandatory for the business side.
			$issuer = class_exists( 'Redsys_UCP_OAuth_Metadata' )
				? Redsys_UCP_OAuth_Metadata::issuer()
				: untrailingslashit( home_url( '/' ) );

			$qs = http_build_query(
				array_filter(
					array(
						'code'  => $code,
						'state' => $state,
						'iss'   => $issuer,
					)
				)
			);
			wp_safe_redirect( $redirect_uri . ( false === strpos( $redirect_uri, '?' ) ? '?' : '&' ) . $qs );
			exit;
		}

		/**
		 * POST /token: support `authorization_code` and `refresh_token` grants.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		public function token( WP_REST_Request $request ) {
			$grant = (string) $request->get_param( 'grant_type' );

			if ( 'authorization_code' === $grant ) {
				return $this->grant_authorization_code( $request );
			}
			if ( 'refresh_token' === $grant ) {
				return $this->grant_refresh_token( $request );
			}
			return new WP_Error( 'unsupported_grant_type', 'Unsupported grant type.', array( 'status' => 400 ) );
		}

		/**
		 * Authorization-code grant.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		private function grant_authorization_code( WP_REST_Request $request ) {
			$client_id     = (string) $request->get_param( 'client_id' );
			$client_secret = (string) $request->get_param( 'client_secret' );
			$code          = (string) $request->get_param( 'code' );
			$redirect_uri  = (string) $request->get_param( 'redirect_uri' );
			$verifier      = (string) $request->get_param( 'code_verifier' );

			$auth_header = (string) $request->get_header( 'authorization' );
			if ( '' === $client_id && stripos( $auth_header, 'Basic ' ) === 0 ) {
				$decoded = base64_decode( substr( $auth_header, 6 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
				if ( false !== $decoded && false !== strpos( $decoded, ':' ) ) {
					list( $client_id, $client_secret ) = array_pad( explode( ':', $decoded, 2 ), 2, '' );
				}
			}

			$client = Redsys_UCP_OAuth_Server::get_client( $client_id );
			if ( ! $client || empty( $client->enabled ) ) {
				return new WP_Error( 'invalid_client', 'Unknown or disabled client.', array( 'status' => 401 ) );
			}

			if ( 1 !== (int) $client->is_public ) {
				if ( ! Redsys_UCP_OAuth_Server::verify_client_secret( $client, $client_secret ) ) {
					return new WP_Error( 'invalid_client', 'Client authentication failed.', array( 'status' => 401 ) );
				}
			}

			$row = Redsys_UCP_OAuth_Server::consume_code( $code );
			if ( ! $row ) {
				return new WP_Error( 'invalid_grant', 'Invalid or expired authorization code.', array( 'status' => 400 ) );
			}
			if ( (string) $row->client_id !== $client_id ) {
				return new WP_Error( 'invalid_grant', 'Code was not issued to this client.', array( 'status' => 400 ) );
			}
			if ( (string) $row->redirect_uri !== $redirect_uri ) {
				return new WP_Error( 'invalid_grant', 'redirect_uri does not match the one used at /authorize.', array( 'status' => 400 ) );
			}

			if ( ! empty( $row->code_challenge ) ) {
				if ( '' === $verifier ) {
					return new WP_Error( 'invalid_grant', 'PKCE verifier missing.', array( 'status' => 400 ) );
				}
				$ok = Redsys_UCP_OAuth_Server::verify_pkce(
					(string) $row->code_challenge,
					(string) $row->code_challenge_method,
					$verifier
				);
				if ( ! $ok ) {
					return new WP_Error( 'invalid_grant', 'PKCE verification failed.', array( 'status' => 400 ) );
				}
			} elseif ( 1 === (int) $client->is_public ) {
				return new WP_Error( 'invalid_grant', 'PKCE was required but missing in the original code.', array( 'status' => 400 ) );
			}

			$scopes = json_decode( (string) $row->scopes, true );
			$scopes = is_array( $scopes ) ? $scopes : array();

			$pair = Redsys_UCP_OAuth_Server::issue_token_pair( $client_id, (int) $row->user_id, $scopes );

			return new WP_REST_Response( $pair, 200 );
		}

		/**
		 * Refresh-token grant. Rotates the refresh token (parent revoked).
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response|WP_Error
		 */
		private function grant_refresh_token( WP_REST_Request $request ) {
			$client_id     = (string) $request->get_param( 'client_id' );
			$client_secret = (string) $request->get_param( 'client_secret' );
			$refresh       = (string) $request->get_param( 'refresh_token' );

			$auth_header = (string) $request->get_header( 'authorization' );
			if ( '' === $client_id && stripos( $auth_header, 'Basic ' ) === 0 ) {
				$decoded = base64_decode( substr( $auth_header, 6 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
				if ( false !== $decoded && false !== strpos( $decoded, ':' ) ) {
					list( $client_id, $client_secret ) = array_pad( explode( ':', $decoded, 2 ), 2, '' );
				}
			}

			$client = Redsys_UCP_OAuth_Server::get_client( $client_id );
			if ( ! $client || empty( $client->enabled ) ) {
				return new WP_Error( 'invalid_client', 'Unknown or disabled client.', array( 'status' => 401 ) );
			}
			if ( 1 !== (int) $client->is_public ) {
				if ( ! Redsys_UCP_OAuth_Server::verify_client_secret( $client, $client_secret ) ) {
					return new WP_Error( 'invalid_client', 'Client authentication failed.', array( 'status' => 401 ) );
				}
			}

			$info = Redsys_UCP_OAuth_Server::introspect( $refresh );
			if ( empty( $info['active'] ) || 'refresh' !== $info['token_type'] || $info['client_id'] !== $client_id ) {
				return new WP_Error( 'invalid_grant', 'Invalid refresh token.', array( 'status' => 400 ) );
			}

			Redsys_UCP_OAuth_Server::revoke_token( $refresh );

			$pair = Redsys_UCP_OAuth_Server::issue_token_pair(
				$client_id,
				(int) $info['user_id'],
				is_array( $info['scopes'] ) ? $info['scopes'] : array(),
				$refresh
			);

			return new WP_REST_Response( $pair, 200 );
		}

		/**
		 * POST /revoke: revoke a token.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response
		 */
		public function revoke( WP_REST_Request $request ) {
			$token = (string) $request->get_param( 'token' );
			if ( '' !== $token ) {
				Redsys_UCP_OAuth_Server::revoke_token( $token );
			}
			// RFC 7009 always returns 200 even if the token did not exist.
			return new WP_REST_Response( null, 200 );
		}

		/**
		 * POST /introspect: report token state.
		 *
		 * @param WP_REST_Request $request Incoming request.
		 * @return WP_REST_Response
		 */
		public function introspect( WP_REST_Request $request ) {
			$token = (string) $request->get_param( 'token' );
			if ( '' === $token ) {
				return new WP_REST_Response( array( 'active' => false ), 200 );
			}
			$info = Redsys_UCP_OAuth_Server::introspect( $token );
			return new WP_REST_Response( $info, 200 );
		}
	}

endif;
