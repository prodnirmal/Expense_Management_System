<?php
require_once __DIR__ . '/../includes/auth.php';

$userId = currentUserId();
$pdo    = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid request.');
    redirect('index.php');
}

$groupId = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;

if ($groupId <= 0) {
    setFlash('error', 'Invalid group.');
    redirect('index.php');
}

// Verify ownership
$stmt = $pdo->prepare("SELECT group_id FROM groups WHERE group_id = ? AND created_by = ?");
$stmt->execute([$groupId, $userId]);

if (!$stmt->fetch()) {
    setFlash('error', 'Group not found or access denied.');
    redirect('index.php');
}

// Delete (cascade will remove members and expenses)
$stmt = $pdo->prepare("DELETE FROM groups WHERE group_id = ? AND created_by = ?");
if ($stmt->execute([$groupId, $userId])) {
    setFlash('success', 'Group deleted successfully.');
} else {
    setFlash('error', 'Failed to delete group.');
}

redirect('index.php');