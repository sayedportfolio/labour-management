import toastr from 'toastr';
import 'toastr/build/toastr.min.css';

// Make toastr globally available
window.toastr = toastr;

// Livewire 3.4 → Toastr bridge
document.addEventListener('livewire:initialized', () => {
    Livewire.on('toast', (payload = {}) => {
        const type = payload.type ?? 'info';
        const message = payload.message ?? '';
        const title = payload.title ?? '';

        if (!message) return;

        toastr[type](message, title);
    });
});
