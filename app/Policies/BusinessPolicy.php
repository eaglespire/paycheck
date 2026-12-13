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
     * The owner and the accountant can see and upload bank statements. Staff
     * can't: a full statement shows more than their work needs.
     */
    public function manageStatements(User $user, Business $business): Response
    {
        return match ($user->roleIn($business)) {
            BusinessRole::Owner, BusinessRole::Accountant => Response::allow(),
            null => Response::denyAsNotFound(),
            default => Response::deny(__('Only the owner or the accountant can see bank statements.')),
        };
    }

    /**
     * The owner and the accountant can manage the categories and the rules
     * that file rows under them, since they keep the books.
     */
    public function manageCategories(User $user, Business $business): Response
    {
        return match ($user->roleIn($business)) {
            BusinessRole::Owner, BusinessRole::Accountant => Response::allow(),
            null => Response::denyAsNotFound(),
            default => Response::deny(__('Only the owner or the accountant can manage categories.')),
        };
    }

    /**
     * Only the owner can delete a statement, because it removes its rows from the records.
     */
    public function deleteStatements(User $user, Business $business): Response
    {
        return $this->ownerOnly($user, $business);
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
     * Any member of an accounting practice can see its clients.
     */
    public function viewClients(User $user, Business $business): Response
    {
        if ($user->roleIn($business) === null) {
            return Response::denyAsNotFound();
        }

        return $business->isPractice()
            ? Response::allow()
            : Response::deny(__('Only accounting firms have clients.'));
    }

    /**
     * Only the owner of an accounting practice can add or remove clients.
     */
    public function manageClients(User $user, Business $business): Response
    {
        $canView = $this->viewClients($user, $business);

        return $canView->allowed() ? $this->ownerOnly($user, $business) : $canView;
    }

    /**
     * Only the owner can stop an accounting practice working on the business.
     */
    public function removePractice(User $user, Business $business): Response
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
