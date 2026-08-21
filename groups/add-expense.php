<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Add Group Expense';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$groupId = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;

// Verify group ownership
$stmt = $pdo->prepare("SELECT * FROM groups WHERE group_id = ? AND created_by = ?");
$stmt->execute([$groupId, $userId]);
$group = $stmt->fetch();

if (!$group) {
    setFlash('error', 'Group not found or access denied.');
    redirect('index.php');
}

// Fetch members for dropdown
$stmt = $pdo->prepare("SELECT member_id, member_name FROM group_members WHERE group_id = ? ORDER BY member_name");
$stmt->execute([$groupId]);
$members = $stmt->fetchAll();

$errors = [];
$description = $amount = $paid_by = '';
$expense_date = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description  = trim($_POST['description'] ?? '');
    $amount       = trim($_POST['amount'] ?? '');
    $paid_by      = (int)($_POST['paid_by_member_id'] ?? 0);
    $expense_date = trim($_POST['expense_date'] ?? '');

    if ($description === '') {
        $errors[] = 'Description is required.';
    }
    if ($amount === '' || !is_numeric($amount) || $amount <= 0) {
        $errors[] = 'Please enter a valid amount greater than 0.';
    }
    if ($paid_by <= 0) {
        $errors[] = 'Please select who paid.';
    }
    $dateObj = DateTime::createFromFormat('Y-m-d', $expense_date);

if (!$dateObj || $dateObj->format('Y-m-d') !== $expense_date) {
    $errors[] = 'Please enter a valid expense date.';
}

    // Verify paid_by belongs to this group
    $validMember = false;
    foreach ($members as $m) {
        if ((int)$m['member_id'] === $paid_by) {
            $validMember = true;
            break;
        }
    }
    if (!$validMember) {
        $errors[] = 'Invalid member selected.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO group_expenses (group_id, description, amount, paid_by_member_id, expense_date, created_by)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        if ($stmt->execute([$groupId, $description, $amount, $paid_by, $expense_date, $userId])) {
            setFlash('success', 'Group expense added successfully.');
            redirect('details.php?id=' . $groupId);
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
            <h1 class="page-title">Add Expense — <?= e($group['group_name']) ?></h1>
        </div>
        <div class="header-right">
            <a href="details.php?id=<?= $groupId ?>" class="btn btn-outline">← Back</a>
        </div>
    </header>

    <div class="page-content">
        <div class="form-container">
            <div class="card">
                <div class="card-header">
                    <h3>New Shared Expense</h3>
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
                            <label for="description">Description *</label>
                            <input type="text" id="description" name="description"
                                   value="<?= e($description) ?>" placeholder="e.g. Dinner at restaurant" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="amount">Amount (Rs.) *</label>
                                <input type="number" id="amount" name="amount" step="0.01" min="0.01"
                                       value="<?= e($amount) ?>" placeholder="0.00" required>
                            </div>

                            <div class="form-group">
                                <label for="expense_date">Date *</label>
                                <input type="date" id="expense_date" name="expense_date"
                                       value="<?= e($expense_date) ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="paid_by_member_id">Paid By *</label>
                            <select id="paid_by_member_id" name="paid_by_member_id" required>
                                <option value="">Select member</option>
                                <?php foreach ($members as $m): ?>
                                    <option value="<?= (int)$m['member_id'] ?>" <?= $paid_by == $m['member_id'] ? 'selected' : '' ?>>
                                        <?= e($m['member_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Add Expense</button>
                            <a href="details.php?id=<?= $groupId ?>" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>