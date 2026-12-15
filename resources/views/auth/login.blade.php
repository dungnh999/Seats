@extends('layouts.app')
@section('title', 'Sign in')
@section('header')
<header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex h-20 max-w-[1120px] items-center px-4 sm:px-6">
        <span class="flex items-center gap-2.5 text-xl font-bold tracking-tight"><span class="flex size-9 items-center justify-center rounded-lg bg-indigo-600 text-white"><x-icon name="users" /></span><span>Seats<span class="text-indigo-600">.</span></span></span>
    </div>
</header>
@endsection
@section('content')
<div class="mx-auto flex min-h-[65dvh] max-w-md items-center py-8 sm:py-12">
    <section class="panel w-full p-6 sm:p-8" aria-labelledby="login-title">
        <div class="mb-8 text-center"><span class="mx-auto mb-5 flex size-12 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><x-icon name="users" class="size-6" /></span><h1 id="login-title" class="text-2xl font-bold tracking-tight">Welcome back</h1><p class="mt-3 text-sm leading-6 text-slate-500">Sign in to manage your events.</p></div>
        @if($reviewerMode)
        <p class="mb-6 rounded-lg bg-indigo-50 p-3 text-sm leading-6 text-indigo-700">Reviewer mode is enabled. You can <a href="{{ route('events.index') }}" class="font-semibold underline underline-offset-2">explore events without signing in</a>.</p>
        @endif
        <form method="post" action="{{ route('login.store') }}" x-data="{submitting:false,showPassword:false}" @submit="if(submitting) { $event.preventDefault(); } else { submitting=true; }" @pageshow.window="submitting=false" :aria-busy="submitting">
            @csrf
            <x-validation-errors />
            @isset($loginError)<p role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $loginError }}</p>@endisset
            <div class="space-y-6">
                <div><label for="username" class="mb-2 block text-sm font-semibold text-slate-700">Username</label><input id="username" name="username" type="text" value="{{ old('username', $username ?? '') }}" required maxlength="64" autocomplete="username" autofocus autocapitalize="none" spellcheck="false" class="field" aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}" @error('username') aria-describedby="username-error" @enderror>@error('username')<p id="username-error" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label><div class="relative"><input id="password" name="password" type="password" :type="showPassword ? 'text' : 'password'" required maxlength="1024" autocomplete="current-password" class="field pr-20" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @error('password') aria-describedby="password-error" @enderror><button type="button" @click="showPassword=!showPassword" :aria-pressed="showPassword" :aria-label="showPassword ? 'Hide password' : 'Show password'" class="absolute inset-y-1 right-1 rounded-lg px-3 text-xs font-semibold text-slate-500 hover:bg-slate-100 hover:text-indigo-600"><span x-text="showPassword ? 'Hide' : 'Show'">Show</span></button></div>@error('password')<p id="password-error" class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror</div>
            </div>
            <x-button type="submit" class="mt-8 w-full" x-bind:disabled="submitting"><span x-show="!submitting">Sign in</span><span x-show="submitting" x-cloak role="status">Signing in...</span><x-icon name="arrow" class="size-4" /></x-button>
        </form>
    </section>
</div>
@endsection
