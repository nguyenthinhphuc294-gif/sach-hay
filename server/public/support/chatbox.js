(() => {
  const root = document.querySelector('.sh-chat');
  if (!root) return;

  const find = sel => root.querySelector(sel);
  const panel = find('#sh-chat-panel');
  const launch = find('.sh-chat-launch');
  const log = find('[data-log]');
  const quickBox = find('[data-quick]');
  const scrollArea = find('.sh-chat-scroll');
  const statusEl = find('.sh-chat-status');
  const statusTextEl = find('[data-status-text]');
  const composeForm = find('.sh-chat-compose');
  const chatInput = find('#sh-chat-input');
  const sendBtn = composeForm.querySelector('button[type="submit"]');

  const searchInput = find('#sh-book-search');
  const searchClearBtn = find('[data-clear-search]');
  const suggestDropdown = find('#sh-suggest-dropdown');
  const suggestList = find('#sh-suggest-list');

  const STORAGE_KEY = 'sachhay.ai_chat.v3';
  const GREETING =
    'Xin chào! 📚 Mình là trợ lý thông minh của **Sách Hay**. Bạn có thể hỏi mình về tìm & so sánh sách, mã giảm giá, Flash Sale, địa chỉ – đơn hàng, hoặc trò chuyện bất kỳ chủ đề nào bạn quan tâm nhé!';
  const FALLBACK_COVER =
    'data:image/svg+xml;utf8,' +
    encodeURIComponent(
      '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="110" viewBox="0 0 80 110"><rect width="80" height="110" rx="6" fill="#f3e8e6"/><path d="M22 28h36v54H22z" fill="#d9bdb8"/><path d="M28 40h24v4H28zm0 10h18v4H28z" fill="#9f1219"/></svg>'
    );

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let history = [];
  let pendingChat = false;

  // Chuẩn hóa không dấu phía trình duyệt để tô đậm (highlight) phần khớp trong tên sách an toàn
  function normalizeChar(ch) {
    return ch
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd');
  }

  function normalizeText(s = '') {
    return String(s)
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .replace(/[^a-z0-9\s]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function safeBookUrl(url) {
    if (typeof url !== 'string') return '/books';
    return /^\/books\/[a-zA-Z0-9_-]+$/.test(url) ? url : '/books';
  }

  function formatVnd(price, formatted) {
    if (typeof formatted === 'string' && formatted.trim()) return formatted;
    return Number(price || 0).toLocaleString('vi-VN') + ' ₫';
  }

  // Tạo DOM cho tên sách có <mark> tô đậm từ khóa khớp (kể cả khi khách gõ không dấu), dùng textContent chống XSS 100%
  function buildHighlightedTitle(title, rawQuery) {
    const frag = document.createDocumentFragment();
    const text = String(title || '');
    const tokens = normalizeText(rawQuery)
      .split(' ')
      .filter(Boolean);

    if (!tokens.length || !text) {
      frag.append(document.createTextNode(text));
      return frag;
    }

    const chars = Array.from(text);
    let normFull = '';
    const normPosToCharIdx = [];
    chars.forEach((ch, idx) => {
      const n = normalizeChar(ch);
      for (let k = 0; k < n.length; k++) {
        normFull += n[k];
        normPosToCharIdx.push(idx);
      }
    });

    const hit = new Array(chars.length).fill(false);
    for (const tk of tokens) {
      let from = 0;
      while (from <= normFull.length - tk.length) {
        const pos = normFull.indexOf(tk, from);
        if (pos === -1) break;
        for (let p = pos; p < pos + tk.length; p++) {
          const cIdx = normPosToCharIdx[p];
          if (cIdx !== undefined) hit[cIdx] = true;
        }
        from = pos + tk.length;
      }
    }

    let i = 0;
    while (i < chars.length) {
      const isMarked = hit[i];
      let j = i + 1;
      while (j < chars.length && hit[j] === isMarked) j++;
      const slice = chars.slice(i, j).join('');
      if (isMarked) {
        const mark = document.createElement('mark');
        mark.textContent = slice;
        frag.append(mark);
      } else {
        frag.append(document.createTextNode(slice));
      }
      i = j;
    }
    return frag;
  }

  async function addBookFromChat(book, btn) {
    const bookId = String(book?.id || '').trim();
    if (!/^[a-zA-Z0-9_-]{1,80}$/.test(bookId)) return;
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrf = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';
    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Đang thêm...';

    try {
      const fd = new FormData();
      fd.set('csrf', csrf);
      fd.set('action', 'add');
      fd.set('book', bookId);
      fd.set('quantity', '1');

      const res = await fetch('/cart', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        body: fd,
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.message || 'Không thể thêm vào giỏ.');

      document.querySelectorAll('[data-cart-badge]').forEach(badge => {
        badge.textContent = String(data.cartCount || 0);
        if (data.cartCount > 0) {
          badge.style.display = 'flex';
        }
      });
      btn.classList.add('is-added');
      btn.textContent = '✓ Đã thêm';
      if (typeof window.showToast === 'function') {
        window.showToast(data.message || ('Đã thêm "' + (book.title || 'sách') + '" vào giỏ hàng!'));
      }
      setTimeout(() => {
        btn.classList.remove('is-added');
        btn.textContent = origText;
        btn.disabled = false;
      }, 1500);
    } catch (err) {
      btn.textContent = origText;
      btn.disabled = false;
      if (typeof window.showToast === 'function') {
        window.showToast(err.message || 'Không thể thêm vào giỏ.', 'error');
      }
    }
  }

  // Tạo thẻ sách gợi ý trong khung chat (ảnh, tên, tác giả, giá, nút "Xem sách" và "+ Thêm giỏ")
  function createBookCardElement(book) {
    const card = document.createElement('div');
    card.className = 'sh-book-card';

    const mainLink = document.createElement('a');
    mainLink.className = 'sh-book-card__main';
    mainLink.href = safeBookUrl(book.url);

    const img = document.createElement('img');
    img.className = 'sh-book-card__img';
    img.src = book.image || FALLBACK_COVER;
    img.alt = '';
    img.width = 44;
    img.height = 60;
    img.loading = 'lazy';
    img.addEventListener('error', () => {
      img.src = FALLBACK_COVER;
    }, { once: true });

    const body = document.createElement('div');
    body.className = 'sh-book-card__body';

    const titleEl = document.createElement('strong');
    titleEl.className = 'sh-book-card__title';
    titleEl.textContent = String(book.title || '');

    const authorEl = document.createElement('span');
    authorEl.className = 'sh-book-card__author';
    authorEl.textContent = [book.author, book.category].filter(Boolean).join(' · ');

    const priceEl = document.createElement('span');
    priceEl.className = 'sh-book-card__price';
    priceEl.textContent = formatVnd(book.price, book.priceFormatted);

    body.append(titleEl, authorEl, priceEl);
    mainLink.append(img, body);

    const foot = document.createElement('div');
    foot.className = 'sh-book-card__foot';

    const ctaEl = document.createElement('a');
    ctaEl.className = 'sh-book-card__cta';
    ctaEl.href = safeBookUrl(book.url);
    ctaEl.textContent = 'Xem sách →';

    const inStock = book.inStock !== false;
    const addBtn = document.createElement('button');
    addBtn.type = 'button';
    addBtn.className = 'sh-book-card__add';
    addBtn.disabled = !inStock;
    addBtn.textContent = inStock ? '+ Thêm giỏ' : 'Tạm hết';
    if (inStock) {
      addBtn.addEventListener('click', () => addBookFromChat(book, addBtn));
    }

    foot.append(ctaEl, addBtn);
    card.append(mainLink, foot);
    return card;
  }

  function saveHistory() {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify(history.slice(-30)));
    } catch {}
  }

  function safeInternalRoute(route) {
    if (typeof route !== 'string') return null;
    return /^\/(?:books(?:\?sort=sale|\?category=[^\s<>"]+|\/[a-zA-Z0-9_-]+)?|about(?:#[a-zA-Z0-9_-]+)?|account(?:#[a-zA-Z0-9_-]+)?|orders|cart|checkout)$/.test(route)
      ? route
      : null;
  }

  // Định dạng an toàn (chỉ dùng DOM node thuần, tuyệt đối không dùng innerHTML): hỗ trợ tiêu đề ###, **đậm**, *nghiêng*, `mã` và link nội bộ /...
  function appendFormattedText(targetEl, rawText) {
    targetEl.textContent = '';
    const cleanedLines = String(rawText || '')
      .split(/\r?\n/)
      .map(line => {
        if (/^\s*---+\s*$/.test(line)) return '';
        if (/^\s*#{1,4}\s+/.test(line)) return '**' + line.replace(/^\s*#{1,4}\s+/, '').trim() + '**';
        if (/^\s*\*\s+/.test(line)) return line.replace(/^\s*\*\s+/, '• ');
        if (/^\s*>\s+/.test(line)) return line.replace(/^\s*>\s+/, '');
        return line;
      });
    const text = cleanedLines.join('\n').replace(/\n{3,}/g, '\n\n').trim();
    const tokenRe = /(\*\*[^*\n]{1,220}\*\*|\*[^*\n]{1,180}\*|`[^`\n]{1,100}`|(?:^|[\s(])(\/(?:books(?:\?sort=sale|\/[a-zA-Z0-9_-]+)?|about(?:#[a-zA-Z0-9_-]+)?|account(?:#[a-zA-Z0-9_-]+)?|orders|cart|checkout))(?=[.,;:!?)\s]|$))/g;
    let lastIdx = 0;
    let match;

    while ((match = tokenRe.exec(text)) !== null) {
      const full = match[0];
      let matchStart = match.index;
      if (match[2] && full[0] !== '/') {
        matchStart += full.indexOf('/');
      }
      if (matchStart > lastIdx) {
        targetEl.append(document.createTextNode(text.slice(lastIdx, matchStart)));
      }

      if (match[2]) {
        const route = safeInternalRoute(match[2]);
        if (route) {
          const link = document.createElement('a');
          link.className = 'sh-chat-link';
          link.href = route;
          link.textContent = route;
          targetEl.append(link);
        } else {
          targetEl.append(document.createTextNode(match[2]));
        }
      } else if (full.startsWith('**') && full.endsWith('**')) {
        const strong = document.createElement('strong');
        strong.textContent = full.slice(2, -2);
        targetEl.append(strong);
      } else if (full.startsWith('*') && full.endsWith('*')) {
        const em = document.createElement('em');
        em.textContent = full.slice(1, -1);
        targetEl.append(em);
      } else if (full.startsWith('`') && full.endsWith('`')) {
        const code = document.createElement('code');
        code.textContent = full.slice(1, -1);
        targetEl.append(code);
      } else {
        targetEl.append(document.createTextNode(full));
      }

      lastIdx = match.index + full.length;
    }

    if (lastIdx < text.length) {
      targetEl.append(document.createTextNode(text.slice(lastIdx)));
    }
  }

  function renderMessage(m, animate = false) {
    const bubble = document.createElement('div');
    bubble.className = 'sh-chat-msg';
    bubble.dataset.side = m.side;

    const textNodeWrap = document.createElement('div');
    textNodeWrap.className = 'sh-chat-msg__text';
    bubble.append(textNodeWrap);

    const booksContainer = Array.isArray(m.books) && m.books.length > 0
      ? document.createElement('div')
      : null;
    if (booksContainer) {
      booksContainer.className = 'sh-chat-books';
      booksContainer.hidden = animate && !prefersReducedMotion;
      for (const b of m.books) {
        booksContainer.append(createBookCardElement(b));
      }
      bubble.append(booksContainer);
    }

    const timeEl = document.createElement('time');
    const date = new Date(m.at || Date.now());
    timeEl.dateTime = date.toISOString();
    timeEl.textContent =
      (m.side === 'user' ? 'Bạn' : 'Trợ lý Sách Hay') +
      ' · ' +
      date.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
    bubble.append(timeEl);

    log.append(bubble);

    const fullText = String(m.text || '');
    if (animate && m.side === 'bot' && !prefersReducedMotion && fullText.length > 0) {
      const words = fullText.split(/(\s+)/);
      let idx = 0;
      const step = Math.max(2, Math.ceil(words.length / 28));
      const tick = () => {
        idx = Math.min(words.length, idx + step);
        if (idx < words.length) {
          const partial = words.slice(0, idx).join('');
          appendFormattedText(
            textNodeWrap,
            partial.replace(/(?:\*\*[^*\n]*|\*[^*\n]*|`[^`\n]*)$/, m => m.replace(/^\*\*|^\*|^`/, ''))
          );
          scrollArea.scrollTop = scrollArea.scrollHeight;
          setTimeout(tick, 18);
        } else {
          appendFormattedText(textNodeWrap, fullText);
          if (booksContainer) {
            booksContainer.hidden = false;
          }
          scrollArea.scrollTop = scrollArea.scrollHeight;
        }
      };
      tick();
    } else {
      if (m.side === 'bot') {
        appendFormattedText(textNodeWrap, fullText);
      } else {
        textNodeWrap.textContent = fullText;
      }
      scrollArea.scrollTop = scrollArea.scrollHeight;
    }
  }

  function addMessage(side, text, books = [], animate = false) {
    const safeBooks = Array.isArray(books) ? books : [];
    const bookIds = safeBooks.map(b => b && b.id).filter(id => typeof id === 'string' && id !== '');
    const msg = { side, text: String(text || ''), books: safeBooks, bookIds, at: Date.now() };
    history.push(msg);
    history = history.slice(-30);
    saveHistory();
    renderMessage(msg, animate);
  }

  // Khôi phục lịch sử trong phiên
  try {
    const saved = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || 'null');
    if (Array.isArray(saved)) {
      history = saved
        .filter(m => m && (m.side === 'user' || m.side === 'bot') && typeof m.text === 'string')
        .slice(-30);
    }
  } catch {}
  history.forEach(m => renderMessage(m, false));

  function openClosePanel(open) {
    panel.hidden = !open;
    launch.setAttribute('aria-expanded', String(open));
    if (open) {
      if (history.length === 0) {
        addMessage('bot', GREETING, [], false);
      }
      scrollArea.scrollTop = scrollArea.scrollHeight;
      setTimeout(() => chatInput.focus(), 40);
    } else {
      closeChatSuggest();
      launch.focus();
    }
  }

  launch.addEventListener('click', () => openClosePanel(true));
  find('[data-close]').addEventListener('click', () => openClosePanel(false));
  find('[data-hide]').addEventListener('click', () => openClosePanel(false));

  // Nút xóa cuộc trò chuyện
  find('[data-clear]').addEventListener('click', () => {
    history = [];
    try {
      sessionStorage.removeItem(STORAGE_KEY);
    } catch {}
    log.textContent = '';
    if (quickBox) quickBox.hidden = false;
    addMessage('bot', GREETING, [], false);
    chatInput.focus();
  });

  // =========================================================================
  // BƯỚC 3: Bộ gợi ý sách tức thì (dùng cho cả ô trong Chatbox & ô Header)
  // =========================================================================
  function createAutocompleteController({ inputEl, dropdownEl, listEl, clearBtnEl, onAskAi }) {
    let debounceTimer = null;
    let abortCtrl = null;
    let currentItems = [];
    let activeIndex = -1;

    function closeDropdown() {
      dropdownEl.hidden = true;
      inputEl.setAttribute('aria-expanded', 'false');
      activeIndex = -1;
    }

    function openDropdown() {
      dropdownEl.hidden = false;
      inputEl.setAttribute('aria-expanded', 'true');
    }

    function updateActiveItem(nextIdx) {
      const links = Array.from(listEl.querySelectorAll('.sh-suggest-item'));
      if (!links.length) {
        activeIndex = -1;
        return;
      }
      activeIndex = ((nextIdx % links.length) + links.length) % links.length;
      links.forEach((el, idx) => {
        const active = idx === activeIndex;
        el.classList.toggle('is-active', active);
        el.setAttribute('aria-selected', String(active));
        if (active) {
          el.scrollIntoView({ block: 'nearest' });
        }
      });
    }

    function renderLoading() {
      listEl.textContent = '';
      const state = document.createElement('div');
      state.className = 'sh-suggest-state';
      state.textContent = 'Đang tìm...';
      listEl.append(state);
      openDropdown();
    }

    function renderError() {
      listEl.textContent = '';
      const state = document.createElement('div');
      state.className = 'sh-suggest-state';
      state.textContent = 'Tạm thời chưa tải được gợi ý. Bạn thử gõ lại nhé.';
      listEl.append(state);
      openDropdown();
    }

    function renderResults(items, rawQuery) {
      currentItems = Array.isArray(items) ? items : [];
      activeIndex = -1;
      listEl.textContent = '';

      if (!currentItems.length) {
        const state = document.createElement('div');
        state.className = 'sh-suggest-state';
        const msg = document.createElement('div');
        msg.textContent = 'Không thấy sách này, bạn thử hỏi trợ lý AI nhé';
        state.append(msg);

        if (typeof onAskAi === 'function') {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'sh-suggest-ask-ai';
          btn.textContent = '✨ Hỏi trợ lý AI ngay';
          btn.addEventListener('click', () => {
            const q = inputEl.value.trim();
            closeDropdown();
            onAskAi(q);
          });
          state.append(btn);
        }
        listEl.append(state);
        openDropdown();
        return;
      }

      currentItems.forEach((book, idx) => {
        const link = document.createElement('a');
        link.className = 'sh-suggest-item';
        link.href = safeBookUrl(book.url);
        link.setAttribute('role', 'option');
        link.setAttribute('aria-selected', 'false');
        link.dataset.idx = String(idx);

        const thumb = document.createElement('img');
        thumb.className = 'sh-suggest-thumb';
        thumb.src = book.image || FALLBACK_COVER;
        thumb.alt = '';
        thumb.loading = 'lazy';
        thumb.addEventListener('error', () => {
          thumb.src = FALLBACK_COVER;
        }, { once: true });

        const meta = document.createElement('div');
        meta.className = 'sh-suggest-meta';

        const titleEl = document.createElement('div');
        titleEl.className = 'sh-suggest-title';
        titleEl.append(buildHighlightedTitle(book.title, rawQuery));

        const subEl = document.createElement('div');
        subEl.className = 'sh-suggest-sub';
        subEl.textContent = [book.author, book.category].filter(Boolean).join(' · ');

        meta.append(titleEl, subEl);

        const priceCol = document.createElement('div');
        priceCol.className = 'sh-suggest-price-col';

        const priceEl = document.createElement('span');
        priceEl.className = 'sh-suggest-price';
        priceEl.textContent = formatVnd(book.price, book.priceFormatted);
        priceCol.append(priceEl);

        if (book.inStock === false) {
          const outBadge = document.createElement('span');
          outBadge.className = 'sh-suggest-stock';
          outBadge.textContent = 'Tạm hết';
          priceCol.append(outBadge);
        }

        link.append(thumb, meta, priceCol);
        listEl.append(link);
      });

      openDropdown();
    }

    inputEl.addEventListener('input', () => {
      const raw = inputEl.value;
      if (clearBtnEl) clearBtnEl.hidden = raw.length === 0;

      clearTimeout(debounceTimer);
      const q = raw.trim();
      if (!q) {
        if (abortCtrl) abortCtrl.abort();
        currentItems = [];
        closeDropdown();
        return;
      }

      renderLoading();
      debounceTimer = setTimeout(async () => {
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();
        try {
          const res = await fetch('/api/books/suggest?q=' + encodeURIComponent(q), {
            signal: abortCtrl.signal,
            headers: { Accept: 'application/json' },
          });
          if (!res.ok) throw new Error('HTTP ' + res.status);
          const data = await res.json();
          renderResults(data, q);
        } catch (err) {
          if (err && err.name !== 'AbortError') {
            renderError();
          }
        }
      }, 180);
    });

    inputEl.addEventListener('focus', () => {
      if (inputEl.value.trim() && listEl.children.length > 0) {
        openDropdown();
      }
    });

    inputEl.addEventListener('keydown', e => {
      if (dropdownEl.hidden) return;
      const links = listEl.querySelectorAll('.sh-suggest-item');
      if (e.key === 'ArrowDown') {
        if (links.length) {
          e.preventDefault();
          updateActiveItem(activeIndex + 1);
        }
      } else if (e.key === 'ArrowUp') {
        if (links.length) {
          e.preventDefault();
          updateActiveItem(activeIndex <= 0 ? links.length - 1 : activeIndex - 1);
        }
      } else if (e.key === 'Enter') {
        if (activeIndex >= 0 && links[activeIndex]) {
          e.preventDefault();
          window.location.href = links[activeIndex].href;
        } else if (inputEl === searchInput && links[0]) {
          e.preventDefault();
          window.location.href = links[0].href;
        }
      } else if (e.key === 'Escape') {
        e.preventDefault();
        e.stopPropagation();
        closeDropdown();
      }
    });

    if (clearBtnEl) {
      clearBtnEl.addEventListener('click', () => {
        inputEl.value = '';
        clearBtnEl.hidden = true;
        if (abortCtrl) abortCtrl.abort();
        closeDropdown();
        inputEl.focus();
      });
    }

    return { closeDropdown };
  }

  const chatSuggestCtrl = createAutocompleteController({
    inputEl: searchInput,
    dropdownEl: suggestDropdown,
    listEl: suggestList,
    clearBtnEl: searchClearBtn,
    onAskAi(queryText) {
      const prompt = queryText
        ? `Cửa hàng Sách Hay có sách "${queryText}" không? Nếu chưa có thì gợi ý giúp mình cuốn tương tự nhé.`
        : 'Tư vấn chọn sách phù hợp giúp mình với!';
      searchInput.value = '';
      searchClearBtn.hidden = true;
      sendChatMessage(prompt);
    },
  });

  function closeChatSuggest() {
    chatSuggestCtrl.closeDropdown();
  }

  document.addEventListener('click', e => {
    if (!suggestDropdown.hidden && !e.target.closest('.sh-suggest-bar')) {
      closeChatSuggest();
    }
  });

  root.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !panel.hidden) {
      if (!suggestDropdown.hidden) {
        closeChatSuggest();
      } else {
        openClosePanel(false);
      }
    }
  });

  // Cũng gắn gợi ý tức thì cho ô tìm kiếm chính trên thanh Header của website để khách gõ ở đâu cũng ra ngay
  const headerSearchForm = document.querySelector('.site-header form.search');
  const headerSearchInput = headerSearchForm ? headerSearchForm.querySelector('input[name="q"]') : null;
  if (headerSearchForm && headerSearchInput) {
    headerSearchInput.setAttribute('autocomplete', 'off');
    const portal = document.createElement('div');
    portal.className = 'sh-header-suggest-portal';
    portal.hidden = true;
    const portalList = document.createElement('div');
    portalList.className = 'sh-suggest-list';
    portalList.setAttribute('role', 'listbox');
    portal.append(portalList);
    document.body.append(portal);

    function positionPortal() {
      if (portal.hidden) return;
      const r = headerSearchForm.getBoundingClientRect();
      const left = Math.max(8, Math.min(r.left, window.innerWidth - Math.min(r.width, window.innerWidth - 16) - 8));
      portal.style.left = left + 'px';
      portal.style.top = Math.round(r.bottom + 6) + 'px';
      portal.style.width = Math.min(Math.max(r.width, 310), window.innerWidth - 16) + 'px';
    }

    const headerSuggest = createAutocompleteController({
      inputEl: headerSearchInput,
      dropdownEl: portal,
      listEl: portalList,
      clearBtnEl: null,
      onAskAi(queryText) {
        openClosePanel(true);
        const prompt = queryText
          ? `Cửa hàng Sách Hay có sách "${queryText}" không? Nếu chưa có thì gợi ý giúp mình cuốn tương tự nhé.`
          : 'Tư vấn chọn sách phù hợp giúp mình với!';
        sendChatMessage(prompt);
      },
    });

    headerSearchInput.addEventListener('input', () => requestAnimationFrame(positionPortal));
    headerSearchInput.addEventListener('focus', () => requestAnimationFrame(positionPortal));
    window.addEventListener('scroll', positionPortal, { passive: true });
    window.addEventListener('resize', positionPortal, { passive: true });
    document.addEventListener('click', e => {
      if (!portal.hidden && !headerSearchForm.contains(e.target) && !portal.contains(e.target)) {
        headerSuggest.closeDropdown();
      }
    });
  }

  // =========================================================================
  // BƯỚC 4 & 5: Gửi câu hỏi tư vấn qua proxy /api/chat
  // =========================================================================
  async function sendChatMessage(rawText) {
    const text = String(rawText || '').trim();
    if (!text || pendingChat) return;

    pendingChat = true;
    chatInput.value = '';
    sendBtn.disabled = true;
    if (quickBox) quickBox.inert = true;
    closeChatSuggest();

    addMessage('user', text, [], false);
    statusTextEl.textContent = 'Trợ lý AI đang trả lời...';
    statusEl.hidden = false;
    scrollArea.scrollTop = scrollArea.scrollHeight;

    // Gửi tối đa 10 tin nhắn gần nhất kèm danh sách mã sách đã gợi ý để trợ lý hiểu câu hỏi nối tiếp
    const apiMessages = history
      .filter(m => m.text !== GREETING)
      .slice(-10)
      .map(m => {
        const entry = {
          role: m.side === 'user' ? 'user' : 'assistant',
          content: m.text,
        };
        if (m.side === 'bot') {
          const ids = Array.isArray(m.bookIds) && m.bookIds.length
            ? m.bookIds
            : (Array.isArray(m.books) ? m.books.map(b => b && b.id).filter(Boolean) : []);
          if (ids.length) {
            entry.bookIds = ids.slice(0, 4);
          }
        }
        return entry;
      });

    try {
      const res = await fetch('/api/chat', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-SachHay-Request': '1',
        },
        body: JSON.stringify({ messages: apiMessages }),
      });

      let data = {};
      try {
        data = await res.json();
      } catch {}

      if (!res.ok) {
        const friendlyError =
          (data && (data.error || data.message)) ||
          (res.status === 429
            ? 'Bạn gửi tin nhắn hơi nhanh, vui lòng đợi khoảng 1 phút rồi thử lại nhé.'
            : 'Trợ lý AI đang tạm bận, bạn thử lại sau ít phút nhé.');
        addMessage('bot', friendlyError, [], false);
        return;
      }

      const replyText =
        typeof data.reply === 'string' && data.reply.trim()
          ? data.reply.trim()
          : 'Mình tìm được các đầu sách phù hợp cho bạn bên dưới:';
      const books = Array.isArray(data.books) ? data.books : [];
      addMessage('bot', replyText, books, true);
    } catch {
      addMessage(
        'bot',
        'Hiện kết nối mạng đang gián đoạn, bạn thử lại sau ít giây hoặc dùng ô tìm sách nhanh ở phía trên nhé.',
        [],
        false
      );
    } finally {
      statusEl.hidden = true;
      pendingChat = false;
      sendBtn.disabled = false;
      if (quickBox) quickBox.inert = false;
      chatInput.focus();
    }
  }

  composeForm.addEventListener('submit', e => {
    e.preventDefault();
    sendChatMessage(chatInput.value);
  });

  if (quickBox) {
    quickBox.addEventListener('click', e => {
      const btn = e.target.closest('button[data-prompt]');
      if (!btn || pendingChat) return;
      sendChatMessage(btn.dataset.prompt || btn.textContent);
    });
  }
})();
