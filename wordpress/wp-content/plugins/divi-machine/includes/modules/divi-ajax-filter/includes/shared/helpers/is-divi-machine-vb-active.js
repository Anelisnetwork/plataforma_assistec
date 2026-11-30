/**
 * Whether Divi Machine features should show in the Divi 5 Visual Builder.
 * Evaluated at call time (not module load) so wp_localize_script data is available.
 *
 * @returns {boolean}
 */
export function isDiviMachineVbActive() {
	if ( typeof window === 'undefined' ) {
		return false;
	}
	return Boolean(
		window.d5_filter_ajax_object?.isMachine ||
			( window.DMACH_API &&
				( window.DMACH_API.root || window.DMACH_API.nonce ) )
	);
}
