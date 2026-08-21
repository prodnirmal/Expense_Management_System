<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Edit Savings Goal';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$goalId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch and verify ownership
$stmt = $pdo->prepare(
    "SELECT * FROM savings_goals WHERE goal_id = ? AND user_id = ?"
);
$stmt->execute([$goalId, $userId]);
$goal = $stmt->fetch();

if (!$goal) {
    setFlash('error', 'Savings goal not found or access denied.');
    redirect('index.php');
}

$errors = [];
$goal_name      = $goal['goal_name'];
$target_amount  = $goal['target_amount'];
$current_amount = $goal['current_amount'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $goal_name      = trim($_POST['goal_name'] ?? '');
    $target_amount  = trim($_POST['target_amount'] ?? '');
    $current_amount = trim($_POST['current_amount'] ?? '0');

    if ($goal_name === '') {
        $errors[] = 'Goal name is required.';
    }

    if ($target_amount === '' || !is_numeric($target_amount) || $target_amount <= 0) {
        $errors[] = 'Please enter a valid target amount greater than 0.';
    }

    if ($current_amount === '' || !is_numeric($current_amount) || $current_amount < 0) {
        $errors[] = 'Current amount must be 0 or greater.';
    }

    if (empty($errors) && $current_amount > $target_amount) {
        // Allow it but we can also soft-warn; for simplicity we allow over-saving
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "UPDATE savings_goals 
             SET goal_name = ?, target_amount = ?, current_amount = ?, updated_at = NOW()
             WHERE goal_id = ? AND user_id = ?"
        );

        if ($stmt->execute([$goal_name, $target_amount, $current_amount, $goalId, $userId])) {
            setFlash('success', 'Savings goal updated successfully.');
            redirect('index.php');
        } else {
            $errors[] = 'Failed to update goal. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">☰</button>
            <h1 class="page-title">Edit Savings Goal</h1>
        </div>
        <div class="header-right">
            <a href="index.php" class="btn btn-outline">← Back to Savings</a>
        </div>
    </header>

    <div class="page-content">
        <div class="form-container">
            <div class="card">
                <div class="card-header">
                    <h3>Edit Goal</h3>
                </div>
                <div class="card-body">

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="" class="app-form" novalidate>
                        <div class="form-group">
                            <label for="goal_name">Goal Name *</label>
                            <input type="text" id="goal_name" name="goal_name"
                                   value="<?= e($goal_name) ?>" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="target_amount">Target Amount (Rs.) *</label>
                                <input type="number" id="target_amount" name="target_amount" step="0.01" min="0.01"
                                       value="<?= e($target_amount) ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="current_amount">Current Saved (Rs.) *</label>
                                <input type="number" id="current_amount" name="current_amount" step="0.01" min="0"
                                       value="<?= e($current_amount) ?>" required>
                                <small class="form-hint">Update this value when you add money to the goal</small>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Update Goal</button>
                            <a href="index.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>