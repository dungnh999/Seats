<?php
namespace App\Http\Middleware;

use App\Services\OrganizerCredentials;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrganizerGate
{
    public function __construct(private OrganizerCredentials $credentials) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (!config('organizer.enabled')) {
            return $this->privateResponse($next($request));
        }
        if (!$request->isSecure() || parse_url((string) config('app.url'), PHP_URL_SCHEME) !== 'https') {
            return $this->privateResponse(response('Organizer access requires HTTPS.', 403));
        }
        // Logout can invalidate a session even when credentials become unavailable.
        if ($request->routeIs('logout')) {
            return $this->privateResponse($next($request));
        }
        $credentials = $this->credentials->read();
        if ($credentials === null) {
            $this->invalidateAuthentication($request);
            return $this->privateResponse(response('Organizer sign-in is unavailable.', 503));
        }
        $proof = $request->session()->get('organizer_auth');
        $authenticated = is_string($proof) && hash_equals($this->credentials->fingerprint($credentials), $proof);
        if (!$authenticated && $request->session()->has('organizer_auth')) {
            $this->invalidateAuthentication($request);
        }
        if ($request->routeIs('login', 'login.store')) {
            if ($authenticated && $request->routeIs('login')) {
                return $this->privateResponse(redirect()->route('events.index'));
            }
            return $this->privateResponse($next($request));
        }
        if (!$authenticated) {
            if ($request->expectsJson() || !$request->isMethodSafe()) {
                return $this->privateResponse(response()->json(['message' => 'Please sign in to continue.'], 401));
            }
            return $this->privateResponse(redirect()->route('login'));
        }
        return $this->privateResponse($next($request));
    }

    private function invalidateAuthentication(Request $request): void
    {
        if ($request->session()->has('organizer_auth')) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    private function privateResponse(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        return $response;
    }
}
