<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4F46E5">
    <title>{{ html_entity_decode(trim($__env->yieldContent('title', 'Events')), ENT_QUOTES | ENT_HTML5, 'UTF-8') }} · Seats</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3">Skip to content</a>
    @yield('header')
    <main id="main" class="page">@yield('content')</main>
    <footer class="mx-auto flex max-w-[1120px] flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-6 text-xs text-slate-500 sm:px-6">
        <span>Seats. Make room for good company.</span><span>Simple events. A fair waitlist.</span>
    </footer>
</body>
</html>
