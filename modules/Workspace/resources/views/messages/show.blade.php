<x-admin::layout :title="$channel ? $channel->titleFor(auth()->user()) : 'Messages'">
    @php($me = auth()->user())
    <x-admin::page-header title="Messages" description="Internal channels and direct messages for the Delta team." />

    <div class="grid gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
        {{-- Sidebar: channels, direct messages, new channel --}}
        <aside class="space-y-5" aria-label="Conversations">
            <x-admin::panel title="Channels" :padding="false">
                <ul role="list" class="divide-y divide-navy-100">
                    @foreach($groups as $g)
                        <li><a href="{{ route('admin.messages.show', $g) }}" @class(['flex items-center justify-between gap-2 px-4 py-2.5 text-sm hover:bg-navy-50', 'bg-river-50 font-medium' => $channel?->is($g)])><span class="truncate"># {{ $g->name }}</span>@if(! empty($unread[$g->id]))<span class="rounded-full bg-river-500 px-2 text-[0.68rem] font-semibold text-navy-950">{{ $unread[$g->id] }}</span>@endif</a></li>
                    @endforeach
                </ul>
            </x-admin::panel>
            <x-admin::panel title="Direct messages" :padding="false">
                <ul role="list" class="divide-y divide-navy-100">
                    @foreach($directs as $d)
                        <li><a href="{{ route('admin.messages.show', $d) }}" @class(['flex items-center justify-between gap-2 px-4 py-2.5 text-sm hover:bg-navy-50', 'bg-river-50 font-medium' => $channel?->is($d)])><span class="truncate">{{ $d->titleFor($me) }}</span>@if(! empty($unread[$d->id]))<span class="rounded-full bg-river-500 px-2 text-[0.68rem] font-semibold text-navy-950">{{ $unread[$d->id] }}</span>@endif</a></li>
                    @endforeach
                </ul>
                @isset($people)
                    <form method="POST" action="#" class="border-t border-navy-100 p-3" data-dm-form data-dm-url="{{ route('admin.messages.dm', ['user' => 0]) }}">
                        <label class="text-xs text-navy-500" for="dm-user">Start a conversation</label>
                        <select id="dm-user" class="field-control mt-1 py-2 text-sm" data-dm-select>
                            <option value="">Choose a person…</option>
                            @foreach($people->reject(fn ($p) => $p->is($me)) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                        </select>
                    </form>
                @endisset
            </x-admin::panel>
            <x-admin::panel title="New channel">
                <form method="POST" action="{{ route('admin.messages.channels.store') }}" class="space-y-3">
                    @csrf
                    <input name="name" required maxlength="60" placeholder="Channel name" class="field-control mt-0 py-2 text-sm" aria-label="Channel name">
                    @isset($people)
                        <select name="members[]" multiple size="5" class="field-control mt-0 text-sm" aria-label="Members">
                            @foreach($people->reject(fn ($p) => $p->is($me)) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                        </select>
                        <p class="text-xs text-navy-500">Hold Ctrl or Cmd to pick several people.</p>
                    @endisset
                    <x-button variant="dark" size="xs">Create channel</x-button>
                </form>
            </x-admin::panel>
        </aside>

        {{-- Conversation --}}
        <section>
            @if($channel)
                <x-admin::panel :title="$channel->isDirect() ? $channel->titleFor($me) : '# '.$channel->name" :description="$channel->description ?: ($channel->isDirect() ? 'Direct message' : null)" :padding="false">
                    <div id="chat" class="flex h-[60vh] flex-col" data-poll="{{ route('admin.messages.poll', $channel) }}" data-send="{{ route('admin.messages.store', $channel) }}"
                         data-edit="{{ route('admin.messages.update', ['message' => 0]) }}" data-delete="{{ route('admin.messages.destroy', ['message' => 0]) }}">
                        <div id="chat-log" class="flex-1 space-y-3 overflow-y-auto px-5 py-4" aria-live="polite">
                            @foreach($messages as $m)
                                @php($p = $m->toPayload($me, $mentionable))
                                <div class="flex gap-3" data-message="{{ $m->id }}">
                                    <x-avatar :name="$p['author']" size="size-8" class="rounded-lg text-[0.65rem]" />
                                    <div class="min-w-0">
                                        <p class="text-xs text-navy-500"><span class="font-semibold text-navy-900">{{ $p['author'] }}</span> · {{ $p['time'] }}@if($p['edited']) · edited @endif</p>
                                        @if($m->body)<p class="text-sm whitespace-pre-line text-navy-900">{!! $p['html'] !!}</p>@endif
                                        @if($p['attachment'])<a class="text-sm text-river-700 underline" href="{{ $p['attachment']['url'] }}">{{ $p['attachment']['name'] }}</a>@endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <form id="chat-form" method="POST" action="{{ route('admin.messages.store', $channel) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2 border-t border-navy-100 p-3">
                            @csrf
                            <textarea name="body" data-mentions="{{ json_encode($mentionOptions) }}" rows="2" maxlength="4000" placeholder="Write a message… use @@Name to mention someone" class="field-control mt-0 min-w-0 flex-1 py-2 text-sm" aria-label="Message"></textarea>
                            <input type="file" name="file" class="max-w-[12rem] text-xs" aria-label="Attach a file">
                            <x-button variant="dark" size="sm" icon-left="send">Send</x-button>
                        </form>
                    </div>
                </x-admin::panel>

                @if(! $channel->isDirect())
                    <x-admin::panel title="Members" class="mt-6">
                        @if($channel->audience !== 'members')
                            <p class="text-sm text-navy-600">{{ $channel->audience === 'all' ? 'Everyone with messaging access can read and write here.' : 'Open to everyone with the '.(config('users.roles.'.$channel->audience_role.'.label') ?? 'selected').' role.' }}</p>
                        @else
                            <ul class="flex flex-wrap gap-2 text-sm" role="list">@foreach($channel->members as $member)<li class="rounded-full bg-navy-50 px-3 py-1 ring-1 ring-navy-100">{{ $member->name }}</li>@endforeach</ul>
                            @isset($people)
                                <form method="POST" action="{{ route('admin.messages.members.store', $channel) }}" class="mt-4 flex gap-2">
                                    @csrf
                                    <select name="members[]" required class="field-control mt-0 py-2 text-sm" aria-label="Add a person">
                                        @foreach($people->reject(fn ($p) => $channel->members->contains($p)) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                                    </select>
                                    <x-button variant="outline" size="sm">Add</x-button>
                                </form>
                            @endisset
                        @endif
                    </x-admin::panel>
                @endif
            @else
                <x-admin::panel><p class="py-8 text-center text-sm text-navy-500">Pick a conversation, or start one.</p></x-admin::panel>
            @endif
        </section>
    </div>
</x-admin::layout>
