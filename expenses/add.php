<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Add Expense';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$errors = [];
$amount = $category = $description = $payment_method = '';
$expense_date = date('Y-m-d');

$categories = ['Food', 'Transportation', 'Education', 'Entertainment', 'Shopping', 'Bills', 'Health', 'Other'];
$paymentMethods = ['Cash', 'Debit Card', 'Credit Card', 'Online Banking', 'eSewa', 'Khalti', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount         = trim($_POST['amount'] ?? '');
    $category       = trim($_POST['category'] ?? '');
    $description    = trim($_POST['description'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');
    $expense_date   = trim($_POST['expense_date'] ?? '');

    // Validation
    if ($amount === '' || !is_numeric($amount) || $amount <= 0) {
        $errors[] = 'Please enter a valid amount greater than 0.';
    }

    if ($category === '' || !in_array($category, $categories)) {
        $errors[] = 'Please select a valid category.';
    }

    if ($description === '') {
        $errors[] = 'Description is required.';
    } elseif (strlen($description) > 255) {
        $errors[] = 'Description is too long.';
    }

    if ($payment_method === '' || !in_array($payment_method, $paymentMethods)) {
        $errors[] = 'Please select a valid payment method.';
    }

    if ($expense_date === '') {
        $errors[] = 'Expense date is required.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO expenses (user_id, amount, category, description, payment_method, expense_date)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        if ($stmt->execute([$userId, $amount, $category, $description, $payment_method, $expense_date])) {
            setFlash('success', 'Expense added successfully.');
            redirect('index.php');
        } else {
            $errors[] = 'Failed to add expense. Please try again.';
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
            <h1 class="page-title">Add Expense</h1>
        </div>
        <div class="header-right">
            <a href="index.php" class="btn btn-outline">← Back to Expenses</a>
        </div>
    </header>

    <div class="page-content">
        <div class="form-container">
            <div class="card">
                <div class="card-header">
                    <h3>New Expense</h3>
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
                                <label for="expense_date">Expense Date *</label>
                                <input type="date" id="expense_date" name="expense_date"
                                       value="<?= e($expense_date) ?>" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="category">Category *</label>
                                <select id="category" name="category" required>
                                    <option value="">Select category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                                            <?= e($cat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="payment_method">Payment Method *</label>
                                <select id="payment_method" name="payment_method" required>
                                    <option value="">Select method</option>
                                    <?php foreach ($paymentMethods as $method): ?>
                                        <option value="<?= e($method) ?>" <?= $payment_method === $method ? 'selected' : '' ?>>
                                            <?= e($method) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="description">Description *</label>
                            <input type="text" id="description" name="description"
                                   value="<?= e($description) ?>" placeholder="e.g. Lunch at canteen" required>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Save Expense</button>
                            <a href="index.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>