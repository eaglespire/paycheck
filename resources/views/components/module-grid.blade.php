<section class="flex flex-col gap-4">
    <h2 class="text-sm font-semibold text-gray-950">{{ __('What you can do with :app', ['app' => config('app.name')]) }}</h2>

    <div class="grid gap-4 md:grid-cols-3">
        <x-module-card icon="shield-check" :title="__('Payments')" :description="__('Confirm every transfer against a real bank credit before you release goods.')" />
        <x-module-card icon="document-text" :title="__('Statements')" :description="__('Upload a bank statement PDF and get categorised transactions and your turnover.')" />
        <x-module-card icon="receipt" :title="__('Invoices')" :description="__('Send professional invoices on WhatsApp, with NRS e-invoicing when you need it.')" />
    </div>
</section>
