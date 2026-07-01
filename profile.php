<?php
require_once 'config.php';
require_once 'functions.php';

if (!getCurrentUser()) {
    header("Location: login.php");
    exit;
}

$user = getCurrentUser();
$saveSuccess = false;
$saveError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $newName  = trim($_POST['name'] ?? '');
    $newEmail = trim($_POST['email'] ?? '');
    $newPhone = trim($_POST['phone'] ?? '');
    $newPass  = $_POST['password'] ?? '';

    if (!$newName || !$newEmail) {
        $saveError = 'Имя и email обязательны.';
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $saveError = 'Введите корректный email.';
    } elseif ($newEmail !== $user['email']) {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$newEmail, $user['id']]);
        if ($check->fetch()) {
            $saveError = 'Этот email уже используется другим аккаунтом.';
        }
    }

    if (!$saveError) {
        if ($newPass && strlen($newPass) >= 6) {
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=?, password=? WHERE id=?");
            $stmt->execute([$newName, $newEmail, $newPhone, password_hash($newPass, PASSWORD_DEFAULT), $user['id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, phone=? WHERE id=?");
            $stmt->execute([$newName, $newEmail, $newPhone, $user['id']]);
        }
        $saveSuccess = true;
        $user = getCurrentUser(); 
    }
}

$bookingsStmt = $pdo->prepare("
    SELECT b.*, s.date, s.time, s.seats_left,
           w.title AS workshop_title, w.type, w.duration, w.master, w.price
    FROM bookings b
    JOIN schedule s ON b.schedule_id = s.id
    JOIN workshops w ON s.workshop_id = w.id
    WHERE b.user_id = ?
    ORDER BY s.date DESC
");
$bookingsStmt->execute([$user['id']]);
$bookings = $bookingsStmt->fetchAll(PDO::FETCH_ASSOC);

$works = array_filter($bookings, fn($b) => !empty($b['work_result']));

$activeTab = $_GET['tab'] ?? 'bookings';

function formatDateRu($dateStr) {
    $months = [1=>'января',2=>'февраля',3=>'марта',4=>'апреля',
               5=>'мая',6=>'июня',7=>'июля',8=>'августа',
               9=>'сентября',10=>'октября',11=>'ноября',12=>'декабря'];
    $ts = strtotime($dateStr);
    return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}
?>
<?php require_once 'header.php'; ?>

<div class="page-header">
    <h1>Личный кабинет</h1>
</div>

<section class="section">
    <div class="profile-layout">

        <div class="profile-sidebar">
            <div class="sidebar-card">
                <div class="profile-avatar"><?= mb_substr($user['name'], 0, 1) ?></div>
                <div class="profile-name"><?= htmlspecialchars($user['name']) ?></div>
                <div class="profile-meta"><?= htmlspecialchars($user['email']) ?></div>
                <?php if ($user['phone']): ?>
                    <div class="profile-meta"><?= htmlspecialchars($user['phone']) ?></div>
                <?php endif; ?>
                <div class="profile-meta">Зарегистрирован: <?= date('d.m.Y', strtotime($user['created_at'])) ?></div>
                <div class="profile-badge">
                    <?= $user['role'] === 'admin' ? 'Администратор' : 'Пользователь' ?>
                </div>
            </div>

            <?php if ($user['role'] === 'admin'): ?>
                <a href="admin.php" class="btn btn-outline" style="width:100%; text-align:center;">Админ-панель</a>
            <?php endif; ?>

            <a href="logout.php" class="btn" style="width:100%; text-align:center;">Выйти</a>
        </div>

        <div class="profile-main">

            <div class="tabs">
                <a href="profile.php?tab=bookings" class="tab <?= $activeTab === 'bookings' ? 'active' : '' ?>">Мои записи</a>
                <a href="profile.php?tab=works"    class="tab <?= $activeTab === 'works'    ? 'active' : '' ?>">Мои работы</a>
                <a href="profile.php?tab=edit"     class="tab <?= $activeTab === 'edit'     ? 'active' : '' ?>">Настройки</a>
            </div>

            <?php if ($activeTab === 'bookings'): ?>

                <?php if (empty($bookings)): ?>
                    <div class="sidebar-card" style="text-align:center; padding:50px 30px;">
                        <p style="opacity:.6; margin-bottom:24px; font-size:16px;">У вас пока нет записей на мастер-классы</p>
                        <a href="workshops.php" class="btn">Выбрать мастер-класс</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($bookings as $b): ?>
                        <div class="booking-item">
                            <div class="booking-info">
                                <div class="booking-title"><?= htmlspecialchars($b['workshop_title']) ?></div>
                                <div class="booking-meta">
                                    <?= formatDateRu($b['date']) ?> в <?= substr($b['time'], 0, 5) ?>
                                </div>
                                <div class="booking-meta">
                                    <?= htmlspecialchars($b['master']) ?>
                                    &nbsp;·&nbsp;
                                    ⏱ <?= (int)$b['duration'] ?> мин
                                    &nbsp;·&nbsp;
                                    <?= htmlspecialchars($b['type']) ?>
                                </div>
                                <div class="booking-meta">
                                  <?= number_format($b['price'], 0, '.', ' ') ?> ₽
                                </div>
                            </div>
                            <span class="status-badge <?= $b['status'] === 'confirmed' ? 'status-confirmed' : 'status-completed' ?>">
                                <?= $b['status'] === 'confirmed' ? 'Подтверждено' : 'Завершено' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            <?php elseif ($activeTab === 'works'): ?>

                <?php if (empty($works)): ?>
                    <div class="sidebar-card" style="text-align:center; padding:50px 30px;">
                        <p style="opacity:.6; font-size:16px;">Ваши работы появятся здесь после завершения мастер-классов</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($works as $b): ?>
                        <div class="work-card">
                            <h3><?= htmlspecialchars($b['work_result']) ?></h3>
                            <p style="opacity:.7; font-size:14px; margin-top:8px;">
                                <?= htmlspecialchars($b['workshop_title']) ?> · <?= formatDateRu($b['date']) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            <?php elseif ($activeTab === 'edit'): ?>

                <div class="sidebar-card">
                    <h2 style="font-family:'Cormorant Garamond',serif; font-size:32px; margin-bottom:28px;">Редактировать профиль</h2>

                    <?php if ($saveSuccess): ?>
                        <div style="background:#e0f5e9; border-radius:14px; padding:16px 20px; color:#1a7a3c; margin-bottom:24px; font-size:14px;">
                            Данные успешно сохранены!
                        </div>
                    <?php endif; ?>

                    <?php if ($saveError): ?>
                        <div style="background:#ffe0e0; border-radius:14px; padding:16px 20px; color:#b00; margin-bottom:24px; font-size:14px;">
                            <?= htmlspecialchars($saveError) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="profile.php?tab=edit">
                        <input type="hidden" name="action" value="edit">

                        <label class="edit-label">Имя и фамилия</label>
                        <input type="text" name="name" class="edit-input"
                               value="<?= htmlspecialchars($user['name']) ?>" required>

                        <label class="edit-label">Email</label>
                        <input type="email" name="email" class="edit-input"
                               value="<?= htmlspecialchars($user['email']) ?>" required>

                        <label class="edit-label">Телефон</label>
                        <input type="tel" name="phone" class="edit-input"
                               value="<?= htmlspecialchars($user['phone'] ?? '') ?>">

                        <label class="edit-label">Новый пароль <span style="opacity:.5; font-weight:400;">(оставьте пустым, если не меняете)</span></label>
                        <input type="password" name="password" class="edit-input" placeholder="••••••" autocomplete="new-password">

                        <button type="submit" class="btn">Сохранить изменения</button>
                    </form>
                </div>

            <?php endif; ?>

        </div>
    </div>
</section>

<style>
.profile-layout { display: grid; grid-template-columns: 300px 1fr; gap: 30px; }
.profile-sidebar { display: flex; flex-direction: column; gap: 16px; }
.sidebar-card { background: rgba(255,255,255,.28); border: 1px solid rgba(255,255,255,.35); border-radius: 24px; padding: 30px; backdrop-filter: blur(12px); }
.profile-avatar { width: 88px; height: 88px; border-radius: 50%; background: var(--brown); display: flex; align-items: center; justify-content: center; font-size: 36px; color: white; font-family: 'Cormorant Garamond', serif; margin-bottom: 16px; }
.profile-name { font-family: 'Cormorant Garamond', serif; font-size: 26px; font-weight: 500; margin-bottom: 8px; }
.profile-meta { font-size: 14px; opacity: .65; margin-bottom: 6px; }
.profile-badge { display: inline-block; padding: 5px 16px; border-radius: 20px; font-size: 12px; background: var(--brown); color: white; margin-top: 12px; }

.profile-main { min-width: 0; }
.tabs { display: flex; gap: 0; margin-bottom: 24px; background: rgba(255,255,255,.2); border-radius: 20px; padding: 6px; }
.tab { flex: 1; text-align: center; padding: 12px; border-radius: 16px; cursor: pointer; font-size: 14px; font-weight: 500; transition: .3s; text-decoration: none; color: var(--text); }
.tab.active { background: var(--brown); color: white; }
.tab:hover:not(.active) { background: rgba(255,255,255,.3); }

.booking-item { background: rgba(255,255,255,.28); border: 1px solid rgba(255,255,255,.35); border-radius: 20px; padding: 24px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; gap: 20px; }
.booking-title { font-family: 'Cormorant Garamond', serif; font-size: 22px; margin-bottom: 8px; }
.booking-meta { font-size: 13px; opacity: .7; margin-bottom: 4px; }
.status-badge { padding: 7px 18px; border-radius: 20px; font-size: 12px; font-weight: 600; white-space: nowrap; }
.status-confirmed { background: #e0f5e9; color: #1a7a3c; }
.status-completed { background: #ede9f7; color: #6b3fa0; }

.work-card { background: rgba(255,255,255,.28); border: 1px solid rgba(255,255,255,.35); border-radius: 20px; padding: 24px; margin-bottom: 16px; }
.work-card h3 { font-family: 'Cormorant Garamond', serif; font-size: 22px; }

.edit-label { display: block; font-size: 13px; font-weight: 600; opacity: .6; margin-bottom: 8px; margin-top: 18px; text-transform: uppercase; letter-spacing: 1px; }
.edit-input { width: 100%; padding: 15px 18px; border: 1px solid rgba(0,0,0,.1); border-radius: 16px; background: white; font-family: inherit; font-size: 15px; margin-bottom: 4px; box-sizing: border-box; }
.edit-input:focus { outline: 2px solid var(--light-brown); border-color: transparent; }

@media(max-width: 900px) {
    .profile-layout { grid-template-columns: 1fr; }
}
</style>

<?php require_once 'footer.php'; ?>