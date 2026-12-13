<x-layouts.guest :title="__('Welcome back')" :description="__('Log in to check your payments and records.')">
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-5">
        @csrf

        <x-form.input name="email" type="email" :label="__('Email address')" placeholder="you@business.com" required autocomplete="email" autofocus />

        <x-form.input name="password" type="password" :label="__('Password')" required autocomplete="current-password">
            <x-slot:corner>
                <x-text-link href="{{ route('password.request') }}">{{ __('Forgot password?') }}</x-text-link>
            </x-slot:corner>
        </x-form.input>

        <label class="flex items-center gap-2.5 text-sm text-gray-700 dark:text-gray-200">
            <input type="checkbox" name="remember" @checked(old('remember')) class="size-4 rounded border-gray-300 dark:border-white/15 accent-brand-700 dark:accent-brand-500">
            {{ __('Keep me logged in on this device') }}
        </label>

        <x-form.button class="mt-1">{{ __('Log in') }}</x-form.button>
    </form>

    <x-slot:footer>
        {{ __('New to :app?', ['app' => config('app.name')]) }}
        <x-text-link href="{{ route('register') }}">{{ __('Create an account') }}</x-text-link>
    </x-slot:footer>
</x-layouts.guest>
