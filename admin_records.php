<?php
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'add_record':
                $patient_id = $_POST['patient_id'] ?? null;
                $record_date = $_POST['record_date'] ?? date('Y-m-d');
                $doctor_name = $_POST['doctor_name'] ?? '';
                $blood_pressure = $_POST['blood_pressure'] ?? '';
                $temperature = $_POST['temperature'] ?? '';
                $weight = $_POST['weight'] ?? '';
                $height = $_POST['height'] ?? '';
                $symptoms = $_POST['symptoms'] ?? '';
                $diagnosis = $_POST['diagnosis'] ?? '';
                $treatment = $_POST['treatment'] ?? '';
                
                if ($patient_id) {
                    $stmt = $pdo->prepare("
                        INSERT INTO medical_records 
                        (patient_id, record_date, doctor_name, blood_pressure, temperature, 
                         weight, height, symptoms, diagnosis, treatment) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $patient_id, $record_date, $doctor_name, $blood_pressure, $temperature,
                        $weight, $height, $symptoms, $diagnosis, $treatment
                    ]);
                    $message = "Медицинская запись добавлена";
                }
                break;
                
            case 'update_record':
                $record_id = $_POST['record_id'] ?? null;
                $doctor_name = $_POST['doctor_name'] ?? '';
                $blood_pressure = $_POST['blood_pressure'] ?? '';
                $temperature = $_POST['temperature'] ?? '';
                $weight = $_POST['weight'] ?? '';
                $height = $_POST['height'] ?? '';
                $symptoms = $_POST['symptoms'] ?? '';
                $diagnosis = $_POST['diagnosis'] ?? '';
                $treatment = $_POST['treatment'] ?? '';
                
                if ($record_id) {
                    $stmt = $pdo->prepare("
                        UPDATE medical_records 
                        SET doctor_name = ?, blood_pressure = ?, temperature = ?,
                            weight = ?, height = ?, symptoms = ?, diagnosis = ?, treatment = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $doctor_name, $blood_pressure, $temperature,
                        $weight, $height, $symptoms, $diagnosis, $treatment,
                        $record_id
                    ]);
                    $message = "Медицинская запись обновлена";
                }
                break;
                
            case 'delete_record':
                $record_id = $_POST['record_id'] ?? null;
                if ($record_id) {
                    $stmt = $pdo->prepare("DELETE FROM medical_records WHERE id = ?");
                    $stmt->execute([$record_id]);
                    $message = "Медицинская запись удалена";
                }
                break;
        }
    }
}

// Получаем список пациентов для формы
$patients = $pdo->query("SELECT id, full_name FROM users WHERE role = 'patient' AND is_active = 1 ORDER BY full_name")->fetchAll();

// Получаем медицинские записи
$search = $_GET['search'] ?? '';
$patient_filter = $_GET['patient_id'] ?? 'all';

$sql = "SELECT mr.*, u.full_name as patient_name 
        FROM medical_records mr 
        JOIN users u ON mr.patient_id = u.id 
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (u.full_name LIKE ? OR mr.doctor_name LIKE ? OR mr.diagnosis LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if ($patient_filter != 'all') {
    $sql .= " AND mr.patient_id = ?";
    $params[] = $patient_filter;
}

$sql .= " ORDER BY mr.record_date DESC, mr.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();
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
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            font-size: 13px;
            margin: 2px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-success {
            background: #48bb78;
            color: white;
        }
        
        .btn-warning {
            background: #ed8936;
            color: white;
        }
        
        .btn-danger {
            background: #f56565;
            color: white;
        }
        
        .btn-info {
            background: #4299e1;
            color: white;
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
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .form-group label {
            font-size: 14px;
            color: #4a5568;
            font-weight: 500;
        }
        
        textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            min-height: 80px;
            font-size: 14px;
        }
        
        .section-title {
            color: #4a5568;
            margin: 30px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">📋</div>
                <h1>Медицинские записи</h1>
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
            
            <h2>Управление медицинскими записями</h2>
            
            <!-- Форма добавления новой записи -->
            <h3 class="section-title">Добавить новую медицинскую запись</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_record">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="patient_id">Пациент *</label>
                        <select id="patient_id" name="patient_id" required>
                            <option value="">Выберите пациента</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="record_date">Дата записи *</label>
                        <input type="date" id="record_date" name="record_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="doctor_name">Врач *</label>
                        <input type="text" id="doctor_name" name="doctor_name" placeholder="ФИО врача" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="blood_pressure">Артериальное давление</label>
                        <input type="text" id="blood_pressure" name="blood_pressure" placeholder="120/80">
                    </div>
                    
                    <div class="form-group">
                        <label for="temperature">Температура (°C)</label>
                        <input type="number" step="0.1" id="temperature" name="temperature" placeholder="36.6">
                    </div>
                    
                    <div class="form-group">
                        <label for="weight">Вес (кг)</label>
                        <input type="number" step="0.1" id="weight" name="weight" placeholder="70.5">
                    </div>
                    
                    <div class="form-group">
                        <label for="height">Рост (см)</label>
                        <input type="number" step="0.1" id="height" name="height" placeholder="175">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="symptoms">Жалобы и симптомы</label>
                    <textarea id="symptoms" name="symptoms" placeholder="Опишите жалобы пациента..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="diagnosis">Диагноз</label>
                    <textarea id="diagnosis" name="diagnosis" placeholder="Поставленный диагноз..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="treatment">Лечение и рекомендации</label>
                    <textarea id="treatment" name="treatment" placeholder="Назначенное лечение..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-success">Добавить запись</button>
            </form>
            
            <!-- Фильтры для поиска -->
            <h3 class="section-title">Поиск медицинских записей</h3>
            <div class="filters">
                <form method="GET" action="" style="display: flex; gap: 20px; align-items: end;">
                    <div class="filter-group">
                        <label for="search">Поиск:</label>
                        <input type="text" id="search" name="search" placeholder="Пациент, врач или диагноз..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="patient_id_filter">Пациент:</label>
                        <select id="patient_id_filter" name="patient_id">
                            <option value="all">Все пациенты</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>" <?php echo $patient_filter == $patient['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($patient['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="height: 42px;">Поиск</button>
                    <a href="admin_records.php" class="btn" style="height: 42px;">Сбросить</a>
                </form>
            </div>
            
            <!-- Список записей -->
            <h3 class="section-title">Список медицинских записей</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Пациент</th>
                        <th>Дата</th>
                        <th>Врач</th>
                        <th>Давление</th>
                        <th>Температура</th>
                        <th>Вес/Рост</th>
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
                            <td><?php echo htmlspecialchars($record['blood_pressure']); ?></td>
                            <td><?php echo $record['temperature']; ?>°C</td>
                            <td><?php echo $record['weight']; ?>кг / <?php echo $record['height']; ?>см</td>
                            <td><?php echo htmlspecialchars(substr($record['diagnosis'] ?? '', 0, 50)) . '...'; ?></td>
                            <td>
                                <button class="btn btn-info" onclick="viewRecord(<?php echo $record['id']; ?>)">Просмотр</button>
                                <button class="btn btn-warning" onclick="editRecord(<?php echo $record['id']; ?>)">Редактировать</button>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="record_id" value="<?php echo $record['id']; ?>">
                                    <input type="hidden" name="action" value="delete_record">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Удалить запись?')">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if (empty($records)): ?>
                <div style="text-align: center; padding: 40px; color: #718096;">
                    <p>Медицинские записи не найдены</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function viewRecord(id) {
            // Здесь можно добавить модальное окно для просмотра деталей
            alert('Просмотр записи ID: ' + id);
        }
        
        function editRecord(id) {
            // Здесь можно добавить модальное окно для редактирования
            alert('Редактирование записи ID: ' + id);
        }
    </script>
</body>
</html>