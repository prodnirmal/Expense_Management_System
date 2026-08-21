<?php
/**
 * Path: dashboard/index.php
 */
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Dashboard';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$totalIncome    = getTotalIncome($pdo, $userId);
$totalExpenses  = getTotalExpenses($pdo, $userId);
$balance        = getBalance($pdo, $userId);
$totalSavings   = getTotalSavings($pdo, $userId);
$categoryData   = getCategoryExpenses($pdo, $userId);
$recentTxns     = getRecentTransactions($pdo, $userId, 8);
$budgetProgress = getBudgetProgress($pdo, $userId);
$savingsGoals   = getSavingsGoals($pdo, $userId);
$spendingTrend  = getSpendingTrend($pdo, $userId);

$trendLabels = array_column($spendingTrend, 'label');
$trendValues = array_column($spendingTrend, 'total');
$catLabels   = array_column($categoryData, 'category');
$catValues   = array_column($categoryData, 'total');

$firstName  = explode(' ', $_SESSION['full_name'] ?? 'User')[0];
$avatarSeed = urlencode($_SESSION['full_name'] ?? 'User');
$avatarUrl  = "https://api.dicebear.com/7.x/initials/svg?seed={$avatarSeed}&backgroundColor=fafaf9&textColor=0a1f17";

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div class="header-left">
            <button type="button" class="menu-toggle" id="menuToggle" aria-label="Menu">
                <span class="icon" data-lucide="menu"></span>
            </button>
            <h1 class="page-title">Dashboard</h1>
        </div>
        <div class="header-right">
            <div class="user-menu">
                <div class="user-info">
                    <span class="user-name"><?= e($_SESSION['full_name']) ?></span>
                    <span class="user-email"><?= e($_SESSION['email']) ?></span>
                </div>
                <div class="user-avatar">
                    <img src="<?= e($avatarUrl) ?>" alt="" width="32" height="32">
                </div>
            </div>
        </div>
    </header>

    <div class="page-content">
        <div class="page-banner">
            <h2>Welcome back, <?= e($firstName) ?></h2>
            <p><?= date('l, j F Y') ?> · Overview of your finances in NPR</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card stat-card--primary">
                <span class="stat-card__label">Current balance</span>
                <span class="stat-card__value money <?= $balance < 0 ? 'is-negative' : '' ?>">
                    <?= formatMoney($balance) ?>
                </span>
                <span class="stat-card__meta">Income − expenses</span>
            </div>
            <div class="stat-card">
                <span class="stat-card__label">Total income</span>
                <span class="stat-card__value money"><?= formatMoney($totalIncome) ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-card__label">Total expenses</span>
                <span class="stat-card__value money <?= $totalExpenses > 0 ? 'is-negative' : '' ?>">
                    <?= formatMoney($totalExpenses) ?>
                </span>
            </div>
            <div class="stat-card">
                <span class="stat-card__label">Savings</span>
                <span class="stat-card__value money"><?= formatMoney($totalSavings) ?></span>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <div class="card-header">
                    <h3>Spending trend</h3>
                </div>
                <div class="card-body">
                    <?php if (array_sum($trendValues) > 0): ?>
                        <div class="chart-container">
                            <canvas id="trendChart"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state__icon"><span class="icon" data-lucide="line-chart"></span></div>
                            <p>No expense data yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>By category</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($categoryData)): ?>
                        <div class="chart-container">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state__icon"><span class="icon" data-lucide="pie-chart"></span></div>
                            <p>No category data yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <div class="card-header">
                    <h3>Recent transactions</h3>
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($recentTxns)): ?>
                        <div class="txn-list">
                            <?php foreach ($recentTxns as $txn): ?>
                                <div class="txn-item">
                                    <div class="txn-icon <?= e($txn['type']) ?>">
                                        <span class="icon" data-lucide="<?= $txn['type'] === 'income' ? 'arrow-down-left' : 'arrow-up-right' ?>"></span>
                                    </div>
                                    <div class="txn-details">
                                        <span class="txn-desc"><?= e($txn['description'] ?: $txn['label']) ?></span>
                                        <span class="txn-meta">
                                            <?= e($txn['label']) ?> · <?= date('j M Y', strtotime($txn['txn_date'])) ?>
                                        </span>
                                    </div>
                                    <div class="txn-amount money <?= e($txn['type']) ?>">
                                        <?= $txn['type'] === 'income' ? '+' : '−' ?><?= formatMoney($txn['amount']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state__icon"><span class="icon" data-lucide="inbox"></span></div>
                            <h3>No transactions</h3>
                            <p>Add income or expenses to see activity here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-stack">
                <div class="card">
                    <div class="card-header">
                        <h3>Budget</h3>
                        <span class="badge"><?= date('M Y') ?></span>
                    </div>
                    <div class="card-body">
                        <?php if ($budgetProgress): ?>
                            <div class="budget-row">
                                <span>Limit</span>
                                <strong class="money"><?= formatMoney($budgetProgress['budget']) ?></strong>
                            </div>
                            <div class="budget-row">
                                <span>Spent</span>
                                <strong class="money"><?= formatMoney($budgetProgress['spent']) ?></strong>
                            </div>
                            <div class="budget-row">
                                <span>Remaining</span>
                                <strong class="money <?= $budgetProgress['is_over'] ? 'text-danger' : 'text-success' ?>">
                                    <?= formatMoney($budgetProgress['remaining']) ?>
                                </strong>
                            </div>
                            <div class="progress-wrapper">
                                <div class="progress-label">
                                    <span>Used</span>
                                    <span><?= $budgetProgress['percentage'] ?>%</span>
                                </div>
                                <div class="progress-bar large">
                                    <div class="progress-fill <?= $budgetProgress['is_over'] ? 'over' : '' ?>"
                                         style="width: <?= min(100, $budgetProgress['percentage']) ?>%"></div>
                                </div>
                            </div>
                            <?php if ($budgetProgress['is_over']): ?>
                                <p class="over-budget-msg">Over budget this month.</p>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="empty-state" style="padding: 24px;">
                                <p>No budget for this month.</p>
                                <a href="<?= $basePath ?>budget/index.php" class="btn btn-primary btn-sm">Set budget</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Savings goals</h3>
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
                                        <div class="progress-fill" style="width: <?= min(100, (float)$goal['progress']) ?>%"></div>
                                    </div>
                                    <div class="goal-amounts">
                                        <span><?= formatMoney($goal['current_amount']) ?> saved</span>
                                        <span>of <?= formatMoney($goal['target_amount']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state" style="padding: 24px;">
                                <p>No savings goals yet.</p>
                                <a href="<?= $basePath ?>savings/index.php" class="btn btn-primary btn-sm">Create goal</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
window.dashboardData = {
    trendLabels: <?= json_encode($trendLabels) ?>,
    trendValues: <?= json_encode($trendValues) ?>,
    catLabels: <?= json_encode($catLabels) ?>,
    catValues: <?= json_encode($catValues) ?>
};
</script>
<?php
$extraJs = ['charts.js'];
require_once __DIR__ . '/../includes/footer.php';
?>