@php
    $isOwner = $role === \App\Enums\BusinessRole::Owner;
    $notAdded = __('Not added yet');
    $details = [
        __('Account type') => $business->type->label(),
        __('Professional services') => $business->is_professional_services ? __('Yes') : __('No'),
        __('Financial year starts') => now()->setDate(2000, $business->financial_year_start_month, 1)->translatedFormat('F'),
        __('CAC RC number') => $business->rc_number,
        __('Tax ID (TIN)') => $business->tin,
    ];
@endphp

<x-layouts.app :title="$business->name" :business="$business">
    <x-slot:description>
        <span class="inline-flex items-center gap-2">
            {{ $business->type->label() }}
            @if ($role)
                <span class="size-1 rounded-full bg-gray-300"></span>
                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700 ring-1 ring-brand-600/15">{{ $role->label() }}</span>
            @endif
        </span>
    </x-slot:description>

    {{-- Setting up the business is the owner's job, so only they see the checklist. --}}
    <div @class(['grid gap-6', 'xl:grid-cols-3' => $isOwner, 'lg:grid-cols-2' => ! $isOwner])>
        @if ($isOwner)
            <x-setup-checklist :business="$business" class="xl:col-span-2" />
        @endif

        <section class="flex flex-col rounded-2xl bg-white shadow-xs ring-1 ring-gray-200">
            <div class="border-b border-gray-100 px-6 py-5">
                <h2 class="text-base font-semibold text-gray-950">{{ __('Business details') }}</h2>
            </div>

            <dl class="divide-y divide-gray-100">
                @foreach ($details as $label => $value)
                    <div class="flex items-center justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-gray-500">{{ $label }}</dt>
                        <dd @class(['text-right text-sm', 'font-medium text-gray-950' => filled($value), 'text-gray-400' => blank($value)])>
                            {{ filled($value) ? $value : $notAdded }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    <x-module-grid />
</x-layouts.app>
