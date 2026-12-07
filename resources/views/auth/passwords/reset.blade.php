<x-layouts.guest :title="__('Choose a new password')" :description="__('Use at least 8 characters. You will be logged in straight after.')">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-5">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <x-form.input name="email" type="email" :label="__('Email address')" :value="$email" required autocomplete="email" />
        <x-form.input name="password" type="password" :label="__('New password')" required autocomplete="new-password" autofocus />
        <x-form.input name="password_confirmation" type="password" :label="__('Confirm new password')" required autocomplete="new-password" />

        <x-form.button class="mt-1">{{ __('Reset password') }}</x-form.button>
    </form>
</x-layouts.guest>
