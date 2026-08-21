<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Group Details';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$groupId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch group + ownership check
$stmt = $pdo->prepare("SELECT * FROM groups WHERE group_id = ? AND created_by = ?");
$stmt->execute([$groupId, $userId]);
$group = $stmt->fetch();

if (!$group) {
    setFlash('error', 'Group not found or access denied.');
    redirect('index.php');
}

// Fetch members
$stmt = $pdo->prepare("SELECT * FROM group_members WHERE group_id = ? ORDER BY member_name");
$stmt->execute([$groupId]);
$members = $stmt->fetchAll();
$memberCount = count($members);

// Fetch expenses
$stmt = $pdo->prepare(
    "SELECT ge.*, gm.member_name AS paid_by_name
     FROM group_expenses ge
     JOIN group_members gm ON ge.paid_by_member_id = gm.member_id
     WHERE ge.group_id = ?
     ORDER BY ge.expense_date DESC, ge.created_at DESC"
);
$stmt->execute([$groupId]);
$expenses = $stmt->fetchAll();

$totalSpent = array_sum(array_column($expenses, 'amount'));

// ---------- Calculate Balances (Equal split) ----------
$balances = []; // member_id => net balance
foreach ($members as $m) {
    $balances[$m['member_id']] = [
        'name'       => $m['member_name'],
        'paid'       => 0,
        'share'      => 0,
        'balance'    => 0
    ];
}

foreach ($expenses as $exp) {
    $share = $memberCount > 0 ? $exp['amount'] / $memberCount : 0;

    // Add to payer's paid amount
    if (isset($balances[$exp['paid_by_member_id']])) {
        $balances[$exp['paid_by_member_id']]['paid'] += $exp['amount'];
    }

    // Add equal share to every member
    foreach ($balances as $mid => &$data) {
        $data['share'] += $share;
    }
    unset($data);
}

// Final balance = paid - share
foreach ($balances as &$data) {
    $data['balance'] = round($data['paid'] - $data['share'], 2);
}
unset($data);

// Simple "who owes whom" (settlement suggestions)
$debtors  = [];
$creditors = [];
foreach ($balances as $mid => $data) {
    if ($data['balance'] < -0.01) {
        $debtors[] = ['id' => $mid, 'name' => $data['name'], 'amount' => abs($data['balance'])];
    } elseif ($data['balance'] > 0.01) {
        $creditors[] = ['id' => $mid, 'name' => $data['name'], 'amount' => $data['balance']];
    }
}

// Greedy settlement
$settlements = [];
$i = 0; $j = 0;
while ($i < count($debtors) && $j < count($creditors)) {
    $pay = min($debtors[$i]['amount'], $creditors[$j]['amount']);
    $settlements[] = [
        'from'   => $debtors[$i]['name'],
        'to'     => $creditors[$j]['name'],
        'amount' => round($pay, 2)
    ];
    $debtors[$i]['amount'] -= $pay;
    $creditors[$j]['amount'] -= $pay;
    if ($debtors[$i]['amount'] < 0.01) $i++;
    if ($creditors[$j]['amount'] < 0.01) $j++;
}

$flash = getFlash();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">☰</button>
            <h1 class="page-title"><?= e($group['group_name']) ?></h1>
        </div>
        <div class="header-right">
            <a href="add-expense.php?group_id=<?= $groupId ?>" class="btn btn-primary">+ Add Expense</a>
            <a href="index.php" class="btn btn-outline">← Groups</a>
        </div>
    </header>

    <div class="page-content">

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <!-- Summary -->
        <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <span class="stat-label">Members</span>
                    <span class="stat-value"><?= $memberCount ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon expense">💸</div>
                <div class="stat-info">
                    <span class="stat-label">Total Shared</span>
                    <span class="stat-value"><?= formatMoney($totalSpent) ?></span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📄</div>
                <div class="stat-info">
                    <span class="stat-label">Expenses</span>
                    <span class="stat-value"><?= count($expenses) ?></span>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Members & Balances -->
            <div class="card">
                <div class="card-header">
                    <h3>Members & Balances</h3>
                </div>
                <div class="card-body p-0">
                    <?php if ($memberCount > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th class="text-right">Paid</th>
                                        <th class="text-right">Share</th>
                                        <th class="text-right">Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($balances as $data): ?>
                                        <tr>
                                            <td class="fw-500"><?= e($data['name']) ?></td>
                                            <td class="text-right"><?= formatMoney($data['paid']) ?></td>
                                            <td class="text-right"><?= formatMoney($data['share']) ?></td>
                                            <td class="text-right fw-600 <?= $data['balance'] >= 0 ? 'text-success' : 'text-danger' ?>">
                                                <?= $data['balance'] >= 0 ? '+' : '' ?><?= formatMoney($data['balance']) ?>
                                                <br>
                                                <small class="text-muted">
                                                    <?= $data['balance'] > 0.01 ? 'is owed' : ($data['balance'] < -0.01 ? 'owes' : 'settled') ?>
                                                </small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><p>No members found.</p></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Settlement Suggestions -->
            <div class="card">
                <div class="card-header">
                    <h3>Settlement Suggestions</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($settlements)): ?>
                        <ul class="settlement-list">
                            <?php foreach ($settlements as $s): ?>
                                <li>
                                    <strong><?= e($s['from']) ?></strong>
                                    pays
                                    <strong><?= e($s['to']) ?></strong>
                                    <span class="settlement-amount"><?= formatMoney($s['amount']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="text-muted mt-12" style="font-size: 0.85rem;">
                            After these payments, everyone will be settled.
                        </p>
                    <?php else: ?>
                        <div class="empty-state">
                            <p>All settled! No payments needed.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Expenses List -->
        <div class="card mt-24">
            <div class="card-header">
                <h3>Shared Expenses</h3>
                <a href="add-expense.php?group_id=<?= $groupId ?>" class="btn btn-primary btn-sm">+ Add</a>
            </div>
            <div class="card-body p-0">
                <?php if (!empty($expenses)): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Paid By</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-right">Share / Person</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($expenses as $exp): 
                                    $sharePerPerson = $memberCount > 0 ? $exp['amount'] / $memberCount : 0;
                                ?>
                                    <tr>
                                        <td><?= date('d M Y', strtotime($exp['expense_date'])) ?></td>
                                        <td class="fw-500"><?= e($exp['description']) ?></td>
                                        <td><?= e($exp['paid_by_name']) ?></td>
                                        <td class="text-right fw-600"><?= formatMoney($exp['amount']) ?></td>
                                        <td class="text-right text-muted"><?= formatMoney($sharePerPerson) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No shared expenses yet.</p>
                        <a href="add-expense.php?group_id=<?= $groupId ?>" class="btn btn-primary btn-sm">Add First Expense</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>