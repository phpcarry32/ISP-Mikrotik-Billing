let charts = [];
let observer;
let generation = 0;
let activeRoot;
let handleView;

function destroyDashboard() {
    generation++;
    observer?.disconnect();
    observer = null;
    if (activeRoot && handleView) activeRoot.removeEventListener('click', handleView);
    charts.forEach(chart => chart.destroy());
    charts = [];
    activeRoot = null;
}

async function initDashboard() {
    destroyDashboard();
    const root = document.querySelector('[data-dashboard-root]');
    const source = root?.querySelector('#isp-dashboard-data');
    if (!source) return;
    const request = generation;
    const { default: Chart } = await import('chart.js/auto');
    if (request !== generation || !root.isConnected) return;
    activeRoot = root;
    const data = JSON.parse(source.textContent);
    const colors = ['#198754', '#f0ad00', '#0dcaf0', '#6f42c1', '#dc3545', '#6c757d'];
    const dark = () => document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const text = () => dark() ? '#cbd5e1' : '#64748b';
    const grid = () => dark() ? '#ffffff12' : '#0f172a0b';
    const amount = value => '৳' + Number(value).toLocaleString(undefined, { maximumFractionDigits: 2 });
    const ticks = value => Math.abs(value) >= 1000000 ? '৳' + (value / 1000000).toLocaleString(undefined, { maximumFractionDigits: 1 }) + 'm' : Math.abs(value) >= 1000 ? '৳' + (value / 1000).toLocaleString(undefined, { maximumFractionDigits: 1 }) + 'k' : amount(value);
    const animation = matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 350 };
    const font = { family: getComputedStyle(root).fontFamily, size: 11 };
    const shared = () => ({
        responsive: true,
        maintainAspectRatio: false,
        animation,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: { padding: 10, callbacks: { label: context => `${context.dataset.label}: ${amount(context.parsed.y)}` } },
        },
        scales: {
            x: { border: { display: false }, grid: { display: false }, ticks: { color: text(), font, maxRotation: 0 } },
            y: { beginAtZero: true, border: { display: false }, grid: { color: grid(), drawTicks: false }, ticks: { color: text(), font, padding: 12, maxTicksLimit: 5, callback: ticks } },
        },
    });
    const revenue = new Chart(root.querySelector('#dashboard-collections'), {
        type: 'line',
        data: {
            labels: data.months,
            datasets: [
                { label: String(data.currentYear), data: data.collections, borderColor: '#0d6efd', backgroundColor: '#0d6efd12', fill: true, tension: .3, borderWidth: 2.5, pointRadius: 2, pointHoverRadius: 5 },
                { label: String(data.previousYear), data: data.previousCollections, borderColor: '#94a3b8', borderDash: [5, 4], fill: false, tension: .3, borderWidth: 2, pointRadius: 0, pointHoverRadius: 4, hidden: true },
            ],
        },
        options: shared(),
    });
    charts.push(revenue);

    const centerLabel = {
        id: 'customerTotal',
        afterDraw(chart) {
            const {ctx, chartArea} = chart;
            if (!chartArea) return;
            const total = data.customerValues.reduce((sum, count) => sum + count, 0);
            const x = (chartArea.left + chartArea.right) / 2;
            const y = (chartArea.top + chartArea.bottom) / 2;
            ctx.save();
            if (total === 0) {
                ctx.strokeStyle = dark() ? '#ffffff12' : '#edf0f4';
                ctx.lineWidth = 24;
                ctx.beginPath();
                ctx.arc(x, y, Math.min(chartArea.width, chartArea.height) / 2 - 16, 0, Math.PI * 2);
                ctx.stroke();
            }
            ctx.fillStyle = dark() ? '#f1f5f9' : '#212529';
            ctx.font = `600 30px ${font.family}`;
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(total.toLocaleString(), x, y - 8);
            ctx.font = `12px ${font.family}`;
            ctx.fillStyle = text();
            ctx.fillText(data.labels.customers, x, y + 20);
            ctx.restore();
        },
    };
    charts.push(new Chart(root.querySelector('#dashboard-customers'), {
        type: 'doughnut',
        data: { labels: data.customerLabels, datasets: [{ data: data.customerValues, backgroundColor: colors, borderWidth: 0, hoverOffset: 3 }] },
        options: { responsive: true, maintainAspectRatio: false, animation, cutout: '76%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: context => `${context.label}: ${context.raw}` } } } },
        plugins: [centerLabel],
    }));
    const billingOptions = shared();
    billingOptions.plugins.legend = { display: true, position: 'bottom', align: 'start', labels: { color: text(), font, usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 8, boxHeight: 8, padding: 18 } };
    charts.push(new Chart(root.querySelector('#dashboard-billing'), {
        type: 'bar',
        data: { labels: data.billingLabels, datasets: [
            { label: data.labels.rent, data: data.billingRent, backgroundColor: '#0d6efd', borderRadius: 3, maxBarThickness: 18 },
            { label: data.labels.advance, data: data.billingAdvance, backgroundColor: '#0dcaf0', borderRadius: 3, maxBarThickness: 18 },
            { label: data.labels.due, data: data.billingDue, backgroundColor: '#f0ad00', borderRadius: 3, maxBarThickness: 18 },
        ] },
        options: billingOptions,
    }));
    handleView = event => {
        const button = event.target.closest('[data-collection-view]');
        if (!button) return;
        const compare = button.dataset.collectionView === 'compare';
        revenue.setDatasetVisibility(1, compare);
        revenue.options.plugins.legend = { display: compare, position: 'bottom', align: 'start', labels: { color: text(), font, usePointStyle: true, padding: 16 } };
        revenue.update();
        root.querySelectorAll('[data-collection-view]').forEach(control => {
            const selected = control === button;
            control.classList.toggle('active', selected);
            control.setAttribute('aria-pressed', String(selected));
        });
    };
    root.addEventListener('click', handleView);
    observer = new MutationObserver(records => {
        if (!records.some(record => record.attributeName === 'data-bs-theme' && record.oldValue !== document.documentElement.getAttribute('data-bs-theme'))) return;
        charts.forEach(chart => {
            Object.values(chart.options.scales || {}).forEach(scale => {
                if (scale.ticks) scale.ticks.color = text();
                if (scale.grid && scale.grid.display !== false) scale.grid.color = grid();
            });
            if (chart.options.plugins.legend?.labels) chart.options.plugins.legend.labels.color = text();
            chart.update('none');
        });
    });
    observer.observe(document.documentElement, { attributes: true, attributeOldValue: true, attributeFilter: ['data-bs-theme'] });
    root.dataset.chartsReady = 'true';
}

document.addEventListener('DOMContentLoaded', initDashboard);
document.addEventListener('livewire:navigated', initDashboard);
document.addEventListener('livewire:navigating', destroyDashboard);
