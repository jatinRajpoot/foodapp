<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use Backend\Database;
use PDO;
use Throwable;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	echo json_encode(['error' => 'Method not allowed']);
	exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid JSON payload']);
	exit;
}

$customer = is_array($payload['customer'] ?? null) ? $payload['customer'] : [];
$items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

$requiredFields = ['name', 'email', 'phone', 'address'];
foreach ($requiredFields as $field) {
	if (empty(trim((string) ($customer[$field] ?? '')))) {
		http_response_code(422);
		echo json_encode(['error' => "Missing field: {$field}"]);
		exit;
	}
}

if (empty($items)) {
	http_response_code(422);
	echo json_encode(['error' => 'Cart is empty']);
	exit;
}

$normalizedItems = [];
$total = 0.0;

foreach ($items as $item) {
	$name = trim((string) ($item['name'] ?? ''));
	$price = filter_var($item['price'] ?? null, FILTER_VALIDATE_FLOAT);
	$quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);

	if ($name === '' || $price === false || $price <= 0 || $quantity === false || $quantity <= 0) {
		http_response_code(422);
		echo json_encode(['error' => 'Each item requires name, price (> 0), and quantity (> 0).']);
		exit;
	}

	$lineTotal = (float) $price * (int) $quantity;
	$total += $lineTotal;

	$normalizedItems[] = [
		'id' => isset($item['id']) ? (int) $item['id'] : null,
		'name' => $name,
		'price' => round((float) $price, 2),
		'quantity' => (int) $quantity,
	];
}

if ($total <= 0) {
	http_response_code(422);
	echo json_encode(['error' => 'Order total must be greater than zero.']);
	exit;
}

/** @var PDO|null $pdo */
$pdo = null;

try {
	$pdo = Database::connection();
	$pdo->beginTransaction();

	$orderStmt = $pdo->prepare('INSERT INTO orders (customer_name, customer_email, customer_phone, customer_address, total_amount) VALUES (?, ?, ?, ?, ?)');
	$orderStmt->execute([
		trim((string) $customer['name']),
		trim((string) $customer['email']),
		trim((string) $customer['phone']),
		trim((string) $customer['address']),
		round($total, 2),
	]);

	$orderId = (int) $pdo->lastInsertId();

	$itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, menu_item_id, item_name, price, quantity) VALUES (?, ?, ?, ?, ?)');
	foreach ($normalizedItems as $item) {
		$itemStmt->execute([
			$orderId,
			$item['id'],
			$item['name'],
			$item['price'],
			$item['quantity'],
		]);
	}

	$pdo->commit();

	echo json_encode([
		'success' => true,
		'order' => [
			'id' => $orderId,
			'items' => $normalizedItems,
			'total' => round($total, 2),
			'customer' => [
				'name' => trim((string) $customer['name']),
				'email' => trim((string) $customer['email']),
				'phone' => trim((string) $customer['phone']),
				'address' => trim((string) $customer['address']),
			],
			'created_at' => date('c'),
			'shipping_address' => trim((string) $customer['address']),
		],
	]);
} catch (Throwable $exception) {
	if ($pdo instanceof PDO && $pdo->inTransaction()) {
		$pdo->rollBack();
	}

	http_response_code(500);
	echo json_encode([
		'error' => 'Unable to store order',
		'details' => $exception->getMessage(),
	]);
}

