@php
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5';
    $today = now(config('app.display_timezone'))->toDateString();
    $yesterday = now(config('app.display_timezone'))->subDay()->toDateString();
@endphp

<x-layouts.app :title="__('Activity')" :business="$business" :eyebrow="$business->name">
    <x-slot:description>
        {{ __('Who changed what in this business, and when. Entries can’t be edited or deleted.') }}
    </x-slot:description>

    <div class="flex flex-col gap-6">
        @if ($days->isEmpty())
            <section class="flex flex-col items-center gap-4 rounded-2xl bg-white dark:bg-gray-900 px-6 py-16 text-center shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                <span class="grid size-14 place-items-center rounded-2xl bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                    <x-icon name="clock" class="size-7" />
                </span>
                <div class="flex max-w-sm flex-col gap-1">
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('No activity yet') }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Changes to the team and bank accounts will appear here as they happen.') }}</p>
                </div>
            </section>
        @else
            @foreach ($days as $day => $dayEntries)
                <section class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10" aria-labelledby="day-{{ $day }}">
                    <h2 id="day-{{ $day }}" class="border-b border-gray-100 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.03] px-5 py-2.5 text-xs font-semibold text-gray-500 dark:text-gray-400">
                        @if ($day === $today)
                            {{ __('Today') }}
                        @elseif ($day === $yesterday)
                            {{ __('Yesterday') }}
                        @else
                            {{ $dayEntries->first()->happenedAt()->translatedFormat('l j F Y') }}
                        @endif
                    </h2>

                    <ul class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($dayEntries as $entry)
                            @php
                                $device = $entry->deviceSummary();
                            @endphp
                            <li class="flex items-start gap-3.5 px-5 py-3.5">
                                <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full bg-gray-50 dark:bg-white/5 text-gray-500 dark:text-gray-400 ring-1 ring-gray-200 dark:ring-white/10">
                                    <x-icon :name="$entry->event->icon()" class="size-4!" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm text-gray-950 dark:text-white">{{ $entry->description() }}</p>
                                    @if ($entry->ip_address || $device)
                                        <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                            {{ collect([$device, $entry->ip_address])->filter()->implode(' · ') }}
                                        </p>
                                    @endif
                                </div>
                                <time datetime="{{ $entry->created_at->toIso8601String() }}" class="shrink-0 pt-0.5 text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums" title="{{ $entry->happenedAt()->translatedFormat('j F Y, H:i:s T') }}">
                                    {{ $entry->happenedAt()->format('H:i') }}
                                </time>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            @if ($entries->hasPages())
                <nav class="flex items-center justify-between gap-3" aria-label="{{ __('Pages') }}">
                    @if ($entries->previousPageUrl())
                        <a href="{{ route('businesses.activity', $business) }}" class="{{ $secondaryButton }}">{{ __('Back to latest') }}</a>
                    @else
                        <span></span>
                    @endif

                    @if ($entries->nextPageUrl())
                        <a href="{{ $entries->nextPageUrl() }}" class="{{ $secondaryButton }}">
                            {{ __('Older activity') }}
                            <x-icon name="arrow-right" class="size-4!" />
                        </a>
                    @endif
                </nav>
            @endif

            <p class="flex items-start gap-2 text-xs text-gray-500 dark:text-gray-400">
                <x-icon name="information-circle" class="size-4! text-gray-400 dark:text-gray-500" />
                {{ __('Times are in :timezone time. IP addresses and browser details are cleared after :months months.', [
                    'timezone' => str_replace('_', ' ', Str::afterLast(config('app.display_timezone'), '/')),
                    'months' => config('audit.forget_request_details_after_months'),
                ]) }}
            </p>
        @endif
    </div>
</x-layouts.app>
