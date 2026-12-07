<x-layouts.guest :title="__('Confirm your password')">
    <form method="POST" action="{{ route('password.confirm') }}" class="flex flex-col gap-4">
        @csrf

        <p class="text-sm text-gray-600 dark:text-gray-400">
            {{ __('Please confirm your password before continuing.') }}
        </p>

        <x-form.input name="password" type="password" :label="__('Password')" required autocomplete="current-password" autofocus />

        <x-form.button>{{ __('Confirm password') }}</x-form.button>
    </form>

    <x-slot:footer>
        <x-text-link href="{{ route('password.request') }}">{{ __('Forgot password?') }}</x-text-link>
    </x-slot:footer>
</x-layouts.guest>
