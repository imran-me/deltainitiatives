<x-admin::layout title="Directory">
    @php($me = auth()->user())
    <x-admin::page-header title="Team directory" description="Everyone with an account. Visible only to signed-in people." />

    <form method="GET" action="{{ route('admin.directory.index') }}" class="mb-6 flex max-w-md gap-2" role="search">
        <input name="q" value="{{ request('q') }}" class="field-control mt-0 flex-1 py-2 text-sm" placeholder="Search by name or title" aria-label="Search people">
        <x-button variant="outline" size="sm">Search</x-button>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($people as $p)
            @php($online = $p->last_seen_at && $p->last_seen_at->gt(now()->subMinutes(5)))
            <article class="flex gap-4 rounded-2xl bg-white p-4 ring-1 ring-navy-100">
                @if($p->photo_path)
                    <img src="{{ route('admin.directory.photo', $p) }}" alt="" class="size-16 shrink-0 rounded-2xl object-cover" width="64" height="64" loading="lazy">
                @else
                    <x-avatar :name="$p->name" size="size-16" class="rounded-2xl text-lg" />
                @endif
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold text-navy-900">{{ $p->name }}</p>
                    <p class="truncate text-sm text-navy-500">{{ $p->title ?: $p->roleLabel() }}</p>
                    @if($p->phone)<p class="text-sm text-navy-600"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $p->phone) }}">{{ $p->phone }}</a></p>@endif
                    <p class="mt-1 flex items-center gap-1.5 text-xs text-navy-400"><span @class(['inline-block size-2 rounded-full', 'bg-emerald-500' => $online, 'bg-navy-200' => ! $online])></span>{{ $online ? 'Online now' : ($p->last_seen_at ? 'Last seen '.$p->last_seen_at->diffForHumans() : 'Not seen yet') }}</p>
                    @if(! $p->is($me) && $me->can('messages.use') && $p->hasPermission('messages.use'))
                        <form method="POST" action="{{ route('admin.messages.dm', $p) }}" class="mt-2">@csrf <x-button variant="outline" size="xs" icon-left="send">Message</x-button></form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    <x-admin::panel title="My directory card" description="Your photo, title and phone number. The phone is optional and only other signed-in people can see it." class="mt-8 max-w-2xl">
        <form method="POST" action="{{ route('admin.directory.update') }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2">
            @csrf @method('PUT')
            <x-form.input name="title" label="Title" :value="$me->title" />
            <x-form.input name="phone" label="Phone (optional)" :value="$me->phone" />
            <label class="block text-sm font-medium text-navy-800 sm:col-span-2">Photo <input type="file" name="photo" accept="image/*" class="mt-1 block text-xs"></label>
            @if($me->photo_path)<label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="remove_photo" value="1"> Remove my photo</label>@endif
            <div class="sm:col-span-2"><x-button variant="dark" size="sm">Save card</x-button></div>
        </form>
    </x-admin::panel>
</x-admin::layout>
