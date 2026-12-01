/*
 * The public feed: posting (photos, video in pieces), threaded comments, video play in view,
 * photo viewer and "new posts". Reactions, infinite scroll and the Posts / Photos switch are in site-r3.js.
 * Text from people only ever arrives as server-escaped HTML or goes in through textContent / value.
 */
const root = document.querySelector('[data-feed]');

if (root) start();

function start() {
    const $ = (s, el = root) => el.querySelector(s);
    const $$ = (s, el = root) => [...el.querySelectorAll(s)];
    const words = JSON.parse(root.dataset.words);
    const bn = root.dataset.lang === 'bn';
    const list = $('#feed-list');
    const digits = (n) => (bn ? String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : String(n));
    const PIECE = 900 * 1024;
    const MAX_VIDEO = 60 * 1024 * 1024;

    /* ---------- Requests and messages ---------- */
    const toastBox = $('[data-feed-toast]');
    let toastTimer;
    const toast = (text) => {
        toastBox.textContent = text;
        toastBox.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toastBox.hidden = true; }, 5000);
    };
    async function api(url, { method = 'POST', form, json } = {}) {
        const headers = {
            Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        };
        if (json) headers['Content-Type'] = 'application/json';
        const res = await fetch(url, { method, credentials: 'same-origin', headers, body: form ?? (json ? JSON.stringify(json) : undefined) });
        const data = await res.json().catch(() => ({}));
        if (res.ok) return data;
        const error = new Error('request');
        error.status = res.status;
        error.text = res.status === 422 ? Object.values(data.errors ?? {})[0]?.[0] ?? words.failed
            : [401, 403, 419].includes(res.status) ? words.signin
                : res.status === 429 ? words.slow : words.failed;
        throw error;
    }
    const why = (e) => e.text ?? words.failed;
    const fromHtml = (html) => {
        const tpl = document.createElement('template');
        tpl.innerHTML = html.trim();
        return tpl.content.firstElementChild;
    };
    const button = (text, cls = 'feed-text-btn') => Object.assign(document.createElement('button'), { type: 'button', className: cls, textContent: text });
    const grow = (box) => {
        box.style.height = 'auto';
        box.style.height = `${Math.min(box.scrollHeight + 2, 320)}px`;
    };

    /* ---------- Each post, also when more load ---------- */
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData;
    const watcher = new IntersectionObserver((entries) => entries.forEach(({ target: video, intersectionRatio }) => {
        if (intersectionRatio < 0.5) {
            if (!video.paused) {
                video.dataset.byPage = '1';
                video.pause();
            }
        } else if (!calm && video.paused && !video.ended && !video.dataset.stopped) {
            video.muted = video.dataset.sound !== '1';
            video.play().catch(() => {});
        }
    }), { threshold: [0, 0.5] });

    const setUp = (post) => {
        if (post.dataset.ready) return;
        post.dataset.ready = '1';

        $$('video[data-auto]', post).forEach((video) => {
            // If the person pauses a video, it stays paused.
            video.addEventListener('pause', () => {
                if (!video.dataset.byPage && !video.ended) video.dataset.stopped = '1';
                delete video.dataset.byPage;
            });
            video.addEventListener('play', () => {
                delete video.dataset.stopped;
                $$('video').forEach((other) => {
                    if (other !== video && !other.paused) {
                        other.dataset.byPage = '1';
                        other.pause();
                    }
                });
            });
            video.addEventListener('volumechange', () => { video.dataset.sound = video.muted ? '' : '1'; });
            watcher.observe(video);
        });

        const text = $('[data-clamp]', post);
        if (text && text.scrollHeight > text.clientHeight + 4) {
            const more = button(`…${words.more}`, 'feed-text-btn feed-see-more');
            more.addEventListener('click', () => {
                text.classList.add('is-open');
                text.tabIndex = -1;
                text.focus({ preventScroll: true });
                more.remove();
            });
            text.after(more);
        } else {
            text?.classList.add('is-open');
        }

        // Spam checks on posts that loaded later.
        $$('.cf-turnstile', post).forEach((box) => {
            if (!box.childElementCount && window.turnstile?.render && document.readyState === 'complete') {
                try { window.turnstile.render(box, { sitekey: box.dataset.sitekey, theme: 'light', size: 'flexible' }); } catch { /* already drawn */ }
            }
        });
    };
    $$('.post', list).forEach(setUp);
    new MutationObserver((changes) => changes.forEach((c) => c.addedNodes.forEach((n) => n.matches?.('.post') && setUp(n))))
        .observe(list, { childList: true });

    /* ---------- Comments ---------- */
    const setCount = (post, n) => {
        $$('[data-comment-count]', post).forEach((el) => { el.textContent = digits(n); });
        $$('[data-comment-word]', post).forEach((el) => { el.textContent = Number(n) === 1 ? el.dataset.one : el.dataset.many; });
    };
    const openComments = (post) => {
        $('[data-comments]', post).open = true;
        const box = $('[data-comment-form] textarea', post) ?? $('.c-form input[name="name"]', post);
        box?.focus();
    };

    async function loadThreads(post, url, replace) {
        const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) throw new Error('comments');
        const page = fromHtml(await res.text());
        const thread = $('[data-thread]', post);
        const items = [...page.children];
        if (replace) thread.replaceChildren(...items);
        else thread.append(...items.filter((li) => !$(`[data-comment="${li.dataset.comment}"]`, thread)));
        let more = $('[data-more-comments]', post);
        if (page.dataset.next) {
            if (!more) return;
            more.hidden = false;
            more.dataset.next = page.dataset.next;
        } else if (more) {
            more.hidden = true;
        }
        return items[0];
    }
    const sortUrl = (post) => {
        const url = new URL($('[data-sort-box]', post).dataset.url, location.href);
        url.searchParams.set('sort', $('[data-sort]', post).value);
        return url.toString();
    };

    const replyForm = (item) => {
        const thread = item.closest('.feed-comment:not(.is-reply)');
        const post = item.closest('.post');
        $$('[data-reply-form]').forEach((f) => f.remove());
        const form = $('[data-comment-form]', post).cloneNode(true);
        const box = $('textarea', form);
        const label = $('label', form);
        box.id = `reply-${item.dataset.comment}`;
        label.htmlFor = box.id;
        label.textContent = words.replyHint;
        box.placeholder = words.replyHint;
        const name = $('[data-reply]', item).dataset.name;
        box.value = name ? `@${name} ` : '';
        $('[data-error]', form).hidden = true;
        $('button', form).textContent = words.reply;
        $('button', form).disabled = !box.value.trim();
        form.dataset.replyForm = item.dataset.comment;
        $('[data-replies]', thread).after(form);
        box.focus();
        box.setSelectionRange(box.value.length, box.value.length);
    };

    async function sendComment(form) {
        const box = $('textarea', form);
        const send = $('button', form);
        const error = $('[data-error]', form);
        const body = box.value.trim();
        if (!body || form.dataset.busy) return;
        form.dataset.busy = '1';
        send.disabled = true;
        error.hidden = true;
        try {
            const data = await api(form.action, { json: { body, parent_id: form.dataset.replyForm ?? null } });
            const post = form.closest('.post');
            const item = fromHtml(data.html);
            if (data.parent) $(`[data-comment="${data.parent}"] [data-replies]`, post)?.append(item);
            else $('[data-thread]', post).prepend(item);
            setCount(post, data.count);
            $('[data-sort-box]', post).hidden = $$('[data-thread] > li', post).length < 2;
            if (form.dataset.replyForm) form.remove();
            else {
                box.value = '';
                grow(box);
            }
            item.classList.add('is-new');
            $('[data-like]', item)?.focus({ preventScroll: true });
            item.scrollIntoView({ block: 'nearest' });
        } catch (e) {
            error.textContent = why(e);
            error.hidden = false;
            send.disabled = false; // what they wrote stays in the box
        }
        delete form.dataset.busy;
    }

    const editForm = (item, url) => {
        const body = $('[data-body]', item);
        if (item.querySelector(':scope > .feed-comment-main > .feed-bubble [data-edit-form]')) return;
        const form = Object.assign(document.createElement('form'), { className: 'feed-edit' });
        form.dataset.editForm = '';
        const box = Object.assign(document.createElement('textarea'), { value: body.textContent, maxLength: 1000, rows: 2 });
        box.setAttribute('aria-label', words.save);
        const save = Object.assign(button(words.save), { type: 'submit' });
        const cancel = button(words.cancel);
        const error = Object.assign(document.createElement('p'), { className: 'feed-error', hidden: true });
        error.setAttribute('role', 'alert');
        form.append(box, error, save, cancel);
        body.hidden = true;
        body.after(form);
        grow(box);
        box.focus();
        const close = () => {
            form.remove();
            body.hidden = false;
            $('[data-edit]', item)?.focus();
        };
        cancel.addEventListener('click', close);
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (!box.value.trim()) return;
            save.disabled = true;
            try {
                const { html } = await api(url, { method: 'PUT', json: { body: box.value.trim() } });
                body.innerHTML = $('[data-body]', fromHtml(html)).innerHTML; // server-escaped
                close();
            } catch (err) {
                error.textContent = why(err);
                error.hidden = false;
                save.disabled = false;
            }
        });
    };

    root.addEventListener('click', async (e) => {
        const hit = (s) => e.target.closest(s);
        const post = e.target.closest('.post');
        const item = e.target.closest('.feed-comment');

        if (hit('[data-open-comments]')) return openComments(post);
        if (hit('[data-reply]')) return replyForm(item);
        if (hit('[data-edit]')) return editForm(item, hit('[data-edit]').dataset.edit);

        const like = hit('[data-like]');
        if (like) {
            if (like.disabled) return;
            like.disabled = true;
            try {
                const data = await api(like.dataset.like);
                like.setAttribute('aria-pressed', String(data.liked));
                $('[data-likes]', like).textContent = data.count ? digits(data.count) : '';
            } catch (err) { toast(why(err)); }
            like.disabled = false;
            like.focus({ preventScroll: true });
            return;
        }

        const remove = hit('[data-remove]');
        if (remove) {
            if (!confirm(words.removeComment)) return;
            try {
                const data = await api(remove.dataset.remove, { method: 'DELETE' });
                if (data.html) item.replaceWith(fromHtml(data.html));
                else item.remove();
                setCount(post, data.count);
                $('[data-comments] summary', post).focus({ preventScroll: true });
            } catch (err) { toast(why(err)); }
            return;
        }

        const more = hit('[data-more-comments]');
        if (more) {
            more.disabled = true;
            try {
                // The first page replaces the few comments shown at the start.
                const first = await loadThreads(post, more.dataset.next || sortUrl(post), !more.dataset.next);
                if (more.hidden && first) $('button', first)?.focus({ preventScroll: true });
            } catch { toast(words.failed); }
            more.disabled = false;
            return;
        }

        const action = hit('[data-post-action]');
        if (action) {
            if (!confirm(words[action.dataset.ask])) return;
            action.disabled = true;
            try {
                await api(action.dataset.postAction, { method: action.dataset.method });
                const next = post.nextElementSibling ?? post.previousElementSibling;
                post.remove();
                next?.querySelector('button, a')?.focus({ preventScroll: true });
            } catch (err) {
                action.disabled = false;
                toast(why(err));
            }
            return;
        }

        const photo = hit('[data-photo]');
        if (photo && !e.metaKey && !e.ctrlKey && !e.shiftKey) {
            e.preventDefault();
            const img = new Image();
            img.src = photo.href;
            img.alt = $('img', photo).alt;
            $('[data-viewer-photo]').replaceChildren(img);
            $('[data-feed-viewer]').showModal();
            return;
        }

        if (hit('[data-open-profile]')) return $('[data-profile-dialog]').showModal();
        if (hit('dialog [data-close]') || e.target.matches('dialog')) return e.target.closest('dialog').close();
        if (hit('[data-feed-new]')) location.assign(location.pathname);
    });

    // One open menu at a time; a click elsewhere or Escape closes it.
    document.addEventListener('click', (e) => $$('[data-menu][open]').forEach((m) => !m.contains(e.target) && m.removeAttribute('open')));
    root.addEventListener('keydown', (e) => {
        const menu = e.key === 'Escape' && e.target.closest('[data-menu][open]');
        if (menu) {
            menu.removeAttribute('open');
            $('summary', menu).focus();
        }
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && e.target.matches('textarea')) {
            e.preventDefault();
            e.target.form?.requestSubmit();
        }
        if (e.key === 'Escape' && e.target.closest('[data-reply-form]')) {
            const form = e.target.closest('[data-reply-form]');
            const back = $(`[data-comment="${form.dataset.replyForm}"] [data-reply]`);
            form.remove();
            back?.focus();
        }
    });
    root.addEventListener('input', (e) => {
        if (e.target.matches('textarea')) grow(e.target);
        const form = e.target.closest('[data-comment-form]');
        if (form) $('button', form).disabled = !$('textarea', form).value.trim();
    });
    root.addEventListener('submit', (e) => {
        const form = e.target.closest('[data-comment-form]');
        if (!form) return;
        e.preventDefault();
        sendComment(form);
    });
    root.addEventListener('change', async (e) => {
        if (!e.target.matches('[data-sort]')) return;
        const post = e.target.closest('.post');
        try { await loadThreads(post, sortUrl(post), true); } catch { toast(words.failed); }
    });

    /* ---------- Public profile ---------- */
    const profile = $('[data-profile]');
    profile?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const send = $('button.btn', profile);
        const error = $('[data-error]', profile);
        send.disabled = true;
        error.hidden = true;
        try {
            const body = new FormData(profile);
            const file = body.get('photo');
            body.delete('photo');
            if (file?.size) body.append('photo', await smaller(file), 'photo.jpg');
            await api(profile.action, { form: body });
            location.reload();
        } catch (err) {
            error.textContent = why(err);
            error.hidden = false;
            send.disabled = false;
        }
    });

    /** Makes a photo smaller before it is sent. The server redraws it again, which also removes hidden data. */
    async function smaller(file) {
        try {
            const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
            const scale = Math.min(1, 2048 / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(bitmap.width * scale);
            canvas.height = Math.round(bitmap.height * scale);
            const paint = canvas.getContext('2d');
            paint.fillStyle = '#fff';
            paint.fillRect(0, 0, canvas.width, canvas.height);
            paint.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            bitmap.close();
            return await new Promise((ok) => { canvas.toBlob((blob) => ok(blob ?? file), 'image/jpeg', 0.86); });
        } catch {
            return file;
        }
    }

    /* ---------- Writing a post ---------- */
    const composer = $('[data-composer]');
    if (composer) {
        const box = $('textarea', composer);
        const send = $('[data-send]', composer);
        const previews = $('[data-previews]', composer);
        const videoBox = $('[data-video-box]', composer);
        const bar = $('progress', videoBox);
        const state = $('[data-video-state]', videoBox);
        let photos = []; // { file, url }
        let video = null; // { file, token, done, stop }
        let posting = false;

        const ready = () => {
            send.disabled = posting || (video ? !video.done : !(box.value.trim() || photos.length));
        };
        const drawPhotos = () => {
            previews.hidden = !photos.length;
            previews.replaceChildren(...photos.map((photo, i) => {
                const cell = document.createElement('span');
                const img = new Image();
                img.src = photo.url;
                img.alt = photo.file.name;
                const x = button('✕', 'feed-x');
                x.setAttribute('aria-label', `${words.remove}: ${photo.file.name}`);
                x.addEventListener('click', () => {
                    URL.revokeObjectURL(photo.url);
                    photos.splice(i, 1);
                    drawPhotos();
                    box.focus();
                });
                cell.append(img, x);
                return cell;
            }));
            ready();
        };
        const addPhotos = (files) => {
            const good = files.filter((f) => ['image/jpeg', 'image/png', 'image/webp'].includes(f.type));
            if (video) return toast(words.either);
            if (good.length < files.length || photos.length + good.length > 4) toast(words.photos);
            photos.push(...good.slice(0, 4 - photos.length).map((file) => ({ file, url: URL.createObjectURL(file) })));
            drawPhotos();
        };
        const dropVideo = (tellServer = true) => {
            if (!video) return;
            video.stop = true;
            if (tellServer) api(composer.dataset.uploads, { method: 'DELETE', json: { token: video.token } }).catch(() => {});
            video = null;
            videoBox.hidden = true;
            ready();
        };
        async function upload(job) {
            let at = 0;
            let tries = 0;
            while (at < job.file.size && !job.stop) {
                const form = new FormData();
                form.append('token', job.token);
                form.append('offset', at);
                form.append('piece', job.file.slice(at, at + PIECE), 'piece.bin');
                try {
                    at = (await api(composer.dataset.uploads, { form })).received;
                    tries = 0;
                } catch (e) {
                    if (e.status === 422 || [401, 403, 419].includes(e.status) || ++tries > 5) throw e;
                    await new Promise((ok) => { setTimeout(ok, e.status === 429 ? 15000 : 1500 * tries); });
                    continue;
                }
                if (!job.stop) {
                    bar.value = Math.round((at / job.file.size) * 100);
                    state.textContent = `${words.uploading} ${digits(bar.value)}%`;
                }
            }
        }
        const addVideo = async (file) => {
            if (photos.length) return toast(words.either);
            if (!['video/mp4', 'video/webm'].includes(file.type) || file.size > MAX_VIDEO || !file.size) return toast(words.video);
            dropVideo();
            const job = { file, token: crypto.randomUUID(), done: false, stop: false };
            video = job;
            $('[data-video-name]', videoBox).textContent = file.name;
            state.textContent = words.uploading;
            bar.value = 0;
            videoBox.hidden = false;
            ready();
            try {
                await upload(job);
                if (job.stop) return;
                job.done = true;
                state.textContent = words.ready;
                ready();
            } catch (e) {
                if (job.stop) return;
                toast(why(e));
                dropVideo();
            }
        };

        $('[data-photos]', composer).addEventListener('change', (e) => { addPhotos([...e.target.files]); e.target.value = ''; });
        $('[data-video]', composer).addEventListener('change', (e) => { if (e.target.files[0]) addVideo(e.target.files[0]); e.target.value = ''; });
        $('[data-video-remove]', composer).addEventListener('click', () => { dropVideo(); box.focus(); });
        box.addEventListener('input', ready);
        box.addEventListener('paste', (e) => {
            const files = [...(e.clipboardData?.files ?? [])].filter((f) => f.type.startsWith('image/'));
            if (files.length) {
                e.preventDefault();
                addPhotos(files);
            }
        });
        composer.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (send.disabled) return;
            posting = true;
            ready();
            try {
                const form = new FormData();
                form.append('body', box.value.trim());
                if (composer.elements.as) form.append('as', composer.elements.as.value);
                for (const photo of photos) form.append('images[]', await smaller(photo.file), 'photo.jpg');
                if (video) {
                    form.append('video', video.token);
                    form.append('video_size', video.file.size);
                }
                const data = await api(composer.action, { form });
                box.value = '';
                grow(box);
                photos.forEach((photo) => URL.revokeObjectURL(photo.url));
                photos = [];
                drawPhotos();
                dropVideo(false);
                if (data.html) {
                    const post = fromHtml(data.html);
                    $(':scope > :not(.post)', list)?.remove(); // "No updates yet."
                    list.prepend(post);
                    root.dataset.latest = $('time', post).dateTime;
                    document.dispatchEvent(new Event('feed:added'));
                    $('[data-view-btn="list"]').click();
                }
                toast(data.status === 'published' ? words.posted : words.pending);
            } catch (err) {
                toast(why(err)); // the text, photos and video stay, to try again
            }
            posting = false;
            ready();
        });
        // Leaving now would lose what they wrote.
        addEventListener('beforeunload', (e) => { if (box.value.trim() || photos.length || video) e.preventDefault(); });
        ready();
    }

    /* ---------- "New posts" ---------- */
    const fresh = $('[data-feed-new]');
    setInterval(async () => {
        if (document.hidden || !fresh.hidden) return;
        try {
            const res = await fetch(root.dataset.latestUrl, { headers: { Accept: 'application/json' } });
            const { latest } = await res.json();
            if (latest && (!root.dataset.latest || Date.parse(latest) > Date.parse(root.dataset.latest))) fresh.hidden = false;
        } catch { /* offline: try again next time */ }
    }, 60000);
}
