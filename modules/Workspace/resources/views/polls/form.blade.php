<x-admin::layout title="New resolution or poll">
    <x-admin::page-header title="New resolution or poll" description="Pick who may vote, a deadline and a quorum. The result is locked at the deadline and posted to the Co-founders channel." :back="route('admin.polls.index')" back-label="Resolutions & polls" />

    <form method="POST" action="{{ route('admin.polls.store') }}" class="max-w-3xl">
        @csrf
        <x-admin::panel>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="title" label="Title" required class="sm:col-span-2" />
                <x-form.textarea name="description" label="Details" rows="4" class="sm:col-span-2" />
                <label class="block text-sm font-medium text-navy-800">Type
                    <select name="type" class="field-control py-2 text-sm"><option value="resolution">Resolution (Yes / No / Abstain)</option><option value="poll">Poll (your own options)</option></select></label>
                <label class="block text-sm font-medium text-navy-800">Deadline (Bangladesh time)<input type="datetime-local" name="deadline_at" required class="field-control py-2 text-sm"></label>
                <x-form.textarea name="options" label="Poll options (one per line, 2 to 8)" rows="4" class="sm:col-span-2" hint="Ignored for resolutions." />
                <label class="block text-sm font-medium text-navy-800">Quorum (minimum number of votes)<input type="number" name="quorum" min="0" value="0" class="field-control py-2 text-sm"></label>
                <label class="block text-sm font-medium text-navy-800">Who can vote
                    <select name="audience" class="field-control py-2 text-sm"><option value="role">Everyone with a role</option><option value="users">Chosen people</option></select></label>
                <label class="block text-sm font-medium text-navy-800">Role
                    <select name="audience_role" class="field-control py-2 text-sm">@foreach($roles as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
                <fieldset class="sm:col-span-2"><legend class="text-sm font-medium text-navy-800">Chosen people (when “Chosen people” is selected)</legend>
                    <div class="mt-2 flex flex-wrap gap-2">@foreach($people as $p)<label class="flex items-center gap-1.5 rounded-full px-3 py-1 text-sm ring-1 ring-navy-200 has-[:checked]:bg-river-50 has-[:checked]:ring-river-500"><input type="checkbox" name="voters[]" value="{{ $p->id }}" class="accent-river-600"> {{ $p->name }}</label>@endforeach</div>
                </fieldset>
            </div>
            <div class="mt-6"><x-button variant="dark" size="sm">Create and notify voters</x-button></div>
        </x-admin::panel>
    </form>
</x-admin::layout>
