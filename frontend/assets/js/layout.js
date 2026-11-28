'use strict';

(() => {
    const layoutScript = document.currentScript;
    const projectBase = new URL('../../../', layoutScript.src).pathname;
    const statusBanner = document.createElement('div');
    statusBanner.className = 'connectivity-banner';
    statusBanner.setAttribute('role', 'status');
    statusBanner.setAttribute('aria-live', 'polite');
    const connectionStatus = document.createElement('span');
    const pendingCount = document.createElement('span');
    pendingCount.dataset.pendingSync = '';
    pendingCount.textContent = 'Pending sync: 0';
    statusBanner.append(connectionStatus, pendingCount);
    document.body.appendChild(statusBanner);

    let serverReachable = null;
    function renderConnectivity() {
        const networkAvailable = navigator.onLine;
        statusBanner.classList.toggle(
            'is-offline',
            !networkAvailable || serverReachable === false
        );
        if (!networkAvailable) {
            connectionStatus.textContent = 'Network unavailable; other actions need a connection.';
        } else if (serverReachable === false) {
            connectionStatus.textContent = 'Hospital server unavailable; other actions need a connection.';
        } else if (serverReachable === true) {
            connectionStatus.textContent = 'Connected to the hospital server.';
        } else {
            connectionStatus.textContent = 'Network online; checking hospital server.';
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
        }
    });
    renderConnectivity();

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(`${projectBase}service-worker.js`, {
            scope: projectBase,
        }).catch(() => {
            window.dispatchEvent(new CustomEvent('carebridge:notice', {
                detail: { message: 'Offline support is unavailable in this browser context.' },
            }));
        });
    }

    const layout = document.querySelector('.dashboard-layout');
    const sidebar = layout?.querySelector('.sidebar');
    const title = layout?.querySelector('.topbar-title');
    if (!layout || !sidebar || !title) return;

    let toggle = title.querySelector('[data-layout-toggle]');
    if (!toggle) {
        toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'layout-sidebar-toggle';
        toggle.dataset.layoutToggle = '';
        toggle.textContent = '☰';
        title.prepend(toggle);
    }
    toggle.classList.add('layout-sidebar-toggle');
    if (!sidebar.id) sidebar.id = 'carebridge-sidebar';
    toggle.setAttribute('aria-controls', sidebar.id);

    const backdrop = document.createElement('button');
    backdrop.type = 'button';
    backdrop.className = 'layout-sidebar-backdrop';
    backdrop.setAttribute('aria-label', 'Close navigation');
    backdrop.hidden = true;
    layout.append(backdrop);

    const isMobile = () => window.matchMedia('(max-width: 720px)').matches;
    toggle.setAttribute('aria-expanded', String(!isMobile()));
    toggle.setAttribute('aria-label', isMobile() ? 'Open navigation' : 'Collapse navigation');

    function closeMobileNavigation() {
        layout.classList.remove('sidebar-open');
        document.body.classList.remove('layout-navigation-open');
        backdrop.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open navigation');
    }

    toggle.addEventListener('click', () => {
        if (isMobile()) {
            const open = !layout.classList.contains('sidebar-open');
            layout.classList.toggle('sidebar-open', open);
            document.body.classList.toggle('layout-navigation-open', open);
            backdrop.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
            return;
        }

        const collapsed = layout.classList.toggle('sidebar-collapsed');
        toggle.setAttribute('aria-expanded', String(!collapsed));
        toggle.setAttribute('aria-label', collapsed ? 'Expand navigation' : 'Collapse navigation');
    });

    backdrop.addEventListener('click', closeMobileNavigation);
    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) closeMobileNavigation();
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && layout.classList.contains('sidebar-open')) {
            closeMobileNavigation();
            toggle.focus();
        }
    });
    window.addEventListener('resize', () => {
        if (isMobile()) {
            closeMobileNavigation();
        } else {
            layout.classList.remove('sidebar-open');
            document.body.classList.remove('layout-navigation-open');
            backdrop.hidden = true;
            const expanded = !layout.classList.contains('sidebar-collapsed');
            toggle.setAttribute('aria-expanded', String(expanded));
            toggle.setAttribute('aria-label', expanded ? 'Collapse navigation' : 'Expand navigation');
        }
    });
})();
