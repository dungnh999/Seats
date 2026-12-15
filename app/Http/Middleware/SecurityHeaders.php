<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class SecurityHeaders
{
    public function handle(Request $request,Closure $next) {
        $response=$next($request);
        $response->headers->set('Referrer-Policy','no-referrer');
        $response->headers->set('X-Content-Type-Options','nosniff');
        if($request->is('registrations/*', 'events/*/registrations', 'login', 'logout', 'organizer/*') ||
            $request->routeIs('events.index', 'events.create', 'events.store')) {
            $response->headers->set('Cache-Control','no-store, private');
            $response->headers->set('X-Robots-Tag','noindex, nofollow');
        }
        return $response;
    }
}
