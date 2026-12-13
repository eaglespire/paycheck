@props(['business' => null, 'hasInvitedTeam' => false, 'hasBankAccount' => false])

@php
    $steps = [
        [
            'icon' => 'envelope',
            'title' => __('Verify your email'),
            'description' => __('Your account is secured.'),
            'done' => true,
        ],
        [
            'icon' => 'building-office',
            'title' => __('Add your business'),
            'description' => $business ? __(':name is set up.', ['name' => $business->name]) : __('Your business name, type and registration details.'),
            'done' => $business !== null,
            'href' => route('businesses.create'),
            'action' => __('Add business'),
        ],
        [
            'icon' => 'users',
            'title' => __('Invite your team'),
            'description' => $hasInvitedTeam ? __('Your team is on its way.') : __('Bring in staff to confirm payments, or your accountant.'),
            'done' => $hasInvitedTeam,
            'href' => $business ? route('businesses.team', [$business, 'invite' => 1]) : null,
            'action' => __('Invite'),
        ],
        [
            'icon' => 'building-library',
            'title' => __('Add a bank account'),
            'description' => $hasBankAccount ? __('Your account is ready for statements.') : __('The account your customers pay into.'),
            'done' => $hasBankAccount,
            'href' => $business ? route('businesses.bank-accounts', [$business, 'add' => 1]) : null,
            'action' => __('Add account'),
        ],
        [
            'icon' => 'arrow-up-tray',
            'title' => __('Upload your first statement'),
            'description' => __('We turn it into clean, categorised records.'),
            'done' => false,
        ],
    ];

    $completedSteps = collect($steps)->where('done', true)->count();
    $totalSteps = count($steps);
    $currentIndex = collect($steps)->search(fn (array $step) => ! $step['done']);
    $circumference = 2 * M_PI * 15.5;
@endphp

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10']) }}>
    <div class="flex items-center gap-4 border-b border-gray-100 dark:border-white/10 px-6 py-5">
        <div class="relative grid size-12 shrink-0 place-items-center" role="progressbar" aria-label="{{ __('Setup progress') }}" aria-valuemin="0" aria-valuemax="{{ $totalSteps }}" aria-valuenow="{{ $completedSteps }}">
            <svg viewBox="0 0 36 36" class="absolute inset-0 -rotate-90" aria-hidden="true">
                <circle cx="18" cy="18" r="15.5" fill="none" stroke-width="3" class="stroke-gray-100 dark:stroke-white/10" />
                <circle cx="18" cy="18" r="15.5" fill="none" stroke-width="3" stroke-linecap="round" class="stroke-brand-600 dark:stroke-brand-400"
                    stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $circumference * (1 - $completedSteps / $totalSteps) }}" />
            </svg>
            <span class="text-xs font-semibold text-gray-950 dark:text-white tabular-nums">{{ $completedSteps }}/{{ $totalSteps }}</span>
        </div>

        <div>
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Get set up') }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('A few quick steps before you start verifying payments.') }}</p>
        </div>
    </div>

    <ol class="divide-y divide-gray-100 dark:divide-white/5">
        @foreach ($steps as $index => $step)
            <x-setup-step
                :state="$step['done'] ? 'done' : ($index === $currentIndex ? 'current' : 'upcoming')"
                :icon="$step['icon']"
                :title="$step['title']"
                :description="$step['description']"
                :href="$step['href'] ?? null"
                :action="$step['action'] ?? null"
            />
        @endforeach
    </ol>
</section>
