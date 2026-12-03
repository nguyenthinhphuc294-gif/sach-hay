(() => {
    const page = document.querySelector('.about-page');
    if (!page) return;

    const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    let prefersReducedMotion = motionQuery.matches;
    motionQuery.addEventListener?.('change', e => {
        prefersReducedMotion = e.matches;
    });

    // =========================================================================
    // 0. Hiệu ứng lung linh ấm áp cho khung Hero (.about-hero-split)
    //    - Vầng sáng nền thở nhẹ 5.6s
    //    - 10 ngôi sao SVG lấp lánh lệch pha + 4 hạt sáng bay chậm (còn 5 đốm ở <=640px)
    //    - Sách lơ lửng lệch pha + Parallax theo chuột (tắt ở <=640px)
    //    - Viền sáng chạy rất chậm + lấp lánh nút "Gửi tin nhắn"
    //    - Tự động tạm dừng khi khung Hero ra khỏi màn hình (IntersectionObserver)
    // =========================================================================
    const hero = page.querySelector('.about-hero-split');
    if (hero) {
        // Viền sáng mờ chạy chậm quanh khung
        const rim = document.createElement('div');
        rim.className = 'about-hero-rim';
        rim.setAttribute('aria-hidden', 'true');
        const rimSpin = document.createElement('span');
        rimSpin.className = 'about-hero-rim__spin';
        rim.appendChild(rimSpin);
        hero.prepend(rim);

        // Lớp đốm sáng SVG & hạt sáng bay chậm (pointer-events: none, nằm sau chữ)
        const ambient = document.createElement('div');
        ambient.className = 'about-hero-ambient';
        ambient.setAttribute('aria-hidden', 'true');

        const starPath = 'M12 1.5Q13.3 10.7 22.5 12Q13.3 13.3 12 22.5Q10.7 13.3 1.5 12Q10.7 10.7 12 1.5Z';
        const sparkles = [
            { x: '56%', y: '16%', sz: '14px', clr: '#efb05c', dur: '4.1s', delay: '-0.5s', mobile: true },
            { x: '91%', y: '18%', sz: '12px', clr: '#e56b77', dur: '4.8s', delay: '-2.1s', mobile: true },
            { x: '63%', y: '80%', sz: '11px', clr: '#f28b96', dur: '3.7s', delay: '-1.3s', mobile: true },
            { x: '94%', y: '74%', sz: '15px', clr: '#f3be6b', dur: '5.2s', delay: '-3.4s', mobile: true },
            { x: '12%', y: '12%', sz: '10px', clr: '#eba1a8', dur: '4.6s', delay: '-1.9s', mobile: true },
            { x: '75%', y: '11%', sz: '10px', clr: '#df5462', dur: '3.5s', delay: '-0.9s', mobile: false },
            { x: '51%', y: '52%', sz: '9px',  clr: '#f6c97e', dur: '4.4s', delay: '-2.8s', mobile: false },
            { x: '84%', y: '42%', sz: '13px', clr: '#f5be6b', dur: '5.0s', delay: '-1.6s', mobile: false },
            { x: '46%', y: '86%', sz: '10px', clr: '#e98993', dur: '3.9s', delay: '-3.8s', mobile: false },
            { x: '4%',  y: '86%', sz: '11px', clr: '#f0b86c', dur: '5.4s', delay: '-2.5s', mobile: false },
        ];

        for (const sp of sparkles) {
            const item = document.createElement('span');
            item.className = 'about-sparkle' + (sp.mobile ? '' : ' is-desktop-only');
            item.style.setProperty('--x', sp.x);
            item.style.setProperty('--y', sp.y);
            item.style.setProperty('--sz', sp.sz);
            item.style.setProperty('--clr', sp.clr);
            item.style.setProperty('--dur', sp.dur);
            item.style.setProperty('--delay', sp.delay);

            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('viewBox', '0 0 24 24');
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', starPath);
            svg.appendChild(path);
            item.appendChild(svg);
            ambient.appendChild(item);
        }

        const motes = [
            { x: '60%', y: '74%', sz: '5px', dx: '9px',  dur: '6.2s', delay: '-0.8s' },
            { x: '72%', y: '78%', sz: '6px', dx: '-8px', dur: '7.1s', delay: '-3.1s' },
            { x: '83%', y: '72%', sz: '4px', dx: '7px',  dur: '5.8s', delay: '-1.9s' },
            { x: '89%', y: '66%', sz: '5px', dx: '-6px', dur: '6.8s', delay: '-4.4s' },
        ];
        for (const mt of motes) {
            const dot = document.createElement('span');
            dot.className = 'about-mote is-desktop-only';
            dot.style.setProperty('--x', mt.x);
            dot.style.setProperty('--y', mt.y);
            dot.style.setProperty('--sz', mt.sz);
            dot.style.setProperty('--dx', mt.dx);
            dot.style.setProperty('--dur', mt.dur);
            dot.style.setProperty('--delay', mt.delay);
            ambient.appendChild(dot);
        }
        hero.prepend(ambient);

        // Lớp lấp lánh lướt qua nút "Gửi tin nhắn"
        const primaryHeroBtn = hero.querySelector('.about-btn--primary');
        if (primaryHeroBtn) {
            const shimmer = document.createElement('span');
            shimmer.className = 'about-btn-shimmer';
            shimmer.setAttribute('aria-hidden', 'true');
            primaryHeroBtn.appendChild(shimmer);
        }

        // Vầng sáng thở nhẹ phía sau chồng sách + bọc từng cuốn vào khe lơ lửng lệch pha
        const visual = hero.querySelector('.about-hero-split__visual');
        const backdropImg = hero.querySelector('.about-visual-backdrop img');
        const bookFan = hero.querySelector('.about-book-fan');
        if (visual) {
            const aura = document.createElement('div');
            aura.className = 'about-hero-aura';
            aura.setAttribute('aria-hidden', 'true');
            visual.prepend(aura);
        }

        if (bookFan) {
            const fanItems = Array.from(bookFan.querySelectorAll('.about-fan-item'));
            fanItems.forEach((linkEl, idx) => {
                const slot = document.createElement('div');
                slot.className = 'about-fan-slot about-fan-slot--' + (idx + 1);
                linkEl.parentNode.insertBefore(slot, linkEl);
                slot.appendChild(linkEl);
            });
        }

        // Parallax nhẹ trên lớp ảnh nền phía sau (giữ chồng sách đứng vững để hover không bao giờ rung giật)
        let heroVisible = true;
        let targetX = 0;
        let targetY = 0;
        let curX = 0;
        let curY = 0;
        let rafId = 0;

        function stepParallax() {
            rafId = 0;
            if (!backdropImg || prefersReducedMotion || window.innerWidth <= 640 || !heroVisible) {
                if (backdropImg) backdropImg.style.transform = '';
                curX = curY = targetX = targetY = 0;
                return;
            }
            curX += (targetX - curX) * 0.08;
            curY += (targetY - curY) * 0.08;

            if (Math.abs(targetX - curX) < 0.002 && Math.abs(targetY - curY) < 0.002) {
                curX = targetX;
                curY = targetY;
            }

            if (curX === 0 && curY === 0) {
                backdropImg.style.transform = '';
            } else {
                const tx = (-curX * 5).toFixed(2);
                const ty = (-curY * 4).toFixed(2);
                backdropImg.style.transform = `translate3d(${tx}px, ${ty}px, 0) scale(1.03)`;
            }

            if (curX !== targetX || curY !== targetY) {
                rafId = window.requestAnimationFrame(stepParallax);
            }
        }

        function scheduleParallax() {
            if (!rafId) {
                rafId = window.requestAnimationFrame(stepParallax);
            }
        }

        hero.addEventListener('pointermove', e => {
            if (prefersReducedMotion || window.innerWidth <= 640 || !heroVisible) return;
            const rect = hero.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            targetX = Math.max(-1, Math.min(1, ((e.clientX - rect.left) / rect.width - 0.5) * 2));
            targetY = Math.max(-1, Math.min(1, ((e.clientY - rect.top) / rect.height - 0.5) * 2));
            scheduleParallax();
        }, { passive: true });

        hero.addEventListener('pointerleave', () => {
            targetX = 0;
            targetY = 0;
            scheduleParallax();
        }, { passive: true });

        window.addEventListener('resize', () => {
            if (window.innerWidth <= 640 && backdropImg) {
                targetX = targetY = curX = curY = 0;
                backdropImg.style.transform = '';
            }
        }, { passive: true });

        if ('IntersectionObserver' in window) {
            const heroVisibilityObserver = new IntersectionObserver(
                entries => {
                    for (const entry of entries) {
                        heroVisible = entry.isIntersecting;
                        hero.classList.toggle('is-offscreen', !heroVisible);
                        if (!heroVisible && backdropImg) {
                            targetX = targetY = curX = curY = 0;
                            backdropImg.style.transform = '';
                        }
                    }
                },
                { threshold: 0 }
            );
            heroVisibilityObserver.observe(hero);
        }
    }

    // 1. IntersectionObserver: các khối hiện dần & trượt nhẹ đúng 1 lần khi cuộn tới
    const revealTargets = Array.from(page.querySelectorAll('[data-reveal]'));
    if (!prefersReducedMotion && 'IntersectionObserver' in window && revealTargets.length > 0) {
        page.classList.add('about-reveal-ready');
        const observer = new IntersectionObserver(
            entries => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                }
            },
            { threshold: 0.08, rootMargin: '0px 0px -32px 0px' }
        );
        for (const el of revealTargets) {
            observer.observe(el);
        }
    }

    // 2. Cuộn mượt tới khu vực bản đồ / form trên cùng trang
    for (const anchor of page.querySelectorAll('a[href^="#"]')) {
        anchor.addEventListener('click', event => {
            const hash = anchor.getAttribute('href');
            if (!hash || hash.length < 2) return;
            const target = document.getElementById(hash.slice(1));
            if (!target) return;
            event.preventDefault();
            target.scrollIntoView({
                behavior: prefersReducedMotion ? 'auto' : 'smooth',
                block: 'start',
            });
            if (hash === '#support-contact') {
                const nameInput = document.getElementById('contact-name');
                if (nameInput) setTimeout(() => nameInput.focus({ preventScroll: true }), 280);
            }
        });
    }

    // 3. Nút "Sao chép email" kèm thông báo "Đã sao chép"
    const copyBtn = page.querySelector('[data-copy-email]');
    const copyToast = page.querySelector('[data-copy-toast]');
    let copyTimer = null;
    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            const email = copyBtn.getAttribute('data-copy-email') || '';
            if (!email) return;
            let copied = false;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(email);
                    copied = true;
                }
            } catch {}

            if (!copied) {
                const temp = document.createElement('input');
                temp.value = email;
                temp.style.position = 'fixed';
                temp.style.opacity = '0';
                document.body.appendChild(temp);
                temp.select();
                try {
                    copied = document.execCommand('copy');
                } catch {}
                temp.remove();
            }

            if (copyToast) {
                copyToast.textContent = copied ? 'Đã sao chép' : email;
                copyToast.hidden = false;
                clearTimeout(copyTimer);
                copyTimer = setTimeout(() => {
                    copyToast.hidden = true;
                }, 2400);
            }
        });
    }

    // 4. Kiểm tra dữ liệu & gửi biểu mẫu liên hệ tới /api/contact (giữ fallback POST /contact)
    const form = document.getElementById('about-contact-form');
    if (!form) return;

    const nameInput = form.querySelector('input[name="name"]');
    const emailInput = form.querySelector('input[name="email"]');
    const messageInput = form.querySelector('textarea[name="message"]');
    const honeypotInput = form.querySelector('input[name="website"]');
    const submitBtn = form.querySelector('[data-submit-btn]');
    const statusBox = form.querySelector('[data-form-status]');

    function setFieldError(fieldName, inputEl, message) {
        const errEl = form.querySelector('[data-error-for="' + fieldName + '"]');
        if (!errEl || !inputEl) return;
        if (message) {
            errEl.textContent = message;
            errEl.hidden = false;
            inputEl.setAttribute('aria-invalid', 'true');
        } else {
            errEl.textContent = '';
            errEl.hidden = true;
            inputEl.removeAttribute('aria-invalid');
        }
    }

    function isValidEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value);
    }

    function validateFields() {
        let firstInvalid = null;

        const nameVal = (nameInput?.value || '').trim();
        if (nameVal.length < 2) {
            setFieldError('name', nameInput, 'Bạn nhập giúp mình họ tên (ít nhất 2 ký tự) nhé.');
            firstInvalid ??= nameInput;
        } else {
            setFieldError('name', nameInput, '');
        }

        const emailVal = (emailInput?.value || '').trim();
        if (!emailVal || !isValidEmail(emailVal)) {
            setFieldError('email', emailInput, 'Email chưa đúng, bạn kiểm tra lại giúp mình nhé (ví dụ: ten@gmail.com).');
            firstInvalid ??= emailInput;
        } else {
            setFieldError('email', emailInput, '');
        }

        const msgVal = (messageInput?.value || '').trim();
        if (msgVal.length < 10) {
            setFieldError('message', messageInput, 'Nội dung chưa đủ rõ, bạn viết thêm giúp mình ít nhất 10 ký tự nhé.');
            firstInvalid ??= messageInput;
        } else {
            setFieldError('message', messageInput, '');
        }

        return firstInvalid;
    }

    for (const [, inputEl] of [['name', nameInput], ['email', emailInput], ['message', messageInput]]) {
        inputEl?.addEventListener('input', () => {
            if (inputEl.getAttribute('aria-invalid') === 'true') {
                validateFields();
            }
        });
        inputEl?.addEventListener('blur', () => {
            if (inputEl.value.trim() !== '') {
                validateFields();
            }
        });
    }

    function showFormStatus(kind, text, allowMailLink = false) {
        if (!statusBox) return;
        statusBox.className = 'about-form-status ' + (kind === 'success' ? 'is-success' : 'is-error');
        statusBox.textContent = '';
        statusBox.append(document.createTextNode(text));
        if (allowMailLink) {
            statusBox.append(document.createTextNode(' Bạn cũng có thể gửi trực tiếp tới '));
            const mail = document.createElement('a');
            mail.href = 'mailto:nguyenthinhphuc294@gmail.com';
            mail.textContent = 'nguyenthinhphuc294@gmail.com';
            statusBox.append(mail, document.createTextNode('.'));
        }
        statusBox.hidden = false;
    }

    let sending = false;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (sending) return;

        if (statusBox) statusBox.hidden = true;
        const firstInvalid = validateFields();
        if (firstInvalid) {
            firstInvalid.focus();
            return;
        }

        if (honeypotInput && honeypotInput.value.trim() !== '') {
            form.reset();
            showFormStatus('success', 'Sách Hay đã nhận tin nhắn, mình sẽ phản hồi qua email của bạn.');
            return;
        }

        sending = true;
        const originalLabel = submitBtn ? submitBtn.textContent : 'Gửi tin nhắn';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Đang gửi...';
        }

        try {
            const response = await fetch('/api/contact', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-SachHay-Request': '1',
                },
                body: JSON.stringify({
                    name: nameInput.value.trim(),
                    email: emailInput.value.trim(),
                    message: messageInput.value.trim(),
                }),
            });

            let payload = {};
            try {
                payload = await response.json();
            } catch {}

            if (!response.ok) {
                throw new Error(payload.message || 'Gửi tin nhắn chưa thành công.');
            }

            form.reset();
            setFieldError('name', nameInput, '');
            setFieldError('email', emailInput, '');
            setFieldError('message', messageInput, '');
            showFormStatus('success', 'Sách Hay đã nhận tin nhắn, mình sẽ phản hồi qua email của bạn.');
        } catch (err) {
            const reason = err instanceof Error && err.message
                ? err.message
                : 'Hiện hệ thống chưa nhận được tin nhắn.';
            showFormStatus('error', reason, true);
        } finally {
            sending = false;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalLabel;
            }
        }
    });
})();
