<x-layouts.guest :title="__('Verify your email address')">
    <div class="flex flex-col gap-4">
        @if (session('resent'))
            <x-status :message="__('A fresh verification link has been sent to your email address.')" />
        @endif

        <p class="text-sm text-gray-600 dark:text-gray-400">
            {{ __('We sent a verification link to :email. Click it to finish setting up your account.', ['email' => auth()->user()->email]) }}
        </p>

        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <x-form.button>{{ __('Send the link again') }}</x-form.button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center text-sm">
            @csrf
            <button type="submit" class="font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">
                {{ __('Log out') }}
            </button>
        </form>
    </div>
</x-layouts.guest>
