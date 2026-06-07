<?php
require_once 'db.php';
if (!isLoggedIn()) header('Location: login.php');

$user = getCurrentUser($pdo);
$user_id = $_SESSION['user_id'];
$balance = getUserBalance($pdo, $user_id);

$message = '';
$error = '';

// Обработка пополнения баланса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    
    if ($amount <= 0) {
        $error = 'Сумма должна быть больше 0';
    } elseif ($amount > 100000) {
        $error = 'Максимальная сумма пополнения - 100 000 ₽';
    } else {
        // В реальном проекте здесь была бы интеграция с платежной системой
        // Для демонстрации просто пополняем баланс
        if (addBalance($pdo, $user_id, $amount, 'Пополнение баланса на сумму ' . number_format($amount, 2) . ' ₽')) {
            $message = 'Баланс успешно пополнен на ' . number_format($amount, 2) . ' ₽';
            $balance = getUserBalance($pdo, $user_id);
        } else {
            $error = 'Ошибка пополнения баланса';
        }
    }
}

// Получаем историю транзакций
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$user_id]);
$transactions = $stmt->fetchAll();

include("header.php");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мой баланс</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/depositStyle.css">
</head>
<body>
<div class="balance-container">
    <div class="balance-card">
        <h2>Мой баланс</h2>
        <div class="balance-amount">
            <?= number_format($balance, 2) ?> <small>₽</small>
        </div>
        <p style="color: #888;">Используйте баланс для покупки товаров</p>
    </div>
    
    <?php if ($message): ?>
        <div class="alert-success">✅ <?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert-error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <div class="deposit-form">
        <h3>Пополнить баланс</h3>
        <form method="POST" id="depositForm">
            <div class="amount-input">
                <div class="amount-preset" data-amount="100">100 ₽</div>
                <div class="amount-preset" data-amount="500">500 ₽</div>
                <div class="amount-preset" data-amount="1000">1 000 ₽</div>
                <div class="amount-preset" data-amount="5000">5 000 ₽</div>
            </div>
            <div style="display: flex; gap: 15px; margin-bottom: 20px;">
                <input type="number" name="amount" id="customAmount" class="amount-input-custom" placeholder="Другая сумма" step="1" min="1" max="100000">
            </div>
            <button type="submit" class="btn-deposit">Пополнить баланс</button>
        </form>
        <p style="color: #888; font-size: 12px; margin-top: 15px;">Минимальная сумма - 100 ₽, максимальная - 100 000 ₽</p>
    </div>
    
    <div class="deposit-form">
        <h3>История операций</h3>
        <?php if (empty($transactions)): ?>
            <p style="color: #888; text-align: center; padding: 30px;">История операций пуста</p>
        <?php else: ?>
            <table class="transactions-table">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Операция</th>
                        <th>Сумма</th>
                        <th>Описание</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $trans): ?>
                        <tr>
                            <td><?= date('d.m.Y H:i', strtotime($trans['created_at'])) ?></td>
                            <td>
                                <?php if ($trans['type'] === 'deposit'): ?>
                                    <span class="transaction-deposit">Пополнение</span>
                                <?php else: ?>
                                    <span class="transaction-purchase">Покупка</span>
                                <?php endif; ?>
                            </td>
                            <td class="<?= $trans['type'] === 'deposit' ? 'transaction-deposit' : 'transaction-purchase' ?>">
                                <?= $trans['type'] === 'deposit' ? '+' : '-' ?> <?= number_format($trans['amount'], 2) ?> ₽
                            </td>
                            <td style="color: #888;"><?= htmlspecialchars($trans['description']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<?php if ($message): ?>
  
    <script>
        // Обновляем баланс в шапке после пополнения
        if (window.opener) {
            window.opener.updateHeaderBalance();
        }
        setTimeout(() => {
            fetch('api.php?action=get_balance')
                .then(res => res.json())
                .then(data => {
                    if (data.success && window.opener) {
                        const balanceSpan = window.opener.document.getElementById('balanceAmount');
                        if (balanceSpan) {
                            balanceSpan.textContent = data.balance.toFixed(2);
                        }
                    }
                });
        }, 500);
    </script>
<?php endif; ?>

<script>
// Установка суммы при клике на пресет
document.querySelectorAll('.amount-preset').forEach(btn => {
    btn.addEventListener('click', function() {
        const amount = this.dataset.amount;
        document.getElementById('customAmount').value = amount;
    });
});

// Валидация формы
document.getElementById('depositForm').addEventListener('submit', function(e) {
    const amount = parseFloat(document.getElementById('customAmount').value);
    if (isNaN(amount) || amount < 1) {
        e.preventDefault();
        alert('Введите корректную сумму (от 1 ₽)');
    } else if (amount > 100000) {
        e.preventDefault();
        alert('Максимальная сумма пополнения - 100 000 ₽');
    }
});
</script>
</body>
</html>