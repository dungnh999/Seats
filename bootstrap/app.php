<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\QueryException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR |
                \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT |
                \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO,
        );
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // Session must exist before authorization; guard mutations before CSRF/controller.
        $middleware->appendToPriorityList(
            \Illuminate\Session\Middleware\StartSession::class,
            \App\Http\Middleware\OrganizerGate::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response) {
            $response->headers->set('Referrer-Policy','no-referrer');
            if(request()->is('registrations/*', 'events/*/registrations', 'login', 'logout', 'organizer/*') ||
                request()->routeIs('events.index', 'events.create', 'events.store')) {
                $response->headers->set('Cache-Control','no-store, private');
                $response->headers->set('X-Robots-Tag','noindex, nofollow');
            }
            return $response;
        });
        // Do not serialize request paths, SQL bindings or bearer credentials into logs.
        $exceptions->report(function (Throwable $e) { error_log('Seats error: '.get_class($e)); return false; });
        $exceptions->render(function (QueryException $e) {
            return response('Unable to complete this request. Please retry.', 503);
        });
    })->create();
