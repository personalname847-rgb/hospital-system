'use strict';

(() => {
    const databaseName = 'carebridge-offline';
    const databaseVersion = 1;
    const queueStoreName = 'queue';
    const lookupStoreName = 'lookups';
    const pendingStatuses = new Set(['pending', 'failed', 'replaying']);
    let databasePromise;
    let activeIdentity = null;
    let replayHandler = null;
    let replayInProgress = false;
    let logoutInProgress = false;
    let renderedItems = [];

    function openDatabase() {
        if (!('indexedDB' in window)) {
            return Promise.reject(new Error('Offline storage is not available in this browser.'));
        }
        if (databasePromise) return databasePromise;

        databasePromise = new Promise((resolve, reject) => {
            const request = indexedDB.open(databaseName, databaseVersion);
            request.onupgradeneeded = () => {
                const database = request.result;
                if (!database.objectStoreNames.contains(queueStoreName)) {
                    database.createObjectStore(queueStoreName, { keyPath: 'idempotencyKey' });
                }
                if (!database.objectStoreNames.contains(lookupStoreName)) {
                    database.createObjectStore(lookupStoreName, { keyPath: 'key' });
                }
            };
            request.onsuccess = () => {
                request.result.onversionchange = () => request.result.close();
                resolve(request.result);
            };
            request.onerror = () => reject(
                request.error || new Error('Could not open offline storage.')
            );
            request.onblocked = () => reject(new Error(
                'Offline storage is blocked by another open CareBridge tab. Close the other tab and retry.'
            ));
        });
        return databasePromise;
    }

    function transaction(storeNames, mode, action) {
        return openDatabase().then((database) => new Promise((resolve, reject) => {
            const tx = database.transaction(storeNames, mode);
            let result;
            try {
                result = action(tx);
            } catch (error) {
                tx.abort();
                reject(error);
                return;
            }
            tx.oncomplete = () => resolve(result);
            tx.onerror = () => reject(
                tx.error || new Error('Offline storage could not complete the request.')
            );
            tx.onabort = () => reject(
                tx.error || new Error('Offline storage request was cancelled.')
            );
        }));
    }

    function getAllItems() {
        return openDatabase().then((database) => new Promise((resolve, reject) => {
            const tx = database.transaction(queueStoreName, 'readonly');
            const request = tx.objectStore(queueStoreName).getAll();
            let items = [];
            request.onsuccess = () => { items = request.result || []; };
            tx.oncomplete = () => resolve(items);
            tx.onerror = () => reject(
                tx.error || new Error('Could not read the offline queue.')
            );
        }));
    }

    function getItem(key) {
        return openDatabase().then((database) => new Promise((resolve, reject) => {
            const tx = database.transaction(queueStoreName, 'readonly');
            const request = tx.objectStore(queueStoreName).get(key);
            request.onsuccess = () => resolve(request.result || null);
            request.onerror = () => reject(
                request.error || new Error('Could not read the offline queue item.')
            );
        }));
    }

    function saveItem(item) {
        return transaction(queueStoreName, 'readwrite', (tx) => {
            tx.objectStore(queueStoreName).put(item);
        });
    }

    function pendingItemCount(items) {
        return items.filter((item) => pendingStatuses.has(item.status)).length;
    }

    function dispatchQueueState(items) {
        renderedItems = items.slice().sort((left, right) =>
            left.createdAt.localeCompare(right.createdAt)
        );
        window.dispatchEvent(new CustomEvent('carebridge:queue-updated', {
            detail: { pending: pendingItemCount(renderedItems) },
        }));
        renderQueueItems();
    }

    function queueStatusText(item) {
        if (item.status === 'synced') return 'Synced successfully.';
        if (item.status === 'failed') return `Sync failed: ${item.lastError}`;
        if (item.status === 'replaying') return 'Syncing…';
        return 'Waiting for a connection.';
    }

    function itemLabel(item) {
        if (item.route === '/api/reception/patients') return 'Reception patient registration draft';
        const visitId = item.route.match(/^\/api\/nursing\/visits\/([0-9]+)\/assessment$/);
        return visitId
            ? `Nursing assessment draft for visit #${visitId[1]}`
            : 'Offline draft';
    }

    function makeButton(label, action, key) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.addEventListener('click', () => action(key));
        return button;
    }

    function renderQueueItems() {
        const list = document.querySelector('[data-offline-queue-items]');
        const summary = document.querySelector('[data-offline-queue-summary]');
        if (!list || !summary) return;

        const pending = pendingItemCount(renderedItems);
        summary.textContent = `Offline sync items (${pending} pending)`;
        list.replaceChildren();
        if (renderedItems.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'offline-queue-empty';
            empty.textContent = 'No offline drafts are stored on this device.';
            list.appendChild(empty);
            return;
        }

        renderedItems.forEach((item) => {
            const card = document.createElement('article');
            card.className = 'offline-queue-item';
            const title = document.createElement('strong');
            title.textContent = itemLabel(item);
            const status = document.createElement('p');
            status.textContent = queueStatusText(item);
            const date = document.createElement('p');
            date.textContent = new Date(item.createdAt).toLocaleString();
            card.append(title, status, date);

            const actions = document.createElement('div');
            actions.className = 'offline-queue-actions';
            if (item.status === 'failed') {
                actions.appendChild(makeButton('Retry', retryItem, item.idempotencyKey));
            }
            if (item.status !== 'replaying') {
                actions.appendChild(makeButton(
                    item.status === 'synced' ? 'Remove' : 'Discard',
                    discardItem,
                    item.idempotencyKey
                ));
            }
            card.appendChild(actions);
            list.appendChild(card);
        });
    }

    function createQueuePanel() {
        const panel = document.createElement('details');
        panel.className = 'offline-queue-panel';
        const summary = document.createElement('summary');
        summary.dataset.offlineQueueSummary = '';
        const list = document.createElement('div');
        list.className = 'offline-queue-items';
        list.dataset.offlineQueueItems = '';
        panel.append(summary, list);
        document.body.appendChild(panel);
    }

    async function refreshQueue() {
        const items = await getAllItems();
        dispatchQueueState(items);
        return items;
    }

    function isQueueableRoute(route, role) {
        if (route === '/api/reception/patients') {
            return ['receptionist', 'system_administrator'].includes(role);
        }
        if (/^\/api\/nursing\/visits\/[1-9][0-9]*\/assessment$/.test(route)) {
            return role === 'nurse';
        }
        return false;
    }

    async function enqueue(item) {
        if (logoutInProgress) {
            throw new Error('Sign out is clearing offline drafts; the new action was not saved.');
        }
        if (!activeIdentity || !Number.isInteger(activeIdentity.userId)
            || !isQueueableRoute(item.route, activeIdentity.role)) {
            throw new Error(
                'This action needs an active authorized staff session and a server connection; it was not saved offline.'
            );
        }
        if (!item.idempotencyKey
            || !/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(item.idempotencyKey)) {
            throw new Error('The offline request could not be assigned a valid retry key.');
        }

        const record = {
            idempotencyKey: item.idempotencyKey,
            route: item.route,
            method: 'POST',
            payload: item.payload,
            createdAt: new Date().toISOString(),
            ownerUserId: activeIdentity.userId,
            status: 'pending',
            lastError: '',
        };
        await saveItem(record);
        await refreshQueue();
        return record;
    }

    async function setCurrentUser(user) {
        activeIdentity = user && Number.isInteger(Number(user.user_id))
            ? { userId: Number(user.user_id), role: String(user.role && user.role.name || '') }
            : null;
        if (activeIdentity) {
            void checkAvailabilityAndReplay();
        }
    }

    async function storeLookup(key, data) {
        return transaction(lookupStoreName, 'readwrite', (tx) => {
            tx.objectStore(lookupStoreName).put({
                key,
                data,
                savedAt: new Date().toISOString(),
            });
        });
    }

    async function getLookup(key) {
        return openDatabase().then((database) => new Promise((resolve, reject) => {
            const tx = database.transaction(lookupStoreName, 'readonly');
            const request = tx.objectStore(lookupStoreName).get(key);
            request.onsuccess = () => resolve(request.result || null);
            request.onerror = () => reject(
                request.error || new Error('Could not read cached reference data.')
            );
        }));
    }

    async function clearAll() {
        await transaction(
            [queueStoreName, lookupStoreName],
            'readwrite',
            (tx) => {
                tx.objectStore(queueStoreName).clear();
                tx.objectStore(lookupStoreName).clear();
            }
        );
        activeIdentity = null;
        await refreshQueue();
    }

    async function retryItem(key) {
        const item = await getItem(key);
        if (!item || item.status !== 'failed') return;
        item.status = 'pending';
        item.lastError = '';
        await saveItem(item);
        await refreshQueue();
        await checkAvailabilityAndReplay();
    }

    async function discardItem(key) {
        const item = await getItem(key);
        if (!item) return;
        if (item.status !== 'synced'
            && !window.confirm('Discard this unsynced offline draft? This cannot be undone.')) {
            return;
        }
        await transaction(queueStoreName, 'readwrite', (tx) => {
            tx.objectStore(queueStoreName).delete(key);
        });
        await refreshQueue();
        window.dispatchEvent(new CustomEvent('carebridge:queue-item-discarded', {
            detail: { item },
        }));
    }

    async function pendingCount() {
        return pendingItemCount(await getAllItems());
    }

    async function replayAll() {
        if (replayInProgress || logoutInProgress
            || !navigator.onLine || !activeIdentity || !replayHandler) return;
        replayInProgress = true;
        try {
            const items = (await getAllItems()).sort((left, right) =>
                left.createdAt.localeCompare(right.createdAt)
            );
            for (const item of items) {
                if (item.status === 'failed') break;
                if (item.status !== 'pending') continue;
                if (item.ownerUserId !== activeIdentity.userId) {
                    item.status = 'failed';
                    item.lastError = 'Sign in as the same staff account that created this draft.';
                    await saveItem(item);
                    await refreshQueue();
                    break;
                }

                item.status = 'replaying';
                item.lastError = '';
                await saveItem(item);
                await refreshQueue();
                try {
                    const result = await replayHandler(item);
                    item.status = 'synced';
                    item.lastError = '';
                    await saveItem(item);
                    await refreshQueue();
                    window.dispatchEvent(new CustomEvent('carebridge:queue-item-synced', {
                        detail: { item, result },
                    }));
                } catch (error) {
                    const message = error instanceof Error
                        ? error.message
                        : 'The server did not confirm this item.';
                    if (message.startsWith('SESSION_EXPIRED')) {
                        item.status = 'pending';
                        item.lastError = 'Sign in again before this item can replay.';
                        await saveItem(item);
                        await refreshQueue();
                        break;
                    }
                    item.status = 'failed';
                    item.lastError = message;
                    await saveItem(item);
                    await refreshQueue();
                    window.dispatchEvent(new CustomEvent('carebridge:queue-item-failed', {
                        detail: { item },
                    }));
                    break;
                }
            }
        } finally {
            replayInProgress = false;
        }
    }

    async function checkAvailabilityAndReplay() {
        if (!navigator.onLine || !activeIdentity || !replayHandler || !window.CareBridgeApi) return;
        try {
            const items = await getAllItems();
            if (!items.some((item) => item.status === 'pending')) return;
            if (await window.CareBridgeApi.healthCheck()) await replayAll();
        } catch (error) {
            window.dispatchEvent(new CustomEvent('carebridge:notice', {
                detail: { message: error.message || 'Offline sync could not check the server.' },
            }));
        }
    }

    function setReplayHandler(handler) {
        replayHandler = handler;
        void checkAvailabilityAndReplay();
    }

    function guardLogoutClicks() {
        document.addEventListener('click', (event) => {
            const target = event.target instanceof Element
                ? event.target.closest('[data-sign-out], [data-admin-logout], #logout-button')
                : null;
            if (!target) return;
            if (target.dataset.offlineLogoutAuthorized === 'true') {
                delete target.dataset.offlineLogoutAuthorized;
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
            (async () => {
                const count = await pendingCount();
                if (count > 0 && !window.confirm(
                    `There are ${count} unsynced offline item(s). Signing out clears them from this device. Continue?`
                )) {
                    window.dispatchEvent(new CustomEvent('carebridge:notice', {
                        detail: { message: 'Sign out cancelled; offline drafts are still stored.' },
                    }));
                    return;
                }
                if (count > 0) {
                    if (replayInProgress) {
                        window.dispatchEvent(new CustomEvent('carebridge:notice', {
                            detail: { message: 'An offline item is syncing. Wait for its result before signing out.' },
                        }));
                        return;
                    }
                    logoutInProgress = true;
                    await clearAll();
                    logoutInProgress = false;
                }
                target.dataset.offlineLogoutAuthorized = 'true';
                target.click();
            })().catch((error) => {
                logoutInProgress = false;
                window.dispatchEvent(new CustomEvent('carebridge:notice', {
                    detail: {
                        message: error.message || 'Could not verify offline drafts; sign out was paused.',
                    },
                }));
            });
        }, true);
    }

    async function initializeQueue() {
        createQueuePanel();
        const items = await getAllItems();
        let changed = false;
        for (const item of items) {
            if (item.status === 'replaying') {
                item.status = 'pending';
                item.lastError = '';
                await saveItem(item);
                changed = true;
            }
        }
        dispatchQueueState(changed ? await getAllItems() : items);
        guardLogoutClicks();
    }

    window.HospitalOfflineQueue = {
        enqueue,
        setCurrentUser,
        setReplayHandler,
        storeLookup,
        getLookup,
        clearAll,
        pendingCount,
        replayAll,
    };

    window.addEventListener('online', () => { void checkAvailabilityAndReplay(); });
    window.setInterval(() => {
        if (navigator.onLine) void checkAvailabilityAndReplay();
    }, 10000);

    initializeQueue().catch((error) => {
        window.dispatchEvent(new CustomEvent('carebridge:notice', {
            detail: { message: error.message || 'Offline queue storage could not be opened.' },
        }));
    });
})();
