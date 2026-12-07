<?php

namespace App\View\Composers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Give the business switcher the list of businesses the user belongs to.
 */
class BusinessSwitcherComposer
{
    public function __construct(private Request $request) {}

    public function compose(View $view): void
    {
        $view->with('businesses', $this->request->user()
            ?->businesses()
            ->orderBy('name')
            ->orderBy('businesses.id')
            ->get() ?? collect());
    }
}
