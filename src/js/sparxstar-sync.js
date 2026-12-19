/**
 * @file sparxstar-sync.js
 * @version 2.2.0
 * @description Resilient server communication.
 * FIXES:
 * 1. Authenticated requests (credentials: 'same-origin') for Admin View.
 * 2. Payload structure aligned with PHP Controller v2.1 (nested client_side_data).
 */
(function (window) {
    'use strict';

    window.SPARXSTAR = window.SPARXSTAR || {};

    const localized = window.sparxstarUserEnvData || {};
    const context = window.SirusContext;
    const nonce = localized.nonce || context?.nonce || '';
    const restUrls = localized.rest_urls || {};
    const debug = !!localized.debug;
    const deviceStorageKey = 'sparxstar_device_credentials';
    let deviceCredentials = null;

    const log = (msg, data) => {
        if (debug && window.console && console.debug) {
            console.debug('[SPARXSTAR Sync]', msg, data || '');
        }
    };

    function send(endpointUrl, payload) {
        if (!endpointUrl) return log('Missing endpoint URL.');
        if (!nonce) {
            console.error('[SPARXSTAR Sync] Missing nonce.');
            return Promise.resolve(null);
        }

        const json = JSON.stringify(payload || {});

        return fetch(endpointUrl, {
            method: 'POST',
            // -------------------------------------------------------
            // 1. AUTHENTICATION FIX (Admin View)
            // -------------------------------------------------------
            credentials: 'same-origin',

            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': nonce,
            },
            body: json,
            keepalive: true,
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .catch((err) => {
                console.error('[SPARXSTAR Sync] Request failed:', err.message);
                return null;
            });
    }

    /**
     * Formats the payload to match the PHP Controller v2.1 structure.
     * PHP expects: $payload['client_side_data']['identifiers']...
     */
    function wrapForController(fingerprint, deviceHash, sessionId, customData) {
        return {
            client_side_data: {
                identifiers: {
                    fingerprint: fingerprint || '',
                    session_id: sessionId || '',
                    // Note: Device Hash is recalculated by PHP v2.1 using Client Hints,
                    // but we send it here for completeness/legacy support.
                    device_hash: deviceHash || '',
                },
                // Merge the specific technical/identity data into the main object
                ...customData,
            },
        };
    }

    function sendTechnicalSnapshot(fingerprint, deviceHash, sessionId, technicalData) {
        if (!restUrls.technical) {
            return log('Technical endpoint missing.');
        }

        // -------------------------------------------------------
        // 2. STRUCTURE FIX (PHP Compatibility)
        // Wrap data in 'client_side_data' so PHP finds it.
        // -------------------------------------------------------
        const payload = wrapForController(fingerprint, deviceHash, sessionId, {
            technical: technicalData || {},
        });

        send(restUrls.technical, payload);
    }

    function sendIdentifyingSnapshot(fingerprint, deviceHash, sessionId, identifiersData) {
        // The consent-gated integrator also serves legacy UEC installations.
        if (context?.rest_url && fingerprint) {
            const endpoint = context.rest_url.replace(/\/$/, '') + '/sparxstar/v1/device';
            try {
                deviceCredentials =
                    JSON.parse(window.localStorage.getItem(deviceStorageKey)) || deviceCredentials;
            } catch {
                // Storage may be unavailable.
            }
            return send(endpoint, {
                visitor_id: fingerprint,
                environment_data: identifiersData?.technical?.raw || {},
                device_id: deviceCredentials?.device_id || '',
                device_secret: deviceCredentials?.device_secret || '',
            }).then((result) => {
                if (!result?.device_id || !result.context_token) return;
                if (result.device_secret) {
                    deviceCredentials = {
                        device_id: result.device_id,
                        device_secret: result.device_secret,
                    };
                    try {
                        window.localStorage.setItem(
                            deviceStorageKey,
                            JSON.stringify(deviceCredentials)
                        );
                    } catch {
                        // Keep the credentials in memory when storage is unavailable.
                    }
                }
                context.device_id = result.device_id;
                context.context_token = result.context_token;
                if (window.SIRUS) window.SIRUS.deviceId = result.device_id;
            });
        }
        if (!restUrls.identifiers) {
            return log('Identifiers endpoint missing.');
        }

        const payload = wrapForController(fingerprint, deviceHash, sessionId, {
            identifiers_extra: identifiersData || {},
        });

        send(restUrls.identifiers, payload);
    }

    window.SPARXSTAR.Sync = {
        sendTechnicalSnapshot,
        sendIdentifyingSnapshot,
    };
})(window);
