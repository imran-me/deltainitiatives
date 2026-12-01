<x-admin::layout title="Approval queue">
    <x-admin::page-header title="Approval queue" description="Approve a post to publish it on the public Feed, or send it back with a note." />

    <div class="space-y-4">
        @forelse($pending as $post)
            <x-admin::panel :title="'From '.($post->submitter?->name ?? 'a former user')" :description="$post->submitted_at?->diffForHumans()">
                <p class="text-sm leading-relaxed whitespace-pre-line text-navy-900">{{ $post->body }}</p>
                @foreach($post->media as $media)
                    @if($media->type === 'video')
                        <video class="mt-3 max-h-96 max-w-full rounded-lg bg-black" src="{{ $media->url() }}" controls preload="metadata" playsinline></video>
                    @else
                        <img class="mt-3 max-h-96 max-w-full rounded-lg" src="{{ $media->url() }}" alt="Photo in this post" loading="lazy">
                    @endif
                @endforeach
                @if($post->link_url)<p class="mt-2 text-xs text-navy-500">Link: {{ $post->link_title ?: $post->link_url }}</p>@endif
                <div class="mt-5 grid gap-4 border-t border-navy-100 pt-4 md:grid-cols-2">
                    <form method="POST" action="{{ route('admin.posts.approve', $post) }}">@csrf
                        <x-button variant="dark" size="sm" icon-left="check">Approve and publish</x-button>
                    </form>
                    <form method="POST" action="{{ route('admin.posts.reject', $post) }}" class="flex gap-2">@csrf
                        <input name="review_note" required maxlength="1000" placeholder="Why it needs changes" class="field-control mt-0 flex-1 py-2 text-sm" aria-label="Reviewer note">
                        <x-button variant="outline" size="sm">Reject</x-button>
                    </form>
                </div>
            </x-admin::panel>
        @empty
            <x-admin::panel><p class="py-6 text-center text-sm text-navy-500">Nothing is waiting for approval.</p></x-admin::panel>
        @endforelse
    </div>

    @if($recent->isNotEmpty())
        <x-admin::panel title="Recently reviewed" class="mt-8" :padding="false">
            <ul class="divide-y divide-navy-100" role="list">
                @foreach($recent as $post)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span class="truncate">{{ \Illuminate\Support\Str::limit($post->body, 90) }}</span>
                        <span class="shrink-0 text-xs text-navy-500">{{ $post->status }} by {{ $post->approver?->name }} · {{ $post->approved_at?->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </x-admin::panel>
    @endif
</x-admin::layout>
