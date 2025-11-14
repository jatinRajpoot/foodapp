<?php
require_once __DIR__ . '/../bootstrap.php';

use Backend\Database;
use Backend\SessionManager;

SessionManager::requireLogin();
$pdo = Database::connection();

$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $orderId = (int) $_POST['order_id'];
    $status = $_POST['status'];
    $validStatuses = ['pending', 'preparing', 'completed', 'cancelled'];

    if (in_array($status, $validStatuses, true)) {
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);
        $message = "Order #{$orderId} updated.";
    }
}

$orders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC')->fetchAll();
$orderItems = $pdo->query('SELECT order_id, item_name, quantity FROM order_items')->fetchAll();

$itemsMap = [];
foreach ($orderItems as $item) {
    $itemsMap[$item['order_id']][] = $item;
}

$pageTitle = 'Orders';
$pageSubtitle = 'Track, update, and fulfill customer orders';
$activeNav = 'orders';

include __DIR__ . '/partials/header.php';
?>
<div class="card table-card">
    <?php if ($message): ?>
        <div class="alert success" style="margin-bottom: 16px;"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Customer</th>
            <th>Items</th>
            <th>Total</th>
            <th>Status</th>
            <th>Updated</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($orders)): ?>
            <tr><td colspan="6">No orders yet.</td></tr>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td>#<?= (int) $order['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($order['customer_name']) ?></strong><br>
                        <small><?= htmlspecialchars($order['customer_email']) ?><br><?= htmlspecialchars($order['customer_phone']) ?></small>
                    </td>
                    <td>
                        <?php foreach ($itemsMap[$order['id']] ?? [] as $item): ?>
                            <div><?= htmlspecialchars($item['item_name']) ?> × <?= (int) $item['quantity'] ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td>$<?= number_format((float) $order['total_amount'], 2) ?></td>
                    <td class="actions">
                        <form method="post" class="status-form">
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <select name="status">
                                <?php foreach (['pending','preparing','completed','cancelled'] as $status): ?>
                                    <option value="<?= $status ?>" <?= $status === $order['status'] ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="secondary">Update</button>
                        </form>
                    </td>
                    <td><?= date('d M H:i', strtotime($order['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
