@extends('layouts.organizer')
@section('title', 'Edit event')
@section('content')
<div class="mx-auto max-w-[640px]">
    <a href="{{ route('organizer.events.show',$event) }}" class="mb-7 inline-flex items-center gap-2 rounded text-sm font-medium text-slate-500 hover:text-indigo-600"><x-icon name="back" class="size-4" />Back to event</a>
    <p class="eyebrow">Manage your event</p><h1 class="mt-3 text-3xl font-bold tracking-tight">Edit event</h1>
    <p class="mt-3 text-sm leading-6 text-slate-500">Your public and private registration links stay the same.</p>
    <section class="panel mt-7 overflow-hidden">
        <div class="border-b border-slate-100 px-6 py-5 sm:px-8"><h2 class="font-semibold">Event details</h2><p class="mt-1 text-xs text-slate-500">All fields are required.</p></div>
        <form method="post" action="{{ route('organizer.events.update',$event) }}" class="p-6 sm:p-8" x-data="{submitting:false, capacity: @js((string) old('capacity', $event->capacity)), confirmed: @js($event->confirmed_registrations_count), waitlist: @js($event->waitlisted_registrations_count), original: @js($event->capacity)}" @input="if ($event.target.name === 'capacity') capacity = $event.target.value" @submit="if(submitting) { $event.preventDefault(); } else { submitting=true; }" @pageshow.window="submitting=false">
            @csrf @method('PUT')
            <x-validation-errors />
            <p class="mb-6 text-sm text-slate-600">Current capacity: {{ $event->capacity }} · Confirmed: {{ $event->confirmed_registrations_count }} · Waitlist: {{ $event->waitlisted_registrations_count }}</p>
            @include('events._fields')
            <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600" aria-live="polite" x-text="!/^\d+$/.test(String(capacity)) || Number(capacity) < 1 || Number(capacity) > 10000 ? 'Enter a valid capacity to preview the impact.' : Number(capacity) < confirmed ? 'Capacity cannot be lower than the confirmed count.' : Number(capacity) > original ? 'Up to ' + Math.min(waitlist, Math.max(0, Number(capacity) - confirmed)) + ' waitlisted attendees will be promoted, in order.' : 'No automatic promotions are expected.'"></p>
            <p class="mt-2 text-xs text-slate-500">Preview uses current counts. Availability is checked again when you save.</p>
            <div class="mt-8 flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-6 sm:flex-row"><x-button :href="route('organizer.events.show',$event)" variant="secondary">Cancel</x-button><x-button type="submit" x-bind:disabled="submitting"><span x-show="!submitting">Save changes</span><span x-show="submitting" x-cloak>Saving…</span></x-button></div>
        </form>
    </section>
</div>
@endsection
