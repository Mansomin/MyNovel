<?php
require_once 'db.php';
header('Content-Type: application/json');

// Отключаем вывод ошибок в ответ, но логируем их
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Не авторизован']);
    exit;
}

$action = $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'];

try {
    switch($action) {
        case 'add_to_cart':
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || !isset($data['product_id'])) {
        echo json_encode(['success' => false, 'error' => 'Неверные данные']);
        exit;
    }
    
    $product_id = (int)$data['product_id'];
    
    // Проверяем, не куплен ли уже товар
    $stmt = $pdo->prepare("SELECT id FROM purchases WHERE user_id = ? AND product_id = ? AND status = 'completed'");
    $stmt->execute([$user_id, $product_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Вы уже приобрели этот товар']);
        exit;
    }
    
    // Проверяем, существует ли товар
    $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    if (!$product) {
        echo json_encode(['success' => false, 'error' => 'Товар не найден']);
        exit;
    }
    
    // Проверяем, есть ли уже в корзине
    $stmt = $pdo->prepare("SELECT id FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $cart_item = $stmt->fetch();
    
    if ($cart_item) {
        
        echo json_encode(['success' => false, 'error' => 'Товар уже в корзине']);
        exit;
    } else {
              $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
        $stmt->execute([$user_id, $product_id]);
        echo json_encode(['success' => true, 'message' => 'Товар добавлен в корзину']);
    }
    break;
            
        case 'get_cart':
            $stmt = $pdo->prepare("
                SELECT c.id, c.product_id, c.quantity, p.name, p.price, p.image_url
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE c.user_id = ?
            ");
            $stmt->execute([$user_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $total = 0;
            foreach ($items as &$item) {
                $item['total'] = $item['price'] * $item['quantity'];
                $total += $item['total'];
            }
            echo json_encode(['items' => $items, 'total' => $total]);
            break;
            
        case 'update_cart':
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data || !isset($data['cart_id']) || !isset($data['quantity'])) {
                echo json_encode(['success' => false, 'error' => 'Неверные данные']);
                exit;
            }
            
            $cart_id = (int)$data['cart_id'];
            $quantity = (int)$data['quantity'];
            
            if ($quantity <= 0) {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $stmt->execute([$cart_id, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cart_id, $user_id]);
            }
            echo json_encode(['success' => true]);
            break;
            case 'save_design':
    // Получаем данные из тела запроса
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if (!$product_id) {
        echo json_encode(['success' => false, 'error' => 'ID товара не указан']);
        exit;
    }
    
    if (!$data) {
        echo json_encode(['success' => false, 'error' => 'Нет данных для сохранения']);
        exit;
    }
    
    // Проверяем права
    $stmt = $pdo->prepare("SELECT id, user_id, status FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product || $product['user_id'] != $user_id) {
        echo json_encode(['success' => false, 'error' => 'Нет прав на редактирование']);
        exit;
    }
    
    // Получаем HTML, CSS, JS
    $html = isset($data['html']) ? $data['html'] : '';
    $css = isset($data['css']) ? $data['css'] : '';
    $js = isset($data['js']) ? $data['js'] : '';
    
    try {
        // Сохраняем дизайн
        $stmt = $pdo->prepare("UPDATE products SET custom_html = ?, custom_css = ?, custom_js = ? WHERE id = ?");
        $stmt->execute([$html, $css, $js, $product_id]);
        
        // ЕСЛИ ТОВАР БЫЛ ОДОБРЕН ИЛИ ОТКЛОНЕН - ВОЗВРАЩАЕМ НА МОДЕРАЦИЮ
        if ($product['status'] === 'approved' || $product['status'] === 'rejected') {
            $stmt = $pdo->prepare("UPDATE products SET status = 'pending', moderated_at = NULL, moderated_by = NULL, moderation_comment = NULL WHERE id = ?");
            $stmt->execute([$product_id]);
        }
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        error_log("PDOException in save_design: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Ошибка базы данных: ' . $e->getMessage()]);
    }
    break;
        case 'get_product_design':

            $product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            
            if (!$product_id) {
                echo json_encode(['success' => false, 'error' => 'ID товара не указан']);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT custom_html, custom_css, custom_js FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($product) {
                echo json_encode([
                    'success' => true,
                    'html' => $product['custom_html'] ?? '',
                    'css' => $product['custom_css'] ?? '',
                    'js' => $product['custom_js'] ?? ''
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Товар не найден']);
            }
            break;
            case 'pay_from_balance':
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || !isset($data['product_id'])) {
        echo json_encode(['success' => false, 'error' => 'Неверные данные']);
        exit;
    }
    
    $product_id = (int)$data['product_id'];
    $amount = isset($data['amount']) ? (float)$data['amount'] : 0;
    $user_id = $_SESSION['user_id'];
    
    // Проверяем, не куплен ли уже товар
    $stmt = $pdo->prepare("SELECT id FROM purchases WHERE user_id = ? AND product_id = ? AND status = 'completed'");
    $stmt->execute([$user_id, $product_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Вы уже приобрели этот товар']);
        exit;
    }
    
    // Получаем информацию о товаре
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'error' => 'Товар не найден']);
        exit;
    }
    
    // Определяем цену
    $price = $product['price'];
    if ($price < 0) {
        $price = $amount > 0 ? $amount : 0;
    }
    
    if ($price <= 0) {
        echo json_encode(['success' => false, 'error' => 'Товар бесплатный, используйте скачивание']);
        exit;
    }
    
    // Проверяем баланс
    $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $balance = (float)$stmt->fetchColumn();
    
    if ($balance < $price) {
        echo json_encode(['success' => false, 'error' => 'Недостаточно средств. Пополните баланс.', 'balance' => $balance, 'need' => $price]);
        exit;
    }
    
    // Начинаем транзакцию
    $pdo->beginTransaction();
    
    try {
        // Списываем средства
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$price, $user_id]);
        
        // Записываем транзакцию
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'purchase', ?)");
        $stmt->execute([$user_id, $price, 'Покупка: ' . $product['name']]);
        
        // Создаём заказ
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'completed')");
        $stmt->execute([$user_id, $price]);
        $order_id = $pdo->lastInsertId();
        
        // Добавляем товар в заказ
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, 1, ?)");
        $stmt->execute([$order_id, $product_id, $price]);
        
        // Записываем покупку
        $stmt = $pdo->prepare("INSERT INTO purchases (user_id, product_id, order_id, amount, status, completed_at) VALUES (?, ?, ?, ?, 'completed', NOW())");
        $stmt->execute([$user_id, $product_id, $order_id, $price]);
        
        $pdo->commit();
        
        // Получаем новый баланс
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $new_balance = (float)$stmt->fetchColumn();
        
        echo json_encode(['success' => true, 'balance' => $new_balance]);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Pay from balance error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Ошибка при оформлении покупки: ' . $e->getMessage()]);
    }
    break;
   case 'get_balance':
    $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $balance = (float)$stmt->fetchColumn();
    echo json_encode(['success' => true, 'balance' => $balance]);
    break;
        case 'remove_from_cart':
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data || !isset($data['cart_id'])) {
                echo json_encode(['success' => false, 'error' => 'Неверные данные']);
                exit;
            }
            
            $cart_id = (int)$data['cart_id'];
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
            echo json_encode(['success' => true]);
            break;
        
        
        case 'checkout_with_balance':
    $pdo->beginTransaction();
    
    try {
        $stmt = $pdo->prepare("
            SELECT c.product_id, c.quantity, p.price, p.name
            FROM cart c 
            JOIN products p ON c.product_id = p.id 
            WHERE c.user_id = ?
        ");
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($items)) {
            echo json_encode(['success' => false, 'error' => 'Корзина пуста']);
            $pdo->rollBack();
            exit;
        }
        
        $total = array_sum(array_map(function($item) {
            return $item['price'] * $item['quantity'];
        }, $items));
        
        // Проверяем баланс
        $balance = getUserBalance($pdo, $user_id);
        if ($balance < $total) {
            echo json_encode(['success' => false, 'error' => 'Недостаточно средств', 'balance' => $balance, 'total' => $total]);
            $pdo->rollBack();
            exit;
        }
        
        // Списываем средства
        deductBalance($pdo, $user_id, $total, 'Оплата заказа (корзина)', null);
        
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, status, created_at) VALUES (?, ?, 'completed', NOW())");
        $stmt->execute([$user_id, $total]);
        $order_id = $pdo->lastInsertId();
        
        foreach ($items as $item) {
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
            
            $stmt = $pdo->prepare("INSERT INTO purchases (user_id, product_id, order_id, amount, status, completed_at) VALUES (?, ?, ?, ?, 'completed', NOW())");
            $stmt->execute([$user_id, $item['product_id'], $order_id, $item['price']]);
        }
        
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        echo json_encode(['success' => true, 'order_id' => $order_id, 'new_balance' => getUserBalance($pdo, $user_id)]);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Checkout error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Ошибка оформления заказа: ' . $e->getMessage()]);
    }
    break;
        case 'checkout':
            $pdo->beginTransaction();
            
            try {
                $stmt = $pdo->prepare("
                    SELECT c.product_id, c.quantity, p.price, p.name
                    FROM cart c 
                    JOIN products p ON c.product_id = p.id 
                    WHERE c.user_id = ?
                ");
                $stmt->execute([$user_id]);
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (empty($items)) {
                    echo json_encode(['success' => false, 'error' => 'Корзина пуста']);
                    $pdo->rollBack();
                    exit;
                }
                
                $total = array_sum(array_map(function($item) {
                    return $item['price'] * $item['quantity'];
                }, $items));
                
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, status, created_at) VALUES (?, ?, 'new', NOW())");
                $stmt->execute([$user_id, $total]);
                $order_id = $pdo->lastInsertId();
                
                foreach ($items as $item) {
                    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
                    
                    // Записываем покупку
                    $stmt = $pdo->prepare("INSERT INTO purchases (user_id, product_id, order_id, amount, status, completed_at) VALUES (?, ?, ?, ?, 'completed', NOW())");
                    $stmt->execute([$user_id, $item['product_id'], $order_id, $item['price']]);
                }
                
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$user_id]);
                
                $pdo->commit();
                echo json_encode(['success' => true, 'order_id' => $order_id]);
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Checkout error: " . $e->getMessage());
                echo json_encode(['success' => false, 'error' => 'Ошибка оформления заказа: ' . $e->getMessage()]);
            }
            break;
            
        case 'complete_purchase':
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) {
                echo json_encode(['success' => false, 'error' => 'Неверные данные']);
                exit;
            }
            
            $product_id = $data['product_id'] ?? 0;
            $amount = $data['amount'] ?? 0;
            
            if (!$product_id) {
                echo json_encode(['success' => false, 'error' => 'ID товара не указан']);
                exit;
            }
            
            // Проверяем, не покупал ли уже пользователь этот товар
            $stmt = $pdo->prepare("SELECT id FROM purchases WHERE user_id = ? AND product_id = ? AND status = 'completed'");
            $stmt->execute([$user_id, $product_id]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Вы уже приобрели этот товар']);
                exit;
            }
            
            // Получаем информацию о товаре
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                echo json_encode(['success' => false, 'error' => 'Товар не найден']);
                exit;
            }
            
            // Определяем цену
            $price = $product['price'];
            if ($price < 0) {
                // Это пожертвование, берём сумму из поля amount
                $price = $amount > 0 ? $amount : 0;
            }
            
            $pdo->beginTransaction();
            try {
                // Создаём заказ
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, total, status, created_at) VALUES (?, ?, 'completed', NOW())");
                $stmt->execute([$user_id, $price]);
                $order_id = $pdo->lastInsertId();
                
                // Добавляем товар в заказ
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, 1, ?)");
                $stmt->execute([$order_id, $product_id, $price]);
                
                // Записываем покупку
                $stmt = $pdo->prepare("INSERT INTO purchases (user_id, product_id, order_id, amount, status, completed_at) VALUES (?, ?, ?, ?, 'completed', NOW())");
                $stmt->execute([$user_id, $product_id, $order_id, $price]);
                
                $pdo->commit();
                echo json_encode(['success' => true]);
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Purchase error: " . $e->getMessage());
                echo json_encode(['success' => false, 'error' => 'Ошибка покупки: ' . $e->getMessage()]);
            }
            break;
            
        case 'check_purchase':
            $product_id = $_GET['product_id'] ?? 0;
            if (!$product_id) {
                echo json_encode(['success' => false, 'error' => 'ID товара не указан']);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT id FROM purchases WHERE user_id = ? AND product_id = ? AND status = 'completed'");
            $stmt->execute([$user_id, $product_id]);
            $has_purchased = $stmt->fetch() ? true : false;
            
            echo json_encode(['success' => true, 'has_purchased' => $has_purchased]);
            break;
            
        case 'get_cart_count':
            $stmt = $pdo->prepare("SELECT SUM(quantity) as count FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['count' => (int)($result['count'] ?? 0)]);
            break;
            
        case 'clear_cart':
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
            echo json_encode(['success' => true]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Неизвестное действие: ' . $action]);
            break;
    }
} catch (PDOException $e) {
    error_log("Database error in api.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Ошибка базы данных']);
} catch (Exception $e) {
    error_log("General error in api.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Ошибка сервера']);
}
?>