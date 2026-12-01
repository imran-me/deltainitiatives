{{-- The whole chat: used by Messages AND by every group space, so the two can't get out of step with resources/js/chat.js.
     Needs $channel, $me, $mentionOptions and $group (bool). Include messages._forward on the same page. --}}
@php
    $iconBtn = 'grid size-11 shrink-0 place-items-center rounded-full text-sky-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-sky-700';
@endphp
<div id="chat" class="relative flex min-h-0 flex-1 flex-col" data-me="{{ $me->id }}" data-group="{{ $group ? 1 : 0 }}"
     data-poll="{{ route('admin.messages.poll', $channel) }}" data-send="{{ route('admin.messages.store', $channel) }}"
     data-message="{{ url('/admin/messages/m') }}" data-max-kb="{{ config('workspace.attachment_max_kb') }}"
     data-reactions="{{ json_encode(\Modules\Workspace\Models\Message::REACTIONS) }}">

    {{-- Pinned messages: newest first; opens to show them all --}}
    <details data-pins hidden class="group/pins border-b border-slate-200 bg-slate-50 text-sm">
        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-4 text-slate-800 [&::-webkit-details-marker]:hidden">
            <svg class="size-4 shrink-0 text-sky-700" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 3v2l-1 1v5l3 3v2h-5v5l-1 1-1-1v-5H6v-2l3-3V6L8 5V3z"/></svg>
            <span class="min-w-0 flex-1 truncate" data-pins-label></span>
            <svg class="size-4 shrink-0 text-slate-500 transition group-open/pins:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <ul role="list" data-pins-list class="max-h-48 overflow-y-auto px-2 pb-2"></ul>
    </details>

    <div id="chat-log" class="flex-1 overflow-y-auto overscroll-contain px-3 py-4 sm:px-6" role="log" aria-label="Messages" tabindex="0">
        <p class="py-10 text-center text-sm text-slate-600">Loading…</p>
    </div>
    <button type="button" data-jump-latest hidden class="absolute right-4 bottom-20 z-10 min-h-10 rounded-full bg-white px-4 text-sm font-semibold text-sky-800 shadow-lg ring-1 ring-slate-300">New messages ↓</button>

    <form id="chat-form" method="POST" action="{{ route('admin.messages.store', $channel) }}" enctype="multipart/form-data" class="border-t border-slate-200 px-2 py-2 sm:px-3">
        @csrf
        <input type="hidden" name="reply_to_id" value="" data-reply-id>
        <div data-compose-bar hidden class="mb-2 flex items-center gap-2 rounded-xl border-l-4 border-sky-700 bg-slate-100 py-1 pl-3 text-xs text-slate-700">
            <span class="min-w-0 flex-1"><span class="block font-semibold text-slate-900" data-compose-title></span><span class="block truncate" data-compose-text></span></span>
            <button type="button" data-compose-cancel class="{{ $iconBtn }} text-slate-700" aria-label="Cancel">✕</button>
        </div>
        <div data-file-chip hidden class="mb-2 flex items-center gap-3 rounded-xl bg-slate-100 p-2 text-xs text-slate-800">
            <img data-file-preview hidden alt="" class="size-16 shrink-0 rounded-lg object-cover">
            <span data-file-name class="min-w-0 flex-1 truncate"></span>
            <button type="button" data-file-clear class="{{ $iconBtn }} text-slate-700" aria-label="Remove the file">✕</button>
        </div>
        <div class="flex items-end gap-1">
            <label class="{{ $iconBtn }} cursor-pointer focus-within:outline-2 focus-within:outline-sky-700" title="Attach a photo or file">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m21 11-8.5 8.5a5 5 0 0 1-7-7L14 4a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 7"/></svg>
                <input type="file" name="file" class="sr-only" data-file-input aria-label="Attach a photo or file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip">
            </label>
            <textarea name="body" data-mentions="{{ json_encode($mentionOptions) }}" rows="1" maxlength="4000" placeholder="Message" aria-label="Message"
                      class="max-h-40 min-h-11 min-w-0 flex-1 resize-none rounded-3xl bg-slate-100 px-4 py-2.5 text-base text-slate-900 outline-none placeholder:text-slate-600 focus:ring-2 focus:ring-sky-700 md:text-[0.95rem]"></textarea>
            <button data-send-button class="{{ $iconBtn }} disabled:opacity-50" aria-label="Send">
                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3.4 20.4 21 12 3.4 3.6 3.4 10l12.6 2-12.6 2z"/></svg>
            </button>
        </div>
    </form>
    <div data-drop hidden class="pointer-events-none absolute inset-2 z-20 grid place-items-center rounded-2xl border-2 border-dashed border-sky-700 bg-sky-50/95 text-sm font-semibold text-sky-900">Drop the file to attach it</div>
</div>
