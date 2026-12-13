@props(['business' => null])

<section {{ $attributes->merge(['class' => 'flex flex-col gap-4']) }}>
    <div class="flex items-end justify-between gap-4">
        <div>
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Coming to :app', ['app' => config('app.name')]) }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Three tools, one account. They switch on as each one launches.') }}</p>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        <x-module-card icon="shield-check" :title="__('Payments')" :status="__('Coming soon')" :description="__('Confirm every transfer against a real bank credit before you release goods.')">
            <x-slot:preview>
                <div class="flex flex-col gap-2">
                    @foreach ([['AS', 'Adebayo Stores', '₦185,000', true], ['?', 'Screenshot · 0803…4412', '₦92,000', false], ['CO', 'Chioma Okeke', '₦42,500', true]] as [$initials, $name, $amount, $confirmed])
                        <div class="flex items-center gap-2.5 rounded-lg bg-white dark:bg-gray-900 px-3 py-2 shadow-xs ring-1 ring-gray-200/80 dark:ring-white/10">
                            <span @class([
                                'grid size-6 shrink-0 place-items-center rounded-full text-[0.6rem] font-semibold',
                                'bg-brand-100 dark:bg-brand-500/20 text-brand-800 dark:text-brand-300' => $confirmed,
                                'bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400' => ! $confirmed,
                            ])>{{ $initials }}</span>
                            <span class="min-w-0 flex-1 truncate text-xs font-medium text-gray-700 dark:text-gray-200">{{ $name }}</span>
                            <span class="text-xs font-semibold text-gray-950 dark:text-white tabular-nums">{{ $amount }}</span>
                            <span @class([
                                'grid size-[1.125rem] shrink-0 place-items-center rounded-full',
                                'bg-brand-600 text-white' => $confirmed,
                                'bg-red-500 text-white' => ! $confirmed,
                            ])><x-icon :name="$confirmed ? 'check' : 'x-mark'" class="size-3" stroke-width="2.5" /></span>
                        </div>
                    @endforeach
                </div>
            </x-slot:preview>
        </x-module-card>

        <x-module-card
            icon="document-text"
            :title="__('Statements')"
            :status="__('Coming soon')"
            :href="$business && auth()->user()?->can('manageStatements', $business) ? route('businesses.statements', $business) : null"
            :description="__('Upload a bank statement PDF and get categorised transactions and your turnover.')"
        >
            <x-slot:preview>
                <div class="rounded-lg bg-white dark:bg-gray-900 p-3 shadow-xs ring-1 ring-gray-200/80 dark:ring-white/10">
                    <div class="flex items-baseline justify-between">
                        <span class="text-[0.65rem] font-medium text-gray-500 dark:text-gray-400">{{ __('Income by month') }}</span>
                        <span class="text-xs font-semibold text-gray-950 dark:text-white tabular-nums">₦4.2m</span>
                    </div>
                    <div class="mt-3 flex h-20 items-end gap-1.5">
                        @foreach ([38, 52, 44, 66, 58, 74, 62, 88, 70, 92] as $index => $height)
                            <span @class(['flex-1 rounded-t-sm', 'bg-brand-600' => $index === 9, 'bg-brand-200' => $index !== 9]) style="height: {{ $height }}%"></span>
                        @endforeach
                    </div>
                </div>
            </x-slot:preview>
        </x-module-card>

        <x-module-card icon="receipt" :title="__('Invoices')" :status="__('Coming soon')" :description="__('Send professional invoices on WhatsApp, with NRS e-invoicing when you need it.')">
            <x-slot:preview>
                <div class="flex gap-3 rounded-lg bg-white dark:bg-gray-900 p-3 shadow-xs ring-1 ring-gray-200/80 dark:ring-white/10">
                    <div class="flex flex-1 flex-col gap-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-gray-950 dark:text-white">INV-0042</span>
                            <span class="rounded-full bg-brand-50 dark:bg-brand-500/10 px-1.5 py-0.5 text-[0.6rem] font-semibold text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">{{ __('IRN issued') }}</span>
                        </div>
                        <span class="h-1.5 w-3/4 rounded-full bg-gray-100 dark:bg-white/10"></span>
                        <span class="h-1.5 w-1/2 rounded-full bg-gray-100 dark:bg-white/10"></span>
                        <div class="mt-1 flex items-baseline justify-between border-t border-dashed border-gray-200 dark:border-white/10 pt-2">
                            <span class="text-[0.65rem] text-gray-500 dark:text-gray-400">{{ __('Total') }}</span>
                            <span class="text-xs font-semibold text-gray-950 dark:text-white tabular-nums">₦350,000</span>
                        </div>
                    </div>
                    <div class="grid size-16 shrink-0 grid-cols-5 gap-0.5 rounded-md bg-white dark:bg-gray-900 p-1 ring-1 ring-gray-200 dark:ring-white/10">
                        @foreach ([1,1,1,0,1, 1,0,1,1,0, 1,1,0,1,1, 0,1,1,0,1, 1,0,1,1,1] as $cell)
                            <span @class(['rounded-[1px]', 'bg-gray-900 dark:bg-gray-200' => $cell, 'bg-transparent' => ! $cell])></span>
                        @endforeach
                    </div>
                </div>
            </x-slot:preview>
        </x-module-card>
    </div>
</section>
