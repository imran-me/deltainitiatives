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
});
