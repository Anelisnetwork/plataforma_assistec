<?php
/**
 * JSON Schema validation wrapper for A2A skill inputs.
 *
 * Thin shim around `justinrainbow/json-schema` (vendored under
 * `includes/a2a/vendor/`) so the rest of the codebase never has to
 * know which library we use. Skills hand a schema file path plus a
 * decoded request payload; we return either `true` or a structured
 * list of validation errors that the JSON-RPC handler can fold into
 * its `data` block on a `-32008` `validation_failed` reply.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Validator' ) ) :

	/**
	 * Class Redsys_A2A_Validator
	 */
	final class Redsys_A2A_Validator {

		/**
		 * Whether the vendored library is loadable on this install.
		 *
		 * @return bool
		 */
		public static function is_available(): bool {
			if ( class_exists( 'JsonSchema\\Validator' ) ) {
				return true;
			}
			$autoload = dirname( __DIR__, 2 ) . '/includes/a2a/vendor/autoload.php';
			if ( file_exists( $autoload ) ) {
				require_once $autoload;
			}
			return class_exists( 'JsonSchema\\Validator' );
		}

		/**
		 * Validate a payload against a schema file. The payload is
		 * cast to a JSON-decoded object internally so JSON Schema
		 * "object" / "array" / "string" / "integer" types match.
		 *
		 * @param array|object $payload     Decoded payload.
		 * @param string       $schema_path Absolute path to the schema JSON.
		 * @return true|array Returns true on success, or a list of error arrays
		 *                    `[ ['property' => ..., 'message' => ...], ... ]`.
		 */
		public static function validate( $payload, string $schema_path ) {
			if ( ! self::is_available() ) {
				return array(
					array(
						'property' => '',
						'message'  => 'JSON Schema validator unavailable.',
					),
				);
			}
			if ( ! is_file( $schema_path ) ) {
				return array(
					array(
						'property' => '',
						'message'  => 'Schema file not found.',
					),
				);
			}
			$schema_raw = file_get_contents( $schema_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$schema     = json_decode( (string) $schema_raw );
			if ( null === $schema ) {
				return array(
					array(
						'property' => '',
						'message'  => 'Schema is not valid JSON.',
					),
				);
			}

			// Normalise the payload to a decoded JSON object so the
			// library matches object types and not associative arrays.
			$normalised = json_decode( (string) wp_json_encode( $payload ) );

			// An empty PHP array encodes to a JSON array `[]`, but an
			// empty skill input is semantically an empty object `{}`.
			// Without this, any skill whose schema has no required fields
			// would reject a no-argument call ("object required").
			if ( is_array( $normalised ) && empty( $normalised ) ) {
				$normalised = new \stdClass();
			}

			$validator = new \JsonSchema\Validator();
			$validator->validate( $normalised, $schema );

			if ( $validator->isValid() ) {
				return true;
			}

			$errors = array();
			foreach ( $validator->getErrors() as $error ) {
				$errors[] = array(
					'property' => (string) ( $error['property'] ?? '' ),
					'message'  => (string) ( $error['message'] ?? '' ),
				);
			}
			return $errors;
		}
	}

endif;
