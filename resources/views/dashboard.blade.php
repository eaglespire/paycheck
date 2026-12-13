@use('App\Enums\BusinessType')

@php
    $paths = [
        [
            'type' => BusinessType::Business,
            'icon' => 'building-storefront',
            'title' => __('I run a business'),
            'description' => __('Verify customer transfers, turn statements into records and send invoices.'),
            'points' => [__('Stop fake transfer alerts'), __('Track turnover against the ₦100m threshold'), __('NRS-ready invoices')],
        ],
        [
            'type' => BusinessType::Practice,
            'icon' => 'briefcase',
            'title' => __('I’m an accountant or bookkeeper'),
            'description' => __('Manage your clients’ statements and invoices from one firm account.'),
            'points' => [__('All your clients in one place'), __('Bulk statement conversion'), __('E-invoicing for every client')],
        ],
    ];
@endphp

<x-layouts.app
    :title="__('Welcome, :name', ['name' => auth()->user()->firstName()])"
    :description="__('Let’s set up your account. Which of these sounds like you?')"
>
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($paths as $path)
            <a
                href="{{ route('businesses.create', ['type' => $path['type']->value]) }}"
                class="group relative flex flex-col gap-5 rounded-2xl bg-white dark:bg-gray-900 p-6 shadow-xs ring-1 ring-gray-200 dark:ring-white/10 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-brand-600/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                <div class="flex items-start justify-between">
                    <span class="grid size-11 place-items-center rounded-xl bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20 transition group-hover:bg-brand-700 dark:group-hover:bg-brand-600 group-hover:text-white">
                        <x-icon :name="$path['icon']" class="size-5" />
                    </span>
                    <span class="grid size-8 place-items-center rounded-full text-gray-400 dark:text-gray-500 transition group-hover:bg-brand-50 dark:group-hover:bg-brand-500/10 group-hover:text-brand-700 dark:group-hover:text-brand-400">
                        <x-icon name="arrow-right" class="size-4" />
                    </span>
                </div>

                <div class="flex flex-1 flex-col gap-1.5">
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">{{ $path['title'] }}</h2>
                    <p class="text-sm leading-relaxed text-gray-500 dark:text-gray-400">{{ $path['description'] }}</p>
                </div>

                <ul class="flex flex-col gap-2 border-t border-gray-100 dark:border-white/10 pt-4">
                    @foreach ($path['points'] as $point)
                        <li class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                            <x-icon name="check-circle" class="size-4 text-brand-600 dark:text-brand-400" />
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </a>
        @endforeach
    </div>

    <x-module-grid />
</x-layouts.app>
