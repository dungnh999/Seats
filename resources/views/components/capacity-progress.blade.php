@props(['capacity','confirmed'])
@php($percent = min(100, max(0, (int) round($confirmed / max(1, $capacity) * 100))))
<div role="progressbar" aria-label="Seats reserved" aria-valuemin="0" aria-valuemax="{{ $capacity }}" aria-valuenow="{{ $confirmed }}" class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-indigo-600" style="width: {{ $percent }}%"></div></div>
