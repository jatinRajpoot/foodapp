<?php
require_once __DIR__ . '/../bootstrap.php';

use Backend\Database;

header('Content-Type: application/json');

try {
    $pdo = Database::connection();

    $conditions = [];
    $params = [];

    if (!empty($_GET['category']) && $_GET['category'] !== 'all') {
        $conditions[] = 'category = ?';
        $params[] = $_GET['category'];
    }

    if (!empty($_GET['featured'])) {
        $conditions[] = 'is_featured = 1';
    }

    $sql = 'SELECT id, name, description, price, category, image_url AS image, is_featured FROM menu_items';
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $menu = $stmt->fetchAll();

    echo json_encode($menu);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load menu', 'details' => $exception->getMessage()]);
}
