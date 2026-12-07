<x-layouts.guest :title="__('Confirm your password')" :description="__('This is a protected area. Please confirm your password to continue.')">
    <form method="POST" action="{{ route('password.confirm') }}" class="flex flex-col gap-5">
        @csrf

        <x-form.input name="password" type="password" :label="__('Password')" required autocomplete="current-password" autofocus>
            <x-slot:corner>
                <x-text-link href="{{ route('password.request') }}">{{ __('Forgot password?') }}</x-text-link>
            </x-slot:corner>
        </x-form.input>

        <x-form.button class="mt-1">{{ __('Continue') }}</x-form.button>
    </form>
</x-layouts.guest>
