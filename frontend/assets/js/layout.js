'use strict';

(() => {
    const layoutScript = document.currentScript;
    const projectBase = new URL('../../../', layoutScript.src).pathname;
    const topbarActions = document.querySelector('.topbar-actions');
    const statusBanner = document.createElement('div');
    statusBanner.className = 'connectivity-banner';
    statusBanner.setAttribute('role', 'status');
    statusBanner.setAttribute('aria-live', 'polite');
    const connectionStatus = document.createElement('span');
    connectionStatus.dataset.connectionStatus = '';
    const pendingCount = document.createElement('span');
    pendingCount.dataset.pendingSync = '';
    pendingCount.textContent = 'Pending sync: 0';
    const reloadButton = document.createElement('button');
    reloadButton.type = 'button';
    reloadButton.textContent = 'Reload page';
    reloadButton.className = 'connectivity-reload';
    reloadButton.hidden = true;
    reloadButton.addEventListener('click', () => window.location.reload());
    statusBanner.append(connectionStatus, pendingCount, reloadButton);
    if (topbarActions) {
        statusBanner.classList.add('topbar-connectivity');
        topbarActions.prepend(statusBanner);
    } else {
        document.body.appendChild(statusBanner);
    }

    const toastRegion = document.createElement('div');
    toastRegion.className = 'toast-region';
    toastRegion.setAttribute('aria-live', 'polite');
    toastRegion.setAttribute('aria-relevant', 'additions');
    document.body.appendChild(toastRegion);

    function showToast(message, type = 'info') {
        if (typeof message !== 'string' || message.trim() === '') return;
        const toast = document.createElement('div');
        toast.className = `carebridge-toast is-${type}`;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.textContent = message;
        toastRegion.appendChild(toast);
        window.setTimeout(() => toast.remove(), type === 'error' ? 10000 : 6000);
    }

    window.CareBridgeToast = { show: showToast };

    function replaceLoadingPlaceholder(element) {
        const label = element.textContent.trim();
        if (!/^loading\b/i.test(label) || element.tagName === 'OPTION') return;
        element.replaceChildren();
        const skeleton = document.createElement('span');
        skeleton.className = 'loading-skeleton';
        skeleton.setAttribute('aria-hidden', 'true');
        element.appendChild(skeleton);
        element.setAttribute('role', 'status');
        element.setAttribute('aria-label', label);
    }

    function showLoading(target, label, columns = 1) {
        if (!target) return;
        target.replaceChildren();
        if (target.tagName === 'TBODY') {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.className = 'table-message';
            cell.colSpan = Math.max(1, Number(columns) || 1);
            cell.setAttribute('role', 'status');
            cell.setAttribute('aria-label', label);
            const skeleton = document.createElement('span');
            skeleton.className = 'loading-skeleton';
            skeleton.setAttribute('aria-hidden', 'true');
            cell.appendChild(skeleton);
            row.appendChild(cell);
            target.appendChild(row);
            return;
        }

        const stack = document.createElement('span');
        stack.className = 'loading-skeleton-stack';
        stack.setAttribute('role', 'status');
        stack.setAttribute('aria-label', label);
        for (let index = 0; index < 3; index += 1) {
            const skeleton = document.createElement('span');
            skeleton.className = 'loading-skeleton';
            skeleton.setAttribute('aria-hidden', 'true');
            stack.appendChild(skeleton);
        }
        target.appendChild(stack);
    }

    window.CareBridgeUI = { showLoading };
    const enhancementScript = document.createElement('script');
    enhancementScript.src = `${projectBase}frontend/assets/js/ui-enhancements.js`;
    enhancementScript.async = true;
    document.head.appendChild(enhancementScript);

    document.querySelectorAll('td, p, span, strong, div').forEach((element) => {
        if (element.children.length === 0) replaceLoadingPlaceholder(element);
    });

    let serverReachable = null;
    function renderConnectivity() {
        const networkAvailable = navigator.onLine;
        statusBanner.classList.toggle(
            'is-offline',
            !networkAvailable || serverReachable === false
        );
        reloadButton.hidden = networkAvailable && serverReachable !== false;
        if (!networkAvailable) {
            connectionStatus.textContent = 'Network unavailable';
        } else if (serverReachable === false) {
            connectionStatus.textContent = 'Hospital server unavailable';
        } else if (serverReachable === true) {
            connectionStatus.textContent = 'Connected';
        } else {
            connectionStatus.textContent = 'Checking server';
        }
    }

    window.addEventListener('online', renderConnectivity);
    window.addEventListener('offline', renderConnectivity);
    window.addEventListener('carebridge:connection', (event) => {
        serverReachable = Boolean(event.detail && event.detail.reachable);
        renderConnectivity();
    });
    window.addEventListener('carebridge:queue-updated', (event) => {
        const count = Number(event.detail && event.detail.pending);
        pendingCount.textContent = `Pending sync: ${Number.isFinite(count) ? count : 0}`;
    });
    window.addEventListener('carebridge:notice', (event) => {
        if (event.detail && event.detail.message) {
            connectionStatus.textContent = event.detail.message;
            showToast(event.detail.message, event.detail.type || 'warning');
        }
    });
    window.addEventListener('carebridge:queue-item-synced', () => {
        showToast('Offline draft synced successfully.', 'success');
    });
    window.addEventListener('carebridge:queue-item-failed', () => {
        showToast('An offline draft could not sync. Review the offline queue for details.', 'error');
    });
    window.addEventListener('carebridge:queue-item-discarded', () => {
        showToast('Offline draft discarded.', 'warning');
    });
    window.addEventListener('carebridge:toast', (event) => {
        if (event.detail) showToast(event.detail.message, event.detail.type || 'info');
    });
    renderConnectivity();

    function syncSelectionLayouts() {
        document.querySelectorAll('.therapy-layout, .pharmacy-layout, .specialist-layout')
            .forEach((layout) => {
                const detail = layout.querySelector(
                    '[data-record-panel], [data-visit-panel], [data-outcome-panel]'
                );
                layout.dataset.hasSelection = detail && !detail.hidden ? 'true' : 'false';
            });
    }

    syncSelectionLayouts();
    const selectionObserver = new MutationObserver(syncSelectionLayouts);
    selectionObserver.observe(document.body, {
        subtree: true,
        attributes: true,
        attributeFilter: ['hidden'],
    });

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(`${projectBase}service-worker.js`, {
            scope: projectBase,
        }).catch(() => {
            window.dispatchEvent(new CustomEvent('carebridge:notice', {
                detail: {
                    message: 'Offline support is unavailable in this browser context.',
                    type: 'warning',
                },
            }));
        });
    }
})();
