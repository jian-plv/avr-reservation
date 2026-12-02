import './bootstrap';

import Alpine from 'alpinejs';
import reservationForm from './reservation-form';

window.Alpine = Alpine;

// Theme choice is shared across authenticated and guest pages and saved per browser.
const syncThemeToggle = (button, isDark) => {
    button.textContent = isDark ? 'Light mode' : 'Dark mode';
    button.setAttribute('aria-pressed', String(isDark));
    button.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
};

document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    const isDark = document.documentElement.classList.contains('dark');
    syncThemeToggle(button, isDark);
    button.addEventListener('click', () => {
        const nextIsDark = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', nextIsDark);
        try {
            localStorage.setItem('avr-theme', nextIsDark ? 'dark' : 'light');
        } catch {
            // Keep the current page usable when browser storage is unavailable.
        }
        document.querySelectorAll('[data-theme-toggle]').forEach((toggle) => syncThemeToggle(toggle, nextIsDark));
    });
});

// Registered before start() so x-data="reservationForm({...})" resolves in Blade views.
Alpine.data('reservationForm', reservationForm);

Alpine.data('dashboardStats', (initialStats) => ({
    stats: initialStats,
    timer: null,

    init() {
        this.timer = window.setInterval(() => this.refresh(), 30_000);
    },

    destroy() {
        window.clearInterval(this.timer);
    },

    async refresh() {
        if (document.hidden) return;

        try {
            const response = await fetch(this.$el.dataset.statsUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (!response.ok) return;

            const data = await response.json();
            if (Array.isArray(data.stats) && data.stats.length === this.stats.length) {
                this.stats = data.stats;
            }
        } catch {
            // Keep showing the last successful counts if a refresh cannot reach the server.
        }
    },
}));

Alpine.start();
