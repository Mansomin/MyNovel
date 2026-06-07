<?php
require_once 'db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Получаем информацию о пользователе
$stmt = $pdo->prepare("SELECT username, avatar FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'error' => 'Пользователь не найден']);
    exit;
}

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'Ошибка загрузки файла']);
    exit;
}

$file = $_FILES['avatar'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'error' => 'Неверный тип файла. Поддерживаются: JPG, PNG, GIF, WEBP']);
    exit;
}

if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'Файл слишком большой. Максимум 5MB']);
    exit;
}

// Создаем папку пользователя
$userDir = 'users/' . $user['username'] . '/';
$avatarDir = $userDir . 'avatar/';
if (!is_dir($avatarDir)) {
    mkdir($avatarDir, 0755, true);
}

// Удаляем старый аватар
if ($user['avatar'] && file_exists($user['avatar'])) {
    unlink($user['avatar']);
}

$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'avatar.' . $ext;
$uploadPath = $avatarDir . $filename;

if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $stmt->execute([$uploadPath, $user_id]);
    echo json_encode(['success' => true, 'url' => $uploadPath]);
} else {
    echo json_encode(['success' => false, 'error' => 'Не удалось сохранить файл']);
}
?><?php
require_once 'db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Получаем информацию о пользователе
$stmt = $pdo->prepare("SELECT username, avatar FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'error' => 'Пользователь не найден']);
    exit;
}

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'Ошибка загрузки файла']);
    exit;
}

$file = $_FILES['avatar'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'error' => 'Неверный тип файла. Поддерживаются: JPG, PNG, GIF, WEBP']);
    exit;
}

if ($file['size'] > 5 * 1024 * 1024) {
    echo json_encode(['success' => false, 'error' => 'Файл слишком большой. Максимум 5MB']);
    exit;
}

// Создаем папку пользователя
$userDir = 'users/' . $user['username'] . '/';
$avatarDir = $userDir . 'avatar/';
if (!is_dir($avatarDir)) {
    mkdir($avatarDir, 0755, true);
}

// Удаляем старый аватар
if ($user['avatar'] && file_exists($user['avatar'])) {
    unlink($user['avatar']);
}

$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'avatar.' . $ext;
$uploadPath = $avatarDir . $filename;

if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $stmt->execute([$uploadPath, $user_id]);
    echo json_encode(['success' => true, 'url' => $uploadPath]);
} else {
    echo json_encode(['success' => false, 'error' => 'Не удалось сохранить файл']);
}
?>