<?php
// В начале файла нужно получить текущий товар, если мы на странице товара
$current_product_id = null;
$is_owner = false;

// Проверяем, находимся ли мы на странице товара
if (strpos($_SERVER['REQUEST_URI'], 'product.php') !== false && isset($_GET['id'])) {
    $current_product_id = (int)$_GET['id'];
    if (isLoggedIn()) {
        $stmt = $pdo->prepare("SELECT user_id FROM products WHERE id = ?");
        $stmt->execute([$current_product_id]);
        $product = $stmt->fetch();
        if ($product && $product['user_id'] == $_SESSION['user_id']) {
            $is_owner = true;
        }
    }
}

// Проверяем, является ли пользователь администратором
$is_admin = false;
$user_balance = 0;
$user_avatar = '';

if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT is_admin, avatar FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $is_admin = (bool)($user_data['is_admin'] ?? false);
    $user_avatar = $user_data['avatar'] ?? '';
    
    // Получаем баланс пользователя с проверкой
    try {
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $balance_result = $stmt->fetchColumn();
        $user_balance = $balance_result !== false ? (float)$balance_result : 0;
    } catch (Exception $e) {
        $user_balance = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= $page_title ?? 'Интернет-магазин визуальных новелл' ?></title>
    <link rel="stylesheet" href="css/header.css">
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">
                <h1><a href="index.php"><img src="img/Вариант лого 2.png" alt="Логотип магазина"></a></h1>
            </div>
            
            <!-- Кнопка бургер-меню -->
            <button class="burger-menu" id="burgerMenu" aria-label="Меню">
                <span></span>
                <span></span>
                <span></span>
            </button>
            
            <!-- Навигационное меню -->
            <nav class="nav-menu" id="navMenu">
                <ul class="nav-list">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item"><a href="deposit.php" class="balance-link" id="balanceDisplay">
                            <span id="balanceAmount"><?= number_format(max(0, $user_balance), 2) ?></span> ₽
                        </a></li>
                        <li class="nav-item"><a href="cart.php">Корзина</a></li>
                        <li class="nav-item"><a href="add_product.php">Добавить товар</a></li>
                        
                        <?php if ($is_admin): ?>
                            <li class="nav-item"><a href="admin.php" class="admin-link">Админ панель</a></li>
                        <?php endif; ?>
                        
                        <?php if ($is_owner && $current_product_id): ?>
                            <li class="nav-item"><a href="edit_product.php?id=<?= $current_product_id ?>" class="edit-product-link">Редактировать товар</a></li>
                        <?php endif; ?>
                        
                        <li class="nav-item"><a href="profile.php" class="avatar-link">
                            <?php if ($user_avatar && file_exists($user_avatar)): ?>
                                <img src="<?= htmlspecialchars($user_avatar) ?>?t=<?= time() ?>" class="header-avatar" alt="Аватар">
                            <?php else: ?>
                                <div class="header-avatar-placeholder">👤</div>
                            <?php endif; ?>
                        </a></li>
                        <li class="nav-item"><a href="logout.php">Выход</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a href="login.php">Вход</a></li>
                        <li class="nav-item"><a href="register.php">Регистрация</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>
    
    <script>
    // Бургер-меню (без затемнения)
    document.addEventListener('DOMContentLoaded', function() {
        const burgerMenu = document.getElementById('burgerMenu');
        const navMenu = document.getElementById('navMenu');
        
        function toggleMenu() {
            burgerMenu.classList.toggle('open');
            navMenu.classList.toggle('open');
            // Запрещаем прокрутку фона при открытом меню
            if (navMenu.classList.contains('open')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        }
        
        function closeMenu() {
            burgerMenu.classList.remove('open');
            navMenu.classList.remove('open');
            document.body.style.overflow = '';
        }
        
        if (burgerMenu) {
            burgerMenu.addEventListener('click', toggleMenu);
        }
        
        // Закрываем меню при клике на любую ссылку в меню
        const navLinks = document.querySelectorAll('.nav-item a');
        navLinks.forEach(link => {
            link.addEventListener('click', closeMenu);
        });
        
        // Закрываем меню при изменении размера окна (если стало больше 768px)
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768 && navMenu.classList.contains('open')) {
                closeMenu();
            }
        });
    });
    
    // Глобальная функция для обновления баланса
    window.updateHeaderBalance = function() {
        return fetch('api.php?action=get_balance')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const balanceSpan = document.getElementById('balanceAmount');
                    if (balanceSpan) {
                        balanceSpan.textContent = data.balance.toFixed(2);
                    }
                    return data.balance;
                }
                return null;
            })
            .catch(error => {
                console.error('Error updating balance:', error);
                return null;
            });
    };
    
    // Обновляем баланс при загрузке страницы
    if (document.getElementById('balanceAmount')) {
        document.addEventListener('DOMContentLoaded', window.updateHeaderBalance);
        window.addEventListener('focus', window.updateHeaderBalance);
        setInterval(window.updateHeaderBalance, 30000);
    }
    </script>
</body>
</html>