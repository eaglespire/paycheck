@props(['business', 'members', 'pendingInvitationCount' => 0, 'canManage' => false])

@php
    $shownMembers = $members->take(4);
    $hiddenCount = $members->count() - $shownMembers->count();
    $teamUrl = route('businesses.team', $business);
@endphp

<section {{ $attributes->merge(['class' => 'flex flex-col rounded-2xl bg-white shadow-xs ring-1 ring-gray-200']) }}>
    <div class="flex items-center justify-between gap-3 px-5 pt-5">
        <h2 class="text-base font-semibold text-gray-950">{{ __('Team') }}</h2>
        <a href="{{ $teamUrl }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:text-brand-800">
            {{ $canManage ? __('Manage') : __('View all') }}
            <x-icon name="chevron-right" class="size-3.5" stroke-width="2" />
        </a>
    </div>

    <div class="flex items-center gap-3 px-5 pt-4 pb-1">
        <div class="flex -space-x-1.5">
            @foreach ($shownMembers as $member)
                <x-avatar :user="$member" class="size-8!" />
            @endforeach
        </div>
        <p class="text-sm text-gray-500">
            {{ trans_choice(':count member|:count members', $members->count()) }}
            @if ($pendingInvitationCount > 0)
                <span class="text-gray-300">·</span>
                <span class="font-medium text-amber-700">{{ trans_choice(':count invite pending|:count invites pending', $pendingInvitationCount) }}</span>
            @endif
        </p>
    </div>

    <ul class="flex flex-col px-2 py-2">
        @foreach ($shownMembers as $member)
            <li class="flex items-center gap-3 rounded-lg px-3 py-2">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-gray-950">{{ $member->name }}</p>
                </div>
                <span class="shrink-0 text-xs font-medium text-gray-500">{{ $member->membership->role->label() }}</span>
            </li>
        @endforeach

        @if ($hiddenCount > 0)
            <li class="px-3 py-1.5 text-sm text-gray-500">{{ __('and :count more', ['count' => $hiddenCount]) }}</li>
        @endif
    </ul>

    @if ($canManage && $members->count() === 1 && $pendingInvitationCount === 0)
        <div class="mx-5 mb-5 flex flex-col gap-3 rounded-xl bg-gray-50 p-4 ring-1 ring-gray-100">
            <p class="text-sm text-gray-600">{{ __('Add staff to confirm payments, or give your accountant access to your records.') }}</p>
            <a href="{{ route('businesses.team', [$business, 'invite' => 1]) }}" class="inline-flex h-9 w-fit items-center gap-1.5 rounded-lg bg-white px-3 text-sm font-semibold text-gray-800 shadow-xs ring-1 ring-gray-300 transition hover:bg-gray-50">
                <x-icon name="user-plus" class="size-4 text-gray-500" />
                {{ __('Invite someone') }}
            </a>
        </div>
    @endif
</section>
