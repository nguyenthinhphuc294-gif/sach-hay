(() => {
    'use strict';
    const dialog = document.getElementById('collectionViewer');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const banner = document.querySelector('.collection-hero');
    const open = banner.querySelector('[data-browse]');
    const inside = sel => dialog.querySelector(sel);
    const isFigures = dialog.dataset.kind === 'figures';
    const groups = Array.from(banner.querySelectorAll('[data-group]'));
    const entries = isFigures ? Array.from(dialog.querySelectorAll('[data-character]')) :
        Array.from(document.querySelectorAll('#catalogBookGrid [data-quick-view]'), btn => JSON.parse(btn.dataset.quickView))
            .filter(item => item.stock > 0 && !['Văn Phòng Phẩm', 'Mô Hình - Đồ Chơi'].includes(item.category))
            .sort((a, b) => Number(b.cover.startsWith('/')) - Number(a.cover.startsWith('/')));
    if (!entries.length) return;
    let index = 0;

    function figure(idx) {
        const panel = inside('.viewer-info');
        if (panel.contains(document.activeElement)) inside('.viewer-bar button').focus();
        panel.replaceChildren(entries[idx].content.cloneNode(true));
        const title = panel.querySelector('h2');
        title.id = 'collectionTitle';
        const portrait = inside('.figure-portrait');
        const scene = groups[Math.floor(idx / 3)].dataset.group;
        portrait.setAttribute('aria-label', 'Tượng minh họa ' + title.textContent);
        portrait.style.backgroundImage = 'url("/collections/' + scene + '-1344.webp")';
        portrait.style.backgroundPositionX = ['0%', '49%', '100%'][idx % 3];
        portrait.classList.toggle('first-portrait', idx === 0);
        portrait.closest('.viewer-stage').dataset.scene = scene;
    }

    function angle(n) {
        const slider = inside('input[type="range"]');
        slider.value = Math.min(180, Math.max(-180, n));
        slider.setAttribute('aria-valuetext', slider.value + ' độ');
        inside('.volume').style.setProperty('--angle', slider.value + 'deg');
    }

    function volume(item) {
        const colors = ['#134647', '#852630', '#1f3561', '#754420', '#432958'];
        inside('.volume').style.setProperty('--cloth', colors[index % colors.length]);
        const title = inside('.volume-front span');
        title.textContent = item.title;
        title.style.fontSize = item.title.length > 42 ? '0.78em' : item.title.length > 23 ? '.94em' : '1.25em';
        inside('.volume-front i').textContent = item.author;
        inside('.volume-spine').textContent = item.title;
        inside('.volume-back span').textContent = item.author + ' · ' + item.publisher;
        inside('[data-category]').textContent = item.category;
        inside('#collectionTitle').textContent = item.title;
        inside('[data-author]').textContent = item.author;
        inside('[data-description]').textContent = item.description.length > 185
            ? item.description.slice(0, 185).replace(/\s+\S*$/, '') + '…' : item.description;
        inside('[data-price]').textContent = item.priceFormatted;
        inside('[data-product]').href = '/books/' + encodeURIComponent(item.id);
        angle(29);
    }

    function show(next) {
        index = (next + entries.length) % entries.length;
        if (isFigures) figure(index);
        else volume(entries[index]);
        inside('[data-counter]').textContent = (index + 1) + ' / ' + entries.length;
        if (!dialog.open) dialog.showModal();
        dialog.scrollTop = 0;
    }

    if (isFigures) {
        const swap = banner.querySelector('[data-switch]');
        swap.hidden = false;
        swap.addEventListener('click', () => {
            const next = groups.find(group => group.hidden);
            const image = next.querySelector('img');
            if (image.dataset.src) {
                image.srcset = image.dataset.srcset;
                image.src = image.dataset.src;
                delete image.dataset.src;
            }
            groups.forEach(group => { group.hidden = group !== next; });
            banner.dataset.scene = next.dataset.group;
            banner.querySelector('[data-names]').textContent = Array.from(next.querySelectorAll('button'),
                btn => btn.getAttribute('aria-label').slice(4)).join(' · ');
        });
        banner.querySelectorAll('[data-figure]').forEach(btn => {
            btn.hidden = false;
            btn.addEventListener('click', () => show(Number(btn.dataset.figure)));
        });
    } else {
        const slider = inside('input[type="range"]');
        slider.addEventListener('input', () => angle(Number(slider.value)));
        const book = inside('.volume');
        let firstX, startAngle;
        book.addEventListener('pointerdown', event => {
            if (event.button !== 0) return;
            firstX = event.clientX;
            startAngle = Number(slider.value);
            book.setPointerCapture(event.pointerId);
        });
        book.addEventListener('pointermove', event => {
            if (book.hasPointerCapture(event.pointerId)) angle(Math.round(startAngle + (event.clientX - firstX) * 1.5));
        });
    }

    open.hidden = false;
    open.addEventListener('click', () => show(isFigures ? (banner.dataset.scene === 'friends' ? 3 : 0) : index));
    inside('.viewer-nav').hidden = entries.length < 2;
    inside('[data-prev]').addEventListener('click', () => show(index - 1));
    inside('[data-next]').addEventListener('click', () => show(index + 1));
    dialog.addEventListener('keydown', event => {
        if (event.target.matches('input') || event.altKey || event.ctrlKey || event.metaKey) return;
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            show(index + (event.key === 'ArrowLeft' ? -1 : 1));
        }
    });
    dialog.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
    });
})();
