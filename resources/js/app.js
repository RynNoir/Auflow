import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    LineController,
    BarController,
    DoughnutController,
    LineElement,
    BarElement,
    PointElement,
    ArcElement,
    CategoryScale,
    LinearScale,
    Tooltip,
    Legend,
    Filler,
);

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

function formatRupiah(value) {
    return `Rp${rupiahFormatter.format(Math.round(Number(value) || 0))}`;
}

function formatRupiahRingkas(value) {
    const num = Number(value) || 0;
    const abs = Math.abs(num);

    if (abs >= 1_000_000_000) {
        return `Rp${(num / 1_000_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} M`;
    }
    if (abs >= 1_000_000) {
        return `Rp${(num / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
    }
    if (abs >= 1_000) {
        return `Rp${(num / 1_000).toLocaleString('id-ID', { maximumFractionDigits: 0 })} rb`;
    }

    return formatRupiah(num);
}

function buildConfig(spec) {
    const fontFamily = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";
    const gridColor = '#E2E8F0';
    const mutedColor = '#5B6779';
    const inkColor = '#0F172A';

    if (spec.kind === 'revenue-trend') {
        return {
            type: 'line',
            data: {
                labels: spec.labels,
                datasets: [
                    {
                        label: 'Pendapatan',
                        data: spec.values,
                        borderColor: '#0E7490',
                        backgroundColor: 'rgba(8, 145, 178, 0.14)',
                        borderWidth: 2.5,
                        pointRadius: spec.labels.length <= 1 ? 5 : 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#0E7490',
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2,
                        fill: true,
                        tension: 0.32,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0C4A6E',
                        titleFont: { family: fontFamily, weight: '600' },
                        bodyFont: { family: fontFamily },
                        padding: 10,
                        cornerRadius: 10,
                        callbacks: {
                            label: (ctx) => `Pendapatan: ${formatRupiah(ctx.parsed.y)}`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: mutedColor,
                            font: { family: fontFamily, size: 11 },
                            maxRotation: 0,
                            autoSkipPadding: 12,
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: gridColor },
                        border: { display: false },
                        ticks: {
                            color: mutedColor,
                            font: { family: fontFamily, size: 11 },
                            callback: (val) => formatRupiahRingkas(val),
                        },
                    },
                },
            },
        };
    }

    if (spec.kind === 'service-doughnut') {
        return {
            type: 'doughnut',
            data: {
                labels: spec.labels,
                datasets: [
                    {
                        label: 'Transaksi',
                        data: spec.values,
                        backgroundColor: spec.colors,
                        borderColor: '#FFFFFF',
                        borderWidth: 3,
                        hoverOffset: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0C4A6E',
                        titleFont: { family: fontFamily, weight: '600' },
                        bodyFont: { family: fontFamily },
                        padding: 10,
                        cornerRadius: 10,
                        callbacks: {
                            label: (ctx) => {
                                const idx = ctx.dataIndex;
                                const count = Number(ctx.parsed) || 0;
                                const persen = spec.percentages?.[idx] ?? 0;
                                const pendapatan = spec.revenues?.[idx] ?? 0;
                                return [
                                    `${rupiahFormatter.format(count)} transaksi (${persen}%)`,
                                    `Pendapatan: ${formatRupiah(pendapatan)}`,
                                ];
                            },
                        },
                    },
                },
            },
        };
    }

    if (spec.kind === 'branch-comparison') {
        return {
            type: 'bar',
            data: {
                labels: spec.labels,
                datasets: [
                    {
                        label: 'Pendapatan',
                        data: spec.values,
                        backgroundColor: '#0891B2',
                        hoverBackgroundColor: '#0E7490',
                        borderRadius: 8,
                        maxBarThickness: 48,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0C4A6E',
                        titleFont: { family: fontFamily, weight: '600' },
                        bodyFont: { family: fontFamily },
                        padding: 10,
                        cornerRadius: 10,
                        callbacks: {
                            label: (ctx) => {
                                const idx = ctx.dataIndex;
                                const count = spec.counts?.[idx] ?? 0;
                                return [
                                    `Pendapatan: ${formatRupiah(ctx.parsed.y)}`,
                                    `${rupiahFormatter.format(count)} transaksi selesai`,
                                ];
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            color: inkColor,
                            font: { family: fontFamily, size: 11, weight: '500' },
                            maxRotation: 25,
                            autoSkip: false,
                        },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: gridColor },
                        border: { display: false },
                        ticks: {
                            color: mutedColor,
                            font: { family: fontFamily, size: 11 },
                            callback: (val) => formatRupiahRingkas(val),
                        },
                    },
                },
            },
        };
    }

    // Default: transaction-count bar chart
    return {
        type: 'bar',
        data: {
            labels: spec.labels,
            datasets: [
                {
                    label: 'Transaksi selesai',
                    data: spec.values,
                    backgroundColor: '#1D4ED8',
                    hoverBackgroundColor: '#1E40AF',
                    borderRadius: 6,
                    maxBarThickness: 36,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0C4A6E',
                    titleFont: { family: fontFamily, weight: '600' },
                    bodyFont: { family: fontFamily },
                    padding: 10,
                    cornerRadius: 10,
                    callbacks: {
                        label: (ctx) => `${rupiahFormatter.format(ctx.parsed.y)} transaksi selesai`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: mutedColor,
                        font: { family: fontFamily, size: 11 },
                        maxRotation: 0,
                        autoSkipPadding: 12,
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    border: { display: false },
                    ticks: {
                        color: mutedColor,
                        font: { family: fontFamily, size: 11 },
                        precision: 0,
                    },
                },
            },
        },
    };
}

function registerAuflowChart() {
    if (!window.Alpine || window.__auflowChartRegistered) {
        return;
    }

    window.__auflowChartRegistered = true;

    window.Alpine.data('auflowChart', (spec) => ({
        chart: null,
        init() {
            this.$nextTick(() => {
                if (!this.$refs.canvas) {
                    return;
                }

                this.chart = new Chart(this.$refs.canvas, buildConfig(spec));
            });
        },
        destroy() {
            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }
        },
    }));
}

document.addEventListener('alpine:init', registerAuflowChart);
document.addEventListener('livewire:init', registerAuflowChart);
if (window.Alpine) {
    registerAuflowChart();
}
