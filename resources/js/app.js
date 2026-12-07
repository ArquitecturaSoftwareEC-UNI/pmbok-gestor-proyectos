import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Legend,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    LineController,
    LineElement,
    PointElement,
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
            const rawType = canvas.dataset.cmiChart;
            const type = rawType === 'doughnut' ? 'doughnut' : rawType === 'line' ? 'line' : 'bar';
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
                        type === 'bar' || type === 'line'
                            ? {
                                  y: {
                                      beginAtZero: true,
                                      ticks: { precision: type === 'line' ? 2 : 0, color: '#334155' },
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

// Diálogo modal nativo accesible para confirmación de acciones críticas (Modern Web Guidance)
function initAccessibleConfirmDialogs() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    const dialog = document.getElementById('confirm-dialog');
    const messageNode = document.getElementById('confirm-dialog-message');

    if (!(dialog instanceof HTMLDialogElement) || !messageNode) {
        return;
    }

    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const promptMessage = form.dataset.confirm;
        if (!promptMessage || form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }

        if (typeof dialog.showModal !== 'function') {
            if (!window.confirm(promptMessage)) {
                event.preventDefault();
            }
            return;
        }

        event.preventDefault();
        pendingForm = form;
        messageNode.textContent = promptMessage;
        dialog.returnValue = '';
        dialog.showModal();
    });

    dialog.addEventListener('close', () => {
        const decision = dialog.returnValue;
        dialog.returnValue = '';

        if (decision === 'confirm' && pendingForm instanceof HTMLFormElement) {
            const targetForm = pendingForm;
            pendingForm = null;
            targetForm.dataset.confirmed = 'true';
            targetForm.requestSubmit();
            return;
        }

        pendingForm = null;
    });
}

function initApp() {
    initCmiCharts();
    initAccessibleConfirmDialogs();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initApp);
} else {
    initApp();
}
