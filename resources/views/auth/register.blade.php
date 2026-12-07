<x-layouts.guest :title="__('Create your account')">
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
        @csrf

        <x-form.input name="name" :label="__('Full name')" required autocomplete="name" autofocus />
        <x-form.input name="email" type="email" :label="__('Email address')" required autocomplete="email" />
        <x-form.input name="password" type="password" :label="__('Password')" required autocomplete="new-password" />
        <x-form.input name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />

        <x-form.button>{{ __('Create account') }}</x-form.button>
    </form>

    <x-slot:footer>
        {{ __('Already have an account?') }}
        <x-text-link href="{{ route('login') }}">{{ __('Log in') }}</x-text-link>
    </x-slot:footer>
</x-layouts.guest>
