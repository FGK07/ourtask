@props(['country' => 'id'])

<span {{ $attributes->merge(['class' => 'inline-flex h-5 w-5 shrink-0 overflow-hidden rounded-full']) }} aria-hidden="true">
    @if ($country === 'id')
        <svg class="h-full w-full" viewBox="0 0 20 20" fill="none">
            <rect width="20" height="20" fill="#FFFFFF"></rect>
            <rect width="20" height="10" fill="#CE1126"></rect>
        </svg>
    @else
        <svg class="h-full w-full" viewBox="0 0 20 20" fill="none">
            <rect width="20" height="20" fill="#012169"></rect>
            <path d="M0 0L20 20M20 0L0 20" stroke="#FFFFFF" stroke-width="4"></path>
            <path d="M0 0L20 20M20 0L0 20" stroke="#C8102E" stroke-width="2"></path>
            <path d="M10 0V20M0 10H20" stroke="#FFFFFF" stroke-width="6"></path>
            <path d="M10 0V20M0 10H20" stroke="#C8102E" stroke-width="3"></path>
        </svg>
    @endif
</span>
