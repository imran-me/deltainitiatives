@php($editing = $meeting->exists)
@php($fmt = fn ($d) => $d ? $d->copy()->setTimezone('Asia/Dhaka')->format('Y-m-d\TH:i') : '')
<x-admin::layout :title="$editing ? 'Edit meeting' : 'Schedule a meeting'">
    <x-admin::page-header :title="$editing ? 'Edit meeting' : 'Schedule a meeting'" :back="route('admin.meetings.index')" back-label="Meetings" />

    <form method="POST" action="{{ $editing ? route('admin.meetings.update', $meeting) : route('admin.meetings.store') }}" class="max-w-3xl">
        @csrf @if($editing) @method('PUT') @endif
        <x-admin::panel>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="title" label="Title" :value="$meeting->title" required class="sm:col-span-2" />
                <label class="block text-sm font-medium text-navy-800">Starts (Bangladesh time)<input type="datetime-local" name="starts_at" required value="{{ old('starts_at', $fmt($meeting->starts_at)) }}" class="field-control py-2 text-sm"></label>
                <label class="block text-sm font-medium text-navy-800">Ends (optional)<input type="datetime-local" name="ends_at" value="{{ old('ends_at', $fmt($meeting->ends_at)) }}" class="field-control py-2 text-sm"></label>
                <x-form.input name="location" label="Venue" :value="$meeting->location" />
                <x-form.input name="online_url" type="url" label="Online meeting link" :value="$meeting->online_url" />
                <x-form.textarea name="description" label="Description" rows="3" :value="$meeting->description" class="sm:col-span-2" />
                <x-form.textarea name="agenda" label="Agenda (one item per line)" rows="5" :value="old('agenda', $meeting->exists ? $meeting->agenda->pluck('title')->implode(PHP_EOL) : '')" class="sm:col-span-2" />
                <fieldset class="sm:col-span-2">
                    <legend class="text-sm font-medium text-navy-800">Invitees</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @php($chosen = old('invitees', $meeting->exists ? $meeting->invitees->pluck('id')->all() : [auth()->id()]))
                        @foreach($people as $p)
                            <label class="flex items-center gap-1.5 rounded-full px-3 py-1 text-sm ring-1 ring-navy-200 has-[:checked]:bg-river-50 has-[:checked]:ring-river-500"><input type="checkbox" name="invitees[]" value="{{ $p->id }}" @checked(in_array($p->id, $chosen)) class="accent-river-600"> {{ $p->name }}</label>
                        @endforeach
                    </div>
                </fieldset>
            </div>
            <div class="mt-6"><x-button variant="dark" size="sm">{{ $editing ? 'Save changes' : 'Schedule and invite' }}</x-button></div>
        </x-admin::panel>
    </form>
</x-admin::layout>
