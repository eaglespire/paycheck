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
            'description' => __('Manage your clients’ statements and invoices from one practice account.'),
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
                class="group relative flex flex-col gap-5 rounded-2xl bg-white p-6 shadow-xs ring-1 ring-gray-200 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-brand-600/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                <div class="flex items-start justify-between">
                    <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-600/15 transition group-hover:bg-brand-700 group-hover:text-white">
                        <x-icon :name="$path['icon']" class="size-5" />
                    </span>
                    <span class="grid size-8 place-items-center rounded-full text-gray-400 transition group-hover:bg-brand-50 group-hover:text-brand-700">
                        <x-icon name="arrow-right" class="size-4" />
                    </span>
                </div>

                <div class="flex flex-1 flex-col gap-1.5">
                    <h2 class="text-lg font-semibold text-gray-950">{{ $path['title'] }}</h2>
                    <p class="text-sm leading-relaxed text-gray-500">{{ $path['description'] }}</p>
                </div>

                <ul class="flex flex-col gap-2 border-t border-gray-100 pt-4">
                    @foreach ($path['points'] as $point)
                        <li class="flex items-center gap-2 text-sm text-gray-700">
                            <x-icon name="check-circle" class="size-4 text-brand-600" />
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </a>
        @endforeach
    </div>

    <x-module-grid />
</x-layouts.app>
