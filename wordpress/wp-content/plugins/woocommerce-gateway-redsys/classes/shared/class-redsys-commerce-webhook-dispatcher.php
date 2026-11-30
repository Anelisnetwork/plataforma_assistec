<?php
/**
 * Generic outbound webhook dispatcher.
 *
 * Wraps the per-protocol stores/queues (`Redsys_ACP_Webhook_*` for ACP and
 * `Redsys_UCP_Webhook_*` for UCP) under a single signing/transport implementation.
 *
 * The dispatcher is intentionally thin: each protocol owns its tables, its
 * worker hook and its admin UI. This class only centralizes the parts that
 * never change (signature scheme, request envelope, retry classification) so
 * that a new protocol can plug in without re-implementing the wheel.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_Commerce_Webhook_Dispatcher' ) ) :

	/**
	 * Class Redsys_Commerce_Webhook_Dispatcher
	 */
	final class Redsys_Commerce_Webhook_Dispatcher {

		const REQUEST_TIMEOUT = 10;

		/**
		 * Signature header per protocol (Stripe-style `t=...,v1=...`).
		 *
		 * @var array<string,string>
		 */
		private static $signature_headers = array(
			'acp' => 'X-ACP-Signature',
			'ucp' => 'X-UCP-Signature',
		);

		/**
		 * Optional callable used to deliver each request. Defaults to
		 * `wp_remote_post`. Tests inject a fake transport here.
		 *
		 * @var callable|null
		 */
		private static $http_callable = null;

		/**
		 * Replace the HTTP transport. Pass null to fall back to wp_remote_post.
		 *
		 * @param callable|null $transport Custom transport.
		 * @return void
		 */
		public static function set_http_callable( ?callable $transport ): void {
			self::$http_callable = $transport;
		}

		/**
		 * Build the canonical signature header value for the given protocol.
		 *
		 * Both ACP and UCP use the same `t=<unix>,v1=<hmac_sha256_hex>` format
		 * (mirroring Stripe), so the signature itself is identical. Only the
		 * header name differs (`X-ACP-Signature` vs `X-UCP-Signature`).
		 *
		 * @param string $body      Raw JSON body.
		 * @param string $secret    Shared secret for the subscriber.
		 * @param int    $timestamp Unix timestamp.
		 * @return string
		 */
		public static function sign( string $body, string $secret, int $timestamp ): string {
			$mac = hash_hmac( 'sha256', $timestamp . "\n" . $body, $secret );
			return 't=' . $timestamp . ',v1=' . $mac;
		}

		/**
		 * Resolve the default signature algorithm for a protocol. ACP keeps
		 * the legacy Stripe-style HMAC; UCP defaults to RFC 9421 since the
		 * spec mandates HTTP Message Signatures for outbound events.
		 *
		 * @param string $protocol Protocol id (`acp` or `ucp`).
		 * @return string `hmac` or `rfc9421`.
		 */
		public static function default_signature_algo_for( string $protocol ): string {
			$protocol = strtolower( $protocol );
			if ( 'ucp' === $protocol ) {
				$algo = (string) apply_filters( 'redsys_ucp_webhook_signature_algo', 'rfc9421' );
				return 'hmac' === $algo ? 'hmac' : 'rfc9421';
			}
			return 'hmac';
		}

		/**
		 * Resolve the signature header name for a protocol identifier.
		 *
		 * @param string $protocol Protocol id (`acp` or `ucp`).
		 * @return string
		 */
		public static function signature_header_for( string $protocol ): string {
			$protocol = strtolower( $protocol );
			return isset( self::$signature_headers[ $protocol ] )
				? self::$signature_headers[ $protocol ]
				: 'X-Commerce-Signature';
		}

		/**
		 * Wrap a stored payload into the canonical event envelope.
		 *
		 * @param string $event_id     Unique event id.
		 * @param string $event_type   Event type identifier.
		 * @param string $payload_json Stored payload JSON (already encoded).
		 * @param string $api_version  API version reported in the envelope.
		 * @return string JSON-encoded envelope.
		 */
		public static function wrap_event_envelope( string $event_id, string $event_type, string $payload_json, string $api_version ): string {
			$data = json_decode( $payload_json, true );
			if ( ! is_array( $data ) ) {
				$data = array();
			}
			$envelope = array(
				'id'          => $event_id,
				'type'        => $event_type,
				'created_at'  => gmdate( 'Y-m-d\TH:i:s\Z' ),
				'api_version' => $api_version,
				'data'        => $data,
			);
			$encoded  = wp_json_encode( $envelope );
			return false === $encoded ? '{}' : $encoded;
		}

		/**
		 * Whether the upstream response code is a permanent failure that
		 * should NOT be retried (4xx other than 408/429).
		 *
		 * @param int $code HTTP status.
		 * @return bool
		 */
		public static function is_permanent_failure( int $code ): bool {
			if ( $code < 400 || $code >= 500 ) {
				return false;
			}
			if ( 408 === $code || 429 === $code ) {
				return false;
			}
			return true;
		}

		/**
		 * Deliver one event to a subscriber. Returns a normalized result
		 * structure the caller turns into queue book-keeping.
		 *
		 * @param array $args Delivery arguments. Keys: `url`, `protocol`
		 *                    (`acp`|`ucp`), `secret`, `event_id`, `event_type`,
		 *                    `body`, `api_version`, `timeout`, `extra_headers`.
		 * @return array Result with keys `ok`, `code`, `error`, `message`.
		 */
		public static function deliver( array $args ): array {
			$url            = isset( $args['url'] ) ? (string) $args['url'] : '';
			$protocol       = isset( $args['protocol'] ) ? (string) $args['protocol'] : 'ucp';
			$secret         = isset( $args['secret'] ) ? (string) $args['secret'] : '';
			$event_id       = isset( $args['event_id'] ) ? (string) $args['event_id'] : '';
			$event_type     = isset( $args['event_type'] ) ? (string) $args['event_type'] : '';
			$body           = isset( $args['body'] ) ? (string) $args['body'] : '{}';
			$api_version    = isset( $args['api_version'] ) ? (string) $args['api_version'] : '';
			$timeout        = isset( $args['timeout'] ) ? (int) $args['timeout'] : self::REQUEST_TIMEOUT;
			$extra_header   = isset( $args['extra_headers'] ) && is_array( $args['extra_headers'] ) ? $args['extra_headers'] : array();
			$signature_algo = isset( $args['signature_algo'] ) ? (string) $args['signature_algo'] : self::default_signature_algo_for( $protocol );

			if ( '' === $url ) {
				return array(
					'ok'      => false,
					'code'    => 0,
					'error'   => 'invalid_url',
					'message' => 'Empty target URL.',
				);
			}

			$timestamp    = time();
			$prefix_upper = strtoupper( $protocol );
			$ua           = 'Redsys-' . $prefix_upper . '-Webhooks/' . ( defined( 'REDSYS_VERSION' ) ? REDSYS_VERSION : '1.0' );

			$base_headers = array(
				'Content-Type'                        => 'application/json',
				'User-Agent'                          => $ua,
				'X-' . $prefix_upper . '-Event-Id'    => $event_id,
				'X-' . $prefix_upper . '-Event-Type'  => $event_type,
				'X-' . $prefix_upper . '-Api-Version' => $api_version,
			);

			$signed_with_rfc9421 = false;
			if ( 'rfc9421' === $signature_algo && class_exists( 'Redsys_UCP_Message_Signer' ) ) {
				$signed = Redsys_UCP_Message_Signer::sign_request(
					array(
						'headers' => $base_headers,
						'body'    => $body,
					),
					$url,
					'POST'
				);
				// When no signing key is available yet (fresh install before
				// Phase 3 keypair generation, or hosts whose OpenSSL lacks
				// P-256), silently degrade to HMAC instead of dropping the
				// event. Anything else surfaces as a `signing` error.
				if ( is_wp_error( $signed ) ) {
					if ( 'no_signing_key' !== $signed->get_error_code() ) {
						return array(
							'ok'      => false,
							'code'    => 0,
							'error'   => 'signing',
							'message' => (string) $signed->get_error_message(),
						);
					}
				} else {
					$base_headers        = $signed['headers'];
					$signed_with_rfc9421 = true;
				}
			}
			if ( ! $signed_with_rfc9421 ) {
				$signature                   = self::sign( $body, $secret, $timestamp );
				$sig_header                  = self::signature_header_for( $protocol );
				$base_headers[ $sig_header ] = $signature;
			}

			$headers = array_merge( $base_headers, $extra_header );

			$request_args = array(
				'method'      => 'POST',
				'timeout'     => max( 1, $timeout ),
				'redirection' => 0,
				'blocking'    => true,
				'sslverify'   => true,
				'headers'     => $headers,
				'body'        => $body,
			);

			$transport = self::$http_callable;
			$response  = is_callable( $transport ) ? call_user_func( $transport, $url, $request_args ) : wp_remote_post( $url, $request_args );

			if ( is_wp_error( $response ) ) {
				return array(
					'ok'      => false,
					'code'    => 0,
					'error'   => 'transport',
					'message' => (string) $response->get_error_message(),
				);
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$ok   = $code >= 200 && $code < 300;

			return array(
				'ok'      => $ok,
				'code'    => $code,
				'error'   => $ok ? '' : 'http',
				'message' => $ok
					? 'Delivered with HTTP ' . $code
					: 'Rejected with HTTP ' . $code,
			);
		}
	}

endif;
