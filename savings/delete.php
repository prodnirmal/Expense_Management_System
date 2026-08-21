<?php
require_once __DIR__ . '/../includes/auth.php';

$userId = currentUserId();
$pdo    = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid request.');
    redirect('index.php');
}

$goalId = isset($_POST['goal_id']) ? (int)$_POST['goal_id'] : 0;

if ($goalId <= 0) {
    setFlash('error', 'Invalid goal.');
    redirect('index.php');
}

// Verify ownership
$stmt = $pdo->prepare("SELECT goal_id FROM savings_goals WHERE goal_id = ? AND user_id = ?");
$stmt->execute([$goalId, $userId]);

if (!$stmt->fetch()) {
    setFlash('error', 'Savings goal not found or access denied.');
    redirect('index.php');
}

// Delete
$stmt = $pdo->prepare("DELETE FROM savings_goals WHERE goal_id = ? AND user_id = ?");
if ($stmt->execute([$goalId, $userId])) {
    setFlash('success', 'Savings goal deleted successfully.');
} else {
    setFlash('error', 'Failed to delete goal.');
}

redirect('index.php');