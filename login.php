<?php
require_once 'config.php';
require_once 'functions.php';

// Уже авторизован — редирект
if (getCurrentUser()) {
    header("Location: profile.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        header("Location: " . ($user['role'] === 'admin' ? 'admin.php' : 'profile.php'));
        exit;
    } else {
        $error = 'Неверный email или пароль';
    }
}
?>
<?php require_once 'header.php'; ?>

<div class="auth-container">
    <div class="auth-form">

        <h1>Вход</h1>
        <p class="auth-subtitle">Введите данные вашего аккаунта</p>

        <?php if ($error): ?>
            <div class="auth-error">
                ⚠️ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <input
                type="email"
                name="email"
                placeholder="Email"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                autocomplete="email"
                required
            >

            <input
                type="password"
                name="password"
                placeholder="Пароль"
                autocomplete="current-password"
                required
            >

            <button type="submit" class="btn">Войти</button>

        </form>

        <div class="auth-link">
            Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
        </div>

    </div>
</div>

<style>
.auth-subtitle { opacity: .6; margin-bottom: 30px; font-size: 15px; }
.auth-error { background: #ffe0e0; border-radius: 12px; padding: 14px 18px; color: #b00; font-size: 14px; margin-bottom: 20px; }
.auth-link { text-align: center; margin-top: 20px; font-size: 14px; opacity: .7; }
.auth-link a { color: var(--brown); font-weight: 500; text-decoration: none; }
.auth-link a:hover { text-decoration: underline; }
.demo-block { margin-top: 28px; padding: 20px; background: rgba(255,255,255,.3); border-radius: 16px; font-size: 13px; }
.demo-block strong { display: block; margin-bottom: 12px; font-size: 14px; }
.demo-item { padding: 8px 0; border-bottom: 1px solid rgba(0,0,0,.06); opacity: .8; }
.demo-item:last-child { border: none; padding-bottom: 0; }
</style>

<?php require_once 'footer.php'; ?>