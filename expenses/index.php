<?php

require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Expenses';
$basePath  = '../';

$userId = currentUserId();
$pdo    = getDBConnection();

// ---------------------------------------------------------
// Filters
// ---------------------------------------------------------

$search   = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$fromDate = trim($_GET['from_date'] ?? '');
$toDate   = trim($_GET['to_date'] ?? '');

// ---------------------------------------------------------
// Categories
// ---------------------------------------------------------

$categories = [
    'Food',
    'Transportation',
    'Education',
    'Entertainment',
    'Shopping',
    'Bills',
    'Health',
    'Other'
];

// ---------------------------------------------------------
// Build Expense Query
// ---------------------------------------------------------

$sql = "
    SELECT
        expense_id,
        amount,
        category,
        description,
        payment_method,
        expense_date,
        created_at
    FROM expenses
    WHERE user_id = ?
";

$params = [$userId];

// Search
if ($search !== '') {

    $sql .= "
        AND (
            description LIKE ?
            OR category LIKE ?
            OR payment_method LIKE ?
        )
    ";

    $term = '%' . $search . '%';

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

// Category
if ($category !== '') {

    $sql .= " AND category = ?";

    $params[] = $category;
}

// From date
if ($fromDate !== '') {

    $sql .= " AND expense_date >= ?";

    $params[] = $fromDate;
}

// To date
if ($toDate !== '') {

    $sql .= " AND expense_date <= ?";

    $params[] = $toDate;
}

// Order
$sql .= "
    ORDER BY expense_date DESC, created_at DESC
";

// Execute
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$expenses = $stmt->fetchAll();

// ---------------------------------------------------------
// Filtered Total
// ---------------------------------------------------------

$totalFiltered = 0;

foreach ($expenses as $expense) {
    $totalFiltered += (float) $expense['amount'];
}

// ---------------------------------------------------------
// Flash Message
// ---------------------------------------------------------

$flash = getFlash();

// ---------------------------------------------------------
// Header + Sidebar
// ---------------------------------------------------------

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<main class="main-content">

    <!-- =====================================================
         TOP HEADER
         ===================================================== -->

    <header class="top-header">

        <div class="header-left">

            <button
                class="menu-toggle"
                id="menuToggle"
                type="button"
            >
                ☰
            </button>

            <h1 class="page-title">
                Expenses
            </h1>

        </div>

        <div class="header-right">

            <a
                href="add.php"
                class="btn btn-primary"
            >
                + Add Expense
            </a>

        </div>

    </header>


    <!-- =====================================================
         PAGE CONTENT
         ===================================================== -->

    <div class="page-content">


        <!-- =================================================
             FLASH MESSAGE
             ================================================= -->

        <?php if ($flash): ?>

            <div class="alert alert-<?= e($flash['type']) ?>">

                <?= e($flash['message']) ?>

            </div>

        <?php endif; ?>


        <!-- =================================================
             FILTERS
             ================================================= -->

        <div class="card filters-card">

            <div class="card-body">

                <form
                    method="GET"
                    action=""
                    class="filters-form"
                >

                    <!-- Search -->

                    <div class="filter-group">

                        <input
                            type="text"
                            name="search"
                            placeholder="Search description, category..."
                            value="<?= e($search) ?>"
                        >

                    </div>


                    <!-- Category -->

                    <div class="filter-group">

                        <select name="category">

                            <option value="">
                                All Categories
                            </option>

                            <?php foreach ($categories as $cat): ?>

                                <option
                                    value="<?= e($cat) ?>"
                                    <?= $category === $cat ? 'selected' : '' ?>
                                >
                                    <?= e($cat) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- From Date -->

                    <div class="filter-group">

                        <input
                            type="date"
                            name="from_date"
                            value="<?= e($fromDate) ?>"
                            title="From date"
                        >

                    </div>


                    <!-- To Date -->

                    <div class="filter-group">

                        <input
                            type="date"
                            name="to_date"
                            value="<?= e($toDate) ?>"
                            title="To date"
                        >

                    </div>


                    <!-- Filter Buttons -->

                    <div class="filter-actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Filter
                        </button>

                        <a
                            href="index.php"
                            class="btn btn-outline"
                        >
                            Reset
                        </a>

                    </div>

                </form>

            </div>

        </div>


        <!-- =================================================
             SUMMARY
             ================================================= -->

        <div class="list-summary">

            <span>

                <?= count($expenses) ?>

                expense(s) found

            </span>

            <span>

                Total:

                <strong>
                    <?= formatMoney($totalFiltered) ?>
                </strong>

            </span>

        </div>


        <!-- =================================================
             EXPENSE TABLE
             ================================================= -->

        <div class="card">

            <div class="card-body p-0">

                <?php if (!empty($expenses)): ?>

                    <div class="table-responsive">

                        <table class="data-table">

                            <thead>

                                <tr>

                                    <th>
                                        Date
                                    </th>

                                    <th>
                                        Description
                                    </th>

                                    <th>
                                        Category
                                    </th>

                                    <th>
                                        Payment
                                    </th>

                                    <th class="text-right">
                                        Amount
                                    </th>

                                    <th class="text-center">
                                        Actions
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php foreach ($expenses as $exp): ?>

                                    <tr>

                                        <!-- Date -->

                                        <td>

                                            <?= date(
                                                'd M Y',
                                                strtotime($exp['expense_date'])
                                            ) ?>

                                        </td>


                                        <!-- Description -->

                                        <td>

                                            <span class="fw-500">

                                                <?= e(
                                                    $exp['description']
                                                ) ?>

                                            </span>

                                        </td>


                                        <!-- Category -->

                                        <td>

                                            <span class="badge-category">

                                                <?= e(
                                                    $exp['category']
                                                ) ?>

                                            </span>

                                        </td>


                                        <!-- Payment -->

                                        <td>

                                            <?= e(
                                                $exp['payment_method']
                                            ) ?>

                                        </td>


                                        <!-- Amount -->

                                        <td class="text-right fw-600 text-danger">

                                            - <?= formatMoney(
                                                $exp['amount']
                                            ) ?>

                                        </td>


                                        <!-- Actions -->

                                        <td class="text-center">

                                            <div class="action-buttons">

                                                <!-- Edit -->

                                                <a
                                                    href="edit.php?id=<?= (int) $exp['expense_id'] ?>"
                                                    class="btn-icon edit"
                                                    title="Edit"
                                                >
                                                    ✏️
                                                </a>


                                                <!-- Delete -->

                                                <form
                                                    method="POST"
                                                    action="delete.php"
                                                    class="inline-form"
                                                    onsubmit="return confirm('Are you sure you want to delete this expense?');"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="expense_id"
                                                        value="<?= (int) $exp['expense_id'] ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn-icon delete"
                                                        title="Delete"
                                                    >
                                                        🗑️
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>


                <?php else: ?>

                    <!-- =================================================
                         EMPTY STATE
                         ================================================= -->

                    <div class="empty-state">

                        <div class="empty-icon">
                            💸
                        </div>

                        <h3>
                            No expenses found
                        </h3>

                        <p>
                            Start tracking your spending by adding your first expense.
                        </p>

                        <a
                            href="add.php"
                            class="btn btn-primary"
                        >
                            + Add Expense
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</main>


<?php

$extraJs = ['expenses.js'];

require_once __DIR__ . '/../includes/footer.php';

?>