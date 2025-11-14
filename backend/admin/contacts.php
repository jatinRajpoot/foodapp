<?php
require_once __DIR__ . '/../bootstrap.php';

use Backend\Database;
use Backend\SessionManager;

SessionManager::requireLogin();
$pdo = Database::connection();

$notice = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_id'], $_POST['status'])) {
    $messageId = (int) $_POST['message_id'];
    $status = $_POST['status'];

    if (in_array($status, ['new', 'reviewed', 'closed'], true)) {
        $stmt = $pdo->prepare('UPDATE contact_messages SET status = ? WHERE id = ?');
        $stmt->execute([$status, $messageId]);
        $notice = 'Message updated.';
    }
}

$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Contact Inbox';
$pageSubtitle = 'Review customer feedback and questions';
$activeNav = 'contacts';

include __DIR__ . '/partials/header.php';
?>
<div class="card table-card">
    <?php if ($notice): ?>
        <div class="alert success" style="margin-bottom: 16px;">
            <?= htmlspecialchars($notice) ?>
        </div>
    <?php endif; ?>
    <table>
        <thead>
        <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Message</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($messages)): ?>
            <tr><td colspan="5">No messages yet.</td></tr>
        <?php else: ?>
            <?php foreach ($messages as $message): ?>
                <tr>
                    <td><?= htmlspecialchars($message['name']) ?></td>
                    <td><?= htmlspecialchars($message['email']) ?></td>
                    <td><?= nl2br(htmlspecialchars($message['message'])) ?></td>
                    <td><span class="badge <?= htmlspecialchars($message['status']) ?>"><?= htmlspecialchars($message['status']) ?></span></td>
                    <td>
                        <form method="post" class="inline-form">
                            <input type="hidden" name="message_id" value="<?= (int) $message['id'] ?>">
                            <select name="status">
                                <?php foreach (['new','reviewed','closed'] as $status): ?>
                                    <option value="<?= $status ?>" <?= $status === $message['status'] ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="secondary">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
