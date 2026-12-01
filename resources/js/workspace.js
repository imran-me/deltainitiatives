/**
 * Internal workspace: chat polling, Kanban drag-and-drop, task drawer, Web Push opt-in.
 * Vanilla JS, no inline handlers (strict CSP). Every page still works without it.
 */
import { initChat, initChatList } from './chat.js';
import { encodeMentions, mentionList, mentionText } from './mentions.js';

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function api(url, { method = 'GET', json, form } = {}) {
    const headers = { 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
    let body;
    if (json !== undefined) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(json);
    } else if (form) {
        body = form;
    }
    const res = await fetch(url, { method, headers, body, credentials: 'same-origin' });
    if (!res.ok) {
        const error = new Error(String(res.status));
        error.status = res.status;
        if (res.status === 422) error.message_text = (await res.json().catch(() => null))?.message;
        throw error;
    }
    return res.json();
}

/* ---------- Service worker (needed for push; also makes the site installable) ---------- */
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

/* ---------- EON-style floating Messaging panel (every admin page) ---------- */
/** The same avatar as <x-staff-avatar>. Initials stay underneath, in case the photo can't load. */
const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const staffAvatar = (id, initials, photo, size) => `<span class="staff-av" data-size="${size}" data-tone="${(Number(id) || 0) % 6}" aria-hidden="true"><span>${escapeHtml(initials)}</span>${photo ? `<img src="${escapeHtml(photo)}" alt="">` : ''}</span>`;

function initWidget() {
    const w = $('#msg-widget');
    if (!w) return;
    const panel = $('[data-mw-panel]', w);
    const list = $('[data-mw-list]', w);
    const chatBox = $('[data-mw-chat]', w);
    const items = $('[data-mw-items]', w);
    const logEl = $('[data-mw-log]', w);
    const form = $('[data-mw-form]', w);
    const title = $('[data-mw-title]', w);
    const back = $('[data-mw-back]', w);
    const badge = $('[data-mw-badge]', w);
    const search = $('[data-mw-search]', w);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let feed = { people: [], groups: [] };
    let tab = 'all';
    let active = null; // { poll, send, name, url }
    let timer = null;
    let sig = '';

    const setBadge = (n) => { badge.textContent = n > 99 ? '99+' : n; badge.classList.toggle('hidden', !n); };
    const row = (o) => `<li><button type="button" class="flex w-full items-center gap-3 px-3 py-2 text-left hover:bg-slate-50" ${o.attrs}>
            <span class="relative shrink-0">${o.avatar}${o.dot ?? ''}</span>
            <span class="min-w-0 flex-1"><span class="block truncate text-sm ${o.unread ? 'font-bold text-slate-900' : 'font-medium text-slate-800'}">${esc(o.name)}</span>
            <span class="block truncate text-xs ${o.unread ? 'font-semibold text-slate-700' : 'text-slate-600'}">${esc(o.sub)}</span></span>
            ${o.unread ? `<span class="min-w-5 rounded-full bg-red-600 px-1.5 text-center text-[0.6875rem] font-bold leading-5 text-white">${o.unread}</span>` : ''}</button></li>`;
    const draw = () => {
        const q = search.value.trim().toLowerCase();
        const out = [];
        if (tab === 'all' || tab === 'groups') {
            feed.groups.filter((g) => !q || g.name.toLowerCase().includes(q)).forEach((g) => out.push(row({
                attrs: `data-open-channel="${g.id}"`, name: `# ${g.name}`, sub: 'Group', unread: g.unread,
                avatar: '<span class="grid size-9 place-items-center rounded-full bg-gradient-to-br from-indigo-500 to-blue-500 text-sm font-bold text-white">#</span>',
            })));
        }
        if (tab !== 'groups') {
            feed.people.filter((p) => (!q || p.name.toLowerCase().includes(q)) && (tab === 'all' || (tab === 'online') === p.online)).forEach((p) => out.push(row({
                attrs: `data-open-user="${p.user_id}"`, name: p.name, unread: p.unread,
                sub: p.preview || (p.online ? 'Active now' : (p.seen ? `Last active ${p.seen}` : p.title)),
                avatar: staffAvatar(p.user_id, p.initials, p.photo, 'md'),
                dot: `<span class="absolute -bottom-0.5 -right-0.5 size-3 rounded-full ring-2 ring-white ${p.online ? 'bg-emerald-500' : 'bg-slate-300'}"></span>`,
            })));
        }
        items.innerHTML = out.join('') || '<li class="px-4 py-8 text-center text-xs text-slate-600">Nobody here</li>';
    };
    const load = async () => {
        try { feed = await api(w.dataset.feed); setBadge(feed.unread_total); if (!active) draw(); } catch { /* signed out / offline */ }
    };

    const bubbles = (messages) => {
        const s = JSON.stringify(messages.map((m) => [m.id, m.html, m.edited]));
        if (s === sig) return;
        sig = s;
        const stick = logEl.scrollTop + logEl.clientHeight >= logEl.scrollHeight - 30;
        logEl.innerHTML = messages.length ? messages.map((m, i) => {
            const prev = messages[i - 1];
            const day = !prev || prev.day !== m.day ? `<p class="my-2 text-center text-xs font-semibold uppercase tracking-wide text-slate-600">${esc(m.day)}</p>` : '';
            const join = prev && prev.user_id === m.user_id && prev.day === m.day;
            const who = !m.mine && !join && !active.direct ? `<span class="mb-0.5 ml-2 block text-xs text-slate-500">${esc(m.author)}</span>` : '';
            const file = m.attachment ? (m.attachment.image ? `<a href="${m.attachment.url}" class="mt-0.5 block overflow-hidden rounded-xl"><img src="${m.attachment.url}" alt="" class="max-h-40"></a>` : `<a href="${m.attachment.url}" class="mt-0.5 block rounded-xl bg-white px-3 py-1.5 text-xs font-medium text-indigo-700 ring-1 ring-slate-200">📎 ${esc(m.attachment.name)}</a>`) : '';
            const text = m.body ? `<div class="whitespace-pre-line break-words rounded-2xl px-3 py-1.5 text-sm ${m.mine ? 'bg-indigo-600 text-white' : 'bg-white text-slate-900 ring-1 ring-slate-200'}" title="${esc(m.clock)}">${m.html}</div>` : '';
            return `${day}<div class="${join ? 'mt-0.5' : 'mt-2'} flex ${m.mine ? 'justify-end' : 'justify-start'}"><div class="flex max-w-[80%] flex-col ${m.mine ? 'items-end' : 'items-start'}">${who}${text}${file}</div></div>`;
        }).join('') : '<p class="py-10 text-center text-xs text-slate-600">No messages yet. Say hello 👋</p>';
        if (stick) logEl.scrollTop = logEl.scrollHeight;
    };
    const pollChat = async () => { if (!active || document.hidden) return; try { const d = await api(active.poll); bubbles(d.messages); setBadge(d.unread_total); } catch { /* retry */ } };

    const openChat = (ch) => {
        active = ch; sig = '';
        title.textContent = ch.direct ? ch.name : `# ${ch.name}`;
        $('[data-mw-open-full]', w).href = ch.url;
        list.classList.add('hidden'); list.classList.remove('flex');
        chatBox.classList.remove('hidden'); chatBox.classList.add('flex');
        back.classList.remove('hidden');
        logEl.innerHTML = '<p class="py-10 text-center text-xs text-slate-600">Loading…</p>';
        pollChat().then(() => { logEl.scrollTop = logEl.scrollHeight; $('textarea', form).focus(); });
        clearInterval(timer); timer = setInterval(pollChat, 5000);
    };
    const closeChat = () => {
        active = null; clearInterval(timer);
        title.textContent = 'Messaging';
        $('[data-mw-open-full]', w).href = w.dataset.full;
        chatBox.classList.add('hidden'); chatBox.classList.remove('flex');
        list.classList.remove('hidden'); list.classList.add('flex');
        back.classList.add('hidden');
        load();
    };

    $$('[data-mw-toggle]', w).forEach((b) => b.addEventListener('click', () => {
        const opening = panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !opening); panel.classList.toggle('flex', opening);
        if (opening) { load(); search.focus(); } else if (active) { clearInterval(timer); active = null; closeChat(); }
    }));
    back.addEventListener('click', closeChat);
    search.addEventListener('input', draw);
    $$('[data-mw-tab]', w).forEach((b) => b.addEventListener('click', () => {
        tab = b.dataset.mwTab;
        $$('[data-mw-tab]', w).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
        draw();
    }));
    items.addEventListener('click', async (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        if (b.dataset.openChannel) return openChat(feed.groups.find((g) => String(g.id) === b.dataset.openChannel));
        try {
            const d = await api(w.dataset.dm.replace(/\/0$/, `/${b.dataset.openUser}`), { method: 'POST' });
            openChat(d.channel);
        } catch { alert('Could not open that conversation.'); }
    });
    const box = $('textarea', form);
    box.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit(); } });
    box.addEventListener('input', () => { box.style.height = 'auto'; box.style.height = `${Math.min(box.scrollHeight, 112)}px`; });
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!active || (!box.value.trim() && !$('input[type=file]', form).files.length)) return;
        try { await api(active.send, { method: 'POST', form: new FormData(form) }); form.reset(); box.style.height = ''; sig = ''; await pollChat(); logEl.scrollTop = logEl.scrollHeight; }
        catch { alert('The message could not be sent.'); }
    });
    // Choosing a file never sends by itself.
    $('input[type=file]', form).addEventListener('change', (e) => {
        const f = e.target.files[0];
        if (f && confirm(`Send ${f.name}?`)) form.requestSubmit();
        else e.target.value = '';
    });
    panel.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        const open = $('[data-mw-toggle]', w);
        open.click();
        open.focus();
    });

    load();
    setInterval(() => { if (!active) load(); }, 20000);
}

/* ---------- Messenger chrome: chat list search/tabs, dialogs ---------- */
function initMessenger() {
    $$('[data-open]').forEach((b) => b.addEventListener('click', () => document.getElementById(b.dataset.open)?.showModal()));
    $$('dialog').forEach((d) => {
        $$('[data-close]', d).forEach((b) => b.addEventListener('click', () => d.close()));
        d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
    });
    const people = $('[data-people-search]');
    people?.addEventListener('input', () => {
        const q = people.value.trim().toLowerCase();
        $$('[data-person]').forEach((li) => li.classList.toggle('hidden', !!q && !li.dataset.name.includes(q)));
    });
}

function initDirectPicker() {
    const select = $('[data-dm-select]');
    const wrap = $('[data-dm-form]');
    if (!select || !wrap) return;
    select.addEventListener('change', () => {
        if (!select.value) return;
        wrap.action = wrap.dataset.dmUrl.replace(/\/0$/, `/${select.value}`);
        wrap.method = 'POST';
        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = csrf();
        wrap.append(token);
        wrap.submit();
    });
}

/* ---------- Kanban: drag between columns, reorder, persist ---------- */
function initKanban() {
    const board = $('#kanban');
    if (!board) return;
    /*
     * Pointer-based drag (mouse, pen and touch). HTML5 drag-and-drop never fires on
     * phones and its "drop" is unreliable, so: mouse drags after a 6 px move, touch
     * after a 350 ms long-press (a normal swipe still scrolls the board). The move is
     * saved on release, and column counts update at once.
     */
    $$('[data-task]', board).forEach((c) => c.removeAttribute('draggable'));
    const orderOf = (col) => $$('[data-task]', col).map((el) => Number(el.dataset.task));
    const refreshCounts = () => $$('[data-column]', board).forEach((col) => {
        const n = col.closest('[data-column-wrap]')?.querySelector('[data-count]') ?? col.parentElement?.querySelector('[data-count]');
        if (n) n.textContent = $$('[data-task]', col).length;
        refreshEmpty(col);
    });
    const refreshEmpty = (col) => {
        const cards = $$('[data-task]', col);
        const note = $('[data-empty]', col);
        if (!note) return;
        note.textContent = cards.length ? 'No matching tasks' : 'No tasks here yet';
        note.classList.toggle('hidden', cards.some((c) => !c.classList.contains('hidden')));
    };
    const before = (col, y) => $$('[data-task]', col).filter((c) => c !== drag?.card)
        .find((c) => y < c.getBoundingClientRect().top + c.offsetHeight / 2) ?? null;

    let drag = null;
    let suppressClick = false;

    const start = () => {
        drag.active = true;
        drag.card.classList.add('opacity-50', 'ring-2', 'ring-green-400');
        document.body.style.userSelect = 'none';
        navigator.vibrate?.(15);
    };
    board.addEventListener('pointerdown', (e) => {
        const card = e.target.closest('[data-task]');
        if (!card || e.button > 0 || e.target.closest('a,button,input,select,textarea')) return;
        drag = { card, x: e.clientX, y: e.clientY, active: false, from: card.closest('[data-column]'), touch: e.pointerType === 'touch' };
        if (drag.touch) drag.timer = setTimeout(() => { if (drag) { start(); card.setPointerCapture?.(e.pointerId); } }, 350);
    });
    board.addEventListener('pointermove', (e) => {
        if (!drag) return;
        const moved = Math.hypot(e.clientX - drag.x, e.clientY - drag.y);
        if (!drag.active) {
            if (drag.touch) { if (moved > 8) { clearTimeout(drag.timer); drag = null; } return; }
            if (moved < 6) return;
            start();
        }
        e.preventDefault();
        drag.card.style.visibility = 'hidden';
        const col = document.elementFromPoint(e.clientX, e.clientY)?.closest('[data-column]');
        drag.card.style.visibility = '';
        if (col && board.contains(col)) col.insertBefore(drag.card, before(col, e.clientY));
        const r = board.getBoundingClientRect();
        if (e.clientX > r.right - 40) board.scrollLeft += 12; else if (e.clientX < r.left + 40) board.scrollLeft -= 12;
    });
    board.addEventListener('touchmove', (e) => { if (drag?.active) e.preventDefault(); }, { passive: false });
    const finish = async () => {
        if (!drag) return;
        clearTimeout(drag.timer);
        const { card, active } = drag;
        drag = null;
        document.body.style.userSelect = '';
        if (!active) return;
        suppressClick = true;
        setTimeout(() => { suppressClick = false; }, 50);
        card.classList.remove('opacity-50', 'ring-2', 'ring-green-400');
        refreshCounts();
        const col = card.closest('[data-column]');
        try {
            await api(board.dataset.moveUrl, {
                method: 'POST',
                json: { task_id: Number(card.dataset.task), column_id: Number(col.dataset.column), order: orderOf(col) },
            });
        } catch {
            location.reload();
        }
    };
    board.addEventListener('pointerup', finish);
    board.addEventListener('pointercancel', finish);
    board.addEventListener('click', (e) => { if (suppressClick) { e.stopImmediatePropagation(); e.preventDefault(); } }, true);

    /* ---- EON-style inline card controls: one shared popover ---- */
    const root = $('#board-root');
    const pop = $('#tk-pop');
    if (root && pop) {
        const members = JSON.parse(root.dataset.members || '[]');
        const knownLabels = JSON.parse(root.dataset.labels || '[]');
        const idUrl = (tpl, id, tail = '') => tpl.replace(/\/0(\/[a-z]+)?$/, `/${id}${tail}`);
        const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        let current = null;
        const hide = () => { pop.classList.add('hidden'); current = null; };
        const keepScroll = () => sessionStorage.setItem('kb-scroll', JSON.stringify([board.scrollLeft, ...$$('[data-column]', board).map((c) => c.scrollTop)]));
        const saved = JSON.parse(sessionStorage.getItem('kb-scroll') || 'null');
        if (saved) { board.scrollLeft = saved[0]; $$('[data-column]', board).forEach((c, i) => (c.scrollTop = saved[i + 1] || 0)); sessionStorage.removeItem('kb-scroll'); }
        const save = async (card, field, value) => {
            hide();
            try {
                await api(idUrl(root.dataset.fieldUrl, card.dataset.task, '/field'), { method: 'POST', json: { field, value } });
                keepScroll(); location.reload();
            } catch { alert('That change could not be saved.'); }
        };
        const item = (html, attrs = '') => `<button type="button" class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-[13px] text-gray-700 hover:bg-gray-50" ${attrs}>${html}</button>`;
        const bars = (cls, n) => `<svg class="size-3.5 ${cls}" viewBox="0 0 24 24" fill="currentColor"><rect x="2" y="15" width="5" height="7" rx="1"/><rect x="9.5" y="9" width="5" height="13" rx="1" ${n < 2 ? 'opacity=".25"' : ''}/><rect x="17" y="3" width="5" height="19" rx="1" ${n < 3 ? 'opacity=".25"' : ''}/></svg>`;

        const views = {
            priority: (c) => [['urgent', 'Urgent', 'text-red-600', 3], ['high', 'High', 'text-red-500', 3], ['normal', 'Medium', 'text-yellow-500', 2], ['low', 'Low', 'text-blue-500', 1]]
                .map(([v, l, cls, n]) => item(`${bars(cls, n)}<span class="flex-1">${l}</span>${c.dataset.prio === v ? '✓' : ''}`, `data-set="priority" data-value="${v}"`)).join(''),
            due: (c) => `<div class="p-1.5"><label class="mb-1 block text-[10px] font-bold uppercase text-gray-400">Due date</label>
                <input type="date" data-due-input value="${c.dataset.dueValue || ''}" class="w-full rounded border border-gray-200 px-2 py-1.5 text-xs outline-none focus:border-blue-400">
                <div class="mt-2 flex gap-2"><button type="button" data-quick="0" class="flex-1 rounded bg-gray-100 px-2 py-1 text-[11px] hover:bg-gray-200">Today</button><button type="button" data-quick="1" class="flex-1 rounded bg-gray-100 px-2 py-1 text-[11px] hover:bg-gray-200">Tomorrow</button></div>
                <button type="button" data-clear-due class="mt-2 w-full rounded border border-gray-200 px-2 py-1 text-[11px] text-gray-500 hover:bg-red-50 hover:text-red-600">Clear due date</button></div>`,
            assignees: (c) => {
                const sel = (c.dataset.assignees || '').split(',').filter(Boolean);
                return `<input data-pop-search placeholder="Search people" class="mb-1 w-full rounded-md border border-gray-200 px-2 py-1.5 text-xs outline-none focus:border-blue-400">
                    <div class="max-h-56 overflow-y-auto">${members.map((m) => `<label data-name="${esc(m.name.toLowerCase())}" class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-[13px] hover:bg-gray-50"><input type="checkbox" value="${m.id}" ${sel.includes(String(m.id)) ? 'checked' : ''} class="accent-blue-600">${staffAvatar(m.id, m.initials, m.photo, 'xs')}<span class="truncate">${esc(m.name)}</span></label>`).join('')}</div>
                    <button type="button" data-apply="assignees" class="mt-1 w-full rounded-md bg-blue-600 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Apply</button>`;
            },
            labels: (c) => {
                const sel = (c.dataset.labels || '').split(',').filter(Boolean);
                const all = [...new Set([...knownLabels, ...sel])];
                return `<div class="max-h-48 overflow-y-auto">${all.length ? all.map((l) => `<label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-[13px] hover:bg-gray-50"><input type="checkbox" value="${esc(l)}" ${sel.includes(l) ? 'checked' : ''} class="accent-blue-600"><span class="rounded bg-violet-100 px-1.5 py-0.5 text-[11px] font-medium text-violet-700">${esc(l)}</span></label>`).join('') : '<p class="px-2 py-1.5 text-xs text-gray-500">No labels yet</p>'}</div>
                    <input data-new-label placeholder="New label + Enter" maxlength="30" class="mt-1 w-full rounded-md border border-gray-200 px-2 py-1.5 text-xs outline-none focus:border-blue-400">
                    <button type="button" data-apply="labels" class="mt-1 w-full rounded-md bg-blue-600 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">Apply</button>`;
            },
            menu: () => item('✎ <span>Open / edit</span>', 'data-menu="open"') + item('⧉ <span>Duplicate</span>', 'data-menu="dup"')
                + `<button type="button" data-menu="delete" class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-[13px] text-red-600 hover:bg-red-50">🗑 <span>Delete</span></button>`,
        };
        const show = (btn, type, card) => {
            if (current && current.btn === btn) return hide();
            pop.innerHTML = views[type](card);
            current = { btn, type, card };
            pop.classList.remove('hidden');
            const r = btn.getBoundingClientRect();
            const w = pop.offsetWidth;
            const h = pop.offsetHeight;
            pop.style.left = `${Math.max(8, Math.min(r.left, innerWidth - w - 8))}px`;
            pop.style.top = `${r.bottom + 4 + h > innerHeight ? Math.max(8, r.top - h - 4) : r.bottom + 4}px`;
            $('input', pop)?.focus();
        };

        board.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-pop],[data-card-menu],[data-open-tab]');
            if (!btn) return;
            e.stopPropagation();
            const card = btn.closest('[data-task]');
            if (btn.dataset.openTab) { open(card.dataset.show, card.dataset.task).then(() => { $(`[data-tab="${btn.dataset.openTab === 'comments' ? 'comments' : 'comments'}"]`, body)?.click(); setTimeout(() => (btn.dataset.openTab === 'comments' ? $('textarea[name=body]', body) : $('input[name=title][placeholder]', body))?.focus({ preventScroll: false }), 350); }); return; }
            show(btn, btn.dataset.pop || 'menu', card);
        }, true);
        document.addEventListener('click', (e) => { if (current && !pop.contains(e.target) && !current.btn.contains(e.target)) hide(); });
        document.addEventListener('keydown', (e) => e.key === 'Escape' && hide());
        board.addEventListener('scroll', hide, true);

        pop.addEventListener('click', async (e) => {
            if (!current) return;
            const { card } = current;
            const t = e.target.closest('button');
            if (!t) return;
            if (t.dataset.set) return save(card, t.dataset.set, t.dataset.value);
            if (t.dataset.quick != null) { const d = new Date(); d.setDate(d.getDate() + Number(t.dataset.quick)); return save(card, 'due_date', d.toLocaleDateString('en-CA')); }
            if ('clearDue' in t.dataset) return save(card, 'due_date', null);
            if (t.dataset.apply) return save(card, t.dataset.apply, $$('input[type=checkbox]:checked', pop).map((i) => i.value));
            if (t.dataset.menu === 'open') { hide(); return open(card.dataset.show, card.dataset.task); }
            if (t.dataset.menu === 'dup') { hide(); try { await api(idUrl(root.dataset.dupUrl, card.dataset.task, '/duplicate'), { method: 'POST' }); keepScroll(); location.reload(); } catch { alert('Could not duplicate.'); } return; }
            if (t.dataset.menu === 'delete') {
                hide();
                if (!confirm(`Delete "${card.dataset.title}"? This cannot be undone.`)) return;
                try { await api(idUrl(root.dataset.deleteUrl, card.dataset.task), { method: 'DELETE' }); keepScroll(); location.reload(); } catch { alert('Could not delete.'); }
            }
        });
        pop.addEventListener('change', (e) => { if (e.target.matches('[data-due-input]') && current) save(current.card, 'due_date', e.target.value || null); });
        pop.addEventListener('input', (e) => {
            if (!e.target.matches('[data-pop-search]')) return;
            const q = e.target.value.toLowerCase();
            $$('label[data-name]', pop).forEach((l) => l.classList.toggle('hidden', !l.dataset.name.includes(q)));
        });
        pop.addEventListener('keydown', (e) => {
            if (!e.target.matches('[data-new-label]') || e.key !== 'Enter') return;
            e.preventDefault();
            const v = e.target.value.trim();
            if (!v) return;
            e.target.insertAdjacentHTML('beforebegin', `<label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-[13px] hover:bg-gray-50"><input type="checkbox" value="${esc(v)}" checked class="accent-blue-600"><span class="rounded bg-violet-100 px-1.5 py-0.5 text-[11px] font-medium text-violet-700">${esc(v)}</span></label>`);
            e.target.value = '';
        });

        $('[data-board-switch]')?.addEventListener('change', (e) => { location.href = e.target.value; });

        /* Kanban | People view (remembered per browser) */
        const peopleView = $('#people-view');
        const setView = (v) => {
            board.classList.toggle('hidden', v === 'people');
            peopleView?.classList.toggle('hidden', v !== 'people');
            $$('[data-board-view]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.boardView === v)));
            localStorage.setItem('kb-view', v);
        };
        $$('[data-board-view]').forEach((b) => b.addEventListener('click', () => setView(b.dataset.boardView)));
        if (localStorage.getItem('kb-view') === 'people') setView('people');
        peopleView?.addEventListener('click', (e) => {
            const b = e.target.closest('[data-people-open]');
            const card = b && $(`[data-task="${b.dataset.peopleOpen}"]`, board);
            if (card) open(card.dataset.show, card.dataset.task);
        });
        $$('[data-open-dialog]').forEach((b) => b.addEventListener('click', () => document.getElementById(b.dataset.openDialog)?.showModal()));
        $$('[data-dialog-close]').forEach((b) => b.addEventListener('click', () => b.closest('dialog')?.close()));

        /* "+" in a column header → New task dialog */
        const dlg = $('#new-task');
        $$('[data-new-task]').forEach((b) => b.addEventListener('click', () => {
            $('[data-new-col]', dlg).value = b.dataset.newTask;
            $('[data-new-col-name]', dlg).textContent = b.dataset.columnName;
            dlg.showModal();
            $('input[name=title]', dlg).focus();
        }));
    }

    /* Toolbar: text search + quick filters, applied instantly on the client */
    const bar = $('[data-board-toolbar]');
    if (bar) {
        const text = $('[data-filter-text]', bar);
        let mode = 'all';
        const apply = () => {
            const q = (text?.value || '').trim().toLowerCase();
            $$('[data-task]', board).forEach((c) => {
                const due = c.dataset.due === '' ? null : Number(c.dataset.due);
                const ok = (!q || c.dataset.search.includes(q)) && (
                    mode === 'all'
                    || (mode === 'mine' && c.dataset.mine === '1')
                    || (mode === 'due' && due !== null && due >= 0 && due <= 2)
                    || (mode === 'overdue' && due !== null && due < 0)
                    || (mode === 'urgent' && ['high', 'urgent'].includes(c.dataset.prio)));
                c.classList.toggle('hidden', !ok);
            });
            $$('[data-column]', board).forEach(refreshEmpty);
        };
        text?.addEventListener('input', apply);
        $$('[data-filter]', bar).forEach((b) => b.addEventListener('click', () => {
            mode = b.dataset.filter;
            $$('[data-filter]', bar).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
            apply();
        }));
    }

    /* Add-task box: Enter submits, Shift+Enter = new line; opening it focuses the field */
    $$('details', board).forEach((d) => d.addEventListener('toggle', () => { if (d.open) $('textarea', d)?.focus(); }));
    $$('[data-enter-submit]', board).forEach((t) => t.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); if (t.value.trim()) t.form.requestSubmit(); }
    }));

    /* Task drawer */
    const drawer = $('#task-drawer');
    const body = $('#task-drawer-body');
    const open = async (url, id) => {
        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (!res.ok) return;
        body.innerHTML = await res.text();
        drawer.classList.remove('hidden');
        history.replaceState(null, '', `?task=${id}`);
    };
    const close = () => {
        drawer.classList.add('hidden');
        history.replaceState(null, '', location.pathname);
    };

    board.addEventListener('click', (e) => {
        const card = e.target.closest('[data-task]');
        if (card) open(card.dataset.show, card.dataset.task);
    });
    board.addEventListener('keydown', (e) => {
        const card = e.target.closest('[data-task]');
        if (card && e.key === 'Enter') open(card.dataset.show, card.dataset.task);
    });
    $('[data-drawer-close]', drawer)?.addEventListener('click', close);
    document.addEventListener('keydown', (e) => e.key === 'Escape' && !drawer.classList.contains('hidden') && close());
    $('[data-copy-link]', drawer)?.addEventListener('click', async (e) => {
        try { await navigator.clipboard.writeText(location.href); e.target.textContent = 'Link copied'; setTimeout(() => (e.target.textContent = 'Copy link'), 1500); } catch { /* ignore */ }
    });
    /* Every form inside the drawer saves in place (no page reload); the drawer then
       re-renders, and the board refreshes once when the drawer is closed. */
    let boardStale = false;
    body.addEventListener('submit', async (e) => {
        const f = e.target;
        if (f.matches('[data-confirm]') || f.action.match(/\/tasks\/\d+$/) && f.querySelector('[name=_method][value=DELETE]')) return; // delete task: normal flow
        e.preventDefault();
        const btns = $$('button', f);
        btns.forEach((b) => (b.disabled = true));
        try {
            const res = await fetch(f.action, { method: 'POST', body: new FormData(f), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' } });
            if (!res.ok && res.status !== 302) throw new Error(String(res.status));
            boardStale = true;
            const id = body.firstElementChild?.dataset.taskId;
            const card = $(`[data-task="${id}"]`, board);
            if (card) await open(card.dataset.show, id);
        } catch {
            btns.forEach((b) => (b.disabled = false));
            f.insertAdjacentHTML('beforeend', '<p class="mt-1 text-xs font-semibold text-red-600">That did not save. Check the fields and try again.</p>');
        }
    });
    body.addEventListener('change', (e) => { if (e.target.matches('input[type=file]')) { e.target.removeAttribute('onchange'); e.target.form.requestSubmit(); } }, true);
    const reallyClose = close;
    const closeAndRefresh = () => { reallyClose(); if (boardStale) location.reload(); };
    $('[data-drawer-close]', drawer)?.removeEventListener('click', close);
    $('[data-drawer-close]', drawer)?.addEventListener('click', closeAndRefresh);
    document.addEventListener('keydown', (e) => e.key === 'Escape' && boardStale && drawer.classList.contains('hidden') && location.reload());

    /* Comments / Activity tabs inside the loaded drawer */
    body.addEventListener('click', (e) => {
        const tab = e.target.closest('[data-tab]');
        if (!tab) return;
        const wrap = tab.closest('[data-tabs]');
        $$('[data-tab]', wrap).forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
        $$('[data-panel]', wrap).forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== tab.dataset.tab));
    });

    /* ‹ › quick move to the previous / next column (also the easy way on a phone) */
    board.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-step]');
        if (!btn) return;
        e.stopPropagation();
        const card = btn.closest('[data-task]');
        const cols = $$('[data-column]', board);
        const to = cols[cols.indexOf(card.closest('[data-column]')) + Number(btn.dataset.step)];
        if (!to) return;
        to.append(card);
        refreshCounts();
        try {
            await api(board.dataset.moveUrl, { method: 'POST', json: { task_id: Number(card.dataset.task), column_id: Number(to.dataset.column), order: orderOf(to) } });
        } catch { location.reload(); }
    }, true);

    const wanted = Number(board.dataset.openTask);
    if (wanted) {
        const card = $(`[data-task="${wanted}"]`, board);
        if (card) open(card.dataset.show, wanted);
    }
}

/* ---------- Web Push opt-in ---------- */
const b64 = (s) => {
    const pad = '='.repeat((4 - (s.length % 4)) % 4);
    const raw = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(raw, (c) => c.charCodeAt(0));
};

/* ---------- Alerts ---------- */
const isIOS = () => /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const isInstalled = () => matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
const sha256 = async (text) => Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256', new TextEncoder().encode(text))), (b) => b.toString(16).padStart(2, '0')).join('');
// navigator.serviceWorker.ready never settles if registration failed, so give up after 8 seconds.
const swReady = () => Promise.race([navigator.serviceWorker.ready, new Promise((_, no) => setTimeout(() => no(new Error('timeout')), 8000))]);

/** Returns { state, sub }. "on" means on for the signed-in account, not just for this browser. */
async function alertsState(data) {
    if (!data.vapid) return { state: 'server' };
    if (isIOS() && !isInstalled()) return { state: 'ios' }; // before the support check: Safari tabs have no push at all
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return { state: 'unsupported' };
    if (Notification.permission === 'denied') return { state: 'blocked' };
    const sub = await (await swReady()).pushManager.getSubscription();
    if (!sub || Notification.permission !== 'granted') return { state: 'off', sub };
    return { state: JSON.parse(data.endpoints || '[]').includes(await sha256(sub.endpoint)) ? 'on' : 'off', sub };
}

const ALERTS_COPY = {
    server: ['Alerts are not ready yet', 'Alerts have not been set up yet. Your updates still appear on this page.'],
    ios: ['iPhone or iPad: add to Home Screen first', 'Apple only allows alerts after you add Delta to your Home Screen and open it from there. Follow the steps below.'],
    unsupported: ['This browser can\'t show alerts', 'Try an up-to-date Chrome, Edge, Firefox or Safari. On an iPhone or iPad, you need iOS or iPadOS 16.4 or later.'],
    blocked: ['Alerts are blocked', 'Allow notifications for this site in your browser settings. If you use the Delta app, check its settings on your device. Then come back and choose Check again.'],
    off: ['Alerts are off on this device', 'Turn them on, then choose Allow when your device asks.'],
    on: ['Alerts are on for this device', 'Send a test to check that they arrive.'],
    error: ['We couldn\'t check this device', 'Check your internet connection, then try again.'],
};

function initAlerts() {
    initAlertsNudge();
    const panel = $('[data-alerts]');
    if (!panel) return;
    // Closed on phones so your alerts come first. "Set up alerts" links (#push-panel) open it.
    const setup = $('[data-alerts-setup]');
    const openFromLink = () => {
        if (!['#push-panel', '#install-panel'].includes(location.hash)) return;
        setup.open = true;
        $(location.hash)?.scrollIntoView();
    };
    if (setup) {
        if (matchMedia('(min-width: 1024px)').matches) setup.open = true;
        openFromLink();
        addEventListener('hashchange', openFromLink);
    }
    const el = (name) => $(`[data-alerts-${name}]`, panel);
    const result = (text) => (el('result').textContent = text);
    const buttons = ['on', 'off', 'test', 'retry'].map(el);
    let current = { state: 'checking' };

    const show = (next) => {
        current = next;
        el('box').dataset.state = next.state;
        [el('title').textContent, el('text').textContent] = ALERTS_COPY[next.state];
        const line = $('[data-alerts-summary]');
        if (line) line.textContent = ALERTS_COPY[next.state][0];
        el('on').hidden = next.state !== 'off';
        el('off').hidden = el('test').hidden = next.state !== 'on';
        el('retry').hidden = !['blocked', 'error'].includes(next.state);
        if (next.state === 'ios') $('[data-steps="ios"]')?.setAttribute('open', '');
    };
    const check = async () => show(await alertsState(panel.dataset).catch(() => ({ state: 'error' })));
    const busy = async (work, failed) => {
        buttons.forEach((b) => (b.disabled = true));
        result('');
        try { await work(); } catch (e) { result(e.status === 429 ? 'Please wait a minute, then try again.' : failed); await check(); }
        buttons.forEach((b) => (b.disabled = false));
        // The button that was pressed may be gone now: keep the keyboard on the next one.
        if (!document.activeElement || document.activeElement === document.body) buttons.find((b) => !b.hidden)?.focus();
    };
    const remember = async (endpoint, mine) => {
        const hash = await sha256(endpoint);
        const list = JSON.parse(panel.dataset.endpoints || '[]').filter((x) => x !== hash);
        panel.dataset.endpoints = JSON.stringify(mine ? [...list, hash] : list);
    };

    el('on').addEventListener('click', () => {
        // Ask first, straight from the tap: Safari refuses if anything is awaited before this line.
        const asked = Notification.requestPermission();
        busy(async () => {
            const answer = await asked;
            if (answer !== 'granted') {
                await check();
                return result(answer === 'denied' ? '' : 'Nothing changed. You can turn alerts on at any time.');
            }
            const reg = await swReady();
            const old = await reg.pushManager.getSubscription();
            if (old) await old.unsubscribe(); // left by another account, or by an older server key
            const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(panel.dataset.vapid) });
            await api(panel.dataset.subscribe, { method: 'POST', json: { ...sub.toJSON(), contentEncoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0] } });
            await remember(sub.endpoint, true);
            show({ state: 'on', sub });
        }, 'Alerts could not be turned on. Please try again.');
    });

    el('off').addEventListener('click', () => busy(async () => {
        const { endpoint } = current.sub;
        await api(panel.dataset.unsubscribe, { method: 'POST', json: { endpoint } });
        await remember(endpoint, false);
        await current.sub.unsubscribe();
        show({ state: 'off' });
        result('Alerts are off on this device. Your other devices have not changed.');
    }, 'Alerts could not be turned off. Please try again.'));

    el('test').addEventListener('click', () => busy(async () => {
        const { endpoint } = current.sub;
        const r = await api(panel.dataset.test, { method: 'POST', json: { endpoint } });
        if (r.expired) {
            await remember(endpoint, false);
            await current.sub.unsubscribe();
            show({ state: 'off' });
            return result('This device had stopped getting alerts. Turn them on again.');
        }
        result(r.sent ? 'Test sent. If nothing appears within a minute, check the notification settings on this device.' : 'The test could not be sent. Please try again later.');
    }, 'The test could not be sent. Please try again.'));

    el('retry').addEventListener('click', () => busy(check, ''));
    document.addEventListener('visibilitychange', () => !document.hidden && current.state === 'blocked' && check());

    const platform = isIOS() ? 'ios' : /Android/.test(navigator.userAgent) ? 'android' : 'computer';
    if (!isInstalled()) $(`[data-steps="${platform}"]`)?.setAttribute('open', '');
    check();
}

/* Dashboard card. It never asks for permission; it only links to the Alerts page. */
async function initAlertsNudge() {
    const card = $('[data-alerts-nudge]');
    if (!card) return;
    const key = 'delta-alerts-nudge';
    try { if (Date.now() - Number(localStorage.getItem(key) || 0) < 30 * 864e5) return; } catch { /* private window */ }
    const { state } = await alertsState(card.dataset).catch(() => ({ state: 'error' }));
    card.hidden = !['off', 'ios'].includes(state);
    $('[data-nudge-dismiss]', card).addEventListener('click', () => {
        card.hidden = true;
        $('#admin-main')?.focus({ preventScroll: true }); // keep keyboard focus on the page
        try { localStorage.setItem(key, String(Date.now())); } catch { /* shows again next time */ }
    });
}

/* ---------- @mention autocomplete (chat + task comments) ---------- */
function initMentions() {
    // Fires for normal sends and for every new FormData(form), so all message boxes are covered.
    document.addEventListener('formdata', (e) => $$('textarea[data-mentions]', e.target).forEach((area) => {
        if (e.formData.has(area.name)) e.formData.set(area.name, encodeMentions(area.value, mentionList(area)));
    }));

    let menu = null;
    let state = null; // { area, options, index, start }

    const close = () => {
        menu?.remove();
        menu = null;
        state = null;
    };

    const insert = (option) => {
        const { area, start } = state;
        const end = area.selectionStart;
        const token = `${mentionText(option, state.options_all)} `;
        area.value = area.value.slice(0, start) + token + area.value.slice(end);
        area.selectionStart = area.selectionEnd = start + token.length;
        area.focus();
        close();
    };

    const draw = () => {
        if (!menu) {
            menu = document.createElement('ul');
            menu.setAttribute('role', 'listbox');
            menu.dataset.mentionMenu = '';
        menu.className = 'fixed z-[70] max-h-56 overflow-y-auto rounded-xl bg-white py-1 text-sm shadow-xl ring-1 ring-navy-200';
            document.body.append(menu);
        }
        const r = state.area.getBoundingClientRect();
        menu.style.left = `${Math.max(8, r.left)}px`;
        menu.style.width = `${Math.min(r.width, window.innerWidth - 16)}px`;
        const below = r.bottom + 230 < window.innerHeight;
        menu.style.top = below ? `${r.bottom + 4}px` : '';
        menu.style.bottom = below ? '' : `${window.innerHeight - r.top + 4}px`;
        menu.replaceChildren(
            ...state.options.map((o, i) => {
                const li = document.createElement('li');
                li.setAttribute('role', 'option');
                li.className = `cursor-pointer px-3 py-2 ${i === state.index ? 'bg-river-50 font-medium' : ''}`;
                li.textContent = o.name;
                // pointerdown (not click) keeps focus in the textarea and works for touch.
                li.addEventListener('pointerdown', (e) => {
                    e.preventDefault();
                    insert(o);
                });
                return li;
            }),
        );
    };

    document.addEventListener('input', (e) => {
        const area = e.target;
        if (!(area instanceof HTMLTextAreaElement) || !area.dataset.mentions) return;
        let list = [];
        try {
            list = JSON.parse(area.dataset.mentions);
        } catch {
            return;
        }
        const before = area.value.slice(0, area.selectionStart);
        const m = before.match(/(?:^|\s)@([^\s@\[\]()]{0,30})$/u);
        if (!m) return close();
        const q = m[1].toLowerCase();
        const options = list
            .filter((o) => o.name.toLowerCase().split(/\s+/).some((w) => w.startsWith(q)) || o.name.toLowerCase().startsWith(q))
            .slice(0, 8);
        if (!options.length) return close();
        state = { area, options, options_all: list, index: 0, start: area.selectionStart - m[1].length - 1 };
        draw();
    });

    document.addEventListener(
        'keydown',
        (e) => {
            if (!state || e.target !== state.area) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                const n = state.options.length;
                state.index = (state.index + (e.key === 'ArrowDown' ? 1 : n - 1)) % n;
                draw();
            } else if (e.key === 'Enter' || e.key === 'Tab') {
                e.preventDefault();
                e.stopPropagation();
                insert(state.options[state.index]);
            } else if (e.key === 'Escape') {
                e.stopPropagation();
                close();
            }
        },
        true,
    );
    document.addEventListener('focusout', (e) => state && e.target === state.area && setTimeout(close, 150));
}

/* ---------- Drag-to-reorder rows in admin lists with a sort_order ---------- */
function initReorder() {
    const body = $('tbody[data-reorder]');
    if (!body) return;
    let row = null;
    body.addEventListener('dragstart', (e) => {
        row = e.target.closest('tr[data-id]');
        row?.classList.add('opacity-50');
        e.dataTransfer.effectAllowed = 'move';
    });
    body.addEventListener('dragover', (e) => {
        if (!row) return;
        e.preventDefault();
        const over = e.target.closest('tr[data-id]');
        if (over && over !== row) {
            const after = e.clientY > over.getBoundingClientRect().top + over.offsetHeight / 2;
            over.parentNode.insertBefore(row, after ? over.nextSibling : over);
        }
    });
    body.addEventListener('dragend', async () => {
        row?.classList.remove('opacity-50');
        row = null;
        try {
            await api(body.dataset.reorder, { method: 'POST', json: { ids: $$('tr[data-id]', body).map((r) => Number(r.dataset.id)) } });
        } catch {
            alert('The new order could not be saved. The page will reload.');
            location.reload();
        }
    });
}

/* ---------- Install: every [data-install] button. Browsers that don't offer it keep the written steps. ---------- */
function initInstall() {
    const buttons = $$('[data-install]');
    const note = $('[data-installed]');
    if (note) note.hidden = !isInstalled();
    let prompt = null;
    const toggle = (on) => buttons.forEach((b) => (b.hidden = !on));
    window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); prompt = e; toggle(true); });
    window.addEventListener('appinstalled', () => toggle(false));
    buttons.forEach((b) => b.addEventListener('click', async () => {
        if (!prompt) return;
        prompt.prompt();
        await prompt.userChoice;
        prompt = null; // a prompt can be used only once
        toggle(false);
    }));
}

/* ---------- Profile: photo preview and removal, password box for e-mail changes ---------- */
function initProfile() {
    const page = $('[data-profile-page]');
    if (!page) return;

    $$('[data-photo-form]', page).forEach((form) => {
        const input = $('[data-photo-input]', form);
        const remove = $('[data-photo-remove]', form);
        const avatar = $('[data-photo-preview]', form);
        const error = $('[data-photo-error]', form);
        const status = $('[data-photo-status]', form);
        const saved = $('img', avatar)?.getAttribute('src') ?? null;
        let url = null;
        const draw = (src) => {
            $('img', avatar)?.remove();
            if (!src) return;
            const img = document.createElement('img');
            img.src = src;
            img.alt = '';
            avatar.append(img);
        };
        const fail = (text) => {
            error.textContent = text;
            error.hidden = !text;
            if (text) input.setAttribute('aria-invalid', 'true');
            else input.removeAttribute('aria-invalid');
        };
        input.addEventListener('change', () => {
            if (url) URL.revokeObjectURL(url);
            url = null;
            const f = input.files[0];
            const problem = !f ? '' : !['image/jpeg', 'image/png', 'image/webp'].includes(f.type) ? 'Choose a JPG, PNG or WebP photo.'
                : f.size > 8 * 1024 * 1024 ? 'That photo is over 8 MB. Choose a smaller one.' : '';
            fail(problem);
            if (problem) input.value = '';
            const ok = f && !problem;
            if (ok) url = URL.createObjectURL(f);
            if (remove) remove.checked = false;
            draw(ok ? url : saved);
            status.textContent = ok ? 'New photo chosen. It is not saved yet.' : '';
        });
        remove?.addEventListener('change', () => {
            if (url) URL.revokeObjectURL(url);
            url = null;
            input.value = '';
            fail('');
            draw(remove.checked ? null : saved);
            status.textContent = remove.checked ? 'Your photo will be removed when you save.' : '';
        });
    });

    const email = $('[data-email-input]', page);
    const block = $('[data-email-password]', page);
    if (email && block) {
        const password = $('input', block);
        const sync = () => {
            const changed = email.value.trim().toLowerCase() !== email.dataset.saved.toLowerCase();
            block.hidden = !changed && !('hasError' in block.dataset);
            password.required = changed;
            if (block.hidden) password.value = '';
        };
        email.addEventListener('input', sync);
        sync();
    }
    $('[aria-invalid="true"]', page)?.focus(); // after a failed save, go straight to the problem
}

// Each part starts on its own: an error in one is still reported, but never stops the rest.
[
    initMessenger, () => initChat(api, initChatList(api)), initWidget, initInstall, initReorder,
    initMentions, initDirectPicker, initKanban, initAlerts, initProfile,
].forEach((start) => {
    try {
        start();
    } catch (error) {
        setTimeout(() => { throw error; });
    }
});
