<?php
/**
 * Bootstrap for the A2A (Agent2Agent) surface.
 *
 * Central init point invoked once on `plugins_loaded`. Brings every A2A
 * subsystem online behind the merchant-controlled `redsys_a2a_enabled`
 * toggle. The class is intentionally thin: subsystems own their own
 * registration logic (cron, REST, admin, etc.) — this file only orders
 * the wiring so a new subsystem added in a later phase has one obvious
 * place to be plugged in.
 *
 * @package WooCommerce Redsys Gateway (by Jose Conti).
 * @link https://plugins.joseconti.com
 * @link https://plugins.joseconti.com/product/plugin-woocommerce-redsys-gateway/
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Redsys_A2A_Bootstrap' ) ) :

	/**
	 * Class Redsys_A2A_Bootstrap
	 */
	final class Redsys_A2A_Bootstrap {

		/**
		 * REST namespace used by every A2A endpoint.
		 */
		const REST_NAMESPACE = 'wc-redsys-a2a/v1';

		/**
		 * Internal flag so init() is idempotent.
		 *
		 * @var bool
		 */
		private static $booted = false;

		/**
		 * Wire the A2A surface. Idempotent.
		 *
		 * @return void
		 */
		public static function init(): void {
			if ( self::$booted ) {
				return;
			}
			self::$booted = true;

			if ( class_exists( 'Redsys_A2A_Cron' ) ) {
				Redsys_A2A_Cron::init();
			}

			// Phase 3: extend the UCP OAuth server with A2A scopes / type
			// prefix BEFORE any auth path runs. The bridge is safe to
			// register on every boot — it short-circuits after the first
			// call so the filters never stack.
			if ( class_exists( 'Redsys_A2A_OAuth_Bridge' ) ) {
				Redsys_A2A_OAuth_Bridge::register();
			}

			// Auth gate. Replaces the Phase 2 permissive permission
			// callbacks on every A2A REST route with a real bearer
			// check (OAuth + sandbox bearer).
			if ( class_exists( 'Redsys_A2A_Auth' ) ) {
				Redsys_A2A_Auth::register();
			}

			// Phase 4: skill registry. Every concrete skill registers
			// itself here and the registry hands the list to the Agent
			// Card via its filter.
			if ( class_exists( 'Redsys_A2A_Skill_Registry' ) ) {
				Redsys_A2A_Skill_Registry::reset();
				if ( class_exists( 'Redsys_A2A_Skill_Query_Payment_Status' ) ) {
					Redsys_A2A_Skill_Registry::register( new Redsys_A2A_Skill_Query_Payment_Status() );
				}
				if ( class_exists( 'Redsys_A2A_Skill_Create_Payment' ) ) {
					Redsys_A2A_Skill_Registry::register( new Redsys_A2A_Skill_Create_Payment() );
				}
				if ( class_exists( 'Redsys_A2A_Skill_Capture_Payment' ) ) {
					Redsys_A2A_Skill_Registry::register( new Redsys_A2A_Skill_Capture_Payment() );
				}
				if ( class_exists( 'Redsys_A2A_Skill_Refund_Payment' ) ) {
					Redsys_A2A_Skill_Registry::register( new Redsys_A2A_Skill_Refund_Payment() );
				}
				if ( class_exists( 'Redsys_A2A_Skill_List_Payments' ) ) {
					Redsys_A2A_Skill_Registry::register( new Redsys_A2A_Skill_List_Payments() );
				}
				if ( class_exists( 'Redsys_A2A_Skill_Tokenize_Card' ) ) {
					Redsys_A2A_Skill_Registry::register( new Redsys_A2A_Skill_Tokenize_Card() );
				}
				if ( class_exists( 'Redsys_A2A_Skill_Recurrent_Charge' ) ) {
					Redsys_A2A_Skill_Registry::register( new Redsys_A2A_Skill_Recurrent_Charge() );
				}
				Redsys_A2A_Skill_Registry::register_agent_card_filter();
			}

			// Phase 5: mirror gateway payment lifecycle onto A2A tasks.
			if ( class_exists( 'Redsys_A2A_Webhook_Glue' ) ) {
				Redsys_A2A_Webhook_Glue::register();
			}

			// Phase 7: out-of-band push notifications. Listens to the
			// `redsys_a2a_task_*` actions the webhook glue fires and POSTs
			// signed events to the client's registered push_url. The SSE
			// stream endpoint is served by the REST controller below.
			if ( class_exists( 'Redsys_A2A_Push_Dispatcher' ) ) {
				Redsys_A2A_Push_Dispatcher::register();
			}

			// Phase 8: admin tab + admin_post handlers. The rendering is
			// dispatched by `Redsys_Advanced_Settings::settings_tab()` so
			// this only wires the action handlers.
			if ( is_admin() && class_exists( 'Redsys_A2A_Admin_Settings' ) ) {
				Redsys_A2A_Admin_Settings::init();
			}

			// Phase 2 discovery surface — kept loaded so the Agent Card
			// is readable before A2A is fully enabled.
			if ( class_exists( 'Redsys_A2A_Well_Known' ) ) {
				Redsys_A2A_Well_Known::init();
			}
			if ( class_exists( 'Redsys_A2A_REST_Controller' ) ) {
				Redsys_A2A_REST_Controller::init();
			}

			/*
			 * Phase 4+ subsystems will register here: JSON-RPC dispatcher,
			 * webhook glue, admin tab, skill registry, etc.
			 */
		}
	}

endif;
