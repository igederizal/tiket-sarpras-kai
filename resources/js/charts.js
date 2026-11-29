import {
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
    BarController, BarElement, LineController, LineElement, PointElement,
    CategoryScale, LinearScale, DoughnutController, Tooltip, Legend,
);

Chart.defaults.font.family = 'Instrument Sans, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size = 11;
Chart.defaults.color = '#475569';

export default function renderKaiCharts(root) {
    if (!root) {
        return;
    }

    const state = { charts: [] };

    const categories = JSON.parse(root.dataset.categories || '[]');
    const ringkas = JSON.parse(root.dataset.circuits || '[]');
    const trend = JSON.parse(root.dataset.trend || '{}');

    const destroy = () => {
        state.charts.forEach((chart) => chart.destroy());
        state.charts = [];
    };

    const chartFor = (id) => {
        const canvas = root.querySelector('#' + id);
        return canvas ? canvas.getContext('2d') : null;
    };

    if (categories.length && chartFor('chart-kategori')) {
        state.charts.push(new Chart(chartFor('chart-kategori'), {
            type: 'bar',
            data: {
                labels: categories.map((row) => row.nama),
                datasets: [
                    {
                        label: 'Bagus',
                        data: categories.map((row) => row.bagus),
                        backgroundColor: '#10b981',
                        borderRadius: 4,
                    },
                    {
                        label: 'Perlu perbaikan',
                        data: categories.map((row) => row.perlu),
                        backgroundColor: '#f97316',
                        borderRadius: 4,
                    },
                    {
                        label: 'Afkir',
                        data: categories.map((row) => row.afkir || 0),
                        backgroundColor: '#64748b',
                        borderRadius: 4,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } },
                plugins: { legend: { position: 'bottom' } },
            },
        }));
    }

    if (ringkas.length && chartFor('chart-rangkaian')) {
        state.charts.push(new Chart(chartFor('chart-rangkaian'), {
            type: 'bar',
            data: {
                labels: ringkas.map((row) => row.rangkaian),
                datasets: [{
                    label: 'Kesiapan (%)',
                    data: ringkas.map((row) => row.kesiapan),
                    backgroundColor: ringkas.map((row) => (row.kesiapan >= 90 ? '#10b981' : row.kesiapan >= 70 ? '#f59e0b' : '#ef4444')),
                    borderRadius: 4,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: { x: { beginAtZero: true, max: 100 } },
                plugins: { legend: { display: false } },
            },
        }));
    }

    if (trend.labels && chartFor('chart-trend')) {
        state.charts.push(new Chart(chartFor('chart-trend'), {
            type: 'line',
            data: {
                labels: trend.labels,
                datasets: [
                    {
                        label: 'Tiket masuk',
                        data: trend.masuk,
                        borderColor: '#f97316',
                        backgroundColor: 'rgba(249,115,22,.15)',
                        fill: true,
                        tension: 0.35,
                    },
                    {
                        label: 'Tiket closed',
                        data: trend.selesai,
                        borderColor: '#0ea5e9',
                        backgroundColor: 'rgba(14,165,233,.12)',
                        fill: true,
                        tension: 0.35,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                plugins: { legend: { position: 'bottom' } },
            },
        }));
    }

    window.addEventListener('beforeunload', destroy);
}

