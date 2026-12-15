@props(['url','private'=>false])
<div x-data="seatsCopy">
    <label class="mb-2 block text-xs font-medium text-slate-500">{{ $private ? 'Private management link' : 'Public event link' }}</label>
    <div class="flex gap-2"><input x-ref="copy" type="{{ $private ? 'password' : 'text' }}" value="{{ $url }}" readonly autocomplete="off" spellcheck="false" aria-label="{{ $private ? 'Private management link' : 'Public event link' }}" class="field flex-1 truncate bg-slate-50 text-xs">
    <x-button variant="secondary" @click="copy()" aria-label="{{ $private ? 'Copy management link' : 'Copy event link' }}"><x-icon name="link" class="size-4" /><span class="hidden sm:inline">Copy link</span></x-button></div>
    <p x-text="message" role="status" aria-live="polite" class="mt-2 text-xs text-indigo-600"></p>
</div>
