<?php
require_once 'db.php';
include("header.php");

$id = $_GET['id'] ?? 0;

// Проверяем, является ли текущий пользователь администратором
$is_admin = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $is_admin = (bool)$stmt->fetchColumn();
}

// Если админ - показывает товар даже на модерации или отклоненный
if ($is_admin) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
} else {
    // Обычные пользователи видят только одобренные товары
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'approved'");
    $stmt->execute([$id]);
}

$product = $stmt->fetch();
if (!$product) {
    if ($is_admin) {
        die("Товар не найден");
    } else {
        die("Товар не найден, еще не прошел модерацию или был отклонен");
    }
}

// Получаем данные товара
$data = json_decode($product['description'], true);
$file_path = $data['file_path'] ?? '';
$file_name = $data['file_name'] ?? '';
$price_type = $data['price_type'] ?? 'paid';
$donation_min = $data['donation_min'] ?? 0;

// Проверяем, существует ли файл физически
if ($file_path && !file_exists($file_path)) {
    $file_path = '';
}
$hasCustomDesign = !empty($product['custom_html']);

$is_purchased = false;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT id FROM purchases WHERE user_id = ? AND product_id = ? AND status = 'completed'");
    $stmt->execute([$_SESSION['user_id'], $id]);
    $is_purchased = $stmt->fetch() ? true : false;
}

$is_free = $product['price'] == 0;
$is_donation = $product['price'] < 0;
$product_price = $product['price'] > 0 ? $product['price'] : 0;

// Показываем статус для администратора
$status_labels = [
    'pending' => '<span style="background: #f39c12; color: #121212; padding: 4px 12px; border-radius: 20px; font-size: 12px;">⏳ На модерации</span>',
    'approved' => '<span style="background: #27ae60; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px;">✅ Одобрен</span>',
    'rejected' => '<span style="background: #e74c3c; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px;">❌ Отклонен</span>'
];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($product['name']) ?> | Магазин</title>
<?php if ($hasCustomDesign && !empty($product['custom_css'])): ?>
<style>
<?= $product['custom_css'] ?>
.custom-product-content * { box-sizing: border-box; }
.custom-product-content img { max-width: 100%; display: block; object-fit: fill; }
</style>
<?php else: ?>
<style>
body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
.product-container { max-width: 800px; margin: 40px auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
.product-container img { max-width: 100%; border-radius: 8px; }
.price { font-size: 28px; color: #e74c3c; margin: 20px 0; font-weight: bold; }
.download-btn { background: #27ae60; color: white; border: none; padding: 12px 30px; border-radius: 6px; cursor: pointer; font-size: 16px; font-weight: bold; transition: all 0.3s; }
.download-btn:hover { background: #219a52; transform: translateY(-2px); }
.status-badge { margin-bottom: 20px; }
</style>
<?php endif; ?>
</head>
<body>

<?php if ($is_admin && $product['status'] !== 'approved'): ?>
<div style="background: rgba(243, 156, 18, 0.2); border: 1px solid #f39c12; padding: 12px 20px; text-align: center; margin-bottom: 20px;">
    Вы просматриваете товар со статусом <?= $status_labels[$product['status']] ?>
    <?php if ($product['moderation_comment']): ?>
        <br><small>Причина отклонения: <?= htmlspecialchars($product['moderation_comment']) ?></small>
    <?php endif; ?>
    <div style="margin-top: 10px;">
        <a href="admin.php" style="background: #f39c12; color: #121212; padding: 6px 16px; border-radius: 6px; text-decoration: none; margin-right: 10px;">← Вернуться в админ-панель</a>
    </div>
</div>
<?php endif; ?>

<?php if ($hasCustomDesign): ?>
<div class="custom-product-content" id="customProductContent">
<?= $product['custom_html'] ?>
</div>
<?php else: ?>
<div class="product-container">
    <?php if ($is_admin && $product['status'] !== 'approved'): ?>
    <div class="status-badge" style="text-align: center;">
        <?= $status_labels[$product['status']] ?>
    </div>
    <?php endif; ?>
    
    <h1><?= htmlspecialchars($product['name']) ?></h1>
    <?php if ($product['image_url']): ?>
    <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
    <?php endif; ?>
    <div class="price"><?= $is_donation ? 'Поддержка разработчика' : number_format($product['price'], 2) . ' ₽' ?></div>
    <div class="description"><?= nl2br(htmlspecialchars($product['description'])) ?></div>
</div>
<?php endif; ?>

<!-- МОДАЛЬНОЕ ОКНО ОПЛАТЫ -->
<div id="paymentModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); z-index: 10000; align-items: center; justify-content: center;">
    <div style="background: #1a1a2e; max-width: 500px; width: 90%; border-radius: 16px; padding: 30px; border: 1px solid #f39c12; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        <h2 style="color: #f39c12; text-align: center; margin-top: 0;">Оплата товара</h2>
        <p id="modalProductName" style="text-align: center; color: #ccc;"></p>
        <div id="donationInputBlock" style="display: none; margin: 20px 0;">
            <label style="color: #e0e0e0; display: block; margin-bottom: 8px;">Сумма пожертвования (₽)</label>
            <input type="number" id="donationAmount" value="100" min="0" step="0.01" style="width: 100%; padding: 12px; background: #2a2a3e; border: 1px solid #3a3a4e; border-radius: 8px; color: #e0e0e0; font-size: 16px;">
            <div style="display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
                <button class="donation-preset" data-amount="50" style="flex: 1; padding: 8px; background: #2a2a3e; border: 1px solid #3a3a4e; border-radius: 6px; color: #e0e0e0; cursor: pointer;">50 ₽</button>
                <button class="donation-preset" data-amount="100" style="flex: 1; padding: 8px; background: #2a2a3e; border: 1px solid #3a3a4e; border-radius: 6px; color: #e0e0e0; cursor: pointer;">100 ₽</button>
                <button class="donation-preset" data-amount="200" style="flex: 1; padding: 8px; background: #2a2a3e; border: 1px solid #3a3a4e; border-radius: 6px; color: #e0e0e0; cursor: pointer;">200 ₽</button>
                <button class="donation-preset" data-amount="500" style="flex: 1; padding: 8px; background: #2a2a3e; border: 1px solid #3a3a4e; border-radius: 6px; color: #e0e0e0; cursor: pointer;">500 ₽</button>
            </div>
        </div>
        <div id="priceDisplayBlock" style="display: none; margin: 20px 0; text-align: center;">
            <span style="font-size: 28px; color: #f39c12; font-weight: bold;" id="modalPrice"></span>
        </div>
        <div style="display: flex; gap: 15px; margin-top: 25px;">
            <button id="payNowBtn" style="flex: 2; background: #f39c12; color: #121212; border: none; padding: 12px; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer;">Оплатить сейчас</button>
            <button id="addToCartModalBtn" style="flex: 1; background: #2a2a3e; color: #f39c12; border: 1px solid #3a3a4e; padding: 12px; border-radius: 8px; font-size: 14px; cursor: pointer;">В корзину</button>
        </div>
        <button id="closeModalBtn" style="display: block; width: 100%; margin-top: 15px; background: transparent; color: #888; border: none; padding: 10px; cursor: pointer; font-size: 14px;">Отмена</button>
    </div>
</div>

<script>
// ДАННЫЕ ИЗ PHP (чтобы JS не зависел от атрибутов кнопок)
const GLOBAL_PRODUCT_ID = <?= $id ?>;
const GLOBAL_PRODUCT_NAME = "<?= htmlspecialchars($product['name']) ?>";
const GLOBAL_PRICE = <?= $product_price ?>;
const GLOBAL_IS_FREE = <?= $is_free ? 'true' : 'false' ?>;
const GLOBAL_IS_DONATION = <?= $is_donation ? 'true' : 'false' ?>;
const GLOBAL_DONATION_MIN = <?= $donation_min ?>;
const GLOBAL_FILE_PATH = "<?= htmlspecialchars($file_path) ?>";
const GLOBAL_FILE_NAME = "<?= htmlspecialchars($file_name ?: 'download.zip') ?>";
const GLOBAL_IS_ADMIN = <?= $is_admin ? 'true' : 'false' ?>;

let currentFilePath = GLOBAL_FILE_PATH;
let currentFileName = GLOBAL_FILE_NAME;
let currentProductId = GLOBAL_PRODUCT_ID;
let currentPrice = GLOBAL_PRICE;
let currentIsDonation = GLOBAL_IS_DONATION;
let currentDonationMin = GLOBAL_DONATION_MIN;

const modal = document.getElementById("paymentModal");

function downloadFile(filePath, fileName) {
    if (!filePath || filePath === "" || filePath === "null") {
        alert("Файл не загружен продавцом");
        return;
    }
    const link = document.createElement("a");
    link.href = filePath;
    link.download = fileName || "download";
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function checkPurchaseStatus(productId, callback) {
    fetch("api.php?action=check_purchase&product_id=" + productId)
        .then(res => res.json())
        .then(data => callback(data.success && data.has_purchased === true))
        .catch(() => callback(false));
}

function openPaymentModal(productId, productName, price, isDonation, donationMin, filePath, fileName) {
    currentProductId = productId;
    currentPrice = price;
    currentIsDonation = isDonation;
    currentDonationMin = donationMin;
    currentFilePath = filePath || GLOBAL_FILE_PATH;
    currentFileName = fileName || GLOBAL_FILE_NAME;

    document.getElementById("modalProductName").innerHTML = productName;
    const donationBlock = document.getElementById("donationInputBlock");
    const priceBlock = document.getElementById("priceDisplayBlock");
    const modalPrice = document.getElementById("modalPrice");
    const donationAmount = document.getElementById("donationAmount");

    if (isDonation) {
        donationBlock.style.display = "block";
        priceBlock.style.display = "none";
        donationAmount.value = donationMin > 0 ? donationMin : 100;
        donationAmount.min = donationMin;
    } else {
        donationBlock.style.display = "none";
        priceBlock.style.display = "block";
        modalPrice.innerHTML = price.toFixed(2) + " ₽";
    }
    modal.style.display = "flex";
}

// АВТОМАТИЧЕСКАЯ ПРИВЯЗКА КО ВСЕМ КНОПКАМ СКАЧИВАНИЯ НА СТРАНИЦЕ
document.querySelectorAll('.download-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const fp = this.getAttribute('data-file') || GLOBAL_FILE_PATH;
        const fn = this.getAttribute('data-filename') || GLOBAL_FILE_NAME;

        if (GLOBAL_IS_FREE) {
            downloadFile(fp, fn);
        } else {
            checkPurchaseStatus(GLOBAL_PRODUCT_ID, function(hasPurchased) {
                if (hasPurchased) {
                    downloadFile(fp, fn);
                } else {
                    openPaymentModal(GLOBAL_PRODUCT_ID, GLOBAL_PRODUCT_NAME, GLOBAL_PRICE, GLOBAL_IS_DONATION, GLOBAL_DONATION_MIN, fp, fn);
                }
            });
        }
    });
});

document.getElementById("closeModalBtn").onclick = () => modal.style.display = "none";
window.onclick = (e) => { if (e.target === modal) modal.style.display = "none"; };

document.querySelectorAll(".donation-preset").forEach(btn => {
    btn.onclick = () => document.getElementById("donationAmount").value = btn.dataset.amount;
});

document.getElementById("payNowBtn").onclick = function() {
    let amount = currentPrice;
    if (currentIsDonation) {
        amount = parseFloat(document.getElementById("donationAmount").value);
        if (amount < currentDonationMin) {
            alert("Минимальная сумма пожертвования: " + currentDonationMin + " ₽");
            return;
        }
    }
    
    const btn = this;
    btn.disabled = true;
    btn.textContent = "Обработка...";
    
    fetch("api.php?action=pay_from_balance", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ product_id: currentProductId, amount: amount })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert("✅ Покупка успешно завершена! Списано с баланса: " + amount + " ₽");
            modal.style.display = "none";
            downloadFile(currentFilePath, currentFileName);
            
            if (window.updateHeaderBalance) {
                window.updateHeaderBalance();
            } else {
                fetch('api.php?action=get_balance')
                    .then(res => res.json())
                    .then(balanceData => {
                        if (balanceData.success) {
                            const balanceSpan = document.getElementById('balanceAmount');
                            if (balanceSpan) {
                                balanceSpan.textContent = balanceData.balance.toFixed(2);
                            }
                        }
                    });
            }
        } else {
            if (data.error === "Недостаточно средств. Пополните баланс.") {
                if (confirm("Недостаточно средств на балансе!\n\nСумма покупки: " + amount + " ₽\n\nПополнить баланс?")) {
                    window.location.href = "deposit.php";
                }
            } else {
                alert("❌ Ошибка: " + data.error);
            }
        }
    })
    .catch(error => alert("Ошибка соединения: " + error.message))
    .finally(() => {
        btn.disabled = false;
        btn.textContent = "Оплатить сейчас";
    });
};

function updateBalanceDisplay() {
    fetch("api.php?action=get_balance")
        .then(res => res.json())
        .then(data => {
            const balanceElem = document.querySelector('.balance-display');
            if (balanceElem) balanceElem.textContent = data.balance + " ₽";
        });
}

document.getElementById("addToCartModalBtn").onclick = function() {
    fetch("api.php?action=add_to_cart", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ product_id: currentProductId, quantity: 1 })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert("Товар добавлен в корзину!");
            modal.style.display = "none";
            updateCartCount();
        } else {
            alert("Ошибка: " + (data.error || "Неизвестная ошибка"));
        }
    })
    .catch(error => alert("Ошибка соединения: " + error));
};

function updateCartCount() {
    fetch("api.php?action=get_cart_count")
        .then(res => res.json())
        .then(data => document.querySelectorAll(".cart-count").forEach(el => el.textContent = data.count || 0))
        .catch(() => {});
}
updateCartCount();
</script>
</body>
</html>