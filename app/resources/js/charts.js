const numberFormat = new Intl.NumberFormat('fr-FR');
const compactFormat = new Intl.NumberFormat('fr-FR', { notation: 'compact', maximumFractionDigits: 1 });
const dayFormat = new Intl.DateTimeFormat('fr-FR', { day: 'numeric', month: 'short' });

function token(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

/**
 * Courbe Chart.js (chargé à la demande). Les valeurs NULL restent des trous :
 * une métrique absente n'est jamais dessinée comme un zéro.
 *
 * @param {{ labels: Array, datasets: Array<{label: string, color: string, data: Array<number|null>}>, xAxis?: 'day'|'hours' }} options
 */
export function lineChart({ labels, datasets, xAxis = 'day' }) {
    let chart = null;

    const formatLabel = (value) => {
        if (xAxis === 'hours') {
            return value < 48 ? `${value} h` : `${Math.round(value / 24)} j`;
        }

        return dayFormat.format(new Date(`${value}T12:00:00`));
    };

    return {
        async init() {
            const { Chart } = await import('./chartjs');
            const ink = token('--ink-subtle');
            const line = token('--line');

            chart = new Chart(this.$refs.canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: datasets.map((dataset) => ({
                        label: dataset.label,
                        data: dataset.data,
                        borderColor: dataset.color,
                        backgroundColor: `${dataset.color}22`,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        borderWidth: 2,
                        tension: 0.3,
                        spanGaps: false,
                        fill: datasets.length === 1,
                    })),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: datasets.length > 1, labels: { color: ink, boxWidth: 10, boxHeight: 10, usePointStyle: true } },
                        tooltip: {
                            callbacks: {
                                title: (items) => formatLabel(items[0].label),
                                label: (item) => `${item.dataset.label} : ${numberFormat.format(item.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: line },
                            ticks: { color: ink, maxTicksLimit: 7, maxRotation: 0, callback: (value, index) => formatLabel(labels[index]) },
                        },
                        y: {
                            grid: { color: line },
                            border: { display: false },
                            ticks: { color: ink, maxTicksLimit: 5, callback: (value) => compactFormat.format(value) },
                        },
                    },
                },
            });

            this.$watch('$store.theme.dark', () => this.$nextTick(() => this.restyle()));
        },

        restyle() {
            if (!chart) {
                return;
            }

            const ink = token('--ink-subtle');
            const line = token('--line');
            chart.options.plugins.legend.labels.color = ink;
            chart.options.scales.x.ticks.color = ink;
            chart.options.scales.x.border.color = line;
            chart.options.scales.y.ticks.color = ink;
            chart.options.scales.y.grid.color = line;
            chart.update('none');
        },

        destroy() {
            chart?.destroy();
        },
    };
}
