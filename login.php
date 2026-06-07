<?php require_once 'db.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Вход</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="auth-container">
        <h2><img class='logoLoginImg' src="img/Вариант лого 2.png" alt="Логотип магазина" alt=""></h2>
        <div class="auth-subtitle">Войдите в свой аккаунт</div>
        
        <?php if (isset($error)): ?>
            <div class="error-message">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Логин или Email</label>
                <input type="text" name="login" placeholder="Введите логин или email" value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" placeholder="Введите пароль" required>
            </div>
            <button type="submit" class="btn-primary">Войти</button>
        </form>
        
        <div class="auth-footer">
            Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
        </div>
    </div>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $login = trim($_POST['login']);
        $password = $_POST['password'];
        $error = null;
        
        if (empty($login)) {
            $error = "Введите логин или email";
        } elseif (empty($password)) {
            $error = "Введите пароль";
        }
        
        if (!$error) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$login, $login]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                header('Location: index.php');
                exit;
            } else {
                $error = "Неверный логин/email или пароль";
            }
        }
    }
    ?>
</body>
</html>