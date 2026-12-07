<x-layouts.guest :title="__('Choose a new password')">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <x-form.input name="email" type="email" :label="__('Email address')" :value="$email" required autocomplete="email" />
        <x-form.input name="password" type="password" :label="__('New password')" required autocomplete="new-password" autofocus />
        <x-form.input name="password_confirmation" type="password" :label="__('Confirm new password')" required autocomplete="new-password" />

        <x-form.button>{{ __('Reset password') }}</x-form.button>
    </form>
</x-layouts.guest>
