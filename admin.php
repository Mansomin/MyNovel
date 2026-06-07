<?php
require_once 'db.php';
if (!isLoggedIn()) header('Location: login.php');

$user = getCurrentUser($pdo);
if (!$user['is_seller']) {
    header('Location: index.php');
    exit;
}

// Проверяем, есть ли у пользователя права администратора
$stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$is_admin = $stmt->fetchColumn();

if (!$is_admin) {
    header('Location: index.php');
    exit;
}


// Обработка действий модерации
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = $_POST['product_id'] ?? 0;
    $comment = $_POST['comment'] ?? '';
    
    if ($action === 'approve') {
        $stmt = $pdo->prepare("UPDATE products SET status = 'approved', moderated_at = NOW(), moderated_by = ? WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $product_id]);
        $_SESSION['message'] = "Товар одобрен!";
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE products SET status = 'rejected', moderation_comment = ?, moderated_at = NOW(), moderated_by = ? WHERE id = ?");
        $stmt->execute([$comment, $_SESSION['user_id'], $product_id]);
        $_SESSION['message'] = "Товар отклонен!";
    }
    header("Location: admin.php");
    exit;
}
include("header.php");

// Получаем товары на модерации
$stmt = $pdo->prepare("SELECT p.*, u.username as seller_name 
                       FROM products p 
                       JOIN users u ON p.user_id = u.id 
                       WHERE p.status = 'pending' 
                       ORDER BY p.created_at ASC");
$stmt->execute();
$pending_products = $stmt->fetchAll();

// Получаем одобренные товары
$stmt = $pdo->prepare("SELECT p.*, u.username as seller_name 
                       FROM products p 
                       JOIN users u ON p.user_id = u.id 
                       WHERE p.status = 'approved' 
                       ORDER BY p.created_at DESC");
$stmt->execute();
$approved_products = $stmt->fetchAll();

// Получаем отклоненные товары
$stmt = $pdo->prepare("SELECT p.*, u.username as seller_name 
                       FROM products p 
                       JOIN users u ON p.user_id = u.id 
                       WHERE p.status = 'rejected' 
                       ORDER BY p.moderated_at DESC");
$stmt->execute();
$rejected_products = $stmt->fetchAll();

// Статистика
$stmt = $pdo->prepare("SELECT 
    (SELECT COUNT(*) FROM products WHERE status = 'pending') as pending_count,
    (SELECT COUNT(*) FROM products WHERE status = 'approved') as approved_count,
    (SELECT COUNT(*) FROM products WHERE status = 'rejected') as rejected_count,
    (SELECT COUNT(*) FROM users WHERE is_seller = 1) as sellers_count,
    (SELECT COUNT(*) FROM orders) as orders_count,
    (SELECT SUM(total) FROM orders WHERE status = 'completed') as total_sales
");
$stmt->execute();
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title> Админ панель | Модерация товаров</title>
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div class="admin-container">
    <div class="admin-header">
        <h1>Административная панель</h1>
        <p>Управление товарами и модерация</p>
    </div>
    
    <!-- Статистика -->
    <div class="stats-grid">
        <div class="stat-card"><h3><?= $stats['pending_count'] ?></h3><p>На модерации</p></div>
        <div class="stat-card"><h3><?= $stats['approved_count'] ?></h3><p>Одобрено</p></div>
        <div class="stat-card"><h3><?= $stats['rejected_count'] ?></h3><p>Отклонено</p></div>
        <div class="stat-card"><h3><?= $stats['sellers_count'] ?></h3><p>Продавцов</p></div>
        <div class="stat-card"><h3><?= $stats['orders_count'] ?></h3><p>Заказов</p></div>
        <div class="stat-card"><h3><?= number_format($stats['total_sales'] ?? 0, 2) ?> ₽</h3><p>Продажи</p></div>
    </div>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div style="background: rgba(39, 174, 96, 0.2); border: 1px solid #27ae60; padding: 12px; border-radius: 8px; margin-bottom: 20px;">
            <?= $_SESSION['message'] ?>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>
    
    <!-- Вкладки -->
    <div class="tabs">
        <button class="tab-btn active" data-tab="pending">На модерации (<?= count($pending_products) ?>)</button>
        <button class="tab-btn" data-tab="approved">Одобренные (<?= count($approved_products) ?>)</button>
        <button class="tab-btn" data-tab="rejected">Отклоненные (<?= count($rejected_products) ?>)</button>
    </div>
    
    <!-- Вкладка: На модерации -->
    <div id="tab-pending" class="tab-content active">
        <?php if (empty($pending_products)): ?>
            <div style="text-align: center; padding: 60px; color: #888;">Нет товаров на модерации</div>
        <?php else: ?>
            <?php foreach ($pending_products as $product): ?>
                <div class="product-moderation-card">
                    <h3><?= htmlspecialchars($product['name']) ?></h3>
                    <div class="seller">Продавец: <?= htmlspecialchars($product['seller_name']) ?> | Создан: <?= date('d.m.Y H:i', strtotime($product['created_at'])) ?></div>
                    <?php if ($product['image_url']): ?>
                        <img src="<?= htmlspecialchars($product['image_url']) ?>" class="preview-img">
                    <?php endif; ?>
                    <div class="desc">
                        <strong>Описание:</strong><br>
                        <?php 
                            $desc_data = json_decode($product['description'], true);
                            echo nl2br(htmlspecialchars(substr($desc_data['full_description'] ?? '', 0, 500)));
                        ?>
                    </div>
                    <div class="moderation-buttons">
                        <form method="POST" style="display: inline-block;" onsubmit="return confirm('Одобрить товар?')">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn-approve"> Одобрить</button>
                        </form>
                        <button onclick="showRejectForm(<?= $product['id'] ?>)" class="btn-reject"> Отклонить</button>
                        <a href="product.php?id=<?= $product['id'] ?>" class="btn">Просмотр</a>
                    </div>
                    <form method="POST" id="reject-form-<?= $product['id'] ?>" style="display: none; margin-top: 10px;">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <textarea name="comment" placeholder="Причина отклонения..." style="width: 100%; padding: 8px; background: #1a1a2e; border: 1px solid #3a3a4e; border-radius: 6px; color: #e0e0e0; margin-bottom: 10px;" rows="2"></textarea>
                        <button type="submit" class="btn-reject" onclick="return confirm('Отклонить товар?')">Подтвердить</button>
                        <button type="button" class="btn" onclick="hideRejectForm(<?= $product['id'] ?>)">Отмена</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Вкладка: Одобренные -->
    <div id="tab-approved" class="tab-content">
        <?php if (empty($approved_products)): ?>
            <div style="text-align: center; padding: 60px; color: #888;">Нет одобренных товаров</div>
        <?php else: ?>
            <?php foreach ($approved_products as $product): ?>
                <div class="product-moderation-card">
                    <h3><?= htmlspecialchars($product['name']) ?> <span class="status-badge status-approved">Одобрен</span></h3>
                    <div class="seller">Продавец: <?= htmlspecialchars($product['seller_name']) ?> |Одобрен: <?= date('d.m.Y H:i', strtotime($product['moderated_at'])) ?></div>
                    <a href="product.php?id=<?= $product['id'] ?>" class="btn">Просмотр</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Вкладка: Отклоненные -->
    <div id="tab-rejected" class="tab-content">
        <?php if (empty($rejected_products)): ?>
            <div style="text-align: center; padding: 60px; color: #888;">Нет отклоненных товаров</div>
        <?php else: ?>
            <?php foreach ($rejected_products as $product): ?>
                <div class="product-moderation-card">
                    <h3><?= htmlspecialchars($product['name']) ?> <span class="status-badge status-rejected">Отклонен</span></h3>
                    <div class="seller">Продавец: <?= htmlspecialchars($product['seller_name']) ?> |Отклонен: <?= date('d.m.Y H:i', strtotime($product['moderated_at'])) ?></div>
                    <?php if ($product['moderation_comment']): ?>
                        <div class="desc"><strong>Причина:</strong> <?= htmlspecialchars($product['moderation_comment']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function showRejectForm(id) {
    document.getElementById('reject-form-' + id).style.display = 'block';
}
function hideRejectForm(id) {
    document.getElementById('reject-form-' + id).style.display = 'none';
}
// Переключение вкладок
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('tab-' + this.dataset.tab).classList.add('active');
    });
});
</script>
</body>
</html>