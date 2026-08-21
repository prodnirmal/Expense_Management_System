/* Path: assets/js/charts.js — Chart.js, single accent #22C55E */
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    Chart.defaults.font.family = "'Geist', 'Public Sans', system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = 'rgba(10, 31, 23, 0.6)';
    Chart.defaults.borderColor = '#ECECEA';
    Chart.defaults.plugins.tooltip.backgroundColor = '#FFFFFF';
    Chart.defaults.plugins.tooltip.titleColor = '#0A1F17';
    Chart.defaults.plugins.tooltip.bodyColor = '#0A1F17';
    Chart.defaults.plugins.tooltip.borderColor = '#ECECEA';
    Chart.defaults.plugins.tooltip.borderWidth = 1;
    Chart.defaults.plugins.tooltip.cornerRadius = 6;
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.displayColors = true;

    if (window.dashboardData) {
        initTrendChart(window.dashboardData);
        initCategoryDonut(window.dashboardData);
    }
    if (window.analyticsData) {
        initIncomeExpenseChart(window.analyticsData);
    }
});

function initTrendChart(d) {
    var el = document.getElementById('trendChart');
    if (!el || !d.trendValues || !d.trendValues.some(function (v) { return v > 0; })) return;

    new Chart(el, {
        type: 'line',
        data: {
            labels: d.trendLabels,
            datasets: [{
                label: 'Expenses (Rs.)',
                data: d.trendValues,
                borderColor: '#22C55E',
                backgroundColor: 'rgba(34, 197, 94, 0.08)',
                fill: true,
                tension: 0.35,
                borderWidth: 2,
                pointRadius: 0,
                pointHoverRadius: 4,
                pointBackgroundColor: '#22C55E'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#ECECEA' },
                    border: { display: false },
                    ticks: {
                        callback: function (v) {
                            return v >= 1000 ? (v / 1000) + 'k' : v;
                        }
                    }
                }
            }
        }
    });
}

function initCategoryDonut(d) {
    var el = document.getElementById('categoryChart');
    if (!el || !d.catValues || !d.catValues.length) return;

    var greens = ['#0A1F17', '#22C55E', '#4ADE80', '#86EFAC', '#BBF7D0', '#166534', '#15803D', '#A3E635'];

    new Chart(el, {
        type: 'doughnut',
        data: {
            labels: d.catLabels,
            datasets: [{
                data: d.catValues,
                backgroundColor: greens.slice(0, d.catValues.length),
                borderWidth: 0,
                hoverOffset: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 8,
                        padding: 12,
                        font: { size: 12, weight: '500' }
                    }
                }
            }
        }
    });
}

function initIncomeExpenseChart(a) {
    var el = document.getElementById('incomeExpenseChart');
    if (!el) return;
    var hasData = (a.income && a.income.some(function (v) { return v > 0; })) ||
                  (a.expenses && a.expenses.some(function (v) { return v > 0; }));
    if (!hasData) return;

    new Chart(el, {
        type: 'bar',
        data: {
            labels: a.labels,
            datasets: [
                {
                    label: 'Income',
                    data: a.income,
                    backgroundColor: '#22C55E',
                    borderRadius: 4,
                    maxBarThickness: 24
                },
                {
                    label: 'Expenses',
                    data: a.expenses,
                    backgroundColor: '#0A1F17',
                    borderRadius: 4,
                    maxBarThickness: 24
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: { boxWidth: 8, padding: 16, font: { size: 12 } }
                }
            },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#ECECEA' },
                    border: { display: false },
                    ticks: {
                        callback: function (v) {
                            return v >= 1000 ? (v / 1000) + 'k' : v;
                        }
                    }
                }
            }
        }
    });
}