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
     * Only the owner can invite people, change roles and remove members.
     */
    public function manageMembers(User $user, Business $business): Response
    {
        return $this->ownerOnly($user, $business);
    }

    /**
     * The owner and the accountant can add, rename and remove bank accounts.
     * Staff can see them but not change them.
     */
    public function manageBankAccounts(User $user, Business $business): Response
    {
        return match ($user->roleIn($business)) {
            BusinessRole::Owner, BusinessRole::Accountant => Response::allow(),
            null => Response::denyAsNotFound(),
            default => Response::deny(__('Only the owner or the accountant can change bank accounts.')),
        };
    }

    /**
     * The owner and the accountant can see the business's activity log. Staff
     * can't: it shows what other people did and where they signed in from.
     */
    public function viewActivity(User $user, Business $business): Response
    {
        return match ($user->roleIn($business)) {
            BusinessRole::Owner, BusinessRole::Accountant => Response::allow(),
            null => Response::denyAsNotFound(),
            default => Response::deny(__('Only the owner or the accountant can see activity.')),
        };
    }

    /**
     * Determine whether the user can see and change the plan and payment card.
     * Only the owner pays, so only the owner sees billing.
     */
    public function manageBilling(User $user, Business $business): Response
    {
        return $this->ownerOnly($user, $business);
    }

    /**
     * Any member except the owner can leave. The business would be left
     * without anyone in charge otherwise.
     */
    public function leave(User $user, Business $business): Response
    {
        return match ($user->roleIn($business)) {
            BusinessRole::Owner => Response::deny(__('The owner cannot leave the business.')),
            null => Response::denyAsNotFound(),
            default => Response::allow(),
        };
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
