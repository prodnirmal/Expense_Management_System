<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Income';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

// ---------- Filters ----------
$search   = trim($_GET['search'] ?? '');
$source   = trim($_GET['source'] ?? '');
$fromDate = trim($_GET['from_date'] ?? '');
$toDate   = trim($_GET['to_date'] ?? '');

$sql = "SELECT * FROM income WHERE user_id = ?";
$params = [$userId];

if ($search !== '') {
    $sql .= " AND (description LIKE ? OR source LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
}

if ($source !== '') {
    $sql .= " AND source = ?";
    $params[] = $source;
}

if ($fromDate !== '') {
    $sql .= " AND income_date >= ?";
    $params[] = $fromDate;
}

if ($toDate !== '') {
    $sql .= " AND income_date <= ?";
    $params[] = $toDate;
}

$sql .= " ORDER BY income_date DESC, created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$incomes = $stmt->fetchAll();

$totalFiltered = array_sum(array_column($incomes, 'amount'));

$sources = ['Salary', 'Freelancing', 'Allowance', 'Scholarship', 'Business', 'Other'];

$flash = getFlash();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">☰</button>
            <h1 class="page-title">Income</h1>
        </div>
        <div class="header-right">
            <a href="add.php" class="btn btn-primary">+ Add Income</a>
        </div>
    </header>

    <div class="page-content">

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="card filters-card">
            <div class="card-body">
                <form method="GET" action="" class="filters-form">
                    <div class="filter-group">
                        <input type="text" name="search" placeholder="Search description or source..."
                               value="<?= e($search) ?>">
                    </div>

                    <div class="filter-group">
                        <select name="source">
                            <option value="">All Sources</option>
                            <?php foreach ($sources as $src): ?>
                                <option value="<?= e($src) ?>" <?= $source === $src ? 'selected' : '' ?>>
                                    <?= e($src) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <input type="date" name="from_date" value="<?= e($fromDate) ?>" title="From date">
                    </div>

                    <div class="filter-group">
                        <input type="date" name="to_date" value="<?= e($toDate) ?>" title="To date">
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <a href="index.php" class="btn btn-outline">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary -->
        <div class="list-summary">
            <span><?= count($incomes) ?> income record(s) found</span>
            <span>Total: <strong class="text-success"><?= formatMoney($totalFiltered) ?></strong></span>
        </div>

        <!-- Income Table -->
        <div class="card">
            <div class="card-body p-0">
                <?php if (!empty($incomes)): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Source</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($incomes as $inc): ?>
                                    <tr>
                                        <td><?= date('d M Y', strtotime($inc['income_date'])) ?></td>
                                        <td>
                                            <span class="fw-500">
                                                <?= e($inc['description'] ?: $inc['source']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge-category"><?= e($inc['source']) ?></span>
                                        </td>
                                        <td class="text-right fw-600 text-success">
                                            + <?= formatMoney($inc['amount']) ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="action-buttons">
                                                <a href="edit.php?id=<?= (int)$inc['income_id'] ?>"
                                                   class="btn-icon edit" title="Edit">✏️</a>
                                                <form method="POST" action="delete.php" class="inline-form"
                                                      onsubmit="return confirm('Are you sure you want to delete this income record?');">
                                                    <input type="hidden" name="income_id" value="<?= (int)$inc['income_id'] ?>">
                                                    <button type="submit" class="btn-icon delete" title="Delete">🗑️</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">💰</div>
                        <h3>No income records found</h3>
                        <p>Start by adding your first income entry.</p>
                        <a href="add.php" class="btn btn-primary">+ Add Income</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>