<?php

namespace App\View\Composers;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Give the business switcher the businesses the user can open: their own,
 * and the clients of any accounting practice they belong to, grouped by practice.
 */
class BusinessSwitcherComposer
{
    public function __construct(private Request $request) {}

    public function compose(View $view): void
    {
        $user = $this->request->user();

        if ($user === null) {
            $view->with(['businesses' => collect(), 'clientGroups' => collect()]);

            return;
        }

        $clients = $user->practiceClients()
            ->with('practice')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $businesses = $user->businesses()
            ->whereNotIn('businesses.id', $clients->modelKeys())
            ->orderBy('name')
            ->orderBy('businesses.id')
            ->get();

        /** @var Collection<string, Collection<int, Business>> $clientGroups */
        $clientGroups = $clients
            ->groupBy(fn (Business $client): string => $client->practice->name)
            ->sortKeys()
            ->toBase();

        $view->with(['businesses' => $businesses, 'clientGroups' => $clientGroups]);
    }
}
