<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * An accounting practice adding a client business that isn't on Paycheck yet.
 */
class StoreClientRequest extends StoreBusinessRequest
{
    /**
     * Only the practice's owner can add clients. Throws, so the policy's
     * reason reaches the response.
     */
    public function authorize(): bool
    {
        Gate::authorize('manageClients', $this->practice());

        return true;
    }

    /**
     * The same details as any business, except the type: a client is always a business.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return Arr::except(parent::rules(), ['type']);
    }

    /**
     * Get the practice from the route.
     */
    public function practice(): Business
    {
        /** @var Business */
        return $this->route('business');
    }
}
