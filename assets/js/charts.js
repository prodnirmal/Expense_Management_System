/**
 * Student Expense Management System - Chart.js Configuration
 * Custom styled charts following the design system
 */

// Ensure Chart.js is loaded
if (typeof Chart === 'undefined') {
    console.error('Chart.js is not loaded. Please include Chart.js before this script.');
} else {
    // Set global Chart.js defaults
    Chart.defaults.font.family = "'General Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#14171A';
    Chart.defaults.plugins.legend.display = false;
    Chart.defaults.plugins.tooltip.backgroundColor = '#14171A';
    Chart.defaults.plugins.tooltip.titleColor = '#fff';
    Chart.defaults.plugins.tooltip.bodyColor = '#fff';
    Chart.defaults.plugins.tooltip.padding = 12;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
    Chart.defaults.plugins.tooltip.displayColors = false;

    // Color palette - ONE accent green
    const colors = {
        accent: '#22C55E',
        accentLight: 'rgba(34, 197, 94, 0.1)',
        accentHover: '#16A34A',
        textPrimary: '#14171A',
        textSecondary: 'rgba(20, 23, 26, 0.6)',
        border: '#ECECEC',
        canvas: '#FFFFFF',
        income: '#22C55E',
        expense: '#EF4444',
        savings: '#3B82F6',
        budget: '#F97316',
        other: '#8B5CF6'
    };

    // Common chart options
    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false,
                position: 'bottom',
                labels: {
                    usePointStyle: true,
                    pointStyle: 'circle',
                    padding: 20,
                    font: {
                        size: 11,
                        family: 'General Sans'
                    },
                    color: colors.textSecondary
                }
            },
            tooltip: {
                backgroundColor: colors.textPrimary,
                titleColor: colors.canvas,
                bodyColor: colors.canvas,
                padding: 12,
                cornerRadius: 8,
                displayColors: true,
                titleFont: {
                    size: 13,
                    family: 'General Sans',
                    weight: '600'
                },
                bodyFont: {
                    size: 12,
                    family: 'General Sans'
                },
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        if (context.parsed.y !== null) {
                            label += '₹' + context.parsed.y.toLocaleString('en-IN');
                        }
                        return label;
                    }
                }
            }
        },
        scales: {
            x: {
                grid: {
                    display: false,
                    drawBorder: false
                },
                ticks: {
                    color: colors.textSecondary,
                    font: {
                        size: 11,
                        family: 'General Sans'
                    }
                }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: colors.border,
                    drawBorder: false,
                    borderDash: [4, 4]
                },
                ticks: {
                    color: colors.textSecondary,
                    font: {
                        size: 11,
                        family: 'General Sans'
                    },
                    callback: function(value) {
                        return '₹' + value.toLocaleString('en-IN');
                    }
                }
            }
        },
        interaction: {
            intersect: false,
            mode: 'index'
        }
    };

    // Line chart for spending trends
    function createTrendChart(ctx, labels, data, options = {}) {
        return new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Amount',
                    data: data,
                    borderColor: colors.accent,
                    backgroundColor: colors.accentLight,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: colors.accent,
                    pointHoverBorderColor: colors.canvas,
                    pointHoverBorderWidth: 2
                }]
            },
            options: {
                ...commonOptions,
                ...options,
                plugins: {
                    ...commonOptions.plugins,
                    legend: {
                        ...commonOptions.plugins.legend,
                        display: false
                    }
                }
            }
        });
    }

    // Bar chart for category distribution
    function createBarChart(ctx, labels, data, options = {}) {
        return new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Amount',
                    data: data,
                    backgroundColor: colors.accent,
                    borderRadius: 6,
                    barThickness: 32
                }]
            },
            options: {
                ...commonOptions,
                ...options,
                plugins: {
                    ...commonOptions.plugins,
                    legend: {
                        ...commonOptions.plugins.legend,
                        display: false
                    }
                },
                scales: {
                    ...commonOptions.scales,
                    x: {
                        ...commonOptions.scales.x,
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        ...commonOptions.scales.y,
                        grid: {
                            color: colors.border,
                            drawBorder: false
                        }
                    }
                }
            }
        });
    }

    // Doughnut chart for category breakdown
    function createDoughnutChart(ctx, labels, data, options = {}) {
        return new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: [
                        colors.accent,
                        colors.savings,
                        colors.budget,
                        colors.expense,
                        colors.other
                    ],
                    borderWidth: 0,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...commonOptions.plugins.tooltip,
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return label + ': ₹' + value.toLocaleString('en-IN') + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // Pie chart
    function createPieChart(ctx, labels, data, options = {}) {
        return new Chart(ctx, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: [
                        colors.accent,
                        colors.savings,
                        colors.budget,
                        colors.expense,
                        colors.other
                    ],
                    borderWidth: 0,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...commonOptions.plugins.tooltip,
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return label + ': ₹' + value.toLocaleString('en-IN') + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // Multi-line chart for income vs expenses
    function createMultiLineChart(ctx, labels, incomeData, expenseData, options = {}) {
        return new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Income',
                        data: incomeData,
                        borderColor: colors.income,
                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: colors.income,
                        pointHoverBorderColor: colors.canvas,
                        pointHoverBorderWidth: 2
                    },
                    {
                        label: 'Expenses',
                        data: expenseData,
                        borderColor: colors.expense,
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: colors.expense,
                        pointHoverBorderColor: colors.canvas,
                        pointHoverBorderWidth: 2
                    }
                ]
            },
            options: {
                ...commonOptions,
                ...options,
                plugins: {
                    ...commonOptions.plugins,
                    legend: {
                        ...commonOptions.plugins.legend,
                        display: true,
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 15,
                            font: {
                                size: 11,
                                family: 'General Sans'
                            },
                            color: colors.textSecondary
                        }
                    }
                }
            }
        });
    }

    // Horizontal bar chart
    function createHorizontalBarChart(ctx, labels, data, options = {}) {
        return new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Amount',
                    data: data,
                    backgroundColor: colors.accent,
                    borderRadius: 6,
                    barThickness: 20
                }]
            },
            options: {
                indexAxis: 'y',
                ...commonOptions,
                ...options,
                plugins: {
                    ...commonOptions.plugins,
                    legend: {
                        ...commonOptions.plugins.legend,
                        display: false
                    }
                },
                scales: {
                    x: {
                        ...commonOptions.scales.x,
                        beginAtZero: true,
                        grid: {
                            color: colors.border,
                            drawBorder: false
                        },
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString('en-IN');
                            }
                        }
                    },
                    y: {
                        ...commonOptions.scales.y,
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }

    // Stacked bar chart
    function createStackedBarChart(ctx, labels, datasets, options = {}) {
        return new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: datasets.map((dataset, index) => ({
                    ...dataset,
                    backgroundColor: [colors.accent, colors.savings, colors.budget, colors.expense][index] || colors.other,
                    borderRadius: 6,
                    barThickness: 24
                }))
            },
            options: {
                ...commonOptions,
                ...options,
                plugins: {
                    ...commonOptions.plugins,
                    legend: {
                        ...commonOptions.plugins.legend,
                        display: true,
                        position: 'top',
                        align: 'end'
                    }
                },
                scales: {
                    x: {
                        ...commonOptions.scales.x,
                        stacked: true,
                        grid: {
                            color: colors.border,
                            drawBorder: false
                        }
                    },
                    y: {
                        ...commonOptions.scales.y,
                        stacked: true,
                        grid: {
                            color: colors.border,
                            drawBorder: false
                        }
                    }
                }
            }
        });
    }

    // Radar chart
    function createRadarChart(ctx, labels, data, options = {}) {
        return new Chart(ctx, {
            type: 'radar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Performance',
                    data: data,
                    backgroundColor: 'rgba(34, 197, 94, 0.2)',
                    borderColor: colors.accent,
                    borderWidth: 2,
                    pointBackgroundColor: colors.accent,
                    pointBorderColor: colors.canvas,
                    pointBorderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...commonOptions.plugins.tooltip
                    }
                },
                scales: {
                    r: {
                        beginAtZero: true,
                        grid: {
                            color: colors.border
                        },
                        ticks: {
                            color: colors.textSecondary,
                            font: {
                                size: 11,
                                family: 'General Sans'
                            }
                        },
                        pointLabels: {
                            color: colors.textSecondary,
                            font: {
                                size: 11,
                                family: 'General Sans'
                            }
                        }
                    }
                }
            }
        });
    }

    // Polar area chart
    function createPolarAreaChart(ctx, labels, data, options = {}) {
        return new Chart(ctx, {
            type: 'polarArea',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: [
                        'rgba(34, 197, 94, 0.7)',
                        'rgba(59, 130, 246, 0.7)',
                        'rgba(249, 115, 22, 0.7)',
                        'rgba(239, 68, 68, 0.7)',
                        'rgba(139, 92, 246, 0.7)'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...commonOptions.plugins.tooltip
                    }
                },
                scales: {
                    r: {
                        grid: {
                            color: colors.border
                        },
                        ticks: {
                            color: colors.textSecondary,
                            font: {
                                size: 11,
                                family: 'General Sans'
                            }
                        }
                    }
                }
            }
        });
    }

    // Bubble chart
    function createBubbleChart(ctx, data, options = {}) {
        return new Chart(ctx, {
            type: 'bubble',
            data: {
                datasets: [{
                    label: 'Transactions',
                    data: data,
                    backgroundColor: colors.accent,
                    borderColor: colors.accent,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...commonOptions.plugins.tooltip,
                        callbacks: {
                            label: function(context) {
                                return '₹' + context.raw.y.toLocaleString('en-IN');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ...commonOptions.scales.x,
                        grid: {
                            color: colors.border,
                            drawBorder: false
                        }
                    },
                    y: {
                        ...commonOptions.scales.y,
                        grid: {
                            color: colors.border,
                            drawBorder: false
                        }
                    }
                }
            }
        });
    }

    // Export functions
    window.ExpenseCharts = {
        createTrendChart,
        createBarChart,
        createDoughnutChart,
        createPieChart,
        createMultiLineChart,
        createHorizontalBarChart,
        createStackedBarChart,
        createRadarChart,
        createPolarAreaChart,
        createBubbleChart,
        colors,
        commonOptions
    };
}

// Backward compatibility with existing dashboard data
if (window.dashboardData) {
    // Initialize trend chart
    const trendCtx = document.getElementById('trendChart');
    if (trendCtx && window.dashboardData.trendLabels && window.dashboardData.trendValues) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: window.dashboardData.trendLabels,
                datasets: [{
                    label: 'Expenses',
                    data: window.dashboardData.trendValues,
                    borderColor: '#22C55E',
                    backgroundColor: 'rgba(34, 197, 94, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 0,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#14171A',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return '₹' + context.parsed.y.toLocaleString('en-IN');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#14171A', font: { size: 12 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#ECECEC', drawBorder: false },
                        ticks: {
                            color: '#14171A',
                            font: { size: 12 },
                            callback: function(value) {
                                return '₹' + value.toLocaleString('en-IN');
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Initialize category chart
    const categoryCtx = document.getElementById('categoryChart');
    if (categoryCtx && window.dashboardData.catLabels && window.dashboardData.catValues) {
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: window.dashboardData.catLabels,
                datasets: [{
                    data: window.dashboardData.catValues,
                    backgroundColor: [
                        '#22C55E',
                        '#3B82F6',
                        '#F97316',
                        '#EF4444',
                        '#8B5CF6'
                    ],
                    borderWidth: 0,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#14171A',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return label + ': ₹' + value.toLocaleString('en-IN') + ' (' + percentage + '%)';
                            }
                        }
                    }
                }
            }
        });
    }
}
