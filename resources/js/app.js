import Alpine from 'alpinejs';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { MapAdapter } from './gis/MapAdapter.js';

window.Alpine = Alpine;
window.L = L;
window.MapAdapter = MapAdapter;

Alpine.store('preferences', {
    calendar: localStorage.getItem('ep_calendar') || 'ethiopian',
    toggleCalendar() {
        this.calendar = this.calendar === 'ethiopian' ? 'gregorian' : 'ethiopian';
        localStorage.setItem('ep_calendar', this.calendar);
    }
});

Alpine.store('theme', {
    mode: localStorage.getItem('ere_theme') || 'light',
    init() {
        this.apply();
    },
    toggle() {
        this.mode = this.mode === 'dark' ? 'light' : 'dark';
        localStorage.setItem('ere_theme', this.mode);
        this.apply();
    },
    apply() {
        if (this.mode === 'light') {
            document.documentElement.setAttribute('data-theme', 'light');
            document.documentElement.classList.add('light');
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.setAttribute('data-theme', 'dark');
            document.documentElement.classList.add('dark');
            document.documentElement.classList.remove('light');
        }
    }
});

Alpine.start();
