<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-gutter-xs px-4 py-2 btn-primary-gradient border border-transparent rounded-lg font-label text-label-md focus:outline-none focus:ring-2 focus:ring-focus-ring focus:ring-offset-2 dark:focus:ring-offset-dark-canvas disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-state-change ease-state-change']) }}>
    {{ $slot }}
</button>
