@extends('layouts.organizer')
@section('title', 'Create event')
@section('content')
<div class="mx-auto max-w-[640px]">
    <a href="{{ route('events.index') }}" class="mb-7 inline-flex items-center gap-2 rounded text-sm font-medium text-slate-500 hover:text-indigo-600"><x-icon name="back" class="size-4" />Back to events</a>
    <p class="eyebrow">Bring people together</p><h1 class="mt-3 text-3xl font-bold tracking-tight">Create an event</h1><p class="mt-3 text-sm leading-6 text-slate-500">A few details, a limited number of seats, and you're ready to share.</p>
    <section class="panel mt-7 overflow-hidden">
        <div class="border-b border-slate-100 px-6 py-5 sm:px-8"><h2 class="font-semibold">Event details</h2><p class="mt-1 text-xs text-slate-500">All fields are required.</p></div>
        <form method="post" action="{{ route('events.store') }}" class="p-6 sm:p-8" x-data="{submitting:false}" @submit="if(submitting) { $event.preventDefault(); } else { submitting=true; }" @pageshow.window="submitting=false">
            @csrf
            <x-validation-errors />
            @include('events._fields')
            <div class="mt-8 flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-6 sm:flex-row"><x-button :href="route('events.index')" variant="secondary">Cancel</x-button><x-button type="submit" :disabled="false" x-bind:disabled="submitting"><span x-show="!submitting">Create event</span><span x-show="submitting" x-cloak>Creating event…</span><x-icon name="arrow" class="size-4" /></x-button></div>
        </form>
    </section>
    <p class="mt-5 flex items-center justify-center gap-2 text-xs text-slate-500"><x-icon name="link" class="size-4" />You'll receive a public event link to share with your guests.</p>
</div>
@endsection
