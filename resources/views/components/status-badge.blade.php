@props(['status', 'label' => null])
@php
$style=match($status) {
    'available','confirmed'=>'border-green-200 bg-green-50 text-green-700',
    'full','waitlisted'=>'border-amber-200 bg-amber-50 text-amber-700',
    default=>'border-slate-200 bg-slate-100 text-slate-600',
};
$text=$label ?? match($status){'available'=>'Available','full'=>'Full','closed'=>'Registration closed',default=>ucfirst($status)};
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium', $style]) }}><span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $text }}</span>
