@extends($organizer ? 'layouts.organizer' : 'layouts.attendee')
@section('title', $event->title)
@section('content')
@php
$remaining=$event->capacity-$event->confirmed_registrations_count;
$closed=now()->gte($event->starts_at);
$status=$closed?'closed':($remaining>0?'available':'full');
$date=$event->starts_at->setTimezone(config('app.display_timezone'));
@endphp
@if($organizer && session('success'))<div role="status" class="mb-5 rounded-lg bg-green-50 p-4 text-sm text-green-700">{{ session('success') }}</div>@endif
@if($organizer)<x-validation-errors />@endif
@if($organizer)<a href="{{ route('events.index') }}" class="mb-7 inline-flex items-center gap-2 rounded text-sm font-medium text-slate-500 hover:text-indigo-600"><x-icon name="back" class="size-4" />Back to events</a>@endif
<div class="mb-8"><x-status-badge :status="$status" /><h1 class="mt-4 max-w-3xl break-words text-3xl font-bold leading-tight tracking-tight sm:text-4xl">{{ $event->title }}</h1><p class="mt-4 flex flex-wrap items-center gap-2 text-sm text-slate-500"><x-icon name="calendar" class="size-4" />{{ $date->format('l, F j, Y') }}<span class="text-slate-300">·</span>{{ $date->format('H:i') }} UTC+7</p></div>
<div class="grid items-start gap-7 lg:grid-cols-[minmax(0,1fr)_340px]">
    <div class="min-w-0 space-y-6">
        <section class="panel p-6" aria-label="Event capacity">
            <div class="grid grid-cols-2 gap-5 sm:grid-cols-4">
                @foreach(['Capacity'=>$event->capacity,'Confirmed'=>$event->confirmed_registrations_count,'Seats left'=>$remaining,'Waitlist'=>$event->waitlisted_registrations_count] as $label=>$value)
                <div><p class="text-xs font-medium text-slate-500">{{ $label }}</p><p class="mt-1 text-2xl font-semibold tracking-tight {{ $label==='Seats left'?'text-indigo-600':'text-slate-900' }}">{{ $value }}</p></div>
                @endforeach
            </div>
            {{-- Retain the existing readable summary used by backend privacy/lifecycle assertions. --}}
            <p class="sr-only">Capacity: {{ $event->capacity }}; Confirmed: {{ $event->confirmed_registrations_count }}; Remaining: {{ $remaining }}; Waitlist: {{ $event->waitlisted_registrations_count }}</p>
            <div class="mt-6"><x-capacity-progress :capacity="$event->capacity" :confirmed="$event->confirmed_registrations_count" /></div><p class="mt-2 text-xs text-slate-500">{{ $event->confirmed_registrations_count }} of {{ $event->capacity }} seats reserved</p>
        </section>
        <section class="panel overflow-hidden"><div class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6"><h2 class="flex items-center gap-2.5 font-semibold"><x-icon name="users" class="text-slate-400" />Confirmed attendees</h2><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $confirmed->count() }}</span></div>
        @if($confirmed->isEmpty())<x-empty-state title="The first seat is waiting" description="Be the first to join. Your name will appear here once you're confirmed." />
        @else<ul>@foreach($confirmed as $r)<li class="person"><span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-xs font-semibold text-indigo-600" aria-hidden="true">{{ mb_strtoupper(mb_substr($r->name,0,1)) }}</span><span class="min-w-0 flex-1 break-words text-sm font-medium">{{ $r->name }}</span><span class="flex items-center gap-1 text-xs text-green-700"><x-icon name="check" class="size-4" /><span class="hidden sm:inline">Confirmed</span></span></li>@endforeach</ul>@endif
        </section>
        <section class="panel overflow-hidden"><div class="flex items-center justify-between border-b border-slate-100 px-5 py-5 sm:px-6"><h2 class="flex items-center gap-2.5 font-semibold"><x-icon name="clock" class="text-slate-400" />Waitlist</h2><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $waitlist->count() }}</span></div>
        @if($waitlist->isEmpty())<x-empty-state title="No one in line yet" description="When the event fills up, new registrations will join the waitlist in order." />
        @else<ol>@foreach($waitlist as $r)<li class="person"><span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-xs font-bold text-amber-700">#{{ $loop->iteration }}</span><span class="min-w-0 flex-1 break-words text-sm font-medium">{{ $r->name }}</span><span class="text-xs text-slate-400">Waiting</span></li>@endforeach</ol><p class="border-t border-slate-100 px-6 py-4 text-xs leading-5 text-slate-500">If a seat opens up, the first person in line is confirmed automatically.</p>@endif
        </section>
    </div>
    <aside class="space-y-5 lg:sticky lg:top-6">
        @if($organizer)
        <section class="panel space-y-5 p-6">
            <span class="flex size-12 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><x-icon name="link" class="size-6" /></span>
            <div><h2 class="text-xl font-semibold tracking-tight">Invite your guests</h2><p class="mt-3 text-sm leading-6 text-slate-500">Share the public registration page. Guests can reserve a seat or join the waitlist without an account.</p></div>
            @if(!$closed)<x-button :href="route('organizer.events.edit',$event)" variant="secondary" class="w-full">Edit event</x-button>@endif
            <x-copy-link :url="route('events.show',$event)" />
            <x-button :href="route('events.show',$event)" variant="secondary" class="w-full" target="_blank" rel="noopener noreferrer">Preview public registration page<x-icon name="arrow" class="size-4" /></x-button>
            <x-button :href="route('events.create')" variant="secondary" class="w-full"><x-icon name="plus" class="size-4" />Create event</x-button>
            <p class="border-t border-slate-100 pt-4 text-xs leading-5 text-slate-500">{{ config('organizer.enabled') ? 'Organizer access is protected. Share only the public registration link with guests.' : 'Reviewer mode: Organizer access is open. Enable protection before public deployment.' }}</p>
        </section>
        @else
        <section class="panel p-6" x-data="seatsModal(@js($errors->any() && !$closed))">
            <span class="mb-5 flex size-12 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><x-icon :name="$closed?'lock':($remaining>0?'calendar':'clock')" class="size-6" /></span>
            <h2 class="text-xl font-semibold tracking-tight">{{ $closed?'Registration closed':($remaining>0?'Save your spot.':'Good things are worth the wait.') }}</h2>
            <p class="mt-3 text-sm leading-6 text-slate-500">{{ $closed?'This event has already started. Registration and cancellation are now closed.':($remaining>0?'Join the gathering in just a moment. No account needed.':'This event is full. Join the waitlist and we’ll confirm your place automatically if a seat becomes available.') }}</p>
            @if($closed)<x-validation-errors /><x-button class="mt-6 w-full" disabled>Registration closed</x-button>
            @else
            <x-button class="mt-6 w-full" data-modal-trigger @click="open()">{{ $remaining>0?'Reserve a seat':'Join waitlist' }}<x-icon name="arrow" class="size-4" /></x-button>
            <p class="mt-3 text-center text-xs text-slate-400">{{ $remaining>0?$remaining.($remaining===1?' seat remaining':' seats remaining'):'A fair queue. First in, first confirmed.' }}</p>
            <x-modal title="{{ $remaining>0?'Reserve your seat':'Join the waitlist' }}" id="registration-title">
                <p class="mb-6 text-sm leading-6 text-slate-500">{{ $remaining>0?'A little introduction, and you’re in.':'Leave your details and we’ll hold your place in line.' }} Your name will be visible to other attendees.</p>
                <form method="post" action="{{ route('registrations.store',$event) }}" @submit="submit($event)">@csrf
                    <x-validation-errors />
                    <div class="space-y-5"><x-form-field name="name" label="Full name" maxlength="120" autocomplete="name" placeholder="Your full name" /><x-form-field name="email" label="Email address" type="email" maxlength="254" autocomplete="email" placeholder="you@example.com" help="Your email stays private. No confirmation email is sent." /></div>
                    <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><x-button variant="secondary" @click="close()" x-bind:disabled="submitting">Cancel</x-button><x-button type="submit" x-bind:disabled="submitting"><span x-show="!submitting">{{ $remaining>0?'Confirm registration':'Join waitlist' }}</span><span x-show="submitting" x-cloak>Submitting…</span><x-icon name="arrow" class="size-4" /></x-button></div>
                    <p class="mt-4 text-xs leading-5 text-slate-400">Availability is checked again when you submit.</p>
                </form>
            </x-modal>
            @endif
        </section>
        <section class="panel p-5"><h2 class="mb-3 text-sm font-semibold">Better with company</h2><p class="mb-4 text-xs leading-5 text-slate-500">Share this event with someone you'd like to see there.</p><x-copy-link :url="route('events.show',$event)" /></section>
        @endif
    </aside>
</div>
@endsection
