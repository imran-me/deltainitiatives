{{-- "Forward to" for the message menu. Needs $conversations, $people and $me. Every choice is checked again on the server. --}}
@php
    $iconBtn = 'grid size-11 shrink-0 place-items-center rounded-full text-sky-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-sky-700';
    $primary = 'min-h-11 rounded-full bg-sky-700 px-5 text-sm font-semibold text-white hover:bg-sky-800';
    $dialog = 'm-auto max-h-[calc(100dvh-2rem)] w-[min(28rem,92vw)] overflow-y-auto rounded-2xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/50';
@endphp
<dialog id="forward" class="{{ $dialog }}" aria-labelledby="forward-title">
    <form data-forward-form>
        <div class="flex items-center justify-between border-b border-slate-200 py-2 pr-2 pl-5">
            <h2 id="forward-title" class="font-semibold text-slate-900">Forward to</h2>
            <button type="button" data-close class="{{ $iconBtn }} text-slate-700" aria-label="Close">✕</button>
        </div>
        <div class="max-h-[50dvh] overflow-y-auto p-3">
            @php
            $directIds = $conversations->filter->isDirect()->map(fn ($c) => $c->otherUser($me)?->id)->filter()->all();
        @endphp
            @foreach($conversations as $c)
                <label class="flex min-h-12 items-center gap-3 rounded-lg px-2 text-sm hover:bg-slate-50"><input type="checkbox" name="channels" value="{{ $c->id }}" class="size-5 accent-sky-700"> <span class="truncate">{{ $c->titleFor($me) }}</span></label>
            @endforeach
            @foreach($people->reject(fn ($p) => in_array($p->id, $directIds, true)) as $p)
                <label class="flex min-h-12 items-center gap-3 rounded-lg px-2 text-sm hover:bg-slate-50"><input type="checkbox" name="users" value="{{ $p->id }}" class="size-5 accent-sky-700"> <span class="truncate">{{ $p->name }}</span></label>
            @endforeach
        </div>
        <div class="border-t border-slate-200 p-4"><button class="{{ $primary }} w-full disabled:opacity-50">Forward</button></div>
    </form>
</dialog>
