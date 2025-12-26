<?php
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $user_id = $_POST['user_id'] ?? null;
        
        switch ($action) {
            case 'delete':
                if ($user_id && $user_id != $_SESSION['user_id']) {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $message = "Пользователь удален";
                }
                break;
                
            case 'toggle_status':
                if ($user_id) {
                    $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $message = "Статус пользователя изменен";
                }
                break;
                
            case 'change_role':
                $new_role = $_POST['role'] ?? null;
                if ($user_id && $new_role && $user_id != $_SESSION['user_id']) {
                    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->execute([$new_role, $user_id]);
                    $message = "Роль пользователя изменена";
                }
                break;
        }
    }
}

// Получаем список пользователей
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? 'all';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if ($role_filter != 'all') {
    $sql .= " AND role = ?";
    $params[] = $role_filter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление пользователями</title>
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
            margin-bottom: 20px;
        }
        
        .filters {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding: 20px;
            background: #f7fafc;
            border-radius: 10px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .filter-group label {
            font-size: 14px;
            color: #4a5568;
            font-weight: 500;
        }
        
        input, select {
            padding: 10px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            min-width: 200px;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            margin: 0 5px;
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
        
        .btn-danger {
            background: #f56565;
            color: white;
        }
        
        .btn-warning {
            background: #ed8936;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        th {
            background: #f7fafc;
            font-weight: 600;
            color: #4a5568;
        }
        
        tr:hover {
            background: #f7fafc;
        }
        
        .status-active {
            color: #48bb78;
            font-weight: 500;
        }
        
        .status-inactive {
            color: #f56565;
            font-weight: 500;
        }
        
        .role-admin {
            background: #667eea;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .role-patient {
            background: #48bb78;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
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
    </style>
</head>
<body>
    <div class="admin-container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">👨‍⚕️</div>
                <h1>Управление пользователями</h1>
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
            
            <h2>Управление пользователями</h2>
            
            <div class="filters">
                <form method="GET" action="" style="display: flex; gap: 20px; align-items: end;">
                    <div class="filter-group">
                        <label for="search">Поиск пользователей:</label>
                        <input type="text" id="search" name="search" placeholder="Имя, email или телефон..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="role">Фильтр по роли:</label>
                        <select id="role" name="role">
                            <option value="all" <?php echo $role_filter == 'all' ? 'selected' : ''; ?>>Все роли</option>
                            <option value="patient" <?php echo $role_filter == 'patient' ? 'selected' : ''; ?>>Пациенты</option>
                            <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Администраторы</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Применить фильтры</button>
                    <a href="admin_users.php" class="btn">Сбросить</a>
                </form>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ФИО</th>
                        <th>Email</th>
                        <th>Телефон</th>
                        <th>Роль</th>
                        <th>Статус</th>
                        <th>Дата регистрации</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone']); ?></td>
                            <td>
                                <span class="role-<?php echo $user['role']; ?>">
                                    <?php echo $user['role'] == 'admin' ? 'Админ' : 'Пациент'; ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                    <?php echo $user['is_active'] ? 'Активен' : 'Неактивен'; ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <!-- Смена роли -->
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="change_role">
                                            <select name="role" onchange="this.form.submit()" style="padding: 5px; font-size: 12px;">
                                                <option value="patient" <?php echo $user['role'] == 'patient' ? 'selected' : ''; ?>>Пациент</option>
                                                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Админ</option>
                                            </select>
                                        </form>
                                        
                                        <!-- Смена статуса -->
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <button type="submit" class="btn btn-warning">
                                                <?php echo $user['is_active'] ? 'Деактивировать' : 'Активировать'; ?>
                                            </button>
                                        </form>
                                        
                                        <!-- Удаление -->
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-danger" onclick="return confirm('Удалить пользователя?')">Удалить</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: #718096;">Текущий пользователь</span>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if (empty($users)): ?>
                <div style="text-align: center; padding: 40px; color: #718096;">
                    <p>Пользователи не найдены</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>