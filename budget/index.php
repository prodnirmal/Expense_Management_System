<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Budget';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$currentMonth = date('Y-m');          // e.g. 2026-08
$monthLabel   = date('F Y');          // e.g. August 2026

$errors  = [];
$success = false;

// ---------- Handle form submission (Set / Update Budget) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = trim($_POST['amount'] ?? '');

    if ($amount === '' || !is_numeric($amount) || $amount <= 0) {
        $errors[] = 'Please enter a valid budget amount greater than 0.';
    }

    if (empty($errors)) {
        // Check if budget already exists for this month
        $stmt = $pdo->prepare(
            "SELECT budget_id FROM budgets WHERE user_id = ? AND budget_month = ?"
        );
        $stmt->execute([$userId, $currentMonth]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update
            $stmt = $pdo->prepare(
                "UPDATE budgets SET amount = ?, updated_at = NOW() 
                 WHERE user_id = ? AND budget_month = ?"
            );
            $stmt->execute([$amount, $userId, $currentMonth]);
            setFlash('success', 'Budget updated successfully.');
        } else {
            // Insert
            $stmt = $pdo->prepare(
                "INSERT INTO budgets (user_id, amount, budget_month) VALUES (?, ?, ?)"
            );
            $stmt->execute([$userId, $amount, $currentMonth]);
            setFlash('success', 'Budget set successfully.');
        }

        redirect('index.php');
    }
}

// ---------- Fetch current budget progress ----------
$budgetProgress = getBudgetProgress($pdo, $userId);

// Current budget amount for the form (if exists)
$currentBudgetAmount = $budgetProgress['budget'] ?? '';

// ---------- Optional: Recent budget history (last 6 months) ----------
$stmt = $pdo->prepare(
    "SELECT budget_month, amount 
     FROM budgets 
     WHERE user_id = ? 
     ORDER BY budget_month DESC 
     LIMIT 6"
);
$stmt->execute([$userId]);
$budgetHistory = $stmt->fetchAll();

$flash = getFlash();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">☰</button>
            <h1 class="page-title">Budget</h1>
        </div>
    </header>

    <div class="page-content">

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="budget-layout">

            <!-- Left: Current Month Overview -->
            <div class="card budget-overview-card">
                <div class="card-header">
                    <h3>Monthly Budget</h3>
                    <span class="badge"><?= e($monthLabel) ?></span>
                </div>
                <div class="card-body">

                    <?php if ($budgetProgress): ?>
                        <!-- Stats -->
                        <div class="budget-stats-grid">
                            <div class="budget-stat">
                                <span class="budget-stat-label">Budget Limit</span>
                                <span class="budget-stat-value"><?= formatMoney($budgetProgress['budget']) ?></span>
                            </div>
                            <div class="budget-stat">
                                <span class="budget-stat-label">Amount Spent</span>
                                <span class="budget-stat-value"><?= formatMoney($budgetProgress['spent']) ?></span>
                            </div>
                            <div class="budget-stat">
                                <span class="budget-stat-label">Remaining</span>
                                <span class="budget-stat-value <?= $budgetProgress['is_over'] ? 'text-danger' : 'text-success' ?>">
                                    <?= formatMoney($budgetProgress['remaining']) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Progress -->
                        <div class="progress-wrapper mt-24">
                            <div class="progress-label">
                                <span>Budget Used</span>
                                <span class="fw-600"><?= $budgetProgress['percentage'] ?>%</span>
                            </div>
                            <div class="progress-bar large">
                                <div class="progress-fill <?= $budgetProgress['is_over'] ? 'over' : '' ?>"
                                     style="width: <?= min(100, $budgetProgress['percentage']) ?>%">
                                </div>
                            </div>
                        </div>

                        <?php if ($budgetProgress['is_over']): ?>
                            <div class="over-budget-alert">
                                <strong>Over Budget!</strong>
                                You have exceeded your monthly budget by 
                                <?= formatMoney(abs($budgetProgress['remaining'])) ?>.
                            </div>
                        <?php elseif ($budgetProgress['percentage'] >= 80): ?>
                            <div class="warning-budget-alert">
                                You have used <?= $budgetProgress['percentage'] ?>% of your budget. Spend carefully!
                            </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">📅</div>
                            <h3>No budget set for <?= e($monthLabel) ?></h3>
                            <p>Set a monthly budget to start tracking your spending.</p>
                        </div>
                    <?php endif; ?>

                </div>
            </div>

            <!-- Right: Set / Update Form -->
            <div class="card">
                <div class="card-header">
                    <h3><?= $budgetProgress ? 'Update Budget' : 'Set Budget' ?></h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" class="app-form" novalidate>
                        <div class="form-group">
                            <label for="amount">Monthly Budget Amount (Rs.) *</label>
                            <input type="number" id="amount" name="amount" step="0.01" min="0.01"
                                   value="<?= e($currentBudgetAmount) ?>"
                                   placeholder="e.g. 15000" required>
                            <small class="form-hint">This limit applies to <?= e($monthLabel) ?></small>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <?= $budgetProgress ? 'Update Budget' : 'Set Budget' ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        <!-- Budget History -->
        <?php if (!empty($budgetHistory)): ?>
            <div class="card mt-24">
                <div class="card-header">
                    <h3>Recent Budget History</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th class="text-right">Budget Amount</th>
                                    <th class="text-right">Spent</th>
                                    <th class="text-right">Remaining</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($budgetHistory as $hist): 
                                    $spent = getMonthlyExpenses($pdo, $userId, $hist['budget_month']);
                                    $remaining = $hist['amount'] - $spent;
                                    $isOver = $spent > $hist['amount'];
                                    $monthName = date('F Y', strtotime($hist['budget_month'] . '-01'));
                                ?>
                                    <tr>
                                        <td class="fw-500"><?= e($monthName) ?></td>
                                        <td class="text-right"><?= formatMoney($hist['amount']) ?></td>
                                        <td class="text-right"><?= formatMoney($spent) ?></td>
                                        <td class="text-right <?= $isOver ? 'text-danger' : 'text-success' ?>">
                                            <?= formatMoney($remaining) ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($isOver): ?>
                                                <span class="status-badge over">Over</span>
                                            <?php else: ?>
                                                <span class="status-badge ok">On Track</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>