@props(['errors' => null, 'message' => null])

@if (($errors && $errors->any()) || $message)
    <div {{ $attributes->merge(['class' => 'mb-4 rounded-xl bg-danger-bg dark:bg-danger-text/15 border border-danger-text/30 p-gutter-lg text-body-md text-danger-text flex items-start gap-gutter-md']) }} role="alert">
        <x-icon name="error" class="w-5 h-5 mt-0.5" />
        <div class="flex-1 min-w-0">
            @if ($message)
                <p class="font-medium">{{ $message }}</p>
            @endif
            @if ($errors && $errors->any())
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif
