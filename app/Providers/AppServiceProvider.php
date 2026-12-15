<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void {
        RateLimiter::for('events',fn(Request $r)=>Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('register',fn(Request $r)=>[Limit::perMinute(20)->by('ip:'.$r->ip()),Limit::perMinute(5)->by('email:'.$r->route('event').':'.hash('sha256',strtolower(trim(is_string($r->input('email'))?$r->input('email'):''))))]);
        RateLimiter::for('manage',fn(Request $r)=>Limit::perMinute(30)->by($r->ip()));
        RateLimiter::for('cancel',fn(Request $r)=>Limit::perMinute(10)->by($r->ip().':'.hash('sha256',(string)$r->route('token'))));
    }
}
