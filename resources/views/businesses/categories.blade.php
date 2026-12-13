@use('App\Enums\CategoryKind')

@php
    $subtleButton = 'inline-flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-sm font-semibold text-gray-600 dark:text-gray-300 transition hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-950 dark:hover:text-white disabled:opacity-60';
    $dangerButton = 'inline-flex h-8 items-center rounded-lg bg-red-600 px-3 text-sm font-semibold text-white shadow-xs transition hover:bg-red-700 disabled:opacity-60';
    $secondaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-white dark:bg-gray-900 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-xs ring-1 ring-gray-300 dark:ring-white/15 transition hover:bg-gray-50 dark:hover:bg-white/5';
    $primaryButton = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-sm font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 disabled:opacity-60';
    $timezone = config('app.display_timezone');

    $headings = [
        CategoryKind::Income->value => [__('Income'), __('Money you earn. Only money in under these counts toward turnover.')],
        CategoryKind::Expense->value => [__('Expenses'), __('Money you spend running the business.')],
        CategoryKind::Transfer->value => [__('Transfers'), __('Money moving between your own accounts. Neither earned nor spent.')],
        CategoryKind::Financing->value => [__('Financing'), __('Loans, repayments and money the owners put in or take out.')],
    ];
@endphp

<x-layouts.app :title="__('Categories')" :business="$business" :eyebrow="$business->name">
    <x-slot:description>
        {{ __('How the rows on your statements are grouped. Rename them to match your books.') }}
    </x-slot:description>

    @if ($canEdit)
        <x-slot:actions>
            <button type="button" x-data @click="$dispatch('open-add-category')" class="{{ $primaryButton }}">
                <x-icon name="plus" class="size-4" />
                {{ __('Add category') }}
            </button>
        </x-slot:actions>
    @endif

    <div x-data="{ adding: false, showArchived: false }" @open-add-category.window="adding = true" @keydown.escape.window="adding = false" class="flex flex-col gap-6">
        <div class="grid items-start gap-6 lg:grid-cols-2">
            @foreach ($groups as $kind => $categories)
                <section class="flex flex-col overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
                    <div class="flex flex-col gap-0.5 border-b border-gray-100 dark:border-white/10 px-5 py-4">
                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $headings[$kind][0] }}</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $headings[$kind][1] }}</p>
                    </div>

                    <ul class="divide-y divide-gray-100 dark:divide-white/5">
                        @forelse ($categories as $category)
                            <li
                                x-data="{ renaming: false }"
                                @if ($category->isArchived()) x-cloak x-show="showArchived" @endif
                                @class(['flex min-h-14 items-center gap-3 px-5 py-2.5', 'bg-gray-50/70 dark:bg-white/[0.03]' => $category->isArchived()])
                            >
                                @if ($canEdit)
                                <form
                                    x-show="renaming"
                                    x-cloak
                                    x-data="apiForm({
                                        url: @js(route('api.v1.businesses.categories.update', [$business, $category])),
                                        method: 'PATCH',
                                        fields: { name: @js($category->name) },
                                        flash: @js(__('Category renamed to “:name”.')),
                                    })"
                                    @submit.prevent="submit"
                                    @keydown.escape.stop="renaming = false"
                                    class="flex flex-1 flex-col gap-1.5"
                                    novalidate
                                >
                                    <div class="flex items-center gap-2">
                                        <label for="rename-{{ $category->ulid }}" class="sr-only">{{ __('New name for :name', ['name' => $category->name]) }}</label>
                                        <input
                                            id="rename-{{ $category->ulid }}"
                                            x-model="form.name"
                                            x-effect="renaming && $nextTick(() => $el.select())"
                                            maxlength="100"
                                            :class="hasError('name') && 'border-red-400! focus:ring-red-500/10!'"
                                            class="block h-9 w-full min-w-0 flex-1 rounded-lg border border-gray-300 dark:border-white/15 bg-white dark:bg-gray-900 px-3 text-sm text-gray-950 dark:text-white shadow-xs focus:border-brand-600 focus:ring-4 focus:ring-brand-600/15 dark:focus:ring-brand-400/20 focus:outline-none"
                                        >
                                        <button type="submit" :disabled="submitting" class="inline-flex h-9 items-center rounded-lg bg-brand-700 dark:bg-brand-600 px-3 text-sm font-semibold text-white ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 disabled:opacity-60">{{ __('Save') }}</button>
                                        <button type="button" @click="renaming = false; errors = {}; form.name = @js($category->name)" class="{{ $subtleButton }}">{{ __('Cancel') }}</button>
                                    </div>
                                    <p x-show="errors.name || message" x-text="errors.name || message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                                </form>
                                @endif


                                <div x-show="! renaming" class="flex min-w-0 flex-1 flex-col">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <p @class(['truncate text-sm font-medium', 'text-gray-950 dark:text-white' => ! $category->isArchived(), 'text-gray-500 dark:text-gray-400' => $category->isArchived()])>{{ $category->name }}</p>
                                        @if ($category->isArchived())
                                            <span class="shrink-0 rounded-md bg-gray-200/70 dark:bg-white/15 px-1.5 py-0.5 text-[11px] font-semibold text-gray-600 dark:text-gray-300">{{ __('Archived') }}</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 tabular-nums">{{ trans_choice(':count row|:count rows', $category->transactions_count, ['count' => number_format($category->transactions_count)]) }}</p>
                                </div>

                                @if ($canEdit)
                                    <div x-show="! renaming" class="flex shrink-0 items-center gap-0.5">
                                        <div
                                            x-data="apiAction({
                                                url: @js(route('api.v1.businesses.categories.update', [$business, $category])),
                                                method: 'PATCH',
                                                flash: @js($category->isArchived() ? __('“:name” is back in the category list.', ['name' => $category->name]) : __('“:name” archived. Its rows keep it.', ['name' => $category->name])),
                                            })"
                                            class="contents"
                                        >
                                            <button type="button" @click="renaming = true" class="{{ $subtleButton }}" aria-label="{{ __('Rename :name', ['name' => $category->name]) }}">{{ __('Rename') }}</button>
                                            <button type="button" @click="run({ archived: @js(! $category->isArchived()) })" :disabled="busy" class="{{ $subtleButton }}">
                                                {{ $category->isArchived() ? __('Restore') : __('Archive') }}
                                            </button>
                                        </div>

                                        @if ($category->transactions_count === 0)
                                            <div
                                                x-data="apiAction({
                                                    url: @js(route('api.v1.businesses.categories.destroy', [$business, $category])),
                                                    method: 'DELETE',
                                                    confirm: true,
                                                    flash: @js(__('“:name” deleted.', ['name' => $category->name])),
                                                })"
                                                class="flex items-center gap-0.5"
                                            >
                                                <button type="button" x-show="! confirming" @click="run()" class="{{ $subtleButton }} px-2!" aria-label="{{ __('Delete :name', ['name' => $category->name]) }}">
                                                    <x-icon name="trash" class="size-4" />
                                                </button>
                                                <button type="button" x-cloak x-show="confirming" @click="cancel()" class="{{ $subtleButton }}">{{ __('Keep') }}</button>
                                                <button type="button" x-cloak x-show="confirming" @click="run()" :disabled="busy" class="{{ $dangerButton }}">{{ __('Delete') }}</button>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </li>
                        @empty
                            <li class="px-5 py-6 text-sm text-gray-500 dark:text-gray-400">{{ __('No categories here yet.') }}</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>

        @if ($archivedCount > 0)
            <button type="button" @click="showArchived = ! showArchived" class="self-start text-sm font-medium text-brand-700 dark:text-brand-400 hover:text-brand-800 dark:hover:text-brand-300">
                <span x-show="! showArchived">{{ trans_choice('Show :count archived category|Show :count archived categories', $archivedCount) }}</span>
                <span x-cloak x-show="showArchived">{{ __('Hide archived categories') }}</span>
            </button>
        @endif

        {{-- Rules --}}
        <section class="overflow-hidden rounded-2xl bg-white dark:bg-gray-900 shadow-xs ring-1 ring-gray-200 dark:ring-white/10">
            <div class="flex flex-col gap-0.5 border-b border-gray-100 dark:border-white/10 px-5 py-4">
                <h2 class="flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                    {{ __('Rules') }}
                    <span class="rounded-full bg-gray-100 dark:bg-white/10 px-2 py-0.5 text-xs font-semibold text-gray-600 dark:text-gray-300 tabular-nums">{{ $rules->count() }}</span>
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Rows whose description contains a rule’s words are filed for you when a statement is read, and marked “auto”.') }}</p>
            </div>

            @if ($rules->isEmpty())
                <div class="flex flex-col items-center gap-3 px-6 py-10 text-center">
                    <span class="grid size-11 place-items-center rounded-xl bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-400 ring-1 ring-brand-600/15 dark:ring-brand-400/20">
                        <x-icon name="sparkles" class="size-5" />
                    </span>
                    <div class="flex max-w-sm flex-col gap-1">
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('No rules yet') }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('When you categorise a row on a statement, we’ll offer to do the same for rows like it, and remember that for next time.') }}</p>
                    </div>
                </div>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($rules as $rule)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-1.5 px-5 py-3">
                            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                                <p class="text-sm text-gray-950 dark:text-white">
                                    <span class="text-gray-500 dark:text-gray-400">{{ $rule->direction->value === 'credit' ? __('Money in containing') : __('Money out containing') }}</span>
                                    <span class="rounded-md bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 font-mono text-[13px] font-medium">{{ $rule->phrase }}</span>
                                    <x-icon name="arrow-right" class="mx-0.5 inline size-3.5 text-gray-400 dark:text-gray-500" />
                                    <span class="font-medium">{{ $rule->category->name }}</span>
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $rule->creator
                                        ? __('Added by :name on :date', ['name' => $rule->creator->name, 'date' => $rule->created_at->setTimezone($timezone)->translatedFormat('j M Y')])
                                        : __('Added on :date', ['date' => $rule->created_at->setTimezone($timezone)->translatedFormat('j M Y')]) }}
                                </p>
                            </div>

                            @if ($canEdit)
                                <div
                                    x-data="apiAction({
                                        url: @js(route('api.v1.businesses.category-rules.destroy', [$business, $rule])),
                                        method: 'DELETE',
                                        confirm: true,
                                        flash: @js(__('Rule deleted. Rows it already filed keep their category.')),
                                    })"
                                    class="flex items-center gap-1"
                                >
                                    <button type="button" x-show="! confirming" @click="run()" class="{{ $subtleButton }}">{{ __('Delete') }}</button>
                                    <span x-cloak x-show="confirming" class="text-sm text-gray-600 dark:text-gray-300">{{ __('Delete this rule?') }}</span>
                                    <button type="button" x-cloak x-show="confirming" @click="cancel()" class="{{ $subtleButton }}">{{ __('Keep') }}</button>
                                    <button type="button" x-cloak x-show="confirming" @click="run()" :disabled="busy" class="{{ $dangerButton }}">{{ __('Delete') }}</button>
                                    <p x-cloak x-show="error" x-text="error" role="alert" class="basis-full text-sm text-red-600 dark:text-red-400"></p>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <p class="flex items-start gap-2 border-t border-gray-100 dark:border-white/10 bg-gray-50/60 dark:bg-white/[0.03] px-5 py-3 text-xs text-gray-500 dark:text-gray-400">
                <x-icon name="information-circle" class="size-4! shrink-0 text-gray-400 dark:text-gray-500" />
                {{ __('We also file common bank lines for you, like SMS alert fees, stamp duty, EMTL, airtime and electricity, as long as their category hasn’t been archived.') }}
            </p>
        </section>

        {{-- Add a category --}}
        @if ($canEdit)
            <x-dialog show="adding" :label="__('Add a category')">
                <form
                    x-data="apiForm({
                        url: @js(route('api.v1.businesses.categories.store', $business)),
                        fields: { name: '', kind: 'expense' },
                        flash: @js(__('Category “:name” added.')),
                    })"
                    @submit.prevent="submit"
                    novalidate
                >
                    <div class="flex items-start justify-between gap-4 px-6 pt-6">
                        <div>
                            <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ __('Add a category') }}</h2>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('It shows up in the category list on every statement.') }}</p>
                        </div>
                        <button type="button" @click="adding = false" class="-mt-1 -mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10 hover:text-gray-600 dark:hover:text-gray-200">
                            <x-icon name="x-mark" class="size-4" />
                            <span class="sr-only">{{ __('Close') }}</span>
                        </button>
                    </div>

                    <div class="flex flex-col gap-5 px-6 py-6">
                        <x-form.input name="name" model="form.name" :label="__('Name')" maxlength="100" :placeholder="__('e.g. Delivery costs')" />

                        <fieldset class="flex flex-col gap-2">
                            <legend class="mb-2 text-sm font-medium text-gray-800 dark:text-gray-200">{{ __('Kind') }}</legend>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach (CategoryKind::cases() as $kind)
                                    <label :class="form.kind === @js($kind->value) ? 'border-brand-600 bg-brand-50/60 dark:bg-brand-500/10 ring-1 ring-brand-600' : 'border-gray-200 dark:border-white/10 hover:border-gray-300 dark:hover:border-white/25'" class="flex cursor-pointer flex-col gap-0.5 rounded-lg border px-3 py-2.5 transition has-focus-visible:ring-2 has-focus-visible:ring-brand-600/40">
                                        <input type="radio" value="{{ $kind->value }}" x-model="form.kind" class="sr-only">
                                        <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $kind->label() }}</span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ match ($kind) {
                                            CategoryKind::Income => __('Money in'),
                                            CategoryKind::Expense => __('Money out'),
                                            default => __('Money in or out'),
                                        } }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p x-cloak x-show="hasError('kind')" x-text="errors.kind" class="text-sm text-red-600 dark:text-red-400"></p>
                        </fieldset>

                        <p x-cloak x-show="message" x-text="message" role="alert" class="text-sm text-red-600 dark:text-red-400"></p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 dark:border-white/10 bg-gray-50/70 dark:bg-white/[0.03] px-6 py-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="adding = false" class="{{ $secondaryButton }}">{{ __('Cancel') }}</button>
                        <button type="submit" :disabled="submitting" class="{{ $primaryButton }}">{{ __('Add category') }}</button>
                    </div>
                </form>
            </x-dialog>
        @endif
    </div>
</x-layouts.app>
