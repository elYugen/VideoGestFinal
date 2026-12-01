import Alpine from 'alpinejs';
import { editorialCalendar } from './calendar';
import { lineChart } from './charts';
import { scriptMeter } from './ideas';
import { autosize, videoPicker } from './library';
import { prompter } from './prompter';

Alpine.data('videoPicker', videoPicker);
Alpine.data('scriptMeter', scriptMeter);
Alpine.data('prompter', prompter);
Alpine.data('editorialCalendar', editorialCalendar);
Alpine.data('lineChart', lineChart);
Alpine.directive('autosize', (el) => autosize(el));

/**
 * Thème : sombre par défaut. La classe est déjà posée par le script inline du <head>
 * (pas de flash au chargement) ; ce store permet seulement de basculer.
 */
Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),

    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);

        try {
            localStorage.setItem('creatoros-theme', this.dark ? 'dark' : 'light');
        } catch {
            // Stockage indisponible (navigation privée) : le choix vaut pour la page courante.
        }
    },
});

window.Alpine = Alpine;
Alpine.start();
