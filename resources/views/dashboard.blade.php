<x-layouts.app
    :title="__('Welcome, :name', ['name' => auth()->user()->firstName()])"
    :description="__('Let’s get your business set up. It only takes a few minutes.')"
>
    <x-setup-checklist />

    <x-module-grid />
</x-layouts.app>
