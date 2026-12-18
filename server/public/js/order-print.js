(function () {
    'use strict';

    document.addEventListener('click', (e) => {
        const btn = e.target instanceof Element ? e.target.closest('[data-print-action]') : null;
        if (!btn) return;
        const action = btn.getAttribute('data-print-action');
        if (action === 'print') {
            window.print();
        } else if (action === 'close') {
            window.close();
        }
    });
})();
