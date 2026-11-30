/**
 * Storage utilities for Archive Loop template modal preferences.
 * Works in both WordPress admin (Gutenberg) and Divi Visual Builder contexts.
 * 
 * @module storage-utils
 */

const memoryStorage = new Map();

const STORAGE_KEY_PREFIX = 'daf_archive_loop_template_modal_dismissed';

/**
 * Attempts to retrieve the current WordPress user ID if available.
 * Checks multiple sources: WordPress core data (Gutenberg) and global objects.
 * 
 * @returns {number|null} The user ID if available, null otherwise.
 */
function getUserId() {
    try {
        if (typeof wp !== 'undefined' && wp.data) {
            const currentUser = wp.data.select('core')?.getCurrentUser?.();
            if (currentUser && currentUser.id) {
                return currentUser.id;
            }
        }
        
        if (typeof window !== 'undefined' && window.wpApiSettings && window.wpApiSettings.currentUserId) {
            return window.wpApiSettings.currentUserId;
        }
        
    } catch (error) {
        console.debug('Could not retrieve user ID for storage key:', error);
    }
    
    return null;
}

/**
 * Gets the localStorage key to use for storing the preference.
 * If a user ID is available, creates a user-specific key.
 * 
 * @returns {string} The storage key to use.
 * 
 * @example
 * const key = getStorageKey();
 */
export function getStorageKey() {
    const userId = getUserId();
    
    if (userId) {
        return `${STORAGE_KEY_PREFIX}_user_${userId}`;
    }
    
    return STORAGE_KEY_PREFIX;
}

/**
 * Tests if localStorage is available and working.
 * Handles cases where localStorage exists but is disabled (privacy mode, quota exceeded).
 * 
 * @returns {boolean} True if localStorage is available and functional, false otherwise.
 * 
 * @example
 * if (isLocalStorageAvailable()) {
 * }
 */
export function isLocalStorageAvailable() {
    const testKey = '__daf_storage_test__';
    
    try {
        const storage = window.localStorage;
        
        if (!storage) {
            return false;
        }
        
        storage.setItem(testKey, 'test');
        const result = storage.getItem(testKey);
        storage.removeItem(testKey);
        
        return result === 'test';
    } catch (e) {
        return false;
    }
}

/**
 * Gets the user's preference for whether they dismissed the template modal.
 * 
 * @returns {boolean} True if the user dismissed the modal with "don't show again", false otherwise.
 * 
 * @example
 * const hasUserDismissed = getTemplateModalPreference();
 * if (!hasUserDismissed && isFirstAdd) {
 *     setIsModalOpen(true);
 * }
 */
export function getTemplateModalPreference() {
    const key = getStorageKey();
    
    if (isLocalStorageAvailable()) {
        try {
            const value = window.localStorage.getItem(key);
            return value === 'true';
        } catch (error) {
            console.warn('Error reading from localStorage:', error);
        }
    }
    
    const memoryValue = memoryStorage.get(key);
    return memoryValue === true;
}

/**
 * Saves the user's preference for whether they dismissed the template modal.
 * 
 * @param {boolean} dismissed - True if the user wants to dismiss the modal permanently, false to reset.
 * 
 * @example
 * const handleDismissForever = () => {
 *     setTemplateModalPreference(true);
 *     setIsModalOpen(false);
 * };
 */
export function setTemplateModalPreference(dismissed) {
    const key = getStorageKey();
    const value = dismissed ? 'true' : 'false';
    
    if (isLocalStorageAvailable()) {
        try {
            window.localStorage.setItem(key, value);
            memoryStorage.set(key, dismissed);
            return;
        } catch (error) {
            console.warn('Error writing to localStorage (quota exceeded?):', error);
        }
    }
    
    memoryStorage.set(key, dismissed);
}

/**
 * Clears the stored preference, allowing the modal to be shown again.
 * Useful for testing and support purposes.
 * 
 * @example
 * clearTemplateModalPreference();
 * 
 * window.dafClearTemplatePreference();
 */
export function clearTemplateModalPreference() {
    const key = getStorageKey();
    
    if (isLocalStorageAvailable()) {
        try {
            window.localStorage.removeItem(key);
        } catch (error) {
            console.warn('Error removing from localStorage:', error);
        }
    }
    
    memoryStorage.delete(key);
    
    console.log('Template modal preference cleared. Modal will show again on next module add.');
}

if (typeof window !== 'undefined') {
    window.dafClearTemplatePreference = clearTemplateModalPreference;
}
