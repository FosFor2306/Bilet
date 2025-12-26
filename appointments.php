<?php
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
if (!isPatient()) {
    header('Location: index.php');
    exit();
}

$patient_id = $_SESSION['user_id'];

// Обработка отмены записи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_appointment') {
    $appointment_id = $_POST['appointment_id'] ?? null;
    if ($appointment_id) {
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND patient_id = ?");
        $stmt->execute([$appointment_id, $patient_id]);
        $message = "Запись отменена";
    }
}

// Получаем записи пациента
$appointments = $pdo->prepare("
    SELECT * FROM appointments 
    WHERE patient_id = ? 
    ORDER BY appointment_date DESC, appointment_time DESC
");
$appointments->execute([$patient_id]);
$appointments = $appointments->fetchAll();

// Получаем предстоящие записи
$upcoming_appointments = $pdo->prepare("
    SELECT * FROM appointments 
    WHERE patient_id = ? AND status = 'scheduled' AND appointment_date >= DATE('now')
    ORDER BY appointment_date, appointment_time
");
$upcoming_appointments->execute([$patient_id]);
$upcoming_appointments = $upcoming_appointments->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои записи</title>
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
        
        .section-title {
            color: #4a5568;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .appointment-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .appointment-card {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid;
        }
        
        .appointment-card.scheduled { border-color: #4299e1; }
        .appointment-card.completed { border-color: #48bb78; }
        .appointment-card.cancelled { border-color: #f56565; }
        
        .appointment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .appointment-date {
            font-size: 14px;
            color: #718096;
        }
        
        .status-badge {
            padding: 4px 12px;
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
        
        .appointment-details {
            margin-bottom: 15px;
        }
        
        .detail-item {
            margin-bottom: 8px;
            display: flex;
            gap: 10px;
        }
        
        .detail-label {
            font-weight: 500;
            color: #4a5568;
            min-width: 100px;
        }
        
        .detail-value {
            color: #718096;
        }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-danger {
            background: #f56565;
            color: white;
        }
        
        .btn-success {
            background: #48bb78;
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
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #718096;
        }
        
        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="patient-container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">📅</div>
                <h1>Мои записи на прием</h1>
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
            <?php if (isset($message)): ?>
                <div class="message message-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <h2 class="section-title">Ближайшие записи</h2>
            
            <?php if (empty($upcoming_appointments)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📅</div>
                    <p>У вас нет предстоящих записей</p>
                    <a href="new_appointment.php" class="btn btn-success" style="margin-top: 20px;">Записаться на прием</a>
                </div>
            <?php else: ?>
                <div class="appointment-cards">
                    <?php foreach ($upcoming_appointments as $appointment): ?>
                        <div class="appointment-card scheduled">
                            <div class="appointment-header">
                                <div class="appointment-date">
                                    <?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?> 
                                    в <?php echo date('H:i', strtotime($appointment['appointment_time'])); ?>
                                </div>
                                <span class="status-badge status-scheduled">Запланировано</span>
                            </div>
                            
                            <div class="appointment-details">
                                <div class="detail-item">
                                    <span class="detail-label">Врач:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($appointment['doctor_name']); ?></span>
                                </div>
                                
                                <div class="detail-item">
                                    <span class="detail-label">Отделение:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($appointment['department']); ?></span>
                                </div>
                                
                                <div class="detail-item">
                                    <span class="detail-label">Жалобы:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($appointment['symptoms']); ?></span>
                                </div>
                                
                                <?php if ($appointment['diagnosis']): ?>
                                    <div class="detail-item">
                                        <span class="detail-label">Диагноз:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($appointment['diagnosis']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($appointment['prescription']): ?>
                                    <div class="detail-item">
                                        <span class="detail-label">Назначения:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($appointment['prescription']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div style="display: flex; gap: 10px;">
                                <form method="POST" action="" style="flex: 1;">
                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                    <input type="hidden" name="action" value="cancel_appointment">
                                    <button type="submit" class="btn btn-danger" style="width: 100%;" onclick="return confirm('Отменить запись?')">Отменить запись</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <h2 class="section-title">История записей</h2>
            
            <?php if (empty($appointments)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <p>У вас еще нет записей</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Дата</th>
                            <th>Время</th>
                            <th>Врач</th>
                            <th>Отделение</th>
                            <th>Жалобы</th>
                            <th>Диагноз</th>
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
                                <td><?php echo htmlspecialchars(substr($appointment['symptoms'] ?? '', 0, 30)) . '...'; ?></td>
                                <td><?php echo htmlspecialchars(substr($appointment['diagnosis'] ?? '', 0, 30)) . '...'; ?></td>
                                <td>
                                    <?php
                                    $status_class = 'status-scheduled';
                                    $status_text = 'Запланировано';
                                    
                                    if ($appointment['status'] == 'completed') {
                                        $status_class = 'status-completed';
                                        $status_text = 'Завершено';
                                    } elseif ($appointment['status'] == 'cancelled') {
                                        $status_class = 'status-cancelled';
                                        $status_text = 'Отменено';
                                    }
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>