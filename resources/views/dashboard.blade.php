<x-layouts.app
    :title="__('Welcome, :name', ['name' => auth()->user()->firstName()])"
    :description="__('Let’s get your business set up. It only takes a few minutes.')"
>
    <section class="overflow-hidden rounded-2xl bg-white shadow-xs ring-1 ring-gray-200">
        <div class="flex flex-col gap-4 border-b border-gray-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-gray-950">{{ __('Get set up') }}</h2>
                <p class="text-sm text-gray-500">{{ __('Four quick steps before you start verifying payments.') }}</p>
            </div>

            <div class="flex items-center gap-3">
                <div class="h-1.5 w-36 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-valuemin="0" aria-valuemax="4" aria-valuenow="1">
                    <div class="h-full w-1/4 rounded-full bg-brand-600"></div>
                </div>
                <span class="text-sm font-medium text-gray-600 tabular-nums">{{ __(':done of :total', ['done' => 1, 'total' => 4]) }}</span>
            </div>
        </div>

        <ol class="divide-y divide-gray-100">
            <x-setup-step state="done" icon="envelope" :title="__('Verify your email')" :description="__('Your account is secured.')" />
            <x-setup-step state="current" icon="building-office" :title="__('Add your business')" :description="__('Your business name, CAC and TIN details.')" />
            <x-setup-step icon="building-library" :title="__('Add a bank account')" :description="__('The account your customers pay into.')" />
            <x-setup-step icon="arrow-up-tray" :title="__('Upload your first statement')" :description="__('We turn it into clean, categorised records.')" />
        </ol>
    </section>

    <section class="flex flex-col gap-4">
        <h2 class="text-sm font-semibold text-gray-950">{{ __('What you can do with :app', ['app' => config('app.name')]) }}</h2>

        <div class="grid gap-4 md:grid-cols-3">
            <x-module-card icon="shield-check" :title="__('Payments')" :description="__('Confirm every transfer against a real bank credit before you release goods.')" />
            <x-module-card icon="document-text" :title="__('Statements')" :description="__('Upload a bank statement PDF and get categorised transactions and your turnover.')" />
            <x-module-card icon="receipt" :title="__('Invoices')" :description="__('Send professional invoices on WhatsApp, with NRS e-invoicing when you need it.')" />
        </div>
    </section>
</x-layouts.app>
