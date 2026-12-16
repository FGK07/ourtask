<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-gutter-xs px-4 py-2 bg-danger-text hover:opacity-90 active:opacity-80 border border-transparent rounded-lg font-label text-label-md text-white focus:outline-none focus:ring-2 focus:ring-danger-text focus:ring-offset-2 dark:focus:ring-offset-dark-canvas disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-state-change ease-state-change']) }}>
    {{ $slot }}
</button>
