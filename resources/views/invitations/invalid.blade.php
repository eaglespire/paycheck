<x-layouts.guest
    :title="$isExpired ? __('This invitation has expired') : __('This invitation isn’t valid')"
    :description="$isExpired
        ? __('Invitation links only last :days days, to keep businesses safe.', ['days' => config('businesses.invitations.expire_after_days')])
        : __('It may have been cancelled, already used, or replaced by a newer invitation.')"
>
    <div class="flex flex-col gap-6">
        <div class="flex gap-3 rounded-xl bg-gray-50 p-4 text-sm text-gray-600 ring-1 ring-gray-200">
            <x-icon name="clock" class="size-5 text-gray-400" />
            <p class="leading-relaxed">{{ __('Ask the business owner to send you a new invitation from their Team page.') }}</p>
        </div>

        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-white px-4 text-[0.95rem] font-semibold text-gray-800 shadow-xs ring-1 ring-gray-300 transition hover:bg-gray-50">
            {{ auth()->check() ? __('Go to your dashboard') : __('Log in') }}
        </a>
    </div>
</x-layouts.guest>
