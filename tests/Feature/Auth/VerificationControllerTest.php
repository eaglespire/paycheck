<?php

use App\Models\User;
use App\Notifications\Auth\QueuedVerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;

it('renders the verification notice for an unverified user', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee($user->email);
});

it('verifies the email from a signed link', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)
        ->get($verificationUrl)
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('returns 403 for a tampered verification link', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)
        ->get($verificationUrl.'tampered')
        ->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('sends a fresh verification link on request', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->from(route('verification.notice'))
        ->post(route('verification.resend'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('resent', true);

    Notification::assertSentTo($user, QueuedVerifyEmail::class);
});

it('verifies a link opened in another browser after logging in there', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->get($verificationUrl)->assertRedirect(route('login'));

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($verificationUrl);

    $this->get($verificationUrl)->assertRedirect(route('dashboard'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

describe('behind a tunnel', function () {
    /**
     * Open a signed link the way an https tunnel (such as ngrok) delivers it:
     * plain http, with the real scheme and host in X-Forwarded-* headers.
     */
    function openThroughTunnel(string $signedUrl, string $fromAddress): TestResponse
    {
        $host = parse_url($signedUrl, PHP_URL_HOST);

        return test()
            ->withServerVariables(['REMOTE_ADDR' => $fromAddress])
            ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => $host, 'X-Forwarded-Port' => '443'])
            ->get('http://'.$host.parse_url($signedUrl, PHP_URL_PATH).'?'.parse_url($signedUrl, PHP_URL_QUERY));
    }

    beforeEach(function () {
        URL::forceRootUrl('https://example.ngrok-free.dev');
        $this->user = User::factory()->unverified()->create();
        $this->verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $this->user->id,
            'hash' => sha1($this->user->email),
        ]);
        URL::forceRootUrl(null);
        $this->actingAs($this->user);
    });

    it('verifies when the tunnel runs on this machine', function () {
        openThroughTunnel($this->verificationUrl, '127.0.0.1')->assertRedirect();

        expect($this->user->fresh()->hasVerifiedEmail())->toBeTrue();
    });

    it('ignores forwarded headers from anywhere else', function () {
        openThroughTunnel($this->verificationUrl, '203.0.113.9')->assertForbidden();

        expect($this->user->fresh()->hasVerifiedEmail())->toBeFalse();
    });
});
