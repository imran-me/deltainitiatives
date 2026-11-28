@php($editing = $post->exists)
<x-admin::layout :title="$editing ? 'Edit post' : 'New post'">
    <x-admin::page-header :title="$editing ? 'Edit post' : 'New post'" description="Save a draft, or submit it so an approver can review it before it goes on the public Feed." :back="route('admin.posts.index')" back-label="My posts" />

    @if($editing && $post->status === 'rejected' && $post->review_note)
        <div class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200">Reviewer note: {{ $post->review_note }}</div>
    @endif

    <form method="POST" action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="max-w-3xl">
        @csrf
        @if($editing) @method('PUT') @endif
        <x-admin::panel>
            <div class="grid gap-6">
                <x-form.textarea name="body" label="Post text" rows="6" maxlength="2000" :value="$post->body" required />
                <x-form.input name="link_url" type="url" label="Link (optional)" :value="$post->link_url" />
                <x-form.input name="link_title" label="Link title" :value="$post->link_title" />
            </div>
            <div class="mt-6 flex flex-wrap gap-2">
                <button name="action" value="draft" class="inline-flex rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-navy-200 hover:bg-navy-50">Save draft</button>
                <button name="action" value="submit" class="inline-flex rounded-full bg-navy-900 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-800">Submit for approval</button>
                @can('posts.approve')
                    <button name="action" value="publish" class="inline-flex rounded-full bg-river-600 px-4 py-2 text-sm font-semibold text-white hover:bg-river-700">Publish now</button>
                @endcan
            </div>
        </x-admin::panel>
    </form>

    @if($editing)
        <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" class="mt-4" data-confirm="Delete this post?">@csrf @method('DELETE')
            <button class="text-sm text-red-700 hover:underline">Delete post</button>
        </form>
    @endif
</x-admin::layout>
