@php
    $transfers = [
        ['initials' => 'AS', 'name' => 'Adebayo Stores Ltd', 'meta' => 'GTBank · 10:42', 'amount' => '185,000.00', 'confirmed' => true],
        ['initials' => 'CO', 'name' => 'Chioma Okeke', 'meta' => 'Access Bank · 10:18', 'amount' => '42,500.00', 'confirmed' => true],
        ['initials' => '?', 'name' => 'Screenshot from 0803 ••• 4412', 'meta' => 'No matching bank credit', 'amount' => '92,000.00', 'confirmed' => false],
    ];
@endphp

<aside {{ $attributes->merge(['class' => 'relative m-3 flex-1 flex-col justify-between gap-10 overflow-hidden rounded-[1.75rem] bg-brand-950 p-12 text-white xl:p-14']) }}>
    <div aria-hidden="true" class="pointer-events-none absolute inset-0">
        <div class="absolute -top-48 -right-40 size-[40rem] rounded-full bg-brand-500/25 blur-3xl"></div>
        <div class="absolute -bottom-56 -left-32 size-[34rem] rounded-full bg-teal-300/15 blur-3xl"></div>
        <div class="absolute inset-0 bg-[linear-gradient(to_right,rgb(255_255_255/0.05)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.05)_1px,transparent_1px)] bg-size-[56px_56px] [mask-image:radial-gradient(ellipse_at_60%_40%,black_20%,transparent_70%)]"></div>
    </div>

    <div class="relative flex max-w-xl flex-col gap-5">
        <span class="inline-flex w-fit items-center gap-2 rounded-full bg-white/[0.07] px-3 py-1 text-xs font-medium text-brand-100 ring-1 ring-white/15">
            <span class="size-1.5 rounded-full bg-brand-400 shadow-[0_0_8px] shadow-brand-400"></span>
            {{ __('Fake-alert protection') }}
        </span>

        <h2 class="text-4xl leading-[1.08] font-semibold tracking-tight text-balance xl:text-[3.25rem]">
            {{ __('Know every naira that hits your account is real.') }}
        </h2>

        <p class="max-w-md text-lg leading-relaxed text-brand-100/75">
            {{ __('Match every transfer to a real bank credit before you release goods, and keep clean books without the data entry.') }}
        </p>
    </div>

    <div class="relative mx-auto w-full max-w-md">
        <div class="rounded-2xl bg-white dark:bg-gray-900 p-1.5 text-gray-950 dark:text-white shadow-2xl shadow-black/50 ring-1 ring-white/10">
            <div class="flex items-center justify-between px-3.5 pt-2.5 pb-3">
                <p class="text-sm font-semibold">{{ __('Incoming transfers') }}</p>
                <span class="text-xs font-medium text-gray-400 dark:text-gray-500">{{ __('Today') }}</span>
            </div>

            <ul class="divide-y divide-gray-100 dark:divide-white/5 rounded-xl bg-gray-50 dark:bg-white/5 ring-1 ring-gray-100 dark:ring-white/10">
                @foreach ($transfers as $transfer)
                    <li class="flex items-center gap-3 px-3.5 py-3">
                        <span @class([
                            'grid size-9 shrink-0 place-items-center rounded-full text-xs font-semibold',
                            'bg-brand-100 dark:bg-brand-500/20 text-brand-800 dark:text-brand-300' => $transfer['confirmed'],
                            'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400' => ! $transfer['confirmed'],
                        ])>{{ $transfer['initials'] }}</span>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $transfer['name'] }}</p>
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $transfer['meta'] }}</p>
                        </div>

                        <div class="flex flex-col items-end gap-1">
                            <p class="text-sm font-semibold tabular-nums">₦{{ $transfer['amount'] }}</p>

                            @if ($transfer['confirmed'])
                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 dark:bg-brand-500/10 px-2 py-0.5 text-[0.7rem] font-semibold text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                                    <x-icon name="check" class="size-3" stroke-width="2.5" />
                                    {{ __('Confirmed') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-red-50 dark:bg-red-500/10 px-2 py-0.5 text-[0.7rem] font-semibold text-red-700 dark:text-red-300 ring-1 ring-red-600/15 dark:ring-red-400/20">
                                    <x-icon name="x-mark" class="size-3" stroke-width="2.5" />
                                    {{ __('Not received') }}
                                </span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="absolute -bottom-12 -left-10 flex items-center gap-3 rounded-xl bg-white dark:bg-gray-900 py-3 pr-5 pl-3 text-gray-950 dark:text-white shadow-xl shadow-black/30 ring-1 ring-black/5 dark:ring-white/10">
            <span class="grid size-8 place-items-center rounded-lg bg-brand-600 text-white">
                <x-icon name="shield-check" class="size-[1.1rem]" />
            </span>
            <div>
                <p class="text-sm font-semibold">{{ __('Matched to order #1042') }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('GTBank credit found · 2 min ago') }}</p>
            </div>
        </div>
    </div>

    <ul class="relative grid grid-cols-3 gap-6 border-t border-white/10 pt-8 text-sm">
        <li class="flex flex-col gap-2">
            <x-icon name="lock-closed" class="text-brand-300" />
            <span class="text-brand-100/80">{{ __('Read-only access to your bank alerts') }}</span>
        </li>
        <li class="flex flex-col gap-2">
            <x-icon name="eye" class="text-brand-300" />
            <span class="text-brand-100/80">{{ __('Your staff confirm every match') }}</span>
        </li>
        <li class="flex flex-col gap-2">
            <x-icon name="receipt" class="text-brand-300" />
            <span class="text-brand-100/80">{{ __('Invoices ready for NRS e-invoicing') }}</span>
        </li>
    </ul>
</aside>
