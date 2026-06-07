<?php
$host = 'localhost';
$dbname = 'ishop';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function isAdmin($pdo) {
    if (!isLoggedIn()) return false;
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return (bool)$stmt->fetchColumn();
}

// Получить баланс пользователя
function getUserBalance($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $balance = $stmt->fetchColumn();
    return $balance !== false ? (float)$balance : 0;
}

// Пополнить баланс
function addBalance($pdo, $user_id, $amount, $description = 'Пополнение баланса') {
    try {
        $pdo->beginTransaction();
        
        // Обновляем баланс
        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $stmt->execute([$amount, $user_id]);
        
        // Записываем транзакцию
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'deposit', ?)");
        $stmt->execute([$user_id, $amount, $description]);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

// Списать с баланса
function deductBalance($pdo, $user_id, $amount, $description = 'Списание за покупку', $order_id = null) {
    try {
        $pdo->beginTransaction();
        
        // Проверяем достаточно ли средств
        $currentBalance = getUserBalance($pdo, $user_id);
        if ($currentBalance < $amount) {
            return false;
        }
        
        // Обновляем баланс
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$amount, $user_id]);
        
        // Записываем транзакцию
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, order_id) VALUES (?, ?, 'purchase', ?, ?)");
        $stmt->execute([$user_id, $amount, $description, $order_id]);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}
?>