<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Analytics';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

// ---------- Current month ----------
$currentMonth = date('Y-m');
$monthLabel   = date('F Y');

// ---------- Summary numbers ----------
$totalIncome     = getTotalIncome($pdo, $userId);
$totalExpenses   = getTotalExpenses($pdo, $userId);
$balance         = getBalance($pdo, $userId);
$totalSavings    = getTotalSavings($pdo, $userId);

$monthlyIncome   = getMonthlyIncome($pdo, $userId, $currentMonth);
$monthlyExpenses = getMonthlyExpenses($pdo, $userId, $currentMonth);

// ---------- Category breakdown (all time + current month) ----------
$categoryAll     = getCategoryExpenses($pdo, $userId);
$categoryMonth   = getCategoryExpenses($pdo, $userId, $currentMonth);

// ---------- Spending trend (last 6 months) ----------
$spendingTrend = getSpendingTrend($pdo, $userId);

// ---------- Income trend (last 6 months) ----------
$incomeTrend = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $incomeTrend[] = [
        'label' => $label,
        'total' => getMonthlyIncome($pdo, $userId, $month)
    ];
}

// ---------- Budget ----------
$budgetProgress = getBudgetProgress($pdo, $userId);

// ---------- Savings ----------
$savingsGoals = getSavingsGoals($pdo, $userId);

// ---------- Prepare JS data ----------
$trendLabels = [];
$expenseValues = [];
$incomeValues = [];

// Build exactly 6 months of data
for ($i = 5; $i >= 0; $i--) {
    $timestamp = strtotime("-$i months");
    $month = date('Y-m', $timestamp);
    $label = date('M Y', $timestamp);

    $trendLabels[] = $label;

    // Expenses
    $monthlyExpense = getMonthlyExpenses($pdo, $userId, $month);
    $expenseValues[] = (float) $monthlyExpense;

    // Income
    $monthlyIncome = getMonthlyIncome($pdo, $userId, $month);
    $incomeValues[] = (float) $monthlyIncome;
}

$catLabels = array_column($categoryAll, 'category');
$catValues = array_column($categoryAll, 'total');

$catMonthLabels = array_column($categoryMonth, 'category');
$catMonthValues = array_column($categoryMonth, 'total');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">☰</button>
            <h1 class="page-title">Analytics</h1>
        </div>
        <div class="header-right">
            <span class="badge"><?= e($monthLabel) ?></span>
        </div>
    </header>

    <div class="page-content">

        <!-- Top Summary -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon income">💰</div>
                <div class="stat-info">
                    <span class="stat-label">Total Income</span>
                    <span class="stat-value"><?= formatMoney($totalIncome) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon expense">💸</div>
                <div class="stat-info">
                    <span class="stat-label">Total Expenses</span>
                    <span class="stat-value"><?= formatMoney($totalExpenses) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon balance">⚖️</div>
                <div class="stat-info">
                    <span class="stat-label">Net Balance</span>
                    <span class="stat-value <?= $balance < 0 ? 'text-danger' : '' ?>">
                        <?= formatMoney($balance) ?>
                    </span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon savings">🎯</div>
                <div class="stat-info">
                    <span class="stat-label">Total Savings</span>
                    <span class="stat-value"><?= formatMoney($totalSavings) ?></span>
                </div>
            </div>
        </div>

        <!-- This Month Snapshot -->
        <div class="card mb-24">
            <div class="card-header">
                <h3>This Month Snapshot — <?= e($monthLabel) ?></h3>
            </div>
            <div class="card-body">
                <div class="month-snapshot">
                    <div class="snapshot-item">
                        <span class="label">Income</span>
                        <strong class="text-success"><?= formatMoney($monthlyIncome) ?></strong>
                    </div>
                    <div class="snapshot-item">
                        <span class="label">Expenses</span>
                        <strong class="text-danger"><?= formatMoney($monthlyExpenses) ?></strong>
                    </div>
                    <div class="snapshot-item">
                        <span class="label">Net</span>
                        <strong class="<?= ($monthlyIncome - $monthlyExpenses) >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= formatMoney($monthlyIncome - $monthlyExpenses) ?>
                        </strong>
                    </div>
                    <?php if ($budgetProgress): ?>
                        <div class="snapshot-item">
                            <span class="label">Budget Used</span>
                            <strong><?= $budgetProgress['percentage'] ?>%</strong>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Income vs Expenses Trend -->
        <div class="card mb-24">
            <div class="card-header">
                <h3>Income vs Expenses (Last 6 Months)</h3>
            </div>
            <div class="card-body">
                <?php if (array_sum($expenseValues) > 0 || array_sum($incomeValues) > 0): ?>
                    <div class="chart-container">
                        <canvas id="incomeExpenseChart" height="260"></canvas>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No data yet. Add income and expenses to see trends.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Category Breakdown (All time) -->
            <div class="card">
                <div class="card-header">
                    <h3>Spending by Category (All Time)</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($categoryAll)): ?>
                        <div class="category-list">
                            <?php
                            $maxCat = max(array_column($categoryAll, 'total'));
                            $totalCat = array_sum(array_column($categoryAll, 'total'));
                            foreach ($categoryAll as $cat):
                                $pctBar = $maxCat > 0 ? ($cat['total'] / $maxCat) * 100 : 0;
                                $pctTotal = $totalCat > 0 ? ($cat['total'] / $totalCat) * 100 : 0;
                            ?>
                                <div class="category-item">
                                    <div class="category-info">
                                        <span class="category-name"><?= e($cat['category']) ?></span>
                                        <span class="category-amount">
                                            <?= formatMoney($cat['total']) ?>
                                            <small>(<?= number_format($pctTotal, 1) ?>%)</small>
                                        </span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?= $pctBar ?>%"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><p>No expense categories yet.</p></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Category This Month -->
            <div class="card">
                <div class="card-header">
                    <h3>Spending by Category (This Month)</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($categoryMonth)): ?>
                        <div class="category-list">
                            <?php
                            $maxCatM = max(array_column($categoryMonth, 'total'));
                            $totalCatM = array_sum(array_column($categoryMonth, 'total'));
                            foreach ($categoryMonth as $cat):
                                $pctBar = $maxCatM > 0 ? ($cat['total'] / $maxCatM) * 100 : 0;
                                $pctTotal = $totalCatM > 0 ? ($cat['total'] / $totalCatM) * 100 : 0;
                            ?>
                                <div class="category-item">
                                    <div class="category-info">
                                        <span class="category-name"><?= e($cat['category']) ?></span>
                                        <span class="category-amount">
                                            <?= formatMoney($cat['total']) ?>
                                            <small>(<?= number_format($pctTotal, 1) ?>%)</small>
                                        </span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?= $pctBar ?>%"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><p>No expenses this month.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Budget + Savings -->
        <div class="dashboard-grid mt-24">
            <!-- Budget Utilization -->
            <div class="card">
                <div class="card-header">
                    <h3>Budget Utilization</h3>
                    <span class="badge"><?= e($monthLabel) ?></span>
                </div>
                <div class="card-body">
                    <?php if ($budgetProgress): ?>
                        <div class="budget-stats">
                            <div class="budget-row">
                                <span>Budget</span>
                                <strong><?= formatMoney($budgetProgress['budget']) ?></strong>
                            </div>
                            <div class="budget-row">
                                <span>Spent</span>
                                <strong><?= formatMoney($budgetProgress['spent']) ?></strong>
                            </div>
                            <div class="budget-row">
                                <span>Remaining</span>
                                <strong class="<?= $budgetProgress['is_over'] ? 'text-danger' : 'text-success' ?>">
                                    <?= formatMoney($budgetProgress['remaining']) ?>
                                </strong>
                            </div>
                        </div>
                        <div class="progress-wrapper">
                            <div class="progress-label">
                                <span>Used</span>
                                <span><?= $budgetProgress['percentage'] ?>%</span>
                            </div>
                            <div class="progress-bar large">
                                <div class="progress-fill <?= $budgetProgress['is_over'] ? 'over' : '' ?>"
                                     style="width: <?= min(100, $budgetProgress['percentage']) ?>%">
                                </div>
                            </div>
                        </div>
                        <?php if ($budgetProgress['is_over']): ?>
                            <p class="over-budget-msg">You have exceeded your budget this month.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No budget set for this month.</p>
                            <a href="<?= $basePath ?>budget/index.php" class="btn btn-primary btn-sm">Set Budget</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Savings Progress -->
            <div class="card">
                <div class="card-header">
                    <h3>Savings Progress</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($savingsGoals)): ?>
                        <?php foreach ($savingsGoals as $goal): ?>
                            <div class="goal-item">
                                <div class="goal-header">
                                    <span class="goal-name"><?= e($goal['goal_name']) ?></span>
                                    <span class="goal-pct"><?= $goal['progress'] ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill success" style="width: <?= min(100, $goal['progress']) ?>%"></div>
                                </div>
                                <div class="goal-amounts">
                                    <span><?= formatMoney($goal['current_amount']) ?> saved</span>
                                    <span>of <?= formatMoney($goal['target_amount']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>No savings goals yet.</p>
                            <a href="<?= $basePath ?>savings/index.php" class="btn btn-primary btn-sm">Create Goal</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</main>

<!-- Pass data to JavaScript -->
<script>
    window.analyticsData = {
        labels: <?= json_encode($trendLabels) ?>,
        income: <?= json_encode($incomeValues) ?>,
        expenses: <?= json_encode($expenseValues) ?>
    };
</script>

<?php
$extraJs = ['charts.js'];
require_once __DIR__ . '/../includes/footer.php';
?>