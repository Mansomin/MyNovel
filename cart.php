<?php require_once 'db.php';
if (!isLoggedIn()) header('Location: login.php');

$user_id = $_SESSION['user_id'];
include("header.php");

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Корзина</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <main class="container">
        <div id="cart-items"></div>
        <div id="cart-total" style="font-size:24px; margin-top:20px"></div>
        <button id="checkoutBtn" class="btn-primary">Оформить заказ</button>
    </main>
    <script>
    async function loadCart() {
        const res = await fetch('api.php?action=get_cart');
        const data = await res.json();
        const container = document.getElementById('cart-items');
        if (data.items.length === 0) {
            container.innerHTML = '<p>Корзина пуста</p>';
            document.getElementById('cart-total').innerHTML = '';
            return;
        }
        container.innerHTML = data.items.map(item => `
            <div class="cart-item">
                <h3>${item.name}</h3>
                <p>Цена: ${item.price} ₽</p>
                <p>Итого: ${item.total} ₽</p>
                <button onclick="removeFromCart(${item.id})">Удалить</button>
            </div>
        `).join('');
        document.getElementById('cart-total').innerHTML = `Общая сумма: ${data.total} ₽`;
    }
    
document.getElementById('checkoutBtn').onclick = async () => {
    const res = await fetch('api.php?action=checkout_with_balance', { method: 'POST' });
    const data = await res.json();
    if (data.success) {
        alert('✅ Заказ оформлен! Средства списаны с баланса.');
        window.location.href = 'index.php';
    } else {
        if (data.error === 'Недостаточно средств') {
            if (confirm('Недостаточно средств на балансе!\nПополнить баланс?')) {
                window.location.href = 'deposit.php';
            }
        } else {
            alert('Ошибка: ' + (data.error || 'Неизвестная ошибка'));
        }
    }
};
    async function removeFromCart(cartId) {
        await fetch('api.php?action=remove_from_cart', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ cart_id: cartId })
        });
        loadCart();
    }
    
    document.getElementById('checkoutBtn').onclick = async () => {
    const res = await fetch('api.php?action=checkout_with_balance', { method: 'POST' });
    const data = await res.json();
    if (data.success) {
        alert('✅ Заказ оформлен! Средства списаны с баланса.');
        // Обновляем баланс в шапке
        if (window.updateHeaderBalance) {
            window.updateHeaderBalance();
        }
        window.location.href = 'index.php';
    } else {
        if (data.error === 'Недостаточно средств') {
            if (confirm('Недостаточно средств на балансе!\nПополнить баланс?')) {
                window.location.href = 'deposit.php';
            }
        } else {
            alert('Ошибка: ' + (data.error || 'Неизвестная ошибка'));
        }
    }
};
    loadCart();
    </script>
</body>
</html>