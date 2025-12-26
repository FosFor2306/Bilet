<?php
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
if (!isPatient()) {
    header('Location: index.php');
    exit();
}

$patient_id = $_SESSION['user_id'];

// Получаем данные пациента
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();

// Обработка обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $full_name = $_POST['full_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $insurance_number = $_POST['insurance_number'] ?? '';
    
    $stmt = $pdo->prepare("
        UPDATE users 
        SET full_name = ?, phone = ?, address = ?, birth_date = ?, insurance_number = ? 
        WHERE id = ?
    ");
    $stmt->execute([$full_name, $phone, $address, $birth_date, $insurance_number, $patient_id]);
    
    // Обновляем данные в сессии
    $_SESSION['full_name'] = $full_name;
    
    $message = "Профиль успешно обновлен";
}

// Обработка смены пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (password_verify($current_password, $patient['password_hash'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_password_hash, $patient_id]);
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
    <title>Мой профиль</title>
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
        
        .patient-container {
            max-width: 1200px;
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
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: #667eea;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
        }
        
        .profile-info {
            flex: 1;
        }
        
        .profile-name {
            font-size: 28px;
            color: #4a5568;
            margin-bottom: 10px;
        }
        
        .profile-role {
            color: #718096;
            margin-bottom: 15px;
        }
        
        .profile-email {
            color: #667eea;
            font-weight: 500;
        }
        
        .section-title {
            color: #4a5568;
            margin: 30px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }
        
        .form-section {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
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
        
        input, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        input:focus, textarea:focus {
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-card {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border-top: 4px solid #667eea;
        }
        
        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-card .label {
            color: #718096;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="patient-container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">👤</div>
                <h1>Мой профиль</h1>
            </div>
            <nav>
                <a href="patient.php" class="nav-btn">Обзор</a>
                <a href="appointments.php" class="nav-btn">Мои записи</a>
                <a href="new_appointment.php" class="nav-btn">Записаться на прием</a>
                <a href="records.php" class="nav-btn">Медицинские записи</a>
                <a href="profile.php" class="nav-btn">Мой профиль</a>
                <a href="logout.php" class="nav-btn" style="background: #f56565;">Выход</a>
            </nav>
        </header>
        
        <div class="content">
            <!-- Профиль -->
            <div class="profile-header">
                <div class="profile-avatar">👤</div>
                <div class="profile-info">
                    <div class="profile-name"><?php echo htmlspecialchars($patient['full_name']); ?></div>
                    <div class="profile-role">Пациент</div>
                    <div class="profile-email"><?php echo htmlspecialchars($patient['email']); ?></div>
                </div>
            </div>
            
            <?php if (isset($message)): ?>
                <div class="message message-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <!-- Статистика -->
            <h3 class="section-title">Моя статистика</h3>
            <?php
            // Получаем статистику пациента
// Пример правильного использования fetchColumn()
$total_appointments = $stmt->fetchColumn();
$scheduled_appointments = $stmt2->fetchColumn();
$total_records = $stmt3->fetchColumn();
            ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="number"><?php echo $total_appointments; ?></div>
                    <div class="label">Всего записей</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $scheduled_appointments; ?></div>
                    <div class="label">Предстоящие записи</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $total_records; ?></div>
                    <div class="label">Мед. записей</div>
                </div>
            </div>
            
            <!-- Формы -->
            <div class="form-grid">
                <!-- Обновление профиля -->
                <div class="form-section">
                    <h3 class="section-title">Личные данные</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label for="full_name">ФИО *</label>
                            <input type="text" id="full_name" name="full_name" 
                                   value="<?php echo htmlspecialchars($patient['full_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" value="<?php echo htmlspecialchars($patient['email']); ?>" disabled>
                            <small style="color: #718096; display: block; margin-top: 5px;">Email нельзя изменить</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Телефон</label>
                            <input type="tel" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($patient['phone']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="birth_date">Дата рождения</label>
                            <input type="date" id="birth_date" name="birth_date" 
                                   value="<?php echo $patient['birth_date']; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="insurance_number">Страховой номер</label>
                            <input type="text" id="insurance_number" name="insurance_number" 
                                   value="<?php echo htmlspecialchars($patient['insurance_number']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Адрес</label>
                            <textarea id="address" name="address"><?php echo htmlspecialchars($patient['address']); ?></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-success">Обновить профиль</button>
                    </form>
                </div>
                
                <!-- Смена пароля -->
                <div class="form-section">
                    <h3 class="section-title">Безопасность</h3>
                    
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
                            <small style="color: #718096; display: block; margin-top: 5px;">Минимум 6 символов</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Подтвердите новый пароль</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Сменить пароль</button>
                    </form>
                    
                    <!-- Дополнительные настройки -->
                    <div style="margin-top: 30px;">
                        <h4 style="color: #4a5568; margin-bottom: 15px;">Дополнительно</h4>
                        
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <a href="history.php" class="btn">История активности</a>
                            <a href="notifications.php" class="btn">Настройки уведомлений</a>
                            <a href="privacy.php" class="btn">Настройки приватности</a>
                            <button class="btn" style="background: #f56565; color: white;" onclick="return confirm('Удалить аккаунт?')">Удалить аккаунт</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Валидация форм
        document.querySelector('form[action*="update_profile"]')?.addEventListener('submit', function(e) {
            const fullName = document.getElementById('full_name').value;
            
            if (!fullName.trim()) {
                e.preventDefault();
                alert('Поле "ФИО" обязательно для заполнения');
                return false;
            }
            
            return true;
        });
        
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