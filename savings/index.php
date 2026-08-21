<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Savings';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$goals = getSavingsGoals($pdo, $userId);
$totalSaved = getTotalSavings($pdo, $userId);
$totalTarget = 0;

foreach ($goals as $g) {
    $totalTarget += $g['target_amount'];
}

$flash = getFlash();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">☰</button>
            <h1 class="page-title">Savings Goals</h1>
        </div>
        <div class="header-right">
            <a href="add.php" class="btn btn-primary">+ New Goal</a>
        </div>
    </header>

    <div class="page-content">

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <!-- Summary Cards -->
        <div class="stats-grid savings-stats">
            <div class="stat-card">
                <div class="stat-icon savings">🎯</div>
                <div class="stat-info">
                    <span class="stat-label">Active Goals</span>
                    <span class="stat-value"><?= count($goals) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon income">💰</div>
                <div class="stat-info">
                    <span class="stat-label">Total Saved</span>
                    <span class="stat-value"><?= formatMoney($totalSaved) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon balance">🏁</div>
                <div class="stat-info">
                    <span class="stat-label">Total Target</span>
                    <span class="stat-value"><?= formatMoney($totalTarget) ?></span>
                </div>
            </div>
        </div>

        <!-- Goals List -->
        <?php if (!empty($goals)): ?>
            <div class="goals-grid">
                <?php foreach ($goals as $goal): 
                    $remaining = $goal['target_amount'] - $goal['current_amount'];
                    $progress  = min(100, (float)$goal['progress']);
                    $isCompleted = $goal['current_amount'] >= $goal['target_amount'];
                ?>
                    <div class="card goal-card <?= $isCompleted ? 'completed' : '' ?>">
                        <div class="card-body">
                            <div class="goal-card-header">
                                <h3 class="goal-title"><?= e($goal['goal_name']) ?></h3>
                                <?php if ($isCompleted): ?>
                                    <span class="status-badge ok">Completed</span>
                                <?php else: ?>
                                    <span class="goal-percent"><?= $progress ?>%</span>
                                <?php endif; ?>
                            </div>

                            <div class="progress-bar large">
                                <div class="progress-fill success" style="width: <?= $progress ?>%"></div>
                            </div>

                            <div class="goal-amounts-row">
                                <div>
                                    <span class="label">Saved</span>
                                    <strong><?= formatMoney($goal['current_amount']) ?></strong>
                                </div>
                                <div class="text-right">
                                    <span class="label">Target</span>
                                    <strong><?= formatMoney($goal['target_amount']) ?></strong>
                                </div>
                            </div>

                            <?php if (!$isCompleted): ?>
                                <div class="goal-remaining">
                                    Remaining: <strong><?= formatMoney(max(0, $remaining)) ?></strong>
                                </div>
                            <?php endif; ?>

                            <div class="goal-actions">
                                <a href="edit.php?id=<?= (int)$goal['goal_id'] ?>" class="btn btn-outline btn-sm">
                                    Edit / Add Money
                                </a>
                                <form method="POST" action="delete.php" class="inline-form"
                                      onsubmit="return confirm('Are you sure you want to delete this savings goal?');">
                                    <input type="hidden" name="goal_id" value="<?= (int)$goal['goal_id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm btn-danger-outline">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div class="empty-state">
                        <div class="empty-icon">🎯</div>
                        <h3>No savings goals yet</h3>
                        <p>Create your first goal and start saving towards something meaningful.</p>
                        <a href="add.php" class="btn btn-primary">+ Create Goal</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>