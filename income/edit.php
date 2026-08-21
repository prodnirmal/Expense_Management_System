<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Edit Income';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$incomeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch and verify ownership
$stmt = $pdo->prepare("SELECT * FROM income WHERE income_id = ? AND user_id = ?");
$stmt->execute([$incomeId, $userId]);
$income = $stmt->fetch();

if (!$income) {
    setFlash('error', 'Income record not found or access denied.');
    redirect('index.php');
}

$errors = [];
$amount      = $income['amount'];
$source      = $income['source'];
$description = $income['description'] ?? '';
$income_date = $income['income_date'];

$sources = ['Salary', 'Freelancing', 'Allowance', 'Scholarship', 'Business', 'Other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount      = trim($_POST['amount'] ?? '');
    $source      = trim($_POST['source'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $income_date = trim($_POST['income_date'] ?? '');

    if ($amount === '' || !is_numeric($amount) || $amount <= 0) {
        $errors[] = 'Please enter a valid amount greater than 0.';
    }
    if ($source === '' || !in_array($source, $sources)) {
        $errors[] = 'Please select a valid source.';
    }
    if ($income_date === '') {
        $errors[] = 'Income date is required.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "UPDATE income 
             SET amount = ?, source = ?, description = ?, income_date = ?
             WHERE income_id = ? AND user_id = ?"
        );

        if ($stmt->execute([$amount, $source, $description ?: null, $income_date, $incomeId, $userId])) {
            setFlash('success', 'Income updated successfully.');
            redirect('index.php');
        } else {
            $errors[] = 'Failed to update income. Please try again.';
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
            <h1 class="page-title">Edit Income</h1>
        </div>
        <div class="header-right">
            <a href="index.php" class="btn btn-outline">← Back to Income</a>
        </div>
    </header>

    <div class="page-content">
        <div class="form-container">
            <div class="card">
                <div class="card-header">
                    <h3>Edit Income</h3>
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
                                       value="<?= e($amount) ?>" required>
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
                                   value="<?= e($description) ?>">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Update Income</button>
                            <a href="index.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>