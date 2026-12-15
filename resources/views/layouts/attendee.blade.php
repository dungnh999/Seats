@extends('layouts.app')
@section('header')
<header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex h-20 max-w-[1120px] items-center justify-between gap-3 px-4 sm:px-6">
        <span class="flex items-center gap-2.5 text-xl font-bold tracking-tight"><span class="flex size-9 items-center justify-center rounded-lg bg-indigo-600 text-white"><x-icon name="users" /></span><span>Seats<span class="text-indigo-600">.</span></span></span>
        <span class="text-xs font-medium text-slate-500 sm:text-sm">Event registration</span>
    </div>
</header>
@endsection
