@props(['current'])

{{-- $businesses is provided by App\View\Composers\BusinessSwitcherComposer. --}}

<div x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false" {{ $attributes->merge(['class' => 'relative']) }}>
    <button
        type="button"
        @click="open = ! open"
        :aria-expanded="open"
        aria-haspopup="true"
        class="flex w-full items-center gap-3 rounded-xl bg-white p-2 text-left ring-1 ring-gray-200 transition hover:ring-gray-300 dark:bg-white/5 dark:ring-white/10 dark:hover:ring-white/20"
    >
        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand-950 text-sm font-semibold text-white dark:bg-brand-700">
            {{ \Illuminate\Support\Str::of($current->name)->substr(0, 1)->upper() }}
        </span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $current->name }}</span>
            <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $current->type->label() }}</span>
        </span>
        <x-icon name="chevron-up-down" class="size-4 text-gray-400" />
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition.origin.top
        class="absolute inset-x-0 z-20 mt-2 rounded-xl bg-white p-1.5 shadow-lg ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10"
    >
        <div class="max-h-80 overflow-y-auto">
            @php
                $groups = collect([__('Your businesses') => $businesses])
                    ->merge($clientGroups->mapWithKeys(fn ($clients, $practiceName) => [__('Clients of :practice', ['practice' => $practiceName]) => $clients]))
                    ->filter(fn ($group) => $group->isNotEmpty());
            @endphp

            @foreach ($groups as $heading => $group)
                <p @class(['px-2.5 pt-1.5 pb-1 text-[0.7rem] font-semibold tracking-wider text-gray-400 uppercase', 'mt-1 border-t border-gray-100 pt-2.5 dark:border-white/10' => ! $loop->first])>{{ $heading }}</p>

                <ul>
                    @foreach ($group as $business)
                        <li>
                            <a
                                href="{{ route('businesses.overview', $business) }}"
                                @if ($business->is($current)) aria-current="page" @endif
                                class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-gray-50 dark:hover:bg-white/5"
                            >
                                <span class="grid size-6 shrink-0 place-items-center rounded-md bg-gray-100 text-xs font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">
                                    {{ \Illuminate\Support\Str::of($business->name)->substr(0, 1)->upper() }}
                                </span>
                                <span class="min-w-0 flex-1 truncate font-medium text-gray-800 dark:text-gray-200">{{ $business->name }}</span>
                                @if ($business->is($current))
                                    <x-icon name="check" class="size-4 text-brand-700 dark:text-brand-400" stroke-width="2" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>

        <div class="mt-1 border-t border-gray-100 pt-1 dark:border-white/10">
            <a href="{{ route('businesses.create') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5">
                <span class="grid size-6 place-items-center rounded-md border border-dashed border-gray-300 text-gray-400 dark:border-white/20">
                    <x-icon name="plus" class="size-3.5" stroke-width="2" />
                </span>
                {{ __('Add another business') }}
            </a>
        </div>
    </div>
</div>
