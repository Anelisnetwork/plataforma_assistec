<?php
/**
 * Allowed transitions for an A2A task.
 *
 * Six states per the A2A spec, with strict transitions:
 *
 *     submitted -> working
 *     submitted -> input-required
 *     submitted -> failed
 *     submitted -> canceled
 *     working   -> input-required
 *     working   -> completed
 *     working   -> failed
 *     working   -> canceled
 *     input-required -> working
 *     input-required -> completed
 *     input-required -> failed
 *     input-required -> canceled
 *     completed | failed | canceled -> (terminal)
 *
 * A transition that does not match this graph fails. Terminal states
 * cannot move anywhere else. The state machine is pure: it owns no
 * persistence — the task store calls it before writing.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Task_State_Machine' ) ) :

	/**
	 * Class Redsys_A2A_Task_State_Machine
	 */
	final class Redsys_A2A_Task_State_Machine {

		const SUBMITTED      = 'submitted';
		const WORKING        = 'working';
		const INPUT_REQUIRED = 'input-required';
		const COMPLETED      = 'completed';
		const FAILED         = 'failed';
		const CANCELED       = 'canceled';

		/**
		 * Every legal state name.
		 *
		 * @return array<int,string>
		 */
		public static function states(): array {
			return array(
				self::SUBMITTED,
				self::WORKING,
				self::INPUT_REQUIRED,
				self::COMPLETED,
				self::FAILED,
				self::CANCELED,
			);
		}

		/**
		 * Whether a state is terminal (no further transitions allowed).
		 *
		 * @param string $state State name.
		 * @return bool
		 */
		public static function is_terminal( string $state ): bool {
			return in_array( $state, array( self::COMPLETED, self::FAILED, self::CANCELED ), true );
		}

		/**
		 * The transition graph.
		 *
		 * @return array<string,array<int,string>>
		 */
		public static function transitions(): array {
			return array(
				self::SUBMITTED      => array( self::WORKING, self::INPUT_REQUIRED, self::FAILED, self::CANCELED ),
				self::WORKING        => array( self::INPUT_REQUIRED, self::COMPLETED, self::FAILED, self::CANCELED ),
				self::INPUT_REQUIRED => array( self::WORKING, self::COMPLETED, self::FAILED, self::CANCELED ),
				self::COMPLETED      => array(),
				self::FAILED         => array(),
				self::CANCELED       => array(),
			);
		}

		/**
		 * Whether `$from -> $to` is a legal transition.
		 *
		 * @param string $from Origin state.
		 * @param string $to   Destination state.
		 * @return bool
		 */
		public static function can_transition( string $from, string $to ): bool {
			$transitions = self::transitions();
			if ( ! isset( $transitions[ $from ] ) ) {
				return false;
			}
			return in_array( $to, $transitions[ $from ], true );
		}
	}

endif;
