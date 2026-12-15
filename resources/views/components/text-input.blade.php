@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary rounded-md shadow-sm']) }}>
