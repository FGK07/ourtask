@php
    $initialToasts = [];

    $statusMessage = session('success') ?? session('status');
    if (is_string($statusMessage) && $statusMessage !== '') {
        $initialToasts[] = [
            'id' => 'init-success-' . uniqid(),
            'type' => 'success',
            'message' => $statusMessage,
        ];
    }

    $errorMessage = session('error') ?? ($errors->any() ? $errors->first() : null);
    if (is_string($errorMessage) && $errorMessage !== '') {
        $initialToasts[] = [
            'id' => 'init-error-' . uniqid(),
            'type' => 'error',
            'message' => $errorMessage,
        ];
    }
@endphp

<div x-data="{
        toasts: [],
        init() {
            const initial = @js($initialToasts);
            initial.forEach((item) => this.add(item));
        },
        add(detail) {
            if (!detail || !detail.message) return;
            const id = detail.id || ('toast-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7));
            const type = detail.type === 'error' ? 'error' : 'success';
            this.toasts.push({ id, type, message: detail.message, visible: true });
            setTimeout(() => this.remove(id), 5000);
        },
        remove(id) {
            const target = this.toasts.find((t) => t.id === id);
            if (!target || !target.visible) return;
            target.visible = false;
            setTimeout(() => {
                this.toasts = this.toasts.filter((t) => t.id !== id);
            }, 320);
        }
     }"
     @notify.window="add($event.detail)"
     aria-live="polite"
     aria-atomic="true"
     class="fixed top-5 left-1/2 -translate-x-1/2 z-[100] flex flex-col items-center gap-2.5 pointer-events-none">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-show="toast.visible"
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="opacity-0 translate-x-4 scale-95"
             x-transition:enter-end="opacity-100 translate-x-0 scale-100"
             x-transition:leave="transition ease-in-out duration-300 transform"
             x-transition:leave-start="opacity-100 translate-x-0 scale-100"
             x-transition:leave-end="opacity-0 translate-x-4 scale-95"
             role="status"
             :class="toast.type === 'error'
                 ? 'bg-[#FFF0F1] border-[#F8C6CB] text-[#E05260] dark:bg-[#3A1C22] dark:text-[#FF9AA4] dark:border-[#7A2E39]'
                 : 'bg-[#F5F2FF] border-[#D4C5FF] text-[#5033A9] dark:bg-[#2A2247] dark:text-[#D4C5FF] dark:border-[#5033A9]'"
             class="pointer-events-auto inline-flex items-center gap-3 w-fit max-w-md rounded-xl border px-4 py-3 shadow-lg">
            <!-- Solid Icon Badge -->
            <span :class="toast.type === 'error' ? 'bg-[#E05260] text-white' : 'bg-[#7655D9] text-white'"
                  class="w-6 h-6 rounded-full inline-flex items-center justify-center shrink-0">
                <template x-if="toast.type === 'success'">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                    </svg>
                </template>
                <template x-if="toast.type === 'error'">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.47 5.47a.75.75 0 0 1 1.06 0L12 10.94l5.47-5.47a.75.75 0 1 1 1.06 1.06L13.06 12l5.47 5.47a.75.75 0 1 1-1.06 1.06L12 13.06l-5.47 5.47a.75.75 0 0 1-1.06-1.06L10.94 12 5.47 6.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </template>
            </span>

            <!-- Message -->
            <span class="font-label text-label-md leading-snug" x-text="toast.message"></span>

            <!-- Close Button (x) -->
            <button type="button"
                    @click="remove(toast.id)"
                    aria-label="Close notification"
                    class="ml-1 p-1 rounded-md opacity-70 hover:opacity-100 transition-opacity shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.47 5.47a.75.75 0 0 1 1.06 0L12 10.94l5.47-5.47a.75.75 0 1 1 1.06 1.06L13.06 12l5.47 5.47a.75.75 0 1 1-1.06 1.06L12 13.06l-5.47 5.47a.75.75 0 0 1-1.06-1.06L10.94 12 5.47 6.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>
    </template>
</div>
