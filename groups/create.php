<?php
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Create Group';
$basePath  = '../';
$userId    = currentUserId();
$pdo       = getDBConnection();

$errors = [];
$group_name = '';
$members = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $group_name = trim($_POST['group_name'] ?? '');
    $membersRaw = $_POST['members'] ?? [];

    // Clean member names
    $members = [];
    foreach ($membersRaw as $m) {
        $name = trim($m);
        if ($name !== '') {
            $members[] = $name;
        }
    }

if ($group_name === '') {
    $errors[] = 'Group name is required.';
} elseif (strlen($group_name) > 150) {
    $errors[] = 'Group name is too long.';
}
//Remove duplicates
$members = array_values(array_unique($members));

//Validate after removing duplicates
if (count($members) < 2) {
    $errors[] = 'Please add at least 2 unique members.';
}

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Create group
            $stmt = $pdo->prepare(
                "INSERT INTO groups (group_name, created_by) VALUES (?, ?)"
            );
            $stmt->execute([$group_name, $userId]);
            $groupId = $pdo->lastInsertId();

            // Add members
            $stmt = $pdo->prepare(
                "INSERT INTO group_members (group_id, member_name) VALUES (?, ?)"
            );
            foreach ($members as $memberName) {
                $stmt->execute([$groupId, $memberName]);
            }

            $pdo->commit();
            setFlash('success', 'Group created successfully.');
            redirect('details.php?id=' . $groupId);
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to create group. Please try again.';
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
            <h1 class="page-title">Create Group</h1>
        </div>
        <div class="header-right">
            <a href="index.php" class="btn btn-outline">← Back to Groups</a>
        </div>
    </header>

    <div class="page-content">
        <div class="form-container">
            <div class="card">
                <div class="card-header">
                    <h3>New Group</h3>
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

                    <form method="POST" action="" class="app-form" id="createGroupForm" novalidate>
                        <div class="form-group">
                            <label for="group_name">Group Name *</label>
                            <input type="text" id="group_name" name="group_name"
                                   value="<?= e($group_name) ?>" placeholder="e.g. Hostel Room 4B" required>
                        </div>

                        <div class="form-group">
                            <label>Members * <small>(minimum 2)</small></label>
                            <div id="membersList">
                                <div class="member-input-row">
                                    <input type="text" name="members[]" placeholder="Member name" required>
                                </div>
                                <div class="member-input-row">
                                    <input type="text" name="members[]" placeholder="Member name" required>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline btn-sm mt-8" id="addMemberBtn">
                                + Add Member
                            </button>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Create Group</button>
                            <a href="index.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</main>

<?php
$extraJs = ['groups.js'];
require_once __DIR__ . '/../includes/footer.php';
?>