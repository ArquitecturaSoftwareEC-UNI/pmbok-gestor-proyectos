import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Legend,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
);

function initCmiCharts() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    const canvases = document.querySelectorAll('canvas[data-cmi-chart]');
    if (canvases.length === 0) {
        return;
    }

    const prefersReducedMotion =
        window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false;

    canvases.forEach((canvas) => {
        if (!(canvas instanceof HTMLCanvasElement)) {
            return;
        }

        try {
            const type = canvas.dataset.cmiChart === 'doughnut' ? 'doughnut' : 'bar';
            const labels = JSON.parse(canvas.dataset.cmiLabels || '[]');
            const datasets = JSON.parse(canvas.dataset.cmiDatasets || '[]');

            new Chart(canvas, {
                type,
                data: {
                    labels,
                    datasets,
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: prefersReducedMotion ? false : { duration: 350 },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: '#0f172a',
                                usePointStyle: true,
                            },
                        },
                    },
                    scales:
                        type === 'bar'
                            ? {
                                  y: {
                                      beginAtZero: true,
                                      ticks: { precision: 0, color: '#334155' },
                                      grid: { color: '#e2e8f0' },
                                  },
                                  x: {
                                      ticks: { color: '#334155' },
                                      grid: { display: false },
                                  },
                              }
                            : undefined,
                },
            });
        } catch {
            // La tabla semántica adjunta garantiza disponibilidad completa de los datos.
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCmiCharts);
} else {
    initCmiCharts();
}
