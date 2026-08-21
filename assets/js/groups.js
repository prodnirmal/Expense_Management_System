/**
 * Groups page scripts
 */
document.addEventListener('DOMContentLoaded', function () {
    const addBtn = document.getElementById('addMemberBtn');
    const membersList = document.getElementById('membersList');

    if (addBtn && membersList) {
        addBtn.addEventListener('click', function () {
            const row = document.createElement('div');
            row.className = 'member-input-row';
            row.innerHTML = `
                <input type="text" name="members[]" placeholder="Member name">
                <button type="button" class="btn-icon remove-member" title="Remove">✕</button>
            `;
            membersList.appendChild(row);
        });

        membersList.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-member')) {
                const rows = membersList.querySelectorAll('.member-input-row');
                if (rows.length > 2) {
                    e.target.closest('.member-input-row').remove();
                } else {
                    alert('A group must have at least 2 members.');
                }
            }
        });
    }
});
/**
 * Charts for Dashboard & Analytics
 * Pure Vanilla JavaScript (no libraries)
 */

document.addEventListener('DOMContentLoaded', function () {
    // Dashboard trend chart
    if (window.dashboardData && window.dashboardData.trendValues) {
        const d = window.dashboardData;
        if (d.trendValues.some(v => v > 0)) {
            drawBarChart('trendChart', d.trendLabels, d.trendValues, {
                color: '#0f766e',
                height: 220
            });
        }
    }

    // Analytics: Income vs Expenses grouped bar chart
    if (window.analyticsData) {
        const a = window.analyticsData;
        if (a.income.some(v => v > 0) || a.expenses.some(v => v > 0)) {
            drawGroupedBarChart('incomeExpenseChart', a.labels, a.income, a.expenses, {
                height: 260
            });
        }
    }
});

/**
 * Single series bar chart
 */
function drawBarChart(canvasId, labels, values, options = {}) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    const dpr = window.devicePixelRatio || 1;
    const rect = canvas.parentElement.getBoundingClientRect();
    const height = options.height || 220;

    canvas.width = rect.width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = rect.width + 'px';
    canvas.style.height = height + 'px';
    ctx.scale(dpr, dpr);

    const width = rect.width;
    const padding = { top: 24, right: 16, bottom: 40, left: 50 };
    const chartW = width - padding.left - padding.right;
    const chartH = height - padding.top - padding.bottom;

    const maxValue = Math.max(...values, 1);
    const barCount = values.length;
    const gap = 12;
    const barWidth = (chartW - gap * (barCount - 1)) / barCount;

    ctx.clearRect(0, 0, width, height);

    values.forEach((value, i) => {
        const barH = (value / maxValue) * chartH;
        const x = padding.left + i * (barWidth + gap);
        const y = padding.top + chartH - barH;

        ctx.fillStyle = options.color || '#0f766e';
        roundRect(ctx, x, y, barWidth, barH, 6);
        ctx.fill();

        if (value > 0) {
            ctx.fillStyle = '#64748b';
            ctx.font = '11px system-ui';
            ctx.textAlign = 'center';
            ctx.fillText(formatShort(value), x + barWidth / 2, y - 6);
        }

        ctx.fillStyle = '#94a3b8';
        ctx.font = '11px system-ui';
        ctx.textAlign = 'center';
        ctx.fillText(labels[i], x + barWidth / 2, height - 12);
    });
}

/**
 * Grouped bar chart (Income vs Expenses)
 */
function drawGroupedBarChart(canvasId, labels, incomeData, expenseData, options = {}) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    const dpr = window.devicePixelRatio || 1;
    const rect = canvas.parentElement.getBoundingClientRect();
    const height = options.height || 260;

    canvas.width = rect.width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = rect.width + 'px';
    canvas.style.height = height + 'px';
    ctx.scale(dpr, dpr);

    const width = rect.width;
    const padding = { top: 30, right: 16, bottom: 50, left: 50 };
    const chartW = width - padding.left - padding.right;
    const chartH = height - padding.top - padding.bottom;

    const maxValue = Math.max(...incomeData, ...expenseData, 1);
    const groupCount = labels.length;
    const groupGap = 16;
    const groupWidth = (chartW - groupGap * (groupCount - 1)) / groupCount;
    const barWidth = (groupWidth - 6) / 2;

    ctx.clearRect(0, 0, width, height);

    // Legend
    ctx.font = '12px system-ui';
    ctx.fillStyle = '#10b981';
    ctx.fillRect(width - 160, 8, 12, 12);
    ctx.fillStyle = '#64748b';
    ctx.fillText('Income', width - 142, 18);

    ctx.fillStyle = '#0f766e';
    ctx.fillRect(width - 80, 8, 12, 12);
    ctx.fillStyle = '#64748b';
    ctx.fillText('Expenses', width - 62, 18);

    labels.forEach((label, i) => {
        const groupX = padding.left + i * (groupWidth + groupGap);

        // Income bar
        const incH = (incomeData[i] / maxValue) * chartH;
        const incY = padding.top + chartH - incH;
        ctx.fillStyle = '#10b981';
        roundRect(ctx, groupX, incY, barWidth, incH, 5);
        ctx.fill();

        // Expense bar
        const expH = (expenseData[i] / maxValue) * chartH;
        const expY = padding.top + chartH - expH;
        ctx.fillStyle = '#0f766e';
        roundRect(ctx, groupX + barWidth + 6, expY, barWidth, expH, 5);
        ctx.fill();

        // Label
        ctx.fillStyle = '#94a3b8';
        ctx.font = '11px system-ui';
        ctx.textAlign = 'center';
        ctx.fillText(label, groupX + groupWidth / 2, height - 14);
    });
}

function roundRect(ctx, x, y, w, h, r) {
    if (h <= 0) return;
    r = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, 0);
    ctx.arcTo(x, y + h, x, y, 0);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

function formatShort(num) {
    if (num >= 100000) return (num / 100000).toFixed(1) + 'L';
    if (num >= 1000) return (num / 1000).toFixed(1) + 'k';
    return Math.round(num).toString();
}