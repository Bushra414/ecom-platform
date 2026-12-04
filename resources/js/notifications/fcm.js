/**
 * Web Push (FCM) registration helper for merchant and customer web portals.
 *
 * Reads the VAPID key from Vite (`VITE_FIREBASE_VAPID_KEY`) or an explicit option
 * and registers the obtained FCM token with `POST /api/v1/devices`.
 */
export const FIREBASE_VAPID_KEY = import.meta.env.VITE_FIREBASE_VAPID_KEY || '';

/**
 * Register a device FCM token with the Laravel backend.
 *
 * @param {string} token
 * @param {{ platform?: 'web'|'android'|'ios', deviceName?: string, locale?: 'ar'|'en', authToken?: string }} [options]
 * @returns {Promise<Response>}
 */
export async function registerFcmDeviceToken(token, options = {}) {
    const headers = {
        'Content-Type': 'application/json',
        Accept: 'application/json',
    };

    if (options.authToken) {
        headers.Authorization = `Bearer ${options.authToken}`;
    }

    return fetch('/api/v1/devices', {
        method: 'POST',
        credentials: 'same-origin',
        headers,
        body: JSON.stringify({
            token,
            platform: options.platform || 'web',
            device_name: options.deviceName || navigator.userAgent.slice(0, 120),
            locale: options.locale || document.documentElement.lang || 'ar',
        }),
    });
}
