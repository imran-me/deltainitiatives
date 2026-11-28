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
        log.replaceChildren(
            ...messages.map((m) => {
                const row = document.createElement('div');
                row.className = 'group flex gap-3';
                row.dataset.message = m.id;

                const avatar = document.createElement('span');
                avatar.className = 'inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-navy-900 text-[0.65rem] font-semibold text-white';
                avatar.textContent = m.initials;

                const col = document.createElement('div');
                col.className = 'min-w-0';
                const meta = document.createElement('p');
                meta.className = 'text-xs text-navy-500';
                const who = document.createElement('span');
                who.className = 'font-semibold text-navy-900';
                who.textContent = m.author;
                meta.append(who, ` · ${m.time}${m.edited ? ' · edited' : ''}`);
                col.append(meta);

                if (m.body) {
                    const p = document.createElement('p');
                    p.className = 'text-sm whitespace-pre-line text-navy-900';
                    p.innerHTML = m.html; // server-escaped, mentions highlighted
                    col.append(p);
                }
                if (m.attachment) {
                    const a = document.createElement('a');
                    a.className = 'text-sm text-river-700 underline';
                    a.href = m.attachment.url;
                    a.textContent = m.attachment.name;
                    col.append(a);
                }
                if (m.mine) {
                    const actions = document.createElement('p');
                    actions.className = 'mt-0.5 text-xs text-navy-400';
                    for (const [label, act] of [['Edit', 'edit'], ['Delete', 'delete']]) {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'mr-3 hover:text-navy-900';
                        b.dataset.act = act;
                        b.dataset.id = m.id;
                        b.dataset.body = m.body ?? '';
                        b.textContent = label;
                        actions.append(b);
                    }
                    col.append(actions);
                }
                row.append(avatar, col);
                return row;
            }),
        );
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

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && e.target.closest('#chat-form')) form.requestSubmit();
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
    let dragging = null;

    const orderOf = (col) => $$('[data-task]', col).map((el) => Number(el.dataset.task));

    board.addEventListener('dragstart', (e) => {
        const card = e.target.closest('[data-task]');
        if (!card) return;
        dragging = card;
        card.classList.add('opacity-50');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', card.dataset.task);
    });
    board.addEventListener('dragend', () => dragging?.classList.remove('opacity-50'));

    const after = (col, y) => {
        const cards = $$('[data-task]:not(.opacity-50)', col);
        return cards.find((c) => y < c.getBoundingClientRect().top + c.offsetHeight / 2) ?? null;
    };

    board.addEventListener('dragover', (e) => {
        const col = e.target.closest('[data-column]');
        if (!col || !dragging) return;
        e.preventDefault();
        col.insertBefore(dragging, after(col, e.clientY));
    });

    board.addEventListener('drop', async (e) => {
        const col = e.target.closest('[data-column]');
        if (!col || !dragging) return;
        e.preventDefault();
        try {
            await api(board.dataset.moveUrl, {
                method: 'POST',
                json: { task_id: Number(dragging.dataset.task), column_id: Number(col.dataset.column), order: orderOf(col) },
            });
        } catch {
            alert('The task could not be moved. The page will reload.');
            location.reload();
        }
    });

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
    document.addEventListener('keydown', (e) => e.key === 'Escape' && close());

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
initInstall();
initReorder();
initMentions();
initDirectPicker();
initKanban();
initPush();
