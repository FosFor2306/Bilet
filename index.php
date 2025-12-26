<?php
require_once 'config_hospital.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Областная клиническая больница</title>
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
            grid-template-columns: 1fr 300px;
            gap: 20px;
        }
        
        .content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        h2 {
            color: #4a5568;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .info-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .card {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }
        
        .card h3 {
            color: #4a5568;
            margin-bottom: 10px;
        }
        
        footer {
            text-align: center;
            margin-top: 40px;
            color: white;
            padding: 20px;
        }
        
        .user-info {
            background: #f0f4ff;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="logo">
                <div style="font-size: 32px; color: #667eea;">🏥</div>
                <h1>Областная клиническая больница</h1>
            </div>
            <nav>
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <a href="admin.php" class="nav-btn">Панель администратора</a>
                    <?php else: ?>
                        <a href="patient.php" class="nav-btn">Личный кабинет</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-btn">Выход</a>
                <?php else: ?>
                    <a href="login.php" class="nav-btn">Вход</a>
                    <a href="register.php" class="nav-btn">Регистрация</a>
                <?php endif; ?>
            </nav>
        </header>
        
        <main>
            <div class="content">
                <h2>Добро пожаловать в Областную клиническую больницу</h2>
                <p>Мы предоставляем качественные медицинские услуги с заботой о каждом пациенте. Наша больница оснащена современным оборудованием, а наши врачи имеют высокую квалификацию и многолетний опыт работы.</p>
                
                <div class="info-cards">
                    <div class="card">
                        <h3>📞 Экстренная помощь</h3>
                        <p>Круглосуточная экстренная медицинская помощь: +7 (999) 111-11-11</p>
                    </div>
                    <div class="card">
                        <h3>🕒 Часы работы</h3>
                        <p>Пн-Пт: 8:00-20:00<br>Сб-Вс: 9:00-18:00</p>
                    </div>
                    <div class="card">
                        <h3>🏥 Отделения</h3>
                        <p>Терапия, Хирургия, Кардиология, Неврология, Педиатрия</p>
                    </div>
                </div>
            </div>
            
            <div class="sidebar">
                <?php if (isLoggedIn()): ?>
                    <div class="user-info">
                        <h3>👤 Вы вошли как:</h3>
                        <p><strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong></p>
                        <p><?php echo isAdmin() ? 'Администратор' : 'Пациент'; ?></p>
                    </div>
                <?php endif; ?>
                
                <h2>Быстрые ссылки</h2>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="index.php" class="nav-btn" style="text-align: center;">Главная</a>
                    <?php if (isPatient()): ?>
                        <a href="appointments.php" class="nav-btn" style="text-align: center;">Мои записи</a>
                        <a href="records.php" class="nav-btn" style="text-align: center;">Медицинские записи</a>
                    <?php endif; ?>
                </div>
            </div>
        </main>
        
        <footer>
            <p>© 2024 Областная клиническая больница. Все права защищены.</p>
            <p>г. Москва, ул. Больничная, д. 1 | Телефон: +7 (999) 000-00-00</p>
        </footer>
    </div>
</body>
</html>