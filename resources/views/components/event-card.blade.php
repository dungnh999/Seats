@props(['event'])
@php
$count=$event->confirmed_registrations_count;
$remaining=$event->capacity-$count;
$status=now()->gte($event->starts_at)?'closed':($remaining>0?'available':'full');
$date=$event->starts_at->setTimezone(config('app.display_timezone'));
@endphp
<article class="panel flex h-full flex-col overflow-hidden transition-shadow hover:shadow-md">
    <div class="flex items-center justify-between p-6 pb-0"><span class="flex size-12 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><x-icon name="calendar" class="size-6" /></span><x-status-badge :status="$status" /></div>
    <div class="flex-1 p-6"><h2 class="break-words text-lg font-semibold leading-7 tracking-tight"><a href="{{ route('organizer.events.show',$event) }}" class="rounded hover:text-indigo-600">{{ $event->title }}</a></h2>
        <p class="mt-3 flex items-center gap-2 text-sm text-slate-500"><x-icon name="clock" class="size-4" />{{ $date->format('D, M j · H:i') }} <span class="text-xs">UTC+7</span></p>
        <div class="mt-7 flex justify-between text-xs"><span class="font-medium text-slate-600">{{ $count }} of {{ $event->capacity }} seats reserved</span><span class="font-semibold {{ $remaining>0?'text-indigo-600':'text-slate-500' }}">{{ $remaining }} left</span></div>
        <div class="mt-2.5"><x-capacity-progress :capacity="$event->capacity" :confirmed="$count" /></div>
    </div>
    <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/50 px-6 py-4"><span class="flex items-center gap-2 text-xs text-slate-500"><x-icon name="users" class="size-4" />Capacity: {{ $event->capacity }}</span><a href="{{ route('organizer.events.show',$event) }}" class="link flex items-center gap-2">View details<x-icon name="arrow" class="size-4" /></a></div>
</article>
