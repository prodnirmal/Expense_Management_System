<?php
/**
 * Reusable Helper Functions
 * Student Expense Management System
 */

/**
 * Redirect to a given URL and exit
 */
function redirect(string $url): void {
    header("Location: " . $url);
    exit;
}

/**
 * Sanitize output to prevent XSS
 */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * Get current logged-in user ID
 */
function currentUserId(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Flash message helpers
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format amount in NPR
 */
function formatMoney($amount): string {
    return 'Rs. ' . number_format((float)$amount, 2);
}

/* =========================================================
   FINANCIAL HELPER FUNCTIONS
   ========================================================= */

/**
 * Get total income of a user
 */
function getTotalIncome(PDO $pdo, int $userId): float {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM income WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (float)$stmt->fetchColumn();
}

/**
 * Get total expenses of a user
 */
function getTotalExpenses(PDO $pdo, int $userId): float {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (float)$stmt->fetchColumn();
}

/**
 * Get current balance (Income - Expenses)
 */
function getBalance(PDO $pdo, int $userId): float {
    return getTotalIncome($pdo, $userId) - getTotalExpenses($pdo, $userId);
}

/**
 * Get total savings (sum of current_amount of all goals)
 */
function getTotalSavings(PDO $pdo, int $userId): float {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(current_amount), 0) AS total FROM savings_goals WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (float)$stmt->fetchColumn();
}

/**
 * Get monthly income for a specific month (YYYY-MM)
 */
function getMonthlyIncome(PDO $pdo, int $userId, string $month): float {
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM income 
         WHERE user_id = ? AND DATE_FORMAT(income_date, '%Y-%m') = ?"
    );
    $stmt->execute([$userId, $month]);
    return (float)$stmt->fetchColumn();
}

/**
 * Get monthly expenses for a specific month (YYYY-MM)
 */
function getMonthlyExpenses(PDO $pdo, int $userId, string $month): float {
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM expenses 
         WHERE user_id = ? AND DATE_FORMAT(expense_date, '%Y-%m') = ?"
    );
    $stmt->execute([$userId, $month]);
    return (float)$stmt->fetchColumn();
}

/**
 * Get expenses grouped by category
 */
function getCategoryExpenses(PDO $pdo, int $userId, ?string $month = null): array {
    $sql = "SELECT category, SUM(amount) AS total 
            FROM expenses 
            WHERE user_id = ?";
    $params = [$userId];

    if ($month) {
        $sql .= " AND DATE_FORMAT(expense_date, '%Y-%m') = ?";
        $params[] = $month;
    }

    $sql .= " GROUP BY category ORDER BY total DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Get recent transactions (both income & expenses)
 */
function getRecentTransactions(PDO $pdo, int $userId, int $limit = 8): array {

    $limit = max(1, min($limit, 50));

    $sql = "
        SELECT *
        FROM (
            SELECT
                'expense' AS type,
                expense_id AS id,
                amount,
                category AS label,
                description,
                expense_date AS txn_date,
                created_at
            FROM expenses
            WHERE user_id = ?

            UNION ALL

            SELECT
                'income' AS type,
                income_id AS id,
                amount,
                source AS label,
                description,
                income_date AS txn_date,
                created_at
            FROM income
            WHERE user_id = ?
        ) AS transactions
        ORDER BY txn_date DESC, created_at DESC
        LIMIT {$limit}
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $userId,
        $userId
    ]);

    return $stmt->fetchAll();
}

/**
 * Get current month budget + progress
 */
function getBudgetProgress(PDO $pdo, int $userId): ?array {
    $currentMonth = date('Y-m');

    $stmt = $pdo->prepare(
        "SELECT amount FROM budgets WHERE user_id = ? AND budget_month = ?"
    );
    $stmt->execute([$userId, $currentMonth]);
    $budget = $stmt->fetchColumn();

    if ($budget === false) {
        return null; // no budget set
    }

    $spent = getMonthlyExpenses($pdo, $userId, $currentMonth);
    $remaining = $budget - $spent;
    $percentage = $budget > 0 ? min(100, ($spent / $budget) * 100) : 0;

    return [
        'budget'     => (float)$budget,
        'spent'      => $spent,
        'remaining'  => $remaining,
        'percentage' => round($percentage, 1),
        'is_over'    => $spent > $budget
    ];
}

/**
 * Get all savings goals for a user
 */
function getSavingsGoals(PDO $pdo, int $userId): array {

    $stmt = $pdo->prepare(
        "SELECT
            goal_id,
            goal_name,
            target_amount,
            current_amount,
            ROUND(
                CASE
                    WHEN target_amount > 0
                    THEN (current_amount / target_amount) * 100
                    ELSE 0
                END,
                1
            ) AS progress
         FROM savings_goals
         WHERE user_id = ?
         ORDER BY created_at DESC"
    );

    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

/**
 * Get last 6 months expense totals (for trend)
 */
function getSpendingTrend(PDO $pdo, int $userId): array {
    $months = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $label = date('M Y', strtotime("-$i months"));
        $total = getMonthlyExpenses($pdo, $userId, $month);
        $months[] = [
            'month' => $month,
            'label' => $label,
            'total' => $total
        ];
    }
    return $months;
}