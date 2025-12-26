<?php 
ob_start();
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .container {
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
            gap: 20px;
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
        }
        
        .nav-btn:hover {
            background: #5a67d8;
            transform: translateY(-2px);
        }
        
        main {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 20px;
        }
        
        .sidebar {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            height: fit-content;
        }
        
        .content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .dashboard-card {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            border-top: 4px solid;
        }
        
        .card-blue { border-color: #4299e1; }
        .card-green { border-color: #48bb78; }
        .card-purple { border-color: #9f7aea; }
        .card-red { border-color: #f56565; }
        
        .dashboard-card h3 {
            color: #4a5568;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .dashboard-card .number {
            font-size: 36px;
            font-weight: bold;
        }
        
        .card-blue .number { color: #4299e1; }
        .card-green .number { color: #48bb78; }
        .card-purple .number { color: #9f7aea; }
        .card-red .number { color: #f56565; }
        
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
        
        .action-btn {
            padding: 5px 10px;
            margin: 0 2px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-edit { background: #4299e1; color: white; }
        .btn-delete { background: #f56565; color: white; }
        .btn-view { background: #48bb78; color: white; }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
        }
        
        .tab {
            padding: 10px 20px;
            background: #e2e8f0;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .tab.active {
            background: #667eea;
            color: white;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .section-title {
            color: #4a5568;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn-add {
            padding: 10px 20px;
            background: #48bb78;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">👨‍⚕️</div>
                <h1>Панель администратора</h1>
            </div>
            <nav>
                <a href="index.php" class="nav-btn">Главная</a>
                <a href="logout.php" class="nav-btn">Выход</a>
            </nav>
        </header>
        
        <main>
            <div class="sidebar">
                <div class="user-info" style="text-align: center; margin-bottom: 30px;">
                    <div style="width: 80px; height: 80px; background: #667eea; border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; font-size: 32px; color: white;">👨‍⚕️</div>
                    <h2><?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
                    <p>Администратор</p>
                </div>
                
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="admin.php" class="nav-btn">Дашборд</a>
                    <a href="admin_users.php" class="nav-btn">Управление пользователями</a>
                    <a href="admin_appointments.php" class="nav-btn">Управление записями</a>
                    <a href="admin_records.php" class="nav-btn">Медицинские записи</a>
                    <a href="admin_reports.php" class="nav-btn">Отчеты</a>
                    <a href="admin_settings.php" class="nav-btn">Настройки</a>
                </div>
            </div>
            
            <div class="content">
                <h2 class="section-title">Обзор системы</h2>
                
                <?php
                // Получаем статистику
                $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
                $total_patients = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn();
                $total_appointments = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
                $today_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = DATE('now')")->fetchColumn();
                ?>
                
                <div class="dashboard-cards">
                    <div class="dashboard-card card-blue">
                        <h3>Всего пользователей</h3>
                        <div class="number"><?php echo $total_users; ?></div>
                    </div>
                    
                    <div class="dashboard-card card-green">
                        <h3>Пациентов</h3>
                        <div class="number"><?php echo $total_patients; ?></div>
                    </div>
                    
                    <div class="dashboard-card card-purple">
                        <h3>Всего записей</h3>
                        <div class="number"><?php echo $total_appointments; ?></div>
                    </div>
                    
                    <div class="dashboard-card card-red">
                        <h3>Записей сегодня</h3>
                        <div class="number"><?php echo $today_appointments; ?></div>
                    </div>
                </div>
                
                <div class="tabs">
                    <button class="tab active" onclick="switchTab('users')">Последние пользователи</button>
                    <button class="tab" onclick="switchTab('appointments')">Последние записи</button>
                    <button class="tab" onclick="switchTab('records')">Последние мед. записи</button>
                </div>
                
                <div id="users" class="tab-content active">
                    <h3>Последние зарегистрированные пользователи</h3>
                    <?php
                    $users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10")->fetchAll();
                    ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Имя</th>
                                <th>Email</th>
                                <th>Роль</th>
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
                                    <td><?php echo $user['role'] == 'admin' ? 'Админ' : 'Пациент'; ?></td>
                                    <td><?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <button class="action-btn btn-view">Просмотр</button>
                                        <button class="action-btn btn-edit">Изменить</button>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button class="action-btn btn-delete" onclick="deleteUser(<?php echo $user['id']; ?>)">Удалить</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div id="appointments" class="tab-content">
                    <h3>Последние записи на прием</h3>
                    <?php
                    $appointments = $pdo->query("
                        SELECT a.*, u.full_name as patient_name 
                        FROM appointments a 
                        JOIN users u ON a.patient_id = u.id 
                        ORDER BY a.created_at DESC 
                        LIMIT 10
                    ")->fetchAll();
                    ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Пациент</th>
                                <th>Врач</th>
                                <th>Дата</th>
                                <th>Время</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td><?php echo $appointment['id']; ?></td>
                                    <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                    <td><?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?></td>
                                    <td><?php echo date('H:i', strtotime($appointment['appointment_time'])); ?></td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        if ($appointment['status'] == 'scheduled') $status_class = 'status-scheduled';
                                        if ($appointment['status'] == 'completed') $status_class = 'status-completed';
                                        if ($appointment['status'] == 'cancelled') $status_class = 'status-cancelled';
                                        ?>
                                        <span class="status <?php echo $status_class; ?>">
                                            <?php echo $appointment['status'] == 'scheduled' ? 'Запланировано' : 
                                                   ($appointment['status'] == 'completed' ? 'Завершено' : 'Отменено'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="action-btn btn-view">Просмотр</button>
                                        <button class="action-btn btn-edit">Изменить</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div id="records" class="tab-content">
                    <h3>Последние медицинские записи</h3>
                    <?php
                    $records = $pdo->query("
                        SELECT mr.*, u.full_name as patient_name 
                        FROM medical_records mr 
                        JOIN users u ON mr.patient_id = u.id 
                        ORDER BY mr.created_at DESC 
                        LIMIT 10
                    ")->fetchAll();
                    ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Пациент</th>
                                <th>Дата</th>
                                <th>Врач</th>
                                <th>Диагноз</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): ?>
                                <tr>
                                    <td><?php echo $record['id']; ?></td>
                                    <td><?php echo htmlspecialchars($record['patient_name']); ?></td>
                                    <td><?php echo date('d.m.Y', strtotime($record['record_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['doctor_name']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($record['diagnosis'] ?? '', 0, 50)) . '...'; ?></td>
                                    <td>
                                        <button class="action-btn btn-view">Просмотр</button>
                                        <button class="action-btn btn-edit">Изменить</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        // Переключение вкладок
        function switchTab(tabName) {
            // Убираем активный класс со всех вкладок и контента
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Добавляем активный класс выбранной вкладке и контенту
            event.target.classList.add('active');
            document.getElementById(tabName).classList.add('active');
        }
        
        // Удаление пользователя
        function deleteUser(userId) {
            if (confirm('Вы уверены, что хотите удалить этого пользователя?')) {
                fetch('admin_delete_user.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ user_id: userId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Пользователь удален');
                        location.reload();
                    } else {
                        alert('Ошибка при удалении: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Произошла ошибка');
                });
            }
        }
        
        // Автоматическое обновление статистики каждые 30 секунд
        setInterval(() => {
            // Можно добавить AJAX запрос для обновления данных
            console.log('Обновление статистики...');
        }, 30000);
    </script>
</body>
</html>