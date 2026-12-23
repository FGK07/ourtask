@props(['class' => 'h-8'])

<img src="{{ asset('icons/OurTask Light Mode Logo.webp') }}"
     alt="{{ __('ourtask.app_name') }}"
     draggable="false"
     class="{{ $class }} w-auto object-contain dark:hidden">

<img src="{{ asset('icons/OurTask Dark Mode Logo.webp') }}"
     alt="{{ __('ourtask.app_name') }}"
     draggable="false"
     class="hidden {{ $class }} w-auto object-contain dark:block">
