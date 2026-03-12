<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — ПодпискаХаб</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="/scss/register.css">
</head>
<body>
    <?php
        session_start();
        $errors = $_SESSION['login_errors'] ?? [];
        unset($_SESSION['login_errors']);
    ?>
    <div class="register-card">
        <div class="logo">
            <span class="icon">📦</span>
            <h1>ПодпискаХаб</h1>
        </div>
        
        <h2 class="title">Вход в аккаунт</h2>
        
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
        
        <form action="login-process.php" method="POST">
            <div class="form-group">
                <label>Email</label>
                <input type="email" class="input" name="email" placeholder="alex@example.com" required>
            </div>
            
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" class="input" name="password" placeholder="••••••••" required>
            </div>
            
            <button type="submit" class="btn">Войти</button>
        </form>
        
        <div class="footer-text">
            Нет аккаунта? 
            <a href="register.php">Зарегистрироваться</a>
        </div>
    </div>

    <script>
        // Простая валидация перед отправкой
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.querySelector('[name="email"]').value.trim();
            const password = document.querySelector('[name="password"]').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Заполните все поля!');
            }
        });
    </script>
</body>
</html>
