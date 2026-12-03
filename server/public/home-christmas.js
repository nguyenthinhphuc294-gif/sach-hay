(() => {
    const root = document.querySelector('[data-sh-noel]');
    if (!root) return;

    // 1. Tạm dừng hiệu ứng tuyết rơi / nhấp nháy khi section Noel ra khỏi khung nhìn
    if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    root.classList.toggle('is-offscreen', !entry.isIntersecting);
                }
            },
            { threshold: 0.01 }
        );
        obs.observe(root);
    }

    // 2. Chuyển tab danh mục nổi bật bên trong khu vực Giáng Sinh
    const tabs = Array.from(root.querySelectorAll('[data-noel-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-noel-panel]'));
    const moreLink = root.querySelector('[data-noel-more]');

    for (const tab of tabs) {
        tab.addEventListener('click', () => {
            const targetKey = tab.getAttribute('data-noel-tab');
            const targetHref = tab.getAttribute('data-noel-href');
            for (const t of tabs) {
                const active = t === tab;
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            }
            for (const p of panels) {
                p.hidden = p.getAttribute('data-noel-panel') !== targetKey;
            }
            if (moreLink && targetHref) {
                moreLink.setAttribute('href', targetHref);
            }
        });
    }

    // 3. Bấm để sao chép nhanh mã ưu đãi Giáng Sinh thật của Sách Hay
    const voucherBtns = Array.from(root.querySelectorAll('[data-noel-copy]'));
    for (const btn of voucherBtns) {
        btn.addEventListener('click', async () => {
            const code = btn.getAttribute('data-noel-copy') || '';
            const note = btn.querySelector('small');
            const origText = note ? note.textContent : '';
            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(code);
                }
            } catch {}
            if (note) {
                note.textContent = 'Đã chép!';
                setTimeout(() => {
                    note.textContent = origText;
                }, 1800);
            }
        });
    }

    // 4. Hiệu ứng nghiêng 3D mượt khi rê chuột trên từng sản phẩm Noel (chỉ desktop)
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (!reduceMotion && finePointer) {
        const cards = Array.from(root.querySelectorAll('.sh-noel__card-link'));
        for (const card of cards) {
            card.addEventListener('pointermove', (e) => {
                if (window.innerWidth <= 768) return;
                const r = card.getBoundingClientRect();
                if (!r.width || !r.height) return;
                const rx = (((e.clientY - r.top) / r.height) - 0.5) * -9;
                const ry = (((e.clientX - r.left) / r.width) - 0.5) * 9;
                card.style.transform = `translateY(-6px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg)`;
            });
            card.addEventListener('pointerleave', () => {
                card.style.transform = '';
            });
        }
    }
})();
