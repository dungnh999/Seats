<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void {
        // Configuration is unavailable in ApplicationBuilder's middleware callback.
        \Illuminate\Http\Middleware\TrustProxies::at(config('deployment.trusted_proxies', []));
        // Canonical external origin also applies when TLS terminates at the NAS proxy.
        // Do not derive shared bearer links from client-supplied Host/Forwarded headers.
        $origin = rtrim((string) config('app.url'), '/');
        URL::forceRootUrl($origin);
        URL::forceScheme(parse_url($origin, PHP_URL_SCHEME) === 'https' ? 'https' : 'http');
        RateLimiter::for('events',fn(Request $r)=>Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('register',fn(Request $r)=>[Limit::perMinute(20)->by('ip:'.$r->ip()),Limit::perMinute(5)->by('email:'.$r->route('event').':'.hash('sha256',strtolower(trim(is_string($r->input('email'))?$r->input('email'):''))))]);
        RateLimiter::for('manage',fn(Request $r)=>Limit::perMinute(30)->by($r->ip()));
        RateLimiter::for('cancel',fn(Request $r)=>Limit::perMinute(10)->by($r->ip().':'.hash('sha256',(string)$r->route('token'))));
    }
}
