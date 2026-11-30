<x-admin::layout :title="$poll->title">
    <x-admin::page-header :title="$poll->title" :description="ucfirst($poll->type).' · '.($poll->isOpen() ? 'closes '.dhaka_time($poll->deadline_at) : 'closed '.dhaka_time($poll->closed_at)).' · quorum '.$poll->quorum" :back="route('admin.polls.index')" back-label="Resolutions & polls">
        @can('polls.manage')
            @if(! $poll->isClosed())<form method="POST" action="{{ route('admin.polls.close', $poll) }}" data-confirm="Close now and lock the result?">@csrf <x-button variant="outline" size="sm">Close now</x-button></form>@endif
        @endcan
    </x-admin::page-header>

    @if($poll->description)<x-admin::panel class="mb-6"><p class="text-sm whitespace-pre-line text-navy-800">{{ $poll->description }}</p></x-admin::panel>@endif

    @if($poll->isClosed())
        <x-admin::panel title="Result (locked)">
            <p class="text-lg font-semibold text-navy-900">{{ $poll->result['outcome'] }}</p>
            <p class="mt-1 text-sm text-navy-500">{{ $poll->result['total'] }} of {{ $poll->result['eligible'] }} voted · quorum {{ $poll->result['quorum'] }} {{ $poll->result['quorum_met'] ? 'met' : 'not met' }}</p>
            <ul class="mt-4 space-y-2" role="list">
                @foreach($poll->result['counts'] as $option => $count)
                    <li class="text-sm"><div class="flex justify-between"><span>{{ $option }}</span><span class="tabular-nums">{{ $count }}</span></div>
                        <div class="mt-1 h-2 rounded-full bg-navy-50"><div class="h-2 rounded-full bg-river-500" style="width: {{ $poll->result['total'] ? round($count / $poll->result['total'] * 100) : 0 }}%"></div></div></li>
                @endforeach
            </ul>
        </x-admin::panel>
    @elseif($eligible)
        <x-admin::panel title="Your vote" :description="$myVote ? 'You voted: '.$myVote.'. You can change it until the deadline.' : 'Choose one option.'">
            <form method="POST" action="{{ route('admin.polls.vote', $poll) }}" class="flex flex-wrap gap-2">@csrf
                @foreach($poll->options as $option)
                    <button name="choice" value="{{ $option }}" @class(['rounded-full px-5 py-2 text-sm font-semibold ring-1', 'bg-navy-900 text-white ring-navy-900' => $myVote === $option, 'ring-navy-200 hover:bg-navy-50' => $myVote !== $option])>{{ $option }}</button>
                @endforeach
            </form>
        </x-admin::panel>
    @else
        <x-admin::panel><p class="text-sm text-navy-600">Voting is open. Results appear once it closes.</p></x-admin::panel>
    @endif

    @can('polls.manage')
        <x-admin::panel title="Who voted what" description="Visible to co-founders and admins only." class="mt-6" :padding="false">
            <ul class="divide-y divide-navy-100 text-sm" role="list">
                @foreach($votes as $v)<li class="flex justify-between px-5 py-2.5"><span>{{ $v->user?->name }}</span><span class="font-medium">{{ $v->choice }}</span></li>@endforeach
                @foreach($pending as $u)<li class="flex justify-between px-5 py-2.5 text-navy-400"><span>{{ $u->name }}</span><span>not voted yet</span></li>@endforeach
            </ul>
        </x-admin::panel>
    @endcan
</x-admin::layout>
