<x-layouts.guest :title="__('Reset your password')">
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf

        <x-status :message="session('status')" />

        <p class="text-sm text-gray-600 dark:text-gray-400">
            {{ __('Enter your email address and we will send you a link to choose a new password.') }}
        </p>

        <x-form.input name="email" type="email" :label="__('Email address')" required autocomplete="email" autofocus />

        <x-form.button>{{ __('Send reset link') }}</x-form.button>
    </form>

    <x-slot:footer>
        <x-text-link href="{{ route('login') }}">{{ __('Back to log in') }}</x-text-link>
    </x-slot:footer>
</x-layouts.guest>
