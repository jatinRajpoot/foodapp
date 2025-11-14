<?php
require_once __DIR__ . '/../bootstrap.php';

use Backend\Database;
use Backend\SessionManager;

/**
 * Handle menu image upload and return relative path.
 *
 * @param array $file Uploaded file payload from $_FILES.
 * @return array{ok:bool,path?:string,message?:string}
 */
function handleMenuImageUpload(array $file): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'message' => 'Please upload a menu image.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Image upload failed. Please try again.'];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB limit keeps uploads predictable.
    if ($file['size'] > $maxBytes) {
        return ['ok' => false, 'message' => 'Image is too large (max 2MB).'];
    }

    $finfo = new \finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']) ?: '';
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
    ];

    if (!isset($allowed[$mimeType])) {
        return ['ok' => false, 'message' => 'Only JPG, PNG, or GIF images are allowed.'];
    }

    $rootPath = dirname(__DIR__, 2);
    $uploadDir = $rootPath . '/img';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['ok' => false, 'message' => 'Unable to prepare image storage folder.'];
    }

    try {
        $filename = 'menu_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mimeType];
    } catch (\Exception $e) {
        return ['ok' => false, 'message' => 'Unable to generate file name.'];
    }

    $destination = $uploadDir . '/' . $filename;
    if (!is_uploaded_file($file['tmp_name']) || !move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'message' => 'Failed to save uploaded image.'];
    }

    return ['ok' => true, 'path' => 'img/' . $filename];
}

SessionManager::requireLogin();
$pdo = Database::connection();

$feedback = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $category = trim($_POST['category'] ?? '');
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

        if ($name && $description && $price > 0 && $category) {
            $uploadResult = isset($_FILES['image_file']) ? handleMenuImageUpload($_FILES['image_file']) : ['ok' => false, 'message' => 'Please upload a menu image.'];

            if ($uploadResult['ok']) {
                $stmt = $pdo->prepare('INSERT INTO menu_items (name, description, price, category, image_url, is_featured) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$name, $description, $price, $category, $uploadResult['path'], $isFeatured]);
                $feedback = 'Menu item created.';
            } else {
                $feedback = $uploadResult['message'] ?? 'Unable to upload image. Please try again.';
            }
        } else {
            $feedback = 'Please provide all fields with valid values.';
        }
    }

    if ($action === 'delete' && isset($_POST['item_id'])) {
        $itemId = (int) $_POST['item_id'];
        $imageStmt = $pdo->prepare('SELECT image_url FROM menu_items WHERE id = ?');
        $imageStmt->execute([$itemId]);
        $imagePath = $imageStmt->fetchColumn();

        $stmt = $pdo->prepare('DELETE FROM menu_items WHERE id = ?');
        $stmt->execute([$itemId]);

        if ($imagePath && strpos($imagePath, 'img/') === 0) {
            $absolutePath = dirname(__DIR__, 2) . '/' . $imagePath;
            if (is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        }
        $feedback = 'Menu item removed.';
    }

    if ($action === 'feature' && isset($_POST['item_id'])) {
        $stmt = $pdo->prepare('UPDATE menu_items SET is_featured = ? WHERE id = ?');
        $stmt->execute([$_POST['value'] === '1' ? 1 : 0, (int) $_POST['item_id']]);
        $feedback = 'Menu item updated.';
    }
}

$menuItems = $pdo->query('SELECT * FROM menu_items ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Menu Manager';
$pageSubtitle = 'Curate what customers see in the app';
$activeNav = 'menu';

include __DIR__ . '/partials/header.php';
?>
<div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
    <div class="card">
        <h3>Add Menu Item</h3>
        <?php if ($feedback): ?>
            <div class="alert success"><?= htmlspecialchars($feedback) ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" required>

            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3" required></textarea>

            <label for="price">Price</label>
            <input type="number" step="0.01" id="price" name="price" required>

            <label for="category">Category</label>
            <select id="category" name="category" required>
                <option value="pizza">Pizza</option>
                <option value="burger">Burger</option>
                <option value="sandwich">Sandwich</option>
                <option value="dessert">Dessert</option>
                <option value="drinks">Drinks</option>
            </select>

            <label for="image_file">Menu Image</label>
            <input type="file" id="image_file" name="image_file" accept="image/png,image/jpeg,image/gif" required>

            <label style="display: flex; gap: 6px; align-items: center;">
                <input type="checkbox" name="is_featured"> Featured item
            </label>

            <button type="submit" class="primary">Save Item</button>
        </form>
    </div>
    <div class="card table-card" style="overflow:auto;">
        <h3>Current Menu</h3>
        <table>
            <thead>
            <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Featured</th>
                <th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($menuItems)): ?>
                <tr><td colspan="5">No menu items yet.</td></tr>
            <?php else: ?>
                <?php foreach ($menuItems as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= htmlspecialchars($item['category']) ?></td>
                        <td>$<?= number_format((float) $item['price'], 2) ?></td>
                        <td><?= $item['is_featured'] ? 'Yes' : 'No' ?></td>
                        <td>
                            <form method="post" class="inline-form" style="margin-bottom:6px;">
                                <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="action" value="feature">
                                <input type="hidden" name="value" value="<?= $item['is_featured'] ? '0' : '1' ?>">
                                <button type="submit" class="secondary"><?= $item['is_featured'] ? 'Unfeature' : 'Feature' ?></button>
                            </form>
                            <form method="post" class="inline-form" onsubmit="return confirm('Delete this item?');">
                                <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/partials/footer.php'; ?>
