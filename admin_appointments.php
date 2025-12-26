<?php
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $appointment_id = $_POST['appointment_id'] ?? null;
        
        switch ($action) {
            case 'update_status':
                $status = $_POST['status'] ?? null;
                if ($appointment_id && $status) {
                    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
                    $stmt->execute([$status, $appointment_id]);
                    $message = "Статус записи обновлен";
                }
                break;
                
            case 'update_diagnosis':
                $diagnosis = $_POST['diagnosis'] ?? '';
                $prescription = $_POST['prescription'] ?? '';
                if ($appointment_id) {
                    $stmt = $pdo->prepare("UPDATE appointments SET diagnosis = ?, prescription = ? WHERE id = ?");
                    $stmt->execute([$diagnosis, $prescription, $appointment_id]);
                    $message = "Диагноз и назначения обновлены";
                }
                break;
        }
    }
}

// Получаем записи
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT a.*, u.full_name as patient_name, u.phone as patient_phone 
        FROM appointments a 
        JOIN users u ON a.patient_id = u.id 
        WHERE 1=1";
$params = [];

if ($status_filter != 'all') {
    $sql .= " AND a.status = ?";
    $params[] = $status_filter;
}

if ($date_filter) {
    $sql .= " AND a.appointment_date = ?";
    $params[] = $date_filter;
}

if ($search) {
    $sql .= " AND (u.full_name LIKE ? OR u.phone LIKE ? OR a.doctor_name LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

$sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление записями</title>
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
        
        .status-badge {
            padding: 4px 10px;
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
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        
        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 15px;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #718096;
        }
        
        textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            min-height: 100px;
            font-size: 14px;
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
    </style>
</head>
<body>
    <div class="admin-container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">📋</div>
                <h1>Управление записями на прием</h1>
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
            
            <h2>Записи на прием</h2>
            
            <div class="filters">
                <form method="GET" action="" style="display: flex; gap: 20px; align-items: end;">
                    <div class="filter-group">
                        <label for="search">Поиск:</label>
                        <input type="text" id="search" name="search" placeholder="Пациент, врач или телефон..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="status">Статус:</label>
                        <select id="status" name="status">
                            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>Все статусы</option>
                            <option value="scheduled" <?php echo $status_filter == 'scheduled' ? 'selected' : ''; ?>>Запланировано</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Завершено</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Отменено</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="date">Дата:</label>
                        <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="height: 42px;">Применить</button>
                    <a href="admin_appointments.php" class="btn" style="height: 42px;">Сбросить</a>
                </form>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Пациент</th>
                        <th>Телефон</th>
                        <th>Врач</th>
                        <th>Дата и время</th>
                        <th>Отделение</th>
                        <th>Симптомы</th>
                        <th>Статус</th>
                        <th>Диагноз</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td><?php echo $appointment['id']; ?></td>
                            <td><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                            <td><?php echo htmlspecialchars($appointment['patient_phone']); ?></td>
                            <td><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                            <td>
                                <?php echo date('d.m.Y', strtotime($appointment['appointment_date'])); ?><br>
                                <?php echo date('H:i', strtotime($appointment['appointment_time'])); ?>
                            </td>
                            <td><?php echo htmlspecialchars($appointment['department']); ?></td>
                            <td><?php echo htmlspecialchars(substr($appointment['symptoms'] ?? '', 0, 50)) . '...'; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $appointment['status']; ?>">
                                    <?php echo $appointment['status'] == 'scheduled' ? 'Запланировано' : 
                                           ($appointment['status'] == 'completed' ? 'Завершено' : 'Отменено'); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars(substr($appointment['diagnosis'] ?? '', 0, 30)) . '...'; ?></td>
                            <td>
                                <!-- Смена статуса -->
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <select name="status" onchange="this.form.submit()" style="padding: 5px; font-size: 12px; margin-bottom: 5px;">
                                        <option value="scheduled" <?php echo $appointment['status'] == 'scheduled' ? 'selected' : ''; ?>>Запланировано</option>
                                        <option value="completed" <?php echo $appointment['status'] == 'completed' ? 'selected' : ''; ?>>Завершено</option>
                                        <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Отменено</option>
                                    </select>
                                </form>
                                
                                <br>
                                
                                <button class="btn btn-info" onclick="openDiagnosisModal(<?php echo $appointment['id']; ?>, '<?php echo htmlspecialchars($appointment['diagnosis'] ?? ''); ?>', '<?php echo htmlspecialchars($appointment['prescription'] ?? ''); ?>')">
                                    Диагноз
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if (empty($appointments)): ?>
                <div style="text-align: center; padding: 40px; color: #718096;">
                    <p>Записи не найдены</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Модальное окно для диагноза -->
    <div id="diagnosisModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Редактирование диагноза и назначений</h3>
                <button class="modal-close" onclick="closeModal()">×</button>
            </div>
            <form method="POST" action="" id="diagnosisForm">
                <input type="hidden" name="appointment_id" id="modalAppointmentId">
                <input type="hidden" name="action" value="update_diagnosis">
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500;">Диагноз:</label>
                    <textarea name="diagnosis" id="modalDiagnosis" placeholder="Введите диагноз..."></textarea>
                </div>
                
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 500;">Назначения и рекомендации:</label>
                    <textarea name="prescription" id="modalPrescription" placeholder="Введите назначения..."></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn" onclick="closeModal()">Отмена</button>
                    <button type="submit" class="btn btn-success">Сохранить</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openDiagnosisModal(id, diagnosis, prescription) {
            document.getElementById('modalAppointmentId').value = id;
            document.getElementById('modalDiagnosis').value = diagnosis || '';
            document.getElementById('modalPrescription').value = prescription || '';
            document.getElementById('diagnosisModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('diagnosisModal').style.display = 'none';
        }
        
        // Закрытие модального окна при клике вне его
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                closeModal();
            }
        }
    </script>
</body>
</html>