// Alva Resto lightweight client interactions (zero framework dependencies)
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile slide-over navigation drawer (mobile only; closes if viewport grows to desktop)
    const navToggle = document.getElementById('mobile-nav-toggle');
    const drawerRoot = document.getElementById('mobile-drawer-root');
    const drawerPanel = document.getElementById('mobile-nav-menu');

    if (navToggle && drawerRoot && drawerPanel) {
        const desktopQuery = window.matchMedia ? window.matchMedia('(min-width: 1024px)') : null;
        const DRAWER_FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';
        let drawerOpen = false;
        let drawerClosing = false;

        const finishDrawerClose = (restoreFocus) => {
            drawerRoot.hidden = true;
            drawerRoot.classList.remove('is-closing');
            drawerClosing = false;
            drawerOpen = false;
            document.documentElement.classList.remove('alva-drawer-open');
            navToggle.setAttribute('aria-expanded', 'false');
            document.removeEventListener('keydown', onDrawerKeydown, true);
            if (restoreFocus) {
                navToggle.focus();
            }
        };

        const closeDrawer = ({ immediate = false, restoreFocus = true } = {}) => {
            if (!drawerOpen || drawerClosing) {
                return;
            }
            if (immediate) {
                finishDrawerClose(restoreFocus);
                return;
            }
            drawerClosing = true;
            drawerRoot.classList.add('is-closing');
            let done = false;
            const complete = () => {
                if (!done) {
                    done = true;
                    finishDrawerClose(restoreFocus);
                }
            };
            drawerPanel.addEventListener('animationend', (event) => {
                if (event.target === drawerPanel) {
                    complete();
                }
            }, { once: true });
            window.setTimeout(complete, 320);
        };

        const openDrawer = () => {
            if (drawerOpen || (desktopQuery && desktopQuery.matches)) {
                return;
            }
            drawerOpen = true;
            drawerRoot.hidden = false;
            document.documentElement.classList.add('alva-drawer-open');
            navToggle.setAttribute('aria-expanded', 'true');
            document.addEventListener('keydown', onDrawerKeydown, true);
            const closeBtn = drawerPanel.querySelector('button[data-drawer-close]');
            window.requestAnimationFrame(() => (closeBtn || drawerPanel).focus());
        };

        function onDrawerKeydown(event) {
            if (event.key === 'Escape') {
                if (document.documentElement.classList.contains('alva-modal-open')) {
                    return; // the notification modal handles its own Escape first
                }
                event.preventDefault();
                closeDrawer();
                return;
            }
            if (event.key !== 'Tab') {
                return;
            }
            const items = Array.from(drawerPanel.querySelectorAll(DRAWER_FOCUSABLE));
            if (items.length === 0) {
                event.preventDefault();
                return;
            }
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && (document.activeElement === first || !drawerPanel.contains(document.activeElement))) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }

        navToggle.addEventListener('click', () => {
            if (drawerOpen) {
                closeDrawer();
            } else {
                openDrawer();
            }
        });

        drawerRoot.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            if (!target) {
                return;
            }
            if (target.closest('[data-drawer-close]')) {
                closeDrawer();
                return;
            }
            // Navigation links dismiss the drawer (in-page anchors keep their scroll behaviour)
            if (target.closest('a[href]')) {
                closeDrawer({ restoreFocus: false });
            }
        });

        if (desktopQuery && typeof desktopQuery.addEventListener === 'function') {
            desktopQuery.addEventListener('change', (event) => {
                if (event.matches) {
                    closeDrawer({ immediate: true, restoreFocus: false });
                }
            });
        }
    }

    // 2. Reduced-motion preference (live OS toggle aware)
    const reduceQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    let prefersReducedMotion = reduceQuery ? reduceQuery.matches : false;
    if (reduceQuery && typeof reduceQuery.addEventListener === 'function') {
        reduceQuery.addEventListener('change', (event) => {
            prefersReducedMotion = event.matches;
        });
    }

    // 3. Centered notification modal (single reusable dialog + queue)
    const svgNS = 'http://www.w3.org/2000/svg';
    const VARIANTS = {
        success: {
            iconWrap: 'bg-emerald-500/15 text-emerald-400 ring-1 ring-emerald-400/30',
            iconPath: 'M5 13l4 4L19 7',
            circle: false,
            role: 'dialog',
        },
        error: {
            iconWrap: 'bg-red-500/15 text-red-400 ring-1 ring-red-400/30',
            iconPath: 'M12 8v4m0 4h.01',
            circle: true,
            role: 'alertdialog',
        },
        info: {
            iconWrap: 'bg-amber-400/15 text-amber-400 ring-1 ring-amber-400/30',
            iconPath: 'M12 16v-4m0-4h.01',
            circle: true,
            role: 'dialog',
        },
    };
    const DEFAULT_TITLES = { success: 'Success', error: 'Notice', info: 'Update' };

    const svgIcon = (pathD, withCircle, sizeClass, strokeWidth) => {
        const svg = document.createElementNS(svgNS, 'svg');
        svg.setAttribute('class', sizeClass);
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', strokeWidth);
        svg.setAttribute('aria-hidden', 'true');
        if (withCircle) {
            const circle = document.createElementNS(svgNS, 'circle');
            circle.setAttribute('cx', '12');
            circle.setAttribute('cy', '12');
            circle.setAttribute('r', '10');
            svg.appendChild(circle);
        }
        const path = document.createElementNS(svgNS, 'path');
        path.setAttribute('stroke-linecap', 'round');
        path.setAttribute('stroke-linejoin', 'round');
        path.setAttribute('d', pathD);
        svg.appendChild(path);
        return svg;
    };

    const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])';

    let modal = null; // lazily built, then reused for every notification
    const queue = [];
    let isOpen = false;
    let isClosing = false;
    let lastFocused = null;

    const buildModal = () => {
        const root = document.createElement('div');
        root.id = 'alva-modal-root';
        root.className = 'alva-modal-root fixed inset-0 z-[80] flex items-center justify-center p-4';
        root.hidden = true;

        const backdrop = document.createElement('div');
        backdrop.className = 'alva-modal-backdrop absolute inset-0 bg-black/65 backdrop-blur-sm';
        backdrop.setAttribute('aria-hidden', 'true');

        const panel = document.createElement('div');
        panel.className = 'alva-modal-panel relative w-[calc(100%-2rem)] max-w-md max-h-[calc(100vh-2rem)] overflow-y-auto rounded-3xl bg-[#14110F] text-[#FAF5EB] border-2 border-[#F59E0B]/60 ring-1 ring-[#FBBF24]/20 shadow-[0_30px_70px_-20px_rgba(0,0,0,0.85)]';
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-modal', 'true');
        panel.setAttribute('aria-labelledby', 'alva-modal-title');
        panel.setAttribute('aria-describedby', 'alva-modal-body');

        const header = document.createElement('div');
        header.className = 'flex items-center justify-between gap-3 px-5 py-4 border-b border-[#E7DEC8]/15';

        const titleWrap = document.createElement('div');
        titleWrap.className = 'flex items-center gap-3 min-w-0';

        const iconBox = document.createElement('div');
        iconBox.className = 'w-9 h-9 rounded-xl flex items-center justify-center shrink-0';
        iconBox.setAttribute('aria-hidden', 'true');

        const title = document.createElement('h2');
        title.id = 'alva-modal-title';
        title.className = 'font-display text-lg font-bold text-[#FAF5EB] truncate';

        titleWrap.appendChild(iconBox);
        titleWrap.appendChild(title);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.setAttribute('aria-label', 'Close notification');
        closeBtn.className = 'alva-btn-press w-10 h-10 -mr-1.5 inline-flex items-center justify-center rounded-xl text-[#E7DEC8]/75 hover:text-[#FAF5EB] hover:bg-[#F59E0B]/15 shrink-0';
        closeBtn.appendChild(svgIcon('M6 18L18 6M6 6l12 12', false, 'w-5 h-5', '2.2'));

        header.appendChild(titleWrap);
        header.appendChild(closeBtn);

        const body = document.createElement('div');
        body.id = 'alva-modal-body';
        body.className = 'px-5 py-5';

        const headline = document.createElement('p');
        headline.className = 'text-base font-bold text-[#FAF5EB] leading-snug break-words';

        const detail = document.createElement('p');
        detail.className = 'mt-1.5 text-sm text-[#E7DEC8]/85 leading-relaxed break-words';

        body.appendChild(headline);
        body.appendChild(detail);

        const footer = document.createElement('div');
        footer.className = 'flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 px-5 pb-5';

        panel.appendChild(header);
        panel.appendChild(body);
        panel.appendChild(footer);
        root.appendChild(backdrop);
        root.appendChild(panel);
        document.body.appendChild(root);

        backdrop.addEventListener('click', () => closeModal());
        closeBtn.addEventListener('click', () => closeModal());

        panel.addEventListener('keydown', (event) => {
            if (event.key !== 'Tab') {
                return;
            }
            const items = Array.from(panel.querySelectorAll(FOCUSABLE));
            if (items.length === 0) {
                event.preventDefault();
                return;
            }
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });

        modal = { root, panel, iconBox, title, headline, detail, footer, closeBtn };
    };

    const makeButton = (label, primary) => {
        const el = document.createElement('button');
        el.type = 'button';
        el.className = 'alva-btn-press inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] rounded-xl text-sm font-bold ' + (primary
            ? 'bg-[#F59E0B] hover:bg-[#FBBF24] text-black'
            : 'bg-[#2C1A12]/70 hover:bg-[#2C1A12] text-[#FAF5EB] border border-[#E7DEC8]/25');
        el.textContent = label;
        return el;
    };

    const renderEntry = (entry) => {
        const type = Object.prototype.hasOwnProperty.call(VARIANTS, entry.type) ? entry.type : 'info';
        const cfg = VARIANTS[type];

        modal.panel.setAttribute('role', cfg.role);
        modal.iconBox.className = 'w-9 h-9 rounded-xl flex items-center justify-center shrink-0 ' + cfg.iconWrap;
        modal.iconBox.replaceChildren(svgIcon(cfg.iconPath, cfg.circle, 'w-[18px] h-[18px]', '2.3'));
        modal.title.textContent = entry.title || DEFAULT_TITLES[type];
        modal.headline.textContent = entry.headline || '';
        modal.detail.textContent = entry.detail || '';
        modal.detail.hidden = !entry.detail;

        const nodes = [];
        const action = entry.action;
        const hasAction = action && typeof action.label === 'string' && typeof action.href === 'string'
            && action.href.startsWith('/') && !action.href.startsWith('//');

        if (hasAction) {
            const cont = makeButton('Continue Ordering', false);
            cont.addEventListener('click', () => closeModal());
            const go = document.createElement('a');
            go.href = action.href;
            go.className = 'alva-btn-press inline-flex items-center justify-center px-5 py-2.5 min-h-[44px] rounded-xl text-sm font-bold bg-[#F59E0B] hover:bg-[#FBBF24] text-black';
            go.textContent = action.label;
            nodes.push(cont, go);
        } else {
            const ok = makeButton(type === 'error' ? 'Close' : 'OK', true);
            ok.addEventListener('click', () => closeModal());
            nodes.push(ok);
        }
        modal.footer.replaceChildren(...nodes);
        return nodes[nodes.length - 1];
    };

    const finishClose = () => {
        modal.root.hidden = true;
        modal.root.classList.remove('is-closing');
        isClosing = false;
        isOpen = false;
        document.documentElement.classList.remove('alva-modal-open');
        document.removeEventListener('keydown', onKeydown, true);

        if (queue.length > 0) {
            openNext();
            return;
        }
        if (lastFocused && typeof lastFocused.focus === 'function' && document.contains(lastFocused)) {
            lastFocused.focus();
        }
        lastFocused = null;
    };

    function onKeydown(event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();
        }
    }

    function closeModal() {
        if (!modal || !isOpen || isClosing) {
            return;
        }
        isClosing = true;
        modal.root.classList.add('is-closing');
        let done = false;
        const complete = () => {
            if (!done) {
                done = true;
                finishClose();
            }
        };
        modal.panel.addEventListener('animationend', complete, { once: true });
        window.setTimeout(complete, prefersReducedMotion ? 150 : 240);
    }

    function openNext() {
        const entry = queue.shift();
        if (!entry) {
            return;
        }
        if (!modal) {
            buildModal();
        }
        if (!isOpen) {
            lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        }
        const primary = renderEntry(entry);
        isOpen = true;
        modal.root.hidden = false;
        document.documentElement.classList.add('alva-modal-open');
        document.addEventListener('keydown', onKeydown, true);
        window.requestAnimationFrame(() => primary.focus());
    }

    const showModal = (entry) => {
        if (!entry || !entry.headline) {
            return;
        }
        queue.push(entry);
        if (!isOpen) {
            openNext();
        }
    };

    window.AlvaModal = { show: showModal, close: closeModal };

    // Open server-rendered (redirected PHP) flash messages on page load
    const flashData = document.getElementById('alva-flash-data');
    if (flashData) {
        try {
            const parsed = JSON.parse(flashData.dataset.flashes || '[]');
            if (Array.isArray(parsed)) {
                parsed.forEach(showModal);
            }
        } catch (_err) {
            // Malformed payload: the <noscript> fallback is not shown with JS on; ignore safely.
        }
    }

    // 4. Progressive Enhancement: instant "Add to Cart" via fetch()
    const updateNavbarCartBadge = (count) => {
        const numericCount = Math.max(0, Number.parseInt(String(count), 10) || 0);
        const noun = numericCount === 1 ? 'item' : 'items';

        document.querySelectorAll('[data-cart-badge]').forEach((badge) => {
            badge.textContent = String(numericCount);
            if (!prefersReducedMotion) {
                badge.classList.remove('alva-badge-pop');
                window.requestAnimationFrame(() => {
                    badge.classList.add('alva-badge-pop');
                });
            }
        });
        document.querySelectorAll('[data-cart-link]').forEach((link) => {
            link.setAttribute('aria-label', `Shopping cart with ${numericCount} ${noun}`);
        });
    };

    document.querySelectorAll('form[data-cart-add-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (typeof window.fetch !== 'function' || typeof window.FormData !== 'function') {
                return;
            }
            event.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && submitBtn.dataset.submitting === 'true') {
                return;
            }

            const originalText = submitBtn ? submitBtn.textContent.trim() : 'Add to Cart';
            if (submitBtn) {
                submitBtn.dataset.submitting = 'true';
                submitBtn.disabled = true;
                submitBtn.textContent = 'Adding...';
            }

            try {
                const response = await window.fetch(form.action, {
                    method: 'POST',
                    body: new window.FormData(form),
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    form.submit();
                    return;
                }

                const payload = await response.json();
                if (typeof payload.cart_count !== 'undefined') {
                    updateNavbarCartBadge(payload.cart_count);
                }

                showModal({
                    type: payload.ok ? 'success' : 'error',
                    title: payload.title || (payload.ok ? 'Added to Cart' : 'Notice'),
                    headline: payload.message || (payload.ok ? 'Added to cart' : 'Could not add item to cart.'),
                    detail: payload.detail || '',
                    action: payload.ok ? { label: 'View Cart', href: payload.cart_url || '/cart' } : null,
                });

                if (submitBtn) {
                    submitBtn.textContent = payload.ok ? 'Added ✓' : originalText;
                    if (payload.ok) {
                        window.setTimeout(() => {
                            submitBtn.textContent = originalText;
                        }, 900);
                    }
                }
                if (payload.ok) {
                    const qtyInput = form.querySelector('input[name="quantity"][type="number"]');
                    if (qtyInput) {
                        qtyInput.value = '1';
                    }
                }
            } catch (_err) {
                showModal({
                    type: 'error',
                    title: 'Notice',
                    headline: 'Connection issue',
                    detail: 'Please try adding the dish again.',
                });
                if (submitBtn) {
                    submitBtn.textContent = originalText;
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    delete submitBtn.dataset.submitting;
                }
            }
        });
    });
});
