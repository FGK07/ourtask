import Alpine from 'alpinejs';

document.addEventListener('DOMContentLoaded', () => {
    if (!window.Livewire && !window.Alpine) {
        window.Alpine = Alpine;
        Alpine.start();
    }
});
