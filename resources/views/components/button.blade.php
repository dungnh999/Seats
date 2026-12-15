@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])
@php
$style = match($variant) {
    'secondary' => 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-300',
    'danger' => 'border border-red-600 bg-red-600 text-white hover:bg-red-700',
    default => 'border border-indigo-600 bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm',
};
$base = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition-colors disabled:cursor-wait disabled:opacity-60';
@endphp
@if($href)<a href="{{ $href }}" {{ $attributes->class([$base, $style]) }}>{{ $slot }}</a>
@else<button type="{{ $type }}" {{ $attributes->class([$base, $style]) }}>{{ $slot }}</button>@endif
