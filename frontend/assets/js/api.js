'use strict';

(() => {
    const projectBase = new URL('../../../', document.currentScript.src).pathname;
    const apiEntry = new URL(`${projectBase}backend/index.php`, window.location.origin);
    const referenceRoutes = new Set(['/api/auth/roles', '/api/admin/roles']);
    const queuedPatientRoute = '/api/reception/patients';
    let currentCsrfToken = '';
    let currentUser = null;

    function makeUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        if (!window.crypto || typeof window.crypto.getRandomValues !== 'function') {
            throw new Error('This browser cannot create a safe offline retry key.');
        }
        const bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;
        const hex = [...bytes].map((value) => value.toString(16).padStart(2, '0')).join('');
        return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
    }

    function queueableRoute(route, method) {
        return method === 'POST'
            && (route === queuedPatientRoute
                || /^\/api\/nursing\/visits\/[1-9][0-9]*\/assessment$/.test(route));
    }

    function dispatchConnection(reachable) {
        window.dispatchEvent(new CustomEvent('carebridge:connection', {
            detail: { reachable },
        }));
    }

    function offlineResponse(idempotencyKey) {
        return {
            response: { ok: true, status: 202, offlineQueued: true },
            payload: {
                success: true,
                message: 'Saved on this device and waiting to sync.',
                data: { queued: true, idempotency_key: idempotencyKey },
            },
        };
    }

    async function queueRequest(route, body, idempotencyKey) {
        if (!window.HospitalOfflineQueue) {
            throw new Error('Offline draft storage is not ready; this action was not sent.');
        }
        let payload;
        try {
            payload = JSON.parse(body);
        } catch (error) {
            throw new Error('This action could not be saved offline because its request data is invalid.');
        }
        await window.HospitalOfflineQueue.enqueue({
            route,
            payload,
            idempotencyKey,
        });
        return offlineResponse(idempotencyKey);
    }

    async function cachedReference(route) {
        if (!referenceRoutes.has(route) || !window.HospitalOfflineQueue) return null;
        const item = await window.HospitalOfflineQueue.getLookup(route);
        if (!item || !item.data) return null;
        return {
            response: { ok: true, status: 200, cached: true },
            payload: {
                success: true,
                message: 'Showing previously saved role reference data; changes need a connection.',
                data: item.data,
            },
        };
    }

    function isSafeReferencePayload(route, method, payload) {
        return method === 'GET'
            && referenceRoutes.has(route)
            && payload
            && payload.success === true
            && payload.data
            && Array.isArray(payload.data.roles);
    }

    async function handleUnavailable(route, method, body, idempotencyKey, error, settings) {
        dispatchConnection(false);
        if (settings.probe) {
            return {
                response: { ok: false, status: 0 },
                payload: { success: false, message: 'The hospital server is unreachable.' },
            };
        }

        if (error && error.name === 'AbortError') {
            throw new Error(method === 'GET'
                ? 'The requested data could not be loaded. Check your connection and retry.'
                : 'The server could not confirm this action. Reload the page and check before retrying.');
        }

        const reference = await cachedReference(route);
        if (reference) return reference;

        if (queueableRoute(route, method)) {
            try {
                return await queueRequest(route, body, idempotencyKey);
            } catch (queueError) {
                throw new Error(queueError.message
                    || 'Could not store this offline draft; it was not submitted.');
            }
        }

        throw new Error(method === 'GET'
            ? 'The requested data could not be loaded. Check your connection and retry.'
            : 'The server could not confirm this action. Reload the page and check before retrying.');
    }

    function showSessionExpired() {
        if (document.body) {
            let notice = document.querySelector('[data-session-expired-notice]');
            if (!notice) {
                notice = document.createElement('div');
                notice.dataset.sessionExpiredNotice = '';
                notice.setAttribute('role', 'alert');
                notice.textContent = 'Your session expired. Please sign in again.';
                notice.style.position = 'fixed';
                notice.style.right = '16px';
                notice.style.bottom = '16px';
                notice.style.zIndex = '9999';
                notice.style.padding = '12px 16px';
                notice.style.background = '#fff';
                notice.style.border = '1px solid #d14a4a';
                notice.style.color = '#8b1d1d';
                document.body.appendChild(notice);
            }
        }
        window.setTimeout(() => {
            window.location.replace(`${projectBase}auth/login.php?message=session-expired`);
        }, 1500);
    }

    async function performRequest(route, options = {}, csrfToken = '', settings = {}) {
        const method = String(options.method || 'GET').toUpperCase();
        const headers = new Headers(options.headers || {});
        const url = new URL(apiEntry.href);
        url.searchParams.set('route', route);
        if (options.query) {
            Object.entries(options.query).forEach(([key, value]) => {
                if (value !== '') url.searchParams.set(key, value);
            });
        }
        if (options.body && !headers.has('Content-Type')) {
            headers.set('Content-Type', 'application/json');
        }
        const token = csrfToken || currentCsrfToken;
        if (token && method !== 'GET') headers.set('X-CSRF-Token', token);

        const canQueue = queueableRoute(route, method);
        let idempotencyKey = settings.idempotencyKey || '';
        if (canQueue && !idempotencyKey) {
            idempotencyKey = makeUuid();
        }
        if (idempotencyKey) headers.set('Idempotency-Key', idempotencyKey);

        const { query, ...fetchOptions } = options;
        let response;
        try {
            response = await fetch(url.href, {
                ...fetchOptions,
                method,
                headers,
                credentials: 'same-origin',
                cache: 'no-store',
            });
        } catch (error) {
            if (settings.replay) {
                throw new Error(
                    'The hospital server is still unreachable. This item remains in the offline queue.'
                );
            }
            return handleUnavailable(
                route,
                method,
                options.body,
                idempotencyKey,
                error,
                settings
            );
        }

        if (response.status >= 500) dispatchConnection(false);
        else dispatchConnection(true);

        let payload;
        try {
            payload = await response.json();
        } catch (error) {
            if (response.status >= 500 && !settings.replay) {
                throw new Error(method === 'GET'
                    ? 'The specialist referral list could not be loaded (server error).'
                    : 'The server could not confirm this action. Reload the page and check before retrying.');
            }
            if (settings.probe) {
                return { response, payload: { success: false, message: 'Server unavailable.' } };
            }
            if (response.status >= 500) {
                return {
                    response,
                    payload: {
                        success: false,
                        message: method === 'GET'
                            ? 'The requested list could not be loaded (server error).'
                            : 'The server could not confirm this action. Reload the page and check before retrying.',
                        errors: {},
                    },
                };
            }
            throw new Error('The server returned an unreadable response.');
        }

        if (response.status >= 500 && !settings.replay) {
            return {
                response,
                payload: {
                    success: false,
                    message: method === 'GET'
                    ? 'The requested list could not be loaded (server error).'
                    : 'The server could not confirm this action. Reload the page and check before retrying.',
                    errors: {},
                },
            };
        }
        if (response.status >= 500 && !settings.probe) {
            const reference = await cachedReference(route);
            if (reference) return reference;
            return {
                response,
                payload: {
                    success: false,
                    message: method === 'GET'
                        ? 'The requested list could not be loaded (server error).'
                        : 'The server could not confirm this action. Reload the page and check before retrying.',
                    errors: {},
                },
            };
        }

        if (response.status === 401
            && route !== '/api/auth/login'
            && route !== '/api/auth/csrf'
            && route !== '/api/auth/logout') {
            currentCsrfToken = '';
            currentUser = null;
            if (window.HospitalOfflineQueue) {
                await window.HospitalOfflineQueue.setCurrentUser(null);
            }
            showSessionExpired();
        }

        if (isSafeReferencePayload(route, method, payload)
            && window.HospitalOfflineQueue) {
            await window.HospitalOfflineQueue.storeLookup(route, payload.data);
        }

        if (route === '/api/auth/me' && response.ok && payload.success) {
            currentCsrfToken = payload.data.csrf_token || '';
            currentUser = payload.data.user || null;
            if (window.HospitalOfflineQueue) {
                await window.HospitalOfflineQueue.setCurrentUser(currentUser);
            }
        } else if (route === '/api/auth/login' && response.ok && payload.success) {
            currentCsrfToken = payload.data.csrf_token || '';
            currentUser = payload.data.user || null;
            if (window.HospitalOfflineQueue) {
                await window.HospitalOfflineQueue.setCurrentUser(currentUser);
            }
        } else if (route === '/api/auth/me' && response.status === 401) {
            currentCsrfToken = '';
            currentUser = null;
            if (window.HospitalOfflineQueue) {
                await window.HospitalOfflineQueue.setCurrentUser(null);
            }
        }

        if (route === '/api/auth/logout' && response.ok && payload.success
            && window.HospitalOfflineQueue) {
            await window.HospitalOfflineQueue.clearAll();
            currentCsrfToken = '';
            currentUser = null;
        }

        return { response, payload };
    }

    let requestSequence = 0;
    async function request(route, options = {}, csrfToken = '', settings = {}) {
        const requestId = ++requestSequence;
        const detail = {
            requestId,
            route,
            method: String(options.method || 'GET').toUpperCase(),
        };
        window.dispatchEvent(new CustomEvent('carebridge:request-start', { detail }));
        try {
            const result = await performRequest(route, options, csrfToken, settings);
            window.dispatchEvent(new CustomEvent('carebridge:request-result', {
                detail: {
                    ...detail,
                    status: result.response.status,
                    success: Boolean(result.payload && result.payload.success),
                    errors: result.payload && result.payload.errors,
                },
            }));
            return result;
        } finally {
            window.dispatchEvent(new CustomEvent('carebridge:request-complete', { detail }));
        }
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    async function healthCheck() {
        try {
            const result = await request(
                '/api/health',
                {},
                '',
                { probe: true }
            );
            return result.response.ok && result.payload.success;
        } catch (error) {
            dispatchConnection(false);
            return false;
        }
    }

    async function replay(item) {
        if (!currentUser || Number(currentUser.user_id) !== item.ownerUserId) {
            throw new Error('Sign in as the same staff account that created this draft.');
        }
        const result = await request(item.route, {
            method: 'POST',
            body: JSON.stringify(item.payload),
        }, currentCsrfToken, {
            idempotencyKey: item.idempotencyKey,
            replay: true,
        });
        if (result.response.status === 401) {
            throw new Error('SESSION_EXPIRED: sign in again before replay resumes.');
        }
        if (!result.response.ok || !result.payload.success) {
            const message = result.payload && typeof result.payload.message === 'string'
                ? result.payload.message
                : 'The server rejected this item.';
            throw new Error(message);
        }
        return result.payload;
    }

    if (window.HospitalOfflineQueue) {
        window.HospitalOfflineQueue.setReplayHandler(replay);
    }

    window.CareBridgeApi = { request, healthCheck, escapeHtml };
})();
