<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class OrganizerGate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('organizer.enabled')) {
            return $next($request);
        }

        // Never issue a Basic challenge over HTTP, even with a canonical HTTPS URL.
        if (!$request->isSecure() || parse_url((string) config('app.url'), PHP_URL_SCHEME) !== 'https') {
            return $this->deny('Organizer access requires HTTPS.', 403);
        }

        $path = (string) config('organizer.credentials_file');
        try {
            $credentials = is_file($path) && is_readable($path)
                ? json_decode(file_get_contents($path, false, null, 0, 4096), true, 8, JSON_THROW_ON_ERROR)
                : null;
        } catch (\JsonException) {
            $credentials = null;
        }
        if (!is_array($credentials)) {
            return $this->deny('Organizer access unavailable.', 503);
        }
        $user = $credentials['username'] ?? null;
        $hash = $credentials['password_hash'] ?? null;
        if (!is_string($user) || $user === '' || !is_string($hash) ||
            !in_array(password_get_info($hash)['algoName'], ['bcrypt', 'argon2i', 'argon2id'], true)) {
            return $this->deny('Organizer access unavailable.', 503);
        }

        $key = 'organizer-basic:'.hash('sha256', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return $this->deny('Too many attempts. Please try again later.', 429)
                ->header('Retry-After', (string) RateLimiter::availableIn($key));
        }

        $validPassword = password_verify((string) $request->getPassword(), $hash);
        if (!hash_equals($user, (string) $request->getUser()) || !$validPassword) {
            RateLimiter::hit($key, 60);
            return $this->deny('Organizer credentials required.', 401)
                ->header('WWW-Authenticate', 'Basic realm="Seats Organizer", charset="UTF-8"');
        }

        RateLimiter::clear($key);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        return $response;
    }

    private function deny(string $message, int $status): \Illuminate\Http\Response
    {
        return response($message, $status, ['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer']);
    }
}
