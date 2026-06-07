<?php
require_once 'db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$product_id = $_POST['product_id'] ?? 0;
if (!$product_id) {
    echo json_encode(['success' => false, 'error' => 'ID товара не указан']);
    exit;
}

// Проверяем права на товар
$stmt = $pdo->prepare("SELECT id, user_id FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product || $product['user_id'] != $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'error' => 'Нет прав на этот товар']);
    exit;
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'Ошибка загрузки файла']);
    exit;
}

$file = $_FILES['image'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'error' => 'Неверный тип файла. Поддерживаются: JPG, PNG, GIF, WEBP']);
    exit;
}

// Создаем папку для товара
$uploadDir = 'uploads/product_' . $product_id . '/images/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'bg_' . time() . '.' . $ext;
$uploadPath = $uploadDir . $filename;

if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    echo json_encode(['success' => true, 'url' => $uploadPath]);
} else {
    echo json_encode(['success' => false, 'error' => 'Не удалось сохранить файл']);
}
?>