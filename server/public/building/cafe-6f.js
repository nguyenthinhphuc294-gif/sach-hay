/* ==========================================================================
   server/public/building/cafe-6f.js
   DANH MỤC CAFÉ, TRÀ SỮA & BÁNH NGỌT (/cafe) + QUẦY HOTSPOT TẦNG 6 (/toa-nha)
   - Trình phát nhạc Chill Lofi/Acoustic (mặc định KHÔNG tự phát; đọc file /audio/*.mp3 hoặc Web Audio chill)
   - Lọc nhóm (?group=...), tìm kiếm không dấu, sắp xếp & Modal đặt món (Size, Đường, Đá, Topping, Ăn kèm hợp vị)
   ========================================================================== */
(function () {
  'use strict';

  const dataEl = document.getElementById('sachhay-cafe-data') || document.getElementById('sachhay-building-data');
  if (!dataEl) return;

  let payload = {};
  try {
    payload = JSON.parse(dataEl.textContent || '{}');
  } catch (_) {
    payload = {};
  }

  const isStandaloneCafePage = !document.querySelector('[data-ptb-app]');
  const cafeMenu = Array.isArray(payload.cafeMenu) ? payload.cafeMenu : [];
  const cafePlaylist = Array.isArray(payload.cafePlaylist) ? payload.cafePlaylist : [];
  const floor6Books = Array.isArray(payload.floor6Books) ? payload.floor6Books : [];
  const csrfToken = String(payload.csrf || document.querySelector('meta[name="csrf-token"]')?.content || '');

  const menuById = new Map();
  cafeMenu.forEach((it) => {
    if (it && it.id) menuById.set(String(it.id), it);
  });

  const formatVnd = (n) => Math.max(0, Math.round(Number(n) || 0)).toLocaleString('vi-VN') + ' ₫';
  const escapeHtml = (str) =>
    String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');

  const stripVi = (s) =>
    String(s || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/\p{M}/gu, '')
      .replace(/đ/g, 'd');

  const toastEl = document.querySelector('[data-ptb-toast]');
  let toastTimer = null;
  function showToast(msg, type = 'success') {
    if (typeof window.showToast === 'function' && isStandaloneCafePage) {
      window.showToast(msg, type);
      return;
    }
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.hidden = false;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toastEl.hidden = true;
    }, 2800);
  }

  function syncCartBadges(count) {
    const safe = Math.max(0, Number(count) || 0);
    document.querySelectorAll('[data-cart-badge]').forEach((el) => {
      el.textContent = String(safe);
      el.style.display = safe > 0 ? '' : 'none';
    });
  }

  function placeholderSvgForGroup(gk) {
    const p =
      gk === 'banh'
        ? '<path d="M5 18h14v2H5v-2Zm2-5h10a2 2 0 0 1 2 2v3H5v-3a2 2 0 0 1 2-2Zm2-4h6a2 2 0 0 1 2 2v2H7v-2a2 2 0 0 1 2-2Z"/>'
        : gk === 'sinh-to' || gk === 'tra-sua' || gk === 'tra-trai-cay'
          ? '<path d="M7 9h10l-1.3 11H8.3L7 9Zm-1 0h12M13 3l-1.5 6"/>'
          : '<path d="M5 10h11v5a5.5 5.5 0 0 1-11 0v-5Zm11 1.2h2a2.2 2.2 0 0 1 0 4.4h-2M4 20h13"/>';
    return `<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${p}</svg>`;
  }

  // =========================================================================
  // 1. MINI PLAYER NHẠC CHILL LOFI / ACOUSTIC (MẶC ĐỊNH KHÔNG TỰ PHÁT)
  // =========================================================================
  let audioCtx = null;
  function ensureAudioCtx() {
    if (!audioCtx) {
      const Ctor = window.AudioContext || window.webkitAudioContext;
      if (Ctor) audioCtx = new Ctor();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(() => {});
    }
    return audioCtx;
  }

  const playToggleBtn = document.querySelector('[data-cf-toggle]');
  const iconPlay = document.querySelector('[data-cf-icon-play]');
  const iconPause = document.querySelector('[data-cf-icon-pause]');
  const eqEl = document.querySelector('[data-cf-eq]');
  const trackSelect = document.querySelector('[data-cf-select]');
  const volInput = document.querySelector('[data-cf-volume]');
  const nowTitleEl = document.querySelector('[data-cf-now-title]');

  let currentTrackIdx = 0;
  let chillPlaying = false;
  let htmlAudio = null;
  let synthTimer = null;
  let synthStep = 0;
  let masterVol = 0.65;

  function stopChillSynth() {
    if (synthTimer) {
      clearInterval(synthTimer);
      synthTimer = null;
    }
  }

  function stopHtmlAudio() {
    if (htmlAudio) {
      htmlAudio.pause();
    }
  }

  function syncPlayerUi() {
    const tr = cafePlaylist[currentTrackIdx] || { title: 'Nhạc Chill Vườn Kính' };
    if (playToggleBtn) {
      playToggleBtn.setAttribute('aria-pressed', chillPlaying ? 'true' : 'false');
      playToggleBtn.setAttribute('aria-label', chillPlaying ? 'Tạm dừng nhạc chill' : 'Phát nhạc chill');
    }
    if (iconPlay) iconPlay.hidden = chillPlaying;
    if (iconPause) iconPause.hidden = !chillPlaying;
    if (eqEl) eqEl.classList.toggle('is-playing', chillPlaying);
    if (trackSelect && Number(trackSelect.value) !== currentTrackIdx) {
      trackSelect.value = String(currentTrackIdx);
    }
    if (nowTitleEl) {
      nowTitleEl.textContent = chillPlaying
        ? tr.title
        : `Tạm dừng · ${tr.title}`;
    }
  }

  function playSoftAmbientTone(freq, durSec, vol) {
    const ctx = ensureAudioCtx();
    if (!ctx || vol <= 0.001) return;
    const now = ctx.currentTime;
    const g = ctx.createGain();
    g.gain.setValueAtTime(0.0001, now);
    g.gain.linearRampToValueAtTime(vol, now + 0.035);
    g.gain.exponentialRampToValueAtTime(0.0001, now + durSec);

    const lp = ctx.createBiquadFilter();
    lp.type = 'lowpass';
    lp.frequency.setValueAtTime(1150, now);

    const osc = ctx.createOscillator();
    osc.type = 'sine';
    osc.frequency.setValueAtTime(freq, now);
    osc.connect(lp);
    lp.connect(g);
    g.connect(ctx.destination);
    osc.start(now);
    osc.stop(now + durSec + 0.05);
  }

  function startChillSynthLoop(track) {
    stopChillSynth();
    const ctx = ensureAudioCtx();
    if (!ctx) return;

    const bpm = Number(track?.bpm) || 72;
    const beatMs = Math.round((60 / bpm) * 1000 * 0.5);
    const chords = Array.isArray(track?.prog) && track.prog.length
      ? track.prog
      : [[261.63, 329.63, 392.00, 493.88], [220.00, 261.63, 329.63, 392.00]];

    synthStep = 0;
    const tick = () => {
      if (!chillPlaying || masterVol <= 0.01) return;
      const chord = chords[Math.floor(synthStep / 4) % chords.length];
      const arpNoteFreq = chord[synthStep % chord.length];
      playSoftAmbientTone(arpNoteFreq, (beatMs / 1000) * 1.45, masterVol * 0.28);
      if (synthStep % 4 === 0) {
        playSoftAmbientTone(chord[0] * 0.5, (beatMs / 1000) * 3.4, masterVol * 0.22);
      }
      synthStep++;
    };
    tick();
    synthTimer = setInterval(tick, beatMs);
  }

  function loadAndPlayTrack(idx) {
    if (!cafePlaylist.length) return;
    currentTrackIdx = ((idx % cafePlaylist.length) + cafePlaylist.length) % cafePlaylist.length;
    const tr = cafePlaylist[currentTrackIdx];
    stopChillSynth();
    stopHtmlAudio();

    if (!chillPlaying) {
      syncPlayerUi();
      return;
    }

    if (tr.hasFile && tr.src) {
      if (!htmlAudio) {
        htmlAudio = new Audio();
        htmlAudio.addEventListener('ended', () => loadAndPlayTrack(currentTrackIdx + 1));
        htmlAudio.addEventListener('error', () => startChillSynthLoop(tr));
      }
      htmlAudio.src = tr.src;
      htmlAudio.volume = masterVol;
      htmlAudio.play().catch(() => startChillSynthLoop(tr));
    } else {
      startChillSynthLoop(tr);
    }
    syncPlayerUi();
  }

  playToggleBtn?.addEventListener('click', () => {
    chillPlaying = !chillPlaying;
    if (chillPlaying) {
      loadAndPlayTrack(currentTrackIdx);
    } else {
      stopChillSynth();
      stopHtmlAudio();
      syncPlayerUi();
    }
  });

  document.querySelector('[data-cf-prev]')?.addEventListener('click', () => {
    chillPlaying = true;
    loadAndPlayTrack(currentTrackIdx - 1);
  });

  document.querySelector('[data-cf-next]')?.addEventListener('click', () => {
    chillPlaying = true;
    loadAndPlayTrack(currentTrackIdx + 1);
  });

  trackSelect?.addEventListener('change', () => {
    const idx = Number(trackSelect.value || '0');
    loadAndPlayTrack(idx);
  });

  volInput?.addEventListener('input', () => {
    masterVol = Math.max(0, Math.min(1, Number(volInput.value || 65) / 100));
    if (htmlAudio) htmlAudio.volume = masterVol;
  });

  // =========================================================================
  // 2. LỌC NHÓM, TÌM KIẾM & SẮP XẾP THỰC ĐƠN CAFÉ
  // =========================================================================
  const menuGrid = document.querySelector('[data-cf-grid]');
  const searchInput = document.querySelector('[data-cf-search]');
  const sortSelect = document.querySelector('[data-cf-sort]');
  const emptyBox = document.querySelector('[data-cf-empty]');
  let activeGroup = String(payload.initialGroup || 'all');

  const cardNodes = menuGrid ? Array.from(menuGrid.querySelectorAll('[data-cf-card]')) : [];
  const cardSearchMap = new Map();
  cardNodes.forEach((node) => {
    const id = node.getAttribute('data-cf-card') || '';
    const it = menuById.get(id);
    cardSearchMap.set(
      node,
      stripVi([it?.title, it?.shortDesc, it?.groupLabel, it?.badge, it?.ingredients].join(' '))
    );
  });

  function applyMenuFilterAndSort() {
    if (!menuGrid) return;
    const q = stripVi((searchInput?.value || '').trim());
    const sortBy = sortSelect?.value || 'popular';

    const matched = [];
    cardNodes.forEach((card) => {
      const grp = card.getAttribute('data-group') || '';
      const groupOk = activeGroup === 'all' || grp === activeGroup;
      const queryOk = !q || (cardSearchMap.get(card) || '').includes(q);
      const show = groupOk && queryOk;
      card.hidden = !show;
      if (show) matched.push(card);
    });

    matched.sort((a, b) => {
      const pa = Number(a.getAttribute('data-price') || 0);
      const pb = Number(b.getAttribute('data-price') || 0);
      const sa = Number(a.getAttribute('data-sold') || 0);
      const sb = Number(b.getAttribute('data-sold') || 0);
      const pra = Number(a.getAttribute('data-prep') || 5);
      const prb = Number(b.getAttribute('data-prep') || 5);
      if (sortBy === 'price-asc') return pa - pb;
      if (sortBy === 'price-desc') return pb - pa;
      if (sortBy === 'prep-asc') return pra - prb || sb - sa;
      return sb - sa;
    });

    matched.forEach((node) => menuGrid.appendChild(node));
    if (emptyBox) emptyBox.hidden = matched.length > 0;
  }

  function filterMenuGroup(groupKey, scrollIntoMenu = false) {
    activeGroup = groupKey || 'all';
    document.querySelectorAll('[data-cf-group]').forEach((tab) => {
      const isAct = tab.getAttribute('data-cf-group') === activeGroup;
      tab.classList.toggle('is-active', isAct);
      tab.setAttribute('aria-selected', isAct ? 'true' : 'false');
    });
    applyMenuFilterAndSort();
    if (scrollIntoMenu) {
      document.getElementById('ptb-cafe-menu')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  document.querySelectorAll('[data-cf-group]').forEach((tab) => {
    tab.addEventListener('click', () => filterMenuGroup(tab.getAttribute('data-cf-group') || 'all'));
  });
  searchInput?.addEventListener('input', applyMenuFilterAndSort);
  sortSelect?.addEventListener('change', applyMenuFilterAndSort);
  document.querySelector('[data-cf-reset]')?.addEventListener('click', () => {
    if (searchInput) searchInput.value = '';
    if (sortSelect) sortSelect.value = 'popular';
    filterMenuGroup('all');
  });

  if (activeGroup !== 'all') {
    filterMenuGroup(activeGroup, false);
  }

  // =========================================================================
  // 3. MODAL CHỌN MÓN (SIZE S/M/L · ĐƯỜNG · ĐÁ · TOPPING · GỢI Ý ĂN KÈM · GIỎ HÀNG)
  // =========================================================================
  const orderModal = document.querySelector('[data-cf-order-modal]');
  const orderForm = document.querySelector('[data-cf-order-form]');
  const mIdInput = document.querySelector('[data-cf-m-id]');
  const mThumb = document.querySelector('[data-cf-m-thumb]');
  const mGroup = document.querySelector('[data-cf-m-group]');
  const mPrep = document.querySelector('[data-cf-m-prep]');
  const mTitle = document.querySelector('[data-cf-m-title]');
  const mDesc = document.querySelector('[data-cf-m-desc]');
  const mIng = document.querySelector('[data-cf-m-ing]');
  const mSizes = document.querySelector('[data-cf-m-sizes]');
  const mDrinkOpts = document.querySelector('[data-cf-m-drink-opts]');
  const mTopWrap = document.querySelector('[data-cf-m-toppings-wrap]');
  const mToppings = document.querySelector('[data-cf-m-toppings]');
  const mNote = document.querySelector('[data-cf-m-note]');
  const mQty = document.querySelector('[data-cf-m-qty]');
  const mTotal = document.querySelector('[data-cf-m-total]');
  const mPairings = document.querySelector('[data-cf-m-pairings]');
  const mPairHint = document.querySelector('[data-cf-pair-hint]');
  const submitOrderBtn = document.querySelector('[data-cf-submit-order]');

  let activeOrderItem = null;

  function recalcOrderModalTotal() {
    if (!activeOrderItem || !orderForm) return;
    let unit = Number(activeOrderItem.price) || 0;

    const checkedSize = orderForm.querySelector('input[name="size"]:checked');
    if (checkedSize) {
      unit += Number(checkedSize.getAttribute('data-delta') || 0);
    }

    orderForm.querySelectorAll('input[name="toppings[]"]:checked').forEach((cb) => {
      unit += Number(cb.getAttribute('data-price') || 0);
    });

    const qty = Math.max(1, Math.min(50, parseInt(mQty?.value || '1', 10) || 1));
    if (mTotal) mTotal.textContent = formatVnd(unit * qty);
  }

  function buildPairingsForItem(item) {
    if (!mPairings) return;
    const isCake = item.groupKey === 'banh';
    if (mPairHint) {
      mPairHint.textContent = isCake
        ? 'Chọn bánh ngọt → gợi ý đồ uống & sách hợp vị'
        : 'Chọn đồ uống → gợi ý bánh tươi & sách hợp vị';
    }

    const foodPool = cafeMenu.filter(
      (m) => m.inStock && m.id !== item.id && (isCake ? m.groupKey !== 'banh' : m.groupKey === 'banh')
    );
    const suggestedFoods = foodPool.slice(0, 2);
    const suggestedBook = floor6Books[item.sortOrder % Math.max(1, floor6Books.length)] || floor6Books[0] || null;

    const rowsHtml = [];
    suggestedFoods.forEach((fd) => {
      rowsHtml.push(`
        <div class="ptb-cf-pair-row">
          <div class="ptb-cf-pair-row__info">
            <strong>🍰 ${escapeHtml(fd.title)}</strong>
            <small>${escapeHtml(formatVnd(fd.price))} · ${escapeHtml(fd.groupLabel)}</small>
          </div>
          <button type="button" class="ptb-buy-btn" data-cf-quick-add="${escapeHtml(fd.id)}">+ Ghép kèm</button>
        </div>`);
    });

    if (suggestedBook) {
      rowsHtml.push(`
        <div class="ptb-cf-pair-row">
          <div class="ptb-cf-pair-row__info">
            <strong>📖 Sách gợi ý: ${escapeHtml(suggestedBook.title)}</strong>
            <small>${escapeHtml(formatVnd(suggestedBook.price))} · Đọc kèm tại Vườn Kính</small>
          </div>
          <button type="button" class="ptb-buy-btn" data-ptb-add-cart="${escapeHtml(suggestedBook.id)}">+ Thêm sách</button>
        </div>`);
    }

    mPairings.innerHTML = rowsHtml.join('');
  }

  function openOrderModal(itemId) {
    const item = menuById.get(String(itemId));
    if (!item || !orderModal) return;
    activeOrderItem = item;

    if (mIdInput) mIdInput.value = item.id;
    if (mGroup) mGroup.textContent = item.groupLabel;
    if (mPrep) mPrep.textContent = `⏱ ${item.prepMinutes} phút`;
    if (mTitle) mTitle.textContent = item.title;
    if (mDesc) mDesc.textContent = item.shortDesc;
    if (mIng) mIng.textContent = item.ingredients ? `Thành phần: ${item.ingredients}` : '';
    if (mNote) mNote.value = '';
    if (mQty) mQty.value = '1';

    if (mThumb) {
      mThumb.innerHTML = item.hasRealImage
        ? `<img src="${escapeHtml(item.displayImage)}" alt="${escapeHtml(item.title)}" width="160" height="160">`
        : placeholderSvgForGroup(item.groupKey);
    }

    if (mSizes) {
      const sizes = Array.isArray(item.sizes) && item.sizes.length
        ? item.sizes
        : [{ code: 'S', label: 'Tiêu chuẩn', delta: 0 }];
      mSizes.innerHTML = sizes
        .map(
          (sz, idx) => `
          <label class="ptb-cf-opt-card">
            <input type="radio" name="size" value="${escapeHtml(sz.code)}" data-delta="${Number(sz.delta) || 0}"${idx === 0 ? ' checked' : ''}>
            <span class="ptb-cf-opt-card__box">
              <strong>${escapeHtml(sz.label)}</strong>
              <small>${Number(sz.delta) > 0 ? '+' + escapeHtml(formatVnd(sz.delta)) : 'Giá gốc'}</small>
            </span>
          </label>`
        )
        .join('');
    }

    if (mDrinkOpts) {
      mDrinkOpts.hidden = !item.hasSugarIce;
    }

    const toppings = Array.isArray(item.toppings) ? item.toppings : [];
    if (mTopWrap && mToppings) {
      mTopWrap.hidden = toppings.length === 0;
      mToppings.innerHTML = toppings
        .map(
          (tp) => `
          <label class="ptb-cf-top-item">
            <input type="checkbox" name="toppings[]" value="${escapeHtml(tp.code)}" data-price="${Number(tp.price) || 0}">
            <span class="ptb-cf-top-item__box">
              <span>${escapeHtml(tp.label)}</span>
              <em>+${escapeHtml(formatVnd(tp.price))}</em>
            </span>
          </label>`
        )
        .join('');
    }

    buildPairingsForItem(item);
    recalcOrderModalTotal();
    orderModal.hidden = false;
  }

  function closeOrderModal() {
    if (orderModal) orderModal.hidden = true;
  }

  orderForm?.addEventListener('change', recalcOrderModalTotal);
  mQty?.addEventListener('input', recalcOrderModalTotal);

  async function submitCafeCartRequest(fields) {
    const body = new URLSearchParams();
    body.set('action', 'add_cafe');
    Object.entries(fields).forEach(([k, v]) => {
      if (Array.isArray(v)) {
        v.forEach((val) => body.append(k + '[]', String(val)));
      } else if (v !== undefined && v !== null) {
        body.set(k, String(v));
      }
    });
    if (csrfToken) body.set('csrf', csrfToken);

    const res = await fetch('/cart', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-SachHay-Request': '1',
      },
      body: body.toString(),
      credentials: 'same-origin',
    });
    const json = await res.json().catch(() => null);
    if (!res.ok || !json || json.success === false) {
      throw new Error(json?.message || 'Không thể thêm món vào giỏ lúc này.');
    }
    if (typeof json.cartCount === 'number') {
      syncCartBadges(json.cartCount);
    }
    return json;
  }

  async function submitBookQuickAdd(bookId) {
    const body = new URLSearchParams();
    body.set('action', 'add');
    body.set('book', bookId);
    body.set('quantity', '1');
    if (csrfToken) body.set('csrf', csrfToken);

    const res = await fetch('/cart', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-SachHay-Request': '1',
      },
      body: body.toString(),
      credentials: 'same-origin',
    });
    const json = await res.json().catch(() => null);
    if (!res.ok || !json) {
      throw new Error(json?.message || 'Không thể thêm sách vào giỏ.');
    }
    if (typeof json.cartCount === 'number') {
      syncCartBadges(json.cartCount);
    }
    return json;
  }

  submitOrderBtn?.addEventListener('click', async () => {
    if (!activeOrderItem || !orderForm) return;
    const size = orderForm.querySelector('input[name="size"]:checked')?.value || 'S';
    const sugar = orderForm.querySelector('input[name="sugar"]:checked')?.value || '70%';
    const ice = orderForm.querySelector('input[name="ice"]:checked')?.value || 'Bình thường';
    const toppings = Array.from(orderForm.querySelectorAll('input[name="toppings[]"]:checked')).map((el) => el.value);
    const note = (mNote?.value || '').trim();
    const quantity = Math.max(1, Math.min(50, parseInt(mQty?.value || '1', 10) || 1));

    submitOrderBtn.disabled = true;
    try {
      const json = await submitCafeCartRequest({
        cafe_item_id: activeOrderItem.id,
        size,
        sugar,
        ice,
        toppings,
        note,
        quantity,
      });
      closeOrderModal();
      showToast(json.message || `Đã thêm "${activeOrderItem.title}" vào giỏ hàng!`);
    } catch (err) {
      showToast(err.message || 'Lỗi kết nối giỏ hàng, vui lòng thử lại.', 'error');
    } finally {
      submitOrderBtn.disabled = false;
    }
  });

  document.addEventListener('click', async (ev) => {
    const target = ev.target instanceof Element ? ev.target : null;
    if (!target) return;

    const openOrderBtn = target.closest('[data-cf-open-order]');
    if (openOrderBtn) {
      openOrderModal(openOrderBtn.getAttribute('data-cf-open-order') || '');
      return;
    }

    if (target.closest('[data-cf-close-order]')) {
      closeOrderModal();
      return;
    }

    const filterJumpBtn = target.closest('[data-cf-jump-group]');
    if (filterJumpBtn && menuGrid) {
      filterMenuGroup(filterJumpBtn.getAttribute('data-cf-jump-group') || 'all', true);
      return;
    }

    const qtyStepBtn = target.closest('[data-cf-qty-step]');
    if (qtyStepBtn && mQty) {
      const delta = Number(qtyStepBtn.getAttribute('data-cf-qty-step') || 0);
      const cur = parseInt(mQty.value || '1', 10) || 1;
      mQty.value = String(Math.max(1, Math.min(50, cur + delta)));
      recalcOrderModalTotal();
      return;
    }

    const quickAddBtn = target.closest('[data-cf-quick-add]');
    if (quickAddBtn) {
      const qId = quickAddBtn.getAttribute('data-cf-quick-add') || '';
      const qItem = menuById.get(qId);
      if (!qItem) return;
      quickAddBtn.disabled = true;
      const orig = quickAddBtn.textContent;
      quickAddBtn.textContent = '✓ Đã ghép';
      try {
        await submitCafeCartRequest({
          cafe_item_id: qId,
          size: qItem.sizes?.[0]?.code || 'S',
          sugar: '70%',
          ice: 'Bình thường',
          quantity: 1,
        });
        showToast(`Đã ghép thêm "${qItem.title}" vào giỏ hàng!`);
      } catch (err) {
        quickAddBtn.textContent = 'Thử lại';
        showToast(err.message || 'Không thể ghép món lúc này.', 'error');
      } finally {
        setTimeout(() => {
          quickAddBtn.disabled = false;
          quickAddBtn.textContent = orig;
        }, 1100);
      }
      return;
    }

    if (isStandaloneCafePage) {
      const addBookBtn = target.closest('[data-ptb-add-cart]');
      if (addBookBtn instanceof HTMLButtonElement) {
        const bId = addBookBtn.getAttribute('data-ptb-add-cart') || '';
        if (!bId) return;
        addBookBtn.disabled = true;
        const orig = addBookBtn.textContent;
        addBookBtn.textContent = '✓ Đã thêm';
        try {
          const json = await submitBookQuickAdd(bId);
          showToast(json.message || 'Đã thêm sách đọc kèm vào giỏ hàng!');
        } catch (err) {
          addBookBtn.textContent = 'Thử lại';
          showToast(err.message || 'Không thể thêm sách.', 'error');
        } finally {
          setTimeout(() => {
            addBookBtn.disabled = false;
            addBookBtn.textContent = orig;
          }, 1100);
        }
      }
    }
  });

  document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape') {
      if (orderModal && !orderModal.hidden) closeOrderModal();
    }
  });

  // =========================================================================
  // 4. HOOK HIỂN THỊ PANEL BÊN PHẢI CHO HOTSPOT 3, 4, 5 (CAFE) TRÊN /toa-nha
  // =========================================================================
  function renderHotspotPanel(hotspot, listEl) {
    if (!hotspot || !listEl) return false;

    if (hotspot.kind === 'cafe' && Array.isArray(hotspot.cafeItems)) {
      const cardsHtml = hotspot.cafeItems
        .map((ci) => {
          const thumb = ci.hasRealImage
            ? `<img src="${escapeHtml(ci.displayImage)}" alt="${escapeHtml(ci.title)}" width="58" height="58" loading="lazy">`
            : placeholderSvgForGroup(ci.groupKey);
          return `
            <article class="ptb-mini-book">
              <div class="ptb-mini-cafe-thumb">${thumb}</div>
              <div class="ptb-mini-book__info">
                <span class="ptb-mini-book__pub">${escapeHtml(ci.groupLabel)} · ⏱ ${Number(ci.prepMinutes) || 4} phút</span>
                <strong class="ptb-mini-book__title">${escapeHtml(ci.title)}</strong>
                <div class="ptb-mini-book__foot">
                  <strong class="ptb-mini-book__price">${escapeHtml(formatVnd(ci.price))}</strong>
                  <button type="button" class="ptb-buy-btn" data-cf-open-order="${escapeHtml(ci.id)}">+ Chọn món</button>
                </div>
              </div>
            </article>`;
        })
        .join('');

      const targetUrl = hotspot.cafeFilter ? `/cafe?group=${encodeURIComponent(hotspot.cafeFilter)}` : '/cafe';
      const linkBtn = `<a href="${escapeHtml(targetUrl)}" class="ptb-btn ptb-btn--outline" style="width:100%;margin-top:6px;justify-content:center;">☕ Mở Danh Mục Café &amp; Thực Đơn →</a>`;

      listEl.innerHTML = cardsHtml + linkBtn;
      return true;
    }

    return false;
  }

  window.SachHayCafe6F = {
    renderHotspotPanel,
    openOrderModal,
    filterMenuGroup,
  };
})();
