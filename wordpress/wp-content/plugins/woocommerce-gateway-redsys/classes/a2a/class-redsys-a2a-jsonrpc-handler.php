<?php
/**
 * JSON-RPC 2.0 dispatcher for the A2A surface.
 *
 * Methods on the wire:
 *
 *   - tasks/send             Run a skill, returning a task.
 *   - tasks/get              Look up a task by id.
 *   - tasks/cancel           Move a task to canceled.
 *   - tasks/sendSubscribe    Same as tasks/send but the client also wants
 *                            an SSE stream URL on the response.
 *   - agent/listSkills       Return every skill the caller has scope for.
 *
 * Error codes:
 *
 *   -32700 parse error             (handled at the REST controller layer)
 *   -32600 invalid request
 *   -32601 method not found
 *   -32602 invalid params
 *   -32603 internal error
 *   -32001 auth_required           (REST controller mapping)
 *   -32002 scope_denied
 *   -32003 rate_limited            (REST controller mapping)
 *   -32004 limit_exceeded
 *   -32005 idempotency_conflict
 *   -32006 task_not_found
 *   -32007 invalid_state_transition
 *   -32008 validation_failed
 *
 * The dispatcher is pure: it owns no transport details (the REST
 * controller in `Redsys_A2A_REST_Controller` is responsible for HTTP
 * status mapping, content-type, etc.). It returns the JSON-RPC reply
 * envelope verbatim and writes a single audit log row per call.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_JsonRpc_Handler' ) ) :

	/**
	 * Class Redsys_A2A_JsonRpc_Handler
	 */
	final class Redsys_A2A_JsonRpc_Handler {

		const ERR_INVALID_REQUEST          = -32600;
		const ERR_METHOD_NOT_FOUND         = -32601;
		const ERR_INVALID_PARAMS           = -32602;
		const ERR_INTERNAL                 = -32603;
		const ERR_SCOPE_DENIED             = -32002;
		const ERR_LIMIT_EXCEEDED           = -32004;
		const ERR_IDEMPOTENCY_CONFLICT     = -32005;
		const ERR_TASK_NOT_FOUND           = -32006;
		const ERR_INVALID_STATE_TRANSITION = -32007;
		const ERR_VALIDATION_FAILED        = -32008;

		/**
		 * Dispatch a single JSON-RPC envelope.
		 *
		 * @param array               $envelope JSON-RPC request envelope.
		 * @param array<string,mixed> $context  Output of Redsys_A2A_Auth::gate_for_jsonrpc.
		 * @return array<string,mixed> JSON-RPC response envelope.
		 */
		public static function handle( array $envelope, array $context ): array {
			$started_at = microtime( true );
			$method     = isset( $envelope['method'] ) ? (string) $envelope['method'] : '';
			$params     = isset( $envelope['params'] ) && is_array( $envelope['params'] ) ? $envelope['params'] : array();
			$call_id    = $envelope['id'] ?? null;

			if ( '2.0' !== ( $envelope['jsonrpc'] ?? '' ) || '' === $method ) {
				return self::log_and_return(
					self::error_response( $call_id, self::ERR_INVALID_REQUEST, 'Invalid JSON-RPC envelope.' ),
					$context,
					$envelope,
					$started_at
				);
			}

			switch ( $method ) {
				case 'tasks/send':
				case 'tasks/sendSubscribe':
					$result = self::handle_tasks_send( $params, $context, 'tasks/sendSubscribe' === $method );
					break;
				case 'tasks/get':
					$result = self::handle_tasks_get( $params, $context );
					break;
				case 'tasks/cancel':
					$result = self::handle_tasks_cancel( $params, $context );
					break;
				case 'agent/listSkills':
					$result = self::handle_list_skills( $context );
					break;
				default:
					$result = array(
						'error' => array(
							'code'    => self::ERR_METHOD_NOT_FOUND,
							'message' => 'Unknown JSON-RPC method.',
						),
					);
			}

			if ( isset( $result['error'] ) ) {
				$response = self::error_response( $call_id, (int) $result['error']['code'], (string) $result['error']['message'], $result['error']['data'] ?? null );
			} else {
				$response = self::ok_response( $call_id, $result['data'] ?? array() );
			}

			return self::log_and_return( $response, $context, $envelope, $started_at, $method );
		}

		/**
		 * Implement `tasks/send` / `tasks/sendSubscribe`.
		 *
		 * @param array<string,mixed> $params   JSON-RPC params.
		 * @param array<string,mixed> $context  Auth context.
		 * @param bool                $subscribe Whether the caller wants SSE.
		 * @return array{data?:array<string,mixed>, error?:array{code:int,message:string,data?:mixed}}
		 */
		private static function handle_tasks_send( array $params, array $context, bool $subscribe ): array {
			$skill_id = isset( $params['skill_id'] ) ? sanitize_text_field( (string) $params['skill_id'] ) : '';
			if ( '' === $skill_id ) {
				return self::err( self::ERR_INVALID_PARAMS, 'skill_id is required.' );
			}
			$skill = Redsys_A2A_Skill_Registry::get( $skill_id );
			if ( ! $skill instanceof Redsys_A2A_Skill ) {
				return self::err( self::ERR_METHOD_NOT_FOUND, 'Unknown skill.' );
			}

			$scope_check = Redsys_A2A_Auth::require_scope_for( $context, $skill->required_scope() );
			if ( $scope_check instanceof WP_Error ) {
				return self::err(
					self::ERR_SCOPE_DENIED,
					'Missing required scope.',
					array( 'required_scope' => $skill->required_scope() )
				);
			}

			$input = isset( $params['input'] ) && is_array( $params['input'] ) ? $params['input'] : array();

			$validation = Redsys_A2A_Validator::validate( $input, $skill->input_schema_path() );
			if ( true !== $validation ) {
				return self::err( self::ERR_VALIDATION_FAILED, 'Validation failed.', $validation );
			}

			$client_id       = (int) ( $context['client']->id ?? 0 );
			$idempotency_key = isset( $params['idempotency_key'] ) ? sanitize_text_field( (string) $params['idempotency_key'] ) : null;

			// Idempotency conflict: same key, different skill_id. The
			// store would otherwise happily return the original row even
			// though the caller is asking a different question.
			if ( null !== $idempotency_key && '' !== $idempotency_key ) {
				$existing = Redsys_A2A_Task_Store::find_by_idempotency( $client_id, $idempotency_key );
				if ( $existing && (string) $existing->skill_id !== $skill_id ) {
					return self::err(
						self::ERR_IDEMPOTENCY_CONFLICT,
						'idempotency_key is bound to a different skill.',
						array(
							'existing_skill_id' => (string) $existing->skill_id,
							'task_id'           => (string) $existing->task_id,
						)
					);
				}
				if ( $existing ) {
					return self::ok_task_envelope( $existing, $subscribe );
				}
			}

			$task = Redsys_A2A_Task_Store::create(
				array(
					'client_id'       => $client_id,
					'skill_id'        => $skill_id,
					'request_payload' => $input,
					'idempotency_key' => $idempotency_key,
					'push_url'        => $params['push_url'] ?? null,
					'push_secret'     => $params['push_secret'] ?? null,
				)
			);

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

			$task = self::apply_outcome( $task, $outcome );
			return self::ok_task_envelope( $task, $subscribe );
		}

		/**
		 * Apply the result of `Skill::execute()` to the task row,
		 * walking the state machine.
		 *
		 * @param object              $task    Current task row.
		 * @param array<string,mixed> $outcome Skill outcome.
		 * @return object Updated task row.
		 */
		private static function apply_outcome( object $task, array $outcome ): object {
			$target_state = isset( $outcome['state'] ) ? (string) $outcome['state'] : Redsys_A2A_Task_State_Machine::WORKING;
			$artifacts    = isset( $outcome['artifacts'] ) && is_array( $outcome['artifacts'] ) ? $outcome['artifacts'] : array();

			// A fast skill (e.g. a read) resolves while the task is still
			// `submitted`. The state machine forbids submitted->completed
			// directly (every finished task must pass through `working`
			// so the audit chain has a started marker), so walk the task
			// through `working` when the requested jump is not legal but
			// the two-hop path is.
			$current = (string) $task->state;
			if ( ! Redsys_A2A_Task_State_Machine::can_transition( $current, $target_state )
				&& Redsys_A2A_Task_State_Machine::can_transition( $current, Redsys_A2A_Task_State_Machine::WORKING )
				&& Redsys_A2A_Task_State_Machine::can_transition( Redsys_A2A_Task_State_Machine::WORKING, $target_state ) ) {
				$stepped = Redsys_A2A_Task_Store::transition( (string) $task->task_id, Redsys_A2A_Task_State_Machine::WORKING );
				if ( null !== $stepped ) {
					$task = $stepped;
				}
			}

			$extra = array(
				'artifacts' => $artifacts,
			);
			if ( isset( $outcome['sca_redirect_url'] ) ) {
				$extra['sca_redirect_url'] = (string) $outcome['sca_redirect_url'];
			}
			if ( isset( $outcome['redsys_order_id'] ) ) {
				$extra['redsys_order_id'] = (string) $outcome['redsys_order_id'];
			}
			if ( isset( $outcome['wc_order_id'] ) ) {
				$extra['wc_order_id'] = (int) $outcome['wc_order_id'];
			}

			$updated = Redsys_A2A_Task_Store::transition( (string) $task->task_id, $target_state, $extra );
			if ( null === $updated ) {
				// Either the task vanished mid-flight (very rare) or
				// the skill asked for an illegal transition. Force the
				// task into failed with a descriptive artifact rather
				// than silently leaving it in submitted.
				$failed = Redsys_A2A_Task_Store::transition(
					(string) $task->task_id,
					Redsys_A2A_Task_State_Machine::FAILED,
					array(
						'artifacts' => array(
							'error'         => 'invalid_state_transition',
							'attempted'     => $target_state,
							'current_state' => (string) $task->state,
						),
					)
				);
				return $failed ? $failed : $task;
			}
			return $updated;
		}

		/**
		 * Implement `tasks/get`.
		 *
		 * @param array<string,mixed> $params  JSON-RPC params.
		 * @param array<string,mixed> $context Auth context.
		 * @return array{data?:array<string,mixed>, error?:array<string,mixed>}
		 */
		private static function handle_tasks_get( array $params, array $context ): array {
			$task_id = isset( $params['task_id'] ) ? sanitize_text_field( (string) $params['task_id'] ) : '';
			if ( '' === $task_id ) {
				return self::err( self::ERR_INVALID_PARAMS, 'task_id is required.' );
			}
			$task = Redsys_A2A_Task_Store::find_by_uuid( $task_id );
			if ( ! $task ) {
				return self::err( self::ERR_TASK_NOT_FOUND, 'Unknown task_id.' );
			}
			if ( (int) $task->client_id !== (int) $context['client']->id ) {
				// Pretend the task does not exist for callers that did
				// not create it; this keeps the surface from leaking
				// existence-disclosure.
				return self::err( self::ERR_TASK_NOT_FOUND, 'Unknown task_id.' );
			}
			return self::ok_task_envelope( $task, false );
		}

		/**
		 * Implement `tasks/cancel`.
		 *
		 * @param array<string,mixed> $params  JSON-RPC params.
		 * @param array<string,mixed> $context Auth context.
		 * @return array{data?:array<string,mixed>, error?:array<string,mixed>}
		 */
		private static function handle_tasks_cancel( array $params, array $context ): array {
			$task_id = isset( $params['task_id'] ) ? sanitize_text_field( (string) $params['task_id'] ) : '';
			if ( '' === $task_id ) {
				return self::err( self::ERR_INVALID_PARAMS, 'task_id is required.' );
			}
			$task = Redsys_A2A_Task_Store::find_by_uuid( $task_id );
			if ( ! $task || (int) $task->client_id !== (int) $context['client']->id ) {
				return self::err( self::ERR_TASK_NOT_FOUND, 'Unknown task_id.' );
			}
			if ( Redsys_A2A_Task_State_Machine::is_terminal( (string) $task->state ) ) {
				return self::err(
					self::ERR_INVALID_STATE_TRANSITION,
					'Task is already in a terminal state.',
					array( 'current_state' => (string) $task->state )
				);
			}
			$updated = Redsys_A2A_Task_Store::transition( $task_id, Redsys_A2A_Task_State_Machine::CANCELED );
			if ( null === $updated ) {
				return self::err( self::ERR_INVALID_STATE_TRANSITION, 'Task cannot be canceled from its current state.' );
			}
			return self::ok_task_envelope( $updated, false );
		}

		/**
		 * Implement `agent/listSkills`.
		 *
		 * @param array<string,mixed> $context Auth context.
		 * @return array{data:array<string,mixed>}
		 */
		private static function handle_list_skills( array $context ): array {
			$granted = isset( $context['scopes'] ) && is_array( $context['scopes'] ) ? $context['scopes'] : array();
			$out     = array();
			foreach ( Redsys_A2A_Skill_Registry::all() as $skill ) {
				$required = $skill->required_scope();
				if ( '' !== $required && ! Redsys_A2A_Scopes::is_granted( $required, $granted ) ) {
					continue;
				}
				$out[] = $skill->to_agent_card_entry();
			}
			return array( 'data' => array( 'skills' => $out ) );
		}

		/**
		 * Build a success response envelope with a task projection.
		 *
		 * @param object $task      Task row.
		 * @param bool   $subscribe Include an SSE URL hint.
		 * @return array{data:array<string,mixed>}
		 */
		private static function ok_task_envelope( object $task, bool $subscribe ): array {
			$task_array = Redsys_A2A_Task_Store::to_public_array( $task );
			if ( $subscribe && class_exists( 'Redsys_A2A_Agent_Card' ) ) {
				$task_array['stream_url'] = Redsys_A2A_Agent_Card::endpoint_url( 'tasks/' . $task_array['task_id'] . '/stream' );
			}
			return array( 'data' => array( 'task' => $task_array ) );
		}

		/**
		 * Shorthand error result.
		 *
		 * @param int    $code    JSON-RPC code.
		 * @param string $message Human-readable message.
		 * @param mixed  $data    Optional extra detail.
		 * @return array{error:array{code:int,message:string,data?:mixed}}
		 */
		private static function err( int $code, string $message, $data = null ): array {
			$err = array(
				'code'    => $code,
				'message' => $message,
			);
			if ( null !== $data ) {
				$err['data'] = $data;
			}
			return array( 'error' => $err );
		}

		/**
		 * Build a JSON-RPC success response envelope.
		 *
		 * @param mixed               $id     Request id.
		 * @param array<string,mixed> $result Result block.
		 * @return array<string,mixed>
		 */
		public static function ok_response( $id, array $result ): array {
			return array(
				'jsonrpc' => '2.0',
				'id'      => $id,
				'result'  => $result,
			);
		}

		/**
		 * Build a JSON-RPC error response envelope.
		 *
		 * @param mixed      $id      Request id.
		 * @param int        $code    Error code.
		 * @param string     $message Error message.
		 * @param mixed|null $data    Extra data, optional.
		 * @return array<string,mixed>
		 */
		public static function error_response( $id, int $code, string $message, $data = null ): array {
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
		 * Audit-log the call, returning the response envelope unchanged.
		 *
		 * @param array<string,mixed> $response  Response envelope.
		 * @param array<string,mixed> $context   Auth context.
		 * @param array<string,mixed> $envelope  Request envelope.
		 * @param float               $started_at microtime() at dispatch start.
		 * @param string              $method    JSON-RPC method (after parsing).
		 * @return array<string,mixed>
		 */
		private static function log_and_return( array $response, array $context, array $envelope, float $started_at, string $method = '' ): array {
			if ( ! class_exists( 'Redsys_A2A_Audit_Log' ) ) {
				return $response;
			}
			$elapsed_ms     = (int) round( ( microtime( true ) - $started_at ) * 1000 );
			$client_id      = isset( $context['client']->id ) ? (int) $context['client']->id : null;
			$jsonrpc_error  = isset( $response['error']['code'] ) ? (int) $response['error']['code'] : null;
			$security_event = ( self::ERR_SCOPE_DENIED === $jsonrpc_error || self::ERR_LIMIT_EXCEEDED === $jsonrpc_error || self::ERR_VALIDATION_FAILED === $jsonrpc_error );

			$skill_id = '';
			$task_id  = '';
			if ( isset( $envelope['params']['skill_id'] ) ) {
				$skill_id = (string) $envelope['params']['skill_id'];
			}
			if ( isset( $envelope['params']['task_id'] ) ) {
				$task_id = (string) $envelope['params']['task_id'];
			}

			Redsys_A2A_Audit_Log::record(
				array(
					'client_id'        => $client_id,
					'task_id'          => '' === $task_id ? null : $task_id,
					'skill_id'         => '' === $skill_id ? null : $skill_id,
					'jsonrpc_method'   => '' === $method ? ( $envelope['method'] ?? '' ) : $method,
					'ip'               => $context['ip'] ?? null,
					'user_agent'       => $context['user_agent'] ?? null,
					'scopes_presented' => $context['scopes'] ?? array(),
					'http_status'      => null === $jsonrpc_error ? 200 : 400,
					'jsonrpc_error'    => $jsonrpc_error,
					'duration_ms'      => $elapsed_ms,
					'security_event'   => $security_event,
					'event_type'       => null === $jsonrpc_error ? null : 'jsonrpc_error',
					'payload'          => $envelope,
				)
			);

			return $response;
		}
	}

endif;
