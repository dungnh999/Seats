@props(['name' => 'calendar'])
@php
$paths = [
    'calendar' => 'M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z',
    'arrow' => 'M5 12h14m-6-6 6 6-6 6', 'back' => 'M19 12H5m6-6-6 6 6 6',
    'plus' => 'M12 5v14M5 12h14', 'check' => 'm5 12 4 4L19 6',
    'clock' => 'M12 8v4l3 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
    'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-3.87M13 3.13a4 4 0 0 1 0 7.75M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
    'link' => 'M10 13a5 5 0 0 0 7 .4l3-3a5 5 0 0 0-7-7l-2 2m3 6a5 5 0 0 0-7-.4l-3 3a5 5 0 0 0 7 7l2-2',
    'lock' => 'M7 11V7a5 5 0 0 1 10 0v4M5 11h14v10H5Z',
    'close' => 'm6 6 12 12M6 18 18 6', 'info' => 'M12 11v6m0-10h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z',
];
@endphp
<svg width="20" height="20" {{ $attributes->class(['shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] ?? $paths['calendar'] }}" /></svg>
