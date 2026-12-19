/* ==========================================================================
   TÒA NHÀ FLAGSHIP 6 TẦNG NHÀ SÁCH PHÚC THỊNH — 144FPS BUTTER GSAP + LENIS ENGINE
   Synchronizes Darkroom Engineering Lenis (v1.1+) with GSAP ScrollTrigger (v3.12+)
   GPU ImageBitmap + Viewport-Clipped Concentric 4K->8K Portal Zoom (0.15ms/frame)
   ========================================================================== */
(function () {
  'use strict';

  const dataEl = document.getElementById('sachhay-building-data');
  if (!dataEl) return;

  let payload = {};
  try {
    payload = JSON.parse(dataEl.textContent || '{}');
  } catch (_) {
    payload = {};
  }

  const floors = Array.isArray(payload.floors) ? payload.floors : [];
  const cafePairings = Array.isArray(payload.cafePairings) ? payload.cafePairings : [];
  const maxElevMeters = Number(payload.maxElevationMeters) || 22.5;
  const csrfToken = String(payload.csrf || document.querySelector('meta[name="csrf-token"]')?.content || '');

  const floorMap = new Map();
  const hotspotMap = new Map();
  const subShelfMap = new Map();
  const productByUrl = new Map();
  const productById = new Map();

  const registerItem = (it) => {
    if (!it || !it.id) return;
    productById.set(String(it.id), it);
    if (it.url) productByUrl.set(String(it.url), it);
  };

  floors.forEach((fl) => {
    const fNum = Number(fl.num);
    floorMap.set(fNum, fl);
    (fl.books || []).forEach(registerItem);
    (fl.hotspots || []).forEach((hs) => {
      hotspotMap.set(String(hs.id), { floorNum: fNum, hotspot: hs });
      (hs.books || []).forEach(registerItem);
    });
    (fl.subShelves || []).forEach((sub) => {
      subShelfMap.set(String(sub.id), { floorNum: fNum, subShelf: sub });
      (sub.books || []).forEach(registerItem);
    });
  });
  cafePairings.forEach((p) => (p.books || []).forEach(registerItem));

  const appEl = document.querySelector('[data-ptb-app]');
  const activeCodeEl = document.querySelector('[data-ptb-active-code]');
  const activeNameEl = document.querySelector('[data-ptb-active-name]');
  const activeElevEl = document.querySelector('[data-ptb-active-elev]');
  const meterEl = document.querySelector('[data-ptb-meter]');
  const fillEl = document.querySelector('[data-ptb-progress-fill]');
  const cabinEl = document.querySelector('[data-ptb-cabin]');
  const toastEl = document.querySelector('[data-ptb-toast]');

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hasGsap = typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined';

  if (hasGsap) {
    window.gsap.registerPlugin(window.ScrollTrigger);
  }

  // 1. SINGLE-TICKER BUTTER-SMOOTH LENIS + GSAP SCROLLTRIGGER SYNC
  let lenis = null;
  if (!prefersReducedMotion && typeof window.Lenis === 'function') {
    lenis = new window.Lenis({
      autoRaf: false,
      smoothWheel: true,
      syncTouch: false,
      lerp: 0.08,
      wheelMultiplier: 0.92,
    });

    if (hasGsap) {
      lenis.on('scroll', window.ScrollTrigger.update);
      window.gsap.ticker.add((timeSeconds) => {
        lenis.raf(timeSeconds * 1000);
      });
      window.gsap.ticker.lagSmoothing(0);
    } else {
      const loop = (t) => {
        lenis.raf(t);
        requestAnimationFrame(loop);
      };
      requestAnimationFrame(loop);
    }
  }

  function formatVnd(amount) {
    const n = Math.max(0, Number(amount) || 0);
    return n.toLocaleString('vi-VN') + ' ₫';
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  let toastTimer = null;
  function showToast(msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.hidden = false;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toastEl.hidden = true;
    }, 2600);
  }

  function updateCartBadges(count) {
    const safe = Math.max(0, Number(count) || 0);
    document.querySelectorAll('[data-cart-badge]').forEach((el) => {
      el.textContent = String(safe);
      el.style.display = safe > 0 ? '' : 'none';
    });
  }

  async function addBookToCart(bookId, qty = 1) {
    const body = new URLSearchParams();
    body.set('action', 'add');
    body.set('book', String(bookId));
    body.set('quantity', String(qty));
    if (csrfToken) body.set('csrf', csrfToken);

    const res = await fetch('/cart', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-SachHay-Request': '1',
      },
      body: body.toString(),
      credentials: 'same-origin',
    });

    if (!res.ok) {
      throw new Error('Không thể thêm vào giỏ lúc này');
    }
    const json = await res.json().catch(() => null);
    if (json && typeof json.cartCount === 'number') {
      updateCartBadges(json.cartCount);
    } else {
      const cur = Number(document.querySelector('[data-cart-badge]')?.textContent || '0') || 0;
      updateCartBadges(cur + qty);
    }
    return json;
  }

  // 2. ELEVATOR ACTIVE FLOOR INDICATOR & SMOOTH JUMP
  function setActiveStop(stopIndex, code, name, elev) {
    document.querySelectorAll('[data-ptb-stop]').forEach((btn) => {
      btn.classList.toggle('is-active', Number(btn.getAttribute('data-ptb-stop')) === stopIndex);
    });
    if (activeCodeEl) activeCodeEl.textContent = code;
    if (activeNameEl) activeNameEl.textContent = name;
    if (activeElevEl) activeElevEl.textContent = elev;
  }

  function scrollToTarget(selector) {
    const target = document.querySelector(selector);
    if (!target) return;
    const offset = selector === '#ptb-facade' ? 0 : -74;
    if (lenis) {
      lenis.scrollTo(target, { offset, duration: 1.15 });
    } else {
      const y = selector === '#ptb-facade' ? 0 : target.getBoundingClientRect().top + window.scrollY + offset;
      window.scrollTo({ top: Math.max(0, y), behavior: prefersReducedMotion ? 'auto' : 'smooth' });
    }
  }

  // 3. GSAP SCROLLTRIGGER ARCHITECTURAL CHOREOGRAPHY
  if (hasGsap) {
    const gsap = window.gsap;
    const ScrollTrigger = window.ScrollTrigger;

    // 3A. 144fps GPU ImageBitmap + Viewport-Clipped 4K->8K Concentric Portal Zoom
    const facadeSection = document.querySelector('[data-ptb-facade-section]');
    const facadePin = document.querySelector('[data-ptb-facade-pin]');
    const facadeCanvas = document.querySelector('[data-ptb-facade-canvas]');
    const facadePoster = document.querySelector('[data-ptb-facade-poster]');
    const facadeCopy = document.querySelector('[data-ptb-facade-copy]');

    let portalProgress = 0;
    let renderPortalFrame = null;

    if (facadeCanvas instanceof HTMLCanvasElement) {
      const fCtx = facadeCanvas.getContext('2d', { alpha: false, desynchronized: true });
      const facadeSrc = facadeCanvas.getAttribute('data-facade-src') || '/building/plates/facade.webp?v=8';
      const roiSrc = facadeCanvas.getAttribute('data-roi-src') || '/building/plates/facade-roi.webp?v=8';

      const facadeImg = new Image();
      const roiImg = new Image();
      facadeImg.decoding = 'async';
      roiImg.decoding = 'async';

      let facadeDrawSrc = null;
      let facadeW = 0;
      let facadeH = 0;
      let roiDrawSrc = null;
      let roiW = 0;
      let roiH = 0;

      let cw = 0;
      let ch = 0;
      let settleTimer = null;

      const syncCanvasSize = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 2.0);
        const w = Math.max(1, Math.round((facadeCanvas.clientWidth || window.innerWidth) * dpr));
        const h = Math.max(1, Math.round((facadeCanvas.clientHeight || window.innerHeight) * dpr));
        if (w !== cw || h !== ch) {
          cw = facadeCanvas.width = w;
          ch = facadeCanvas.height = h;
        }
      };

      renderPortalFrame = (prog, qualityMode = 'medium') => {
        if (!fCtx || !facadeDrawSrc || facadeW === 0) return;
        syncCanvasSize();

        const p = Math.max(0, Math.min(1, prog));
        const eased = p * p * (3 - 2 * p);
        const fw = facadeW;
        const fh = facadeH;

        const zoom = 1.0 + 1.62 * eased;
        const focusX = 0.50;
        const focusY = 0.50 + 0.215 * eased;

        const viewAspect = cw / ch;
        const imgAspect = fw / fh;
        let baseW;
        let baseH;
        if (viewAspect > imgAspect) {
          baseW = fw;
          baseH = fw / viewAspect;
        } else {
          baseH = fh;
          baseW = fh * viewAspect;
        }

        const sw = baseW / zoom;
        const sh = baseH / zoom;
        const sx = Math.max(0, Math.min(fw - sw, focusX * fw - sw * 0.5));
        const sy = Math.max(0, Math.min(fh - sh, focusY * fh - sh * 0.5));

        fCtx.imageSmoothingEnabled = true;
        fCtx.imageSmoothingQuality = qualityMode;
        fCtx.drawImage(facadeDrawSrc, sx, sy, sw, sh, 0, 0, cw, ch);

        // Viewport-clipped 8K concentric ROI tile [0.25..0.75, 0.38..0.88] -> 0 off-screen overdraw!
        if (roiDrawSrc && roiW > 0) {
          const rx0 = 0.25 * fw;
          const ry0 = 0.38 * fh;
          const rwWorld = 0.50 * fw;
          const rhWorld = 0.50 * fh;

          const ix0 = Math.max(sx, rx0);
          const iy0 = Math.max(sy, ry0);
          const ix1 = Math.min(sx + sw, rx0 + rwWorld);
          const iy1 = Math.min(sy + sh, ry0 + rhWorld);

          if (ix1 > ix0 && iy1 > iy0) {
            const rsx = ((ix0 - rx0) / rwWorld) * roiW;
            const rsy = ((iy0 - ry0) / rhWorld) * roiH;
            const rsw = ((ix1 - ix0) / rwWorld) * roiW;
            const rsh = ((iy1 - iy0) / rhWorld) * roiH;

            const rdx = ((ix0 - sx) / sw) * cw;
            const rdy = ((iy0 - sy) / sh) * ch;
            const rdw = ((ix1 - ix0) / sw) * cw;
            const rdh = ((iy1 - iy0) / sh) * ch;

            fCtx.drawImage(roiDrawSrc, rsx, rsy, rsw, rsh, rdx, rdy, rdw, rdh);
          }
        }

        if (facadePoster && !facadePoster.classList.contains('is-ready-hidden')) {
          facadePoster.classList.add('is-ready-hidden');
        }
      };

      const promoteBitmap = (img, assign) => {
        if (typeof window.createImageBitmap === 'function') {
          window.createImageBitmap(img).then(assign).catch(() => assign(img));
        } else {
          assign(img);
        }
      };

      facadeImg.onload = () => {
        facadeW = facadeImg.naturalWidth;
        facadeH = facadeImg.naturalHeight;
        facadeDrawSrc = facadeImg;
        if (renderPortalFrame) renderPortalFrame(portalProgress, 'high');
        promoteBitmap(facadeImg, (bmp) => {
          facadeDrawSrc = bmp;
          if (renderPortalFrame) renderPortalFrame(portalProgress, 'high');
        });
      };

      roiImg.onload = () => {
        roiW = roiImg.naturalWidth;
        roiH = roiImg.naturalHeight;
        roiDrawSrc = roiImg;
        if (renderPortalFrame) renderPortalFrame(portalProgress, 'high');
        promoteBitmap(roiImg, (bmp) => {
          roiDrawSrc = bmp;
          if (renderPortalFrame) renderPortalFrame(portalProgress, 'high');
        });
      };

      facadeImg.src = facadeSrc;
      roiImg.src = roiSrc;

      window.addEventListener(
        'resize',
        () => {
          if (renderPortalFrame) renderPortalFrame(portalProgress, 'high');
        },
        { passive: true }
      );

      if (facadeSection && facadePin && !prefersReducedMotion) {
        const state = { progress: 0 };
        const portalTl = gsap.timeline({
          scrollTrigger: {
            trigger: facadeSection,
            start: 'top top',
            end: '+=130%',
            pin: facadePin,
            scrub: 0.24,
            invalidateOnRefresh: true,
            onEnter: () => setActiveStop(0, 'G', 'Quảng Trường Đại Lộ & Mặt Tiền Kính', '0.0m'),
            onEnterBack: () => setActiveStop(0, 'G', 'Quảng Trường Đại Lộ & Mặt Tiền Kính', '0.0m'),
          },
        });

        portalTl.to(
          state,
          {
            progress: 1,
            duration: 1,
            ease: 'none',
            onUpdate: () => {
              portalProgress = state.progress;
              if (renderPortalFrame) {
                renderPortalFrame(portalProgress, 'medium');
                if (settleTimer) clearTimeout(settleTimer);
                settleTimer = setTimeout(() => {
                  if (renderPortalFrame) renderPortalFrame(portalProgress, 'high');
                }, 90);
              }
            },
          },
          0
        );

        if (facadeCopy) {
          portalTl.to(facadeCopy, { y: -42, opacity: 0, duration: 0.36, ease: 'power2.in' }, 0);
        }
      }
    }

    // 3B. Global Elevator Shaft Cabin & Continuous Meter (+0.0m -> +22.5m)
    ScrollTrigger.create({
      start: 0,
      end: 'max',
      onUpdate: (self) => {
        const p = Math.max(0, Math.min(1, self.progress));
        const pct = (p * 100).toFixed(1) + '%';
        if (fillEl) fillEl.style.height = pct;
        if (cabinEl) cabinEl.style.top = pct;
        if (meterEl) {
          const meters = (p * maxElevMeters).toFixed(1);
          meterEl.textContent = '+' + meters + 'm';
        }
      },
    });

    // 3C. Per-Floor Parallax Windows, Travertine Slabs & Active Floor Sync (1F -> 6F)
    document.querySelectorAll('[data-ptb-floor]').forEach((floorEl) => {
      const num = Number(floorEl.getAttribute('data-ptb-floor'));
      const code = floorEl.getAttribute('data-floor-code') || (num + 'F');
      const name = floorEl.getAttribute('data-floor-name') || '';
      const elev = floorEl.getAttribute('data-floor-elev') || '+0.0m';

      ScrollTrigger.create({
        trigger: floorEl,
        start: 'top 52%',
        end: 'bottom 48%',
        onEnter: () => setActiveStop(num, code, name, elev),
        onEnterBack: () => setActiveStop(num, code, name, elev),
      });

      if (prefersReducedMotion) return;

      const parallaxMedia = floorEl.querySelector('[data-ptb-parallax]');
      const windowEl = floorEl.querySelector('[data-ptb-window]');
      const slabLine = floorEl.querySelector('.ptb-slab__line');

      if (parallaxMedia && windowEl) {
        gsap.fromTo(
          parallaxMedia,
          { yPercent: -3.0 },
          {
            yPercent: 3.0,
            ease: 'none',
            scrollTrigger: {
              trigger: windowEl,
              start: 'top bottom',
              end: 'bottom top',
              scrub: true,
              invalidateOnRefresh: true,
            },
          }
        );

        if (window.matchMedia('(pointer: fine)').matches) {
          const imgEl = parallaxMedia.querySelector('img');
          if (imgEl) {
            const xTo = gsap.quickTo(imgEl, 'x', { duration: 0.5, ease: 'power3.out' });
            const yTo = gsap.quickTo(imgEl, 'y', { duration: 0.5, ease: 'power3.out' });
            windowEl.addEventListener('pointermove', (ev) => {
              const rect = windowEl.getBoundingClientRect();
              const nx = (ev.clientX - rect.left) / rect.width - 0.5;
              const ny = (ev.clientY - rect.top) / rect.height - 0.5;
              xTo(-nx * 14);
              yTo(-ny * 9);
            });
            windowEl.addEventListener('pointerleave', () => {
              xTo(0);
              yTo(0);
            });
          }
        }
      }

      if (slabLine) {
        gsap.fromTo(
          slabLine,
          { scaleX: 0.15 },
          {
            scaleX: 1,
            duration: 0.7,
            ease: 'power2.out',
            scrollTrigger: {
              trigger: floorEl,
              start: 'top 82%',
              toggleActions: 'play none none reverse',
            },
          }
        );
      }
    });

    window.addEventListener('load', () => {
      ScrollTrigger.refresh();
    });
  }

  const activeFloorGalleryKey = new Map();
  floors.forEach((fl) => activeFloorGalleryKey.set(Number(fl.num), 'floor-' + fl.num));

  function swapFloorScenePlate(floorNum, hotspot) {
    if (!hotspot || !hotspot.scenePlate) return;
    const floorEl = document.getElementById('ptb-floor-' + floorNum);
    if (!floorEl) return;

    if (hotspot.galleryKey) {
      activeFloorGalleryKey.set(Number(floorNum), String(hotspot.galleryKey));
      floorEl.querySelectorAll('[data-ptb-scene-key]').forEach((card) => {
        card.classList.toggle('is-active', card.getAttribute('data-ptb-scene-key') === hotspot.galleryKey);
      });
    }

    const titleEl = floorEl.querySelector(`[data-ptb-room-title="${floorNum}"]`);
    if (titleEl && hotspot.sceneTitle) {
      titleEl.textContent = hotspot.sceneTitle;
    }

    const imgEl = floorEl.querySelector('[data-ptb-parallax] img');
    if (!imgEl) return;
    const curAttr = imgEl.getAttribute('src') || '';
    if (curAttr === hotspot.scenePlate) return;

    const pre = new Image();
    pre.decoding = 'async';
    imgEl.classList.add('is-swapping-scene');
    const commitSwap = () => {
      imgEl.setAttribute('src', hotspot.scenePlate);
      if (hotspot.sceneTitle) imgEl.setAttribute('alt', hotspot.sceneTitle);
      requestAnimationFrame(() => imgEl.classList.remove('is-swapping-scene'));
    };
    pre.onload = commitSwap;
    pre.onerror = commitSwap;
    pre.src = hotspot.scenePlate;
  }

  // 4. INTERACTIVE SHELF HOTSPOTS, ZONE PILLS & SUB-SHELF FILTER TABS
  function selectHotspot(hsId) {
    const entry = hotspotMap.get(String(hsId));
    if (!entry) return;
    const { floorNum, hotspot } = entry;

    swapFloorScenePlate(floorNum, hotspot);

    document.querySelectorAll(`[data-ptb-pin][data-floor-num="${floorNum}"]`).forEach((pin) => {
      const active = pin.getAttribute('data-ptb-pin') === hsId;
      pin.classList.toggle('is-active', active);
      pin.setAttribute('aria-expanded', active ? 'true' : 'false');
    });

    document.querySelectorAll(`[data-ptb-zone-btn][data-floor-num="${floorNum}"]`).forEach((pill) => {
      pill.classList.toggle('is-active', pill.getAttribute('data-ptb-zone-btn') === hsId);
    });

    const inspector = document.querySelector(`[data-ptb-inspector="${floorNum}"]`);
    if (!inspector) return;

    inspector.classList.remove('is-collapsed');
    const toggleBtn = inspector.querySelector('[data-ptb-ins-collapse]');
    if (toggleBtn) toggleBtn.textContent = 'Thu gọn';

    const zoneEl = inspector.querySelector('[data-ptb-ins-zone]');
    const labelEl = inspector.querySelector('[data-ptb-ins-label]');
    const noteEl = inspector.querySelector('[data-ptb-ins-note]');
    const listEl = inspector.querySelector('[data-ptb-ins-list]');

    if (zoneEl) zoneEl.textContent = hotspot.zone || '';
    if (labelEl) labelEl.textContent = hotspot.label || '';
    if (noteEl) noteEl.textContent = hotspot.note || '';

    if (listEl && window.SachHayCafe6F && window.SachHayCafe6F.renderHotspotPanel(hotspot, listEl)) {
      return;
    }

    if (listEl && Array.isArray(hotspot.books)) {
      listEl.innerHTML = hotspot.books
        .map(
          (hb) => `
          <article class="ptb-mini-book">
            <a href="${escapeHtml(hb.url)}" class="ptb-mini-book__thumb">
              <img src="${escapeHtml(hb.cover)}" alt="${escapeHtml(hb.title)}" width="64" height="90" loading="eager" decoding="async">
            </a>
            <div class="ptb-mini-book__info">
              <span class="ptb-mini-book__pub">${escapeHtml(hb.publisher)} · Còn ${Number(hb.stock) || 0}</span>
              <a href="${escapeHtml(hb.url)}" class="ptb-mini-book__title">${escapeHtml(hb.title)}</a>
              <div class="ptb-mini-book__foot">
                <strong class="ptb-mini-book__price">${escapeHtml(formatVnd(hb.price))}</strong>
                <button type="button" class="ptb-buy-btn" data-ptb-add-cart="${escapeHtml(hb.id)}">+ Thêm giỏ</button>
              </div>
            </div>
          </article>`
        )
        .join('');
    }
  }

  function renderBookCardHtml(bk) {
    const isSquare = bk.categoryName === 'Mô Hình - Đồ Chơi' || bk.categoryName === 'Văn Phòng Phẩm';
    const unitLbl = bk.unitLabel || (bk.categoryName === 'Mô Hình - Đồ Chơi' ? 'mẫu' : (bk.categoryName === 'Văn Phòng Phẩm' ? 'sản phẩm' : 'cuốn'));
    const saleBadge = Number(bk.discountPercent) > 0
      ? `<span class="ptb-book-card__sale">-${Number(bk.discountPercent)}%</span>`
      : '';
    const origPrice = Number(bk.originalPrice) > Number(bk.price)
      ? `<s>${escapeHtml(formatVnd(bk.originalPrice))}</s>`
      : '';
    return `
      <article class="ptb-book-card${isSquare ? ' ptb-book-card--product' : ''}" data-ptb-card>
        <a href="${escapeHtml(bk.url)}" class="ptb-book-card__media">
          ${saleBadge}
          <img src="${escapeHtml(bk.cover)}" alt="${escapeHtml(bk.title)}" width="180" height="252" loading="lazy" decoding="async">
        </a>
        <div class="ptb-book-card__body">
          <div class="ptb-book-card__meta">
            <span>${escapeHtml(bk.publisher)}</span>
            <em>Còn ${Number(bk.stock) || 0} ${escapeHtml(unitLbl)}</em>
          </div>
          <a href="${escapeHtml(bk.url)}" class="ptb-book-card__title">${escapeHtml(bk.title)}</a>
          <p class="ptb-book-card__author">${escapeHtml(bk.author)}</p>
          <div class="ptb-book-card__price-row">
            <strong>${escapeHtml(formatVnd(bk.price))}</strong>
            ${origPrice}
          </div>
          <div class="ptb-book-card__btns">
            <a href="${escapeHtml(bk.url)}" class="ptb-card-detail">Chi tiết</a>
            <button type="button" class="ptb-buy-btn ptb-buy-btn--full" data-ptb-add-cart="${escapeHtml(bk.id)}">+ Thêm vào giỏ</button>
          </div>
        </div>
      </article>`;
  }

  function selectSubShelf(subId) {
    const entry = subShelfMap.get(String(subId));
    if (!entry) return;
    const { floorNum, subShelf } = entry;

    document.querySelectorAll(`[data-ptb-subshelf][data-floor-num="${floorNum}"]`).forEach((btn) => {
      btn.classList.toggle('is-active', btn.getAttribute('data-ptb-subshelf') === subId);
    });

    const gridEl = document.querySelector(`[data-ptb-book-grid="${floorNum}"]`);
    if (gridEl && Array.isArray(subShelf.books)) {
      gridEl.innerHTML = subShelf.books.map(renderBookCardHtml).join('');
      if (hasGsap) window.ScrollTrigger.refresh();
    }
  }

  // 5. 6F ROOFTOP BARISTA BOOK & COFFEE PAIRING
  let activePairing = cafePairings[0] || null;
  function selectCafePairing(pairId) {
    const pair = cafePairings.find((p) => p.id === pairId);
    if (!pair) return;
    activePairing = pair;

    document.querySelectorAll('[data-ptb-cafe-tab]').forEach((tab) => {
      tab.classList.toggle('is-active', tab.getAttribute('data-ptb-cafe-tab') === pairId);
    });

    const drinkEl = document.querySelector('[data-ptb-cafe-drink]');
    const aromaEl = document.querySelector('[data-ptb-cafe-aroma]');
    const booksEl = document.querySelector('[data-ptb-cafe-books]');

    if (drinkEl) drinkEl.textContent = pair.drink || '';
    if (aromaEl) aromaEl.textContent = pair.aroma || '';
    if (booksEl && Array.isArray(pair.books)) {
      booksEl.innerHTML = pair.books
        .map(
          (cb) => `
          <article class="ptb-cafe-book">
            <a href="${escapeHtml(cb.url)}" class="ptb-cafe-book__img">
              <img src="${escapeHtml(cb.cover)}" alt="${escapeHtml(cb.title)}" width="92" height="130" loading="lazy" decoding="async">
            </a>
            <div class="ptb-cafe-book__body">
              <span>${escapeHtml(cb.categoryName)} · ${escapeHtml(cb.publisher)}</span>
              <a href="${escapeHtml(cb.url)}">${escapeHtml(cb.title)}</a>
              <p>${escapeHtml(cb.author)}</p>
              <div class="ptb-cafe-book__row">
                <strong>${escapeHtml(formatVnd(cb.price))}</strong>
                <button type="button" class="ptb-buy-btn" data-ptb-add-cart="${escapeHtml(cb.id)}">+ Thêm giỏ</button>
              </div>
            </div>
          </article>`
        )
        .join('');
    }
  }

  // 6. ARCHITECTURAL 6-STORY CUTAWAY MODAL
  const modalEl = document.querySelector('[data-ptb-modal]');
  function openCutawayModal() {
    if (!modalEl) return;
    modalEl.hidden = false;
    if (lenis) lenis.stop();
  }

  function closeCutawayModal() {
    if (!modalEl) return;
    modalEl.hidden = true;
    if (lenis) lenis.start();
  }

  function selectCutawayFloor(floorNum) {
    const fl = floorMap.get(Number(floorNum));
    if (!fl) return;

    document.querySelectorAll('[data-ptb-cutaway-floor]').forEach((band) => {
      band.classList.toggle('is-selected', Number(band.getAttribute('data-ptb-cutaway-floor')) === Number(floorNum));
    });

    const q = (sel) => document.querySelector(sel);
    if (q('[data-ptb-dos-kicker]')) q('[data-ptb-dos-kicker]').textContent = fl.kicker || '';
    if (q('[data-ptb-dos-title]')) q('[data-ptb-dos-title]').textContent = fl.title || '';
    if (q('[data-ptb-dos-desc]')) q('[data-ptb-dos-desc]').textContent = fl.subtitle || '';
    if (q('[data-ptb-dos-elev]')) q('[data-ptb-dos-elev]').textContent = fl.elevation || '';
    if (q('[data-ptb-dos-area]')) q('[data-ptb-dos-area]').textContent = fl.area || '';
    if (q('[data-ptb-dos-kelvin]')) q('[data-ptb-dos-kelvin]').textContent = fl.kelvin || '';
    if (q('[data-ptb-dos-stock]')) {
      q('[data-ptb-dos-stock]').textContent =
        Number(fl.skuCount || 0).toLocaleString('vi-VN') +
        ' ' +
        (fl.stockNoun || 'đầu sách') +
        ' (' +
        Number(fl.stockUnits || 0).toLocaleString('vi-VN') +
        ' ' +
        (fl.unitNoun || 'cuốn') +
        ')';
    }
    const goBtn = q('[data-ptb-dos-go]');
    if (goBtn) goBtn.setAttribute('data-ptb-dos-go', String(fl.num));
    const catLink = q('[data-ptb-dos-cat]');
    if (catLink) catLink.setAttribute('href', fl.categoryUrl || '/books');
  }

  // 6B. INTERACTIVE 4K & PRODUCT IMAGE ZOOM LIGHTBOX (WHEEL / DOUBLE-CLICK / DRAG-PAN TO 500%)
  const zboxEl = document.querySelector('[data-ptb-zbox]');
  const zboxStage = document.querySelector('[data-ptb-zbox-stage]');
  const zboxImg = document.querySelector('[data-ptb-zbox-img]');
  const zboxTitle = document.querySelector('[data-ptb-zbox-title]');
  const zboxBadge = document.querySelector('[data-ptb-zbox-badge]');
  const zboxPct = document.querySelector('[data-ptb-zbox-pct]');
  const zboxPrev = document.querySelector('[data-ptb-zbox-nav="-1"]');
  const zboxNext = document.querySelector('[data-ptb-zbox-nav="1"]');
  const zboxProd = document.querySelector('[data-ptb-zbox-prod]');
  const zboxProdSub = document.querySelector('[data-ptb-zbox-prod-sub]');
  const zboxProdPrice = document.querySelector('[data-ptb-zbox-prod-price]');
  const zboxProdLink = document.querySelector('[data-ptb-zbox-prod-link]');
  const zboxProdBuy = document.querySelector('[data-ptb-zbox-prod-buy]');
  const zboxStrip = document.querySelector('[data-ptb-zbox-strip]');

  const roomGallery = [
    {
      key: 'facade',
      badge: '4K UHD · MẶT TIỀN',
      short: 'G · Mặt Tiền 6 Tầng',
      title: 'Quảng Trường & Mặt Tiền Kính Khung Đồng 6 Tầng (3840×2160)',
      src: String(payload.facadePlate || '/building/plates/facade.webp?v=8'),
    },
    ...floors.flatMap((fl) => {
      const baseEntry = {
        key: 'floor-' + fl.num,
        badge: '4K UHD · ' + (fl.code || fl.num + 'F'),
        short: (fl.code || fl.num + 'F') + ' · ' + (fl.shortTitle || ''),
        title: (fl.code || '') + ' — ' + (fl.title || ''),
        src: String(fl.plate || ''),
      };
      if (!Array.isArray(fl.scenes) || fl.scenes.length <= 1) {
        return [baseEntry];
      }
      const extraScenes = fl.scenes
        .filter((sc) => sc && sc.key && sc.key !== 'floor-' + fl.num)
        .map((sc) => ({
          key: String(sc.key),
          badge: '4K UHD · ' + (fl.code || fl.num + 'F') + ' · ' + (sc.badge || ''),
          short: (fl.code || fl.num + 'F') + ' · ' + (sc.title || ''),
          title: (fl.code || '') + ' — ' + (sc.title || ''),
          src: String(sc.plate || ''),
        }));
      return [baseEntry, ...extraScenes];
    }),
    {
      key: 'cutaway',
      badge: '4K UHD · MẶT CẮT',
      short: 'Mặt Cắt 6 Tầng',
      title: 'Sơ Đồ Mặt Cắt Kiến Trúc Đứng 6 Tầng Nhà Sách Phúc Thịnh',
      src: String(payload.cutawayPlate || '/building/plates/cutaway.webp?v=8'),
    },
  ];

  let zScale = 1;
  let zTx = 0;
  let zTy = 0;
  let zRoomIdx = -1;
  let zDragging = false;
  let zMoved = false;
  let zStartX = 0;
  let zStartY = 0;
  let zOriginTx = 0;
  let zOriginTy = 0;

  function clampZoomTransform() {
    if (!zboxStage) return;
    if (zScale <= 1.01) {
      zScale = 1;
      zTx = 0;
      zTy = 0;
    } else {
      const maxPanX = (zboxStage.clientWidth * (zScale - 1)) * 0.52;
      const maxPanY = (zboxStage.clientHeight * (zScale - 1)) * 0.52;
      zTx = Math.max(-maxPanX, Math.min(maxPanX, zTx));
      zTy = Math.max(-maxPanY, Math.min(maxPanY, zTy));
    }
  }

  function applyZoomTransform() {
    clampZoomTransform();
    if (zboxImg) {
      zboxImg.style.transform = `translate3d(${zTx.toFixed(1)}px, ${zTy.toFixed(1)}px, 0) scale(${zScale.toFixed(3)})`;
    }
    if (zboxPct) {
      zboxPct.textContent = Math.round(zScale * 100) + '%';
    }
    if (zboxStage) {
      zboxStage.classList.toggle('is-zoomed', zScale > 1.01);
    }
  }

  function zoomAroundPoint(nextScale, clientX, clientY) {
    const clamped = Math.max(1, Math.min(5, nextScale));
    if (zboxStage && typeof clientX === 'number' && typeof clientY === 'number' && clamped > 1) {
      const rect = zboxStage.getBoundingClientRect();
      const ox = clientX - (rect.left + rect.width * 0.5);
      const oy = clientY - (rect.top + rect.height * 0.5);
      const ratio = clamped / zScale;
      zTx = ox - (ox - zTx) * ratio;
      zTy = oy - (oy - zTy) * ratio;
    }
    zScale = clamped;
    applyZoomTransform();
  }

  function renderRoomStrip() {
    if (!zboxStrip) return;
    zboxStrip.innerHTML = roomGallery
      .map(
        (rm, idx) => `
        <button type="button" class="ptb-zbox__thumb${idx === zRoomIdx ? ' is-active' : ''}" data-ptb-zbox-room="${idx}">
          <img src="${escapeHtml(rm.src)}" alt="" width="34" height="22" loading="lazy" decoding="async">
          <span>${escapeHtml(rm.short)}</span>
        </button>`
      )
      .join('');
  }

  function openRoomZoomByIndex(idx) {
    if (!zboxEl || !zboxImg) return;
    const total = roomGallery.length;
    zRoomIdx = ((idx % total) + total) % total;
    const rm = roomGallery[zRoomIdx];

    zScale = 1;
    zTx = 0;
    zTy = 0;
    zboxImg.src = rm.src;
    zboxImg.alt = rm.title;
    if (zboxBadge) zboxBadge.textContent = rm.badge;
    if (zboxTitle) zboxTitle.textContent = rm.title;
    if (zboxPrev) zboxPrev.hidden = false;
    if (zboxNext) zboxNext.hidden = false;
    if (zboxProd) zboxProd.hidden = true;
    if (zboxStrip) {
      zboxStrip.hidden = false;
      renderRoomStrip();
    }
    applyZoomTransform();
    zboxEl.hidden = false;
    if (lenis) lenis.stop();
  }

  function openProductZoom(item, fallbackImgSrc, fallbackTitle, fallbackHref) {
    if (!zboxEl || !zboxImg) return;
    zRoomIdx = -1;
    zScale = 1;
    zTx = 0;
    zTy = 0;

    const src = (item && item.cover) || fallbackImgSrc || '';
    const title = (item && item.title) || fallbackTitle || 'Hình ảnh sản phẩm';
    const url = (item && item.url) || fallbackHref || '/books';

    zboxImg.src = src;
    zboxImg.alt = title;
    if (zboxBadge) zboxBadge.textContent = (item && item.categoryName) ? item.categoryName.toUpperCase() : 'SẢN PHẨM CHÍNH HÃNG';
    if (zboxTitle) zboxTitle.textContent = title;
    if (zboxPrev) zboxPrev.hidden = true;
    if (zboxNext) zboxNext.hidden = true;
    if (zboxStrip) zboxStrip.hidden = true;

    if (zboxProd) {
      zboxProd.hidden = false;
      if (zboxProdSub) {
        zboxProdSub.textContent = item
          ? `${item.publisher} · Còn ${Number(item.stock) || 0} ${item.unitLabel || 'sản phẩm'}`
          : 'Phân phối chính hãng Nhà sách Phúc Thịnh';
      }
      if (zboxProdPrice) {
        zboxProdPrice.textContent = item ? formatVnd(item.price) : '';
      }
      if (zboxProdLink) zboxProdLink.setAttribute('href', url);
      if (zboxProdBuy) {
        if (item && item.id) {
          zboxProdBuy.hidden = false;
          zboxProdBuy.setAttribute('data-ptb-add-cart', String(item.id));
        } else {
          zboxProdBuy.hidden = true;
        }
      }
    }

    applyZoomTransform();
    zboxEl.hidden = false;
    if (lenis) lenis.stop();
  }

  function closeZoomLightbox() {
    if (!zboxEl) return;
    zboxEl.hidden = true;
    if (modalEl && !modalEl.hidden) {
      // Keep lenis paused if cutaway modal underneath is still open
      return;
    }
    if (lenis) lenis.start();
  }

  if (zboxStage) {
    zboxStage.addEventListener(
      'wheel',
      (ev) => {
        if (!zboxEl || zboxEl.hidden) return;
        ev.preventDefault();
        const factor = ev.deltaY < 0 ? 1.2 : 1 / 1.2;
        zoomAroundPoint(zScale * factor, ev.clientX, ev.clientY);
      },
      { passive: false }
    );

    zboxStage.addEventListener('pointerdown', (ev) => {
      if (ev.target instanceof Element && ev.target.closest('[data-ptb-zbox-nav]')) return;
      if (ev.button !== 0) return;
      zDragging = true;
      zMoved = false;
      zStartX = ev.clientX;
      zStartY = ev.clientY;
      zOriginTx = zTx;
      zOriginTy = zTy;
      if (zScale > 1.01) {
        zboxStage.classList.add('is-dragging');
      }
      try {
        zboxStage.setPointerCapture(ev.pointerId);
      } catch (_) {}
    });

    zboxStage.addEventListener('pointermove', (ev) => {
      if (!zDragging) return;
      const dx = ev.clientX - zStartX;
      const dy = ev.clientY - zStartY;
      if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
        zMoved = true;
      }
      if (zScale > 1.01 && zMoved) {
        zTx = zOriginTx + dx;
        zTy = zOriginTy + dy;
        applyZoomTransform();
      }
    });

    const endPointer = (ev) => {
      if (!zDragging) return;
      zDragging = false;
      zboxStage.classList.remove('is-dragging');
      try {
        zboxStage.releasePointerCapture(ev.pointerId);
      } catch (_) {}
      // Clean single-click toggles 1x <-> 2.25x zoom centered directly on click spot!
      if (!zMoved && !(ev.target instanceof Element && ev.target.closest('[data-ptb-zbox-nav]'))) {
        if (zScale < 1.35) {
          zoomAroundPoint(2.25, ev.clientX, ev.clientY);
        } else {
          zoomAroundPoint(1);
        }
      }
    };

    zboxStage.addEventListener('pointerup', endPointer);
    zboxStage.addEventListener('pointercancel', endPointer);
  }

  // 7. UNIFIED EVENT DELEGATION
  document.addEventListener('click', async (ev) => {
    const target = ev.target instanceof Element ? ev.target : null;
    if (!target) return;

    // Lightbox controls & triggers
    if (target.closest('[data-ptb-zbox-close]')) {
      closeZoomLightbox();
      return;
    }
    const zStepBtn = target.closest('[data-ptb-zbox-step]');
    if (zStepBtn) {
      const delta = Number(zStepBtn.getAttribute('data-ptb-zbox-step') || '0');
      zoomAroundPoint(zScale + delta);
      return;
    }
    const zPresetBtn = target.closest('[data-ptb-zbox-preset]');
    if (zPresetBtn) {
      zoomAroundPoint(Number(zPresetBtn.getAttribute('data-ptb-zbox-preset') || '2.25'));
      return;
    }
    if (target.closest('[data-ptb-zbox-reset]')) {
      zoomAroundPoint(1);
      return;
    }
    const zNavBtn = target.closest('[data-ptb-zbox-nav]');
    if (zNavBtn && zRoomIdx >= 0) {
      openRoomZoomByIndex(zRoomIdx + Number(zNavBtn.getAttribute('data-ptb-zbox-nav') || '1'));
      return;
    }
    const zRoomThumb = target.closest('[data-ptb-zbox-room]');
    if (zRoomThumb) {
      openRoomZoomByIndex(Number(zRoomThumb.getAttribute('data-ptb-zbox-room') || '0'));
      return;
    }

    const zoomRoomBtn = target.closest('[data-ptb-zoom-room]');
    if (zoomRoomBtn) {
      const fNum = Number(zoomRoomBtn.getAttribute('data-ptb-zoom-room') || '1');
      const targetKey = activeFloorGalleryKey.get(fNum) || ('floor-' + fNum);
      const idx = roomGallery.findIndex((r) => r.key === targetKey);
      openRoomZoomByIndex(idx >= 0 ? idx : 1);
      return;
    }

    // Clicking directly on a 4K architectural floor photograph (outside pins & plaque) zooms that floor!
    const clickedWindow = target.closest('[data-ptb-window]');
    if (clickedWindow && !target.closest('[data-ptb-pin]') && !target.closest('.ptb-room-plaque')) {
      const floorSec = clickedWindow.closest('[data-ptb-floor]');
      const fNum = Number(floorSec?.getAttribute('data-ptb-floor') || '1');
      const targetKey = activeFloorGalleryKey.get(fNum) || ('floor-' + fNum);
      const idx = roomGallery.findIndex((r) => r.key === targetKey);
      openRoomZoomByIndex(idx >= 0 ? idx : 1);
      return;
    }

    // Clicking directly on the 6-story exterior facade background (outside hero card) zooms the 4K facade!
    if (target.closest('[data-ptb-facade-viewport]')) {
      openRoomZoomByIndex(0);
      return;
    }

    // Clicking any product image (.ptb-book-card__media, .ptb-mini-book__thumb, .ptb-cafe-book__img) opens high-res zoom!
    const prodImgAnchor = target.closest('.ptb-book-card__media, .ptb-mini-book__thumb, .ptb-cafe-book__img');
    if (prodImgAnchor) {
      ev.preventDefault();
      const href = prodImgAnchor.getAttribute('href') || '';
      const imgEl = prodImgAnchor.querySelector('img');
      const cardEl = prodImgAnchor.closest('[data-ptb-card], .ptb-mini-book, .ptb-cafe-book');
      const buyBtnInCard = cardEl ? cardEl.querySelector('[data-ptb-add-cart]') : null;
      const itemId = buyBtnInCard ? buyBtnInCard.getAttribute('data-ptb-add-cart') : '';
      const matched = (itemId && productById.get(String(itemId))) || productByUrl.get(href) || null;
      openProductZoom(matched, imgEl?.getAttribute('src') || '', imgEl?.getAttribute('alt') || '', href);
      return;
    }

    const jumpBtn = target.closest('[data-ptb-jump]');
    if (jumpBtn) {
      ev.preventDefault();
      scrollToTarget(jumpBtn.getAttribute('data-ptb-jump') || '#ptb-floor-1');
      return;
    }

    const pinBtn = target.closest('[data-ptb-pin]');
    if (pinBtn) {
      selectHotspot(pinBtn.getAttribute('data-ptb-pin') || '');
      return;
    }

    const zoneBtn = target.closest('[data-ptb-zone-btn]');
    if (zoneBtn) {
      selectHotspot(zoneBtn.getAttribute('data-ptb-zone-btn') || '');
      return;
    }

    const subShelfBtn = target.closest('[data-ptb-subshelf]');
    if (subShelfBtn) {
      selectSubShelf(subShelfBtn.getAttribute('data-ptb-subshelf') || '');
      return;
    }

    const collapseBtn = target.closest('[data-ptb-ins-collapse]');
    if (collapseBtn) {
      const fNum = collapseBtn.getAttribute('data-ptb-ins-collapse');
      const ins = document.querySelector(`[data-ptb-inspector="${fNum}"]`);
      if (ins) {
        const collapsed = ins.classList.toggle('is-collapsed');
        collapseBtn.textContent = collapsed ? 'Mở kệ' : 'Thu gọn';
      }
      return;
    }

    const lightBtn = target.closest('[data-ptb-lighting-toggle]');
    if (lightBtn && appEl) {
      const next = appEl.getAttribute('data-lighting') === 'warm' ? 'day' : 'warm';
      appEl.setAttribute('data-lighting', next);
      lightBtn.setAttribute('aria-pressed', next === 'warm' ? 'true' : 'false');
      const iconEl = lightBtn.querySelector('[data-ptb-lighting-icon]');
      const labelEl = lightBtn.querySelector('[data-ptb-lighting-label]');
      if (iconEl) iconEl.textContent = next === 'warm' ? '🌆' : '☀️';
      if (labelEl) labelEl.textContent = next === 'warm' ? 'Đèn ấm 2700K' : 'Nắng tự nhiên';
      return;
    }

    const openModalBtn = target.closest('[data-ptb-open-cutaway]');
    if (openModalBtn) {
      openCutawayModal();
      return;
    }

    const closeModalBtn = target.closest('[data-ptb-close-cutaway]');
    if (closeModalBtn) {
      closeCutawayModal();
      return;
    }

    const cutawayFloorBtn = target.closest('[data-ptb-cutaway-floor]');
    if (cutawayFloorBtn) {
      selectCutawayFloor(Number(cutawayFloorBtn.getAttribute('data-ptb-cutaway-floor')));
      return;
    }

    const dosGoBtn = target.closest('[data-ptb-dos-go]');
    if (dosGoBtn) {
      const fNum = Number(dosGoBtn.getAttribute('data-ptb-dos-go') || '1');
      closeCutawayModal();
      setTimeout(() => scrollToTarget('#ptb-floor-' + fNum), 60);
      return;
    }

    const cafeTab = target.closest('[data-ptb-cafe-tab]');
    if (cafeTab) {
      selectCafePairing(cafeTab.getAttribute('data-ptb-cafe-tab') || '');
      return;
    }

    const comboBtn = target.closest('[data-ptb-add-combo]');
    if (comboBtn && activePairing && Array.isArray(activePairing.books)) {
      comboBtn.disabled = true;
      const origTxt = comboBtn.textContent;
      comboBtn.textContent = 'Đang thêm bộ đôi...';
      try {
        for (const b of activePairing.books) {
          await addBookToCart(b.id, 1);
        }
        showToast('Đã thêm trọn bộ đôi tầng thượng vào giỏ hàng!');
      } catch (_) {
        showToast('Không thể thêm vào giỏ, thử lại ngay.');
      } finally {
        comboBtn.disabled = false;
        comboBtn.textContent = origTxt;
      }
      return;
    }

    const buyBtn = target.closest('[data-ptb-add-cart]');
    if (buyBtn) {
      const bookId = buyBtn.getAttribute('data-ptb-add-cart');
      if (!bookId) return;
      buyBtn.disabled = true;
      const prev = buyBtn.textContent;
      buyBtn.textContent = '✓ Đã thêm';
      try {
        await addBookToCart(bookId, 1);
        showToast('Đã thêm sản phẩm vào giỏ hàng Nhà sách Phúc Thịnh!');
      } catch (_) {
        buyBtn.textContent = 'Thử lại';
        showToast('Lỗi kết nối giỏ hàng, thử lại ngay.');
      } finally {
        setTimeout(() => {
          buyBtn.disabled = false;
          buyBtn.textContent = prev;
        }, 1050);
      }
    }
  });

  document.querySelectorAll('[data-ptb-cutaway-floor]').forEach((band) => {
    band.addEventListener('pointerenter', () => {
      selectCutawayFloor(Number(band.getAttribute('data-ptb-cutaway-floor')));
    });
  });

  // Keyboard shortcuts: Escape closes lightbox/modal; +/-/0 zooms; arrows switch room; keys 1..6 ride elevator
  document.addEventListener('keydown', (ev) => {
    if (zboxEl && !zboxEl.hidden) {
      if (ev.key === 'Escape') {
        closeZoomLightbox();
      } else if (ev.key === '+' || ev.key === '=') {
        zoomAroundPoint(zScale + 0.4);
      } else if (ev.key === '-' || ev.key === '_') {
        zoomAroundPoint(zScale - 0.4);
      } else if (ev.key === '0') {
        zoomAroundPoint(1);
      } else if (ev.key === 'ArrowRight' && zRoomIdx >= 0) {
        openRoomZoomByIndex(zRoomIdx + 1);
      } else if (ev.key === 'ArrowLeft' && zRoomIdx >= 0) {
        openRoomZoomByIndex(zRoomIdx - 1);
      }
      return;
    }
    if (ev.key === 'Escape' && modalEl && !modalEl.hidden) {
      closeCutawayModal();
      return;
    }
    const tag = (ev.target && ev.target.tagName) ? ev.target.tagName.toLowerCase() : '';
    if (tag === 'input' || tag === 'textarea' || tag === 'select' || ev.ctrlKey || ev.metaKey || ev.altKey) {
      return;
    }
    if (modalEl && !modalEl.hidden) return;
    if (ev.key >= '1' && ev.key <= '6') {
      scrollToTarget('#ptb-floor-' + ev.key);
    } else if (ev.key === '0') {
      scrollToTarget('#ptb-facade');
    }
  });

  // 8. SUBTLE GOLDEN-HOUR SUNBEAM DUST MOTES CANVAS ON FACADE (AUTO-PAUSES OFF-SCREEN)
  const canvas = document.getElementById('ptb-sunbeams');
  if (canvas && !prefersReducedMotion) {
    const ctx = canvas.getContext('2d');
    if (ctx) {
      let w = 0;
      let h = 0;
      let visible = true;
      const motes = Array.from({ length: 24 }, () => ({
        x: Math.random(),
        y: Math.random(),
        r: 1.2 + Math.random() * 2.2,
        vx: 0.00012 + Math.random() * 0.0002,
        vy: -0.00008 - Math.random() * 0.00016,
        a: 0.2 + Math.random() * 0.42,
      }));

      const resizeCanvas = () => {
        w = canvas.width = canvas.clientWidth || window.innerWidth;
        h = canvas.height = canvas.clientHeight || window.innerHeight;
      };
      resizeCanvas();
      window.addEventListener('resize', resizeCanvas, { passive: true });

      if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
          visible = Boolean(entries[0]?.isIntersecting);
        });
        io.observe(canvas);
      }

      const drawMotes = () => {
        if (visible && w > 0 && h > 0) {
          ctx.clearRect(0, 0, w, h);
          for (const m of motes) {
            m.x = (m.x + m.vx) % 1;
            m.y = m.y + m.vy < 0 ? 1 : m.y + m.vy;
            ctx.beginPath();
            ctx.arc(m.x * w, m.y * h, m.r, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(255, 232, 178, ${m.a})`;
            ctx.fill();
          }
        }
        requestAnimationFrame(drawMotes);
      };
      requestAnimationFrame(drawMotes);
    }
  }
})();
