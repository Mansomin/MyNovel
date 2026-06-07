<?php
require_once 'db.php';

// ОБРАБОТКА ФОРМЫ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
    $user = getCurrentUser($pdo);

    
    // ПРОВЕРКА: Файл товара обязателен
    if (!isset($_FILES['product_file']) || $_FILES['product_file']['error'] !== UPLOAD_ERR_OK) {
        echo "<script>alert('❌ Ошибка: Файл товара обязателен для загрузки!'); window.history.back();</script>";
        exit;
    }
    
    $name = trim($_POST['name']);
    if (empty($name)) {
        echo "<script>alert('❌ Ошибка: Введите название товара!'); window.history.back();</script>";
        exit;
    }
    
    $short_description = trim($_POST['short_description'] ?? '');
    $full_description = trim($_POST['full_description'] ?? '');
    $price_type = $_POST['price_type'];
    $platform = $_POST['platform'] ?? 'Windows';
    
    // Определяем цену
    if ($price_type === 'paid') {
        $price = floatval($_POST['price'] ?? 0);
        $donation_min = 0;
        if ($price <= 0) {
            echo "<script>alert('❌ Ошибка: Для платного товара укажите цену больше 0'); window.history.back();</script>";
            exit;
        }
    } elseif ($price_type === 'free') {
        $price = 0;
        $donation_min = 0;
    } elseif ($price_type === 'donation') {
        $price = -1;
        $donation_min = floatval($_POST['donation_min'] ?? 0);
    }
    
    processProduct($pdo, $user, $name, $short_description, $full_description, $price_type, $price, $donation_min, $platform);
}

function processProduct($pdo, $user, $name, $short_description, $full_description, $price_type, $price, $donation_min, $platform) {
    // Создаём запись товара со статусом 'pending'
    $product_data = json_encode([
        'short_description' => $short_description,
        'full_description' => $full_description,
        'price_type' => $price_type,
        'donation_min' => $donation_min ?? 0,
        'file_path' => '',
        'file_name' => '',
        'screenshots' => []
    ]);
    
    $stmt = $pdo->prepare("INSERT INTO products (user_id, name, price, description, platform, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$user['id'], $name, $price, $product_data, $platform]);
    $product_id = $pdo->lastInsertId();
    
    // Создаём директории
    $product_dir = 'uploads/product_' . $product_id . '/';
    $images_dir = $product_dir . 'images/';
    $file_dir = $product_dir . 'file/';
    if (!is_dir($images_dir)) mkdir($images_dir, 0777, true);
    if (!is_dir($file_dir)) mkdir($file_dir, 0777, true);
    
    // Загружаем файлы
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['image']['tmp_name'], $images_dir . 'main.' . $ext)) {
            $image_url = $images_dir . 'main.' . $ext;
        }
    }
    
    $file_path = '';
    $file_name = '';
    if (isset($_FILES['product_file']) && $_FILES['product_file']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['product_file']['name'];
        $ext = pathinfo($file_name, PATHINFO_EXTENSION);
        $allowed_extensions = ['zip', 'rar', '7z', 'exe', 'apk', 'pdf', 'dmg', 'pkg', 'deb'];
        
        if (!in_array(strtolower($ext), $allowed_extensions)) {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            echo "<script>alert('❌ Ошибка: Неподдерживаемый формат файла!'); window.history.back();</script>";
            exit;
        }
        
        if (move_uploaded_file($_FILES['product_file']['tmp_name'], $file_dir . 'product.' . $ext)) {
            $file_path = $file_dir . 'product.' . $ext;
        } else {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            echo "<script>alert('❌ Ошибка: Не удалось сохранить файл'); window.history.back();</script>";
            exit;
        }
    }
    
    // Обновляем JSON-описание
    $updated_data = json_encode([
        'short_description' => $short_description,
        'full_description' => $full_description,
        'price_type' => $price_type,
        'donation_min' => $donation_min ?? 0,
        'file_path' => $file_path,
        'file_name' => $file_name,
        'screenshots' => []
    ]);
    
    $platform_names = [
        'Windows' => 'Windows', 'macOS' => 'macOS', 'Linux' => 'Linux',
        'Android' => 'Android', 'iOS' => 'iOS', 'Web' => 'Web'
    ];
    $platform_display = $platform_names[$platform] ?? $platform;
    $file_size = ($file_path && file_exists($file_path)) ? round(filesize($file_path) / 1048576, 1) : '0';
    
    $default_html = '
<div class="product-page">
    <div class="product-info">
        <h1>' . htmlspecialchars($name) . '</h1>
        <div class="version">Версия 1.0.0</div>
        <div class="download-bar">
            <div class="file-info">
                <button class="download-btn" 
                        data-file="' . htmlspecialchars($file_path) . '" 
                        data-filename="' . htmlspecialchars($file_name ?: 'product.zip') . '">
                    ⬇ Download
                </button>
                <span class="file-name">' . htmlspecialchars($file_name ?: 'product.zip') . '</span>
                <span class="file-size">' . $file_size . ' MB</span>
                <span class="platform">' . htmlspecialchars($platform_display) . '</span>
            </div>
        </div>
        <div class="info-section">
            <button class="info-toggle">▼ Подробное описание</button>
            <div class="info-content" style="display: none;">
                ' . nl2br(htmlspecialchars($full_description ?: 'Здесь будет подробное описание вашего товара или игры.')) . '
            </div>
        </div>
    </div>
    <div class="product-image">
        <img src="' . htmlspecialchars($image_url ?: 'https://via.placeholder.com/400x600/eee/333?text=Изображение+товара') . '" alt="Изображение товара">
    </div>
</div>

<script>
(function(){ 
    var btn = document.querySelector(".info-toggle"); 
    var content = document.querySelector(".info-content"); 
    if(btn && content){ 
        btn.onclick = function(e){ 
            e.preventDefault();
            if(content.style.display === "none" || content.style.display === ""){ 
                content.style.display = "block"; 
                btn.innerHTML = "▲ Скрыть описание"; 
            } else { 
                content.style.display = "none"; 
                btn.innerHTML = "▼ Подробное описание"; 
            } 
        }; 
    } 
})();
</script>';
    
    $default_css = '
.product-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 40px 20px;
    font-family: system-ui, -apple-system, sans-serif;
    display: flex;
    gap: 40px;
    flex-wrap: wrap;
    align-items: flex-start;
}

.product-info {
    flex: 2;
    min-width: 300px;
}

.product-info h1 {
    font-size: 36px;
    margin: 0 0 10px 0;
    font-weight: bold;
    color: #000;
}

.version {
    color: #666;
    font-size: 14px;
    margin-bottom: 20px;
}

.download-bar {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
}

.file-info {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    font-size: 14px;
    color: #333;
}

.download-btn {
    background: #fff;
    border: 1px solid #333;
    padding: 8px 16px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    transition: 0.2s;
}

.download-btn:hover {
    background: #f0f0f0 !important;
}

.file-name {
    font-weight: 500;
}

.file-size {
    color: #888;
}

.platform {
    font-weight: 500;
}

.info-toggle {
    background: none;
    border: 1px solid #ccc;
    padding: 8px 16px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: 0.2s;
}

.info-toggle:hover {
    background: #f5f5f5 !important;
}

.info-content {
    display: none;
    margin-top: 15px;
    padding: 15px;
    border: 1px solid #eee;
    border-radius: 8px;
    background: #f9f9f9;
    color: #333;
    line-height: 1.6;
}

.product-image {
    flex: 1;
    min-width: 200px;
    max-width: 400px;
}

.product-image img {
    width: 100%;
    height: auto;
}

@media (max-width: 768px) {
    .product-page {
        flex-direction: column;
    }
    .product-info {
        flex: 1;
    }
    .product-image {
        flex: 1;
        max-width: 100%;
    }
}';
    
    $default_js = '';
    
    // Обновляем все поля товара
    $stmt = $pdo->prepare("UPDATE products SET description = ?, image_url = ?, custom_html = ?, custom_css = ?, custom_js = ? WHERE id = ?");
    $stmt->execute([$updated_data, $image_url, $default_html, $default_css, $default_js, $product_id]);
    
    // Перенаправляем с сообщением о модерации
    header("Location: edit_product.php?id=" . $product_id . "&moderation=pending");
    exit;
}

// После обработки формы выводим HTML
if (!isLoggedIn()) header('Location: login.php');
$user = getCurrentUser($pdo);

include("header.php");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Добавить товар</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="add-product-wrapper">
<div class="add-product-form-container">
<h2>Добавление товара</h2>
<div class="subtitle">Заполните информацию о вашем товаре</div>
<form method="POST" action="" enctype="multipart/form-data" id="productForm">
<div class="form-group"><label>Название товара <span class="required">*</span></label><input type="text" name="name" placeholder="Например: Супер-игра 2024" required></div>
<div class="form-group"><label>Краткое описание <span style="font-size: 12px; color: #888;">(для карточки товара)</span></label><textarea name="short_description" rows="2" placeholder="Кратко о товаре, что выделяется..."></textarea></div>
<div class="form-group"><label>Тип оплаты <span class="required">*</span></label><div class="price-options"><label class="price-option"><input type="radio" name="price_type" value="paid" checked><div class="price-card"><div class="price-icon">💰</div><div class="price-title">Платный</div><div class="price-desc">Фиксированная цена</div></div></label><label class="price-option"><input type="radio" name="price_type" value="free"><div class="price-card"><div class="price-icon">🎁</div><div class="price-title">Бесплатный</div><div class="price-desc">Скачивание бесплатно</div></div></label><label class="price-option"><input type="radio" name="price_type" value="donation"><div class="price-card"><div class="price-icon">💝</div><div class="price-title">Поддержка</div><div class="price-desc">Добровольное пожертвование</div></div></label></div></div>
<div class="form-group custom-price-input" id="price-input-group"><label>Цена (₽) <span class="required">*</span></label><input type="number" step="0.01" name="price" placeholder="0.00" id="priceInput"></div>
<div class="form-group custom-price-input" id="donation-input-group" style="display: none;"><label>Минимальная сумма пожертвования (₽)</label><input type="number" step="0.01" name="donation_min" placeholder="0.00" value="0"><small style="color: #888; font-size: 12px;">Оставьте 0, чтобы покупатель сам выбирал сумму</small></div>
<div class="form-group"><label>Полное описание</label><textarea name="full_description" rows="4" placeholder="Подробное описание товара, характеристики, инструкции..."></textarea></div>
<div class="form-group"><label>Платформа <span class="required">*</span></label><select name="platform" required><option value="Windows">🖥️ Windows</option><option value="macOS">🍎 macOS</option><option value="Linux">🐧 Linux</option><option value="Android">📱 Android</option><option value="iOS">📱 iOS</option><option value="Web">🌐 Web</option></select></div>
<div class="form-group"><label>Файл товара <span class="required">*</span></label><div class="file-upload-area" id="fileUploadArea"><div class="file-upload-icon">📦</div><div class="file-upload-text"><strong>Нажмите или перетащите файл</strong><br>Поддерживаемые форматы: .zip, .rar, .7z, .exe, .apk, .pdf, .dmg, .pkg, .deb</div><input type="file" name="product_file" id="productFile" style="display: none;" accept=".zip,.rar,.7z,.exe,.apk,.pdf,.dmg,.pkg,.deb" required></div><div id="selected-files"></div></div>
<div class="form-group"><label>Изображение товара</label><div class="file-upload-area" id="imageUploadArea" style="border-style: solid;"><div class="file-upload-icon">🖼️</div><div class="file-upload-text"><strong>Нажмите или перетащите изображение</strong><br>Поддерживаемые форматы: JPG, PNG, GIF, WEBP</div><input type="file" name="image" id="productImage" style="display: none;" accept="image/*"></div><div id="selected-image"></div></div>
<div class="info-note">💡 <strong>Примечание:</strong> После создания товара он отправится на модерацию. После одобрения администратором товар появится на главной странице.</div>
<button type="submit" class="btn-submit">Создать товар</button>
</form>
</div>
</div>

<script>
// Проверка на обязательный выбор файла
const productForm = document.getElementById('productForm');
const productFile = document.getElementById('productFile');
const fileUploadArea = document.getElementById('fileUploadArea');
const selectedFilesDiv = document.getElementById('selected-files');

function validateFile() {
    if (productFile.files.length === 0) {
        fileUploadArea.classList.add('required');
        return false;
    } else {
        fileUploadArea.classList.remove('required');
        fileUploadArea.classList.add('valid');
        return true;
    }
}

productForm.addEventListener('submit', function(e) {
    if (!validateFile()) {
        e.preventDefault();
        alert('❌ Пожалуйста, выберите файл товара для загрузки!');
        return false;
    }
});

fileUploadArea.addEventListener('click', () => productFile.click());
fileUploadArea.addEventListener('dragover', e => { e.preventDefault(); fileUploadArea.classList.add('dragover'); });
fileUploadArea.addEventListener('dragleave', () => fileUploadArea.classList.remove('dragover'));
fileUploadArea.addEventListener('drop', e => { e.preventDefault(); fileUploadArea.classList.remove('dragover'); if(e.dataTransfer.files.length) { productFile.files = e.dataTransfer.files; updateFileInfo(e.dataTransfer.files[0]); validateFile(); } });
productFile.addEventListener('change', e => { if(e.target.files.length) { updateFileInfo(e.target.files[0]); validateFile(); } });

function updateFileInfo(file) {
    const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
    const allowed = ['.zip', '.rar', '.7z', '.exe', '.apk', '.pdf', '.dmg', '.pkg', '.deb'];
    const ext = '.' + file.name.split('.').pop().toLowerCase();
    selectedFilesDiv.innerHTML = allowed.includes(ext) ? `<span style="color: #27ae60;">✅ ${file.name} (${sizeMB} MB)</span>` : `<span style="color: #e74c3c;">⚠️ Неподдерживаемый формат: ${file.name}</span>`;
}

const priceTypeRadios = document.querySelectorAll('input[name="price_type"]');
const priceInputGroup = document.getElementById('price-input-group');
const donationInputGroup = document.getElementById('donation-input-group');
const priceInput = document.getElementById('priceInput');

function updatePriceFields() {
    const selected = document.querySelector('input[name="price_type"]:checked').value;
    if (selected === 'paid') { priceInputGroup.style.display = 'block'; donationInputGroup.style.display = 'none'; priceInput.required = true; } 
    else if (selected === 'free') { priceInputGroup.style.display = 'none'; donationInputGroup.style.display = 'none'; priceInput.required = false; priceInput.value = '0'; } 
    else if (selected === 'donation') { priceInputGroup.style.display = 'none'; donationInputGroup.style.display = 'block'; priceInput.required = false; priceInput.value = '0'; }
}
priceTypeRadios.forEach(radio => radio.addEventListener('change', updatePriceFields));
updatePriceFields();

const imageUploadArea = document.getElementById('imageUploadArea');
const productImage = document.getElementById('productImage');
const selectedImageDiv = document.getElementById('selected-image');

imageUploadArea.addEventListener('click', () => productImage.click());
imageUploadArea.addEventListener('dragover', e => { e.preventDefault(); imageUploadArea.classList.add('dragover'); });
imageUploadArea.addEventListener('dragleave', () => imageUploadArea.classList.remove('dragover'));
imageUploadArea.addEventListener('drop', e => { e.preventDefault(); imageUploadArea.classList.remove('dragover'); if(e.dataTransfer.files.length) { productImage.files = e.dataTransfer.files; updateImageInfo(e.dataTransfer.files[0]); } });
productImage.addEventListener('change', e => { if(e.target.files.length) updateImageInfo(e.target.files[0]); });

function updateImageInfo(file) {
    const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
    const preview = URL.createObjectURL(file);
    selectedImageDiv.innerHTML = `<div style="display:flex;align-items:center;gap:10px;margin-top:10px"><img src="${preview}" style="width:50px;height:50px;object-fit:cover;border-radius:8px"><span style="color:#27ae60">✅ ${file.name} (${sizeMB} MB)</span></div>`;
}
</script>
</body>
</html>