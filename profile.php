<?php
require_once 'db.php';
include("header.php");

if (!isLoggedIn()) header('Location: login.php');

$user = getCurrentUser($pdo);
$user_id = $_SESSION['user_id'];

// Обработка загрузки аватара
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = $_POST['username'];
        $email = $_POST['email'];
        
        // Проверка, не занят ли новый логин
        if ($username !== $user['username']) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$username, $user_id]);
            if ($stmt->fetch()) {
                $error = "Этот логин уже занят";
            } else {
                // Переименовываем папку пользователя
                $oldDir = 'users/' . $user['username'] . '/';
                $newDir = 'users/' . $username . '/';
                if (is_dir($oldDir)) {
                    rename($oldDir, $newDir);
                    // Обновляем путь к аватару
                    if ($user['avatar']) {
                        $newAvatarPath = str_replace($user['username'], $username, $user['avatar']);
                        $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                        $stmt->execute([$newAvatarPath, $user_id]);
                    }
                }
            }
        }
        
        if (!isset($error)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
                $stmt->execute([$username, $email, $user_id]);
                $_SESSION['success'] = "Профиль успешно обновлен!";
                header('Location: profile.php');
                exit;
            } catch(PDOException $e) {
                $error = "Ошибка: email уже используется";
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($new_password !== $confirm_password) {
            $error = "Новые пароли не совпадают";
        } elseif (strlen($new_password) < 6) {
            $error = "Пароль должен содержать минимум 6 символов";
        } else {
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user_data = $stmt->fetch();
            
            if (password_verify($current_password, $user_data['password_hash'])) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_hash, $user_id]);
                $_SESSION['success'] = "Пароль успешно изменен!";
                header('Location: profile.php');
                exit;
            } else {
                $error = "Текущий пароль неверен";
            }
        }
    }
    
    // Загрузка аватара
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($_FILES['avatar']['type'], $allowedTypes)) {
            $error = "Неверный формат изображения. Поддерживаются: JPG, PNG, GIF, WEBP";
        } elseif ($_FILES['avatar']['size'] > 5 * 1024 * 1024) {
            $error = "Файл слишком большой. Максимум 5MB";
        } else {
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
            
            $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $filename = 'avatar.' . $ext;
            $uploadPath = $avatarDir . $filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadPath)) {
                $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->execute([$uploadPath, $user_id]);
                $_SESSION['success'] = "Аватар успешно обновлен!";
                header('Location: profile.php');
                exit;
            } else {
                $error = "Ошибка при загрузке аватара";
            }
        }
    }
}

// Получаем обновленные данные пользователя
$user = getCurrentUser($pdo);

// Получаем заказы пользователя
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

// Получаем товары пользователя (все пользователи могут продавать)
$stmt = $pdo->prepare("SELECT * FROM products WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$products = $stmt->fetchAll();

// Получаем статистику
$stmt = $pdo->prepare("SELECT COUNT(*) as cart_count FROM cart WHERE user_id = ?");
$stmt->execute([$user_id]);
$cart_count = $stmt->fetch()['cart_count'];

$stmt = $pdo->prepare("SELECT COUNT(*) as orders_count FROM orders WHERE user_id = ?");
$stmt->execute([$user_id]);
$orders_count = $stmt->fetch()['orders_count'];

$stmt = $pdo->prepare("SELECT SUM(total) as total_spent FROM orders WHERE user_id = ? AND status != 'cancelled'");
$stmt->execute([$user_id]);
$total_spent = $stmt->fetch()['total_spent'] ?? 0;

// Статистика продаж
$stmt = $pdo->prepare("SELECT COUNT(*) as products_count FROM products WHERE user_id = ?");
$stmt->execute([$user_id]);
$products_count = $stmt->fetch()['products_count'];

$stmt = $pdo->prepare("SELECT SUM(oi.quantity * oi.price) as total_sales 
                       FROM order_items oi 
                       JOIN products p ON oi.product_id = p.id 
                       WHERE p.user_id = ?");
$stmt->execute([$user_id]);
$total_sales = $stmt->fetch()['total_sales'] ?? 0;

// Статусы для отображения
$status_labels = [
    'pending' => '<span style="color: #f39c12;">⏳ На модерации</span>',
    'approved' => '<span style="color: #27ae60;">✅ Одобрен</span>',
    'rejected' => '<span style="color: #e74c3c;">❌ Отклонен</span>'
];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Профиль - <?= htmlspecialchars($user['username']) ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/ProfileStyle.css">
    <style>
        .product-status { margin: 8px 12px; font-size: 12px; }
        .moderation-notice { background: rgba(243, 156, 18, 0.2); border: 1px solid #f39c12; padding: 10px; border-radius: 8px; margin: 10px; font-size: 12px; text-align: center; }
        
        /* Стили для аватара */
        .avatar-section {
            text-align: center;
            margin-bottom: 30px;
        }
        .avatar-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #f39c12;
            margin-bottom: 10px;
        }
        .avatar-preview-placeholder {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #f39c12, #e67e22);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            margin: 0 auto 10px;
        }
        .avatar-upload-btn {
            background: #2a2a3e;
            color: #f39c12;
            border: 1px solid #f39c12;
            padding: 6px 12px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.2s;
        }
        .avatar-upload-btn:hover {
            background: #f39c12;
            color: #121212;
        }
        #avatarInput {
            display: none;
        }
        
        .products-grid {
            overflow-y: visible !important;
            max-height: none !important;
        }
        
        .profile-card .products-grid {
            max-height: none;
            overflow-y: visible;
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-success">✅ <?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert-error">❌ <?= $error ?></div>
        <?php endif; ?>

        <!-- Шапка профиля с аватаром -->
        <div class="profile-header">
            <div class="avatar-section">
                <?php if ($user['avatar'] && file_exists($user['avatar'])): ?>
                    <img src="<?= htmlspecialchars($user['avatar']) ?>" class="avatar-preview" id="avatarPreview" alt="avatar">
                <?php else: ?>
                    <div class="avatar-preview-placeholder" id="avatarPreview">👤</div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data" id="avatarForm">
                    <label class="avatar-upload-btn">
                        📸 Загрузить фото
                        <input type="file" name="avatar" id="avatarInput" accept="image/*">
                    </label>
                </form>
            </div>
            <h2><?= htmlspecialchars($user['username']) ?></h2>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <p>Зарегистрирован: <?= date('d.m.Y', strtotime($user['created_at'] ?? 'now')) ?></p>
        </div>

        <!-- Статистика -->
        <div class="profile-stats">
            <div class="stat-card">
                <div class="stat-value"><?= $cart_count ?></div>
                <div class="stat-label">Товаров в корзине</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $orders_count ?></div>
                <div class="stat-label">Заказов</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= number_format($total_spent, 2) ?> ₽</div>
                <div class="stat-label">Потрачено</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $products_count ?></div>
                <div class="stat-label">Моих товаров</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= number_format($total_sales, 2) ?> ₽</div>
                <div class="stat-label">Заработано</div>
            </div>
        </div>

        <!-- Основные секции -->
        <div class="profile-sections">
            <!-- Редактирование профиля -->
            <div class="profile-card">
                <h3>Редактировать профиль</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Имя пользователя</label>
                        <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    <button type="submit" name="update_profile" class="btn-primary">Сохранить изменения</button>
                </form>
            </div>
            
            <!-- Смена пароля -->
            <div class="profile-card">
                <h3>Сменить пароль</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Текущий пароль</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label>Новый пароль</label>
                        <input type="password" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label>Подтверждение пароля</label>
                        <input type="password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="change_password" class="btn-primary">Сменить пароль</button>
                </form>
            </div>
        </div>
        
        <!-- Мои товары -->
        <div class="profile-card" style="margin-top: 30px;">
            <div class="section-header">
                <h3 style="margin: 0;">Мои товары</h3>
                <a href="add_product.php" class="add-product-link">Добавить товар</a>
            </div>
            <div class="products-grid" style="max-height: none; overflow-y: visible;">
                <?php if (empty($products)): ?>
                    <div class="empty-message" style="grid-column: 1/-1;">
                        <p>У вас пока нет товаров</p>
                        <a href="add_product.php" class="btn-primary" style="display: inline-block; margin-top: 10px;">Добавить первый товар</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <img src="<?= htmlspecialchars($product['image_url'] ?: 'https://via.placeholder.com/300x200/2a2a3e/f39c12?text=No+Image') ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                            <h4><?= htmlspecialchars($product['name']) ?></h4>
                            <div class="product-status"><?= $status_labels[$product['status']] ?? '<span style="color: #888;">❓ Неизвестно</span>' ?></div>
                            <?php if ($product['status'] === 'rejected' && $product['moderation_comment']): ?>
                                <div class="moderation-notice">
                                    ❌ Причина: <?= htmlspecialchars($product['moderation_comment']) ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($product['status'] === 'pending'): ?>
                                <div class="moderation-notice">
                                    ⏳ Товар на модерации
                                </div>
                            <?php endif; ?>
                            <div class="price"><?= number_format($product['price'], 2) ?> ₽</div>
                            <div class="product-card-actions">
                                <a href="edit_product.php?id=<?= $product['id'] ?>" class="btn-small btn-edit">Редактировать</a>
                                <?php if ($product['status'] === 'approved'): ?>
                                    <a href="product.php?id=<?= $product['id'] ?>" class="btn-small btn-view">Просмотр</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    // Загрузка аватара
    document.getElementById('avatarInput').addEventListener('change', function(e) {
        if (e.target.files.length > 0) {
            const formData = new FormData();
            formData.append('avatar', e.target.files[0]);
            
            fetch('upload_avatar.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Ошибка: ' + data.error);
                }
            })
            .catch(error => {
                alert('Ошибка загрузки: ' + error);
            });
        }
    });
    </script>
</body>
</html>