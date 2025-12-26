<?php
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

// Загружаем настройки из базы
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Обработка сохранения настроек
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    foreach ($_POST as $key => $value) {
        if ($key !== 'action' && strpos($key, 'setting_') === 0) {
            $setting_key = substr($key, 8);
            
            $stmt = $pdo->prepare("
                INSERT OR REPLACE INTO settings (setting_key, setting_value, updated_at) 
                VALUES (?, ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$setting_key, $value]);
        }
    }
    $message = "Настройки сохранены";
}

// Обработка изменения пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($current_password, $user['password_hash'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_password_hash, $_SESSION['user_id']]);
                $password_message = "Пароль успешно изменен";
                $password_message_type = "success";
            } else {
                $password_message = "Новый пароль должен быть не менее 6 символов";
                $password_message_type = "error";
            }
        } else {
            $password_message = "Новые пароли не совпадают";
            $password_message_type = "error";
        }
    } else {
        $password_message = "Текущий пароль неверен";
        $password_message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Настройки</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f7fafc;
            min-height: 100vh;
            color: #333;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logo h1 {
            color: #4a5568;
            font-size: 24px;
        }
        
        nav {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .nav-btn {
            padding: 10px 20px;
            border: none;
            background: #667eea;
            color: white;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .nav-btn:hover {
            background: #5a67d8;
            transform: translateY(-2px);
        }
        
        .content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
        }
        
        .settings-section {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
        }
        
        .section-title {
            color: #4a5568;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 500;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-success {
            background: #48bb78;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .message-success {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }
        
        .message-error {
            background: #fed7d7;
            color: #c53030;
            border: 1px solid #fc8181;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: #48bb78;
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">⚙️</div>
                <h1>Настройки системы</h1>
            </div>
            <nav>
                <a href="admin.php" class="nav-btn">Дашборд</a>
                <a href="admin_users.php" class="nav-btn">Пользователи</a>
                <a href="admin_appointments.php" class="nav-btn">Записи</a>
                <a href="admin_records.php" class="nav-btn">Мед. записи</a>
                <a href="admin_reports.php" class="nav-btn">Отчеты</a>
                <a href="admin_settings.php" class="nav-btn">Настройки</a>
                <a href="logout.php" class="nav-btn" style="background: #f56565;">Выход</a>
            </nav>
        </header>
        
        <div class="content">
            <?php if (isset($message)): ?>
                <div class="message message-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <div class="settings-grid">
                <!-- Общие настройки -->
                <div class="settings-section">
                    <h3 class="section-title">Общие настройки</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings">
                        
                        <div class="form-group">
                            <label for="setting_hospital_name">Название больницы</label>
                            <input type="text" id="setting_hospital_name" name="setting_hospital_name" 
                                   value="<?php echo htmlspecialchars($settings['hospital_name'] ?? 'Областная клиническая больница'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="setting_hospital_phone">Телефон больницы</label>
                            <input type="text" id="setting_hospital_phone" name="setting_hospital_phone" 
                                   value="<?php echo htmlspecialchars($settings['hospital_phone'] ?? '+7 (999) 000-00-00'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="setting_hospital_address">Адрес больницы</label>
                            <textarea id="setting_hospital_address" name="setting_hospital_address"><?php echo htmlspecialchars($settings['hospital_address'] ?? 'г. Москва, ул. Больничная, д. 1'); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="setting_working_hours">Часы работы</label>
                            <textarea id="setting_working_hours" name="setting_working_hours"><?php echo htmlspecialchars($settings['working_hours'] ?? 'Пн-Пт: 8:00-20:00\nСб-Вс: 9:00-18:00'); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-success">Сохранить настройки</button>
                    </form>
                </div>
                
                <!-- Настройки системы -->
                <div class="settings-section">
                    <h3 class="section-title">Настройки системы</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="save_settings">
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="setting_registration_enabled" value="1" 
                                       <?php echo ($settings['registration_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                Разрешить регистрацию новых пациентов
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="setting_email_notifications" value="1" 
                                       <?php echo ($settings['email_notifications'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                Уведомления по email
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label for="setting_records_per_page">Записей на странице</label>
                            <select id="setting_records_per_page" name="setting_records_per_page">
                                <option value="10" <?php echo ($settings['records_per_page'] ?? '20') == '10' ? 'selected' : ''; ?>>10</option>
                                <option value="20" <?php echo ($settings['records_per_page'] ?? '20') == '20' ? 'selected' : ''; ?>>20</option>
                                <option value="50" <?php echo ($settings['records_per_page'] ?? '20') == '50' ? 'selected' : ''; ?>>50</option>
                                <option value="100" <?php echo ($settings['records_per_page'] ?? '20') == '100' ? 'selected' : ''; ?>>100</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="setting_default_language">Язык по умолчанию</label>
                            <select id="setting_default_language" name="setting_default_language">
                                <option value="ru" <?php echo ($settings['default_language'] ?? 'ru') == 'ru' ? 'selected' : ''; ?>>Русский</option>
                                <option value="en" <?php echo ($settings['default_language'] ?? 'ru') == 'en' ? 'selected' : ''; ?>>English</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="setting_timezone">Часовой пояс</label>
                            <select id="setting_timezone" name="setting_timezone">
                                <option value="Europe/Moscow" <?php echo ($settings['timezone'] ?? 'Europe/Moscow') == 'Europe/Moscow' ? 'selected' : ''; ?>>Москва (UTC+3)</option>
                                <option value="Europe/London" <?php echo ($settings['timezone'] ?? 'Europe/Moscow') == 'Europe/London' ? 'selected' : ''; ?>>Лондон (UTC+0)</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-success">Сохранить настройки</button>
                    </form>
                </div>
                
                <!-- Смена пароля -->
                <div class="settings-section">
                    <h3 class="section-title">Смена пароля</h3>
                    
                    <?php if (isset($password_message)): ?>
                        <div class="message message-<?php echo $password_message_type; ?>">
                            <?php echo $password_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label for="current_password">Текущий пароль</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">Новый пароль</label>
                            <input type="password" id="new_password" name="new_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Подтвердите новый пароль</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Сменить пароль</button>
                    </form>
                </div>
                
                <!-- Резервное копирование -->
                <div class="settings-section">
                    <h3 class="section-title">Резервное копирование</h3>
                    
                    <div class="form-group">
                        <label>Последнее резервное копирование:</label>
                        <p style="color: #718096; margin-top: 5px;">
                            <?php 
                            $last_backup = $settings['last_backup'] ?? 'Никогда';
                            echo $last_backup == 'Никогда' ? 'Никогда' : date('d.m.Y H:i', strtotime($last_backup));
                            ?>
                        </p>
                    </div>
                    
                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                        <button class="btn btn-primary" onclick="createBackup()">Создать резервную копию</button>
                        <button class="btn btn-success" onclick="restoreBackup()">Восстановить из копии</button>
                    </div>
                    
                    <div class="form-group" style="margin-top: 20px;">
                        <label for="backup_file">Загрузить файл резервной копии</label>
                        <input type="file" id="backup_file" name="backup_file" accept=".db,.sql,.backup">
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function createBackup() {
            if (confirm('Создать резервную копию базы данных?')) {
                // Здесь можно добавить AJAX запрос для создания резервной копии
                alert('Резервная копия создается...');
                // Пример AJAX запроса:
                fetch('backup.php', { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Резервная копия успешно создана!');
                            location.reload();
                        } else {
                            alert('Ошибка: ' + data.error);
                        }
                    })
                    .catch(error => {
                        alert('Ошибка при создании резервной копии');
                    });
            }
        }
        
        function restoreBackup() {
            if (confirm('Восстановить базу данных из резервной копии?')) {
                // Здесь можно добавить логику восстановления
                alert('Восстановление из резервной копии...');
            }
        }
        
        // Валидация пароля
        document.querySelector('form[action*="change_password"]')?.addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword.length < 6) {
                e.preventDefault();
                alert('Новый пароль должен быть не менее 6 символов');
                return false;
            }
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Новые пароли не совпадают');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>