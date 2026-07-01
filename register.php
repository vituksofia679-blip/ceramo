<?php
require_once 'config.php';
require_once 'functions.php';

// Уже авторизован — редирект
if (getCurrentUser()) {
    header("Location: profile.php");
    exit;
}

$error   = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $pass    = $_POST['password'] ?? '';
    $pass2   = $_POST['password2'] ?? '';

    if (!$name || !$email || !$pass) {
        $error = 'Пожалуйста, заполните все обязательные поля.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email.';
    } elseif (strlen($pass) < 6) {
        $error = 'Пароль должен содержать не менее 6 символов.';
    } elseif ($pass !== $pass2) {
        $error = 'Пароли не совпадают.';
    } else {
        // Проверяем уникальность email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Этот email уже зарегистрирован.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, phone, password, role, created_at)
                VALUES (?, ?, ?, ?, 'user', NOW())
            ");
            $stmt->execute([$name, $email, $phone, $hash]);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            header("Location: profile.php");
            exit;
        }
    }
}
?>
<?php require_once 'header.php'; ?>

<div class="auth-container">
    <div class="auth-form">

        <h1>Регистрация</h1>
        <p class="auth-subtitle">Создайте аккаунт, чтобы записываться на мастер-классы</p>

        <?php if ($error): ?>
            <div class="auth-error">
                ⚠️ <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">

            <input
                type="text"
                name="name"
                placeholder="Имя и фамилия"
                value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                autocomplete="name"
                required
            >

            <input
                type="email"
                name="email"
                placeholder="Email"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                autocomplete="email"
                required
            >

            <input
                type="tel"
                name="phone"
                placeholder="Телефон (необязательно)"
                value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                autocomplete="tel"
            >

            <input
                type="password"
                name="password"
                placeholder="Пароль"
                autocomplete="new-password"
                required
            >
            <p class="field-hint">Минимум 6 символов</p>

            <input
                type="password"
                name="password2"
                placeholder="Повторите пароль"
                autocomplete="new-password"
                required
            >

            <button type="submit" class="btn">Создать аккаунт</button>

        </form>

        <div class="auth-link">
            Уже есть аккаунт? <a href="login.php">Войти</a>
        </div>

    </div>
</div>

<style>
.auth-subtitle { opacity: .6; margin-bottom: 30px; font-size: 15px; }
.auth-error { background: #ffe0e0; border-radius: 12px; padding: 14px 18px; color: #b00; font-size: 14px; margin-bottom: 20px; }
.auth-link { text-align: center; margin-top: 20px; font-size: 14px; opacity: .7; }
.auth-link a { color: var(--brown); font-weight: 500; text-decoration: none; }
.auth-link a:hover { text-decoration: underline; }
.field-hint { font-size: 12px; opacity: .55; margin-top: -12px; margin-bottom: 14px; padding-left: 4px; }
</style>

<?php require_once 'footer.php'; ?>