<?php
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
if (!isPatient()) {
    header('Location: index.php');
    exit();
}

$patient_id = $_SESSION['user_id'];

// Получаем медицинские записи пациента
$records = $pdo->prepare("
    SELECT * FROM medical_records 
    WHERE patient_id = ? 
    ORDER BY record_date DESC, created_at DESC
");
$records->execute([$patient_id]);
$records = $records->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Медицинские записи</title>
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
        
        .record-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .record-card {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
            border-left: 4px solid #48bb78;
        }
        
        .record-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .record-date {
            font-size: 14px;
            color: #718096;
        }
        
        .record-doctor {
            font-weight: 500;
            color: #4a5568;
        }
        
        .record-section {
            margin-bottom: 20px;
        }
        
        .section-label {
            font-weight: 500;
            color: #4a5568;
            margin-bottom: 8px;
            display: block;
        }
        
        .section-content {
            color: #718096;
            line-height: 1.6;
        }
        
        .vitals-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .vital-item {
            text-align: center;
        }
        
        .vital-value {
            font-size: 24px;
            font-weight: bold;
            color: #4299e1;
            margin-bottom: 5px;
        }
        
        .vital-label {
            font-size: 12px;
            color: #718096;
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
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            font-size: 13px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
    </style>
</head>
<body>
    <div class="patient-container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">🏥</div>
                <h1>Мои медицинские записи</h1>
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
            <h2 class="section-title">История медицинских записей</h2>
            
            <?php if (empty($records)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📋</div>
                    <p>У вас еще нет медицинских записей</p>
                    <p style="margin-top: 10px;">После посещения врача здесь появятся ваши медицинские данные</p>
                </div>
            <?php else: ?>
                <div class="record-cards">
                    <?php foreach ($records as $record): ?>
                        <div class="record-card">
                            <div class="record-header">
                                <div>
                                    <div class="record-date">
                                        <?php echo date('d.m.Y', strtotime($record['record_date'])); ?>
                                    </div>
                                    <div class="record-doctor">
                                        <?php echo htmlspecialchars($record['doctor_name']); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($record['blood_pressure'] || $record['temperature'] || $record['weight'] || $record['height']): ?>
                                <div class="record-section">
                                    <span class="section-label">Показатели здоровья:</span>
                                    <div class="vitals-grid">
                                        <?php if ($record['blood_pressure']): ?>
                                            <div class="vital-item">
                                                <div class="vital-value"><?php echo $record['blood_pressure']; ?></div>
                                                <div class="vital-label">Давление</div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($record['temperature']): ?>
                                            <div class="vital-item">
                                                <div class="vital-value"><?php echo $record['temperature']; ?>°C</div>
                                                <div class="vital-label">Температура</div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($record['weight']): ?>
                                            <div class="vital-item">
                                                <div class="vital-value"><?php echo $record['weight']; ?> кг</div>
                                                <div class="vital-label">Вес</div>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($record['height']): ?>
                                            <div class="vital-item">
                                                <div class="vital-value"><?php echo $record['height']; ?> см</div>
                                                <div class="vital-label">Рост</div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($record['symptoms']): ?>
                                <div class="record-section">
                                    <span class="section-label">Жалобы и симптомы:</span>
                                    <div class="section-content"><?php echo nl2br(htmlspecialchars($record['symptoms'])); ?></div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($record['diagnosis']): ?>
                                <div class="record-section">
                                    <span class="section-label">Диагноз:</span>
                                    <div class="section-content"><?php echo nl2br(htmlspecialchars($record['diagnosis'])); ?></div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($record['treatment']): ?>
                                <div class="record-section">
                                    <span class="section-label">Лечение и рекомендации:</span>
                                    <div class="section-content"><?php echo nl2br(htmlspecialchars($record['treatment'])); ?></div>
                                </div>
                            <?php endif; ?>
                            
                            <div style="text-align: center; margin-top: 20px;">
                                <button class="btn btn-primary" onclick="printRecord(<?php echo $record['id']; ?>)">Распечатать</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function printRecord(recordId) {
            // Здесь можно добавить функционал печати
            window.print();
        }
        
        // Можно добавить фильтрацию по датам
        document.addEventListener('DOMContentLoaded', function() {
            // Инициализация календаря для фильтрации
            console.log('Медицинские записи загружены');
        });
    </script>
</body>
</html>