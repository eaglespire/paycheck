<?php

namespace App\Policies;

use App\Enums\BusinessRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * People outside a business get a 404, not a 403, so they cannot even tell
 * that the business exists.
 */
class BusinessPolicy
{
    /**
     * Any member can view the business.
     */
    public function view(User $user, Business $business): Response
    {
        return $user->roleIn($business) !== null
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Any signed-in, verified user can create a business.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only the owner can edit the business details.
     */
    public function update(User $user, Business $business): Response
    {
        return $this->ownerOnly($user, $business);
    }

    /**
     * Only the owner can delete the business.
     */
    public function delete(User $user, Business $business): Response
    {
        return $this->ownerOnly($user, $business);
    }

    /**
     * Allow owners, deny other members, and hide the business from everyone else.
     */
    private function ownerOnly(User $user, Business $business): Response
    {
        return match ($user->roleIn($business)) {
            BusinessRole::Owner => Response::allow(),
            null => Response::denyAsNotFound(),
            default => Response::deny(__('Only the business owner can do this.')),
        };
    }
}
