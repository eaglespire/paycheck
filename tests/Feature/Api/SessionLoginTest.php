<?php

use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/*
 * The pages call the API with the login session. That only works when Sanctum
 * treats the page's address as the site's own, which broke on paycheck.test
 * while APP_URL pointed at a tunnel.
 */

it('accepts the login session from the site’s own pages, whatever APP_URL says', function (string $host) {
    config(['app.url' => 'https://some-tunnel.ngrok-free.dev']);
    $request = Request::create("https://{$host}/api/v1/user", server: ['HTTP_ORIGIN' => "https://{$host}"]);

    expect(EnsureFrontendRequestsAreStateful::fromFrontend($request))->toBeTrue();
})->with(['paycheck.test', 'some-tunnel.ngrok-free.dev']);

it('doesn’t accept it from another site', function () {
    $request = Request::create('https://paycheck.test/api/v1/user', server: ['HTTP_ORIGIN' => 'https://evil.example']);

    expect(EnsureFrontendRequestsAreStateful::fromFrontend($request))->toBeFalse();
});
