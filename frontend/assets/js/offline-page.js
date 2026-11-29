'use strict';

(() => {
    const message = document.getElementById('connection-message');

    function retry() {
        message.textContent = 'Retrying the hospital server…';
        window.location.reload();
    }

    document.getElementById('retry-connection').addEventListener('click', retry);
    window.addEventListener('online', retry);
})();
