<?php
    require_once 'db.php';
    if (!isLoggedIn()) header('Location: login.php');
    $product_id = $_GET['id'] ?? 0;
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND user_id = ?");
    $stmt->execute([$product_id, $_SESSION['user_id']]);
    $product = $stmt->fetch();
    if (!$product) die("Товар не найден или нет прав");

    $product_dir = 'uploads/product_' . $product_id . '/';
    $images_dir = $product_dir . 'images/';
    $file_dir = $product_dir . 'file/';

    if (!is_dir($images_dir)) mkdir($images_dir, 0777, true);
    if (!is_dir($file_dir)) mkdir($file_dir, 0777, true);

    // Получаем данные товара
    $data = json_decode($product['description'], true);
    $file_path = $data['file_path'] ?? '';
    $file_name = $data['file_name'] ?? '';

    // Получаем сохраненные стили (если есть)
    $saved_html = $product['custom_html'] ?? '';
    $saved_css = $product['custom_css'] ?? '';
    $saved_js = $product['custom_js'] ?? '';

    // Если нет сохраненного HTML, используем шаблон
   if (empty($saved_html)) {
   if (empty($saved_html)) {
    $saved_html = '
<div class="product-page" style="max-width: 1200px; margin: 0 auto; padding: 40px 20px; font-family: system-ui, -apple-system, sans-serif; display: flex; gap: 40px; flex-wrap: wrap; align-items: flex-start;">

    <!-- Левая часть: информация о товаре -->
    <div class="product-info" style="flex: 1; min-width: 300px;">
        <h1 style="font-size: 36px; margin: 0 0 10px 0; font-weight: bold; color: #000;">' . htmlspecialchars($product['name']) . '</h1>
        
        <div class="version" style="color: #666; font-size: 14px; margin-bottom: 20px;">Версия 1.0.0</div>
        
        <div class="download-bar" style="display: flex; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;">
            <div class="file-info" style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap; font-size: 14px; color: #333;">
                <button class="download-btn" 
                        data-file="' . htmlspecialchars($file_path) . '" 
                        data-filename="' . htmlspecialchars($file_name) . '"
                        style="background: #fff; border: 1px solid #333; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: bold; transition: 0.2s;">⬇ Download</button>
                <span style="font-weight: 500;">' . ($file_name ?: 'product.zip') . '</span>
                <span style="color: #888;">' . (file_exists($file_path) ? round(filesize($file_path) / 1048576, 1) : '0') . ' MB</span>
                <span>PC</span>
            </div>
        </div>
        
        <div class="info-section" style="margin-bottom: 20px;">
            <button class="info-toggle" style="background: none; border: 1px solid #ccc; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 500; transition: 0.2s;">
                ▼ Подробное описание
            </button>
            <div class="info-content" style="display: none; margin-top: 15px; padding: 15px; border: 1px solid #eee; border-radius: 8px; background: #f9f9f9; color: #333; line-height: 1.6;">
                ' . nl2br(htmlspecialchars($data['full_description'] ?? 'Здесь будет подробное описание вашего товара или игры.')) . '
            </div>
        </div>
    </div>

    <!-- Правая часть: изображение -->
    <div class="product-image" style="flex: 0 0 400px; max-width: 100%;">
        <img src="' . ($product['image_url'] ?: 'https://via.placeholder.com/400x600/eee/333?text=Изображение+товара') . '" 
             alt="Изображение товара" 
             style="width: 100%; height: auto; display: block; object-fit: contain;">
    </div>

</div>';
    
    $saved_css = '
.product-page { font-family: system-ui, -apple-system, sans-serif; }
.product-info h1 { font-size: 36px; margin: 0 0 10px 0; font-weight: bold; }
.version { color: #666; font-size: 14px; margin-bottom: 20px; }
.download-btn:hover { background: #f0f0f0 !important; }
.info-toggle:hover { background: #f5f5f5 !important; }
.info-content { display: none; }
';

    $saved_js = '
(function() {
    // Аккордеон для описания
    const toggleBtn = document.querySelector(".info-toggle");
    const infoContent = document.querySelector(".info-content");
    if (toggleBtn && infoContent) {
        toggleBtn.addEventListener("click", function() {
            if (infoContent.style.display === "none" || infoContent.style.display === "") {
                infoContent.style.display = "block";
                toggleBtn.innerHTML = "▲ Скрыть описание";
            } else {
                infoContent.style.display = "none";
                toggleBtn.innerHTML = "▼ Подробное описание";
            }
        });
    }

    // Скачивание файла
    const downloadBtn = document.querySelector(".download-btn");
    if (downloadBtn) {
        downloadBtn.addEventListener("click", function(e) {
            e.preventDefault();
            const filePath = this.getAttribute("data-file");
            const fileName = this.getAttribute("data-filename");
            if (filePath && filePath !== "") {
                const link = document.createElement("a");
                link.href = filePath;
                link.download = fileName || "download";
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } else {
                alert("Файл не загружен! Продавец еще не добавил файл для скачивания.");
            }
        });
    }
})();
';
}
}

    // Если нет сохраненного CSS, используем стандартный
    if (empty($saved_css)) {
        $saved_css = '
.product-page { font-family: system-ui, sans-serif; }
.download-btn:hover { transform: scale(1.02); background: #f0f0f0; }
';
    }

    // Если нет сохраненного JS, используем стандартный
    if (empty($saved_js)) {
        $saved_js = '
(function() {
    const downloadBtn = document.querySelector(".download-btn");
    if (downloadBtn) {
        downloadBtn.addEventListener("click", function(e) {
            e.preventDefault();
            const filePath = this.getAttribute("data-file");
            const fileName = this.getAttribute("data-filename");
            if (filePath && filePath !== "") {
                const link = document.createElement("a");
                link.href = filePath;
                link.download = fileName || "download";
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } else {
                alert("Файл не загружен!");
            }
        });
    }
})();
';

    }
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>🎨 Визуальный редактор — <?= htmlspecialchars($product['name']) ?></title>
    <link rel="stylesheet" href="https://unpkg.com/grapesjs/dist/css/grapes.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/editStyle.css">

   </head>
    <body>
        <?php if (isset($_GET['moderation']) && $_GET['moderation'] === 'pending'): ?>
        <div style="background: rgba(243, 156, 18, 0.2); border: 1px solid #f39c12; padding: 15px; margin: 20px; border-radius: 8px; text-align: center; position: fixed; top: 70px; left: 50%; transform: translateX(-50%); z-index: 10001; width: 80%; max-width: 500px;">
            ⏳ Ваш товар отправлен на модерацию. Он станет доступен после проверки администратором.
            <button onclick="this.parentElement.remove()" style="background: none; border: none; color: #f39c12; cursor: pointer; margin-left: 10px;">✕</button>
        </div>
    <?php endif; ?>

    <?php if ($product['status'] === 'rejected' && $product['moderation_comment']): ?>
        <div style="background: rgba(231, 76, 60, 0.2); border: 1px solid #e74c3c; padding: 15px; margin: 20px; border-radius: 8px; text-align: center; position: fixed; top: 70px; left: 50%; transform: translateX(-50%); z-index: 10001; width: 80%; max-width: 500px;">
            ❌ Товар был отклонен. Причина: <?= htmlspecialchars($product['moderation_comment']) ?>
            <button onclick="this.parentElement.remove()" style="background: none; border: none; color: #e74c3c; cursor: pointer; margin-left: 10px;">✕</button>
        </div>
    <?php endif; ?>
    
    <div class="editor-toolbar">
                 <h2><a href="index.php"><img src="img/Вариант лого 2.png" alt=""></a></h2>
        <div class="toolbar-buttons">
            <a href="product.php?id=<?= $product_id ?>" class="btn-back">Открыть страницу</a>
            <button id="previewBtn" class="btn-preview">Предпросмотр</button>
            <button id="saveBtn" class="btn-save">Сохранить</button>
        </div>
    </div>
    <div id="gjs"></div>

    <script src="https://unpkg.com/grapesjs"></script>
    <script>
    const productId = <?= $product_id ?>;
    let productStatus = '<?= $product['status'] ?>';
    let editor;
    let isSaving = false;
    
    // Сохраненные данные из БД
    let savedHtml = <?= json_encode($saved_html) ?>;
    let savedCss = <?= json_encode($saved_css) ?>;
    let savedJs = <?= json_encode($saved_js) ?>;

    console.log('Загруженные данные:');
    console.log('HTML длина:', savedHtml ? savedHtml.length : 0);
    console.log('CSS длина:', savedCss ? savedCss.length : 0);
    console.log('JS длина:', savedJs ? savedJs.length : 0);

    // Функция для показа уведомления
    function showNotification(message, isError = false) {
        const existingNotification = document.querySelector('.save-notification');
        if (existingNotification) {
            existingNotification.remove();
        }
        
        const notification = document.createElement('div');
        notification.className = 'save-notification';
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: ${isError ? 'rgba(231, 76, 60, 0.9)' : 'rgba(39, 174, 96, 0.9)'};
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            z-index: 10001;
            font-size: 14px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            border: 1px solid ${isError ? '#e74c3c' : '#27ae60'};
        `;
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 2500);
    }

   async function saveDesign() {
    if (isSaving) return;
    isSaving = true;
    showNotification('💾 Сохранение...', false);
    
    try {
        const html = editor.getHtml();
        const css = editor.getCss();
        const js = savedJs;
        
        const response = await fetch(`api.php?action=save_design&id=${productId}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ html, css, js })
        });
        
        const result = await response.json();
        if (result.success) {
            showNotification('✅ Дизайн сохранён', false);
            savedHtml = html;
            savedCss = css;
            
            // НЕ ПЕРЕЗАГРУЖАЕМ СТРАНИЦУ, а просто обновляем статус в памяти
            if (productStatus === 'approved' || productStatus === 'rejected') {
                showNotification('⏳ Товар отправлен на модерацию', false);
                // Обновляем статус в переменной
                productStatus = 'pending';
                // Показываем уведомление о модерации (не перезагружая страницу)
                showModerationNotification();
            }
        } else {
            showNotification('❌ Ошибка: ' + (result.error || 'Неизвестная ошибка'), true);
        }
    } catch (error) {
        console.error('Save error:', error);
        showNotification('❌ Ошибка соединения: ' + error.message, true);
    } finally {
        isSaving = false;
    }
}

// Функция для показа уведомления о модерации без перезагрузки
function showModerationNotification() {
    // Удаляем старое уведомление, если есть
    const oldNotification = document.querySelector('.moderation-notification');
    if (oldNotification) oldNotification.remove();
    
    const notification = document.createElement('div');
    notification.className = 'moderation-notification';
    notification.style.cssText = `
        position: fixed;
        top: 70px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 10001;
        width: 80%;
        max-width: 500px;
        background: rgba(243, 156, 18, 0.2);
        border: 1px solid #f39c12;
        padding: 15px;
        border-radius: 8px;
        text-align: center;
    `;
    notification.innerHTML = `
        ⏳ Изменения сохранены! Товар отправлен на модерацию.
        <button onclick="this.parentElement.remove()" style="background: none; border: none; color: #f39c12; cursor: pointer; margin-left: 10px;">✕</button>
    `;
    document.body.appendChild(notification);
    
    // Автоматически скрываем через 5 секунд
    setTimeout(() => {
        if (notification) notification.remove();
    }, 5000);
}
    function showFloatingNotification(message, type) {
        const notification = document.createElement('div');
        notification.textContent = message;
        notification.style.cssText = `position: fixed; top: 80px; right: 20px; background: ${type === 'success' ? '#27ae60' : '#e74c3c'}; color: white; padding: 12px 24px; border-radius: 12px; z-index: 20001; animation: slideIn 0.3s ease; box-shadow: 0 4px 15px rgba(0,0,0,0.2); font-weight: bold;`;
        document.body.appendChild(notification);
        setTimeout(() => { notification.style.animation = 'slideOut 0.3s ease'; setTimeout(() => notification.remove(), 300); }, 2500);
    }

    async function uploadImage(file) {
        const formData = new FormData();
        formData.append('image', file);
        formData.append('product_id', productId);
        const response = await fetch('upload_image.php', { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) return result.url;
        throw new Error(result.error);
    }

    function showImageUploadDialog() {
        const overlay = document.createElement('div');
        overlay.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.7); z-index: 20000; display: flex; align-items: center; justify-content: center;';
        overlay.innerHTML = `<div style="background: #1a1a2e; padding: 30px; border-radius: 16px; width: 400px; text-align: center; border: 1px solid #f39c12;"><h3 style="color: #f39c12;">🖼️ Загрузить изображение</h3><input type="file" id="imageUploadInput" accept="image/*" style="margin: 15px 0; padding: 10px; width: 100%; background: #2a2a3e; border: 1px solid #3a3a4e; border-radius: 8px; color: #e0e0e0;"><div style="margin-top: 20px;"><button id="uploadConfirmBtn" style="background: #f39c12; color: #121212; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: bold;">Загрузить</button><button id="uploadCancelBtn" style="background: #2a2a3e; color: #e0e0e0; border: 1px solid #3a3a4e; padding: 10px 20px; border-radius: 8px; margin-left: 10px; cursor: pointer;">Отмена</button></div></div>`;
        document.body.appendChild(overlay);
        
        const fileInput = overlay.querySelector('#imageUploadInput');
        const confirmBtn = overlay.querySelector('#uploadConfirmBtn');
        confirmBtn.onclick = async () => {
            const file = fileInput.files[0];
            if (!file) return showFloatingNotification('Выберите файл', 'error');
            confirmBtn.disabled = true; confirmBtn.textContent = 'Загрузка...';
            try {
                const imageUrl = await uploadImage(file);
                editor.addComponents(`<img src="${imageUrl}" style="max-width: 100%; border-radius: 12px; margin: 10px 0;" alt="Изображение">`);
                showFloatingNotification('Изображение загружено!', 'success');
                overlay.remove();
            } catch (error) {
                showFloatingNotification('Ошибка загрузки: ' + error.message, 'error');
                confirmBtn.disabled = false; confirmBtn.textContent = 'Загрузить';
            }
        };
        overlay.querySelector('#uploadCancelBtn').onclick = () => overlay.remove();
    }

    // Инициализация редактора
    editor = grapesjs.init({
        container: '#gjs',
        height: 'calc(100vh - 80px)',
        storageManager: { type: 'none' },
        undoManager: true,
        allowScripts: true,
        allowStyle: true,
        avoidInlineStyle: false,
        canvas: {
            styles: [
                'img { max-width: 100%; }',
                'body { margin: 0; padding: 20px; background: #0d1117; }'
            ]
        },
        blockManager: { 
            appendTo: '#blocks-panel-container', 
            blocks: [] 
        },
        styleManager: {
            sectors: [
                { name: 'Размеры', open: true, properties: ['width', 'height', 'max-width', 'min-height', 'margin', 'padding'] },
                { 
                    name: 'Фон', open: true, properties: [
                        { name: 'Цвет фона', property: 'background-color', type: 'color' },
                        { name: 'Размер фона', property: 'background-size', type: 'select', defaults: 'cover', options: [{id:'cover',label:'Cover'},{id:'contain',label:'Contain'},{id:'auto',label:'Auto'}] }
                    ]
                },
                { name: 'Текст', open: false, properties: ['color', 'font-size', 'font-family', 'font-weight', 'text-align', 'line-height'] },
                { name: 'Рамка', open: false, properties: ['border-radius', 'border-width', 'border-style', 'border-color'] },
                { name: 'Позиционирование', open: false, properties: ['display', 'flex-direction', 'justify-content', 'align-items', 'gap'] }
            ]
        },
        deviceManager: {
            devices: [
                { name: '💻 Компьютер', width: '' },
                { name: '📱 Планшет', width: '768px', widthMedia: '768px'},
                { name: '📲 Телефон', width: '425px', widthMedia: '425px' }
            ]
        }
    });

    // ЗАГРУЗКА СОХРАНЕННЫХ ДАННЫХ
    editor.on('load', function() {
        console.log('Editor loaded, loading saved data...');
        setTimeout(function() {
            try {
                if (savedHtml && savedHtml.trim() && savedHtml !== 'null') {
                    console.log('Setting HTML...');
                    editor.setComponents(savedHtml);
                }
                if (savedCss && savedCss.trim() && savedCss !== 'null') {
                    console.log('Setting CSS...');
                    editor.setStyle(savedCss);
                }
                // Обновляем canvas
                setTimeout(function() {
                    editor.refresh();
                    console.log('Canvas refreshed');
                }, 100);
            } catch(e) {
                console.error('Load error:', e);
            }
        }, 300);
    });

    // Если редактор уже загружен (запасной вариант)
    setTimeout(function() {
        if (editor && editor.getModel) {
            try {
                if (savedHtml && savedHtml.trim() && savedHtml !== 'null') {
                    console.log('Fallback: Setting HTML...');
                    editor.setComponents(savedHtml);
                }
                if (savedCss && savedCss.trim() && savedCss !== 'null') {
                    console.log('Fallback: Setting CSS...');
                    editor.setStyle(savedCss);
                }
                editor.refresh();
            } catch(e) {
                console.error('Fallback load error:', e);
            }
        }
    }, 1000);

    // Инициализация панели блоков
    function initBlocksPanel() {
        const blocksPanel = document.createElement('div');
        blocksPanel.id = 'custom-blocks-panel';
        blocksPanel.className = 'custom-blocks-panel';
        blocksPanel.innerHTML = `
            <div style="margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #f39c12;">
                <h3 style="margin: 0; color: #f39c12; display: flex; align-items: center; gap: 8px;">
                    <span>🧩</span> Блоки для добавления
                </h3>
                <p style="margin: 5px 0 0 0; font-size: 12px; color: #888;">Нажмите на блок, чтобы добавить</p>
            </div>
            <div id="blocks-container" style="display: flex; flex-direction: column; gap: 15px;"></div>
        `;
        document.body.appendChild(blocksPanel);
        
        const toggleButton = document.createElement('div');
        toggleButton.id = 'panel-toggle-btn';
        toggleButton.className = 'panel-toggle';
        toggleButton.innerHTML = '▶';
        document.body.appendChild(toggleButton);
        
        const customBlocks = [
            { category: '📝 Текст', label: 'Текстовый блок', icon: '📝', content: '<div style="padding: 20px; border-radius: 12px; margin: 10px; text-align: left;"><p style="margin: 0; color: #e0e0e0;">Ваш текст. Кликните дважды для редактирования</p></div>' },
            { category: '📌 Заголовки', label: 'Заголовок H1', icon: '📌', content: '<h1 style="font-size: 36px; margin: 20px 0; font-weight: bold; text-align: left; color: #f39c12;">Заголовок страницы</h1>' },
            { category: '📌 Заголовки', label: 'Заголовок H2', icon: '📌', content: '<h2 style="font-size: 28px; margin: 15px 0; font-weight: bold; text-align: left; color: #f39c12;">Подзаголовок</h2>' },
            { category: '🖼️ Медиа', label: 'Изображение', icon: '🖼️', content: '<img src="https://via.placeholder.com/600x400/2a2a3e/f39c12?text=Изображение" style="max-width: 100%; border-radius: 12px; margin: 10px 0; display: block;">' },
            { category: '📦 Контейнеры', label: 'Простой контейнер', icon: '📦', content: '<div style="padding: 30px;"></div>' },
            { category: '📊 Структура', label: '2 колонки', icon: '📊', content: '<div style="display: flex; gap: 20px; margin: 10px; flex-wrap: wrap;"><div style="flex: 1; min-width: 200px; padding: 20px; background: #2a2a3e; border-radius: 12px; text-align: center; border: 1px solid #3a3a4e; color: #e0e0e0;">Колонка 1</div><div style="flex: 1; min-width: 200px; padding: 20px; background: #2a2a3e; border-radius: 12px; text-align: center; border: 1px solid #3a3a4e; color: #e0e0e0;">Колонка 2</div></div>' },
            { category: '✨ Интерактив', label: 'Скрываемый блок', icon: '✨', content: '<div style="margin: 15px;"><button class="toggle-info-btn" style="background: none; border: 1px solid #f39c12; color: #f39c12; padding: 10px 24px; border-radius: 30px; cursor: pointer;">▼ Показать информацию ▼</button><div class="toggle-info-content" style="display: none; margin-top: 15px; padding: 15px; background: #2a2a3e; border-radius: 12px; border: 1px solid #3a3a4e; color: #e0e0e0;"><p>Скрытый контент, который появляется при нажатии на кнопку</p></div><script>(function(){ var btn = document.querySelector(".toggle-info-btn"); var content = document.querySelector(".toggle-info-content"); if(btn && content){ btn.onclick = function(){ if(content.style.display === "none"){ content.style.display = "block"; btn.innerHTML = "▲ Скрыть информацию ▲"; } else { content.style.display = "none"; btn.innerHTML = "▼ Показать информацию ▼"; } }; } })();<\/script></div>' }
        ];
        
        const groupedBlocks = {};
        customBlocks.forEach(b => {
            if (!groupedBlocks[b.category]) groupedBlocks[b.category] = [];
            groupedBlocks[b.category].push(b);
        });
        
        const container = document.getElementById('blocks-container');
        for (const [cat, blocks] of Object.entries(groupedBlocks)) {
            const categoryDiv = document.createElement('div');
            categoryDiv.style.marginBottom = '20px';
            categoryDiv.innerHTML = `
                <div style="font-weight: bold; color: #f39c12; margin-bottom: 10px; font-size: 13px; padding-left: 5px;">${cat}</div>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px;">
                    ${blocks.map(b => `
                        <div class="custom-block-item" data-content='${JSON.stringify(b.content).replace(/'/g, "&#39;")}'>
                            <div style="font-size: 24px;">${b.icon}</div>
                            <div style="font-size: 11px; margin-top: 5px; color: #e0e0e0;">${b.label}</div>
                        </div>
                    `).join('')}
                </div>
            `;
            container.appendChild(categoryDiv);
        }
        
        document.querySelectorAll('.custom-block-item').forEach(el => {
            el.addEventListener('click', () => {
                try {
                    const content = JSON.parse(el.getAttribute('data-content'));
                    editor.addComponents(content);
                    showFloatingNotification('✅ Блок добавлен!', 'success');
                } catch(e) {
                    console.error('Block add error:', e);
                    showFloatingNotification('Ошибка добавления блока', 'error');
                }
            });
        });
        
        let panelVisible = true;
        toggleButton.addEventListener('click', () => {
            if (panelVisible) {
                blocksPanel.classList.add('hidden');
                toggleButton.classList.add('hidden');
                toggleButton.innerHTML = '◀';
            } else {
                blocksPanel.classList.remove('hidden');
                toggleButton.classList.remove('hidden');
                toggleButton.innerHTML = '▶';
            }
            panelVisible = !panelVisible;
        });
    }

    setTimeout(() => {
        initBlocksPanel();
    }, 500);

    document.getElementById('previewBtn')?.addEventListener('click', () => editor.runCommand('preview'));
    document.getElementById('saveBtn')?.addEventListener('click', () => saveDesign());

    // Добавляем стили для анимаций
    const styleSheet = document.createElement('style');
    styleSheet.textContent = `
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
    `;
    document.head.appendChild(styleSheet);
    </script>
    </body>
    </html>