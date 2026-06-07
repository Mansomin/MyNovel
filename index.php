<?php
require_once 'db.php';
include("header.php");

// Получаем фильтры и поиск
$platform = $_GET['platform'] ?? '';
$price_type = $_GET['price_type'] ?? '';
$sort = $_GET['sort'] ?? 'popular';
$search = trim($_GET['search'] ?? '');

// Формируем запрос
$where = [];
$params = [];

// Поиск по названию или автору
if (!empty($search)) {
    $where[] = "(p.name LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($platform) {
    $where[] = "p.platform = ?";
    $params[] = $platform;
}

if ($price_type === 'free') {
    $where[] = "p.price = 0";
} elseif ($price_type === 'paid') {
    $where[] = "p.price > 0";
} elseif ($price_type === 'donation') {
    $where[] = "p.price < 0";
}

// ВАЖНО: Добавляем условие для статуса - показываем только одобренные товары
$where[] = "p.status = 'approved'";

$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Сортировка
if ($sort === 'popular') {
    $order_by = "ORDER BY p.views DESC";
} elseif ($sort === 'price_low') {
    $order_by = "ORDER BY p.price ASC";
} elseif ($sort === 'price_high') {
    $order_by = "ORDER BY p.price DESC";
} else {
    $order_by = "ORDER BY p.created_at DESC";
}

$sql = "SELECT p.*, u.username FROM products p JOIN users u ON p.user_id = u.id $where_sql $order_by";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Магазин игр</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container" style="display: flex; gap: 30px; max-width: 1400px; margin: 0 auto; padding: 20px;">
        
        <!-- Сайдбар с фильтрами -->
        <aside class="sidebar">
            <div class="filter-section">
                <h3>Платформа</h3>
                <a href="?<?= http_build_query(array_merge($_GET, ['platform' => 'Windows', 'search' => $search])) ?>" class="filter-link <?= $platform === 'Windows' ? 'active' : '' ?>">🖥️ Windows</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['platform' => 'macOS', 'search' => $search])) ?>" class="filter-link <?= $platform === 'macOS' ? 'active' : '' ?>">🍎 macOS</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['platform' => 'Linux', 'search' => $search])) ?>" class="filter-link <?= $platform === 'Linux' ? 'active' : '' ?>">🐧 Linux</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['platform' => 'Android', 'search' => $search])) ?>" class="filter-link <?= $platform === 'Android' ? 'active' : '' ?>">📱 Android</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['platform' => 'iOS', 'search' => $search])) ?>" class="filter-link <?= $platform === 'iOS' ? 'active' : '' ?>">📱 iOS</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['platform' => 'Web', 'search' => $search])) ?>" class="filter-link <?= $platform === 'Web' ? 'active' : '' ?>">🌐 Web</a>
            </div>
            
            <div class="filter-section">
                <h3>Цена</h3>
                <a href="?<?= http_build_query(array_merge($_GET, ['price_type' => 'free', 'search' => $search])) ?>" class="filter-link <?= $price_type === 'free' ? 'active' : '' ?>">⭐ Бесплатные</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['price_type' => 'paid', 'search' => $search])) ?>" class="filter-link <?= $price_type === 'paid' ? 'active' : '' ?>">💰 Платные</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['price_type' => 'donation', 'search' => $search])) ?>" class="filter-link <?= $price_type === 'donation' ? 'active' : '' ?>">💝 Поддержка</a>
            </div>
            
            <div class="filter-section">
                <h3>Сортировка</h3>
                <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'popular', 'search' => $search])) ?>" class="filter-link <?= $sort === 'popular' ? 'active' : '' ?>">🔥 Популярные</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'price_low', 'search' => $search])) ?>" class="filter-link <?= $sort === 'price_low' ? 'active' : '' ?>">💰 Сначала дешёвые</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'price_high', 'search' => $search])) ?>" class="filter-link <?= $sort === 'price_high' ? 'active' : '' ?>">💰 Сначала дорогие</a>
            </div>
            
            <a href="index.php" class="filter-link" style="color: #f39c12; font-weight: bold;">↺ Сбросить фильтры</a>
        </aside>

        <!-- Основной контент -->
        <main class="main-content">
            <!-- СТРОКА ПОИСКА -->
            <div class="search-bar">
                <form method="GET" class="search-form">
                    <input type="text" name="search" placeholder="🔍 Поиск по названию или автору..." value="<?= htmlspecialchars($search) ?>" class="search-input">
                    <button type="submit" class="search-btn">Найти</button>
                    <?php if (!empty($search)): ?>
                        <a href="index.php" class="search-clear">✕</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="top-bar">
                <h2>Игры</h2>
                <span class="results-count">(<?= count($products) ?> результатов)</span>
            </div>
            
            <div class="products-grid">
                <?php if (empty($products)): ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 60px; color: #888;">
                        <h3>Ничего не найдено</h3>
                        <p>Попробуйте изменить фильтры или поисковый запрос</p>
                    </div>
                <?php endif; ?>
                
                <?php foreach ($products as $product): 
                    $description_data = json_decode($product['description'], true);
                    $short_description = $description_data['short_description'] ?? '';
                    if (empty($short_description)) {
                        $short_description = $description_data['full_description'] ?? '';
                    }
                ?>
                    <div class="product-card">
                        <div class="card-image-wrapper">
                            <img src="<?= htmlspecialchars($product['image_url'] ?: 'https://via.placeholder.com/400x250/2a2a3e/f39c12?text=Нет+изображения') ?>" 
                                 alt="<?= htmlspecialchars($product['name']) ?>">
                            <?php if ($product['price'] == 0): ?>
                                <span class="badge-free">Бесплатно</span>
                            <?php elseif ($product['price'] > 0): ?>
                                <span class="badge-price"><?= number_format($product['price'], 0) ?> ₽</span>
                            <?php elseif ($product['price'] < 0): ?>
                                <span class="badge-donation">💝 Поддержка</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-content">
                            <h3><?= htmlspecialchars($product['name']) ?></h3>
                            <p class="short-desc"><?= htmlspecialchars(mb_strlen($short_description) > 80 ? mb_substr($short_description, 0, 80) . '...' : $short_description) ?></p>
                            <div class="card-footer">
                                <span class="seller">от <?= htmlspecialchars($product['username']) ?></span>
                                <span class="platform-badge"><?= htmlspecialchars($product['platform'] ?? 'PC') ?></span>
                            </div>
                            <a href="product.php?id=<?= $product['id'] ?>" class="btn-card">Страница товара</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</body>
</html>