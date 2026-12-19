/* ==========================================================================
   server/public/js/admin-menu-images.js
   Trang kiểm duyệt nội bộ /admin/menu-images (0 inline JS)
   ========================================================================== */
(function () {
    'use strict';

    let activeConf = 'all';

    function stripVi(s) {
        return String(s || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/\p{M}/gu, '')
            .replace(/đ/g, 'd');
    }

    function applyFilters() {
        const groupVal = document.getElementById('amiGroupSelect')?.value || 'all';
        const q = stripVi((document.getElementById('amiSearchInput')?.value || '').trim());
        let visible = 0;

        document.querySelectorAll('.ami-card').forEach((card) => {
            const c = card.getAttribute('data-conf') || 'missing';
            const g = card.getAttribute('data-group') || '';
            const hay = stripVi(card.getAttribute('data-search') || '');

            const okConf = activeConf === 'all' || c === activeConf;
            const okGroup = groupVal === 'all' || g === groupVal;
            const okQ = !q || hay.includes(q);

            const show = okConf && okGroup && okQ;
            card.hidden = !show;
            if (show) visible++;
        });

        const emptyEl = document.getElementById('amiEmptyNotice');
        if (emptyEl) emptyEl.hidden = visible > 0;
    }

    document.querySelectorAll('[data-ami-conf]').forEach((btn) => {
        btn.addEventListener('click', () => {
            activeConf = btn.getAttribute('data-ami-conf') || 'all';
            document.querySelectorAll('[data-ami-conf]').forEach((b) => {
                const isAct = b === btn;
                b.classList.toggle('active', isAct);
                b.setAttribute('aria-pressed', isAct ? 'true' : 'false');
            });
            applyFilters();
        });
    });

    document.getElementById('amiGroupSelect')?.addEventListener('change', applyFilters);
    document.getElementById('amiSearchInput')?.addEventListener('input', applyFilters);

    document.querySelectorAll('input[data-ami-auto-upload]').forEach((inp) => {
        inp.addEventListener('change', () => {
            if (inp.files && inp.files.length > 0) {
                const lbl = inp.closest('.ami-upload-btn')?.querySelector('span');
                if (lbl) lbl.textContent = 'Đang cắt 800×800 WebP...';
                inp.closest('form')?.submit();
            }
        });
    });

    document.querySelectorAll('.ami-cycle-form').forEach((frm) => {
        frm.addEventListener('submit', () => {
            const btn = frm.querySelector('.ami-btn-cycle');
            if (btn instanceof HTMLButtonElement) {
                btn.disabled = true;
                btn.textContent = 'Đang tải ứng viên mới...';
            }
        });
    });

    document.querySelectorAll('form[data-ami-confirm-clear]').forEach((frm) => {
        frm.addEventListener('submit', (ev) => {
            const title = frm.getAttribute('data-ami-confirm-clear') || 'món này';
            if (!window.confirm('Gỡ ảnh của "' + title + '" và trả về khung chờ "Đang cập nhật ảnh"?')) {
                ev.preventDefault();
            }
        });
    });
})();
