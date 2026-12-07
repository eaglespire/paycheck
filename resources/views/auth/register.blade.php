<x-layouts.guest :title="__('Create your account')" :description="__('Start your 14-day free trial. It takes less than a minute.')">
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-5">
        @csrf

        <x-form.input name="name" :label="__('Full name')" placeholder="Bisi Adeyemi" required autocomplete="name" autofocus />
        <x-form.input name="email" type="email" :label="__('Work email')" placeholder="you@business.com" required autocomplete="email" />
        <x-form.input name="password" type="password" :label="__('Password')" :placeholder="__('At least 8 characters')" required autocomplete="new-password" />
        <x-form.input name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />

        <x-form.button class="mt-1">{{ __('Create account') }}</x-form.button>
    </form>

    <x-slot:footer>
        {{ __('Already have an account?') }}
        <x-text-link href="{{ route('login') }}">{{ __('Log in') }}</x-text-link>
    </x-slot:footer>
</x-layouts.guest>
