<?php
require_once __DIR__ . '/../includes/auth.php';

$userId = currentUserId();
$pdo    = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid request.');
    redirect('index.php');
}

$incomeId = isset($_POST['income_id']) ? (int)$_POST['income_id'] : 0;

if ($incomeId <= 0) {
    setFlash('error', 'Invalid income record.');
    redirect('index.php');
}

// Verify ownership
$stmt = $pdo->prepare("SELECT income_id FROM income WHERE income_id = ? AND user_id = ?");
$stmt->execute([$incomeId, $userId]);

if (!$stmt->fetch()) {
    setFlash('error', 'Income record not found or access denied.');
    redirect('index.php');
}

// Delete
$stmt = $pdo->prepare("DELETE FROM income WHERE income_id = ? AND user_id = ?");
if ($stmt->execute([$incomeId, $userId])) {
    setFlash('success', 'Income deleted successfully.');
} else {
    setFlash('error', 'Failed to delete income.');
}

redirect('index.php');