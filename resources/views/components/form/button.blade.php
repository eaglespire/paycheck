<button {{ $attributes->merge([
    'type' => 'submit',
    'class' => 'inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-700 dark:bg-brand-600 px-4 text-[0.95rem] font-semibold text-white shadow-[inset_0_1px_0_0_rgb(255_255_255/0.14),0_1px_2px_0_rgb(0_0_0/0.1)] ring-1 ring-brand-800 dark:ring-brand-500 transition hover:bg-brand-800 dark:hover:bg-brand-500 focus-visible:ring-4 focus-visible:ring-brand-600/25 focus-visible:outline-none active:translate-y-px disabled:cursor-not-allowed disabled:opacity-70',
]) }}>
    {{ $slot }}
</button>
