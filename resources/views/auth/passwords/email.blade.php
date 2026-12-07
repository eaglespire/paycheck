<x-layouts.guest :title="__('Reset your password')" :description="__('Enter the email you signed up with and we will send you a link to choose a new password.')">
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5">
        @csrf

        <x-status :message="session('status')" />

        <x-form.input name="email" type="email" :label="__('Email address')" placeholder="you@business.com" required autocomplete="email" autofocus />

        <x-form.button class="mt-1">{{ __('Send reset link') }}</x-form.button>
    </form>

    <x-slot:footer>
        {{ __('Remembered it?') }}
        <x-text-link href="{{ route('login') }}">{{ __('Back to log in') }}</x-text-link>
    </x-slot:footer>
</x-layouts.guest>
