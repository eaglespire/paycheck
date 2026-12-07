<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use App\Notifications\InvitedToBusiness;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;

it('emails a link to the invitation page with who invited them and when it expires', function () {
    $this->travelTo('2026-12-07 10:00');

    $invitation = BusinessInvitation::factory()
        ->for(Business::factory()->create(['name' => 'Bakare Logistics']))
        ->for(User::factory()->create(['name' => 'Tunde Bakare']), 'inviter')
        ->create(['role' => BusinessRole::Staff, 'expires_at' => now()->addDays(7)]);

    $mail = (new InvitedToBusiness($invitation, 'the-token'))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Tunde Bakare invited you to join Bakare Logistics')
        ->and($mail->actionUrl)->toBe(route('invitations.show', 'the-token'))
        ->and($mail->introLines)->toContain('Tunde Bakare has invited you to join Bakare Logistics on '.config('app.name').' as Staff.')
        ->and($mail->outroLines)->toContain('This invitation expires on 14 December 2026.');
});

it('is queued rather than sent during the request', function () {
    expect(new InvitedToBusiness(BusinessInvitation::factory()->create(), 'the-token'))
        ->toBeInstanceOf(ShouldQueue::class);
});
