<?php
// Проверяем, не запущена ли сессия уже
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Используем SQLite вместо MySQL
$databaseFile = __DIR__ . '/database/hospital.db';
$databaseDir = dirname($databaseFile);

// Создаем папку если не существует
if (!file_exists($databaseDir)) {
    mkdir($databaseDir, 0755, true);
}

try {
    $pdo = new PDO("sqlite:" . $databaseFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Создаем таблицы если их нет
    createTables($pdo);
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function createTables($pdo) {
    // Таблица пользователей (пациенты и админы)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email VARCHAR(255) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            phone VARCHAR(50),
            address TEXT,
            birth_date DATE,
            insurance_number VARCHAR(50),
            role VARCHAR(20) DEFAULT 'patient' CHECK(role IN ('patient', 'admin')),
            is_active BOOLEAN DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Таблица записей на прием
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS appointments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            patient_id INTEGER NOT NULL,
            doctor_name VARCHAR(255) NOT NULL,
            appointment_date DATE NOT NULL,
            appointment_time TIME NOT NULL,
            department VARCHAR(100),
            symptoms TEXT,
            status VARCHAR(20) DEFAULT 'scheduled' CHECK(status IN ('scheduled', 'completed', 'cancelled')),
            diagnosis TEXT,
            prescription TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id) REFERENCES users(id)
        )
    ");
    
    // Таблица медицинских записей
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS medical_records (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            patient_id INTEGER NOT NULL,
            record_date DATE NOT NULL,
            blood_pressure VARCHAR(20),
            temperature DECIMAL(4,2),
            weight DECIMAL(5,2),
            height DECIMAL(5,2),
            symptoms TEXT,
            diagnosis TEXT,
            treatment TEXT,
            doctor_name VARCHAR(255),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id) REFERENCES users(id)
        )
    ");
    
    // Таблица врачей (для админа)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS doctors (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name VARCHAR(255) NOT NULL,
            specialization VARCHAR(100),
            department VARCHAR(100),
            phone VARCHAR(50),
            is_active BOOLEAN DEFAULT 1
        )
    ");
    
    // Таблица отделений
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS departments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            phone VARCHAR(20)
        )
    ");

// После существующих таблиц добавьте:
$pdo->exec("
    CREATE TABLE IF NOT EXISTS reports (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title VARCHAR(255) NOT NULL,
        report_type VARCHAR(50) CHECK(report_type IN ('users', 'appointments', 'medical', 'financial')),
        period_start DATE,
        period_end DATE,
        generated_by INTEGER,
        file_path VARCHAR(500),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (generated_by) REFERENCES users(id)
    )
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        description TEXT,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");
}


// Проверяем, есть ли админ по умолчанию
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$result = $stmt->fetch();

if ($result['count'] == 0) {
    // Создаем админа по умолчанию
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT INTO users (email, password_hash, full_name, role, phone) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute(['admin@hospital.ru', $password, 'Администратор Системы', 'admin', '+7 (999) 111-22-33']);
    
    // Создаем тестового пациента
    $password2 = password_hash('patient123', PASSWORD_DEFAULT);
    $stmt->execute(['patient@hospital.ru', $password2, 'Иванов Иван Иванович', 'patient', '+7 (999) 222-33-44']);
}

// Функции для работы с пользователем
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isPatient() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'patient';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function redirectIfNotAdmin() {
    if (!isAdmin()) {
        header('Location: index.php');
        exit();
    }
}
?>