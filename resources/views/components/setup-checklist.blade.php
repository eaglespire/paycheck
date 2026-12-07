@props(['business' => null])

@php
    $completedSteps = $business ? 2 : 1;
    $totalSteps = 4;
@endphp

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200']) }}>
    <div class="flex flex-col gap-4 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-base font-semibold text-gray-950">{{ __('Get set up') }}</h2>
            <p class="text-sm text-gray-500">{{ __('Four quick steps before you start verifying payments.') }}</p>
        </div>

        <div class="flex items-center gap-3">
            <div class="h-1.5 w-36 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $totalSteps }}" aria-valuenow="{{ $completedSteps }}">
                <div class="h-full rounded-full bg-brand-600" style="width: {{ $completedSteps / $totalSteps * 100 }}%"></div>
            </div>
            <span class="text-sm font-medium text-gray-600 tabular-nums">{{ __(':done of :total', ['done' => $completedSteps, 'total' => $totalSteps]) }}</span>
        </div>
    </div>

    <ol class="divide-y divide-gray-100">
        <x-setup-step state="done" icon="envelope" :title="__('Verify your email')" :description="__('Your account is secured.')" />

        @if ($business)
            <x-setup-step state="done" icon="building-office" :title="__('Add your business')" :description="__(':name is set up.', ['name' => $business->name])" />
            <x-setup-step state="current" icon="building-library" :title="__('Add a bank account')" :description="__('The account your customers pay into.')" />
        @else
            <x-setup-step state="current" icon="building-office" :title="__('Add your business')" :description="__('Your business name, type and registration details.')" :href="route('businesses.create')" :action="__('Add business')" />
            <x-setup-step icon="building-library" :title="__('Add a bank account')" :description="__('The account your customers pay into.')" />
        @endif

        <x-setup-step icon="arrow-up-tray" :title="__('Upload your first statement')" :description="__('We turn it into clean, categorised records.')" />
    </ol>
</section>
