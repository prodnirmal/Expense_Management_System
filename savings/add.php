<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'New Savings Goal';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$errors = [];
$goal_name = $target_amount = $current_amount = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $goal_name      = trim($_POST['goal_name'] ?? '');
    $target_amount  = trim($_POST['target_amount'] ?? '');
    $current_amount = trim($_POST['current_amount'] ?? '0');

    if ($goal_name === '') {
        $errors[] = 'Goal name is required.';
    } elseif (strlen($goal_name) > 150) {
        $errors[] = 'Goal name is too long.';
    }

    if ($target_amount === '' || !is_numeric($target_amount) || $target_amount <= 0) {
        $errors[] = 'Please enter a valid target amount greater than 0.';
    }

    if ($current_amount === '' || !is_numeric($current_amount) || $current_amount < 0) {
        $errors[] = 'Current amount must be 0 or greater.';
    }

    if (empty($errors) && $current_amount > $target_amount) {
        $errors[] = 'Current amount cannot be greater than target amount.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO savings_goals (user_id, goal_name, target_amount, current_amount)
             VALUES (?, ?, ?, ?)"
        );

        if ($stmt->execute([$userId, $goal_name, $target_amount, $current_amount])) {
            setFlash('success', 'Savings goal created successfully.');
            redirect('index.php');
        } else {
            $errors[] = 'Failed to create goal. Please try again.';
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
            <h1 class="page-title">New Savings Goal</h1>
        </div>
        <div class="header-right">
            <a href="index.php" class="btn btn-outline">← Back to Savings</a>
        </div>
    </header>

    <div class="page-content">
        <div class="form-container">
            <div class="card">
                <div class="card-header">
                    <h3>Create Goal</h3>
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
                                   value="<?= e($goal_name) ?>" placeholder="e.g. New Laptop" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="target_amount">Target Amount (Rs.) *</label>
                                <input type="number" id="target_amount" name="target_amount" step="0.01" min="0.01"
                                       value="<?= e($target_amount) ?>" placeholder="100000" required>
                            </div>

                            <div class="form-group">
                                <label for="current_amount">Already Saved (Rs.)</label>
                                <input type="number" id="current_amount" name="current_amount" step="0.01" min="0"
                                       value="<?= e($current_amount ?: '0') ?>" placeholder="0">
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Create Goal</button>
                            <a href="index.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>