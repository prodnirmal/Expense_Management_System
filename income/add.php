<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Add Income';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$errors = [];
$amount = $source = $description = '';
$income_date = date('Y-m-d');

$sources = ['Salary', 'Freelancing', 'Allowance', 'Scholarship', 'Business', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount      = trim($_POST['amount'] ?? '');
    $source      = trim($_POST['source'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $income_date = trim($_POST['income_date'] ?? '');

    // Validation
    if ($amount === '' || !is_numeric($amount) || $amount <= 0) {
        $errors[] = 'Please enter a valid amount greater than 0.';
    }

    if ($source === '' || !in_array($source, $sources, true)) {
        $errors[] = 'Please select a valid source.';
    }

    if ($income_date === '') {
        $errors[] = 'Income date is required.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO income (user_id, amount, source, description, income_date)
             VALUES (?, ?, ?, ?, ?)"
        );

        if ($stmt->execute([$userId, $amount, $source, $description ?: null, $income_date])) {
            setFlash('success', 'Income added successfully.');
            redirect('index.php');
        } else {
            $errors[] = 'Failed to add income. Please try again.';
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
            <h1 class="page-title">Add Income</h1>
        </div>
        <div class="header-right">
            <a href="index.php" class="btn btn-outline">← Back to Income</a>
        </div>
    </header>

    <div class="page-content">
        <div class="form-container">
            <div class="card">
                <div class="card-header">
                    <h3>New Income</h3>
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
                        <div class="form-row">
                            <div class="form-group">
                                <label for="amount">Amount (Rs.) *</label>
                                <input type="number" id="amount" name="amount" step="0.01" min="0.01"
                                       value="<?= e($amount) ?>" placeholder="0.00" required>
                            </div>

                            <div class="form-group">
                                <label for="income_date">Income Date *</label>
                                <input type="date" id="income_date" name="income_date"
                                       value="<?= e($income_date) ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="source">Source *</label>
                            <select id="source" name="source" required>
                                <option value="">Select source</option>
                                <?php foreach ($sources as $src): ?>
                                    <option value="<?= e($src) ?>" <?= $source === $src ? 'selected' : '' ?>>
                                        <?= e($src) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="description">Description (optional)</label>
                            <input type="text" id="description" name="description"
                                   value="<?= e($description) ?>" placeholder="e.g. Monthly pocket money">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Save Income</button>
                            <a href="index.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>