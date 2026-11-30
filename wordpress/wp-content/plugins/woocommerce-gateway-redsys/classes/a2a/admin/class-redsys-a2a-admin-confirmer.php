<?php
/**
 * Admin executor for A2A tasks parked in `input-required`.
 *
 * A `refund_payment` above the sensitive threshold, or a `recurrent_charge`
 * that is either over the threshold or against a token a client has not yet
 * approved, leaves the task in `input-required` with the artifacts noting
 * `confirmation_required`. The skill itself never moves the money. This
 * class is what the admin panel calls to actually run those operations
 * once a store administrator has reviewed and approved them.
 *
 * Execution path is deliberately the same code the wire dispatcher would
 * run — we re-enter the concrete skill class through a one-off subclass
 * that overrides ONLY the sensitivity seams (and, for recurrent charge,
 * the first-use seam). Every other guard the skill enforces — the order
 * resolution, `within_max`, provisioning, the bridge calls — runs
 * unmodified, so an admin click cannot bypass the hard ceilings.
 *
 * The outcome is applied through the task store with the same transition
 * rules the JSON-RPC handler uses, and the confirmation itself is
 * recorded in the audit log as a security event so the trail names the
 * admin user that approved the operation.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Admin_Confirmer' ) ) :

	/**
	 * Class Redsys_A2A_Admin_Confirmer
	 */
	final class Redsys_A2A_Admin_Confirmer {

		/**
		 * Per-skill override map used by tests to swap the resolved
		 * confirmation skill for a stub. Production code never touches it.
		 *
		 * @var array<string,Redsys_A2A_Skill>
		 */
		private static $skill_overrides = array();

		/**
		 * Test seam: register a skill instance to be returned by
		 * `confirmation_skill()` for the given skill id. Pass null to
		 * clear the override.
		 *
		 * @param string                $skill_id Skill id.
		 * @param Redsys_A2A_Skill|null $skill    Replacement instance.
		 * @return void
		 */
		public static function set_skill_override( string $skill_id, ?Redsys_A2A_Skill $skill ): void {
			if ( null === $skill ) {
				unset( self::$skill_overrides[ $skill_id ] );
				return;
			}
			self::$skill_overrides[ $skill_id ] = $skill;
		}

		/**
		 * Skill ids the confirmer accepts. `create_payment` and
		 * `tokenize_card` also produce `input-required` tasks but those
		 * are completed by the shopper at the gateway page, not by the
		 * merchant from the admin panel.
		 *
		 * @return array<int,string>
		 */
		public static function confirmable_skills(): array {
			return array(
				'refund_payment',
				'recurrent_charge',
			);
		}

		/**
		 * Whether the given skill id can be confirmed from the admin.
		 *
		 * @param string $skill_id Skill identifier.
		 * @return bool
		 */
		public static function is_confirmable( string $skill_id ): bool {
			return in_array( $skill_id, self::confirmable_skills(), true );
		}

		/**
		 * Run the parked operation for a task and walk the task to its
		 * terminal state. Returns a normalized result the admin handler
		 * can show as a notice.
		 *
		 * @param string $task_id       Task uuid.
		 * @param int    $admin_user_id WordPress user id of the approver.
		 * @return array{ok:bool, code:string, message:string, task:?object}
		 */
		public static function confirm_task( string $task_id, int $admin_user_id = 0 ): array {
			if ( ! class_exists( 'Redsys_A2A_Task_Store' ) ) {
				return self::result( false, 'unavailable', 'Task store unavailable.', null );
			}
			$task = Redsys_A2A_Task_Store::find_by_uuid( $task_id );
			if ( ! $task ) {
				return self::result( false, 'not_found', 'Task not found.', null );
			}
			if ( Redsys_A2A_Task_State_Machine::INPUT_REQUIRED !== (string) $task->state ) {
				return self::result( false, 'wrong_state', 'Task is not awaiting confirmation.', $task );
			}

			$skill_id = (string) $task->skill_id;
			if ( ! self::is_confirmable( $skill_id ) ) {
				return self::result( false, 'not_confirmable', 'This skill cannot be confirmed from the admin.', $task );
			}

			$skill = self::confirmation_skill( $skill_id );
			if ( null === $skill ) {
				return self::result( false, 'skill_missing', 'Skill class is not loaded.', $task );
			}

			$input   = Redsys_A2A_Task_Store::request_payload_of( $task );
			$context = self::build_context( $task, $admin_user_id );

			try {
				$outcome = $skill->execute( $task, $input, $context );
			} catch ( \Throwable $e ) {
				$outcome = array(
					'state'     => Redsys_A2A_Task_State_Machine::FAILED,
					'artifacts' => array(
						'error'   => 'skill_exception',
						'message' => $e->getMessage(),
					),
				);
			}

			$updated = self::apply_outcome( $task, $outcome, $admin_user_id );
			self::log_confirmation( $task, $admin_user_id, $outcome );

			$is_completed = Redsys_A2A_Task_State_Machine::COMPLETED === (string) ( $outcome['state'] ?? '' );
			return self::result(
				$is_completed,
				(string) ( $outcome['state'] ?? 'unknown' ),
				$is_completed ? 'Operation confirmed and executed.' : 'Confirmation did not complete; see the task artifacts for details.',
				$updated
			);
		}

		/**
		 * Build the bypass subclass for a confirmable skill. Returns null
		 * when the underlying skill class is not loaded.
		 *
		 * @param string $skill_id Skill identifier.
		 * @return Redsys_A2A_Skill|null
		 */
		public static function confirmation_skill( string $skill_id ): ?Redsys_A2A_Skill {
			if ( isset( self::$skill_overrides[ $skill_id ] ) ) {
				return self::$skill_overrides[ $skill_id ];
			}
			switch ( $skill_id ) {
				case 'refund_payment':
					if ( ! class_exists( 'Redsys_A2A_Skill_Refund_Payment' ) ) {
						return null;
					}
					return self::bypass_refund_skill();
				case 'recurrent_charge':
					if ( ! class_exists( 'Redsys_A2A_Skill_Recurrent_Charge' ) ) {
						return null;
					}
					return self::bypass_recurrent_charge_skill();
				default:
					return null;
			}
		}

		/**
		 * Anonymous Refund_Payment subclass with the sensitivity gate
		 * forced off so the parked refund actually runs.
		 *
		 * @return Redsys_A2A_Skill_Refund_Payment
		 */
		private static function bypass_refund_skill(): Redsys_A2A_Skill_Refund_Payment {
			return new class() extends Redsys_A2A_Skill_Refund_Payment {
				/**
				 * Force every amount through as non-sensitive on admin
				 * confirmation; the human review at this point IS the
				 * sensitivity gate.
				 *
				 * @param int $amount_cents Amount in cents (unused).
				 * @return bool
				 */
				protected function is_sensitive_amount( int $amount_cents ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
					return false;
				}
			};
		}

		/**
		 * Anonymous Recurrent_Charge subclass with both sensitivity gates
		 * disabled (the threshold and the first-use-of-token) so the
		 * parked charge runs end to end.
		 *
		 * @return Redsys_A2A_Skill_Recurrent_Charge
		 */
		private static function bypass_recurrent_charge_skill(): Redsys_A2A_Skill_Recurrent_Charge {
			return new class() extends Redsys_A2A_Skill_Recurrent_Charge {
				/**
				 * Force every amount through as non-sensitive on admin
				 * confirmation.
				 *
				 * @param int $amount_cents Amount in cents (unused).
				 * @return bool
				 */
				protected function is_sensitive_amount( int $amount_cents ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
					return false;
				}
				/**
				 * Treat every token as already approved by this client.
				 * The token is implicitly approved by the admin click; the
				 * skill's success path then records that approval for
				 * subsequent charges via `approve_token`.
				 *
				 * @param int    $client_id Client id (unused).
				 * @param string $token     Card token (unused).
				 * @return bool
				 */
				protected function token_approved( int $client_id, string $token ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
					return true;
				}
			};
		}

		/**
		 * Build the auth-like context the skill expects. Scopes are empty
		 * (the admin is not a scoped client) and a synthetic auth_type
		 * `admin` is stamped so any future log inspector can tell.
		 *
		 * @param object $task          Task being confirmed.
		 * @param int    $admin_user_id Approver id.
		 * @return array<string,mixed>
		 */
		private static function build_context( object $task, int $admin_user_id ): array {
			$ip = '';
			if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
				$ip = sanitize_text_field( (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
			}
			return array(
				'client'        => (object) array( 'id' => (int) $task->client_id ),
				'scopes'        => array(),
				'auth_type'     => 'admin',
				'ip'            => $ip,
				'user_agent'    => 'admin-confirm',
				'admin_user_id' => $admin_user_id,
			);
		}

		/**
		 * Walk the task from `input-required` to the outcome state and
		 * stamp the admin confirmation marker into its artifacts so the
		 * client can see who approved it.
		 *
		 * @param object              $task          Current task row.
		 * @param array<string,mixed> $outcome       Skill outcome.
		 * @param int                 $admin_user_id Approver id.
		 * @return object Updated row (or the original on failure).
		 */
		private static function apply_outcome( object $task, array $outcome, int $admin_user_id ): object {
			$target    = isset( $outcome['state'] ) ? (string) $outcome['state'] : Redsys_A2A_Task_State_Machine::FAILED;
			$artifacts = isset( $outcome['artifacts'] ) && is_array( $outcome['artifacts'] ) ? $outcome['artifacts'] : array();

			$artifacts['confirmed_by_admin'] = array(
				'user_id' => $admin_user_id,
				'at'      => gmdate( 'Y-m-d H:i:s' ),
			);

			$extra = array( 'artifacts' => $artifacts );
			if ( isset( $outcome['sca_redirect_url'] ) ) {
				$extra['sca_redirect_url'] = (string) $outcome['sca_redirect_url'];
			}
			if ( isset( $outcome['redsys_order_id'] ) ) {
				$extra['redsys_order_id'] = (string) $outcome['redsys_order_id'];
			}
			if ( isset( $outcome['wc_order_id'] ) ) {
				$extra['wc_order_id'] = (int) $outcome['wc_order_id'];
			}

			$updated = Redsys_A2A_Task_Store::transition( (string) $task->task_id, $target, $extra );
			return $updated ? $updated : $task;
		}

		/**
		 * Record the admin confirmation as a security event so the audit
		 * trail always carries who approved which task.
		 *
		 * @param object              $task          Original task row.
		 * @param int                 $admin_user_id Approver id.
		 * @param array<string,mixed> $outcome       Skill outcome.
		 * @return void
		 */
		private static function log_confirmation( object $task, int $admin_user_id, array $outcome ): void {
			if ( ! class_exists( 'Redsys_A2A_Audit_Log' ) ) {
				return;
			}
			Redsys_A2A_Audit_Log::record(
				array(
					'client_id'      => (int) $task->client_id,
					'task_id'        => (string) $task->task_id,
					'skill_id'       => (string) $task->skill_id,
					'http_status'    => 200,
					'event_type'     => 'admin_confirmation',
					'security_event' => true,
					'payload'        => array(
						'admin_user_id' => $admin_user_id,
						'outcome_state' => (string) ( $outcome['state'] ?? '' ),
					),
				)
			);
		}

		/**
		 * Build the public result envelope.
		 *
		 * @param bool        $ok      Whether the operation completed.
		 * @param string      $code    Short machine code.
		 * @param string      $message Human-readable summary.
		 * @param object|null $task    Resulting task row, if any.
		 * @return array{ok:bool, code:string, message:string, task:?object}
		 */
		private static function result( bool $ok, string $code, string $message, ?object $task ): array {
			return array(
				'ok'      => $ok,
				'code'    => $code,
				'message' => $message,
				'task'    => $task,
			);
		}
	}

endif;
