/**
 * Internal workspace: chat polling, Kanban drag-and-drop, task drawer, Web Push opt-in.
 * Vanilla JS, no inline handlers (strict CSP). Every page still works without it.
 */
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
    if (!res.ok) throw new Error(String(res.status));
    return res.json();
}

/* ---------- Service worker (needed for push; also makes the site installable) ---------- */
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

/* ---------- Chat: poll every ~10 s, AJAX send, edit / delete own messages ---------- */
function initChat() {
    const chat = $('#chat');
    const log = $('#chat-log');
    const form = $('#chat-form');
    if (!chat || !log || !form) return;

    const urlFor = (tpl, id) => tpl.replace(/\/0(\/|$)/, `/${id}$1`);
    let signature = '';
    let busy = false;

    const render = (messages) => {
        const sig = JSON.stringify(messages.map((m) => [m.id, m.html, m.edited]));
        if (sig === signature) return;
        const stick = log.scrollTop + log.clientHeight >= log.scrollHeight - 40;
        signature = sig;
        /* Messenger-style bubbles: mine right (blue), others left (grey), consecutive
           messages from one person grouped, day separators, time gaps > 15 min marked. */
        const isGroup = chat.dataset.group === '1';
        const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };
        const nodes = [];
        if (!messages.length) nodes.push(el('p', 'py-16 text-center text-sm text-slate-400', 'No messages yet. Say hello 👋'));
        messages.forEach((m, i) => {
            const prev = messages[i - 1];
            const next = messages[i + 1];
            if (!prev || prev.day !== m.day) nodes.push(el('p', 'my-4 text-center text-[0.7rem] font-semibold uppercase tracking-wide text-slate-400', m.day));
            else if (m.ts - prev.ts > 900) nodes.push(el('p', 'my-3 text-center text-[0.7rem] text-slate-400', m.clock));
            const joinPrev = prev && prev.user_id === m.user_id && prev.day === m.day && m.ts - prev.ts <= 900;
            const joinNext = next && next.user_id === m.user_id && next.day === m.day && next.ts - m.ts <= 900;

            const row = el('div', `group flex items-end gap-2 ${m.mine ? 'justify-end' : ''} ${joinPrev ? 'mt-0.5' : 'mt-3'}`);
            row.dataset.message = m.id;

            if (!m.mine) {
                const av = el('span', `grid size-7 shrink-0 place-items-center rounded-full bg-slate-700 text-[0.6rem] font-semibold text-white ${joinNext ? 'invisible' : ''}`, m.initials);
                av.title = m.author;
                row.append(av);
            }
            const col = el('div', `flex max-w-[78%] flex-col ${m.mine ? 'items-end' : 'items-start'}`);
            if (!m.mine && isGroup && !joinPrev) col.append(el('span', 'mb-0.5 ml-3 text-[0.7rem] text-slate-500', m.author));

            const r = m.mine
                ? `rounded-[1.15rem] ${joinPrev ? 'rounded-tr-md' : ''} ${joinNext ? 'rounded-br-md' : ''}`
                : `rounded-[1.15rem] ${joinPrev ? 'rounded-tl-md' : ''} ${joinNext ? 'rounded-bl-md' : ''}`;
            if (m.body) {
                const b = el('div', `${r} whitespace-pre-line break-words px-3.5 py-2 text-[0.94rem] leading-snug ${m.mine ? 'bg-sky-600 text-white [&_.mention]:text-white [&_.mention]:underline' : 'bg-slate-100 text-slate-900'}`);
                b.innerHTML = m.html; // server-escaped, mentions highlighted
                b.title = `${m.clock}${m.edited ? ' · edited' : ''}`;
                col.append(b);
            }
            if (m.attachment) {
                const a = el('a', m.attachment.image ? 'mt-0.5 block overflow-hidden rounded-2xl ring-1 ring-slate-200' : `mt-0.5 inline-flex items-center gap-2 rounded-2xl px-3.5 py-2 text-sm font-medium ${m.mine ? 'bg-sky-50 text-sky-800' : 'bg-slate-100 text-slate-800'}`);
                a.href = m.attachment.url;
                if (m.attachment.image) { const img = el('img', 'max-h-64 max-w-full object-cover'); img.src = m.attachment.url; img.alt = m.attachment.name; img.loading = 'lazy'; a.append(img); }
                else a.textContent = `📎 ${m.attachment.name}`;
                col.append(a);
            }
            if (m.edited) col.append(el('span', 'mx-3 mt-0.5 text-[0.65rem] text-slate-400', 'Edited'));

            if (m.mine) {
                const actions = el('div', 'mb-1 flex shrink-0 gap-0.5 opacity-0 transition group-hover:opacity-100 focus-within:opacity-100');
                for (const [label, act, icon] of [['Edit', 'edit', '✎'], ['Delete', 'delete', '🗑']]) {
                    const btn = el('button', 'grid size-7 place-items-center rounded-full text-xs text-slate-500 hover:bg-slate-100', icon);
                    btn.type = 'button';
                    btn.title = label;
                    btn.setAttribute('aria-label', `${label} message`);
                    btn.dataset.act = act;
                    btn.dataset.id = m.id;
                    btn.dataset.body = m.body ?? '';
                    actions.append(btn);
                }
                row.append(actions);
            }
            row.append(col);
            nodes.push(row);
        });
        log.replaceChildren(...nodes);
        if (stick) log.scrollTop = log.scrollHeight;
    };

    const poll = async () => {
        if (busy || document.hidden) return;
        try {
            const data = await api(chat.dataset.poll);
            render(data.messages);
        } catch {
            /* offline or session ended: try again next tick */
        }
    };

    log.scrollTop = log.scrollHeight;
    poll();
    setInterval(poll, 10000);
    document.addEventListener('visibilitychange', () => !document.hidden && poll());

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        busy = true;
        try {
            await api(chat.dataset.send, { method: 'POST', form: new FormData(form) });
            form.reset();
        } catch {
            alert('The message could not be sent. Write something or attach a file under 10 MB.');
        } finally {
            busy = false;
            signature = '';
            await poll();
            log.scrollTop = log.scrollHeight;
        }
    });

    log.addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-act]');
        if (!btn) return;
        const url = urlFor(btn.dataset.act === 'edit' ? chat.dataset.edit : chat.dataset.delete, btn.dataset.id);
        try {
            if (btn.dataset.act === 'edit') {
                const body = prompt('Edit your message', btn.dataset.body);
                if (body === null || body.trim() === '') return;
                await api(url, { method: 'PUT', json: { body } });
            } else {
                if (!confirm('Delete this message?')) return;
                await api(url, { method: 'DELETE' });
            }
            signature = '';
            poll();
        } catch {
            alert('That did not work.');
        }
    });

    /* Enter sends, Shift+Enter = new line (unless the @-mention list is open) */
    const box = $('textarea[name="body"]', form);
    box?.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' || e.shiftKey || e.isComposing || e.defaultPrevented) return;
        if ($('[data-mention-menu]:not(.hidden)')) return;
        e.preventDefault();
        if (box.value.trim() || $('[data-file-input]', form)?.files.length) form.requestSubmit();
    });
    const grow = () => { if (!box) return; box.style.height = 'auto'; box.style.height = `${Math.min(box.scrollHeight, 160)}px`; };
    box?.addEventListener('input', grow);
    form.addEventListener('reset', () => setTimeout(() => { grow(); fileChip(); }));

    const file = $('[data-file-input]', form);
    const chip = $('[data-file-chip]', form);
    const fileChip = () => {
        if (!chip) return;
        const f = file?.files[0];
        chip.classList.toggle('hidden', !f);
        chip.classList.toggle('flex', !!f);
        if (f) $('[data-file-name]', chip).textContent = `📎 ${f.name}`;
    };
    file?.addEventListener('change', fileChip);
    $('[data-file-clear]', form)?.addEventListener('click', () => { file.value = ''; fileChip(); });
}

/* ---------- EON-style floating Messaging panel (every admin page) ---------- */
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
            <span class="min-w-0 flex-1"><span class="block truncate text-[13px] ${o.unread ? 'font-bold text-slate-900' : 'font-medium text-slate-800'}">${esc(o.name)}</span>
            <span class="block truncate text-[11px] ${o.unread ? 'font-semibold text-slate-700' : 'text-slate-400'}">${esc(o.sub)}</span></span>
            ${o.unread ? `<span class="min-w-5 rounded-full bg-red-600 px-1.5 text-center text-[10px] font-bold leading-5 text-white">${o.unread}</span>` : ''}</button></li>`;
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
                avatar: `<span class="grid size-9 place-items-center rounded-full bg-slate-700 text-[11px] font-semibold text-white">${esc(p.initials)}</span>`,
                dot: `<span class="absolute -bottom-0.5 -right-0.5 size-3 rounded-full ring-2 ring-white ${p.online ? 'bg-emerald-500' : 'bg-slate-300'}"></span>`,
            })));
        }
        items.innerHTML = out.join('') || '<li class="px-4 py-8 text-center text-xs text-slate-400">Nobody here</li>';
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
            const day = !prev || prev.day !== m.day ? `<p class="my-2 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-400">${esc(m.day)}</p>` : '';
            const join = prev && prev.user_id === m.user_id && prev.day === m.day;
            const who = !m.mine && !join && !active.direct ? `<span class="mb-0.5 ml-2 block text-[10px] text-slate-500">${esc(m.author)}</span>` : '';
            const file = m.attachment ? (m.attachment.image ? `<a href="${m.attachment.url}" class="mt-0.5 block overflow-hidden rounded-xl"><img src="${m.attachment.url}" alt="" class="max-h-40"></a>` : `<a href="${m.attachment.url}" class="mt-0.5 block rounded-xl bg-white px-3 py-1.5 text-xs font-medium text-indigo-700 ring-1 ring-slate-200">📎 ${esc(m.attachment.name)}</a>`) : '';
            const text = m.body ? `<div class="whitespace-pre-line break-words rounded-2xl px-3 py-1.5 text-[13px] ${m.mine ? 'bg-indigo-600 text-white' : 'bg-white text-slate-900 ring-1 ring-slate-200'}" title="${esc(m.clock)}">${m.html}</div>` : '';
            return `${day}<div class="${join ? 'mt-0.5' : 'mt-2'} flex ${m.mine ? 'justify-end' : 'justify-start'}"><div class="flex max-w-[80%] flex-col ${m.mine ? 'items-end' : 'items-start'}">${who}${text}${file}</div></div>`;
        }).join('') : '<p class="py-10 text-center text-xs text-slate-400">No messages yet. Say hello 👋</p>';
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
        logEl.innerHTML = '<p class="py-10 text-center text-xs text-slate-400">Loading…</p>';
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
    $('input[type=file]', form).addEventListener('change', () => form.requestSubmit());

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

    const search = $('[data-chat-search]');
    if (!search) return;
    let tab = 'all';
    const apply = () => {
        const q = search.value.trim().toLowerCase();
        $$('[data-chat-item]').forEach((li) => {
            const ok = (!q || li.dataset.name.includes(q))
                && (tab === 'all' || (tab === 'unread' && li.dataset.unread !== '0') || li.dataset.kind === tab);
            li.classList.toggle('hidden', !ok);
        });
    };
    search.addEventListener('input', apply);
    $$('[data-chat-tab]').forEach((b) => b.addEventListener('click', () => {
        tab = b.dataset.chatTab;
        $$('[data-chat-tab]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
        apply();
    }));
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
    });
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
                    <div class="max-h-56 overflow-y-auto">${members.map((m) => `<label data-name="${esc(m.name.toLowerCase())}" class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-[13px] hover:bg-gray-50"><input type="checkbox" value="${m.id}" ${sel.includes(String(m.id)) ? 'checked' : ''} class="accent-blue-600"><span class="grid size-6 place-items-center rounded-full bg-indigo-500 text-[10px] font-semibold text-white">${esc(m.initials)}</span><span class="truncate">${esc(m.name)}</span></label>`).join('')}</div>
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

function initPush() {
    const panel = $('#push-panel');
    const btn = panel && $('[data-push-toggle]', panel);
    const status = panel && $('[data-push-status]', panel);
    if (!btn) return;
    const say = (t) => status && (status.textContent = t);

    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        btn.disabled = true;
        say('This browser cannot receive push. On iPhone, add the site to your Home Screen first.');
        return;
    }

    const refresh = async () => {
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        btn.textContent = sub ? 'Turn off notifications on this device' : 'Turn on notifications';
        btn.dataset.on = sub ? '1' : '';
    };
    refresh().catch(() => {});

    btn.addEventListener('click', async () => {
        try {
            const reg = await navigator.serviceWorker.ready;
            const existing = await reg.pushManager.getSubscription();
            if (existing) {
                await api(panel.dataset.unsubscribe, { method: 'POST', json: { endpoint: existing.endpoint } });
                await existing.unsubscribe();
                say('Notifications are off on this device.');
            } else {
                if ((await Notification.requestPermission()) !== 'granted') return say('Permission was not granted.');
                const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(panel.dataset.vapid) });
                await api(panel.dataset.subscribe, { method: 'POST', json: { ...sub.toJSON(), contentEncoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0] } });
                say('Notifications are on for this device.');
            }
            refresh();
        } catch {
            say('Could not change notification settings. Try again.');
        }
    });
}


/* ---------- @mention autocomplete (chat + task comments) ---------- */
function initMentions() {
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
        const token = `@[${option.name}](user:${option.id}) `;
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
        state = { area, options, index: 0, start: area.selectionStart - m[1].length - 1 };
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

/* ---------- PWA install prompt ---------- */
function initInstall() {
    const btn = $('[data-install]');
    if (!btn) return;
    let deferred = null;
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferred = e;
        btn.hidden = false;
    });
    btn.addEventListener('click', async () => {
        if (!deferred) return;
        deferred.prompt();
        await deferred.userChoice;
        deferred = null;
        btn.hidden = true;
    });
    window.addEventListener('appinstalled', () => (btn.hidden = true));
}

initChat();
initMessenger();
initWidget();
initInstall();
initReorder();
initMentions();
initDirectPicker();
initKanban();
initPush();
