@use('App\Enums\SubscriptionPlan')

@php
    $trialDays = config()->integer('billing.trial_days');
    $primaryButton = 'inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 transition hover:bg-brand-800 dark:bg-brand-600 dark:ring-brand-500 dark:hover:bg-brand-500';
    $secondaryButton = 'inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-gray-800 shadow-xs ring-1 ring-gray-300 transition hover:bg-gray-50 dark:bg-white/5 dark:text-gray-100 dark:ring-white/15 dark:hover:bg-white/10';
    $card = 'rounded-2xl bg-white shadow-xs ring-1 ring-gray-950/[0.07] dark:bg-gray-900 dark:ring-white/10';
    $eyebrow = 'text-sm font-semibold text-brand-700 dark:text-brand-400';
    $heading = 'text-3xl font-semibold tracking-tight text-balance text-gray-950 sm:text-4xl dark:text-white';
    $lead = 'text-lg leading-relaxed text-pretty text-gray-600 dark:text-gray-400';

    $banks = [
        'guaranty-trust-bank' => 'GTBank',
        'access-bank' => 'Access Bank',
        'zenith-bank' => 'Zenith Bank',
        'first-bank-of-nigeria' => 'First Bank',
        'united-bank-for-africa' => 'UBA',
        'moniepoint-mfb-ng' => 'Moniepoint',
        'kuda-bank' => 'Kuda',
        'stanbic-ibtc-bank' => 'Stanbic IBTC',
        'fidelity-bank' => 'Fidelity Bank',
        'first-city-monument-bank' => 'FCMB',
        'wema-bank' => 'Wema Bank',
        'polaris-bank' => 'Polaris Bank',
    ];

    // The product preview: the Money page for a bakery with three accounts.
    $mockCoverage = [
        ['GTBank ··6789', array_fill(0, 11, 'full') + [11 => 'partial']],
        ['Moniepoint ··2291', [0 => 'full', 1 => 'full', 2 => 'missing'] + array_fill(3, 8, 'full') + [11 => 'upcoming']],
        ['Kuda ··0412', array_fill(0, 11, 'full') + [11 => 'upcoming']],
    ];

    $faqs = [
        [__('Which banks does it work with?'), __('Any Nigerian bank. Upload the PDF statement from your bank’s app or internet banking, typed or scanned, and it reads the layout whatever the bank. Naira accounts only for now. If the PDF has a password, save a copy without it first.')],
        [__('How do I know the figures are right?'), __('Every row’s balance must follow from the row before, and the opening balance plus money in, minus money out, must equal the closing balance. If anything doesn’t add up, the statement is marked “Needs a look” and the rows in question are highlighted, so you can compare them with your PDF and correct them.')],
        [__('What is the small-company threshold?'), __('Under the Nigeria Tax Act 2025, a company with turnover of ₦100m or less a year, and fixed assets of ₦250m or less, is a small company and pays 0% company income tax. Professional services firms can’t qualify. :app tracks the turnover side from your statements; it isn’t tax advice, so confirm your position with your accountant.', ['app' => config('app.name')])],
        [__('Does money I move between my own accounts count as income?'), __('No. When money leaves one of your accounts and arrives in another, :app pairs the two rows and leaves both out of income and spending. If it isn’t sure which rows go together, it asks you to confirm.', ['app' => config('app.name')])],
        [__('What is sent to the AI?'), __('To read a statement, the PDF is sent to our AI provider (currently OpenAI). We ask it not to keep the file or its answer, and it doesn’t train its models on data sent this way. To suggest categories, only each row’s description, amount and whether money came in or went out are sent. Your statements are stored privately, and only your business’s owner and accountants can open them.')],
        [__('Does the AI decide my categories?'), __('No. Rules you save file rows for you, and AI only suggests a category for the rest. Suggestions are marked in purple and don’t count until you accept them.')],
        [__('Can I give the figures to my accountant?'), __('Yes. Download the year-end pack from the Money page: an Excel file with a summary, totals by category, every row, the transfers between your accounts and the statements still missing. It works even if your plan has ended.')],
        [__('Can my accountant use it?'), __('Yes. Invite your accountant to your business, and they can upload statements and categorise rows with you. Accounting firms get a firm account, where everyone in the firm can work on every client.')],
        [__('Do I need a card to start?'), __('No. Your first business gets :days days free, with no card. Choose a plan any time during the trial, and your first paid month starts when the trial ends.', ['days' => $trialDays])],
        [__('What happens if I stop paying?'), __('Nothing is deleted. You can still see your statements and records, but uploading and changes need an active plan.')],
    ];
@endphp

<x-layouts.document :title="__('Your real turnover across every bank account')" class="bg-white dark:bg-gray-950">
    {{-- Navigation --}}
    <header class="sticky top-0 z-40 border-b border-gray-950/5 bg-white/80 backdrop-blur-lg dark:border-white/5 dark:bg-gray-950/80">
        <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-5 sm:px-8" aria-label="{{ __('Main') }}">
            <a href="{{ route('home') }}" class="rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
                <x-logo />
            </a>

            <div class="hidden items-center gap-1 text-sm font-medium text-gray-600 md:flex dark:text-gray-400">
                @foreach (['#how-it-works' => __('How it works'), '#accountants' => __('For accountants'), '#pricing' => __('Pricing'), '#faq' => __('Questions')] as $href => $label)
                    <a href="{{ $href }}" class="rounded-lg px-3 py-2 transition hover:text-gray-950 dark:hover:text-white">{{ $label }}</a>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    x-data="themeSwitcher"
                    @click="choose(document.documentElement.classList.contains('dark') ? 'light' : 'dark')"
                    class="grid size-9 place-items-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-950 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white"
                >
                    <x-icon name="moon" class="size-4.5 dark:hidden" />
                    <x-icon name="sun" class="hidden size-4.5 dark:block" />
                    <span class="sr-only">{{ __('Switch between light and dark') }}</span>
                </button>
                @auth
                    <a href="{{ route('dashboard') }}" class="{{ $primaryButton }} h-9! rounded-lg! px-3.5!">
                        {{ __('Go to dashboard') }}
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hidden h-9 items-center rounded-lg px-3 text-sm font-semibold text-gray-700 transition hover:text-gray-950 sm:inline-flex dark:text-gray-300 dark:hover:text-white">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" class="{{ $primaryButton }} h-9! rounded-lg! px-3.5!">{{ __('Start free trial') }}</a>
                @endauth
            </div>
        </nav>
    </header>

    <main>
        {{-- Hero --}}
        <section class="relative isolate overflow-hidden">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                <div class="absolute -top-40 left-1/2 h-[36rem] w-[64rem] -translate-x-1/2 rounded-full bg-brand-500/15 blur-3xl dark:bg-brand-500/20"></div>
                <div class="absolute inset-0 bg-[linear-gradient(to_right,rgb(0_0_0/0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgb(0_0_0/0.04)_1px,transparent_1px)] bg-size-[56px_56px] [mask-image:radial-gradient(ellipse_at_50%_0%,black_10%,transparent_65%)] dark:bg-[linear-gradient(to_right,rgb(255_255_255/0.05)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.05)_1px,transparent_1px)]"></div>
            </div>

            <div class="mx-auto flex max-w-6xl flex-col items-center px-5 pt-16 text-center sm:px-8 sm:pt-24">
                <a href="#how-it-works" class="inline-flex items-center gap-2 rounded-full bg-white/70 py-1 pr-3 pl-1 text-xs font-medium text-gray-700 shadow-xs ring-1 ring-gray-950/10 backdrop-blur transition hover:ring-gray-950/20 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10 dark:hover:ring-white/20">
                    <span class="rounded-full bg-brand-700 px-2 py-0.5 font-semibold text-white dark:bg-brand-600">{{ __('New') }}</span>
                    {{ __('Turnover across all your accounts, against the ₦100m threshold') }}
                    <x-icon name="chevron-right" class="size-3.5 text-gray-400" />
                </a>

                <h1 class="mt-6 max-w-3xl text-4xl leading-[1.05] font-semibold tracking-tight text-balance text-gray-950 sm:text-6xl dark:text-white">
                    {{ __('Your real turnover, across every bank account') }}
                </h1>
                <p class="mt-6 max-w-2xl {{ $lead }}">
                    {{ __('Your bank app shows one account at a time. Upload the statements from all of them, and :app adds up your income, leaves out money you moved between your own accounts, and shows how close you are to the ₦100m small-company threshold.', ['app' => config('app.name')]) }}
                </p>

                <div class="mt-8 flex flex-col items-center gap-3 sm:flex-row">
                    @auth
                        <a href="{{ route('dashboard') }}" class="{{ $primaryButton }}">
                            {{ __('Go to dashboard') }}
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="{{ $primaryButton }}">
                            {{ __('Start your :days-day free trial', ['days' => $trialDays]) }}
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                        <a href="#how-it-works" class="{{ $secondaryButton }}">{{ __('See how it works') }}</a>
                    @endauth
                </div>
                @guest
                    <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">{{ __('No card needed. Set up in under five minutes.') }}</p>
                @endguest
            </div>

            {{-- Product preview --}}
            <div class="mx-auto mt-14 max-w-5xl px-5 pb-20 sm:mt-16 sm:px-8 sm:pb-24" aria-hidden="true">
                <div class="relative rounded-[1.25rem] bg-gray-950/[0.03] p-2 ring-1 ring-gray-950/[0.06] dark:bg-white/[0.03] dark:ring-white/10">
                    <div class="overflow-hidden rounded-xl bg-gray-50 shadow-2xl shadow-gray-950/10 ring-1 ring-gray-950/[0.07] dark:bg-black dark:shadow-black/50 dark:ring-white/10">
                        <div class="flex items-center gap-2 border-b border-gray-200/70 bg-white px-4 py-3 dark:border-white/10 dark:bg-gray-950">
                            <span class="size-2.5 rounded-full bg-gray-200 dark:bg-white/15"></span>
                            <span class="size-2.5 rounded-full bg-gray-200 dark:bg-white/15"></span>
                            <span class="size-2.5 rounded-full bg-gray-200 dark:bg-white/15"></span>
                            <span class="ml-3 truncate text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Bola Bakes · Money · Jan 2026 – Dec 2026') }}</span>
                        </div>

                        <div class="grid gap-4 p-4 text-left sm:p-5 md:grid-cols-5">
                            {{-- Turnover --}}
                            <div class="relative isolate overflow-hidden rounded-2xl bg-brand-950 p-5 text-white md:col-span-3 dark:ring-1 dark:ring-white/10">
                                <div class="pointer-events-none absolute -top-20 -right-20 -z-10 size-56 rounded-full bg-brand-500/25 blur-3xl"></div>
                                <p class="text-xs font-medium text-brand-100/80">{{ __('Turnover this financial year') }}</p>
                                <div class="mt-2 flex flex-wrap items-baseline gap-x-2.5 gap-y-1.5">
                                    <p class="text-3xl font-semibold tracking-tight tabular-nums">₦84,600,000.00</p>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-300/15 px-2 py-0.5 text-[0.7rem] font-semibold text-amber-200 ring-1 ring-amber-300/25">
                                        <x-icon name="exclamation-triangle" class="size-3" />
                                        {{ __('Getting close: 85%') }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-brand-100/70">{{ __('of the ₦100,000,000 small-company threshold') }}</p>
                                <div class="mt-4 flex h-2 gap-0.5 overflow-hidden rounded-full bg-white/10">
                                    <div class="h-full bg-amber-300" style="width: 84.6%"></div>
                                    <div class="h-full bg-[repeating-linear-gradient(135deg,rgb(255_255_255/0.45)_0_3px,rgb(255_255_255/0.18)_3px_6px)]" style="width: 4%"></div>
                                </div>
                                <p class="mt-4 flex items-center gap-2 text-xs text-brand-100/80">
                                    <span class="size-2.5 shrink-0 rounded-sm bg-[repeating-linear-gradient(135deg,rgb(255_255_255/0.6)_0_2px,rgb(255_255_255/0.2)_2px_4px)]"></span>
                                    {{ __('₦4,000,000.00 of money in isn’t categorised yet, so it isn’t counted.') }}
                                </p>
                                <p class="mt-4 rounded-lg bg-white/5 px-3 py-2 text-xs ring-1 ring-white/10">
                                    {{ __('At this rate, about ₦102M this financial year.') }}
                                    <span class="text-amber-200">{{ __('You’d pass ₦100M around December.') }}</span>
                                </p>
                            </div>

                            {{-- The year so far --}}
                            <div class="{{ $card }} flex flex-col p-4 md:col-span-2">
                                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('This financial year') }}</p>
                                <ul class="mt-2 divide-y divide-gray-100 text-xs dark:divide-white/5">
                                    @foreach ([
                                        [__('Income'), '₦84.6M', 'arrow-down-left', 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400', null],
                                        [__('Spending'), '₦52.3M', 'arrow-up-right', 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400', null],
                                        [__('Between your accounts'), '₦14.5M', 'arrows-right-left', 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300', __('Left out')],
                                        [__('Not categorised yet'), '₦4.0M', 'tag', 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300', null],
                                    ] as [$label, $amount, $icon, $iconClasses, $note])
                                        <li class="flex items-center gap-2.5 py-2.5">
                                            <span class="grid size-7 shrink-0 place-items-center rounded-lg {{ $iconClasses }}">
                                                <x-icon :name="$icon" class="size-3.5" />
                                            </span>
                                            <span class="min-w-0 flex-1 truncate font-medium text-gray-800 dark:text-gray-200">{{ $label }}</span>
                                            @if ($note)
                                                <span class="rounded-full bg-indigo-50 px-1.5 py-0.5 text-[0.65rem] font-semibold text-indigo-700 ring-1 ring-indigo-600/15 dark:bg-indigo-500/10 dark:text-indigo-300 dark:ring-indigo-400/20">{{ $note }}</span>
                                            @endif
                                            <span class="font-semibold text-gray-950 tabular-nums dark:text-white">{{ $amount }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            {{-- Statements on file --}}
                            <div class="{{ $card }} p-4 md:col-span-5">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('Statements on file') }}</p>
                                    <p class="flex items-center gap-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">
                                        <span class="size-2.5 rounded-[3px] bg-rose-50 ring-1 ring-rose-300 ring-inset dark:bg-rose-500/10 dark:ring-rose-400/40"></span>
                                        {{ __('Moniepoint ··2291 is missing March') }}
                                    </p>
                                </div>
                                <div class="mt-3 flex flex-col gap-1.5">
                                    @foreach ($mockCoverage as [$account, $months])
                                        <div class="flex items-center gap-3">
                                            <span class="w-28 shrink-0 truncate text-xs font-medium text-gray-700 sm:w-32 dark:text-gray-300">{{ $account }}</span>
                                            <div class="grid flex-1 grid-cols-12 gap-1">
                                                @foreach ($months as $status)
                                                    <span @class([
                                                        'flex h-5 overflow-hidden rounded sm:h-6',
                                                        'bg-brand-600 dark:bg-brand-500' => $status === 'full',
                                                        'bg-brand-100 dark:bg-brand-500/15' => $status === 'partial',
                                                        'bg-rose-50 ring-1 ring-rose-300 ring-inset dark:bg-rose-500/10 dark:ring-rose-400/40' => $status === 'missing',
                                                        'border border-dashed border-gray-200 dark:border-white/10' => $status === 'upcoming',
                                                    ])>
                                                        @if ($status === 'partial')
                                                            <span class="w-2/5 bg-brand-600 dark:bg-brand-500"></span>
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Banks --}}
        <section class="border-y border-gray-100 bg-gray-50/60 py-10 dark:border-white/5 dark:bg-white/[0.02]" aria-labelledby="banks-heading">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <p id="banks-heading" class="text-center text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Reads statements from any Nigerian bank, including') }}</p>
                <ul class="mt-6 flex flex-wrap items-center justify-center gap-x-6 gap-y-4">
                    @foreach ($banks as $slug => $name)
                        <li class="flex items-center gap-2 text-sm font-medium text-gray-600 dark:text-gray-300">
                            <img src="{{ asset("images/banks/{$slug}.png") }}" alt="" loading="lazy" class="size-7 rounded-lg bg-white object-cover ring-1 ring-gray-200 dark:ring-white/10">
                            {{ $name }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- How it works --}}
        <section id="how-it-works" class="scroll-mt-16 py-20 sm:py-28">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="{{ $eyebrow }}">{{ __('How it works') }}</p>
                    <h2 class="mt-3 {{ $heading }}">{{ __('From a pile of PDFs to one true number') }}</h2>
                    <p class="mt-4 {{ $lead }}">{{ __('No templates and no typing. Use the statements your banks already give you.') }}</p>
                </div>

                <ol class="mt-14 grid gap-6 md:grid-cols-3">
                    @foreach ([
                        ['arrow-up-tray', __('Upload a statement for each account'), __('Drop in the PDF statements from your banks’ apps or internet banking. Typed or scanned, any Nigerian bank.')],
                        ['shield-check', __('We read and check every row'), __('Every row is checked against the statement’s own balances, so a misread figure never slips into your totals.')],
                        ['banknotes', __('See your real turnover'), __('Money moved between your own accounts is paired and left out, income is filed by rules and AI you approve, and missing months are flagged.')],
                    ] as $index => [$icon, $title, $text])
                        <li class="{{ $card }} relative flex flex-col gap-4 p-6">
                            <div class="flex items-center justify-between">
                                <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-600/15 dark:bg-brand-500/10 dark:text-brand-400 dark:ring-brand-400/20">
                                    <x-icon :name="$icon" class="size-5" />
                                </span>
                                <span class="text-sm font-semibold text-gray-300 tabular-nums dark:text-gray-600">{{ sprintf('%02d', $index + 1) }}</span>
                            </div>
                            <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $title }}</h3>
                            <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Features --}}
        <section class="bg-gray-50/60 py-20 sm:py-28 dark:bg-white/[0.02]">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="max-w-2xl">
                    <p class="{{ $eyebrow }}">{{ __('What your bank app can’t tell you') }}</p>
                    <h2 class="mt-3 {{ $heading }}">{{ __('One picture of your money, across every account') }}</h2>
                </div>

                <div class="mt-12 grid gap-6 md:grid-cols-6">
                    {{-- Threshold --}}
                    <div class="{{ $card }} flex flex-col gap-5 p-6 md:col-span-4">
                        <div class="flex flex-col gap-2">
                            <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Turnover against the ₦100m threshold') }}</h3>
                            <p class="max-w-lg text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ __('Under the Nigeria Tax Act 2025, a small company pays 0% company income tax. Turnover is the number that decides it, so see where you stand all year, with a warning at 80% and a projection once three months are in.') }}</p>
                        </div>
                        <div class="mt-auto rounded-xl bg-gray-50 p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10" aria-hidden="true">
                            <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                                <p class="font-semibold text-gray-950 tabular-nums dark:text-white">₦84,600,000.00 <span class="font-normal text-gray-500 dark:text-gray-400">{{ __('of ₦100M') }}</span></p>
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-200 dark:ring-amber-400/25">
                                    <x-icon name="exclamation-triangle" class="size-3.5" />
                                    {{ __('Getting close: 85%') }}
                                </span>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
                                <div class="h-full rounded-full bg-amber-400" style="width: 84.6%"></div>
                            </div>
                            <p class="mt-3 text-xs text-gray-600 dark:text-gray-400">{{ __('At this rate, about ₦102M this financial year. You’d pass ₦100M around December.') }}</p>
                        </div>
                    </div>

                    {{-- Transfers between own accounts --}}
                    <div class="{{ $card }} flex flex-col gap-5 p-6 md:col-span-2">
                        <div class="flex flex-col gap-2">
                            <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Transfers to yourself, left out') }}</h3>
                            <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ __('Move ₦2m from GTBank to Moniepoint and it shows up twice. :app pairs the two halves, so it never counts as income.', ['app' => config('app.name')]) }}</p>
                        </div>
                        <div class="mt-auto rounded-xl bg-gray-50 p-3 text-xs ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10" aria-hidden="true">
                            <p class="font-medium text-gray-950 dark:text-white">{{ __('NIP TRF TO BOLA BAKES LTD') }}</p>
                            <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2 py-0.5 font-medium text-indigo-700 ring-1 ring-indigo-600/15 dark:bg-indigo-500/10 dark:text-indigo-300 dark:ring-indigo-400/20">
                                <x-icon name="arrows-right-left" class="size-3.5" />
                                {{ __('Moved to Moniepoint ··2291') }}
                            </span>
                        </div>
                    </div>

                    @foreach ([
                        ['calendar', __('Missing months, flagged'), __('See which months each account has a statement for, and upload the gaps before your accountant asks.')],
                        ['shield-check', __('Every balance, checked'), __('Each row must follow from the one before and the totals must match the closing balance. Overlapping statements are never counted twice.')],
                        ['sparkles', __('Categories you approve'), __('Rules file your regular customers and suppliers, AI suggests the rest, and nothing counts as income until you accept it.')],
                        ['arrow-down-tray', __('A year-end pack in Excel'), __('Download the year for your accountant: a summary, totals by category, every row, the transfers between your accounts and the statements still missing.')],
                    ] as [$icon, $title, $text])
                        <div class="{{ $card }} flex flex-col gap-3 p-6 md:col-span-3">
                            <span class="grid size-9 place-items-center rounded-lg bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-200">
                                <x-icon :name="$icon" class="size-4.5" />
                            </span>
                            <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $title }}</h3>
                            <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Products --}}
        <section class="py-20 sm:py-28">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="{{ $eyebrow }}">{{ __('One account, three tools') }}</p>
                    <h2 class="mt-3 {{ $heading }}">{{ __('Records today. Payments and invoices next.') }}</h2>
                    <p class="mt-4 {{ $lead }}">{{ __('Each tool switches on in the same account as it launches, with the same team and the same records.') }}</p>
                </div>

                <div class="mt-14 grid gap-6 md:grid-cols-3">
                    @foreach ([
                        ['document-text', __('Statements'), true, __('Bank statements from every account into one checked set of records, your turnover against the ₦100m threshold, and a year-end pack in Excel.')],
                        ['shield-check', __('Payments'), false, __('Confirm every transfer against a real bank credit before you release goods. No more fake alerts.')],
                        ['receipt', __('Invoices'), false, __('Professional invoices and receipts on WhatsApp or email, ready for NRS e-invoicing when you need it.')],
                    ] as [$icon, $title, $isLive, $text])
                        <div @class([
                            $card,
                            'flex flex-col gap-4 p-6',
                            'ring-2! ring-brand-600/60! dark:ring-brand-400/50!' => $isLive,
                        ])>
                            <div class="flex items-center justify-between">
                                <span @class([
                                    'grid size-11 place-items-center rounded-xl',
                                    'bg-brand-700 text-white dark:bg-brand-600' => $isLive,
                                    'bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400' => ! $isLive,
                                ])>
                                    <x-icon :name="$icon" class="size-5" />
                                </span>
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-brand-50 text-brand-800 ring-1 ring-brand-600/15 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/20' => $isLive,
                                    'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => ! $isLive,
                                ])>{{ $isLive ? __('Live now') : __('Coming soon') }}</span>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-950 dark:text-white">{{ $title }}</h3>
                            <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Accountants --}}
        <section id="accountants" class="scroll-mt-16 px-3 sm:px-5">
            <div class="relative isolate mx-auto max-w-7xl overflow-hidden rounded-[1.75rem] bg-brand-950 px-6 py-16 text-white sm:px-12 sm:py-20 dark:ring-1 dark:ring-white/10">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                    <div class="absolute -top-48 -right-40 size-[36rem] rounded-full bg-brand-500/25 blur-3xl"></div>
                    <div class="absolute -bottom-56 -left-32 size-[30rem] rounded-full bg-teal-300/10 blur-3xl"></div>
                    <div class="absolute inset-0 bg-[linear-gradient(to_right,rgb(255_255_255/0.05)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.05)_1px,transparent_1px)] bg-size-[56px_56px] [mask-image:radial-gradient(ellipse_at_70%_30%,black_20%,transparent_70%)]"></div>
                </div>

                <div class="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-2">
                    <div class="flex flex-col gap-5">
                        <p class="text-sm font-semibold text-brand-300">{{ __('For accountants and bookkeepers') }}</p>
                        <h2 class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ __('Every client’s turnover and missing statements, in one firm account') }}</h2>
                        <p class="text-lg leading-relaxed text-brand-100/75">{{ __('Stop retyping bank statements. Everyone in your firm can upload, check and categorise each client’s statements, see their turnover against the threshold, chase the months that are missing, and download a year-end pack in Excel. Every change is logged.') }}</p>
                        <div>
                            @guest
                                <a href="{{ route('register') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-white px-5 text-sm font-semibold text-brand-950 shadow-sm transition hover:bg-brand-50">
                                    {{ __('Create a firm account') }}
                                    <x-icon name="arrow-right" class="size-4" />
                                </a>
                            @endguest
                        </div>
                    </div>

                    <ul class="grid gap-3 sm:grid-cols-2">
                        @foreach ([
                            ['building-office', __('Add clients your way'), __('Set up a new client, or ask a business already on :app to join your firm.', ['app' => config('app.name')])],
                            ['users', __('Your whole firm can work'), __('Everyone in the firm can work on every client, without being invited one by one.')],
                            ['banknotes', __('Your plan can cover them'), __('Clients on your plan get full access, so they don’t need a plan of their own.')],
                            ['lock-closed', __('They stay in control'), __('A client can see your firm’s changes and remove your firm at any time.')],
                        ] as [$icon, $title, $text])
                            <li class="flex flex-col gap-2 rounded-2xl bg-white/[0.06] p-5 ring-1 ring-white/10">
                                <x-icon :name="$icon" class="size-5 text-brand-300" />
                                <p class="font-semibold">{{ $title }}</p>
                                <p class="text-sm leading-relaxed text-brand-100/70">{{ $text }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        {{-- Pricing --}}
        <section id="pricing" class="scroll-mt-16 py-20 sm:py-28">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="{{ $eyebrow }}">{{ __('Pricing') }}</p>
                    <h2 class="mt-3 {{ $heading }}">{{ __('Simple monthly plans in naira') }}</h2>
                    <p class="mt-4 {{ $lead }}">{{ __('Start with :days days free. Pay by card through Paystack, and cancel any time.', ['days' => $trialDays]) }}</p>
                </div>

                <div class="mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                    @foreach (SubscriptionPlan::cases() as $plan)
                        @php
                            $isPopular = $plan === SubscriptionPlan::Business;
                        @endphp
                        <div @class([
                            $card,
                            'relative flex flex-col gap-5 p-6',
                            'ring-2! ring-brand-600! dark:ring-brand-500!' => $isPopular,
                            'opacity-70' => ! $plan->isAvailable(),
                        ])>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $plan->label() }}</h3>
                                @if (! $plan->isAvailable())
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ __('Coming soon') }}</span>
                                @elseif ($isPopular)
                                    <span class="rounded-full bg-brand-700 px-2 py-0.5 text-xs font-semibold text-white dark:bg-brand-600">{{ __('Popular') }}</span>
                                @endif
                            </div>
                            <p class="-mt-3 text-sm text-gray-500 dark:text-gray-400">{{ $plan->description() }}</p>
                            <p class="flex items-baseline gap-1">
                                <span class="text-3xl font-semibold tracking-tight text-gray-950 tabular-nums dark:text-white">{{ $plan->formattedCharge() }}</span>
                                <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('/month') }}</span>
                            </p>
                            <ul class="flex flex-col gap-2.5 text-sm text-gray-700 dark:text-gray-300">
                                @foreach ($plan->features() as $feature)
                                    <li class="flex items-start gap-2.5">
                                        <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-600 dark:text-brand-400" stroke-width="2" />
                                        {{ $feature }}
                                    </li>
                                @endforeach
                            </ul>
                            @if ($plan->isAvailable())
                                <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="mt-auto {{ $isPopular ? $primaryButton : $secondaryButton }} h-10! rounded-lg!">
                                    {{ auth()->check() ? __('Go to dashboard') : __('Start free trial') }}
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>

                <p class="mt-8 flex items-center justify-center gap-2 text-center text-sm text-gray-500 dark:text-gray-400">
                    <x-icon name="lock-closed" class="size-4" />
                    {{ __('Payments are handled by Paystack. We only keep your card’s brand, last four digits and expiry date.') }}
                </p>
            </div>
        </section>

        {{-- Questions --}}
        <section id="faq" class="scroll-mt-16 border-t border-gray-100 bg-gray-50/60 py-20 sm:py-28 dark:border-white/5 dark:bg-white/[0.02]">
            <div class="mx-auto grid max-w-6xl gap-12 px-5 sm:px-8 lg:grid-cols-3">
                <div>
                    <p class="{{ $eyebrow }}">{{ __('Questions') }}</p>
                    <h2 class="mt-3 {{ $heading }}">{{ __('Good to know') }}</h2>
                    <p class="mt-4 text-base leading-relaxed text-gray-600 dark:text-gray-400">{{ __('How it reads your statements, what it sends where, and what you pay.') }}</p>
                </div>

                <div class="divide-y divide-gray-200 lg:col-span-2 dark:divide-white/10">
                    @foreach ($faqs as [$question, $answer])
                        <details class="group py-5 first:pt-0" @if ($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-6 text-base font-semibold text-gray-950 dark:text-white [&::-webkit-details-marker]:hidden">
                                {{ $question }}
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-white text-gray-500 ring-1 ring-gray-200 transition group-open:rotate-180 dark:bg-white/5 dark:text-gray-400 dark:ring-white/10">
                                    <x-icon name="chevron-down" class="size-4" />
                                </span>
                            </summary>
                            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-400">{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Call to action --}}
        <section class="py-20 sm:py-28">
            <div class="mx-auto flex max-w-3xl flex-col items-center px-5 text-center sm:px-8">
                <x-logo class="[&>span:last-child]:hidden" />
                <h2 class="mt-6 {{ $heading }}">{{ __('Know where you stand before the year ends') }}</h2>
                <p class="mt-4 {{ $lead }}">{{ __('Upload a statement for each of your accounts and see your real turnover, in minutes.') }}</p>
                <div class="mt-8 flex flex-col items-center gap-3 sm:flex-row">
                    @auth
                        <a href="{{ route('dashboard') }}" class="{{ $primaryButton }}">{{ __('Go to dashboard') }}</a>
                    @else
                        <a href="{{ route('register') }}" class="{{ $primaryButton }}">
                            {{ __('Start your :days-day free trial', ['days' => $trialDays]) }}
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                        <a href="{{ route('login') }}" class="{{ $secondaryButton }}">{{ __('Log in') }}</a>
                    @endauth
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-gray-100 dark:border-white/5">
        <div class="mx-auto flex max-w-6xl flex-col gap-6 px-5 py-10 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <div class="flex flex-col gap-2">
                <x-logo />
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Built for Nigerian businesses.') }}</p>
            </div>
            <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-500 dark:text-gray-400">
                <a href="#how-it-works" class="hover:text-gray-950 dark:hover:text-white">{{ __('How it works') }}</a>
                <a href="#pricing" class="hover:text-gray-950 dark:hover:text-white">{{ __('Pricing') }}</a>
                <a href="#faq" class="hover:text-gray-950 dark:hover:text-white">{{ __('Questions') }}</a>
                @guest
                    <a href="{{ route('login') }}" class="hover:text-gray-950 dark:hover:text-white">{{ __('Log in') }}</a>
                @endguest
            </div>
            <p class="text-sm text-gray-400 dark:text-gray-500">&copy; {{ now()->year }} {{ config('app.name') }}</p>
        </div>
    </footer>
</x-layouts.document>
