<?php
use Backend\SessionManager;

$adminUser = SessionManager::user();
$active = $activeNav ?? '';
$pageTitle = $pageTitle ?? 'TastePoint Admin';
$pageSubtitle = $pageSubtitle ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar" id="adminSidebar">
        <div class="brand">
            <span class="brand-mark">TP</span>
            <div>
                <p class="brand-title">TastePoint</p>
                <p class="brand-subtitle">Admin Panel</p>
            </div>
        </div>
        <nav>
            <a class="nav-link <?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
            <a class="nav-link <?= $active === 'orders' ? 'active' : '' ?>" href="orders.php">Orders</a>
            <a class="nav-link <?= $active === 'menu' ? 'active' : '' ?>" href="menu.php">Menu</a>
            <a class="nav-link <?= $active === 'contacts' ? 'active' : '' ?>" href="contacts.php">Contacts</a>
        </nav>
        <a class="nav-link logout" href="logout.php">Logout</a>
    </aside>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <main class="admin-main">
        <header class="admin-header">
            <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div>
                <p class="page-title"><?= htmlspecialchars($pageTitle) ?></p>
                <?php if ($pageSubtitle): ?>
                    <p class="page-subtitle"><?= htmlspecialchars($pageSubtitle) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($adminUser): ?>
                <div class="admin-user">
                    <span class="avatar"><?= strtoupper(substr($adminUser['username'], 0, 1)) ?></span>
                    <div>
                        <p class="admin-name"><?= htmlspecialchars($adminUser['username']) ?></p>
                        <p class="admin-role">Manager</p>
                    </div>
                </div>
            <?php endif; ?>
        </header>
        <section class="admin-content">
