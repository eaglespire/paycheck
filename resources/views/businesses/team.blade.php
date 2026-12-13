@use('App\Enums\BusinessRole')

@php
    $currentUser = auth()->user();
    $owner = $members->first(fn ($member) => $member->membership->role === BusinessRole::Owner);
    $roleCounts = collect(BusinessRole::cases())
        ->mapWithKeys(fn (BusinessRole $role) => [$role->value => $members->filter(fn ($member) => $member->membership->role === $role)->count()]);
    $roleColours = [
        BusinessRole::Owner->value => 'bg-brand-700 dark:bg-brand-600',
        BusinessRole::Staff->value => 'bg-brand-400',
        BusinessRole::Accountant->value => 'bg-amber-400',
    ];
    $searchIndex = $members->map(fn ($member) => mb_strtolower($member->name.' '.$member->email))->values();
    $expiredCount = $invitations->filter->isExpired()->count();
    $openInviteOnLoad = $canManageMembers && request()->boolean('invite');

    $subtleButton = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-gray-600 dark:text-gray-300 transition hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-950 dark:hover:text-white disabled:opacity-60';
    $dangerButton = 'inline-flex h-9 items-center rounded-lg bg-red-600 px-3 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60';
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 disabled:opacity-60';
    $tabClasses = 'inline-flex h-8 items-center gap-2 rounded-md px-3 text-sm font-semibold transition';
@endphp

<x-layouts.app :title="__('Team')" :business="$business" :eyebrow="$business->name">
    <x-slot:description>
        {{ $canManageMembers
            ? __('Invite your staff and accountant, and choose what each person can do.')
            : __('The people who can access :business.', ['business' => $business->name]) }}
    </x-slot:description>

    @if ($canManageMembers)
        <x-slot:actions>
            <button type="button" x-data @click="$dispatch('open-invite')" class="{{ $primaryButton }}">
                <x-icon name="user-plus" class="size-4" />
                {{ __('Invite someone') }}
            </button>
        </x-slot:actions>
    @endif

    <div
        x-data="{
            tab: 'members',
            search: '',
            inviting: @js($openInviteOnLoad),
            searchIndex: @js($searchIndex),
            matches(text) {
                return text.includes(this.search.trim().toLowerCase());
            },
            get visibleMembers() {
                return this.searchIndex.filter((text) => this.matches(text)).length;
            },
        }"
        @open-invite.window="inviting = true"
        @keydown.escape.window="inviting = false"
        class="flex flex-col gap-6"
    >
        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
            <x-stat-tile :label="__('Members')" icon="users">
                <div class="flex items-end justify-between gap-3">
                    <p class="text-3xl font-semibold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $members->count() }}</p>
                    <div class="flex -space-x-1.5">
                        @foreach ($members->take(5) as $member)
                            <x-avatar :user="$member" class="size-7! text-[0.6rem]!" />
                        @endforeach
                    </div>
                </div>
            </x-stat-tile>

            @if ($canManageMembers)
                <x-stat-tile :label="__('Pending invitations')" icon="envelope">
                    <div class="flex items-end justify-between gap-3">
                        <p class="text-3xl font-semibold tracking-tight text-gray-950 dark:text-white tabular-nums">{{ $invitations->count() }}</p>
                        @if ($expiredCount > 0)
                            <span class="rounded-full bg-amber-50 dark:bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-400 ring-1 ring-amber-200 dark:ring-amber-400/20">
                                {{ __(':count expired', ['count' => $expiredCount]) }}
                            </span>
                        @endif
                    </div>
                </x-stat-tile>
            @else
                <x-stat-tile :label="__('Your role')" icon="shield-check" class="max-sm:order-last max-sm:col-span-2">
                    <div>
                        <p class="text-xl font-semibold tracking-tight text-gray-950 dark:text-white">{{ $role?->label() }}</p>
                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">{{ $role?->description() }}</p>
                    </div>
                </x-stat-tile>
            @endif

            <x-stat-tile :label="__('Roles')" icon="briefcase" class="col-span-2 sm:col-span-1">
                <div class="flex flex-col gap-2.5">
                    <div class="flex h-2 gap-0.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                        @foreach ($roleCounts as $roleValue => $count)
                            @if ($count > 0)
                                <span class="{{ $roleColours[$roleValue] }}" style="flex: {{ $count }}"></span>
                            @endif
                        @endforeach
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1">
                        @foreach (BusinessRole::cases() as $roleOption)
                            <span class="flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-300">
                                <span class="size-2 rounded-full {{ $roleColours[$roleOption->value] }}"></span>
                                {{ $roleOption->label() }}
                                <span class="font-semibold text-gray-950 dark:text-white tabular-nums">{{ $roleCounts[$roleOption->value] }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            </x-stat-tile>
        </div>

        {{-- People --}}
        <section class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
            <div class="flex flex-col gap-3 border-b border-gray-100 dark:border-white/10 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                @if (! $canManageMembers)
                    <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                        {{ __('Members') }}
                        <span class="rounded-full bg-gray-100 dark:bg-white/10 px-2 py-0.5 text-xs font-semibold text-gray-600 dark:text-gray-300 tabular-nums">{{ $members->count() }}</span>
                    </h2>
                @else
                <div class="flex w-fit items-center gap-1 rounded-lg bg-gray-100 dark:bg-white/10 p-1" role="tablist">
                    <button type="button" role="tab" @click="tab = 'members'" :aria-selected="tab === 'members'"
                        :class="tab === 'members' ? 'bg-white dark:bg-gray-900 text-gray-950 dark:text-white shadow-xs ring-1 ring-gray-200 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white'"
                        class="{{ $tabClasses }}">
                        {{ __('Members') }}
                        <span class="rounded-full bg-gray-200/70 dark:bg-white/15 px-1.5 text-xs text-gray-600 dark:text-gray-300 tabular-nums">{{ $members->count() }}</span>
                    </button>
                    @if ($canManageMembers)
                        <button type="button" role="tab" @click="tab = 'invitations'" :aria-selected="tab === 'invitations'"
                            :class="tab === 'invitations' ? 'bg-white dark:bg-gray-900 text-gray-950 dark:text-white shadow-xs ring-1 ring-gray-200 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white'"
                            class="{{ $tabClasses }}">
                            {{ __('Invitations') }}
                            <span class="rounded-full bg-gray-200/70 dark:bg-white/15 px-1.5 text-xs text-gray-600 dark:text-gray-300 tabular-nums">{{ $invitations->count() }}</span>
                        </button>
                    @endif
                </div>
                @endif

                <label x-show="tab === 'members'" class="relative block sm:w-64">
                    <span class="sr-only">{{ __('Search members') }}</span>
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                    <input type="search" x-model="search" placeholder="{{ __('Search by name or email') }}"
                        class="block h-9 w-full rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 pr-3 pl-9 text-sm text-gray-950 dark:text-white shadow-xs transition placeholder:text-gray-400 dark:placeholder:text-gray-500 hover:border-gray-400 dark:hover:border-white/25 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 dark:focus:ring-brand-400/20 focus:outline-none">
                </label>
            </div>

            {{-- Members --}}
            <div x-show="tab === 'members'" role="tabpanel">
                <div class="hidden grid-cols-[minmax(0,1fr)_10rem_8rem_7.5rem] gap-4 border-b border-gray-100 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.03] px-5 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400 md:grid">
                    <span>{{ __('Member') }}</span>
                    <span>{{ __('Role') }}</span>
                    <span>{{ __('Joined') }}</span>
                    <span class="sr-only">{{ __('Actions') }}</span>
                </div>

                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($members as $index => $member)
                        @php
                            $memberRole = $member->membership->role;
                            $isYou = $member->is($currentUser);
                            $isOwner = $memberRole === BusinessRole::Owner;
                            $memberUrl = route('api.v1.businesses.members.update', [$business, $member]);
                            $joinedAt = $member->membership->created_at;
                        @endphp

                        <li x-show="matches(searchIndex[{{ $index }}])" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-3 px-5 py-3.5 md:grid-cols-[minmax(0,1fr)_10rem_8rem_7.5rem]">
                            {{-- Member --}}
                            <div class="flex min-w-0 items-center gap-3">
                                <x-avatar :user="$member" />
                                <div class="min-w-0">
                                    <p class="flex items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
                                        <span class="truncate">{{ $member->name }}</span>
                                        @if ($isYou)
                                            <span class="shrink-0 rounded-full bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 text-[0.7rem] font-semibold text-gray-500 dark:text-gray-400">{{ __('You') }}</span>
                                        @endif
                                    </p>
                                    <p class="truncate text-sm text-gray-500 dark:text-gray-400">{{ $member->email }}</p>
                                </div>
                            </div>

                            {{-- Role --}}
                            <div class="max-md:col-start-1 max-md:row-start-2 max-md:pl-12">
                                @if ($canManageMembers && ! $isOwner)
                                    <div x-data="apiAction({ url: @js($memberUrl), method: 'PATCH', flash: @js(__('Role updated for :name.', ['name' => $member->name])) })">
                                        <label for="role-{{ $member->ulid }}" class="sr-only">{{ __('Role for :name', ['name' => $member->name]) }}</label>
                                        <div class="relative w-36">
                                            <select
                                                id="role-{{ $member->ulid }}"
                                                @change="run({ role: $el.value }).then((saved) => saved || ($el.value = @js($memberRole->value)))"
                                                :disabled="busy"
                                                class="h-9 w-full appearance-none rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 pr-9 pl-3 text-sm font-medium text-gray-800 dark:text-gray-200 shadow-xs transition hover:border-gray-400 dark:hover:border-white/25 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 dark:focus:ring-brand-400/20 focus:outline-none disabled:opacity-60"
                                            >
                                                @foreach ($assignableRoles as $assignableRole)
                                                    <option value="{{ $assignableRole->value }}" @selected($assignableRole === $memberRole)>{{ $assignableRole->label() }}</option>
                                                @endforeach
                                            </select>
                                            <x-icon name="chevron-up-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                                        </div>
                                        <p x-cloak x-show="error" x-text="error" class="mt-1.5 text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                    </div>
                                @else
                                    <span @class([
                                        'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1',
                                        'bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-brand-600/15 dark:ring-brand-400/20' => $isOwner,
                                        'bg-gray-50 dark:bg-white/5 text-gray-600 dark:text-gray-300 ring-gray-200 dark:ring-white/10' => ! $isOwner,
                                    ])>
                                        <span class="size-1.5 rounded-full {{ $roleColours[$memberRole->value] }}"></span>
                                        {{ $memberRole->label() }}
                                    </span>
                                @endif
                            </div>

                            {{-- Joined --}}
                            <p class="hidden text-sm text-gray-500 dark:text-gray-400 md:block" @if ($joinedAt) title="{{ $joinedAt->translatedFormat('j F Y') }}" @endif>
                                {{ $joinedAt?->diffForHumans() ?? '—' }}
                            </p>

                            {{-- Actions --}}
                            <div class="flex justify-end max-md:col-start-2 max-md:row-span-2 max-md:row-start-1">
                                @if ($canManageMembers && ! $isOwner)
                                    <div x-data="apiAction({ url: @js($memberUrl), method: 'DELETE', confirm: true, flash: @js(__(':name was removed from the team.', ['name' => $member->name])) })" class="flex flex-col items-end">
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" x-show="! confirming" @click="run()" class="{{ $subtleButton }} hover:text-red-600!">{{ __('Remove') }}</button>
                                            <template x-if="confirming">
                                                <span class="flex items-center gap-1.5">
                                                    <button type="button" @click="cancel()" class="{{ $subtleButton }}">{{ __('Cancel') }}</button>
                                                    <button type="button" @click="run()" :disabled="busy" class="{{ $dangerButton }}">{{ __('Remove') }}</button>
                                                </span>
                                            </template>
                                        </div>
                                        <p x-cloak x-show="error" x-text="error" class="mt-1.5 text-right text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                    </div>
                                @elseif ($isYou && ! $isOwner)
                                    <div x-data="{ leaving: false }" @keydown.escape.window="leaving = false">
                                        <button type="button" @click="leaving = true" class="{{ $subtleButton }} hover:text-red-600!">{{ __('Leave') }}</button>

                                        <x-dialog show="leaving" :label="__('Leave :business', ['business' => $business->name])">
                                            <form
                                                x-data="apiForm({
                                                    url: @js($memberUrl),
                                                    method: 'DELETE',
                                                    fields: { password: '' },
                                                    redirect: @js(route('dashboard')),
                                                    flash: @js(__('You left :business.', ['business' => $business->name])),
                                                })"
                                                x-init="$watch('leaving', (open) => open ? $nextTick(() => $refs.leavePassword.focus()) : (form.password = '', errors = {}))"
                                                @submit.prevent="submit"
                                                novalidate
                                            >
                                                <div class="flex flex-col gap-5 p-6">
                                                    <div class="flex items-start gap-4">
                                                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 ring-1 ring-red-100 dark:ring-red-400/20">
                                                            <x-icon name="logout" class="size-5" />
                                                        </span>
                                                        <div class="flex flex-col gap-1">
                                                            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Leave :business?', ['business' => $business->name]) }}</h2>
                                                            <p class="text-sm leading-relaxed text-gray-500 dark:text-gray-400">{{ __('You’ll lose access straight away. To come back, the owner will need to invite you again.') }}</p>
                                                        </div>
                                                    </div>

                                                    <x-form.input name="password" type="password" model="form.password" :label="__('Enter your password to confirm')" autocomplete="current-password" x-ref="leavePassword" />
                                                    <p x-cloak x-show="message" x-text="message" class="-mt-3 text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                                </div>

                                                <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                                                    <button type="button" @click="leaving = false" class="{{ $secondaryButton }}">{{ __('Stay') }}</button>
                                                    <button type="submit" :disabled="submitting" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-red-600 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60">
                                                        <span x-text="submitting ? @js(__('Leaving…')) : @js(__('Leave business'))">{{ __('Leave business') }}</span>
                                                    </button>
                                                </div>
                                            </form>
                                        </x-dialog>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div x-cloak x-show="visibleMembers === 0" class="flex flex-col items-center gap-1 px-5 py-12 text-center">
                    <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('No one matches your search') }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Try a different name or email address.') }}</p>
                </div>
            </div>

            {{-- Invitations --}}
            @if ($canManageMembers)
                <div x-cloak x-show="tab === 'invitations'" role="tabpanel">
                    @if ($invitations->isEmpty())
                        <div class="flex flex-col items-center gap-3 px-5 py-14 text-center">
                            <span class="grid size-12 place-items-center rounded-full bg-gray-50 dark:bg-white/5 text-gray-400 dark:text-gray-500 ring-1 ring-gray-200 dark:ring-white/10">
                                <x-icon name="envelope" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('No pending invitations') }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('People you invite show up here until they accept.') }}</p>
                            </div>
                            <button type="button" @click="inviting = true" class="{{ $secondaryButton }} mt-1">
                                <x-icon name="user-plus" class="size-4 text-gray-500 dark:text-gray-400" />
                                {{ __('Invite someone') }}
                            </button>
                        </div>
                    @else
                        <div class="hidden grid-cols-[minmax(0,1fr)_10rem_8rem_12rem] gap-4 border-b border-gray-100 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.03] px-5 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400 md:grid">
                            <span>{{ __('Email') }}</span>
                            <span>{{ __('Role') }}</span>
                            <span>{{ __('Status') }}</span>
                            <span class="sr-only">{{ __('Actions') }}</span>
                        </div>

                        <ul class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($invitations as $invitation)
                                <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-5 py-3.5 md:grid-cols-[minmax(0,1fr)_10rem_8rem_12rem]">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gray-50 dark:bg-white/5 text-gray-400 dark:text-gray-500 ring-1 ring-gray-200 dark:ring-white/10">
                                            <x-icon name="envelope" class="size-[1.1rem]" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $invitation->email }}</p>
                                            <p class="text-sm text-gray-500 dark:text-gray-400 md:hidden">{{ $invitation->role->label() }}</p>
                                        </div>
                                    </div>

                                    <p class="hidden text-sm text-gray-700 dark:text-gray-200 md:block">{{ $invitation->role->label() }}</p>

                                    <div class="max-md:col-start-1 max-md:pl-12">
                                        @if ($invitation->isExpired())
                                            <span class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1 text-xs font-semibold text-amber-700 dark:text-amber-400 ring-1 ring-amber-200 dark:ring-amber-400/20">{{ __('Expired') }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 dark:bg-white/5 px-2.5 py-1 text-xs font-semibold text-gray-600 dark:text-gray-300 ring-1 ring-gray-200 dark:ring-white/10" title="{{ __('Expires :date', ['date' => $invitation->expires_at->translatedFormat('j F Y')]) }}">
                                                <x-icon name="clock" class="size-3.5 text-gray-400 dark:text-gray-500" />
                                                {{ __(':time left', ['time' => $invitation->expires_at->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE, short: true)]) }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex items-center justify-end gap-1 max-md:col-start-2 max-md:row-span-2 max-md:row-start-1">
                                        <div x-data="apiAction({ url: @js(route('api.v1.businesses.invitations.resend', [$business, $invitation])), flash: @js(__('Invitation sent again to :email.', ['email' => $invitation->email])) })" class="flex flex-col items-end">
                                            <button type="button" @click="run()" :disabled="busy" class="{{ $subtleButton }}">
                                                <x-icon name="arrow-path" class="size-4" x-bind:class="busy && 'animate-spin'" />
                                                {{ __('Resend') }}
                                            </button>
                                            <p x-cloak x-show="error" x-text="error" class="text-right text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                        </div>

                                        <div x-data="apiAction({ url: @js(route('api.v1.businesses.invitations.destroy', [$business, $invitation])), method: 'DELETE', confirm: true, flash: @js(__('Invitation to :email cancelled.', ['email' => $invitation->email])) })" class="flex flex-col items-end">
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" x-show="! confirming" @click="run()" class="{{ $subtleButton }} hover:text-red-600!">{{ __('Cancel') }}</button>
                                                <template x-if="confirming">
                                                    <span class="flex items-center gap-1.5">
                                                        <button type="button" @click="cancel()" class="{{ $subtleButton }}">{{ __('Keep') }}</button>
                                                        <button type="button" @click="run()" :disabled="busy" class="{{ $dangerButton }}">{{ __('Cancel it') }}</button>
                                                    </span>
                                                </template>
                                            </div>
                                            <p x-cloak x-show="error" x-text="error" class="text-right text-sm text-red-600 dark:text-red-400" role="alert"></p>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </section>

        {{-- Accounting firm --}}
        @if ($practice)
            <section x-data="{ removingPractice: false }" @keydown.escape.window="removingPractice = false" class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <div class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-400 ring-1 ring-amber-600/15 dark:ring-amber-400/20">
                            <x-icon name="briefcase" class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Accounting firm') }}</p>
                            <h2 class="truncate text-base font-semibold text-gray-950 dark:text-white">{{ $practice->name }}</h2>
                        </div>
                    </div>

                    @if ($canRemovePractice)
                        <button type="button" @click="removingPractice = true" class="{{ $subtleButton }} self-start hover:text-red-600! sm:self-auto">{{ __('Remove firm') }}</button>
                    @endif
                </div>

                <div class="border-t border-gray-100 dark:border-white/10 px-5 py-4">
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        {{ trans_choice(
                            '{1} :count person at :practice can work here as your accountant.|[2,*] :count people at :practice can work here as your accountants.',
                            $practiceMembers->count(),
                            ['practice' => $practice->name],
                        ) }}
                        @if ($business->practice_linked_at)
                            <span class="text-gray-500 dark:text-gray-400">{{ __('Since :date.', ['date' => $business->practice_linked_at->setTimezone(config('app.display_timezone'))->translatedFormat('j F Y')]) }}</span>
                        @endif
                    </p>

                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($practiceMembers as $practiceMember)
                            <li class="flex items-center gap-2 rounded-full bg-gray-50 dark:bg-white/5 py-1 pr-3 pl-1 ring-1 ring-gray-200 dark:ring-white/10">
                                <x-avatar :user="$practiceMember" class="size-6! text-[0.55rem]!" />
                                <span class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $practiceMember->name }}</span>
                                @if ($practiceMember->is($currentUser))
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ __('(you)') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if ($canRemovePractice)
                    <x-dialog show="removingPractice" :label="__('Remove :practice', ['practice' => $practice->name])">
                        <form
                            x-data="apiForm({
                                url: @js(route('api.v1.businesses.practice.destroy', $business)),
                                method: 'DELETE',
                                fields: { password: '' },
                                flash: @js(__(':practice no longer has access.', ['practice' => $practice->name])),
                            })"
                            x-init="$watch('removingPractice', (open) => open ? $nextTick(() => $refs.practicePassword.focus()) : (form.password = '', errors = {}, message = ''))"
                            @submit.prevent="submit"
                            novalidate
                        >
                            <div class="flex flex-col gap-5 p-6">
                                <div class="flex items-start gap-4">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 ring-1 ring-red-100 dark:ring-red-400/20">
                                        <x-icon name="briefcase" class="size-5" />
                                    </span>
                                    <div class="flex flex-col gap-1">
                                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Remove :practice?', ['practice' => $practice->name]) }}</h2>
                                        <p class="text-sm leading-relaxed text-gray-500 dark:text-gray-400">
                                            {{ __('Their people lose access straight away, and this business is no longer covered by their plan. Anyone you invited yourself keeps their access.') }}
                                        </p>
                                    </div>
                                </div>

                                <x-form.input name="password" type="password" model="form.password" :label="__('Enter your password to confirm')" autocomplete="current-password" x-ref="practicePassword" />
                                <p x-cloak x-show="message" x-text="message" class="-mt-3 text-sm text-red-600 dark:text-red-400" role="alert"></p>
                            </div>

                            <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                                <button type="button" @click="removingPractice = false" class="{{ $secondaryButton }}">{{ __('Keep firm') }}</button>
                                <button type="submit" :disabled="submitting" class="{{ $dangerButton }} h-10! px-4!">
                                    <span x-text="submitting ? @js(__('Removing…')) : @js(__('Remove firm'))">{{ __('Remove firm') }}</span>
                                </button>
                            </div>
                        </form>
                    </x-dialog>
                @endif
            </section>
        @endif

        @if (! $canManageMembers && $owner)
            <div class="flex items-start gap-3 rounded-2xl bg-gray-50 dark:bg-white/5 px-5 py-4 ring-1 ring-gray-200/70 dark:ring-white/10">
                <x-icon name="information-circle" class="mt-px size-5 text-gray-400 dark:text-gray-500" />
                <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('Need someone added or a role changed? Ask :name, the owner, to invite them.', ['name' => $owner->name]) }}</p>
            </div>
        @endif

        {{-- Invite dialog --}}
        @if ($canManageMembers)
            <x-dialog show="inviting" :label="__('Invite someone')" class="max-w-lg!">
                <form
                    x-data="apiForm({
                        url: @js(route('api.v1.businesses.invitations.store', $business)),
                        fields: { email: '', role: @js(BusinessRole::Staff->value) },
                        flash: @js(__('Invitation sent to :email.')),
                    })"
                    x-init="$watch('inviting', (open) => open && $nextTick(() => $refs.inviteEmail.focus())); inviting && $nextTick(() => $refs.inviteEmail.focus())"
                    @submit.prevent="submit"
                    novalidate
                >
                    <div class="flex items-start justify-between gap-4 px-6 pt-6">
                        <div class="flex items-start gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                                <x-icon name="user-plus" class="size-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Invite someone to :business', ['business' => $business->name]) }}</h2>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('They’ll get an email with a link to join. It expires in :days days.', ['days' => config('businesses.invitations.expire_after_days')]) }}</p>
                            </div>
                        </div>
                        <button type="button" @click="inviting = false" class="-mt-1 -mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-600 dark:hover:text-gray-200">
                            <x-icon name="x-mark" class="size-4" />
                            <span class="sr-only">{{ __('Close') }}</span>
                        </button>
                    </div>

                    <div class="flex flex-col gap-5 px-6 py-6">
                        <x-form.input name="email" type="email" model="form.email" :label="__('Email address')" placeholder="name@business.com" autocomplete="off" x-ref="inviteEmail" />

                        <div class="flex flex-col gap-2">
                            <span id="invite-role-label" class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Role') }}</span>

                            <div role="radiogroup" aria-labelledby="invite-role-label" class="grid gap-2 sm:grid-cols-2">
                                @foreach ($assignableRoles as $assignableRole)
                                    <button
                                        type="button"
                                        role="radio"
                                        :aria-checked="form.role === @js($assignableRole->value)"
                                        @click="form.role = @js($assignableRole->value)"
                                        :class="form.role === @js($assignableRole->value)
                                            ? 'ring-2 ring-brand-600 bg-brand-50/50 dark:bg-brand-500/10'
                                            : 'ring-1 ring-gray-200 dark:ring-white/10 hover:ring-gray-300 dark:hover:ring-white/25'"
                                        class="flex items-start gap-3 rounded-xl p-3.5 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        <span
                                            :class="form.role === @js($assignableRole->value) ? 'border-brand-700 bg-brand-700 dark:bg-brand-600' : 'border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900'"
                                            class="mt-0.5 grid size-4 shrink-0 place-items-center rounded-full border transition"
                                        >
                                            <span x-show="form.role === @js($assignableRole->value)" class="size-1.5 rounded-full bg-white dark:bg-gray-900"></span>
                                        </span>
                                        <span class="flex flex-col gap-0.5">
                                            <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $assignableRole->label() }}</span>
                                            <span class="text-sm leading-snug text-gray-500 dark:text-gray-400">{{ $assignableRole->description() }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            <p x-cloak x-show="hasError('role')" x-text="errors.role" class="text-sm text-red-600 dark:text-red-400"></p>
                        </div>

                        <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="inviting = false" class="{{ $secondaryButton }}">{{ __('Cancel') }}</button>
                        <button type="submit" :disabled="submitting" class="{{ $primaryButton }}">
                            <svg x-cloak x-show="submitting" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                            </svg>
                            <x-icon x-show="! submitting" name="paper-airplane" class="size-4" />
                            <span x-text="submitting ? @js(__('Sending…')) : @js(__('Send invitation'))">{{ __('Send invitation') }}</span>
                        </button>
                    </div>
                </form>
            </x-dialog>
        @endif
    </div>
</x-layouts.app>
