<?php

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Js;

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'Funke Adebayo']);
    $this->staff = User::factory()->create(['name' => 'Kemi Lawal']);
    $this->practice = Business::factory()->practice()->withMember($this->owner)->create(['name' => 'Adebayo & Co']);
    $this->practice->users()->attach($this->staff, ['role' => BusinessRole::Staff]);
    Subscription::factory()->for($this->practice)->active()->create();

    $this->clientOwner = User::factory()->create(['name' => 'Bola Ade']);
    $this->client = Business::factory()->withMember($this->clientOwner)->create(['name' => 'Bola Bakes', 'practice_id' => $this->practice->id, 'practice_linked_at' => now()]);
    Subscription::factory()->for($this->client)->expired()->create();
});

describe('clients page', function () {
    it('shows the owner the clients, who pays, and the controls', function () {
        $this->actingAs($this->owner)
            ->get(route('businesses.clients', $this->practice))
            ->assertOk()
            ->assertSee('Bola Bakes')
            ->assertSee('Owner: Bola Ade')
            ->assertSee('Your plan')
            ->assertSee('Add client')
            ->assertSee('Stop managing Bola Bakes?')
            ->assertSee(Js::from(route('api.v1.businesses.clients.store', $this->practice))->toHtml(), escape: false)
            ->assertSee(Js::from(route('api.v1.businesses.clients.destroy', [$this->practice, $this->client]))->toHtml(), escape: false);
    });

    it('marks clients read-only when nobody is paying', function () {
        $this->practice->subscription->update(['status' => 'expired', 'current_period_ends_at' => null]);

        $this->actingAs($this->owner)
            ->get(route('businesses.clients', $this->practice))
            ->assertOk()
            ->assertSee('Read-only')
            ->assertSee('Your plan has ended');
    });

    it('shows staff the clients without the controls', function () {
        $this->actingAs($this->staff)
            ->get(route('businesses.clients', $this->practice))
            ->assertOk()
            ->assertSee('Bola Bakes')
            ->assertDontSee('Add client')
            ->assertDontSee('Stop managing');
    });

    it('shows an empty state', function () {
        $this->client->forceFill(['practice_id' => null])->save();

        $this->actingAs($this->owner)
            ->get(route('businesses.clients', $this->practice))
            ->assertOk()
            ->assertSee('No clients yet')
            ->assertSee('Add your first client');
    });

    it('is only for accounting practices', function () {
        $this->actingAs($this->clientOwner)
            ->get(route('businesses.clients', $this->client))
            ->assertForbidden();
    });

    it('returns 404 to outsiders', function () {
        $this->actingAs(User::factory()->create())
            ->get(route('businesses.clients', $this->practice))
            ->assertNotFound();
    });
});

describe('navigation', function () {
    it('links to clients from the practice’s sidebar only', function () {
        $this->actingAs($this->owner)
            ->get(route('businesses.overview', $this->practice))
            ->assertSee(route('businesses.clients', $this->practice));

        $this->actingAs($this->clientOwner)
            ->get(route('businesses.overview', $this->client))
            ->assertOk()
            ->assertDontSee('/clients');
    });

    it('groups clients under their practice in the switcher', function () {
        $this->actingAs($this->staff)
            ->get(route('businesses.overview', $this->client))
            ->assertOk()
            ->assertSeeInOrder(['Your businesses', 'Adebayo &amp; Co', 'Clients of Adebayo &amp; Co', 'Bola Bakes'], escape: false);
    });
});

describe('the client’s side', function () {
    it('lets practice staff open the client as its accountant', function () {
        $this->actingAs($this->staff)
            ->get(route('businesses.team', $this->client))
            ->assertOk()
            ->assertSee('Accountant')
            ->assertSee('Accounting firm')
            ->assertSee('2 people at Adebayo &amp; Co can work here as your accountants.', escape: false)
            ->assertDontSee('Remove firm');
    });

    it('lets the client’s owner remove the practice', function () {
        $this->actingAs($this->clientOwner)
            ->get(route('businesses.team', $this->client))
            ->assertOk()
            ->assertSee('Funke Adebayo')
            ->assertSee('Kemi Lawal')
            ->assertSee('Remove firm')
            ->assertSee(Js::from(route('api.v1.businesses.practice.destroy', $this->client))->toHtml(), escape: false);
    });

    it('shows no banner while the practice’s plan covers the client', function () {
        $this->actingAs($this->clientOwner)
            ->get(route('businesses.overview', $this->client))
            ->assertOk()
            ->assertDontSee('read-only');
    });

    it('explains the cover on the Billing page', function () {
        $this->actingAs($this->clientOwner)
            ->get(route('businesses.billing', $this->client))
            ->assertOk()
            ->assertSee('Covered by Adebayo &amp; Co', escape: false)
            ->assertSee('Paid by your accountant')
            ->assertDontSee('No active plan');
    });

    it('names the practice when its plan has lapsed', function () {
        $this->practice->subscription->update(['status' => 'expired', 'current_period_ends_at' => null]);

        $this->actingAs($this->staff)
            ->get(route('businesses.overview', $this->client))
            ->assertOk()
            ->assertSee('Bola Bakes is read-only until Adebayo &amp; Co renews its plan or the owner chooses one.', escape: false);
    });
});
