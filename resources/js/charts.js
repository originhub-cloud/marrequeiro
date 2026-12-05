import Chart from 'chart.js/auto';

const PALETTE = ['#2563D6', '#EBB30A', '#2E9E44', '#1B3F94', '#0EA5E9', '#7A5AF8', '#E31B54', '#F79009', '#5384E8', '#667085', '#9E77ED', '#23843A'];

Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.color = '#5A6683';
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.boxWidth = 8;

/** Renderiza todos os <canvas data-chart='{"type":..., "labels":[], "datasets":[]}'> */
function renderCharts(root = document) {
    root.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        if (canvas.dataset.rendered) return;
        const cfg = JSON.parse(canvas.dataset.chart);
        const isCircular = ['doughnut', 'pie'].includes(cfg.type);
        const datasets = cfg.datasets.map((ds, i) => ({
            borderWidth: isCircular ? 0 : 2,
            borderRadius: cfg.type === 'bar' ? 6 : 0,
            tension: 0.35,
            fill: cfg.type === 'line' && i === 0,
            pointRadius: 3,
            ...ds,
            backgroundColor: ds.backgroundColor || (isCircular || cfg.type === 'bar' && cfg.datasets.length === 1 ? PALETTE : PALETTE[i] + (cfg.type === 'line' ? '22' : '')),
            borderColor: ds.borderColor || (isCircular ? '#fff' : PALETTE[i]),
        }));
        new Chart(canvas, {
            type: cfg.type,
            data: { labels: cfg.labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: cfg.horizontal ? 'y' : 'x',
                plugins: { legend: { display: isCircular || cfg.datasets.length > 1, position: 'bottom' } },
                scales: isCircular ? {} : {
                    x: { grid: { display: false }, ticks: { precision: 0 } },
                    y: { beginAtZero: true, grid: { color: '#EEF2F8' }, ticks: { precision: 0 } },
                },
                cutout: cfg.type === 'doughnut' ? '68%' : undefined,
            },
        });
        canvas.dataset.rendered = '1';
    });
}

renderCharts();
