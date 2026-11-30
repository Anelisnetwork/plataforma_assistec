<?php
/**
 * Public Agent Card served at `/.well-known/agent-card.json`.
 *
 * Implements the well-known location virtually: a rewrite rule routes
 * the URL through WordPress so the response can be generated on the
 * fly with up-to-date data and proper cache headers. We deliberately
 * do NOT write a physical `.well-known/agent-card.json` file: that
 * would require touching `.htaccess` on Apache or `web.config` on IIS,
 * which the spec we follow forbids ("sin tocar web.config / .htaccess").
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Well_Known' ) ) :

	/**
	 * Class Redsys_A2A_Well_Known
	 */
	final class Redsys_A2A_Well_Known {

		const QUERY_VAR = 'redsys_a2a_well_known';
		const REWRITE   = '^\.well-known/agent-card\.json$';

		/**
		 * Wire the rewrite, the query var and the template_redirect
		 * dispatcher. Safe to call multiple times.
		 *
		 * @return void
		 */
		public static function init(): void {
			add_action( 'init', array( __CLASS__, 'register_rewrites' ) );
			add_filter( 'query_vars', array( __CLASS__, 'register_query_var' ) );
			add_action( 'template_redirect', array( __CLASS__, 'maybe_serve' ), 1 );
		}

		/**
		 * Register the rewrite rule on every `init` so the rule survives
		 * after the rewrite table is regenerated (theme switches, etc.).
		 * The rule is cheap; flushing is reserved for the activation hook.
		 *
		 * @return void
		 */
		public static function register_rewrites(): void {
			add_rewrite_rule( self::REWRITE, 'index.php?' . self::QUERY_VAR . '=1', 'top' );
			add_rewrite_tag( '%' . self::QUERY_VAR . '%', '([^&]+)' );
		}

		/**
		 * Allow the query var through `WP_Query`.
		 *
		 * @param array $vars Whitelist.
		 * @return array
		 */
		public static function register_query_var( $vars ): array {
			$vars   = is_array( $vars ) ? $vars : array();
			$vars[] = self::QUERY_VAR;
			return $vars;
		}

		/**
		 * Serve the Agent Card if this request asked for the well-known
		 * URL. Honours `If-None-Match` (304) and emits standard cache
		 * headers.
		 *
		 * @return void
		 */
		public static function maybe_serve(): void {
			if ( '1' !== (string) get_query_var( self::QUERY_VAR ) ) {
				return;
			}
			if ( ! class_exists( 'Redsys_A2A_Agent_Card' ) ) {
				status_header( 503 );
				nocache_headers();
				exit;
			}

			$card = Redsys_A2A_Agent_Card::public();
			$etag = Redsys_A2A_Agent_Card::etag( $card );
			$body = (string) wp_json_encode( $card, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

			$inm = isset( $_SERVER['HTTP_IF_NONE_MATCH'] )
				? trim( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_IF_NONE_MATCH'] ) ) )
				: '';
			if ( '' !== $inm && hash_equals( $etag, $inm ) ) {
				status_header( 304 );
				header( 'ETag: ' . $etag );
				header( 'Cache-Control: public, max-age=300, must-revalidate' );
				exit;
			}

			status_header( 200 );
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'ETag: ' . $etag );
			header( 'Cache-Control: public, max-age=300, must-revalidate' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'Vary: Accept' );
			echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON already encoded.
			exit;
		}
	}

endif;
