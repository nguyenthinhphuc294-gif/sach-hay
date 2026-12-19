(() => {
    'use strict';

    const get = id => document.getElementById('inventory' + id);
    const pageSize = 20;
    const stateKey = 'sachhay.admin.inventory';
    const states = document.querySelectorAll('.inventory-states button');
    const pages = document.querySelector('.inventory-pages');
    const query = get('Query'), category = get('Category'), stock = get('Stock'), sort = get('Sort');
    const rows = get('Rows'), selectAll = get('All'), dialog = get('Dialog');
    const dataNode = get('Data');
    if (!dataNode || !rows || !dialog) return;

    const books = JSON.parse(dataNode.textContent);
    const money = n => Number(n).toLocaleString('vi-VN') + ' ₫';
    const normalize = text => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd');
    const stockLevel = n => n <= 0 ? 'danger' : n <= 10 ? 'warn' : 'good';
    const matchesStock = n => stock.value === 'urgent' ? stockLevel(n) !== 'good' : !stock.value || stockLevel(n) === stock.value;
    const index = books.map(b => normalize([b.title, b.author, b.publisher, b.isbn].join(' ')));
    const selected = new Set();
    let state = 'active';
    let page = 1;
    let visible = [];

    function remember() {
        try {
            sessionStorage.setItem(stateKey, JSON.stringify({
                state, page, query: query.value, category: category.value, stock: stock.value, sort: sort.value
            }));
        } catch {}
    }

    function restoreFilters() {
        try {
            const saved = JSON.parse(sessionStorage.getItem(stateKey));
            sessionStorage.removeItem(stateKey);
            if (!saved || location.hash !== '#books') return;
            if (['active', 'hidden', 'all'].includes(saved.state)) state = saved.state;
            if (Number.isInteger(saved.page) && saved.page > 0) page = saved.page;
            query.value = saved.query;
            category.value = saved.category;
            if (!category.value) category.value = '';
            stock.value = saved.stock;
            sort.value = saved.sort;
        } catch {}
    }

    function matches() {
        const q = normalize(query.value.trim());
        const list = books.filter((book, i) =>
            (state === 'all' || book.active === (state === 'active')) &&
            (!category.value || book.categoryName === category.value) &&
            matchesStock(book.stock) &&
            (!q || index[i].includes(q))
        );
        if (sort.value === 'title') {
            list.sort((a, b) => a.title.localeCompare(b.title, 'vi'));
        } else if (sort.value) {
            const key = sort.value.replace('-', '');
            const direction = sort.value.startsWith('-') ? -1 : 1;
            list.sort((a, b) => direction * (a[key] - b[key]));
        }
        return list;
    }

    function updateSelection() {
        const count = selected.size;
        const active = [...selected].filter(b => b.active).length;
        selectAll.checked = count > 0 && count === visible.length;
        selectAll.indeterminate = count > 0 && count < visible.length;
        selectAll.disabled = !visible.length;
        get('Bulk').hidden = !count;
        get('Selected').textContent = 'Đã chọn ' + count;
        get('Hide').hidden = !active;
        get('Hide').textContent = 'Ẩn (' + active + ')';
        get('Restore').hidden = count === active;
        get('Restore').textContent = 'Khôi phục (' + (count - active) + ')';
        const bulkDel = get('Delete');
        if (bulkDel) {
            bulkDel.hidden = !count;
            bulkDel.textContent = 'Xóa (' + count + ')';
        }
    }

    function selectPage(checked) {
        selected.clear();
        if (checked) visible.forEach(book => selected.add(book));
        rows.querySelectorAll('input').forEach(box => { box.checked = checked; });
        updateSelection();
    }

    function makeRow(book) {
        const row = get('Row').content.firstElementChild.cloneNode(true);
        const find = selector => row.querySelector(selector);
        const box = find('input');
        box.setAttribute('aria-label', 'Chọn ' + book.title);
        box.addEventListener('change', () => {
            if (box.checked) selected.add(book);
            else selected.delete(book);
            updateSelection();
        });
        row.classList.toggle('is-hidden', !book.active);
        find('.inventory-hidden').hidden = book.active;
        const image = find('img');
        image.addEventListener('error', () => window.handleAdminCoverError(image), { once: true });
        const src = book.coverImage;
        image.src = src && (book.active || !src.startsWith('/api/')) ? src : '/cover-placeholder.svg';

        const title = find('strong');
        if (book.active) {
            const link = document.createElement('a');
            link.href = '/books/' + encodeURIComponent(book.id);
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = book.title;
            title.append(link);
        } else {
            title.textContent = book.title;
        }
        find('.inventory-info').textContent = [book.categoryName, book.author].filter(Boolean).join(' · ');
        find('.inventory-isbn').textContent = [book.publisher, book.isbn && 'ISBN ' + book.isbn].filter(Boolean).join(' · ');
        find('b').textContent = money(book.price);
        if (book.originalPrice > book.price) {
            find('del').hidden = false;
            find('del').textContent = money(book.originalPrice);
        }
        const tag = find('.stock-tag');
        tag.classList.add(stockLevel(book.stock));
        tag.textContent = book.stock > 0 ? 'Còn ' + book.stock : 'Hết hàng';
        const edit = find('.btn-mini-edit'), remove = find('.btn-mini-delete'), hardDel = find('.btn-mini-hard-delete');
        edit.textContent = book.active ? 'Sửa' : 'Khôi phục';
        remove.textContent = book.active ? 'Ẩn' : 'Xóa vĩnh viễn';
        edit.addEventListener('click', () => book.active ? window.editBookModalDialog(book) : ask('restore', [book]));
        remove.addEventListener('click', () => ask(book.active ? 'remove' : 'purge', [book]));
        if (hardDel) {
            hardDel.hidden = !book.active;
            if (book.active) {
                hardDel.textContent = 'Xóa';
                hardDel.title = 'Xóa vĩnh viễn sản phẩm khỏi kho';
                hardDel.addEventListener('click', () => ask('delete_product', [book]));
            }
        }
        return row;
    }

    function render() {
        states.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.state === state)));
        const list = matches();
        const total = list.length;
        const last = Math.max(1, Math.ceil(total / pageSize));
        page = Math.min(last, Math.max(1, page));
        const start = (page - 1) * pageSize;
        visible = list.slice(start, start + pageSize);
        rows.replaceChildren(...visible.map(makeRow));
        selected.clear();
        updateSelection();
        const range = total > pageSize ? (start + 1) + '–' + (start + visible.length) + ' / ' : '';
        get('Count').textContent = range + total + ' sản phẩm';
        get('Empty').hidden = total > 0;
        if (!total) {
            let message = 'Không có sản phẩm phù hợp';
            if (!books.length) message = 'Kho còn trống. Chọn “Thêm sách mới” để bắt đầu.';
            else if (!query.value.trim() && !category.value && !stock.value) {
                message = state === 'hidden' ? 'Chưa có sản phẩm nào bị ẩn' : 'Chưa có sản phẩm đang bán';
            }
            get('EmptyTitle').textContent = message;
            get('Reset').hidden = !books.length;
        }
        rows.closest('table').hidden = !total;
        pages.hidden = last < 2;
        get('Page').textContent = 'Trang ' + page + ' / ' + last;
        get('Prev').disabled = page === 1;
        get('Next').disabled = page === last;
    }

    const labels = { remove: 'Ẩn', restore: 'Khôi phục', purge: 'Xóa vĩnh viễn', delete_product: 'Xóa vĩnh viễn' };
    const notes = {
        remove: 'Sản phẩm sẽ biến mất khỏi cửa hàng. Bạn có thể khôi phục trong mục Đã ẩn.',
        restore: 'Sản phẩm sẽ hiển thị lại trên cửa hàng.',
        purge: 'Thao tác này không thể hoàn tác. Sản phẩm, đánh giá và lượt yêu thích sẽ bị xóa. Lịch sử đơn hàng vẫn được giữ lại.',
        delete_product: 'Thao tác này sẽ xóa thẳng sản phẩm, đánh giá và lượt yêu thích khỏi cơ sở dữ liệu (không thể hoàn tác). Nếu chỉ muốn tạm ngừng bán, hãy chọn nút Ẩn.'
    };

    function clearBulkInputWrap() {
        const wrap = get('BulkInputWrap');
        if (wrap) {
            wrap.hidden = true;
            wrap.replaceChildren();
        }
    }

    function ask(action, items, bulk = false) {
        if (!items.length) return;
        clearBulkInputWrap();
        const fields = get('Fields');
        fields.replaceChildren();
        function field(name, value) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            fields.append(input);
        }
        if (action === 'delete_product') {
            field('action', bulk ? 'bulk_delete' : 'delete_product');
            field('confirm', 'delete');
        } else {
            field('action', bulk ? 'bulk' : action);
            if (bulk) field('operation', action);
            if (action === 'purge') field('confirm', 'purge');
        }
        items.forEach(book => field(bulk ? 'ids[]' : 'id', book.id));
        get('Heading').textContent = labels[action] + ' ' + (bulk ? items.length + ' ' : '') + 'sản phẩm?';
        get('Target').textContent = items.map(b => b.title).join(' · ');
        get('Note').textContent = notes[action];
        get('Submit').textContent = labels[action];
        get('Submit').disabled = false;
        dialog.showModal();
    }

    function askBulkInventory(operation, items) {
        if (!items.length) return;
        clearBulkInputWrap();
        const fields = get('Fields');
        fields.replaceChildren();
        function field(name, value) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            fields.append(input);
        }
        field('action', 'bulk_inventory');
        field('operation', operation);
        items.forEach(book => field('ids[]', book.id));

        const wrap = get('BulkInputWrap');
        if (wrap) {
            const lbl = document.createElement('label');
            lbl.style.display = 'block';
            lbl.style.fontSize = '0.84rem';
            lbl.style.fontWeight = '600';
            lbl.style.marginBottom = '0.35rem';

            const inp = document.createElement('input');
            inp.name = 'bulk_value';
            inp.required = true;
            inp.className = 'filter-input-search';
            inp.style.width = '100%';

            if (operation === 'set_stock') {
                get('Heading').textContent = `Đặt tồn kho đồng loạt (${items.length} sản phẩm)`;
                lbl.textContent = 'Số lượng tồn kho mới (0 – 100.000):';
                inp.type = 'number';
                inp.min = '0';
                inp.max = '100000';
                inp.value = '50';
                get('Note').textContent = 'Mọi sản phẩm đã chọn sẽ được cập nhật tồn kho về đúng con số này trong một giao dịch an toàn.';
                get('Submit').textContent = 'Cập nhật tồn kho';
            } else if (operation === 'adjust_stock') {
                get('Heading').textContent = `Cộng / trừ tồn kho (${items.length} sản phẩm)`;
                lbl.textContent = 'Số lượng cộng thêm (dùng số âm để trừ, ví dụ +20 hoặc -5):';
                inp.type = 'number';
                inp.min = '-100000';
                inp.max = '100000';
                inp.value = '10';
                get('Note').textContent = 'Tồn kho sẽ được cộng/trừ tương ứng và tự động chặn ở mức tối thiểu 0 cuốn.';
                get('Submit').textContent = 'Điều chỉnh tồn kho';
            } else {
                get('Heading').textContent = `Đổi danh mục (${items.length} sản phẩm)`;
                lbl.textContent = 'Tên danh mục mới:';
                inp.type = 'text';
                inp.maxLength = 160;
                inp.setAttribute('list', 'catDatalistOptions');
                inp.placeholder = 'Ví dụ: Văn Học, Sách Kinh Tế...';
                get('Note').textContent = 'Danh mục hiển thị trên cửa hàng của các sản phẩm đã chọn sẽ được cập nhật đồng loạt.';
                get('Submit').textContent = 'Cập nhật danh mục';
            }

            wrap.append(lbl, inp);
            wrap.hidden = false;
            setTimeout(() => inp.focus(), 30);
        }

        get('Target').textContent = items.map(b => b.title).join(' · ');
        get('Submit').disabled = false;
        dialog.showModal();
    }

    function restart() {
        page = 1;
        render();
    }

    function reset(nextState, level = '') {
        state = nextState;
        query.value = category.value = sort.value = '';
        stock.value = level;
        restart();
    }

    function turnPage(delta) {
        page += delta;
        render();
        selectAll.focus({ preventScroll: true });
        document.getElementById('pane-books').scrollIntoView({ block: 'start' });
    }

    states.forEach(btn => btn.addEventListener('click', () => {
        state = btn.dataset.state;
        restart();
    }));
    query.addEventListener('input', restart);
    [category, stock, sort].forEach(control => control.addEventListener('change', restart));
    get('Reset').addEventListener('click', () => reset('all'));
    get('Prev').addEventListener('click', () => turnPage(-1));
    get('Next').addEventListener('click', () => turnPage(1));
    selectAll.addEventListener('change', () => selectPage(selectAll.checked));
    get('Clear').addEventListener('click', () => selectPage(false));
    get('Hide').addEventListener('click', () => ask('remove', [...selected].filter(b => b.active), true));
    get('Restore').addEventListener('click', () => ask('restore', [...selected].filter(b => !b.active), true));
    get('Delete')?.addEventListener('click', () => ask('delete_product', [...selected], true));
    get('BulkSetStock')?.addEventListener('click', () => askBulkInventory('set_stock', [...selected]));
    get('BulkAdjustStock')?.addEventListener('click', () => askBulkInventory('adjust_stock', [...selected]));
    get('BulkCategory')?.addEventListener('click', () => askBulkInventory('set_category', [...selected]));
    get('Cancel').addEventListener('click', () => dialog.close());
    dialog.querySelector('form').addEventListener('submit', () => {
        get('Submit').disabled = true;
        get('Submit').textContent = 'Đang xử lý…';
        remember();
    });
    document.getElementById('mainBookForm')?.addEventListener('submit', () => {
        if (document.getElementById('fieldBookId')?.value) remember();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) {
            dialog.close();
            selectPage(false);
        }
    });
    get('Alert')?.addEventListener('click', () => {
        window.selectAdminSection('books');
        reset('active', 'urgent');
    });
    restoreFilters();
    render();
})();
