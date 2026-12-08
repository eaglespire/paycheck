<?php

namespace App\Http\Middleware;

use App\Models\Business;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Let a business add new work only while its trial or plan allows it.
 *
 * For routes that create or change module data, such as uploading a
 * statement. Viewing and exporting stay open, so a business never loses
 * what it already has.
 */
class EnsureBusinessIsSubscribed
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $business = $request->route('business');

        if (! $business instanceof Business || $business->hasActiveSubscription()) {
            return $next($request);
        }

        $message = $request->user()?->can('manageBilling', $business)
            ? __('Your plan has ended. Choose a plan to keep adding new work.')
            : __('This business’s plan has ended. Ask the owner to choose a plan.');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], Response::HTTP_PAYMENT_REQUIRED);
        }

        return redirect()->route('businesses.overview', $business)->with('toast', $message);
    }
}
