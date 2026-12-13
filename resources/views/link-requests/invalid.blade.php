<x-layouts.guest
    :title="$isExpired ? __('This request has expired') : __('This request isn’t open any more')"
    :description="$isExpired
        ? __('Requests from accounting firms only last :days days, to keep businesses safe.', ['days' => config('businesses.link_requests.expire_after_days')])
        : __('It may have been answered already, cancelled, or replaced by a newer request.')"
>
    <div class="flex flex-col gap-6">
        <div class="flex gap-3 rounded-xl bg-gray-50 dark:bg-white/5 p-4 text-sm text-gray-600 dark:text-gray-300 ring-1 ring-gray-200 dark:ring-white/10">
            <x-icon name="clock" class="size-5 text-gray-400 dark:text-gray-500" />
            <p class="leading-relaxed">{{ __('If you still want them to keep your books, ask the accounting firm to send you a new request.') }}</p>
        </div>

        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-white dark:bg-gray-900 px-4 text-[0.95rem] font-semibold text-gray-800 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5">
            {{ auth()->check() ? __('Go to your dashboard') : __('Log in') }}
        </a>
    </div>
</x-layouts.guest>
