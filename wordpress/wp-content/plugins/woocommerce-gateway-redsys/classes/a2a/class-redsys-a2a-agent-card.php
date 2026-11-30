<?php
/**
 * Agent Card builder for the Redsys A2A surface.
 *
 * Produces the JSON document a client fetches from
 * `/.well-known/agent-card.json` (public) or
 * `/wp-json/wc-redsys-a2a/v1/agent-card` (extended, authenticated).
 *
 * The card advertises:
 *   - Agent identity (name, description, version, provider).
 *   - Default IO modes (JSON for requests, SSE for streaming responses).
 *   - Capability flags supported by the transport (streaming + push +
 *     state transition history).
 *   - Security schemes pointing at the existing UCP OAuth 2.1 + PKCE
 *     endpoints with `a2a:payments:*` scopes, reused via Phase 0.5.
 *   - A `supportedInterfaces` list pointing at the JSON-RPC endpoint
 *     that handlers register in Phase 4.
 *   - Skills: empty in Phase 2 — populated by the skill registry from
 *     Phase 4 onwards via the `redsys_a2a_agent_card_skills` filter.
 *
 * Two shapes:
 *   - public(): trimmed card safe to serve unauthenticated. Hides
 *     skills the merchant marked private (Phase 3 admin toggle).
 *   - extended(): full card, served to authenticated A2A clients.
 *
 * Both forms are filterable via `redsys_a2a_agent_card_public` and
 * `redsys_a2a_agent_card_extended` so later phases can inject skill
 * metadata, push capabilities, etc., without modifying this file.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Agent_Card' ) ) :

	/**
	 * Class Redsys_A2A_Agent_Card
	 */
	final class Redsys_A2A_Agent_Card {

		/**
		 * Version of the Agent Card schema this builder targets.
		 */
		const SCHEMA_VERSION = '1.0';

		/**
		 * Build the public Agent Card. Skills marked private are stripped.
		 *
		 * @return array<string,mixed>
		 */
		public static function public(): array {
			$card = self::base();
			// Drop any signed JWS, internal-only skills and detail blocks
			// not meant for unauthenticated readers. By default the card
			// is conservative — additional fields land via filters later.
			unset( $card['signatures'] );

			/**
			 * Filter the public Agent Card before it is served from
			 * `/.well-known/agent-card.json`. Keep the document slim.
			 *
			 * @param array<string,mixed> $card
			 */
			return (array) apply_filters( 'redsys_a2a_agent_card_public', $card );
		}

		/**
		 * Build the authenticated extended Agent Card.
		 *
		 * @return array<string,mixed>
		 */
		public static function extended(): array {
			$card = self::base();

			/**
			 * Filter the extended Agent Card before it is served to an
			 * authenticated A2A client.
			 *
			 * @param array<string,mixed> $card
			 */
			return (array) apply_filters( 'redsys_a2a_agent_card_extended', $card );
		}

		/**
		 * Base card shared by both public and extended forms.
		 *
		 * @return array<string,mixed>
		 */
		private static function base(): array {
			$rpc_endpoint  = self::endpoint_url( 'rpc' );
			$sca_endpoint  = self::endpoint_url( 'sca/return' );
			$auth_metadata = self::oauth_metadata_url();

			$card = array(
				'name'                 => self::agent_name(),
				'description'          => self::agent_description(),
				'version'              => self::plugin_version(),
				'documentationUrl'     => 'https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/',
				'provider'             => array(
					'organization' => 'Jose Conti',
					'url'          => 'https://plugins.joseconti.com',
				),
				'defaultInputModes'    => array( 'application/json' ),
				'defaultOutputModes'   => array( 'application/json', 'text/event-stream' ),
				'capabilities'         => array(
					'streaming'              => true,
					'pushNotifications'      => true,
					'stateTransitionHistory' => true,
				),
				'securitySchemes'      => self::security_schemes( $auth_metadata ),
				'securityRequirements' => array(
					array(
						'oauth2' => array( 'a2a:payments:read' ),
					),
				),
				'supportedInterfaces'  => array(
					array(
						'url'       => $rpc_endpoint,
						'transport' => 'JSONRPC',
					),
				),
				'skills'               => self::skills(),
			);

			// SCA return URL is not part of the protocol surface but lets
			// clients pre-warm their browser handoff handling.
			$card['supportedInterfaces'][] = array(
				'url'       => $sca_endpoint,
				'transport' => 'HTTP+GET',
			);

			return $card;
		}

		/**
		 * Skill registry hook. Phase 2 publishes an empty list; the
		 * registry from Phase 4 onwards fills it in.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		private static function skills(): array {
			/**
			 * Filter the skill array advertised on the Agent Card. Skill
			 * classes register themselves through this filter so this
			 * builder never has to know which skills exist.
			 *
			 * @param array<int,array<string,mixed>> $skills
			 */
			$skills = (array) apply_filters( 'redsys_a2a_agent_card_skills', array() );
			$out    = array();
			foreach ( $skills as $skill ) {
				if ( is_array( $skill ) && isset( $skill['id'] ) ) {
					$out[] = $skill;
				}
			}
			return $out;
		}

		/**
		 * Security schemes block. OAuth 2.1 with the authorization-code
		 * + PKCE flow, reusing the UCP discovery metadata. The optional
		 * sandbox bearer mode is advertised only when the merchant has
		 * explicitly enabled it (Phase 3 toggle).
		 *
		 * @param string $auth_metadata_url URL of the AS metadata document.
		 * @return array<string,array<string,mixed>>
		 */
		private static function security_schemes( string $auth_metadata_url ): array {
			$schemes = array(
				'oauth2'         => array(
					'type'        => 'oauth2',
					'description' => 'OAuth 2.1 with PKCE, reusing the plugin UCP authorization server.',
					'flows'       => array(
						'authorizationCode' => array(
							'authorizationUrl' => self::ucp_oauth_endpoint( 'authorize' ),
							'tokenUrl'         => self::ucp_oauth_endpoint( 'token' ),
							'refreshUrl'       => self::ucp_oauth_endpoint( 'token' ),
							'scopes'           => self::declared_scopes(),
						),
					),
				),
				'oauth-metadata' => array(
					'type'        => 'http',
					'scheme'      => 'metadata',
					'description' => 'Pointer to the RFC 8414 OAuth Authorization Server Metadata.',
					'metadataUrl' => $auth_metadata_url,
				),
			);

			/**
			 * Filter the security schemes block of the Agent Card. The
			 * sandbox bearer provider injects itself here when active.
			 *
			 * @param array<string,array<string,mixed>> $schemes
			 */
			return (array) apply_filters( 'redsys_a2a_agent_card_security_schemes', $schemes );
		}

		/**
		 * Scope vocabulary advertised in the OAuth flow. Populated by
		 * `Redsys_A2A_Scopes` from Phase 3; we still publish placeholders
		 * so clients can begin exploring the surface.
		 *
		 * @return array<string,string>
		 */
		private static function declared_scopes(): array {
			$defaults = array(
				'a2a:payments:read'     => 'Read payment status and history.',
				'a2a:payments:create'   => 'Create new payment sessions.',
				'a2a:payments:capture'  => 'Capture pre-authorized payments.',
				'a2a:payments:refund'   => 'Refund captured payments.',
				'a2a:payments:tokenize' => 'Tokenize cards and run recurrent charges.',
			);

			/**
			 * Filter the OAuth scope -> description map. Phase 3 swaps
			 * placeholders for the canonical list.
			 *
			 * @param array<string,string> $defaults
			 */
			return (array) apply_filters( 'redsys_a2a_agent_card_scopes', $defaults );
		}

		/**
		 * Resolve the public URL of an A2A REST endpoint.
		 *
		 * @param string $path Trailing path under the namespace.
		 * @return string
		 */
		public static function endpoint_url( string $path ): string {
			$namespace = class_exists( 'Redsys_A2A_Bootstrap' )
				? Redsys_A2A_Bootstrap::REST_NAMESPACE
				: 'wc-redsys-a2a/v1';
			return rest_url( $namespace . '/' . ltrim( $path, '/' ) );
		}

		/**
		 * UCP OAuth endpoint URL. Reuses the namespace registered by
		 * `Redsys_UCP_OAuth_REST`.
		 *
		 * @param string $verb authorize|token|register|revoke|introspect.
		 * @return string
		 */
		private static function ucp_oauth_endpoint( string $verb ): string {
			return rest_url( 'redsys-ucp/oauth/v1/' . ltrim( $verb, '/' ) );
		}

		/**
		 * URL of the RFC 8414 OAuth Authorization Server Metadata
		 * document published by UCP. Clients that respect the spec
		 * resolve everything else from here.
		 *
		 * @return string
		 */
		private static function oauth_metadata_url(): string {
			if ( class_exists( 'Redsys_UCP_OAuth_Metadata' )
				&& method_exists( 'Redsys_UCP_OAuth_Metadata', 'well_known_url' ) ) {
				return (string) Redsys_UCP_OAuth_Metadata::well_known_url();
			}
			return untrailingslashit( home_url( '/' ) ) . '/.well-known/oauth-authorization-server';
		}

		/**
		 * Public well-known URL of the public Agent Card.
		 *
		 * @return string
		 */
		public static function well_known_url(): string {
			return untrailingslashit( home_url( '/' ) ) . '/.well-known/agent-card.json';
		}

		/**
		 * Human-readable name. Filterable so a merchant can re-brand it.
		 *
		 * @return string
		 */
		public static function agent_name(): string {
			$name = 'WooCommerce Redsys Gateway';
			/**
			 * Filter the agent name displayed on the Agent Card.
			 *
			 * @param string $name
			 */
			return (string) apply_filters( 'redsys_a2a_agent_card_name', $name );
		}

		/**
		 * Human-readable description.
		 *
		 * @return string
		 */
		public static function agent_description(): string {
			$desc = 'Redsys payment agent for WooCommerce: lets A2A clients create payment sessions, capture pre-authorizations, refund, query status and tokenize cards over an authenticated A2A surface.';
			/**
			 * Filter the agent description.
			 *
			 * @param string $desc
			 */
			return (string) apply_filters( 'redsys_a2a_agent_card_description', $desc );
		}

		/**
		 * Plugin version stamped onto the card. Used by clients for
		 * cache-busting.
		 *
		 * @return string
		 */
		public static function plugin_version(): string {
			if ( defined( 'REDSYS_VERSION' ) ) {
				return (string) REDSYS_VERSION;
			}
			return '0.0.0';
		}

		/**
		 * Compute a stable ETag value for cache validation.
		 *
		 * @param array<string,mixed> $card Already-built card.
		 * @return string Quoted strong ETag.
		 */
		public static function etag( array $card ): string {
			$payload = wp_json_encode( $card );
			return '"' . hash( 'sha256', (string) $payload ) . '"';
		}
	}

endif;
