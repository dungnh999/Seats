@props(['tone'=>'info'])
<div role="status" {{ $attributes->class(['flex gap-3 rounded-lg border p-4 text-sm leading-6', $tone==='error'?'border-red-200 bg-red-50 text-red-800':'border-indigo-100 bg-indigo-50 text-indigo-900']) }}><x-icon name="info" /> <div>{{ $slot }}</div></div>
