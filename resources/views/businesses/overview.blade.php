@php
    $notAdded = __('Not added yet');
    $details = [
        __('Account type') => $business->type->label(),
        __('Professional services') => $business->is_professional_services ? __('Yes') : __('No'),
        __('Financial year starts') => $financialYear[0]->translatedFormat('F'),
        __('CAC RC number') => $business->rc_number,
        __('Tax ID (TIN)') => $business->tin,
    ];
@endphp

<x-layouts.app :title="$greeting" :business="$business" :eyebrow="$today->translatedFormat('l, j F')">
    <x-slot:description>
        <span class="inline-flex flex-wrap items-center gap-2">
            {{ $business->name }}
            @if ($role)
                <span class="rounded-full bg-brand-50 dark:bg-brand-500/10 px-2 py-0.5 text-xs font-semibold text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">{{ $role->label() }}</span>
            @endif
        </span>
    </x-slot:description>

    @if ($isOwner)
        <x-slot:actions>
            <a href="{{ route('businesses.team', [$business, 'invite' => 1]) }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-3.5 text-sm font-semibold text-gray-800 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5">
                <x-icon name="user-plus" class="size-4 text-gray-500 dark:text-gray-400" />
                {{ __('Invite teammate') }}
            </a>
        </x-slot:actions>
    @endif

    <div @class(['grid items-start gap-6', 'lg:grid-cols-3' => $money !== null, 'lg:grid-cols-2' => $money === null])>
        @if ($money !== null)
            <div class="flex flex-col gap-6 lg:col-span-2">
                <x-turnover-card :summary="$money" :link="route('businesses.money', $business)" />

                {{-- Setting up the business is the owner's job, so only they see the checklist. --}}
                @if ($isOwner)
                    <x-setup-checklist :business="$business" :has-invited-team="$hasInvitedTeam" :has-bank-account="$hasBankAccount" />
                @endif
            </div>
        @endif

        <div @class(['flex flex-col gap-6' => $money !== null, 'contents' => $money === null])>
            <x-team-card :business="$business" :members="$members" :pending-invitation-count="$pendingInvitationCount" :can-manage="$isOwner" />

            <section class="rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <h2 class="px-5 pt-5 pb-2 text-base font-semibold text-gray-950 dark:text-white">{{ __('Business details') }}</h2>

                <dl class="flex flex-col px-2 pb-3">
                    @foreach ($details as $label => $value)
                        <div class="flex items-center justify-between gap-4 rounded-lg px-3 py-2">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                            <dd @class(['text-right text-sm', 'font-medium text-gray-950 dark:text-white' => filled($value), 'text-gray-400 dark:text-gray-500' => blank($value)])>
                                {{ filled($value) ? $value : $notAdded }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>

    <x-module-grid :business="$business" />
</x-layouts.app>
