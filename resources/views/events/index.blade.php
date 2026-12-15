@extends('layouts.organizer')
@section('title', 'Events')
@section('content')
<section class="mb-9 flex flex-wrap items-end justify-between gap-5">
    <div><p class="eyebrow">Good company starts here</p><h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">Events</h1><p class="mt-3 max-w-xl text-sm leading-6 text-slate-500">Create a gathering, keep track of seats, and share<br class="hidden sm:block">a public registration link with your guests.</p></div>
    <x-button :href="route('events.create')"><x-icon name="plus" class="size-4" />Create event</x-button>
</section>
@if($events->isEmpty())
    <section class="panel"><x-empty-state title="Make room for your first event" description="Bring people together. Set a date and the number of seats, then share your event link."><x-button :href="route('events.create')">Create your first event<x-icon name="arrow" class="size-4" /></x-button></x-empty-state></section>
@else
    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">@foreach($events as $event)<x-event-card :event="$event" />@endforeach</div>
    <div class="mt-8">{{ $events->links() }}</div>
@endif
@endsection
