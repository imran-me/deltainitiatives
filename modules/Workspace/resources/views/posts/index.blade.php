<x-admin::layout title="My posts">
    <x-admin::page-header title="My posts" description="Posts you write go to the approval queue first. Only approved posts appear on the public Feed.">
        <x-button variant="dark" size="sm" icon-left="plus" :href="route('admin.posts.create')">New post</x-button>
        @can('posts.approve')
            <x-button variant="outline" size="sm" icon-left="badge-check" :href="route('admin.posts.queue')">Approval queue</x-button>
        @endcan
    </x-admin::page-header>

    <x-admin::panel :padding="false">
        @if($posts->isEmpty())
            <p class="px-6 py-10 text-center text-sm text-navy-500">You have not written any posts yet.</p>
        @else
            <ul class="divide-y divide-navy-100" role="list">
                @foreach($posts as $post)
                    @php
                        $off = $post->status === 'approved' && ! $post->is_published;
                        $tone = $off ? 'slate' : (['draft' => 'slate', 'pending' => 'amber', 'approved' => 'green', 'rejected' => 'red'][$post->status] ?? 'slate');
                    @endphp
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-sm text-navy-900">{{ \Illuminate\Support\Str::limit($post->body, 200) }}</p>
                            @if($post->status === 'rejected' && $post->review_note)
                                <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-800">Reviewer note: {{ $post->review_note }}</p>
                            @endif
                            <p class="mt-1 text-xs text-navy-400">{{ $post->updated_at?->diffForHumans() }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-admin::badge :tone="$tone">{{ $off ? 'Taken off the feed' : (\Modules\Publishing\Models\FeedPost::STATUSES[$post->status] ?? $post->status) }}</x-admin::badge>
                            @if(in_array($post->status, ['draft', 'rejected']))
                                <x-button variant="outline" size="xs" :href="route('admin.posts.edit', $post)">Edit</x-button>
                                <form method="POST" action="{{ route('admin.posts.submit', $post) }}">@csrf <x-button variant="dark" size="xs">Submit</x-button></form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            @if($posts->hasPages())<div class="border-t border-navy-100 px-4 py-3">{{ $posts->links('core::pagination') }}</div>@endif
        @endif
    </x-admin::panel>
</x-admin::layout>
