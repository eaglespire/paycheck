@php
    $firm = $linkRequest->practice;
    $primaryButton = 'inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-[0.95rem] font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 focus-visible:ring-4 focus-visible:ring-brand-600/25 focus-visible:outline-none disabled:opacity-60';
    $secondaryButton = 'inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-[0.95rem] font-semibold text-gray-800 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5 focus-visible:ring-4 focus-visible:ring-brand-600/25 focus-visible:outline-none disabled:opacity-60';
    $description = $linkRequest->requester
        ? __(':requester at :firm would like to keep the books for your business.', ['requester' => $linkRequest->requester->name, 'firm' => $firm->name])
        : __(':firm would like to keep the books for your business.', ['firm' => $firm->name]);

    $eligible = $ownedBusinesses->reject(fn ($business) => $business->practice_id === $firm->id);
    $currentFirms = $ownedBusinesses->mapWithKeys(fn ($business) => [$business->ulid => $business->practice?->name])->filter();
@endphp

<x-layouts.guest :title="__(':firm wants to be your accounting firm', ['firm' => $firm->name])" :description="$description">
    <div class="flex flex-col gap-6">
        {{-- What accepting means --}}
        <div class="flex flex-col gap-4 rounded-xl bg-gray-50 dark:bg-white/5 p-4 ring-1 ring-gray-200 dark:ring-white/10">
            <div class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-brand-700 dark:bg-brand-600 text-white shadow-xs">
                    <x-icon name="briefcase" class="size-5" />
                </span>
                <div class="min-w-0">
                    <p class="truncate font-semibold text-gray-950 dark:text-white">{{ $firm->name }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Accounting firm') }}</p>
                </div>
            </div>

            <ul class="flex flex-col gap-2 text-sm text-gray-700 dark:text-gray-200">
                <li class="flex items-start gap-2">
                    <x-icon name="check-circle" class="mt-px size-4 text-brand-600 dark:text-brand-400" />
                    {{ __('Their staff can work on your records, bank accounts and activity log as your accountant.') }}
                </li>
                <li class="flex items-start gap-2">
                    <x-icon name="check-circle" class="mt-px size-4 text-brand-600 dark:text-brand-400" />
                    {{ __('Their plan pays for your business while they keep your books.') }}
                </li>
                <li class="flex items-start gap-2">
                    <x-icon name="lock-closed" class="mt-px size-4 text-gray-400 dark:text-gray-500" />
                    {{ __('They can’t change your team or billing, and you can remove them at any time.') }}
                </li>
            </ul>
        </div>

        @if ($user === null)
            <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                {{ __('This request was sent to') }} <span class="font-semibold text-gray-950 dark:text-white">{{ $linkRequest->email }}</span>.
                {{ __('Log in with that address to answer it, or create an account if you’re new to :app.', ['app' => config('app.name')]) }}
            </p>

            <div class="flex flex-col gap-3">
                <a href="{{ route('login') }}" class="{{ $primaryButton }}">{{ __('Log in') }}</a>
                <a href="{{ route('register', ['email' => $linkRequest->email]) }}" class="{{ $secondaryButton }}">{{ __('Create account') }}</a>
            </div>
        @elseif (! $isForUser)
            <div class="flex gap-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 p-4 text-sm text-amber-900 dark:text-amber-200 ring-1 ring-amber-200 dark:ring-amber-400/20" role="alert">
                <x-icon name="exclamation-circle" class="size-5 text-amber-600 dark:text-amber-400" />
                <p class="leading-relaxed">
                    {{ __('You’re logged in as :current, but this request was sent to :invited. Log out, then open the link again.', ['current' => $user->email, 'invited' => $linkRequest->email]) }}
                </p>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ $secondaryButton }}">
                    <x-icon name="logout" class="size-4" />
                    {{ __('Log out') }}
                </button>
            </form>
        @else
            @if ($ownedBusinesses->isEmpty())
                <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                    {{ __('You don’t have a business on :app yet. Add yours first, and you’ll come straight back here to accept.', ['app' => config('app.name')]) }}
                </p>

                <a href="{{ route('businesses.create', ['type' => 'business', 'link_request' => 1]) }}" class="{{ $primaryButton }}">
                    <x-icon name="plus" class="size-4" />
                    {{ __('Add your business') }}
                </a>
            @elseif ($eligible->isEmpty())
                <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                    {{ trans_choice(
                        '{1} :firm already keeps the books for your business.|[2,*] :firm already keeps the books for all your businesses.',
                        $ownedBusinesses->count(),
                        ['firm' => $firm->name],
                    ) }}
                </p>

                <a href="{{ route('businesses.overview', $ownedBusinesses->first()) }}" class="{{ $primaryButton }}">
                    {{ __('Go to :business', ['business' => $ownedBusinesses->first()->name]) }}
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            @else
                <form
                    x-data="{
                        ...apiForm({
                            url: @js(route('api.v1.link-requests.accept')),
                            fields: { token: @js($token), business: @js($eligible->count() === 1 ? $eligible->first()->ulid : '') },
                            redirect: @js(url('/b/__ID__')),
                            flash: @js(__(':firm is now your accounting firm.', ['firm' => $firm->name])),
                        }),
                        currentFirms: @js($currentFirms),
                    }"
                    @submit.prevent="submit"
                    class="flex flex-col gap-4"
                >
                    <fieldset class="flex flex-col gap-2">
                        <legend class="mb-2 text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Which business should :firm look after?', ['firm' => $firm->name]) }}</legend>

                        @foreach ($ownedBusinesses as $business)
                            @php $isAlreadyClient = $business->practice_id === $firm->id; @endphp

                            <label @class([
                                'flex items-center gap-3 rounded-xl p-3.5 ring-1 transition',
                                'cursor-pointer ring-gray-200 dark:ring-white/10 hover:ring-gray-300 dark:hover:ring-white/25 has-checked:bg-brand-50/50 dark:has-checked:bg-brand-500/10 has-checked:ring-2 has-checked:ring-brand-600' => ! $isAlreadyClient,
                                'cursor-not-allowed bg-gray-50 dark:bg-white/5 ring-gray-200 dark:ring-white/10' => $isAlreadyClient,
                            ])>
                                <input type="radio" name="business" value="{{ $business->ulid }}" x-model="form.business" @disabled($isAlreadyClient) class="size-4 border-gray-300 dark:border-white/15 accent-brand-700 dark:accent-brand-500 disabled:opacity-40">
                                <span class="min-w-0 flex-1">
                                    <span @class(['block truncate text-sm font-semibold', 'text-gray-950 dark:text-white' => ! $isAlreadyClient, 'text-gray-400 dark:text-gray-500' => $isAlreadyClient])>{{ $business->name }}</span>
                                    <span class="block truncate text-sm text-gray-500 dark:text-gray-400">
                                        @if ($isAlreadyClient)
                                            {{ __('Already with :firm', ['firm' => $firm->name]) }}
                                        @elseif ($business->practice)
                                            {{ __('Accounting firm: :current', ['current' => $business->practice->name]) }}
                                        @else
                                            {{ __('No accounting firm yet') }}
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>

                    <div x-cloak x-show="currentFirms[form.business]" class="flex gap-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 p-3.5 text-sm text-amber-900 dark:text-amber-200 ring-1 ring-amber-200 dark:ring-amber-400/20" role="status">
                        <x-icon name="exclamation-triangle" class="size-5 text-amber-600 dark:text-amber-400" />
                        <p class="leading-relaxed">
                            {{ __('This replaces') }} <span class="font-semibold" x-text="currentFirms[form.business]"></span> {{ __('as the accounting firm for this business. Their staff will lose access.') }}
                        </p>
                    </div>

                    <p x-cloak x-show="errors.token || errors.business || message" x-text="errors.token || errors.business || message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>

                    <button type="submit" :disabled="submitting || ! form.business" class="{{ $primaryButton }}">
                        <span x-text="submitting ? @js(__('Accepting…')) : @js(__('Accept request'))">{{ __('Accept request') }}</span>
                    </button>
                </form>
            @endif

            @if ($eligible->isNotEmpty() || $ownedBusinesses->isEmpty())
                <form
                    x-data="apiForm({
                        url: @js(route('api.v1.link-requests.decline')),
                        fields: { token: @js($token) },
                        redirect: @js(route('dashboard')),
                        flash: @js(__('You declined the request from :firm.', ['firm' => $firm->name])),
                    })"
                    @submit.prevent="submit"
                    class="flex flex-col gap-2"
                >
                    <button type="submit" :disabled="submitting" class="{{ $secondaryButton }}">
                        <span x-text="submitting ? @js(__('Declining…')) : @js(__('Decline'))">{{ __('Decline') }}</span>
                    </button>
                    <p x-cloak x-show="errors.token || message" x-text="errors.token || message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                </form>
            @endif

            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ __('Signed in as :email. Nothing changes unless you accept.', ['email' => $user->email]) }}
            </p>
        @endif
    </div>
</x-layouts.guest>
