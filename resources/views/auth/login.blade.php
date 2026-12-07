<x-layouts.guest :title="__('Log in')">
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf

        <x-form.input name="email" type="email" :label="__('Email address')" required autocomplete="email" autofocus />
        <x-form.input name="password" type="password" :label="__('Password')" required autocomplete="current-password" />

        <div class="flex items-center justify-between gap-4 text-sm">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" @checked(old('remember')) class="size-4 rounded border-gray-300 text-emerald-700 dark:border-gray-700">
                {{ __('Remember me') }}
            </label>

            <x-text-link href="{{ route('password.request') }}">{{ __('Forgot password?') }}</x-text-link>
        </div>

        <x-form.button>{{ __('Log in') }}</x-form.button>
    </form>

    <x-slot:footer>
        {{ __('New here?') }}
        <x-text-link href="{{ route('register') }}">{{ __('Create an account') }}</x-text-link>
    </x-slot:footer>
</x-layouts.guest>
