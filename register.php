<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — ПодпискаХаб</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/scss/register.css">
</head>
<body>
    <?php
        session_start();
        $errors = $_SESSION['register_errors'] ?? [];
        $form_data = $_SESSION['form_data'] ?? [];
        unset($_SESSION['register_errors']);
        unset($_SESSION['form_data']);
    ?>
    <div class="register-card">
        <div class="logo">
            <span class="icon">📦</span>
            <h1>ПодпискаХаб</h1>
        </div>
        
        <h2 class="title">Создать аккаунт</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="error-messages">
                <?php foreach ($errors as $error): ?>
                    <div class="error-item">
                        <i class="fa-solid fa-circle-xmark"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <form action="register-process.php" method="POST">
            <div class="form-group">
                <label>Имя</label>
                <input type="text" class="input" name="name" placeholder="Алексей Иванов" value="<?php echo htmlspecialchars($form_data['name'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Email</label>
                <input type="email" class="input" name="email" placeholder="alex@example.com" value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" class="input" name="password" placeholder="••••••••" required>
            </div>
            
            <div class="form-group">
                <label>Подтвердить пароль</label>
                <input type="password" class="input" name="password_confirm" placeholder="••••••••" required>
            </div>
            
            <div class="checkbox">
                <input type="checkbox" id="agree" required>
                <label for="agree">Я согласен с <a href="#" target="_blank">условиями</a> и <a href="#" target="_blank">политикой конфиденциальности</a></label>
            </div>
            
            <button type="submit" class="btn">Зарегистрироваться</button>
        </form>
        
        <div class="footer-text">
            Уже есть аккаунт? 
            <a href="login.php">Войти</a>
        </div>
    </div>

    <script>
        // Простая проверка совпадения паролей перед отправкой
        document.querySelector('form').addEventListener('submit', function(e) {
            const pass = document.querySelector('[name="password"]').value;
            const confirm = document.querySelector('[name="password_confirm"]').value;
            if (pass !== confirm) {
                e.preventDefault();
                alert('Пароли не совпадают!');
            }
        });
    </script>
</body>
</html>