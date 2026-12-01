<x-admin::layout title="New resolution or poll">
    <x-admin::page-header title="New resolution or poll" description="Pick who may vote, a deadline and a quorum. The result is locked at the deadline and posted to the Co-founders channel." :back="route('admin.polls.index')" back-label="Resolutions & polls" />

    <form method="POST" action="{{ route('admin.polls.store') }}" class="max-w-3xl">
        @csrf
        <x-admin::panel>
            <div class="group/vote grid gap-5 sm:grid-cols-2">
                <x-form.input name="title" label="Title" required class="sm:col-span-2" />
                <x-form.textarea name="description" label="Details" rows="4" class="sm:col-span-2" />
                <label class="block text-sm font-medium text-navy-800">Type
                    <select name="type" class="field-control py-2 text-sm"><option value="resolution">Resolution (Yes / No / Abstain)</option><option value="poll" @selected(old('type') === 'poll')>Poll (your own options)</option></select></label>
                <label class="block text-sm font-medium text-navy-800">Deadline (Bangladesh time)<input type="datetime-local" name="deadline_at" required value="{{ old('deadline_at') }}" class="field-control py-2 text-sm">
                    @error('deadline_at')<span class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
                <x-form.textarea name="options" label="Poll options (one per line, 2 to 8)" :optional-label="false" rows="4" class="hidden sm:col-span-2 group-has-[option[value=poll]:checked]/vote:block" />
                <label class="block text-sm font-medium text-navy-800">Quorum (minimum number of votes)<input type="number" name="quorum" min="0" value="{{ old('quorum', 0) }}" class="field-control py-2 text-sm"></label>
                <label class="block text-sm font-medium text-navy-800">Who can vote
                    <select name="audience" class="field-control py-2 text-sm"><option value="role">Everyone with a role</option><option value="users" @selected(old('audience') === 'users')>Chosen people</option></select></label>
                <label class="block text-sm font-medium text-navy-800 group-has-[option[value=users]:checked]/vote:hidden">Role
                    <select name="audience_role" class="field-control py-2 text-sm">@foreach($roles as $k => $l)<option value="{{ $k }}" @selected(old('audience_role') === $k)>{{ $l }} ({{ $counts[$k] ?? 0 }})</option>@endforeach</select>
                    <span class="mt-1 block text-sm font-normal text-navy-600">Only people with this role can vote; the number shows how many there are now. To include other people, use “Chosen people”.</span>
                    @error('audience_role')<span class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
                <fieldset class="hidden sm:col-span-2 group-has-[option[value=users]:checked]/vote:block"><legend class="text-sm font-medium text-navy-800">Choose people</legend>
                    @error('voters')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    <div class="mt-2 flex flex-wrap gap-2">@foreach($people as $p)<label class="flex items-center gap-1.5 rounded-full px-3 py-1 text-sm ring-1 ring-navy-200 has-[:checked]:bg-river-50 has-[:checked]:ring-river-500"><input type="checkbox" name="voters[]" value="{{ $p->id }}" @checked(in_array((string) $p->id, array_map('strval', (array) old('voters', [])), true)) class="accent-river-600"> {{ $p->name }}</label>@endforeach</div>
                </fieldset>
            </div>
            <div class="mt-6"><x-button variant="dark" size="sm">Create and notify voters</x-button></div>
        </x-admin::panel>
    </form>
</x-admin::layout>
