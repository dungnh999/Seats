<header class="border-b border-slate-200 bg-white">
    <nav aria-label="Main navigation" class="mx-auto flex h-20 max-w-[1120px] items-center justify-between gap-3 px-4 sm:px-6">
        <div class="flex items-center gap-8">
            <a href="{{ route('events.index') }}" aria-label="Seats home" class="flex items-center gap-2.5 rounded text-xl font-bold tracking-tight">
                <span class="flex size-9 items-center justify-center rounded-lg bg-indigo-600 text-white"><x-icon name="users" class="size-5" /></span><span>Seats<span class="text-indigo-600">.</span></span>
            </a>
            <a href="{{ route('events.index') }}" @if(request()->routeIs('events.index')) aria-current="page" @endif class="hidden rounded text-sm font-medium text-slate-600 hover:text-indigo-600 sm:block">Events</a>
        </div>
        @if(config('organizer.enabled') && session()->has('organizer_auth'))
        <form method="post" action="{{ route('logout') }}" x-data="{submitting:false}" @submit="if(submitting) { $event.preventDefault(); } else { submitting=true; }" @pageshow.window="submitting=false">@csrf<x-button type="submit" variant="secondary" x-bind:disabled="submitting"><span x-show="!submitting">Log out</span><span x-show="submitting" x-cloak>Logging out...</span></x-button></form>
        @endif
    </nav>
</header>
