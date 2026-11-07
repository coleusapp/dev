<?php

use Coleus\Frame\Http\Middleware\HandleInertiaRequests as FrameInertiaMiddleware;
use Coleus\Notes\Http\Middleware\HandleInertiaRequests as NotesInertiaMiddleware;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

function inertiaVisit(string $url, string $version): Request
{
    $request = Request::create($url, 'GET', server: [
        'HTTP_X_INERTIA' => 'true',
        'HTTP_X_INERTIA_VERSION' => $version,
    ]);

    // Inertia::location() checks the container's request, not the one handed to the middleware.
    app()->instance('request', $request);

    return $request;
}

function versionOf(string $middleware): string
{
    return (new $middleware)->version(Request::create('/'));
}

it('answers a visit from another package with a full page load', function () {
    $visit = inertiaVisit('http://localhost/frame', versionOf(NotesInertiaMiddleware::class));

    $response = TestResponse::fromBaseResponse((new FrameInertiaMiddleware)->handle($visit, fn () => response('frame page')));

    $response
        ->assertConflict()
        ->assertHeader('X-Inertia-Location', 'http://localhost/frame');
});

it('lets a visit within the same package through', function () {
    $visit = inertiaVisit('http://localhost/frame', versionOf(FrameInertiaMiddleware::class));

    $response = TestResponse::fromBaseResponse((new FrameInertiaMiddleware)->handle($visit, fn () => response('frame page')));

    $response
        ->assertOk()
        ->assertSee('frame page');
});
