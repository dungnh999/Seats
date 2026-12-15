@extends('layouts.attendee')
@section('title', 'Manage registration')
@section('content')
@php
$status=$registration->status->value;
$event=$registration->event;
$date=$event->starts_at->setTimezone(config('app.display_timezone'));
$canCancel=$status!=='cancelled' && now()->lt($event->starts_at);
$heading=match($status){'confirmed'=>"You're confirmed!",'waitlisted'=>"You're on the waitlist!",default=>'Registration cancelled.'};
$description=match($status){'confirmed'=>'Your seat is reserved. We look forward to seeing you there.','waitlisted'=>'You’re in line. If a seat opens up, your registration will be confirmed automatically.',default=>'Your registration has been cancelled. You no longer hold a seat or a place in the waitlist.'};
@endphp
<div class="mx-auto max-w-[680px]">
    <a href="{{ route('events.show',$event) }}" class="mb-7 inline-flex items-center gap-2 rounded text-sm font-medium text-slate-500 hover:text-indigo-600"><x-icon name="back" class="size-4" />Back to event</a>
    <section class="panel overflow-hidden" x-data="seatsModal(false)">
        <div class="border-b border-slate-100 px-6 py-9 text-center sm:px-10 sm:py-10">
            <span class="mx-auto mb-5 flex size-16 items-center justify-center rounded-full {{ $status==='confirmed'?'bg-green-50 text-green-600':($status==='waitlisted'?'bg-amber-50 text-amber-600':'bg-slate-100 text-slate-500') }}"><x-icon :name="$status==='confirmed'?'check':($status==='waitlisted'?'clock':'close')" class="size-8" /></span>
            <x-status-badge :status="$status" />
            <h1 class="mt-4 text-2xl font-bold tracking-tight sm:text-3xl">{{ $heading }}</h1>
            <p class="mx-auto mt-3 max-w-md text-sm leading-6 text-slate-500">{{ $description }}</p>
            <p class="sr-only">Status: {{ $status }}</p>
            @if($position !== null)<div class="mx-auto mt-6 max-w-xs rounded-lg border border-amber-100 bg-amber-50 px-5 py-4"><p class="text-xs font-medium text-amber-800">Your current waitlist position</p><p class="mt-1 text-4xl font-bold text-amber-700">#{{ $position }}</p><p class="sr-only">Waitlist position: {{ $position }}</p><p class="mt-2 text-xs text-amber-700">Reload this page to check for updates.</p></div>@endif
        </div>
        <div class="space-y-6 p-6 sm:p-8">
            <x-validation-errors />
            <div><p class="eyebrow">Your event</p><h2 class="mt-2 break-words text-xl font-semibold tracking-tight">{{ $event->title }}</h2><p class="mt-3 flex flex-wrap items-center gap-2 text-sm text-slate-500"><x-icon name="calendar" class="size-4" />{{ $date->format('D, M j, Y · H:i') }} UTC+7</p></div>
            <dl class="flex flex-wrap justify-between gap-3 rounded-lg bg-slate-50 p-4"><dt class="text-sm text-slate-500">Registered attendee</dt><dd class="min-w-0 max-w-full wrap-anywhere text-sm font-semibold">{{ $registration->name }}</dd></dl>
            <div class="border-t border-slate-100 pt-6"><h2 class="mb-3 flex items-center gap-2 text-sm font-semibold"><x-icon name="lock" class="size-4 text-slate-400" />Save this event's private link</h2><p class="mb-4 text-xs leading-5 text-slate-500">Save this link with the event name. Use it to check your current status or cancel this registration. Each event has its own private management link, even when you register with the same email. Anyone with a link can manage that registration. Lost links cannot be recovered.</p><x-copy-link :url="route('registrations.show',['token'=>$token])" :private="true" /></div>
            <div class="flex flex-col items-center justify-between gap-4 border-t border-slate-100 pt-6 sm:flex-row">
                <x-button :href="route('events.show',$event)" variant="secondary" class="w-full sm:w-auto">Back to event<x-icon name="arrow" class="size-4" /></x-button>
                @if($canCancel)<button type="button" data-modal-trigger @click="open()" class="rounded px-2 py-2 text-sm font-medium text-red-600 hover:text-red-800">Cancel registration</button>@endif
            </div>
            @if(!$canCancel && $status!=='cancelled')<p class="text-center text-xs leading-5 text-slate-500">This event has started. Cancellation is now closed.</p>@endif
        </div>
        @if($canCancel)
        <x-modal title="Cancel your registration?" id="cancel-title">
            <div class="mb-5 flex size-12 items-center justify-center rounded-lg bg-red-50 text-red-600"><x-icon name="info" class="size-6" /></div>
            <p class="text-sm leading-6 text-slate-600">{{ $status==='confirmed'?'You’ll release your reserved seat. If someone is waiting, the first person in line will be confirmed automatically.':'You’ll leave the waitlist and lose your current position. If you register again, you’ll join the end of the line.' }}</p>
            <p class="mt-3 text-sm font-medium text-slate-700">Are you sure you'd like to cancel?</p>
            <form method="post" action="{{ route('registrations.cancel',['token'=>$token]) }}" @submit="submit($event)" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">@csrf
                <x-button variant="secondary" @click="close()" x-bind:disabled="submitting">Keep my spot</x-button>
                <x-button type="submit" variant="danger" x-bind:disabled="submitting"><span x-show="!submitting">Yes, cancel registration</span><span x-show="submitting" x-cloak>Cancelling…</span></x-button>
            </form>
        </x-modal>
        @endif
    </section>
    <p class="mt-6 flex items-center justify-center gap-2 text-xs text-slate-400"><x-icon name="lock" class="size-4" />Your email is private. Only your name appears on the event page.</p>
</div>
@endsection
