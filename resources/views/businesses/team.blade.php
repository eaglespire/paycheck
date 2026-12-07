@use('App\Enums\BusinessRole')

@php
    $currentUser = auth()->user();
    $owner = $members->first(fn ($member) => $member->membership->role === BusinessRole::Owner);
    $subtleButton = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-100 hover:text-gray-950 disabled:opacity-60';
    $dangerButton = 'inline-flex h-9 items-center rounded-lg bg-red-600 px-3 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60';
@endphp

<x-layouts.app :title="__('Team')" :business="$business">
    <x-slot:description>
        {{ $canManageMembers
            ? __('Invite your staff and accountant, and choose what each person can do.')
            : __('The people who can access :business.', ['business' => $business->name]) }}
    </x-slot:description>

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <div class="flex flex-col gap-6 xl:col-span-2">
            {{-- Members --}}
            <section class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200">
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-6 py-5">
                    <h2 class="text-base font-semibold text-gray-950">{{ __('Members') }}</h2>
                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 tabular-nums">{{ $members->count() }}</span>
                </div>

                <ul class="divide-y divide-gray-100">
                    @foreach ($members as $member)
                        @php
                            $memberRole = $member->membership->role;
                            $isYou = $member->is($currentUser);
                            $isOwner = $memberRole === BusinessRole::Owner;
                            $memberUrl = route('api.v1.businesses.members.update', [$business, $member]);
                        @endphp

                        <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-6 py-4">
                            <x-avatar :user="$member" />

                            <div class="min-w-0 flex-1">
                                <p class="flex items-center gap-2 text-sm font-semibold text-gray-950">
                                    <span class="truncate">{{ $member->name }}</span>
                                    @if ($isYou)
                                        <span class="shrink-0 rounded-full bg-gray-100 px-1.5 py-0.5 text-[0.7rem] font-semibold text-gray-500">{{ __('You') }}</span>
                                    @endif
                                </p>
                                <p class="truncate text-sm text-gray-500">{{ $member->email }}</p>
                            </div>

                            <div class="{{ $isOwner || ! ($canManageMembers || $isYou) ? 'flex items-center' : 'flex flex-wrap items-center justify-end gap-2 max-sm:basis-full max-sm:justify-start max-sm:pl-13' }}">
                                @if ($canManageMembers && ! $isOwner)
                                    <div x-data="apiAction({ url: @js($memberUrl), method: 'PATCH', flash: @js(__('Role updated for :name.', ['name' => $member->name])) })" class="contents">
                                        <label for="role-{{ $member->ulid }}" class="sr-only">{{ __('Role for :name', ['name' => $member->name]) }}</label>
                                        <div class="relative">
                                            <select
                                                id="role-{{ $member->ulid }}"
                                                @change="run({ role: $el.value }).then((saved) => saved || ($el.value = @js($memberRole->value)))"
                                                :disabled="busy"
                                                class="h-9 appearance-none rounded-lg border border-gray-300 bg-white pr-9 pl-3 text-sm font-medium text-gray-800 shadow-xs transition hover:border-gray-400 focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 focus:outline-none disabled:opacity-60"
                                            >
                                                @foreach ($assignableRoles as $assignableRole)
                                                    <option value="{{ $assignableRole->value }}" @selected($assignableRole === $memberRole)>{{ $assignableRole->label() }}</option>
                                                @endforeach
                                            </select>
                                            <x-icon name="chevron-up-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-gray-400" />
                                        </div>
                                        <p x-cloak x-show="error" x-text="error" class="order-last basis-full text-right text-sm text-red-600 max-sm:text-left" role="alert"></p>
                                    </div>

                                    <div x-data="apiAction({ url: @js($memberUrl), method: 'DELETE', confirm: true, flash: @js(__(':name was removed from the team.', ['name' => $member->name])) })" class="contents">
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" x-show="! confirming" @click="run()" class="{{ $subtleButton }} hover:text-red-600!">{{ __('Remove') }}</button>
                                            <template x-if="confirming">
                                                <span class="flex items-center gap-1.5">
                                                    <button type="button" @click="cancel()" class="{{ $subtleButton }}">{{ __('Cancel') }}</button>
                                                    <button type="button" @click="run()" :disabled="busy" class="{{ $dangerButton }}">{{ __('Remove') }}</button>
                                                </span>
                                            </template>
                                        </div>
                                        <p x-cloak x-show="error" x-text="error" class="order-last basis-full text-right text-sm text-red-600 max-sm:text-left" role="alert"></p>
                                    </div>
                                @else
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold ring-1',
                                        'bg-brand-50 text-brand-700 ring-brand-600/15' => $isOwner,
                                        'bg-gray-50 text-gray-600 ring-gray-200' => ! $isOwner,
                                    ])>{{ $memberRole->label() }}</span>

                                    @if ($isYou && ! $isOwner)
                                        <div x-data="{ leaving: false }" class="contents" @keydown.escape.window="leaving = false">
                                            <button type="button" @click="leaving = true" class="{{ $subtleButton }} hover:text-red-600!">{{ __('Leave') }}</button>

                                            <template x-teleport="body">
                                                <div x-cloak x-show="leaving" class="fixed inset-0 z-40 flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="leave-title">
                                                    <div x-show="leaving" x-transition.opacity class="absolute inset-0 bg-gray-950/40 backdrop-blur-[2px]" @click="leaving = false"></div>

                                                    <form
                                                        x-show="leaving"
                                                        x-transition:enter="transition duration-200 ease-out"
                                                        x-transition:enter-start="translate-y-2 opacity-0 sm:scale-95"
                                                        x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                                                        x-data="apiForm({
                                                            url: @js($memberUrl),
                                                            method: 'DELETE',
                                                            fields: { password: '' },
                                                            redirect: @js(route('dashboard')),
                                                            flash: @js(__('You left :business.', ['business' => $business->name])),
                                                        })"
                                                        x-init="$watch('leaving', (open) => open ? $nextTick(() => $refs.leavePassword.focus()) : (form.password = '', errors = {}))"
                                                        @submit.prevent="submit"
                                                        class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-gray-200"
                                                        novalidate
                                                    >
                                                        <div class="flex flex-col gap-5 p-6">
                                                            <div class="flex items-start gap-4">
                                                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-red-50 text-red-600 ring-1 ring-red-100">
                                                                    <x-icon name="logout" class="size-5" />
                                                                </span>
                                                                <div class="flex flex-col gap-1">
                                                                    <h2 id="leave-title" class="text-base font-semibold text-gray-950">{{ __('Leave :business?', ['business' => $business->name]) }}</h2>
                                                                    <p class="text-sm leading-relaxed text-gray-500">{{ __('You’ll lose access straight away. To come back, the owner will need to invite you again.') }}</p>
                                                                </div>
                                                            </div>

                                                            <x-form.input name="password" type="password" model="form.password" :label="__('Enter your password to confirm')" autocomplete="current-password" x-ref="leavePassword" />
                                                            <p x-cloak x-show="message" x-text="message" class="-mt-3 text-sm text-red-600" role="alert"></p>
                                                        </div>

                                                        <div class="flex flex-col-reverse gap-3 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:justify-end">
                                                            <button type="button" @click="leaving = false" class="inline-flex h-10 items-center justify-center rounded-lg bg-white px-4 text-sm font-semibold text-gray-700 shadow-xs ring-1 ring-gray-300 transition hover:bg-gray-50">{{ __('Stay') }}</button>
                                                            <button type="submit" :disabled="submitting" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-red-600 px-4 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60">
                                                                <span x-text="submitting ? @js(__('Leaving…')) : @js(__('Leave business'))">{{ __('Leave business') }}</span>
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </template>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Pending invitations --}}
            @if ($invitations->isNotEmpty())
                <section class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200">
                    <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-6 py-5">
                        <div>
                            <h2 class="text-base font-semibold text-gray-950">{{ __('Pending invitations') }}</h2>
                            <p class="text-sm text-gray-500">{{ __('Waiting for these people to accept.') }}</p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 tabular-nums">{{ $invitations->count() }}</span>
                    </div>

                    <ul class="divide-y divide-gray-100">
                        @foreach ($invitations as $invitation)
                            <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-6 py-4">
                                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gray-50 text-gray-400 ring-1 ring-gray-200">
                                    <x-icon name="envelope" class="size-[1.1rem]" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-gray-950">{{ $invitation->email }}</p>
                                    <p class="flex items-center gap-1.5 text-sm text-gray-500">
                                        {{ $invitation->role->label() }}
                                        <span class="size-1 rounded-full bg-gray-300"></span>
                                        @if ($invitation->isExpired())
                                            <span class="font-medium text-amber-700">{{ __('Expired') }}</span>
                                        @else
                                            <span title="{{ $invitation->expires_at->translatedFormat('j F Y, g:i a') }}">{{ __('Expires :when', ['when' => $invitation->expires_at->diffForHumans()]) }}</span>
                                        @endif
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center justify-end gap-2 max-sm:basis-full max-sm:justify-start max-sm:pl-13">
                                    <div x-data="apiAction({ url: @js(route('api.v1.businesses.invitations.resend', [$business, $invitation])), flash: @js(__('Invitation sent again to :email.', ['email' => $invitation->email])) })" class="contents">
                                        <button type="button" @click="run()" :disabled="busy" class="{{ $subtleButton }}">
                                            <x-icon name="arrow-path" class="size-4" x-bind:class="busy && 'animate-spin'" />
                                            {{ __('Resend') }}
                                        </button>
                                        <p x-cloak x-show="error" x-text="error" class="order-last basis-full text-right text-sm text-red-600 max-sm:text-left" role="alert"></p>
                                    </div>

                                    <div x-data="apiAction({ url: @js(route('api.v1.businesses.invitations.destroy', [$business, $invitation])), method: 'DELETE', confirm: true, flash: @js(__('Invitation to :email cancelled.', ['email' => $invitation->email])) })" class="contents">
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" x-show="! confirming" @click="run()" class="{{ $subtleButton }} hover:text-red-600!">{{ __('Cancel') }}</button>
                                            <template x-if="confirming">
                                                <span class="flex items-center gap-1.5">
                                                    <button type="button" @click="cancel()" class="{{ $subtleButton }}">{{ __('Keep') }}</button>
                                                    <button type="button" @click="run()" :disabled="busy" class="{{ $dangerButton }}">{{ __('Cancel invitation') }}</button>
                                                </span>
                                            </template>
                                        </div>
                                        <p x-cloak x-show="error" x-text="error" class="order-last basis-full text-right text-sm text-red-600 max-sm:text-left" role="alert"></p>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <div class="flex flex-col gap-6">
            @if ($canManageMembers)
                {{-- Invite form --}}
                <form
                    x-data="apiForm({
                        url: @js(route('api.v1.businesses.invitations.store', $business)),
                        fields: { email: '', role: @js(BusinessRole::Staff->value) },
                        flash: @js(__('Invitation sent to :email.')),
                    })"
                    @submit.prevent="submit"
                    class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200"
                    novalidate
                >
                    <div class="flex items-start gap-3 border-b border-gray-100 px-6 py-5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-50 text-brand-700 ring-1 ring-brand-600/15">
                            <x-icon name="user-plus" class="size-[1.1rem]" />
                        </span>
                        <div>
                            <h2 class="text-base font-semibold text-gray-950">{{ __('Invite someone') }}</h2>
                            <p class="text-sm text-gray-500">{{ __('They’ll get an email with a link to join.') }}</p>
                        </div>
                    </div>

                    <div class="flex flex-col gap-5 px-6 py-5">
                        <x-form.input name="email" type="email" model="form.email" :label="__('Email address')" placeholder="name@business.com" autocomplete="off" />

                        <div class="flex flex-col gap-2">
                            <span id="invite-role-label" class="text-sm font-medium text-gray-800">{{ __('Role') }}</span>

                            <div role="radiogroup" aria-labelledby="invite-role-label" class="flex flex-col gap-2">
                                @foreach ($assignableRoles as $assignableRole)
                                    <button
                                        type="button"
                                        role="radio"
                                        :aria-checked="form.role === @js($assignableRole->value)"
                                        @click="form.role = @js($assignableRole->value)"
                                        :class="form.role === @js($assignableRole->value)
                                            ? 'ring-2 ring-brand-600 bg-brand-50/50'
                                            : 'ring-1 ring-gray-200 hover:ring-gray-300'"
                                        class="flex items-start gap-3 rounded-xl p-3.5 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        <span
                                            :class="form.role === @js($assignableRole->value) ? 'border-brand-700 bg-brand-700' : 'border-gray-300 bg-white'"
                                            class="mt-0.5 grid size-4 shrink-0 place-items-center rounded-full border transition"
                                        >
                                            <span x-show="form.role === @js($assignableRole->value)" class="size-1.5 rounded-full bg-white"></span>
                                        </span>
                                        <span class="flex flex-col gap-0.5">
                                            <span class="text-sm font-semibold text-gray-950">{{ $assignableRole->label() }}</span>
                                            <span class="text-sm leading-snug text-gray-500">{{ $assignableRole->description() }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            <p x-cloak x-show="hasError('role')" x-text="errors.role" class="text-sm text-red-600"></p>
                        </div>

                        <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600"></p>
                    </div>

                    <div class="border-t border-gray-100 bg-gray-50/70 px-6 py-4">
                        <x-form.button x-bind:disabled="submitting">
                            <svg x-cloak x-show="submitting" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                            </svg>
                            <x-icon x-show="! submitting" name="paper-airplane" class="size-4" />
                            <span x-text="submitting ? @js(__('Sending…')) : @js(__('Send invitation'))">{{ __('Send invitation') }}</span>
                        </x-form.button>
                    </div>
                </form>
            @elseif ($owner)
                <section class="flex items-start gap-3 rounded-2xl bg-white px-6 py-5 shadow-xs ring-1 ring-gray-200">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-gray-50 text-gray-400 ring-1 ring-gray-200">
                        <x-icon name="user-plus" class="size-[1.1rem]" />
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-gray-950">{{ __('Need someone added?') }}</h2>
                        <p class="text-sm text-gray-500">{{ __('Ask :name, the owner, to invite them.', ['name' => $owner->name]) }}</p>
                    </div>
                </section>
            @endif

            {{-- Role guide --}}
            <section class="rounded-2xl bg-white shadow-xs ring-1 ring-gray-200">
                <h2 class="border-b border-gray-100 px-6 py-5 text-base font-semibold text-gray-950">{{ __('Roles') }}</h2>
                <dl class="divide-y divide-gray-100">
                    @foreach (BusinessRole::cases() as $roleOption)
                        <div class="flex flex-col gap-0.5 px-6 py-3.5">
                            <dt class="text-sm font-semibold text-gray-950">{{ $roleOption->label() }}</dt>
                            <dd class="text-sm text-gray-500">{{ $roleOption->description() }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>
</x-layouts.app>
