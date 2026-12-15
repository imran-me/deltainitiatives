/**
 * Delta Initiatives — progressive enhancement only.
 * Every page works without JavaScript; this adds navigation, motion and form niceties.
 * No inline handlers / eval, so the strict Content-Security-Policy holds.
 */

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Site header: solid on scroll ---------- */
function initHeader() {
    const header = $('[data-site-header]');
    if (!header) return;
    const alwaysSolid = header.hasAttribute('data-solid');
    const update = () => header.classList.toggle('is-scrolled', alwaysSolid || window.scrollY > 24);
    update();
    window.addEventListener('scroll', update, { passive: true });
}

/* ---------- Mobile navigation ---------- */
function initMobileNav() {
    const toggle = $('[data-nav-toggle]');
    const panel = $('#mobile-nav');
    if (!toggle || !panel) return;

    const setOpen = (open) => {
        toggle.setAttribute('aria-expanded', String(open));
        panel.hidden = !open;
        document.body.style.overflow = open ? 'hidden' : '';
        // The icons are SVG elements, which have no .hidden property — toggle the attribute.
        $$('[data-nav-icon]', toggle).forEach((icon) => {
            icon.toggleAttribute('hidden', icon.dataset.navIcon !== (open ? 'close' : 'open'));
        });
        if (open) $('a, button', panel)?.focus();
    };

    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    $$('[data-nav-close]', panel).forEach((el) => el.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });
    // Tabbing out of the header closes the menu, so focus never lands on a link hidden behind it.
    toggle.closest('[data-site-header]')?.addEventListener('focusout', (e) => {
        if (toggle.getAttribute('aria-expanded') === 'true' && e.relatedTarget && !e.currentTarget.contains(e.relatedTarget)) {
            setOpen(false);
        }
    });
    window.matchMedia('(min-width: 80rem)').addEventListener('change', (e) => e.matches && setOpen(false));
}

/* ---------- Theme toggle: <button data-theme-toggle aria-pressed> (light default) ---------- */
function initTheme() {
    const root = document.documentElement;
    const buttons = $$('[data-theme-toggle]');
    if (!buttons.length) return;
    const isDark = () => root.dataset.theme === 'dark'
        || (!root.dataset.theme && window.matchMedia('(prefers-color-scheme: dark)').matches);
    const sync = () => buttons.forEach((b) => b.setAttribute('aria-pressed', String(isDark())));
    sync();
    buttons.forEach((b) => b.addEventListener('click', () => {
        const next = isDark() ? 'light' : 'dark';
        root.dataset.theme = next;
        try { localStorage.setItem('di-theme', next); } catch (e) { /* storage blocked */ }
        sync();
    }));
}

/* ---------- Step form (x-ui.step-form): one <fieldset data-step> per screen ---------- */
function initStepForms() {
    $$('[data-step-form]').forEach((form) => {
        const steps = $$('fieldset[data-step]', form);
        if (steps.length < 2) return;
        const back = $('[data-step-back]', form);
        const next = $('[data-step-next]', form);
        const submit = $('[data-step-submit]', form);
        const current = $('[data-step-current]', form);
        const bar = $('[data-step-bar]', form);
        const live = $('[data-step-live]', form);
        const progress = $('[data-step-progress]', form);
        const bn = document.documentElement.lang === 'bn';
        const pad = (n) => String(n).padStart(2, '0');
        // Open on the first step with a server-side error, otherwise the first.
        let index = Math.max(0, steps.findIndex((s) => s.querySelector('[aria-invalid="true"]')));
        const show = (i, focus) => {
            index = i;
            steps.forEach((s, n) => { s.hidden = n !== i; });
            if (progress) progress.hidden = false;
            if (back) back.hidden = i === 0;
            if (next) next.hidden = i === steps.length - 1;
            if (submit) submit.hidden = i !== steps.length - 1;
            if (current) current.textContent = pad(i + 1);
            if (bar) bar.style.width = `${((i + 1) / steps.length) * 100}%`;
            if (live) live.textContent = bn ? `ধাপ ${i + 1} / ${steps.length}` : `Step ${i + 1} of ${steps.length}`;
            if (focus) $('input, textarea, select', steps[i])?.focus();
        };
        next?.addEventListener('click', () => {
            const invalid = $$('input, textarea, select', steps[index]).find((f) => !f.checkValidity());
            if (invalid) { invalid.reportValidity(); return; }
            show(index + 1, true);
        });
        back?.addEventListener('click', () => show(index - 1, true));
        form.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT' && index < steps.length - 1) {
                e.preventDefault();
                next?.click();
            }
        });
        show(index, false);
    });
}

/* ---------- Reveal on scroll ---------- */
function initReveal() {
    const items = $$('[data-reveal]');
    if (!items.length) return;
    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
    );
    items.forEach((el) => observer.observe(el));
}

/* ---------- Character counters: <textarea data-counter maxlength="..."> ---------- */
function initCounters() {
    $$('[data-counter]').forEach((field) => {
        const output = document.getElementById(field.dataset.counter);
        const max = Number(field.getAttribute('maxlength'));
        if (!output || !max) return;
        const update = () => {
            const left = max - field.value.length;
            output.textContent = `${field.value.length.toLocaleString()} / ${max.toLocaleString()}`;
            output.classList.toggle('text-red-600', left < max * 0.05);
        };
        field.addEventListener('input', update);
        update();
    });
}

/* ---------- File inputs: list chosen files with sizes ---------- */
function initFileInputs() {
    $$('input[type="file"][data-file-list]').forEach((input) => {
        const list = document.getElementById(input.dataset.fileList);
        const maxFiles = Number(input.dataset.maxFiles || 0);
        const maxBytes = Number(input.dataset.maxKb || 0) * 1024;
        if (!list) return;
        input.addEventListener('change', () => {
            list.innerHTML = '';
            const files = Array.from(input.files || []);
            let problem = '';
            if (maxFiles && files.length > maxFiles) problem = input.dataset.msgTooMany || `Please choose at most ${maxFiles} files.`;
            files.forEach((file) => {
                const li = document.createElement('li');
                li.className = 'flex items-center justify-between gap-3 rounded-lg bg-white px-3 py-2 text-sm ring-1 ring-navy-100';
                const name = document.createElement('span');
                name.className = 'truncate text-navy-800';
                name.textContent = file.name;
                const size = document.createElement('span');
                size.className = 'shrink-0 tabular-nums text-navy-400';
                size.textContent = file.size > 1048576 ? `${(file.size / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(file.size / 1024))} KB`;
                if (maxBytes && file.size > maxBytes) {
                    size.className = 'shrink-0 font-medium text-red-600';
                    problem = input.dataset.msgTooBig || 'One of the files is too large.';
                }
                li.append(name, size);
                list.append(li);
            });
            input.setCustomValidity(problem);
            if (problem) input.reportValidity();
        });
    });
}

/* ---------- Prevent double submits; show progress label ---------- */
function initSubmitGuards() {
    $$('form[data-guard]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            $$('button[type="submit"]', form).forEach((btn) => {
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                if (btn.dataset.loadingText) {
                    btn.dataset.originalText = btn.innerHTML;
                    btn.textContent = btn.dataset.loadingText;
                }
            });
            // Re-enable after 20s in case of network failure / validation in another tab.
            setTimeout(() => {
                form.dataset.submitting = '0';
                $$('button[type="submit"]', form).forEach((btn) => {
                    btn.disabled = false;
                    btn.removeAttribute('aria-busy');
                    if (btn.dataset.originalText) btn.innerHTML = btn.dataset.originalText;
                });
            }, 20000);
        });
    });
}

/* ---------- Confirm before destructive actions: <form data-confirm="Are you sure?"> ---------- */
function initConfirm() {
    document.addEventListener(
        'submit',
        (e) => {
            const form = e.target;
            if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        },
        true,
    );
}

/* ---------- Auto-submit filters: <select data-autosubmit> ----------
   data-autosubmit="pointer" (forms that also have an Apply button): mouse and touch submit at once.
   Arrow keys step through every option, so keyboard users choose first, then press Apply or Enter. */
function initAutoSubmit() {
    const fields = $$('[data-autosubmit]');
    if (!fields.length) return;
    let keyboard = false;
    document.addEventListener('keydown', () => { keyboard = true; }, true);
    document.addEventListener('pointerdown', () => { keyboard = false; }, true);
    fields.forEach((el) => el.addEventListener('change', () => {
        if (el.dataset.autosubmit === 'pointer' && keyboard) return;
        el.form?.requestSubmit();
    }));
}

/* ---------- Copy to clipboard: <button data-copy="text"> ---------- */
function initCopy() {
    $$('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy);
                const label = btn.dataset.copiedLabel || 'Copied';
                const original = btn.getAttribute('aria-label') || '';
                btn.setAttribute('aria-label', label);
                btn.classList.add('text-river-600');
                const live = $('[data-copy-status]', btn.parentElement) || btn;
                const prev = live.textContent;
                if (live !== btn) live.textContent = label;
                setTimeout(() => {
                    btn.setAttribute('aria-label', original);
                    btn.classList.remove('text-river-600');
                    if (live !== btn) live.textContent = prev;
                }, 1800);
            } catch {
                /* clipboard unavailable — no-op */
            }
        });
    });
}

/* ---------- Disclosure toggles: <button data-toggle="#id"> ---------- */
function initToggles() {
    $$('[data-toggle]').forEach((btn) => {
        const target = $(btn.dataset.toggle);
        if (!target) return;
        btn.addEventListener('click', () => {
            const open = target.hidden;
            target.hidden = !open;
            btn.setAttribute('aria-expanded', String(open));
        });
    });
}

/* ---------- Admin sidebar (mobile) ---------- */
function initAdminSidebar() {
    const sidebar = $('[data-admin-sidebar]');
    const backdrop = $('[data-admin-backdrop]');
    if (!sidebar) return;
    const set = (open) => {
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop?.classList.toggle('hidden', !open);
        $$('[data-admin-sidebar-toggle]').forEach((b) => b.setAttribute('aria-expanded', String(open)));
    };
    $$('[data-admin-sidebar-toggle]').forEach((btn) =>
        btn.addEventListener('click', () => set(sidebar.classList.contains('-translate-x-full'))),
    );
    backdrop?.addEventListener('click', () => set(false));
}

/* ---------- Rubric scoring: live total ---------- */
function initRubric() {
    $$('[data-rubric]').forEach((form) => {
        const output = $('[data-rubric-total]', form);
        const update = () => {
            let total = 0;
            let weightSum = 0;
            $$('input[type="radio"]:checked', form).forEach((radio) => {
                const weight = Number(radio.dataset.weight || 1);
                total += Number(radio.value) * weight;
                weightSum += weight;
            });
            if (output) output.textContent = weightSum ? (total / weightSum).toFixed(2) : '—';
        };
        form.addEventListener('change', update);
        update();
    });
}

/* ---------- Dismiss flash messages ---------- */
function initFlash() {
    $$('[data-dismiss]').forEach((btn) => btn.addEventListener('click', () => btn.closest('[data-flash]')?.remove()));
}

/* ---------- Partner form: preselect type from links like ?type=research#inquiry ---------- */
function initPreselect() {
    $$('[data-preselect]').forEach((link) => {
        link.addEventListener('click', () => {
            const select = document.getElementById(link.dataset.preselectTarget);
            if (select) select.value = link.dataset.preselect;
        });
    });
}

/* ---------- Our Team: area filters + profile window (/our-team#name opens that profile) ---------- */
function initTeam() {
    const cards = $('[data-team-cards]');
    if (!cards) return;

    const bar = $('[data-team-filters]');
    if (bar) {
        bar.hidden = false;
        const buttons = $$('[data-team-filter]', bar);
        buttons.forEach((btn) => btn.addEventListener('click', () => {
            buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
            $$('[data-team-group]', cards).forEach((li) => {
                li.hidden = btn.dataset.teamFilter !== '' && li.dataset.teamGroup !== btn.dataset.teamFilter;
            });
        }));
    }

    const clearHash = () => history.replaceState(null, '', location.pathname + location.search);
    // A broken address such as #%E0%A4 must not stop the page's scripts.
    const hashSlug = () => {
        try { return decodeURIComponent(location.hash.slice(1)); } catch { return ''; }
    };
    const openFromHash = () => {
        const slug = hashSlug();
        const target = $$('dialog[data-slug]').find((d) => d.dataset.slug === slug);
        $$('dialog[data-slug][open]').forEach((d) => d !== target && d.close());
        if (!target || target.open) return;
        // Focus the person's card first, so closing the profile returns there.
        $$('[data-team-open]').find((a) => a.dataset.teamOpen === target.id)?.focus({ preventScroll: true });
        target.showModal();
    };

    $$('[data-team-open]').forEach((link) => link.addEventListener('click', (e) => {
        const dialog = document.getElementById(link.dataset.teamOpen);
        if (!dialog?.showModal || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault();
        history.replaceState(null, '', link.getAttribute('href'));
        dialog.showModal();
    }));
    $$('dialog[data-slug]').forEach((dialog) => {
        $('[data-team-close]', dialog)?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (e) => e.target === dialog && dialog.close());
        dialog.addEventListener('close', () => {
            if (hashSlug() === dialog.dataset.slug) clearHash();
        });
    });
    window.addEventListener('hashchange', openFromHash);
    openFromHash();
}

/* ---------- Services: sticky stacked folders (<x-ui.service-stack>) ----------
   Same motion as the portfolio "Achievements": cards get one equal height, stick below the header,
   and each card fades as the next one slides over it. */
function initServiceStacks() {
    $$('[data-svc-stack]').forEach((stack) => {
        const items = $$('.svc-item', stack);
        if (items.length < 2) return;
        const last = items.map(() => '');
        let ticking = false;

        const update = () => {
            ticking = false;
            let covered = 0;
            for (let i = items.length - 1; i >= 0; i--) {
                const dim = Math.min(0.55, covered * 0.45).toFixed(3);
                if (last[i] !== dim) { items[i].style.setProperty('--dim', dim); last[i] = dim; }
                if (i > 0) {
                    const prev = items[i - 1].getBoundingClientRect();
                    const cur = items[i].getBoundingClientRect();
                    covered += Math.min(1, Math.max(0, (prev.bottom - cur.top) / Math.max(prev.height, 1)));
                }
            }
        };

        const size = () => {
            stack.style.removeProperty('--svc-h');
            stack.style.removeProperty('--svc-top');
            items.forEach((item, i) => { item.style.removeProperty('--dim'); last[i] = ''; });
            let h = 0;
            items.forEach((item) => {
                const body = $('.svc-body', item);
                if (body && body.offsetHeight > h) h = body.offsetHeight;
            });
            const tab = $('.svc-tab', items[0]);
            const tabH = tab ? tab.offsetHeight : 34;
            const header = $('[data-site-header]');
            let top = (header ? header.offsetHeight : 64) + 12;
            // A card taller than the screen sticks once its bottom is in view, so nothing ends up hidden under the next card.
            const room = window.innerHeight - 12;
            if (top + tabH + h > room) top = room - tabH - h;
            stack.style.setProperty('--svc-h', `${h}px`);
            stack.style.setProperty('--svc-top', `${top}px`);
            update();
        };

        const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', size, { passive: true });
        window.addEventListener('load', size);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(size);
        size();
    });
}

/* ---------- Deliverable folders (<x-ui.folder> in <ol data-folders>) ----------
   One folder open at a time. A mouse opens a folder by pointing at it (and tilts it a little with the
   pointer); touch opens and closes it with a tap, a tap elsewhere closes it; the keyboard uses the
   title button (Enter / Space, Escape). The CSS does the motion off .is-open, .is-settled (the pages
   have finished fanning out, so hovering them reacts at once), data-side on the other folders and
   --spread-dx, which nudges the fanned pages back on screen at the edges. */
function initFolders() {
    const lists = $$('[data-folders]');
    if (!lists.length) return;
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)');
    const still = window.matchMedia('(prefers-reduced-motion: reduce)');
    const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));

    lists.forEach((list) => {
        const folders = $$('[data-folder]', list);
        let hovered = null;
        let pinned = null;
        let current = null;
        let leaveTimer = 0;
        let settleTimer = 0;
        let lastPointer = 'mouse';

        // Where a folder sits on screen, from layout (ignores the slide the CSS may be animating).
        const leftOf = (folder, box) => box.left + list.clientLeft + folder.offsetLeft - list.scrollLeft;

        const place = (folder) => {
            const box = list.getBoundingClientRect();
            let minX = 8;
            let maxX = document.documentElement.clientWidth - 8;
            if (getComputedStyle(list).overflowX !== 'visible') {
                minX = Math.max(minX, box.left + 4);
                maxX = Math.min(maxX, box.right - 4);
            }
            // The pages reach about a third of a folder past each side (0.34 of its width).
            const w = folder.offsetWidth;
            const x = leftOf(folder, box);
            const reach = w * 0.34;
            let dx = 0;
            if (x - reach < minX) dx = minX - (x - reach);
            else if (x + w + reach > maxX) dx = maxX - (x + w + reach);
            folder.style.setProperty('--spread-dx', `${Math.round(dx)}px`);

            // The other folders slide aside up to 72px (desktop), shrunk to 92%, but never off screen.
            const at = folders.indexOf(folder);
            let before = 72;
            let after = 72;
            folders.forEach((f, i) => {
                const fx = leftOf(f, box);
                const inset = f.offsetWidth * 0.04;
                if (i < at) before = Math.min(before, fx + inset - minX);
                if (i > at) after = Math.min(after, maxX - (fx + f.offsetWidth - inset));
            });
            list.style.setProperty('--slide-before', `${-Math.max(0, Math.round(before))}px`);
            list.style.setProperty('--slide-after', `${Math.max(0, Math.round(after))}px`);
        };

        const untilt = (folder) => {
            folder.style.removeProperty('--fx');
            folder.style.removeProperty('--fy');
        };

        const render = () => {
            const open = hovered || pinned;
            if (open === current) return;
            current = open;
            clearTimeout(settleTimer);
            if (open) place(open);
            const at = folders.indexOf(open);
            folders.forEach((folder, i) => {
                const isOpen = folder === open;
                folder.classList.toggle('is-open', isOpen);
                folder.classList.remove('is-settled');
                if (!open || isOpen) delete folder.dataset.side;
                else folder.dataset.side = i < at ? 'before' : 'after';
                if (!isOpen) untilt(folder);
                $('[data-folder-toggle]', folder)?.setAttribute('aria-expanded', String(isOpen));
            });
            list.classList.toggle('has-open', Boolean(open));
            if (open) settleTimer = setTimeout(() => open.classList.add('is-settled'), 700);
        };

        folders.forEach((folder) => {
            folder.addEventListener('pointerenter', (e) => {
                if (e.pointerType !== 'mouse' || !fine.matches) return;
                clearTimeout(leaveTimer);
                if (pinned && pinned !== folder) pinned = null;
                hovered = folder;
                render();
            });
            folder.addEventListener('pointerleave', (e) => {
                if (e.pointerType !== 'mouse') return;
                untilt(folder);
                clearTimeout(leaveTimer);
                // A short grace period, so crossing the gap to the next folder does not snap everything shut first.
                leaveTimer = setTimeout(() => {
                    if (hovered === folder) hovered = null;
                    if (pinned === folder) pinned = null;
                    render();
                }, 90);
            });
            folder.addEventListener('pointermove', (e) => {
                if (e.pointerType !== 'mouse' || still.matches || folder !== current) return;
                const r = folder.getBoundingClientRect();
                folder.style.setProperty('--fx', clamp(((e.clientX - r.left) / r.width) * 2 - 1, -1.5, 1.5).toFixed(3));
                folder.style.setProperty('--fy', clamp(((e.clientY - r.top) / r.height) * 2 - 1, -1.5, 1.5).toFixed(3));
            });
            folder.addEventListener('pointerdown', (e) => { lastPointer = e.pointerType; });
            folder.addEventListener('click', (e) => {
                const keyboard = e.detail === 0;
                if (keyboard && !e.target.closest('[data-folder-toggle]')) return;
                // With a mouse, pointing already opened it.
                if (!keyboard && lastPointer === 'mouse' && fine.matches) return;
                // Tapping a page of the open folder keeps it open (to read it).
                if (!keyboard && current === folder && e.target.closest('.folder-page')) return;
                pinned = pinned === folder ? null : folder;
                if (!pinned && hovered === folder) hovered = null;
                render();
            });
        });

        document.addEventListener('pointerdown', (e) => {
            if (pinned && !pinned.contains(e.target)) { pinned = null; render(); }
        });
        list.addEventListener('focusout', (e) => {
            if (pinned && e.relatedTarget && !pinned.contains(e.relatedTarget)) { pinned = null; render(); }
        });
        list.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && current) { pinned = null; hovered = null; render(); }
        });

        let ticking = false;
        const replace = () => {
            if (ticking || !current) return;
            ticking = true;
            requestAnimationFrame(() => { ticking = false; if (current) place(current); });
        };
        list.addEventListener('scroll', replace, { passive: true });
        window.addEventListener('resize', replace, { passive: true });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initHeader();
    initTheme();
    initStepForms();
    document.getElementById('form-errors')?.focus();
    initMobileNav();
    initReveal();
    initCounters();
    initFileInputs();
    initSubmitGuards();
    initConfirm();
    initAutoSubmit();
    initCopy();
    initToggles();
    initAdminSidebar();
    initRubric();
    initFlash();
    initPreselect();
    initTeam();
    initServiceStacks();
    initFolders();
});
