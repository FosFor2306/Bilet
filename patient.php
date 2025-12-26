<?php 
ob_start();
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
if (!isPatient()) {
    header('Location: index.php');
    exit();
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет пациента</title>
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
        
        .user-info {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .user-avatar {
            width: 100px;
            height: 100px;
            background: #667eea;
            border-radius: 50%;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .stat-card {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border-top: 4px solid #667eea;
        }
        
        .stat-card h3 {
            color: #4a5568;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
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
        
        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-scheduled {
            background: #bee3f8;
            color: #2c5282;
        }
        
        .status-completed {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .status-cancelled {
            background: #fed7d7;
            color: #c53030;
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
        
        .btn {
            padding: 8px 16px;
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
                <div style="font-size: 32px; color: #667eea;">🏥</div>
                <h1>Личный кабинет пациента</h1>
            </div>
            <nav>
                <a href="index.php" class="nav-btn">Главная</a>
                <a href="logout.php" class="nav-btn">Выход</a>
            </nav>
        </header>
        
        <main>
            <div class="sidebar">
                <div class="user-info">
                    <div class="user-avatar">👤</div>
                    <h2><?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
                    <p>Пациент</p>
                </div>
                
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="patient.php" class="nav-btn">Обзор</a>
                    <a href="appointments.php" class="nav-btn">Мои записи</a>
                    <a href="new_appointment.php" class="nav-btn">Записаться на прием</a>
                    <a href="records.php" class="nav-btn">Медицинские записи</a>
                    <a href="profile.php" class="nav-btn">Мой профиль</a>
                </div>
            </div>
            
            <div class="content">
                <h2 class="section-title">Обзор</h2>
                
                <div class="stats-cards">
                    <?php
                    // Получаем статистику для пациента
                    $patient_id = $_SESSION['user_id'];
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
                    $stmt->execute([$patient_id]);
                    $total_appointments = $stmt->fetchColumn();
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'scheduled'");
                    $stmt->execute([$patient_id]);
                    $scheduled = $stmt->fetchColumn();
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM medical_records WHERE patient_id = ?");
                    $stmt->execute([$patient_id]);
                    $total_records = $stmt->fetchColumn();
                    ?>
                    
                    <div class="stat-card">
                        <h3>Всего записей</h3>
                        <div class="number"><?php echo $total_appointments; ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <h3>Предстоящие записи</h3>
                        <div class="number"><?php echo $scheduled; ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <h3>Медицинских записей</h3>
                        <div class="number"><?php echo $total_records; ?></div>
                    </div>
                </div>
                
                <h2 class="section-title" style="margin-top: 40px;">Ближайшие записи</h2>
                
                <?php
                $stmt = $pdo->prepare("
                    SELECT * FROM appointments 
                    WHERE patient_id = ? AND appointment_date >= DATE('now') 
                    AND status = 'scheduled'
                    ORDER BY appointment_date, appointment_time 
                    LIMIT 5
                ");
                $stmt->execute([$patient_id]);
                $appointments = $stmt->fetchAll();
                ?>
                
                <?php if (empty($appointments)): ?>
                    <p>У вас нет предстоящих записей. <a href="new_appointment.php">Записаться на прием</a></p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Время</th>
                                <th>Врач</th>
                                <th>Отделение</th>
                                <th>Симптомы</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td><?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?></td>
                                    <td><?php echo date('H:i', strtotime($appointment['appointment_time'])); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appointment['department']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($appointment['symptoms'] ?? '', 0, 50)) . '...'; ?></td>
                                    <td><span class="status status-scheduled">Запланировано</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
                
                <h2 class="section-title" style="margin-top: 40px;">Последние медицинские записи</h2>
                
                <?php
                $stmt = $pdo->prepare("
                    SELECT * FROM medical_records 
                    WHERE patient_id = ? 
                    ORDER BY record_date DESC 
                    LIMIT 3
                ");
                $stmt->execute([$patient_id]);
                $records = $stmt->fetchAll();
                ?>
                
                <?php if (empty($records)): ?>
                    <p>Медицинские записи отсутствуют.</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Врач</th>
                                <th>Диагноз</th>
                                <th>Лечение</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): ?>
                                <tr>
                                    <td><?php echo date('d.m.Y', strtotime($record['record_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($record['doctor_name']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($record['diagnosis'] ?? '', 0, 50)) . '...'; ?></td>
                                    <td><?php echo htmlspecialchars(substr($record['treatment'] ?? '', 0, 50)) . '...'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <script>
        // Простой скрипт для обновления данных каждые 60 секунд
        setInterval(function() {
            // Можно добавить AJAX запрос для обновления данных
            console.log('Обновление данных...');
        }, 60000);
    </script>
</body>
</html>