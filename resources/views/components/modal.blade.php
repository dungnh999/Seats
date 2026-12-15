@props(['title','id'])
<dialog x-ref="dialog" @cancel.prevent="close()" @close="closed()" @click="if ($event.target === $el) close()" @keydown.tab="trap($event)" aria-labelledby="{{ $id }}" aria-modal="true" class="fixed inset-0 m-auto max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-lg overflow-y-auto rounded-lg bg-white text-slate-900 shadow-2xl">
    <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-5"><h2 id="{{ $id }}" class="text-lg font-semibold tracking-tight">{{ $title }}</h2><button type="button" @click="close()" :disabled="submitting" aria-label="Close dialog" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600"><x-icon name="close" /></button></div>
    <div class="p-6">{{ $slot }}</div>
</dialog>
