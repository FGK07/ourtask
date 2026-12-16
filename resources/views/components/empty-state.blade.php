@props([
    'icon' => 'inbox',
    'title' => null,
    'message' => '',
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-dashed border-light-border dark:border-dark-border bg-light-surface-subtle/50 dark:bg-dark-surface-subtle/40 p-8 text-center flex flex-col items-center justify-center gap-gutter-sm']) }}>
    <span class="w-12 h-12 rounded-full bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center">
        <x-icon :name="$icon" class="w-6 h-6" />
    </span>
    @if($title)
        <h3 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ $title }}</h3>
    @endif
    <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted max-w-sm">
        {{ $message }}
    </p>
    @if(isset($action))
        <div class="pt-gutter-xs">
            {{ $action }}
        </div>
    @endif
</div>
