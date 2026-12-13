<x-layouts.guest :title="__('Check your inbox')" :description="__('Click the link we emailed you to verify your address and finish setting up your account.')">
    <div class="flex flex-col gap-5">
        @if (session('resent'))
            <x-status :message="__('A fresh verification link has been sent to your email address.')" />
        @endif

        <div class="flex items-center gap-3.5 rounded-xl bg-gray-50 dark:bg-white/5 p-4 ring-1 ring-gray-200 dark:ring-white/10">
            <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-white dark:bg-gray-900 text-brand-700 dark:text-brand-400 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <x-icon name="envelope" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Sent to') }}</p>
                <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ auth()->user()->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <x-form.button>{{ __('Send the link again') }}</x-form.button>
        </form>
    </div>

    <x-slot:footer>
        {{ __('Wrong account?') }}
        <button type="submit" form="logout-form" class="font-semibold text-brand-700 dark:text-brand-400 underline-offset-4 hover:text-brand-800 dark:hover:text-brand-300 hover:underline">{{ __('Log out') }}</button>
    </x-slot:footer>

    <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
        @csrf
    </form>
</x-layouts.guest>
