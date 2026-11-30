<?php
/**
 * `tokenize_card` skill.
 *
 * Starts Redsys card tokenization (reference creation). Tokenizing a
 * card always requires the real cardholder to authenticate (SCA) on the
 * gateway page the first time, so this skill never sees card data and
 * never settles money on its own: it provisions a pending verification
 * order tagged for tokenization and hands the client the gateway's
 * "pay for order" URL as an `input-required` artifact. When the
 * cardholder completes SCA, the existing checkout flow creates the
 * Redsys reference and the resulting token can later be charged with
 * `recurrent_charge`.
 *
 * Required scope: a2a:payments:tokenize.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill_Tokenize_Card' ) ) :

	/**
	 * Class Redsys_A2A_Skill_Tokenize_Card
	 *
	 * Not declared `final`: provisioning and payment-URL building are
	 * `protected` seams so tests can subclass without WooCommerce.
	 */
	class Redsys_A2A_Skill_Tokenize_Card extends Redsys_A2A_Skill {

		const SKILL_ID = 'tokenize_card';

		/**
		 * Canonical id.
		 *
		 * @return string
		 */
		public function id(): string {
			return self::SKILL_ID;
		}

		/**
		 * Human-friendly name.
		 *
		 * @return string
		 */
		public function name(): string {
			return 'Tokenize Card';
		}

		/**
		 * Description for the Agent Card.
		 *
		 * @return string
		 */
		public function description(): string {
			return 'Start card tokenization. Returns an input-required task carrying the redirect URL where the cardholder completes SCA. The resulting token can later be charged with recurrent_charge.';
		}

		/**
		 * Tags.
		 *
		 * @return array<int,string>
		 */
		public function tags(): array {
			return array( 'payment', 'tokenize', 'sca' );
		}

		/**
		 * Output modes: JSON plus SSE so a client can follow the task to
		 * completion after the cardholder finishes SCA.
		 *
		 * @return array<int,string>
		 */
		public function output_modes(): array {
			return array( 'application/json', 'text/event-stream' );
		}

		/**
		 * Schema path.
		 *
		 * @return string
		 */
		public function input_schema_path(): string {
			$base = defined( 'REDSYS_PLUGIN_PATH' ) ? REDSYS_PLUGIN_PATH : dirname( __DIR__, 3 ) . '/';
			return $base . 'includes/a2a/schemas/skill-tokenize-card.schema.json';
		}

		/**
		 * Required scope.
		 *
		 * @return string
		 */
		public function required_scope(): string {
			return Redsys_A2A_Scopes::PAYMENTS_TOKENIZE;
		}

		/**
		 * Tokenizing always needs the cardholder present.
		 *
		 * @param array<string,mixed> $input Validated input.
		 * @return bool
		 */
		public function is_sensitive( array $input ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			return true;
		}

		/**
		 * Examples.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public function examples(): array {
			return array(
				array( 'order_reference' => 'CARD-VERIFY-001' ),
			);
		}

		/**
		 * Provision the verification order and return an input-required
		 * artifact with the redirect URL.
		 *
		 * @param object              $task    Task row.
		 * @param array<string,mixed> $input   Validated input.
		 * @param array<string,mixed> $context Caller context.
		 * @return array<string,mixed>
		 */
		public function execute( object $task, array $input, array $context ): array {
			if ( ! $this->mode_enabled( 'redirect' ) ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => 'mode_not_enabled',
						'message' => 'The redirect mode required for tokenization is not enabled for A2A.',
					),
				);
			}

			$client_id = (int) ( $context['client']->id ?? 0 );
			$order     = $this->provision_order( $input, $client_id, (string) $task->task_id );

			if ( is_wp_error( $order ) ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => $order->get_error_code(),
						'message' => $order->get_error_message(),
					),
				);
			}

			$pay_url = $this->payment_url( $order );
			if ( '' === $pay_url ) {
				return array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => 'payment_url_unavailable',
						'message' => 'Could not build the verification URL for the order.',
					),
				);
			}

			$wc_order_id = (int) $order->get_id();

			return array(
				'state'            => Redsys_A2A_Task_State_Machine::INPUT_REQUIRED,
				'wc_order_id'      => $wc_order_id,
				'sca_redirect_url' => $pay_url,
				'artifacts'        => array(
					'tokenization_session' => array(
						'redirect_url' => $pay_url,
						'wc_order_id'  => $wc_order_id,
						'expires_at'   => (string) $task->expires_at,
					),
					'instructions'         => 'Redirect the cardholder to redirect_url to verify the card. The task completes and the token becomes available once the gateway confirms.',
				),
			);
		}

		/**
		 * Seam: whether a mode is enabled. Overridable in tests.
		 *
		 * @param string $mode Payment mode.
		 * @return bool
		 */
		protected function mode_enabled( string $mode ): bool {
			return Redsys_A2A_Redsys_Bridge::is_mode_enabled( $mode );
		}

		/**
		 * Seam: provision the tokenization order. Overridable in tests.
		 *
		 * @param array<string,mixed> $input     Skill input.
		 * @param int                 $client_id Client id.
		 * @param string              $task_id   Task uuid.
		 * @return WC_Order|WP_Error
		 */
		protected function provision_order( array $input, int $client_id, string $task_id ) {
			return Redsys_A2A_Redsys_Bridge::provision_tokenization_order( $input, $client_id, $task_id );
		}

		/**
		 * Seam: build the payment URL. Overridable in tests.
		 *
		 * @param object $order Provisioned order.
		 * @return string
		 */
		protected function payment_url( $order ): string {
			return Redsys_A2A_Redsys_Bridge::payment_url( $order );
		}
	}

endif;
