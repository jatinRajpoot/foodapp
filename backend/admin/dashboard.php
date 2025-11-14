<?php
require_once __DIR__ . '/../bootstrap.php';

use Backend\Database;
use Backend\SessionManager;

SessionManager::requireLogin();
$pdo = Database::connection();

$stats = [
    'totalOrders' => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pendingOrders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'revenue' => (float) $pdo->query('SELECT COALESCE(SUM(total_amount),0) FROM orders')->fetchColumn(),
    'contacts' => (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")->fetchColumn(),
];

$recentOrders = $pdo->query('SELECT id, customer_name, total_amount, status, created_at FROM orders ORDER BY created_at DESC LIMIT 5')->fetchAll();
$featuredMenu = $pdo->query('SELECT name, price, category, is_featured FROM menu_items ORDER BY created_at DESC LIMIT 5')->fetchAll();

$pageTitle = 'Dashboard';
$pageSubtitle = 'Live metrics for TastePoint';
$activeNav = 'dashboard';

include __DIR__ . '/partials/header.php';
?>
<div class="grid stats">
    <div class="card">
        <h3>Total Orders</h3>
        <p class="value"><?= number_format($stats['totalOrders']) ?></p>
    </div>
    <div class="card">
        <h3>Pending Orders</h3>
        <p class="value"><?= number_format($stats['pendingOrders']) ?></p>
    </div>
    <div class="card">
        <h3>Revenue</h3>
        <p class="value">$<?= number_format($stats['revenue'], 2) ?></p>
    </div>
    <div class="card">
        <h3>New Contacts</h3>
        <p class="value"><?= number_format($stats['contacts']) ?></p>
    </div>
</div>

<div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
    <div class="card table-card">
        <h3>Recent Orders</h3>
        <?php if (empty($recentOrders)): ?>
            <p>No orders yet.</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recentOrders as $order): ?>
                    <tr>
                        <td>#<?= (int) $order['id'] ?></td>
                        <td><?= htmlspecialchars($order['customer_name']) ?></td>
                        <td><?= date('d M H:i', strtotime($order['created_at'])) ?></td>
                        <td>$<?= number_format((float) $order['total_amount'], 2) ?></td>
                        <td><span class="badge <?= htmlspecialchars($order['status']) ?>"><?= htmlspecialchars($order['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <div class="card table-card">
        <h3>Latest Menu Items</h3>
        <?php if (empty($featuredMenu)): ?>
            <p>No menu items found.</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Featured</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($featuredMenu as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= htmlspecialchars($item['category']) ?></td>
                        <td>$<?= number_format((float) $item['price'], 2) ?></td>
                        <td><?= $item['is_featured'] ? 'Yes' : 'No' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
