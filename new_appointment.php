<?php
require_once 'config_hospital.php';
redirectIfNotLoggedIn();
if (!isPatient()) {
    header('Location: index.php');
    exit();
}

$patient_id = $_SESSION['user_id'];

// Обработка создания новой записи
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_appointment') {
    $doctor_name = $_POST['doctor_name'] ?? '';
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $department = $_POST['department'] ?? '';
    $symptoms = $_POST['symptoms'] ?? '';
    
    if ($doctor_name && $appointment_date && $appointment_time) {
        $stmt = $pdo->prepare("
            INSERT INTO appointments 
            (patient_id, doctor_name, appointment_date, appointment_time, department, symptoms, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'scheduled')
        ");
        
        if ($stmt->execute([$patient_id, $doctor_name, $appointment_date, $appointment_time, $department, $symptoms])) {
            header('Location: appointments.php?success=1');
            exit();
        } else {
            $error = "Ошибка при создании записи. Попробуйте позже.";
        }
    } else {
        $error = "Заполните все обязательные поля";
    }
}

// Список доступных врачей и отделений (можно вынести в базу данных)
$doctors = [
    'Иванова Мария Петровна' => 'Терапевт',
    'Петров Сергей Иванович' => 'Хирург',
    'Сидорова Анна Владимировна' => 'Кардиолог',
    'Кузнецов Дмитрий Сергеевич' => 'Невролог',
    'Федорова Ольга Николаевна' => 'Педиатр'
];

$departments = [
    'Терапевтическое отделение',
    'Хирургическое отделение',
    'Кардиологическое отделение',
    'Неврологическое отделение',
    'Педиатрическое отделение',
    'Гинекологическое отделение'
];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Запись на прием</title>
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
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .appointment-form {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 500;
        }
        
        .form-group .required::after {
            content: " *";
            color: #f56565;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 14px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 16px;
            width: 100%;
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
        
        .error {
            background: #fed7d7;
            color: #c53030;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .doctor-info {
            background: #f0f4ff;
            padding: 15px;
            border-radius: 8px;
            margin-top: 5px;
            font-size: 14px;
            color: #4a5568;
        }
        
        .info-card {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
        }
    </style>
</head>
<body>
    <div class="patient-container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">📅</div>
                <h1>Запись на прием</h1>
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
            <h2 class="section-title">Записаться на прием к врачу</h2>
            
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="info-card">
                <h3 style="color: #4a5568; margin-bottom: 10px;">Информация о записи</h3>
                <p style="color: #718096;">
                    Заполните форму ниже для записи на прием к врачу. После отправки формы вы получите подтверждение записи. 
                    Вы можете отменить или изменить запись в разделе "Мои записи".
                </p>
            </div>
            
            <div class="appointment-form">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create_appointment">
                    
                    <div class="form-group">
                        <label for="doctor_name" class="required">Выберите врача</label>
                        <select id="doctor_name" name="doctor_name" required>
                            <option value="">-- Выберите врача --</option>
                            <?php foreach ($doctors as $name => $specialization): ?>
                                <option value="<?php echo htmlspecialchars($name); ?>">
                                    <?php echo htmlspecialchars($name); ?> - <?php echo $specialization; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="appointment_date" class="required">Дата приема</label>
                            <input type="date" id="appointment_date" name="appointment_date" required 
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="appointment_time" class="required">Время приема</label>
                            <select id="appointment_time" name="appointment_time" required>
                                <option value="">-- Выберите время --</option>
                                <option value="09:00">09:00</option>
                                <option value="09:30">09:30</option>
                                <option value="10:00">10:00</option>
                                <option value="10:30">10:30</option>
                                <option value="11:00">11:00</option>
                                <option value="11:30">11:30</option>
                                <option value="12:00">12:00</option>
                                <option value="14:00">14:00</option>
                                <option value="14:30">14:30</option>
                                <option value="15:00">15:00</option>
                                <option value="15:30">15:30</option>
                                <option value="16:00">16:00</option>
                                <option value="16:30">16:30</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="department">Отделение</label>
                        <select id="department" name="department">
                            <option value="">-- Выберите отделение --</option>
                            <?php foreach ($departments as $department): ?>
                                <option value="<?php echo htmlspecialchars($department); ?>">
                                    <?php echo htmlspecialchars($department); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="symptoms" class="required">Жалобы и симптомы</label>
                        <textarea id="symptoms" name="symptoms" 
                                  placeholder="Опишите ваши жалобы, симптомы, общее состояние..." 
                                  required></textarea>
                        <small style="color: #718096; display: block; margin-top: 5px;">
                            Подробное описание поможет врачу лучше подготовиться к приему
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">Записаться на прием</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Установка минимальной даты
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('appointment_date').min = today;
            
            // Автоподстановка завтрашней даты
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const tomorrowStr = tomorrow.toISOString().split('T')[0];
            document.getElementById('appointment_date').value = tomorrowStr;
        });
        
        // Валидация формы
        document.querySelector('form').addEventListener('submit', function(e) {
            const doctor = document.getElementById('doctor_name').value;
            const date = document.getElementById('appointment_date').value;
            const time = document.getElementById('appointment_time').value;
            const symptoms = document.getElementById('symptoms').value;
            
            if (!doctor || !date || !time || !symptoms.trim()) {
                e.preventDefault();
                alert('Пожалуйста, заполните все обязательные поля');
                return false;
            }
            
            // Проверка даты (нельзя записаться на прошедшую дату)
            const selectedDate = new Date(date);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (selectedDate < today) {
                e.preventDefault();
                alert('Нельзя записаться на прошедшую дату');
                return false;
            }
            
            return true;
        });
        
        // Автоподстановка отделения при выборе врача
        const doctorDepartments = {
            'Иванова Мария Петровна': 'Терапевтическое отделение',
            'Петров Сергей Иванович': 'Хирургическое отделение',
            'Сидорова Анна Владимировна': 'Кардиологическое отделение',
            'Кузнецов Дмитрий Сергеевич': 'Неврологическое отделение',
            'Федорова Ольга Николаевна': 'Педиатрическое отделение'
        };
        
        document.getElementById('doctor_name').addEventListener('change', function() {
            const doctor = this.value;
            if (doctor && doctorDepartments[doctor]) {
                document.getElementById('department').value = doctorDepartments[doctor];
            }
        });
    </script>
</body>
</html>