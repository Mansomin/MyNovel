<?php require_once 'db.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Регистрация</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/register.css">
</head>
<body>
    <div class="auth-container">
                <h2><img class='logoLoginImg' src="img/Вариант лого 2.png" alt="Логотип магазина" alt=""></h2>

        <div class="auth-subtitle">Создайте новый аккаунт</div>
        
        <form method="POST" action="" enctype="multipart/form-data" id="registerForm">
            <!-- Аватар (необязательно) -->
            <div class="avatar-upload">
                <div id="avatarPreview" class="avatar-preview-placeholder" onclick="document.getElementById('avatarInput').click()">
                    👤
                </div>
                <label class="avatar-label">
                    Загрузить аватар (необязательно)
                    <input type="file" name="avatar" id="avatarInput" accept="image/*">
                </label>
            </div>
            
            <div class="form-group">
                <label>Логин <span class="required">*</span></label>
                <input type="text" name="username" id="username" placeholder="Введите логин" required>
                <div id="usernameError" class="error-message"></div>
            </div>
            
            <div class="form-group">
                <label>Email <span class="required">*</span></label>
                <input type="email" name="email" id="email" placeholder="example@mail.com" required>
                <div id="emailError" class="error-message"></div>
            </div>
            
            <div class="form-group">
                <label>Пароль <span class="required">*</span></label>
                <input type="password" name="password" id="password" placeholder="Минимум 6 символов" required>
                <div class="requirements" id="passwordRequirements">
                    <span id="reqLength" class="req-item"> Минимум 6 символов</span>
                    <span id="reqLetter" class="req-item"> Буквы или цифры</span>
                </div>
                <div id="passwordError" class="error-message"></div>
            </div>
            
            <div class="form-group">
                <label>Подтверждение пароля <span class="required">*</span></label>
                <input type="password" name="confirm_password" id="confirmPassword" placeholder="Повторите пароль" required>
                <div id="confirmError" class="error-message"></div>
            </div>
            
            <button type="submit" class="btn-primary" id="submitBtn">Зарегистрироваться</button>
        </form>
        
        <div class="auth-footer">
            Уже есть аккаунт? <a href="login.php">Войти</a>
        </div>
    </div>

    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $error = null;
        
        // Проверка логина
        if (empty($username)) {
            $error = "Введите логин";
        } elseif (strlen($username) < 3) {
            $error = "Логин должен содержать минимум 3 символа";
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = "Логин может содержать только латинские буквы, цифры и символ _";
        } elseif (strlen($username) > 30) {
            $error = "Логин не должен превышать 30 символов";
        }
        
        // Проверка email
        if (!$error && empty($email)) {
            $error = "Введите email";
        } elseif (!$error && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Неверный формат email";
        }
        
        // Проверка пароля
        if (!$error && empty($password)) {
            $error = "Введите пароль";
        } elseif (!$error && strlen($password) < 6) {
            $error = "Пароль должен содержать минимум 6 символов";
        } elseif (!$error && $password !== $confirm_password) {
            $error = "Пароли не совпадают";
        }
        
        // Проверка существования пользователя
        if (!$error) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $error = "Пользователь с таким логином или email уже существует";
            }
        }
        
        if (!$error) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $avatar_path = null;
            
            // Создаем папку пользователя
            $userDir = 'users/' . $username . '/';
            $avatarDir = $userDir . 'avatar/';
            
            if (!is_dir($userDir)) {
                mkdir($userDir, 0755, true);
            }
            
            // Загрузка аватара
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!in_array($_FILES['avatar']['type'], $allowedTypes)) {
                    $error = "Неверный формат аватара. Поддерживаются: JPG, PNG, GIF, WEBP";
                } elseif ($_FILES['avatar']['size'] > 5 * 1024 * 1024) {
                    $error = "Аватар слишком большой. Максимум 5MB";
                } else {
                    if (!is_dir($avatarDir)) {
                        mkdir($avatarDir, 0755, true);
                    }
                    $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
                    $filename = 'avatar.' . $ext;
                    $uploadPath = $avatarDir . $filename;
                    
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadPath)) {
                        $avatar_path = $uploadPath;
                    } else {
                        $error = "Не удалось сохранить аватар";
                    }
                }
            }
            
            if (!$error) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, avatar, is_seller) VALUES (?, ?, ?, ?, 1)");
                    $stmt->execute([$username, $email, $password_hash, $avatar_path]);
                    $_SESSION['user_id'] = $pdo->lastInsertId();
                    header('Location: index.php');
                    exit;
                } catch(PDOException $e) {
                    if (is_dir($userDir)) {
                        if (is_dir($avatarDir)) {
                            rmdir($avatarDir);
                        }
                        rmdir($userDir);
                    }
                    $error = "Ошибка при создании аккаунта";
                }
            } else {
                if (is_dir($avatarDir)) {
                    rmdir($avatarDir);
                }
                if (is_dir($userDir)) {
                    rmdir($userDir);
                }
            }
        }
        
        if ($error) {
            echo "<script>alert('❌ " . addslashes($error) . "');</script>";
        }
    }
    ?>
    
    <script>
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirmPassword');
    const submitBtn = document.getElementById('submitBtn');
    
    function validateUsername() {
        const username = usernameInput.value.trim();
        const errorDiv = document.getElementById('usernameError');
        if (username.length < 3) {
            errorDiv.textContent = '❌ Логин должен содержать минимум 3 символа';
            usernameInput.classList.add('error');
            return false;
        } else if (username.length > 30) {
            errorDiv.textContent = '❌ Логин не должен превышать 30 символов';
            usernameInput.classList.add('error');
            return false;
        } else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
            errorDiv.textContent = '❌ Только латинские буквы, цифры и _';
            usernameInput.classList.add('error');
            return false;
        } else {
            errorDiv.textContent = '✅ Отлично';
            errorDiv.style.color = '#27ae60';
            usernameInput.classList.remove('error');
            return true;
        }
    }
    
    function validateEmail() {
        const email = emailInput.value.trim();
        const errorDiv = document.getElementById('emailError');
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            errorDiv.textContent = '❌ Введите корректный email';
            emailInput.classList.add('error');
            return false;
        } else {
            errorDiv.textContent = '✅ Отлично';
            errorDiv.style.color = '#27ae60';
            emailInput.classList.remove('error');
            return true;
        }
    }
    
    function validatePassword() {
        const password = passwordInput.value;
        const reqLength = document.getElementById('reqLength');
        const reqLetter = document.getElementById('reqLetter');
        let isValid = true;
        
        if (password.length >= 6) {
            reqLength.classList.add('valid');
            reqLength.classList.remove('invalid');
        } else {
            reqLength.classList.add('invalid');
            reqLength.classList.remove('valid');
            isValid = false;
        }
        
        if (password.length > 0 && /^[a-zA-Z0-9]*$/.test(password)) {
            reqLetter.classList.add('valid');
            reqLetter.classList.remove('invalid');
        } else if (password.length > 0) {
            reqLetter.classList.add('invalid');
            reqLetter.classList.remove('valid');
            isValid = false;
        }
        
        const errorDiv = document.getElementById('passwordError');
        if (password.length > 0 && password.length < 6) {
            errorDiv.textContent = '❌ Минимум 6 символов';
            passwordInput.classList.add('error');
            return false;
        } else if (password.length > 0 && !/^[a-zA-Z0-9]*$/.test(password)) {
            errorDiv.textContent = '❌ Только латинские буквы и цифры';
            passwordInput.classList.add('error');
            return false;
        } else {
            errorDiv.textContent = '';
            passwordInput.classList.remove('error');
            return isValid;
        }
    }
    
    function validateConfirm() {
        const password = passwordInput.value;
        const confirm = confirmInput.value;
        const errorDiv = document.getElementById('confirmError');
        
        if (confirm === '') {
            errorDiv.textContent = '';
            confirmInput.classList.remove('error');
            return true;
        }
        
        if (password !== confirm) {
            errorDiv.textContent = '❌ Пароли не совпадают';
            confirmInput.classList.add('error');
            return false;
        } else {
            errorDiv.textContent = '✅ Пароли совпадают';
            errorDiv.style.color = '#27ae60';
            confirmInput.classList.remove('error');
            return true;
        }
    }
    
    function validateForm() {
        const isUsernameValid = validateUsername();
        const isEmailValid = validateEmail();
        const isPasswordValid = validatePassword();
        const isConfirmValid = validateConfirm();
        
        submitBtn.disabled = !(isUsernameValid && isEmailValid && isPasswordValid && isConfirmValid);
    }
    
    usernameInput.addEventListener('input', validateForm);
    emailInput.addEventListener('input', validateForm);
    passwordInput.addEventListener('input', validateForm);
    confirmInput.addEventListener('input', validateForm);
    
    document.getElementById('avatarInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('avatarPreview');
                preview.innerHTML = `<img src="${e.target.result}" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">`;
                preview.style.border = '3px solid #f39c12';
                preview.style.padding = '0';
            };
            reader.readAsDataURL(file);
        }
    });
    </script>
</body>
</html>