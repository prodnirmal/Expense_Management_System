<?php
require_once __DIR__ . '/../includes/auth.php';

$userId = currentUserId();
$pdo    = getDBConnection();

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlash('error', 'Invalid request.');
    redirect('index.php');
}

$expenseId = isset($_POST['expense_id']) ? (int)$_POST['expense_id'] : 0;

if ($expenseId <= 0) {
    setFlash('error', 'Invalid expense.');
    redirect('index.php');
}

// Verify ownership before deleting
$stmt = $pdo->prepare("SELECT expense_id FROM expenses WHERE expense_id = ? AND user_id = ?");
$stmt->execute([$expenseId, $userId]);

if (!$stmt->fetch()) {
    setFlash('error', 'Expense not found or access denied.');
    redirect('index.php');
}

// Delete
$stmt = $pdo->prepare("DELETE FROM expenses WHERE expense_id = ? AND user_id = ?");
if ($stmt->execute([$expenseId, $userId])) {
    setFlash('success', 'Expense deleted successfully.');
} else {
    setFlash('error', 'Failed to delete expense.');
}

redirect('index.php');