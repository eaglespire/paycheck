@php
    $business = $invitation->business;
    $primaryButton = 'inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-[0.95rem] font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 focus-visible:ring-4 focus-visible:ring-brand-600/25 focus-visible:outline-none';
    $secondaryButton = 'inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-[0.95rem] font-semibold text-gray-800 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5 focus-visible:ring-4 focus-visible:ring-brand-600/25 focus-visible:outline-none';
    $description = $invitation->inviter
        ? __(':inviter has invited you to work together on :app.', ['inviter' => $invitation->inviter->name, 'app' => config('app.name')])
        : __('You’ve been invited to work together on :app.', ['app' => config('app.name')]);
@endphp

<x-layouts.guest :title="__('Join :business', ['business' => $business->name])" :description="$description">
    <div class="flex flex-col gap-6">
        <div class="flex items-center gap-4 rounded-xl bg-gray-50 dark:bg-white/5 p-4 ring-1 ring-gray-200 dark:ring-white/10">
            <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-brand-700 dark:bg-brand-600 text-white shadow-xs">
                <x-icon name="building-office" class="size-5" />
            </span>
            <div class="min-w-0">
                <p class="truncate font-semibold text-gray-950 dark:text-white">{{ $business->name }}</p>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('You’ll join as :role', ['role' => $invitation->role->label()]) }}</p>
            </div>
        </div>

        @if ($user === null)
            <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                {{ __('This invitation was sent to') }} <span class="font-semibold text-gray-950 dark:text-white">{{ $invitation->email }}</span>.
                {{ __('Create an account with that address, or log in if you already have one.') }}
            </p>

            <div class="flex flex-col gap-3">
                <a href="{{ route('register', ['email' => $invitation->email]) }}" class="{{ $primaryButton }}">{{ __('Create account') }}</a>
                <a href="{{ route('login') }}" class="{{ $secondaryButton }}">{{ __('Log in') }}</a>
            </div>
        @elseif (! $isForUser)
            <div class="flex gap-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 p-4 text-sm text-amber-900 dark:text-amber-200 ring-1 ring-amber-200 dark:ring-amber-400/20" role="alert">
                <x-icon name="exclamation-circle" class="size-5 text-amber-600 dark:text-amber-400" />
                <p class="leading-relaxed">
                    {{ __('You’re logged in as :current, but this invitation was sent to :invited. Log out, then open the invitation link again.', ['current' => $user->email, 'invited' => $invitation->email]) }}
                </p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ $secondaryButton }}">
                    <x-icon name="logout" class="size-4" />
                    {{ __('Log out') }}
                </button>
            </form>
        @elseif ($isAlreadyMember)
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('You’re already a member of :business.', ['business' => $business->name]) }}</p>

            <a href="{{ route('businesses.overview', $business) }}" class="{{ $primaryButton }}">
                {{ __('Go to :business', ['business' => $business->name]) }}
                <x-icon name="arrow-right" class="size-4" />
            </a>
        @else
            <form
                x-data="apiForm({
                    url: @js(route('api.v1.invitations.accept')),
                    fields: { token: @js($token) },
                    redirect: @js(url('/b/__ID__')),
                    flash: @js(__('Welcome to :business.', ['business' => $business->name])),
                })"
                @submit.prevent="submit"
                class="flex flex-col gap-4"
            >
                <x-form.button x-bind:disabled="submitting">
                    <svg x-cloak x-show="submitting" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                    </svg>
                    <span x-text="submitting ? @js(__('Joining…')) : @js(__('Accept invitation'))">{{ __('Accept invitation') }}</span>
                </x-form.button>

                <p x-cloak x-show="errors.token || message" x-text="errors.token || message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
            </form>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ __('Signed in as :email.', ['email' => $user->email]) }}
            </p>
        @endif
    </div>
</x-layouts.guest>
