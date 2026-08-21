<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Groups & Split';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

// Fetch groups created by the current user
$stmt = $pdo->prepare(
    "SELECT g.*, 
            (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = g.group_id) AS member_count,
            (SELECT COALESCE(SUM(amount), 0) FROM group_expenses ge WHERE ge.group_id = g.group_id) AS total_spent
     FROM groups g
     WHERE g.created_by = ?
     ORDER BY g.created_at DESC"
);
$stmt->execute([$userId]);
$groups = $stmt->fetchAll();

$flash = getFlash();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main-content">
    <header class="top-header">
        <div class="header-left">
            <button class="menu-toggle" id="menuToggle">☰</button>
            <h1 class="page-title">Groups & Split</h1>
        </div>
        <div class="header-right">
            <a href="create.php" class="btn btn-primary">+ Create Group</a>
        </div>
    </header>

    <div class="page-content">

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($groups)): ?>
            <div class="groups-grid">
                <?php foreach ($groups as $group): ?>
                    <div class="card group-card">
                        <div class="card-body">
                            <div class="group-card-header">
                                <h3><?= e($group['group_name']) ?></h3>
                                <span class="badge"><?= (int)$group['member_count'] ?> members</span>
                            </div>

                            <div class="group-meta">
                                <div>
                                    <span class="label">Total Shared</span>
                                    <strong><?= formatMoney($group['total_spent']) ?></strong>
                                </div>
                                <div>
                                    <span class="label">Created</span>
                                    <span><?= date('d M Y', strtotime($group['created_at'])) ?></span>
                                </div>
                            </div>

                            <div class="group-actions">
                                <a href="details.php?id=<?= (int)$group['group_id'] ?>" class="btn btn-primary btn-sm">
                                    View Details
                                </a>
                                <form method="POST" action="delete.php" class="inline-form"
                                      onsubmit="return confirm('Delete this group and all its expenses?');">
                                    <input type="hidden" name="group_id" value="<?= (int)$group['group_id'] ?>">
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
                        <div class="empty-icon">👥</div>
                        <h3>No groups yet</h3>
                        <p>Create a group to split expenses with friends, roommates or classmates.</p>
                        <a href="create.php" class="btn btn-primary">+ Create Group</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>