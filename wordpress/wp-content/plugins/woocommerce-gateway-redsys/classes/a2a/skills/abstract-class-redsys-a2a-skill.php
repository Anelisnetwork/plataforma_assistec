<?php
/**
 * Abstract base for every A2A skill.
 *
 * Skills are closed operations; each concrete subclass declares its
 * identity, the scope it requires, the schema its input must satisfy,
 * the modes it can emit on success, whether it is sensitive (and
 * therefore enters `input-required`), and the body of `execute()`.
 *
 * The dispatcher and the Agent Card both consume this contract via
 * `Redsys_A2A_Skill_Registry` so a new skill only needs to drop a
 * subclass and a JSON Schema file.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill' ) ) :

	/**
	 * Class Redsys_A2A_Skill
	 */
	abstract class Redsys_A2A_Skill {

		/**
		 * Canonical short id (e.g. 'query_payment_status'). Used on the
		 * wire as the `skill_id` field.
		 *
		 * @return string
		 */
		abstract public function id(): string;

		/**
		 * Human-friendly name surfaced in the Agent Card.
		 *
		 * @return string
		 */
		abstract public function name(): string;

		/**
		 * Human-friendly description surfaced in the Agent Card.
		 *
		 * @return string
		 */
		abstract public function description(): string;

		/**
		 * Tags surfaced in the Agent Card (e.g. ['payment', 'psd2']).
		 *
		 * @return array<int,string>
		 */
		public function tags(): array {
			return array();
		}

		/**
		 * Absolute path to the JSON Schema describing the input shape.
		 * Subclasses point at a file under `includes/a2a/schemas/`.
		 *
		 * @return string
		 */
		abstract public function input_schema_path(): string;

		/**
		 * Output modes this skill can emit. Default is plain JSON; long
		 * skills override to add `text/event-stream`.
		 *
		 * @return array<int,string>
		 */
		public function output_modes(): array {
			return array( 'application/json' );
		}

		/**
		 * Scope a caller must hold to invoke this skill. The dispatcher
		 * runs the check through `Redsys_A2A_Auth::gate()`.
		 *
		 * @return string
		 */
		abstract public function required_scope(): string;

		/**
		 * Whether the skill is sensitive (forces `input-required`).
		 *
		 * @param array<string,mixed> $input Validated input.
		 * @return bool
		 */
		public function is_sensitive( array $input ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
			return false;
		}

		/**
		 * Example payloads surfaced in the Agent Card.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public function examples(): array {
			return array();
		}

		/**
		 * Project the skill to its Agent Card entry.
		 *
		 * @return array<string,mixed>
		 */
		public function to_agent_card_entry(): array {
			return array(
				'id'            => $this->id(),
				'name'          => $this->name(),
				'description'   => $this->description(),
				'tags'          => $this->tags(),
				'inputModes'    => array( 'application/json' ),
				'outputModes'   => $this->output_modes(),
				'examples'      => $this->examples(),
				'requiredScope' => $this->required_scope(),
			);
		}

		/**
		 * Execute the skill against an already-created task row.
		 *
		 * Returns an associative array with the keys the dispatcher
		 * will use to update the task:
		 *
		 *   - `state`            (string, target state on the state machine)
		 *   - `artifacts`        (array, free-form output payload)
		 *   - `sca_redirect_url` (string, optional — only for input-required)
		 *   - `error`            (array{code:int, message:string}, optional)
		 *
		 * Skills MUST validate their inputs through the validator before
		 * touching anything mutable; the dispatcher does the schema check
		 * upfront so by the time `execute()` is called the payload is
		 * already trusted to be shape-correct.
		 *
		 * @param object              $task    Task row from the store.
		 * @param array<string,mixed> $input   Validated input.
		 * @param array<string,mixed> $context Authenticated caller context.
		 * @return array<string,mixed>
		 */
		abstract public function execute( object $task, array $input, array $context ): array;
	}

endif;
