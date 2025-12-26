<?php
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

// Обработка генерации отчета
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate_report') {
    $report_type = $_POST['report_type'] ?? '';
    $period_start = $_POST['period_start'] ?? date('Y-m-01');
    $period_end = $_POST['period_end'] ?? date('Y-m-d');
    $format = $_POST['format'] ?? 'html';
    
    // Здесь можно добавить логику генерации отчета
    // Пока просто сохраним в базу
    $stmt = $pdo->prepare("
        INSERT INTO reports (title, report_type, period_start, period_end, generated_by, file_path) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $report_title = "Отчет по " . $report_type . " за период " . $period_start . " - " . $period_end;
    $file_path = $format == 'pdf' ? "/reports/" . uniqid() . ".pdf" : null;
    
    $stmt->execute([
        $report_title,
        $report_type,
        $period_start,
        $period_end,
        $_SESSION['user_id'],
        $file_path
    ]);
    
    $message = "Отчет сгенерирован и сохранен";
}

// Получаем список отчетов
$reports = $pdo->query("
    SELECT r.*, u.full_name as generated_by_name 
    FROM reports r 
    LEFT JOIN users u ON r.generated_by = u.id 
    ORDER BY r.created_at DESC
")->fetchAll();

// Получаем статистику для быстрого обзора
$today = date('Y-m-d');
$month_start = date('Y-m-01');
$month_end = date('Y-m-t');

// Статистика по пациентам
$total_patients = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn();
$new_patients_today = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient' AND DATE(created_at) = '$today'")->fetchColumn();
$new_patients_month = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient' AND created_at BETWEEN '$month_start' AND '$month_end'")->fetchColumn();

// Статистика по записям
$total_appointments = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$today_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = '$today'")->fetchColumn();
$month_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date BETWEEN '$month_start' AND '$month_end'")->fetchColumn();

// Статистика по медицинским записям
$total_records = $pdo->query("SELECT COUNT(*) FROM medical_records")->fetchColumn();
$today_records = $pdo->query("SELECT COUNT(*) FROM medical_records WHERE DATE(record_date) = '$today'")->fetchColumn();
$month_records = $pdo->query("SELECT COUNT(*) FROM medical_records WHERE record_date BETWEEN '$month_start' AND '$month_end'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отчеты</title>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            border-top: 4px solid;
        }
        
        .stat-card.patients { border-color: #4299e1; }
        .stat-card.appointments { border-color: #48bb78; }
        .stat-card.records { border-color: #9f7aea; }
        
        .stat-card h3 {
            color: #4a5568;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .stat-card.patients .number { color: #4299e1; }
        .stat-card.appointments .number { color: #48bb78; }
        .stat-card.records .number { color: #9f7aea; }
        
        .stat-card .subtitle {
            color: #718096;
            font-size: 14px;
        }
        
        .form-section {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-group label {
            font-size: 14px;
            color: #4a5568;
            font-weight: 500;
        }
        
        input, select {
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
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
        
        .btn-info {
            background: #4299e1;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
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
        
        .section-title {
            color: #4a5568;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">📊</div>
                <h1>Отчеты</h1>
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
            
            <h2>Аналитика и отчеты</h2>
            
            <!-- Статистика -->
            <h3 class="section-title">Быстрая статистика</h3>
            <div class="stats-grid">
                <div class="stat-card patients">
                    <h3>Пациенты</h3>
                    <div class="number"><?php echo $total_patients; ?></div>
                    <div class="subtitle">За месяц: +<?php echo $new_patients_month; ?></div>
                    <div class="subtitle">Сегодня: +<?php echo $new_patients_today; ?></div>
                </div>
                
                <div class="stat-card appointments">
                    <h3>Записи на прием</h3>
                    <div class="number"><?php echo $total_appointments; ?></div>
                    <div class="subtitle">За месяц: <?php echo $month_appointments; ?></div>
                    <div class="subtitle">Сегодня: <?php echo $today_appointments; ?></div>
                </div>
                
                <div class="stat-card records">
                    <h3>Медицинские записи</h3>
                    <div class="number"><?php echo $total_records; ?></div>
                    <div class="subtitle">За месяц: <?php echo $month_records; ?></div>
                    <div class="subtitle">Сегодня: <?php echo $today_records; ?></div>
                </div>
            </div>
            
            <!-- Форма генерации отчета -->
            <h3 class="section-title">Генерация отчета</h3>
            <div class="form-section">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="generate_report">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="report_type">Тип отчета *</label>
                            <select id="report_type" name="report_type" required>
                                <option value="">Выберите тип отчета</option>
                                <option value="users">Отчет по пользователям</option>
                                <option value="appointments">Отчет по записям на прием</option>
                                <option value="medical">Отчет по медицинским записям</option>
                                <option value="financial">Финансовый отчет</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="period_start">Период с *</label>
                            <input type="date" id="period_start" name="period_start" value="<?php echo date('Y-m-01'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="period_end">Период по *</label>
                            <input type="date" id="period_end" name="period_end" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="format">Формат вывода</label>
                            <select id="format" name="format">
                                <option value="html">HTML (веб-страница)</option>
                                <option value="pdf">PDF документ</option>
                                <option value="excel">Excel файл</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Сгенерировать отчет</button>
                </form>
            </div>
            
            <!-- Список сгенерированных отчетов -->
            <h3 class="section-title">История отчетов</h3>
            <table>
                <thead>
                    <tr>
                        <th>Название отчета</th>
                        <th>Тип</th>
                        <th>Период</th>
                        <th>Сгенерировал</th>
                        <th>Дата создания</th>
                        <th>Формат</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $report): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($report['title']); ?></td>
                            <td>
                                <?php 
                                $type_names = [
                                    'users' => 'Пользователи',
                                    'appointments' => 'Записи',
                                    'medical' => 'Мед. записи',
                                    'financial' => 'Финансы'
                                ];
                                echo $type_names[$report['report_type']] ?? $report['report_type'];
                                ?>
                            </td>
                            <td>
                                <?php echo date('d.m.Y', strtotime($report['period_start'])); ?> -<br>
                                <?php echo date('d.m.Y', strtotime($report['period_end'])); ?>
                            </td>
                            <td><?php echo htmlspecialchars($report['generated_by_name']); ?></td>
                            <td><?php echo date('d.m.Y H:i', strtotime($report['created_at'])); ?></td>
                            <td><?php echo $report['file_path'] ? 'PDF' : 'HTML'; ?></td>
                            <td>
                                <button class="btn btn-info">Просмотреть</button>
                                <?php if ($report['file_path']): ?>
                                    <button class="btn btn-primary">Скачать PDF</button>
                                <?php endif; ?>
                                <button class="btn btn-primary">Экспорт</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if (empty($reports)): ?>
                <div style="text-align: center; padding: 40px; color: #718096;">
                    <p>Отчеты еще не созданы</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Автоматическая установка дат
        document.getElementById('period_start').value = '<?php echo date('Y-m-01'); ?>';
        document.getElementById('period_end').value = '<?php echo date('Y-m-d'); ?>';
        
        // Проверка дат
        document.querySelector('form').addEventListener('submit', function(e) {
            const startDate = new Date(document.getElementById('period_start').value);
            const endDate = new Date(document.getElementById('period_end').value);
            
            if (startDate > endDate) {
                e.preventDefault();
                alert('Дата начала не может быть позже даты окончания');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>