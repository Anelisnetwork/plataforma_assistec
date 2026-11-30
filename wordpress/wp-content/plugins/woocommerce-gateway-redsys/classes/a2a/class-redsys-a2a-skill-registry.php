<?php
/**
 * In-memory registry of every concrete A2A skill.
 *
 * The dispatcher and the Agent Card consult this class to discover
 * skills without having to know each subclass by name. Skills are
 * registered explicitly from the bootstrap so a new skill landing in
 * a later phase is exactly one require_once + one register() call away.
 *
 * Implementing a registry in PHP (as opposed to a hooked filter) makes
 * the order of operations deterministic and lets us assert that no
 * skill snuck in without its required scope and schema.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Skill_Registry' ) ) :

	/**
	 * Class Redsys_A2A_Skill_Registry
	 */
	final class Redsys_A2A_Skill_Registry {

		/**
		 * Map of skill id => instance.
		 *
		 * @var array<string,Redsys_A2A_Skill>
		 */
		private static $skills = array();

		/**
		 * Register a concrete skill.
		 *
		 * @param Redsys_A2A_Skill $skill Skill instance.
		 * @return void
		 */
		public static function register( Redsys_A2A_Skill $skill ): void {
			self::$skills[ $skill->id() ] = $skill;
		}

		/**
		 * Resolve a skill by its id; null when unknown.
		 *
		 * @param string $skill_id Canonical skill id.
		 * @return Redsys_A2A_Skill|null
		 */
		public static function get( string $skill_id ): ?Redsys_A2A_Skill {
			return self::$skills[ $skill_id ] ?? null;
		}

		/**
		 * Return every registered skill.
		 *
		 * @return array<int,Redsys_A2A_Skill>
		 */
		public static function all(): array {
			return array_values( self::$skills );
		}

		/**
		 * Reset the registry. Provided for tests; production code never
		 * needs to clear this.
		 *
		 * @return void
		 */
		public static function reset(): void {
			self::$skills = array();
		}

		/**
		 * Hook the skill list into the Agent Card.
		 *
		 * @return void
		 */
		public static function register_agent_card_filter(): void {
			add_filter( 'redsys_a2a_agent_card_skills', array( __CLASS__, 'agent_card_entries' ) );
		}

		/**
		 * Callback for the `redsys_a2a_agent_card_skills` filter.
		 *
		 * @param array<int,array<string,mixed>> $current Existing entries.
		 * @return array<int,array<string,mixed>>
		 */
		public static function agent_card_entries( $current ): array {
			$current = is_array( $current ) ? $current : array();
			foreach ( self::all() as $skill ) {
				$current[] = $skill->to_agent_card_entry();
			}
			return $current;
		}
	}

endif;
