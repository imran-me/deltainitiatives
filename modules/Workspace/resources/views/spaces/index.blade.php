<x-admin::layout title="Group spaces">
    <x-admin::page-header title="Group spaces" description="One space per team, e.g. Board of Founders: its own group chat, shared task board and member list. Add someone once and they get the chat and the board." />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="grid content-start gap-4 sm:grid-cols-2">
            @forelse($spaces as $space)
                @php
                    $tasks = $space->board?->columns->flatMap->tasks ?? collect();
                    $doneCols = $space->board?->columns->where('is_done', true)->pluck('id') ?? collect();
                    $open = $tasks->reject(fn ($t) => $doneCols->contains($t->column_id))->count();
                @endphp
                <a href="{{ route('admin.spaces.show', $space) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md" style="border-top: 4px solid {{ $space->hex() }}">
                    <div class="flex items-center gap-3">
                        <span class="grid size-11 place-items-center rounded-xl text-lg font-bold text-white" style="background: {{ $space->hex() }}">{{ mb_strtoupper(mb_substr($space->name, 0, 1)) }}</span>
                        <div class="min-w-0"><p class="truncate font-semibold text-slate-900 group-hover:underline">{{ $space->name }}</p><p class="text-xs text-slate-500">{{ $space->members->count() }} members · {{ $open }} open tasks</p></div>
                    </div>
                    @if($space->description)<p class="mt-3 line-clamp-2 text-sm text-slate-600">{{ $space->description }}</p>@endif
                    <div class="mt-4 flex -space-x-2">
                        @foreach($space->members->take(7) as $m)<span class="grid size-7 place-items-center rounded-full bg-slate-700 text-[10px] font-semibold text-white ring-2 ring-white" title="{{ $m->name }}">{{ initials($m->name) }}</span>@endforeach
                    </div>
                </a>
            @empty
                <div class="sm:col-span-2"><x-admin::empty icon="users-round" title="No spaces yet" text="Create one for each team, e.g. Board of Founders, so they share one chat and one task board." /></div>
            @endforelse
        </div>

        @if($canCreate)
            <x-admin::panel title="New space">
                <form method="POST" action="{{ route('admin.spaces.store') }}" class="space-y-4">
                    @csrf
                    <x-form.input name="name" label="Name" required placeholder="e.g. Board of Founders" :optional-label="false" />
                    <x-form.input name="description" label="What is it for?" placeholder="Strategy, partners, funding" />
                    <fieldset>
                        <legend class="text-sm font-medium text-navy-800">Colour</legend>
                        <div class="mt-2 flex gap-2">
                            @foreach(\Modules\Workspace\Models\Space::COLORS as $key => $hex)
                                <label class="cursor-pointer"><input type="radio" name="color" value="{{ $key }}" class="peer sr-only" @checked($loop->first)><span class="block size-7 rounded-full ring-2 ring-transparent ring-offset-2 peer-checked:ring-slate-800" style="background: {{ $hex }}" title="{{ ucfirst($key) }}"></span></label>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend class="text-sm font-medium text-navy-800">Members</legend>
                        <div class="mt-2 max-h-56 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2">
                            @foreach($people->reject(fn ($p) => $p->is(auth()->user())) as $p)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50"><input type="checkbox" name="members[]" value="{{ $p->id }}" class="size-4 accent-indigo-600"> {{ $p->name }} <span class="ml-auto text-xs text-slate-400">{{ $p->roleLabel() }}</span></label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-xs text-slate-500">You are added as the space lead.</p>
                    </fieldset>
                    <x-button variant="dark" size="sm" icon-left="plus" class="w-full">Create space</x-button>
                </form>
            </x-admin::panel>
        @endif
    </div>
</x-admin::layout>
