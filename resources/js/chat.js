/**
 * Messenger page: bubbles, "Seen", reactions, replies, forwarding, pins, editing,
 * pasted / dropped images, and a chat list that refreshes itself.
 * Text is always set with textContent; only m.html (escaped on the server) uses innerHTML.
 */
import { decodeMentions, encodeMentions, mentionList } from './mentions.js';

const $ = (s, root = document) => root.querySelector(s);
const $$ = (s, root = document) => Array.from(root.querySelectorAll(s));
const IMAGES = ['image/png', 'image/jpeg', 'image/webp'];

const el = (tag, cls, text) => {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
};

/** Small message at the bottom of the screen, read out by screen readers. */
export function toast(text) {
    let box = $('#chat-toast');
    if (!box) {
        box = el('div', 'pointer-events-none fixed inset-x-4 bottom-36 z-[90] mx-auto w-fit max-w-sm rounded-xl bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl transition-opacity');
        box.id = 'chat-toast';
        box.setAttribute('role', 'status');
        document.body.append(box);
    }
    box.textContent = text;
    box.style.opacity = '1';
    clearTimeout(box.timer);
    box.timer = setTimeout(() => (box.style.opacity = '0'), 4000);
}

export function initChatList(api) {
    const list = $('[data-chat-list]');
    const search = $('[data-chat-search]');
    if (!list || !search) return () => {};
    const heading = { all: 'No chats match.', unread: "You're all caught up.", groups: 'No groups yet.', people: 'Nobody matches.' };
    let tab = 'all';
    let last = '';
    let loading = false;

    const apply = () => {
        const q = search.value.trim().toLowerCase();
        let shown = 0;
        let more = 0;
        $$('[data-chat-item]', list).forEach((li) => {
            const ok = (!q || li.dataset.name.includes(q)) && (tab === 'all' || (tab === 'unread' && li.dataset.unread !== '0') || li.dataset.kind === tab);
            li.hidden = !ok;
            if (ok) shown += 1;
            if (ok && 'more' in li.dataset) more += 1;
        });
        const h = $('[data-chat-heading]', list);
        if (h) h.hidden = !more;
        const empty = $('[data-chat-empty]', list);
        if (empty) {
            empty.hidden = shown > 0;
            empty.textContent = heading[q ? (tab === 'people' ? 'people' : 'all') : tab];
        }
    };

    const refresh = async () => {
        if (loading || document.hidden) return;
        loading = true;
        try {
            const { html } = await api(list.dataset.url);
            // Don't replace rows under someone's keyboard focus.
            if (html !== last && !list.contains(document.activeElement)) {
                const top = list.scrollTop;
                list.innerHTML = html; // rendered by our own Blade partial
                list.scrollTop = top;
                last = html;
                apply();
            }
        } catch {
            /* offline: next round */
        } finally {
            loading = false;
        }
    };

    search.addEventListener('input', apply);
    $$('[data-chat-tab]').forEach((b) => b.addEventListener('click', () => {
        tab = b.dataset.chatTab;
        $$('[data-chat-tab]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
        apply();
    }));
    setInterval(refresh, 15000);
    document.addEventListener('visibilitychange', () => !document.hidden && refresh());
    return refresh;
}

export function initChat(api, refreshList) {
    const chat = $('#chat');
    const log = $('#chat-log');
    const form = $('#chat-form');
    if (!chat || !log || !form) return;

    const reactions = JSON.parse(chat.dataset.reactions);
    const isGroup = chat.dataset.group === '1';
    const url = (id, action = '') => `${chat.dataset.message}/${id}${action}`;
    const box = $('textarea[name="body"]', form);
    const fileInput = $('[data-file-input]', form);
    const sendBtn = $('[data-send-button]', form);
    const jump = $('[data-jump-latest]', chat);
    const coarse = matchMedia('(hover: none)');
    const calm = matchMedia('(prefers-reduced-motion: reduce)');

    let messages = [];
    let signature = '';
    let first = true;
    let saving = false;
    let pending = []; // shown as "Sending…" until the server has them
    let outbox = Promise.resolve(); // one at a time, in the order they were sent
    let editing = null;
    let polling = null;

    const atBottom = () => log.scrollTop + log.clientHeight >= log.scrollHeight - 60;
    const toBottom = () => { log.scrollTop = log.scrollHeight; jump.hidden = true; };

    /* ---------- Drawing ---------- */
    const seenText = (id, reads, audience) => {
        const names = reads.filter((r) => r.upto >= id).map((r) => r.name);
        if (!names.length) return 'Sent';
        if (!isGroup) return 'Seen';
        if (names.length >= audience) return 'Seen by everyone';
        return `Seen by ${names.slice(0, 3).join(', ')}${names.length > 3 ? ` and ${names.length - 3} more` : ''}`;
    };

    const bubble = (m, i, all, seen) => {
        const prev = all[i - 1];
        const next = all[i + 1];
        const joinPrev = prev && prev.user_id === m.user_id && prev.day === m.day && m.ts - prev.ts <= 900;
        const joinNext = next && next.user_id === m.user_id && next.day === m.day && next.ts - m.ts <= 900;

        const row = el('div', `group/msg flex items-end gap-2 rounded-xl ${m.mine ? 'flex-row-reverse' : ''} ${joinPrev ? 'mt-1' : 'mt-3'}`);
        row.id = `message-${m.id}`;
        row.dataset.message = m.id;

        if (!m.mine) {
            const hide = joinNext ? 'invisible' : '';
            // Same as <x-staff-avatar>: initials stay underneath, in case the photo can't load.
            const av = el('span', `staff-av ${hide}`);
            av.dataset.size = 'sm';
            av.dataset.tone = String((m.user_id ?? 0) % 6);
            av.setAttribute('aria-hidden', 'true');
            av.append(el('span', '', m.initials));
            if (m.photo) {
                const img = document.createElement('img');
                img.src = m.photo;
                img.alt = '';
                av.append(img);
            }
            row.append(av);
        }

        const col = el('div', `flex min-w-0 max-w-[78%] flex-col ${m.mine ? 'items-end' : 'items-start'}`);
        if (!m.mine && isGroup && !joinPrev) col.append(el('span', 'mb-0.5 ml-3 text-xs text-slate-600', m.author));
        else col.append(el('span', 'sr-only', `${m.mine ? 'You' : m.author}:`));
        if (m.forwarded) col.append(el('span', 'mx-3 mb-0.5 text-xs text-slate-600', '↪ Forwarded'));
        if (m.reply) {
            const quote = el('button', 'mb-0.5 max-w-full rounded-xl border-l-4 border-sky-700 bg-slate-50 px-3 py-1.5 text-left text-xs text-slate-700 hover:bg-slate-100');
            quote.type = 'button';
            quote.dataset.jump = m.reply.id;
            quote.append(el('span', 'block truncate font-semibold text-slate-900', m.reply.author ?? ''), el('span', 'block truncate', m.reply.text));
            col.append(quote);
        }
        if (m.body) {
            const r = m.mine
                ? `${joinPrev ? 'rounded-tr-md' : ''} ${joinNext ? 'rounded-br-md' : ''}`
                : `${joinPrev ? 'rounded-tl-md' : ''} ${joinNext ? 'rounded-bl-md' : ''}`;
            const b = el('div', `max-w-full rounded-[1.15rem] ${r} px-3.5 py-2 text-[0.95rem] leading-snug [overflow-wrap:anywhere] ${m.mine ? 'bg-sky-700 text-white' : 'bg-slate-100 text-slate-900'}`);
            b.innerHTML = m.html; // escaped on the server, mentions highlighted
            b.title = `${m.time}${m.edited ? ' · edited' : ''}`;
            b.dataset.bubble = '';
            col.append(b);
        }
        if (m.attachment) {
            const a = el('a', m.attachment.image
                ? 'mt-0.5 block overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200'
                : 'mt-0.5 inline-flex min-h-11 max-w-full items-center gap-2 rounded-2xl bg-slate-100 px-3.5 py-2 text-sm font-medium text-slate-900 ring-1 ring-slate-200');
            a.href = m.attachment.url;
            if (m.attachment.image) {
                a.target = '_blank';
                a.rel = 'noopener';
                const img = el('img', 'max-h-72 min-h-16 w-auto max-w-full object-contain');
                img.src = m.attachment.url;
                img.alt = m.attachment.name;
                img.addEventListener('load', () => img.dataset.stick && toBottom(), { once: true });
                a.append(img);
            } else a.append(el('span', 'truncate', `📎 ${m.attachment.name}`));
            col.append(a);
        }
        if (m.reactions.length) {
            const line = el('div', 'z-[1] -mt-1 flex flex-wrap gap-1 px-1');
            m.reactions.forEach((x) => {
                const b = el('button', `min-h-8 [@media(hover:none)]:min-h-11 [@media(hover:none)]:min-w-11 rounded-full px-2 text-xs font-semibold shadow-sm ring-1 ${x.mine ? 'bg-sky-100 text-sky-900 ring-sky-700' : 'bg-white text-slate-800 ring-slate-300'}`, `${x.emoji} ${x.count}`);
                b.type = 'button';
                b.title = x.names.join(', ');
                b.setAttribute('aria-label', `${x.emoji} from ${x.names.join(', ')}. ${x.mine ? 'Remove yours' : 'Add yours'}`);
                b.setAttribute('aria-pressed', String(x.mine));
                b.dataset.react = x.key;
                line.append(b);
            });
            col.append(line);
        }
        const meta = [m.edited && 'Edited', m.pinned && '📌 Pinned', seen].filter(Boolean).join(' · ');
        if (meta) col.append(el('span', 'mx-2 mt-0.5 text-xs text-slate-600', meta));
        row.append(col);

        const more = el('button', 'grid size-9 [@media(hover:none)]:size-11 shrink-0 place-items-center self-center rounded-full text-lg text-slate-600 opacity-0 transition-opacity hover:bg-slate-100 focus-visible:opacity-100 group-hover/msg:opacity-100 aria-expanded:bg-slate-100 aria-expanded:opacity-100 [@media(hover:none)]:opacity-100', '⋯');
        more.type = 'button';
        more.dataset.more = '';
        more.title = 'React, reply and more';
        more.setAttribute('aria-label', `React, reply and more: ${m.mine ? 'your message' : `message from ${m.author}`}`);
        more.setAttribute('aria-haspopup', 'dialog');
        more.setAttribute('aria-expanded', 'false');
        row.append(more);
        return row;
    };

    const drawPending = () => {
        $$('[data-pending]', log).forEach((n) => n.remove());
        pending.forEach((job) => {
            const row = el('div', 'mt-1 flex flex-col items-end');
            row.dataset.pending = '';
            if (job.text) row.append(el('div', 'max-w-[78%] whitespace-pre-line rounded-[1.15rem] bg-sky-700 px-3.5 py-2 text-[0.95rem] leading-snug text-white [overflow-wrap:anywhere]', plain({ body: job.text })));
            if (job.file) row.append(el('div', 'mt-0.5 max-w-[78%] truncate rounded-2xl bg-slate-100 px-3.5 py-2 text-sm text-slate-900', `📎 ${job.file.name}`));
            row.append(el('span', 'mx-2 mt-0.5 text-xs text-slate-600', 'Sending…'));
            log.append(row);
        });
    };

    const render = (data) => {
        const sig = JSON.stringify([data.messages.map((m) => [m.id, m.html, m.edited, m.pinned, m.reactions, m.reply, m.photo, m.day]), data.reads, data.audience]);
        if (sig === signature) return;
        signature = sig;
        const stick = first || atBottom();
        const newest = messages.at(-1)?.id ?? 0;
        const incoming = !first && data.messages.some((m) => m.id > newest && !m.mine);
        const focusId = document.activeElement?.closest?.('[data-message]')?.dataset.message;
        messages = data.messages;

        const lastMine = messages.findLast((m) => m.mine)?.id;
        const nodes = messages.length ? [] : [el('p', 'py-16 text-center text-sm text-slate-600', 'No messages yet. Say hello 👋')];
        messages.forEach((m, i) => {
            const prev = messages[i - 1];
            if (!prev || prev.day !== m.day) nodes.push(el('p', 'my-4 text-center text-xs font-semibold text-slate-600', m.day));
            else if (m.ts - prev.ts > 900) nodes.push(el('p', 'my-3 text-center text-xs text-slate-600', m.clock));
            nodes.push(bubble(m, i, messages, m.id === lastMine ? seenText(m.id, data.reads, data.audience) : ''));
        });

        const top = log.scrollTop;
        log.replaceChildren(...nodes);
        drawPending();
        if (stick) {
            $$('img', log).forEach((img) => !img.complete && (img.dataset.stick = '1'));
            toBottom();
        } else {
            log.scrollTop = top;
            if (incoming) jump.hidden = false;
        }
        if (focusId) $(`#message-${focusId} [data-more]`)?.focus({ preventScroll: true });
        if (menu.target && !messages.some((m) => m.id === menu.target)) closeMenu(false);
        if (incoming) refreshList();
        first = false;
    };

    const renderPins = (pins) => {
        const wrap = $('[data-pins]', chat);
        wrap.hidden = !pins.length;
        if (!pins.length) return wrap.removeAttribute('open');
        $('[data-pins-label]', wrap).textContent = pins.length === 1 ? `${pins[0].author}: ${pins[0].text}` : `${pins.length} pinned messages`;
        $('[data-pins-list]', wrap).replaceChildren(...pins.map((p) => {
            const li = el('li', 'flex items-center gap-1');
            const go = el('button', 'min-h-11 min-w-0 flex-1 truncate rounded-lg px-2 text-left text-slate-800 hover:bg-slate-200', `${p.author}: ${p.text}`);
            go.type = 'button';
            go.dataset.jump = p.id;
            const un = el('button', 'min-h-11 shrink-0 rounded-lg px-3 text-xs font-semibold text-slate-700 hover:bg-slate-200', 'Unpin');
            un.type = 'button';
            un.dataset.unpin = p.id;
            un.setAttribute('aria-label', `Unpin the message from ${p.author}`);
            li.append(go, un);
            return li;
        }));
    };

    /* One request at a time; anyone who asks while it runs gets a fresh one straight after. */
    let again = false;
    const poll = (force = false) => {
        if (document.hidden && !force) return Promise.resolve();
        if (polling) { again = again || force; return polling; }
        polling = (async () => {
            do {
                again = false;
                try {
                    const data = await api(chat.dataset.poll);
                    render(data);
                    renderPins(data.pinned);
                    if (data.presence) $('[data-presence]').textContent = data.presence.label;
                } catch {
                    if (first) log.replaceChildren(el('p', 'py-10 text-center text-sm text-slate-600', 'Could not load the messages. Trying again…'));
                }
            } while (again);
            polling = null;
        })();
        return polling;
    };
    const act = async (request, fail = 'That did not work. Please try again.') => {
        try {
            const result = await request();
            await poll(true);
            return result ?? true;
        } catch (e) {
            toast(e.status === 403 || e.status === 404 ? 'You no longer have access to that.' : e.message_text || fail);
            return false;
        }
    };

    const goTo = (id) => {
        const row = $(`#message-${id}`);
        if (!row) return toast('That message is further back than this page shows.');
        row.scrollIntoView({ block: 'center', behavior: calm.matches ? 'auto' : 'smooth' });
        row.classList.add('bg-sky-50');
        setTimeout(() => row.classList.remove('bg-sky-50'), 1600);
    };

    /* ---------- Message menu ---------- */
    const menu = el('div', 'fixed z-[80] w-72 max-w-[calc(100vw-1rem)] rounded-2xl bg-white p-2 text-slate-900 shadow-2xl ring-1 ring-slate-300');
    menu.hidden = true;
    menu.target = null;
    menu.setAttribute('role', 'dialog');
    menu.setAttribute('aria-label', 'Message actions');
    document.body.append(menu);

    const closeMenu = (focus = true) => {
        if (menu.hidden) return;
        const btn = $(`#message-${menu.target} [data-more]`);
        btn?.setAttribute('aria-expanded', 'false');
        menu.hidden = true;
        menu.target = null;
        if (focus) btn?.focus({ preventScroll: true });
    };
    const openMenu = (id) => {
        const m = messages.find((x) => x.id === id);
        const btn = $(`#message-${id} [data-more]`);
        if (!m || !btn) return;
        closeMenu(false);
        menu.target = id;
        btn.setAttribute('aria-expanded', 'true');

        const emojis = el('div', 'flex justify-between');
        Object.entries(reactions).forEach(([key, emoji]) => {
            const mine = m.reactions.some((r) => r.key === key && r.mine);
            const b = el('button', `grid size-11 place-items-center rounded-full text-xl hover:bg-slate-100 ${mine ? 'bg-sky-100 ring-1 ring-sky-700' : ''}`, emoji);
            b.type = 'button';
            b.dataset.act = 'react';
            b.dataset.key = key;
            b.setAttribute('aria-label', `React: ${key}`);
            b.setAttribute('aria-pressed', String(mine));
            emojis.append(b);
        });
        const items = [['reply', 'Reply'], ['forward', 'Forward'], m.body && ['copy', 'Copy text'], ['pin', m.pinned ? 'Unpin message' : 'Pin message'],
            m.mine && m.body && ['edit', 'Edit'], m.mine && ['delete', 'Delete']].filter(Boolean);
        menu.replaceChildren(emojis, el('div', 'my-1 border-t border-slate-200'), ...items.map(([action, label]) => {
            const b = el('button', `flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm font-medium hover:bg-slate-100 ${action === 'delete' ? 'text-red-700' : ''}`, label);
            b.type = 'button';
            b.dataset.act = action;
            return b;
        }));

        menu.hidden = false;
        const r = btn.getBoundingClientRect();
        const w = menu.offsetWidth;
        const h = menu.offsetHeight;
        menu.style.left = `${Math.min(Math.max(8, r.left + r.width / 2 - w / 2), innerWidth - w - 8)}px`;
        menu.style.top = `${Math.min(Math.max(8, r.top - h - 6 >= 8 ? r.top - h - 6 : r.bottom + 6), innerHeight - h - 8)}px`;
        $('button', menu).focus({ preventScroll: true });
    };

    menu.addEventListener('keydown', (e) => {
        const all = $$('button', menu);
        const at = all.indexOf(document.activeElement);
        const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
        if (step) { e.preventDefault(); all[(at + step + all.length) % all.length].focus(); }
        if (e.key === 'Escape') { e.preventDefault(); closeMenu(); }
        if (e.key === 'Tab') { e.preventDefault(); closeMenu(); }
    });
    document.addEventListener('pointerdown', (e) => !menu.hidden && !menu.contains(e.target) && !e.target.closest('[data-more]') && closeMenu(false));
    log.addEventListener('scroll', () => { closeMenu(false); if (atBottom()) jump.hidden = true; }, { passive: true });
    addEventListener('resize', () => closeMenu(false));

    /* ---------- Reply / edit bar ---------- */
    const bar = $('[data-compose-bar]', form);
    const replyId = $('[data-reply-id]', form);
    const grow = () => { box.style.height = 'auto'; box.style.height = `${Math.min(box.scrollHeight, 160)}px`; };
    const setBar = (title, text) => {
        bar.hidden = !title;
        $('[data-compose-title]', bar).textContent = title ?? '';
        $('[data-compose-text]', bar).textContent = text ?? '';
        fileInput.disabled = !!editing;
    };
    const cancelCompose = () => {
        if (editing) box.value = editing.draft;
        editing = null;
        replyId.value = '';
        setBar();
        grow();
    };
    const plain = (m) => (m.body ?? '').replace(/@\[([^\]]+)\]\(user:\d+\)/g, '@$1');
    $('[data-compose-cancel]', bar).addEventListener('click', () => { cancelCompose(); box.focus(); });

    /* ---------- Forward ---------- */
    const forward = $('#forward');
    const forwardForm = $('[data-forward-form]', forward);
    let forwarding = null;
    forwardForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = new FormData(forwardForm);
        const json = { channels: data.getAll('channels').map(Number), users: data.getAll('users').map(Number) };
        const count = json.channels.length + json.users.length;
        if (!count || count > 10) return toast('Choose between 1 and 10 chats.');
        const btn = $('button:not([data-close])', forwardForm);
        btn.disabled = true;
        if (await act(() => api(url(forwarding, '/forward'), { method: 'POST', json }), 'The message could not be forwarded.')) {
            forward.close();
            toast(count === 1 ? 'Forwarded.' : `Forwarded to ${count} chats.`);
            refreshList();
        }
        btn.disabled = false;
    });

    const run = {
        react: (m, key) => act(() => api(url(m.id, '/react'), { method: 'POST', json: { reaction: key } })),
        pin: (m) => act(() => api(url(m.id, '/pin'), { method: 'POST' })),
        reply(m) {
            if (editing) cancelCompose();
            replyId.value = m.id;
            setBar(`Replying to ${m.mine ? 'yourself' : m.author}`, m.body ? plain(m) : `📎 ${m.attachment?.name ?? ''}`);
            box.focus();
        },
        edit(m) {
            if (editing) cancelCompose();
            editing = { id: m.id, draft: box.value };
            replyId.value = '';
            setBar('Editing your message', plain(m));
            box.value = decodeMentions(m.body ?? '', mentionList(box));
            grow();
            box.focus();
        },
        forward(m) {
            forwarding = m.id;
            forwardForm.reset();
            forward.showModal();
        },
        async copy(m) {
            try { await navigator.clipboard.writeText(plain(m)); toast('Copied.'); }
            catch { toast('This browser did not allow copying.'); }
        },
        async delete(m) {
            if (!confirm('Delete this message for everyone?')) return;
            if (await act(() => api(url(m.id), { method: 'DELETE' }))) {
                if (editing?.id === m.id || Number(replyId.value) === m.id) cancelCompose();
                refreshList();
            }
        },
    };

    menu.addEventListener('click', (e) => {
        const b = e.target.closest('button[data-act]');
        const m = b && messages.find((x) => x.id === menu.target);
        if (!m) return;
        closeMenu(!['reply', 'edit', 'forward'].includes(b.dataset.act));
        run[b.dataset.act](m, b.dataset.key);
    });
    chat.addEventListener('click', (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        const id = Number(b.closest('[data-message]')?.dataset.message);
        if ('more' in b.dataset) return menu.target === id ? closeMenu() : openMenu(id);
        if (b.dataset.react) return run.react({ id }, b.dataset.react);
        if (b.dataset.jump) return goTo(Number(b.dataset.jump));
        if (b.dataset.unpin) return run.pin({ id: Number(b.dataset.unpin) });
        if ('jumpLatest' in b.dataset) toBottom();
    });
    /* Right-click (or long-press, which sends the same event on Android) on a bubble opens the menu. */
    log.addEventListener('contextmenu', (e) => {
        const b = e.target.closest('[data-bubble]');
        if (!b || e.shiftKey || String(getSelection()).trim()) return;
        e.preventDefault();
        openMenu(Number(b.closest('[data-message]').dataset.message));
    });

    /* ---------- Attachments: picker, paste, drag and drop ---------- */
    const chip = $('[data-file-chip]', form);
    const preview = $('[data-file-preview]', chip);
    let previewUrl = null;
    const showFile = () => {
        const f = fileInput.files[0];
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = f && IMAGES.includes(f.type) ? URL.createObjectURL(f) : null;
        chip.hidden = !f;
        preview.hidden = !previewUrl;
        if (previewUrl) preview.src = previewUrl;
        else preview.removeAttribute('src');
        $('[data-file-name]', chip).textContent = f ? `${f.name} · ${f.size < 1048576 ? `${Math.max(1, Math.round(f.size / 1024))} KB` : `${(f.size / 1048576).toFixed(1)} MB`}` : '';
    };
    const tooBig = (f) => f.size > Number(chat.dataset.maxKb) * 1024;
    const attach = (files, pasted = false) => {
        if (editing) return toast('Finish editing first, then add the file.');
        const f = files[0];
        if (!f) return;
        if (tooBig(f)) return toast(`That file is too big. The limit is ${Math.round(Number(chat.dataset.maxKb) / 1024)} MB.`);
        const t = new DataTransfer();
        t.items.add(pasted ? new File([f], `pasted-image-${Date.now()}.${f.type.split('/')[1].replace('jpeg', 'jpg')}`, { type: f.type }) : f);
        fileInput.files = t.files;
        showFile();
        if (files.length > 1) toast('One file per message: the first one was added.');
        box.focus();
    };
    fileInput.addEventListener('change', () => {
        if (fileInput.files[0] && tooBig(fileInput.files[0])) {
            fileInput.value = '';
            toast(`That file is too big. The limit is ${Math.round(Number(chat.dataset.maxKb) / 1024)} MB.`);
        }
        showFile();
    });
    $('[data-file-clear]', form).addEventListener('click', () => { fileInput.value = ''; showFile(); box.focus(); });
    box.addEventListener('paste', (e) => {
        const data = e.clipboardData;
        // Copied cells and web pages often carry a picture too: text wins.
        if (!data || data.getData('text/plain')) return;
        const pictures = [...data.files].filter((f) => f.type.startsWith('image/'));
        if (!pictures.length) return;
        e.preventDefault();
        const ok = pictures.filter((f) => IMAGES.includes(f.type));
        ok.length ? attach(ok, true) : toast('Only PNG, JPG and WebP images can be pasted.');
    });
    const drop = $('[data-drop]', chat);
    const hasFiles = (e) => [...(e.dataTransfer?.types ?? [])].includes('Files');
    chat.addEventListener('dragover', (e) => { if (hasFiles(e)) { e.preventDefault(); drop.hidden = false; } });
    chat.addEventListener('dragleave', (e) => { if (!chat.contains(e.relatedTarget)) drop.hidden = true; });
    chat.addEventListener('drop', (e) => {
        if (!hasFiles(e)) return;
        e.preventDefault();
        drop.hidden = true;
        attach([...e.dataTransfer.files]);
    });

    /* ---------- Sending: the box clears at once, messages go out in order, a failed one comes back ---------- */
    const putBack = (job) => {
        box.value = [job.text, box.value].filter(Boolean).join('\n');
        if (job.file && !fileInput.files.length) {
            const back = new DataTransfer();
            back.items.add(job.file);
            fileInput.files = back.files;
            showFile();
        }
        if (job.reply && !replyId.value && !editing) {
            replyId.value = job.reply.id;
            setBar(job.reply.title, job.reply.text);
        }
        grow();
    };
    const deliver = async (job) => {
        try {
            await api(chat.dataset.send, { method: 'POST', form: job.body });
        } catch (e) {
            pending = pending.filter((x) => x !== job);
            drawPending();
            if (editing) editing.draft = [job.text, editing.draft].filter(Boolean).join('\n');
            else putBack(job);
            return toast(e.status === 403 || e.status === 404 ? 'You no longer have access to that.'
                : e.message_text || 'The message could not be sent. It is back in the box, so you can try again.');
        }
        pending = pending.filter((x) => x !== job);
        await poll(true);
        drawPending();
        refreshList();
    };
    const saveEdit = async (text) => {
        if (saving) return;
        saving = true;
        sendBtn.disabled = true;
        const { id } = editing;
        if (await act(() => api(url(id), { method: 'PUT', json: { body: text } }), 'Your change could not be saved.')) {
            if (editing?.id === id) cancelCompose();
            refreshList();
        }
        saving = false;
        sendBtn.disabled = false;
        box.focus();
    };

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = box.value.trim();
        if (editing) {
            if (text) saveEdit(encodeMentions(text, mentionList(box)));
            return;
        }
        const file = fileInput.files[0] ?? null;
        if (!text && !file) return;
        const job = {
            text, file, body: new FormData(form),
            reply: replyId.value ? { id: replyId.value, title: $('[data-compose-title]', bar).textContent, text: $('[data-compose-text]', bar).textContent } : null,
        };
        box.value = '';
        fileInput.value = '';
        showFile();
        cancelCompose();
        pending.push(job);
        drawPending();
        toBottom();
        box.focus();
        outbox = outbox.then(() => deliver(job));
    });
    // A message still on its way would be lost by closing the page.
    addEventListener('beforeunload', (e) => pending.length && e.preventDefault());
    box.addEventListener('input', grow);
    box.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !bar.hidden) { e.preventDefault(); return cancelCompose(); }
        // Enter sends with a keyboard and mouse; on a phone Enter adds a line and the button sends.
        if (e.key !== 'Enter' || e.shiftKey || e.isComposing || e.defaultPrevented || coarse.matches) return;
        if ($('[data-mention-menu]:not(.hidden)')) return;
        e.preventDefault();
        form.requestSubmit();
    });

    poll();
    setInterval(poll, 5000);
    document.addEventListener('visibilitychange', () => !document.hidden && poll());
}
