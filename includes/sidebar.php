<?php
$scriptDir = basename(dirname($_SERVER['PHP_SELF']));
$allowed = ['dashboard','expenses','income','budget','savings','groups','analytics','settings'];
$currentPage = in_array($scriptDir, $allowed, true) ? $scriptDir : 'dashboard';
$bp = $basePath ?? '../';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar__logo" title="ExpenseManager">₹</div>

    <nav class="sidebar__nav" aria-label="Main">
        <a href="<?= $bp ?>dashboard/index.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>" data-tooltip="Dashboard">
            <span class="icon" data-lucide="layout-dashboard"></span>
        </a>
        <a href="<?= $bp ?>income/index.php" class="nav-item <?= $currentPage === 'income' ? 'active' : '' ?>" data-tooltip="Income">
            <span class="icon" data-lucide="trending-up"></span>
        </a>
        <a href="<?= $bp ?>expenses/index.php" class="nav-item <?= $currentPage === 'expenses' ? 'active' : '' ?>" data-tooltip="Expenses">
            <span class="icon" data-lucide="trending-down"></span>
        </a>
        <a href="<?= $bp ?>groups/index.php" class="nav-item <?= $currentPage === 'groups' ? 'active' : '' ?>" data-tooltip="Groups & Split">
            <span class="icon" data-lucide="users"></span>
        </a>
        <a href="<?= $bp ?>budget/index.php" class="nav-item <?= $currentPage === 'budget' ? 'active' : '' ?>" data-tooltip="Budget">
            <span class="icon" data-lucide="wallet"></span>
        </a>
        <a href="<?= $bp ?>savings/index.php" class="nav-item <?= $currentPage === 'savings' ? 'active' : '' ?>" data-tooltip="Savings">
            <span class="icon" data-lucide="piggy-bank"></span>
        </a>
        <a href="<?= $bp ?>analytics/index.php" class="nav-item <?= $currentPage === 'analytics' ? 'active' : '' ?>" data-tooltip="Analytics">
            <span class="icon" data-lucide="bar-chart-2"></span>
        </a>
        <a href="<?= $bp ?>settings/index.php" class="nav-item <?= $currentPage === 'settings' ? 'active' : '' ?>" data-tooltip="Settings">
            <span class="icon" data-lucide="settings"></span>
        </a>
    </nav>

    <div class="sidebar__footer">
        <a href="<?= $bp ?>logout.php" class="nav-item" data-tooltip="Logout">
            <span class="icon" data-lucide="log-out"></span>
        </a>
    </div>

    <button type="button" class="sidebar-close" id="sidebarClose" aria-label="Close menu">
        <span class="icon" data-lucide="x"></span>
    </button>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>