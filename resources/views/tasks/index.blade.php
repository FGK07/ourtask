<x-app-layout>
    @if (($view ?? 'today') === 'inbox')
        <livewire:inbox.inbox-workspace />
    @else
        <livewire:tasks.task-workspace :view="$view" :filters="$filters ?? []" />
    @endif
</x-app-layout>
