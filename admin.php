<?php
require_once 'config.php';
require_once 'functions.php';

if (!isAdmin()) {
    header("Location: login.php");
    exit;
}

$user = getCurrentUser();

$tab = $_GET['tab'] ?? 'dashboard';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $entity = $_POST['entity'] ?? '';

    $allowedFields = [
        'users'     => ['name','email','phone','role','created_at'],
        'workshops' => ['title','type','description','duration','price','max_participants','master'],
        'schedule'  => ['workshop_id','date','time','seats_left'],
        'bookings'  => ['user_id','schedule_id','status','created_at','work_result'],
        'reviews'   => ['user_id','workshop_id','rating','text','created_at'],
    ];

    if (isset($allowedFields[$entity])) {
        $fields = $allowedFields[$entity];

        if ($action === 'delete') {
            $id = (int)$_POST['id'];
            $pdo->prepare("DELETE FROM `$entity` WHERE id = ?")->execute([$id]);
            $msg = 'Запись удалена.';

        } elseif ($action === 'add') {
            $cols = implode(',', $fields);
            $placeholders = implode(',', array_fill(0, count($fields), '?'));
            $vals = array_map(fn($f) => $_POST[$f] ?? '', $fields);

            if ($entity === 'users' && !empty($_POST['password'])) {
                $fields[] = 'password';
                $cols .= ',password';
                $placeholders .= ',?';
                $vals[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
            $pdo->prepare("INSERT INTO `$entity` ($cols) VALUES ($placeholders)")->execute($vals);
            $msg = 'Запись добавлена.';

        } elseif ($action === 'edit') {
            $id = (int)$_POST['id'];
            $set = implode(',', array_map(fn($f) => "`$f`=?", $fields));
            $vals = array_map(fn($f) => $_POST[$f] ?? '', $fields);
            $vals[] = $id;
            $pdo->prepare("UPDATE `$entity` SET $set WHERE id=?")->execute($vals);
            // Смена пароля если передан
            if ($entity === 'users' && !empty($_POST['password'])) {
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")
                    ->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $id]);
            }
            $msg = 'Запись обновлена.';
        }
    }

    header("Location: admin.php?tab=$entity&msg=" . urlencode($msg));
    exit;
}

if (isset($_GET['msg'])) $msg = $_GET['msg'];

$data = [];

switch ($tab) {
    case 'users':
        $data = $pdo->query("SELECT * FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'workshops':
        $data = $pdo->query("SELECT * FROM workshops ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'schedule':
        $data = $pdo->query("SELECT s.*, w.title AS workshop_title FROM schedule s JOIN workshops w ON s.workshop_id=w.id ORDER BY s.date, s.time")->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'bookings':
        $data = $pdo->query("SELECT b.*, u.name AS user_name, w.title AS workshop_title, s.date, s.time FROM bookings b JOIN users u ON b.user_id=u.id JOIN schedule s ON b.schedule_id=s.id JOIN workshops w ON s.workshop_id=w.id ORDER BY b.id DESC")->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'reviews':
        $data = $pdo->query("SELECT r.*, u.name AS user_name, w.title AS workshop_title FROM reviews r JOIN users u ON r.user_id=u.id JOIN workshops w ON r.workshop_id=w.id ORDER BY r.id DESC")->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'view1':
        $filterType = $_GET['type'] ?? '';
        if ($filterType) {
            $stmt = $pdo->prepare("SELECT * FROM view_workshops_by_type WHERE type=? ORDER BY title");
            $stmt->execute([$filterType]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $data = $pdo->query("SELECT * FROM view_workshops_by_type ORDER BY type, title")->fetchAll(PDO::FETCH_ASSOC);
        }
        $types = $pdo->query("SELECT DISTINCT type FROM workshops ORDER BY type")->fetchAll(PDO::FETCH_COLUMN);
        break;
    case 'view2':
        $data = $pdo->query("SELECT * FROM view_popular_workshops")->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'view3':
        $data = $pdo->query("SELECT * FROM view_full_schedule ORDER BY date, time")->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'view4':
        $data = $pdo->query("SELECT * FROM view_active_clients")->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'view5':
        $data = $pdo->query("SELECT * FROM view_reviews_with_users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
        break;
    case 'dashboard':
    default:
        $stats = [
            'users'     => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
            'workshops' => $pdo->query("SELECT COUNT(*) FROM workshops")->fetchColumn(),
            'schedule'  => $pdo->query("SELECT COUNT(*) FROM schedule")->fetchColumn(),
            'bookings'  => $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn(),
            'confirmed' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status='confirmed'")->fetchColumn(),
            'reviews'   => $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn(),
        ];
        $recent = $pdo->query("SELECT b.id, u.name AS user_name, w.title AS workshop_title, s.date, b.status FROM bookings b JOIN users u ON b.user_id=u.id JOIN schedule s ON b.schedule_id=s.id JOIN workshops w ON s.workshop_id=w.id ORDER BY b.id DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
        break;
}

$allWorkshops = $pdo->query("SELECT id, title FROM workshops ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);
$allUsers     = $pdo->query("SELECT id, name, email FROM users ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$allSchedule  = $pdo->query("SELECT s.id, w.title, s.date, s.time FROM schedule s JOIN workshops w ON s.workshop_id=w.id ORDER BY s.date")->fetchAll(PDO::FETCH_ASSOC);

$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $tableMap = ['users'=>'users','workshops'=>'workshops','schedule'=>'schedule','bookings'=>'bookings','reviews'=>'reviews'];
    if (isset($tableMap[$tab])) {
        $stmt = $pdo->prepare("SELECT * FROM `{$tableMap[$tab]}` WHERE id=?");
        $stmt->execute([$editId]);
        $editItem = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель — Ceramo</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); font-family: 'Inter', sans-serif; }

        .a-layout { display: flex; min-height: 100vh; }
        .a-sidebar { width: 250px; background: var(--brown); color: #f5e7d4; position: fixed; top: 0; left: 0; height: 100vh; overflow-y: auto; z-index: 200; display: flex; flex-direction: column; }
        .a-logo { font-family: 'Cormorant Garamond', serif; font-size: 30px; padding: 36px 28px 24px; border-bottom: 1px solid rgba(255,255,255,.12); }
        .a-logo small { display: block; font-size: 10px; opacity: .45; letter-spacing: 3px; font-family: 'Inter', sans-serif; margin-top: 4px; }
        .a-nav { padding: 16px 0; flex: 1; }
        .a-nav-section { padding: 20px 28px 6px; font-size: 10px; letter-spacing: 3px; opacity: .35; text-transform: uppercase; }
        .a-nav a { display: block; padding: 11px 28px; color: rgba(245,231,212,.7); text-decoration: none; font-size: 13.5px; transition: .2s; border-left: 3px solid transparent; }
        .a-nav a:hover { background: rgba(255,255,255,.07); color: white; }
        .a-nav a.active { background: rgba(255,255,255,.1); color: white; border-left-color: var(--sand); }
        .a-nav-footer { padding: 20px 28px; border-top: 1px solid rgba(255,255,255,.1); font-size: 13px; opacity: .6; }

        .a-main { margin-left: 250px; padding: 48px 48px 80px; flex: 1; min-width: 0; }
        .a-title { font-family: 'Cormorant Garamond', serif; font-size: 48px; font-weight: 500; margin: 0 0 6px; }
        .a-subtitle { opacity: .55; font-size: 14px; margin-bottom: 36px; }

        .a-msg { background: #e0f5e9; border-radius: 14px; padding: 14px 20px; color: #1a7a3c; font-size: 14px; margin-bottom: 24px; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 18px; margin-bottom: 44px; }
        .stat-card { background: rgba(255,255,255,.32); border: 1px solid rgba(255,255,255,.4); border-radius: 20px; padding: 24px 20px; text-align: center; }
        .stat-num { font-family: 'Cormorant Garamond', serif; font-size: 52px; line-height: 1; color: var(--brown); }
        .stat-lbl { font-size: 12px; opacity: .55; margin-top: 6px; }

        .tbl-wrap { background: rgba(255,255,255,.3); border: 1px solid rgba(255,255,255,.4); border-radius: 20px; overflow: hidden; margin-bottom: 30px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; min-width: 600px; }
        thead tr { background: var(--brown); color: white; }
        th { padding: 13px 16px; text-align: left; font-weight: 500; white-space: nowrap; }
        td { padding: 12px 16px; border-bottom: 1px solid rgba(0,0,0,.06); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: rgba(255,255,255,.3); }

        .badge { display: inline-block; padding: 3px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; }
        .badge-admin { background: #fff3cd; color: #856404; }
        .badge-user  { background: #d1ecf1; color: #0c5460; }
        .badge-confirmed { background: #d4edda; color: #155724; }
        .badge-completed { background: #e2d9f3; color: #4a1f8a; }

        .act { display: inline-flex; gap: 6px; }
        .btn-sm { padding: 5px 14px; border-radius: 20px; border: none; cursor: pointer; font-size: 12px; font-weight: 500; font-family: inherit; transition: .2s; text-decoration: none; }
        .btn-edit { background: rgba(188,138,88,.15); color: var(--brown); }
        .btn-edit:hover { background: var(--brown); color: white; }
        .btn-del { background: #fde8e8; color: #b00; }
        .btn-del:hover { background: #b00; color: white; }
        .btn-add { display: inline-block; padding: 11px 24px; background: var(--brown); color: white; border: none; border-radius: 20px; cursor: pointer; font-size: 13.5px; font-family: inherit; font-weight: 500; text-decoration: none; margin-bottom: 20px; transition: .25s; }
        .btn-add:hover { background: var(--light-brown); }

        .a-form { background: rgba(255,255,255,.3); border: 1px solid rgba(255,255,255,.4); border-radius: 20px; padding: 32px; margin-bottom: 30px; max-width: 620px; }
        .a-form h3 { font-family: 'Cormorant Garamond', serif; font-size: 28px; margin: 0 0 24px; }
        .f-label { display: block; font-size: 12px; font-weight: 600; opacity: .55; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 7px; margin-top: 16px; }
        .f-input { width: 100%; padding: 13px 16px; border: 1px solid rgba(0,0,0,.1); border-radius: 14px; background: white; font-family: inherit; font-size: 14px; }
        .f-input:focus { outline: 2px solid var(--light-brown); border-color: transparent; }
        .f-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .f-btns { display: flex; gap: 12px; margin-top: 24px; }
        .f-btns .btn { flex: 1; padding: 13px; text-align: center; border: none; border-radius: 16px; cursor: pointer; font-family: inherit; font-size: 14px; font-weight: 500; }
        .btn-save { background: var(--brown); color: white; transition: .2s; }
        .btn-save:hover { background: var(--light-brown); }
        .btn-cancel { background: rgba(0,0,0,.08); color: var(--text); text-decoration: none; display: flex; align-items: center; justify-content: center; }

        .view-filter { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 24px; }
        .view-filter a { padding: 9px 20px; border-radius: 20px; font-size: 13px; font-weight: 500; text-decoration: none; transition: .2s; }
        .view-filter a.active { background: var(--brown); color: white; }
        .view-filter a:not(.active) { background: rgba(255,255,255,.35); color: var(--text); border: 1px solid rgba(0,0,0,.08); }
        .view-filter a:not(.active):hover { background: rgba(255,255,255,.6); }

        .stars { color: #c8952a; letter-spacing: 1px; }
        .td-trunc { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    </style>
</head>
<body>

<div class="a-layout">

    <aside class="a-sidebar">
        <div class="a-logo">Ceramo <small>ADMIN PANEL</small></div>
        <nav class="a-nav">
            <div class="a-nav-section">Обзор</div>
            <a href="admin.php?tab=dashboard" class="<?= $tab==='dashboard'?'active':'' ?>">Дашборд</a>

            <div class="a-nav-section">Таблицы БД</div>
            <a href="admin.php?tab=users"     class="<?= $tab==='users'?'active':'' ?>">Пользователи</a>
            <a href="admin.php?tab=workshops"  class="<?= $tab==='workshops'?'active':'' ?>">Мастер-классы</a>
            <a href="admin.php?tab=schedule"   class="<?= $tab==='schedule'?'active':'' ?>">Расписание</a>
            <a href="admin.php?tab=bookings"   class="<?= $tab==='bookings'?'active':'' ?>">Записи</a>
            <a href="admin.php?tab=reviews"    class="<?= $tab==='reviews'?'active':'' ?>">Отзывы</a>

            <div class="a-nav-section">Представления</div>
            <a href="admin.php?tab=view1" class="<?= $tab==='view1'?'active':'' ?>">По типу</a>
            <a href="admin.php?tab=view2" class="<?= $tab==='view2'?'active':'' ?>">Популярные</a>
            <a href="admin.php?tab=view3" class="<?= $tab==='view3'?'active':'' ?>">Расписание+</a>
            <a href="admin.php?tab=view4" class="<?= $tab==='view4'?'active':'' ?>">Активные клиенты</a>
            <a href="admin.php?tab=view5" class="<?= $tab==='view5'?'active':'' ?>">Отзывы+</a>

            <div class="a-nav-section">Аккаунт</div>
            <a href="profile.php">Профиль</a>
            <a href="index.php">На сайт</a>
            <a href="logout.php">Выйти</a>
        </nav>
        <div class="a-nav-footer"><?= htmlspecialchars($user['name']) ?></div>
    </aside>

    <main class="a-main">

        <?php if ($msg): ?>
            <div class="a-msg"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <?php ?>
        <?php if ($tab === 'dashboard'): ?>
            <h1 class="a-title">Дашборд</h1>
            <p class="a-subtitle">Общая статистика студии</p>

            <div class="stats-grid">
                <div class="stat-card"><div class="stat-num"><?= $stats['users'] ?></div><div class="stat-lbl">Пользователей</div></div>
                <div class="stat-card"><div class="stat-num"><?= $stats['workshops'] ?></div><div class="stat-lbl">Мастер-классов</div></div>
                <div class="stat-card"><div class="stat-num"><?= $stats['schedule'] ?></div><div class="stat-lbl">Занятий</div></div>
                <div class="stat-card"><div class="stat-num"><?= $stats['bookings'] ?></div><div class="stat-lbl">Всего записей</div></div>
                <div class="stat-card"><div class="stat-num"><?= $stats['confirmed'] ?></div><div class="stat-lbl">Активных записей</div></div>
                <div class="stat-card"><div class="stat-num"><?= $stats['reviews'] ?></div><div class="stat-lbl">Отзывов</div></div>
            </div>

            <h2 style="font-family:'Cormorant Garamond',serif; font-size:32px; margin-bottom:16px;">Последние записи</h2>
            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Клиент</th><th>Мастер-класс</th><th>Дата</th><th>Статус</th></tr></thead>
                    <tbody>
                        <?php foreach ($recent as $r): ?>
                            <tr>
                                <td><?= $r['id'] ?></td>
                                <td><?= htmlspecialchars($r['user_name']) ?></td>
                                <td><?= htmlspecialchars($r['workshop_title']) ?></td>
                                <td><?= $r['date'] ?></td>
                                <td><span class="badge badge-<?= $r['status'] ?>"><?= $r['status']==='confirmed'?'Подтверждено':'Завершено' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'users'): ?>
            <h1 class="a-title">Пользователи</h1>
            <p class="a-subtitle">Управление аккаунтами</p>

            <div class="a-form">
                <h3><?= $editItem ? 'Редактировать пользователя' : 'Добавить пользователя' ?></h3>
                <form method="POST" action="admin.php?tab=users">
                    <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
                    <input type="hidden" name="entity" value="users">
                    <?php if ($editItem): ?><input type="hidden" name="id" value="<?= $editItem['id'] ?>"><?php endif; ?>

                    <div class="f-row">
                        <div>
                            <label class="f-label">Имя и фамилия</label>
                            <input type="text" name="name" class="f-input" value="<?= htmlspecialchars($editItem['name'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="f-label">Email</label>
                            <input type="email" name="email" class="f-input" value="<?= htmlspecialchars($editItem['email'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="f-row">
                        <div>
                            <label class="f-label">Телефон</label>
                            <input type="tel" name="phone" class="f-input" value="<?= htmlspecialchars($editItem['phone'] ?? '') ?>">
                        </div>
                        <div>
                            <label class="f-label">Роль</label>
                            <select name="role" class="f-input">
                                <option value="user" <?= ($editItem['role']??'user')==='user'?'selected':'' ?>>Клиент</option>
                                <option value="admin" <?= ($editItem['role']??'')==='admin'?'selected':'' ?>>Администратор</option>
                            </select>
                        </div>
                    </div>
                    <div class="f-row">
                        <div>
                            <label class="f-label">Пароль <?= $editItem ? '(оставьте пустым)' : '' ?></label>
                            <input type="password" name="password" class="f-input" <?= $editItem?'':'required' ?>>
                        </div>
                        <div>
                            <label class="f-label">Дата регистрации</label>
                            <input type="date" name="created_at" class="f-input" value="<?= htmlspecialchars($editItem['created_at'] ?? date('Y-m-d')) ?>">
                        </div>
                    </div>
                    <div class="f-btns">
                        <button type="submit" class="btn btn-save">Сохранить</button>
                        <?php if ($editItem): ?><a href="admin.php?tab=users" class="btn btn-cancel">Отмена</a><?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Телефон</th><th>Роль</th><th>Дата рег.</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td><?= htmlspecialchars($row['phone'] ?? '—') ?></td>
                                <td><span class="badge badge-<?= $row['role'] ?>"><?= $row['role']==='admin'?'Админ':'Клиент' ?></span></td>
                                <td><?= $row['created_at'] ?></td>
                                <td class="act">
                                    <a href="admin.php?tab=users&edit=<?= $row['id'] ?>" class="btn-sm btn-edit">Изменить</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="entity" value="users">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button class="btn-sm btn-del">Удалить</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'workshops'): ?>
            <h1 class="a-title">Мастер-классы</h1>
            <p class="a-subtitle">Каталог программ студии</p>

            <div class="a-form">
                <h3><?= $editItem ? 'Редактировать мастер-класс' : 'Добавить мастер-класс' ?></h3>
                <form method="POST" action="admin.php?tab=workshops">
                    <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
                    <input type="hidden" name="entity" value="workshops">
                    <?php if ($editItem): ?><input type="hidden" name="id" value="<?= $editItem['id'] ?>"><?php endif; ?>

                    <div class="f-row">
                        <div>
                            <label class="f-label">Название</label>
                            <input type="text" name="title" class="f-input" value="<?= htmlspecialchars($editItem['title'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="f-label">Тип</label>
                            <input type="text" name="type" class="f-input" value="<?= htmlspecialchars($editItem['type'] ?? '') ?>" required>
                        </div>
                    </div>
                    <label class="f-label">Описание</label>
                    <input type="text" name="description" class="f-input" value="<?= htmlspecialchars($editItem['description'] ?? '') ?>">
                    <div class="f-row">
                        <div>
                            <label class="f-label">Длительность (мин)</label>
                            <input type="number" name="duration" class="f-input" value="<?= htmlspecialchars($editItem['duration'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="f-label">Цена (руб)</label>
                            <input type="number" name="price" class="f-input" value="<?= htmlspecialchars($editItem['price'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="f-row">
                        <div>
                            <label class="f-label">Макс. участников</label>
                            <input type="number" name="max_participants" class="f-input" value="<?= htmlspecialchars($editItem['max_participants'] ?? '') ?>" required>
                        </div>
                        <div>
                            <label class="f-label">Мастер</label>
                            <input type="text" name="master" class="f-input" value="<?= htmlspecialchars($editItem['master'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="f-btns">
                        <button type="submit" class="btn btn-save">Сохранить</button>
                        <?php if ($editItem): ?><a href="admin.php?tab=workshops" class="btn btn-cancel">Отмена</a><?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Название</th><th>Тип</th><th>Длит.</th><th>Цена</th><th>Мест</th><th>Мастер</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['title']) ?></td>
                                <td><?= htmlspecialchars($row['type']) ?></td>
                                <td><?= $row['duration'] ?> мин</td>
                                <td><?= number_format($row['price'],0,'.','&nbsp;') ?> ₽</td>
                                <td><?= $row['max_participants'] ?></td>
                                <td><?= htmlspecialchars($row['master']) ?></td>
                                <td class="act">
                                    <a href="admin.php?tab=workshops&edit=<?= $row['id'] ?>" class="btn-sm btn-edit">Изменить</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="entity" value="workshops">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button class="btn-sm btn-del">Удалить</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'schedule'): ?>
            <h1 class="a-title">Расписание</h1>
            <p class="a-subtitle">Запланированные занятия</p>

            <div class="a-form">
                <h3><?= $editItem ? 'Редактировать занятие' : 'Добавить занятие' ?></h3>
                <form method="POST" action="admin.php?tab=schedule">
                    <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
                    <input type="hidden" name="entity" value="schedule">
                    <?php if ($editItem): ?><input type="hidden" name="id" value="<?= $editItem['id'] ?>"><?php endif; ?>

                    <label class="f-label">Мастер-класс</label>
                    <select name="workshop_id" class="f-input" required>
                        <option value="">— выберите —</option>
                        <?php foreach ($allWorkshops as $ws): ?>
                            <option value="<?= $ws['id'] ?>" <?= ($editItem['workshop_id']??0)==$ws['id']?'selected':'' ?>>
                                <?= htmlspecialchars($ws['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="f-row">
                        <div>
                            <label class="f-label">Дата</label>
                            <input type="date" name="date" class="f-input" value="<?= $editItem['date'] ?? '' ?>" required>
                        </div>
                        <div>
                            <label class="f-label">Время</label>
                            <input type="time" name="time" class="f-input" value="<?= substr($editItem['time'] ?? '', 0, 5) ?>" required>
                        </div>
                    </div>
                    <label class="f-label">Свободных мест</label>
                    <input type="number" name="seats_left" class="f-input" value="<?= $editItem['seats_left'] ?? '' ?>" required>
                    <div class="f-btns">
                        <button type="submit" class="btn btn-save">Сохранить</button>
                        <?php if ($editItem): ?><a href="admin.php?tab=schedule" class="btn btn-cancel">Отмена</a><?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Мастер-класс</th><th>Дата</th><th>Время</th><th>Свободных мест</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['workshop_title']) ?></td>
                                <td><?= $row['date'] ?></td>
                                <td><?= substr($row['time'],0,5) ?></td>
                                <td><?= $row['seats_left'] ?></td>
                                <td class="act">
                                    <a href="admin.php?tab=schedule&edit=<?= $row['id'] ?>" class="btn-sm btn-edit">Изменить</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="entity" value="schedule">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button class="btn-sm btn-del">Удалить</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'bookings'): ?>
            <h1 class="a-title">Записи клиентов</h1>
            <p class="a-subtitle">Все записи на мастер-классы</p>

            <div class="a-form">
                <h3><?= $editItem ? 'Редактировать запись' : 'Добавить запись' ?></h3>
                <form method="POST" action="admin.php?tab=bookings">
                    <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
                    <input type="hidden" name="entity" value="bookings">
                    <?php if ($editItem): ?><input type="hidden" name="id" value="<?= $editItem['id'] ?>"><?php endif; ?>

                    <div class="f-row">
                        <div>
                            <label class="f-label">Пользователь</label>
                            <select name="user_id" class="f-input" required>
                                <option value="">— выберите —</option>
                                <?php foreach ($allUsers as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= ($editItem['user_id']??0)==$u['id']?'selected':'' ?>>
                                        <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="f-label">Занятие</label>
                            <select name="schedule_id" class="f-input" required>
                                <option value="">— выберите —</option>
                                <?php foreach ($allSchedule as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= ($editItem['schedule_id']??0)==$s['id']?'selected':'' ?>>
                                        <?= htmlspecialchars($s['title']) ?> — <?= $s['date'] ?> <?= substr($s['time'],0,5) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="f-row">
                        <div>
                            <label class="f-label">Статус</label>
                            <select name="status" class="f-input">
                                <option value="confirmed" <?= ($editItem['status']??'')==='confirmed'?'selected':'' ?>>Подтверждено</option>
                                <option value="completed" <?= ($editItem['status']??'')==='completed'?'selected':'' ?>>Завершено</option>
                            </select>
                        </div>
                        <div>
                            <label class="f-label">Дата записи</label>
                            <input type="date" name="created_at" class="f-input" value="<?= $editItem['created_at'] ?? date('Y-m-d') ?>">
                        </div>
                    </div>
                    <label class="f-label">Результат работы</label>
                    <input type="text" name="work_result" class="f-input" value="<?= htmlspecialchars($editItem['work_result'] ?? '') ?>">
                    <div class="f-btns">
                        <button type="submit" class="btn btn-save">Сохранить</button>
                        <?php if ($editItem): ?><a href="admin.php?tab=bookings" class="btn btn-cancel">Отмена</a><?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Клиент</th><th>Мастер-класс</th><th>Дата</th><th>Статус</th><th>Результат</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['user_name']) ?></td>
                                <td><?= htmlspecialchars($row['workshop_title']) ?></td>
                                <td><?= $row['date'] ?></td>
                                <td><span class="badge badge-<?= $row['status'] ?>"><?= $row['status']==='confirmed'?'Подтверждено':'Завершено' ?></span></td>
                                <td class="td-trunc"><?= htmlspecialchars($row['work_result'] ?? '—') ?></td>
                                <td class="act">
                                    <a href="admin.php?tab=bookings&edit=<?= $row['id'] ?>" class="btn-sm btn-edit">Изменить</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="entity" value="bookings">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button class="btn-sm btn-del">Удалить</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'reviews'): ?>
            <h1 class="a-title">Отзывы</h1>
            <p class="a-subtitle">Отзывы клиентов о мастер-классах</p>

            <div class="a-form">
                <h3><?= $editItem ? 'Редактировать отзыв' : 'Добавить отзыв' ?></h3>
                <form method="POST" action="admin.php?tab=reviews">
                    <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'add' ?>">
                    <input type="hidden" name="entity" value="reviews">
                    <?php if ($editItem): ?><input type="hidden" name="id" value="<?= $editItem['id'] ?>"><?php endif; ?>

                    <div class="f-row">
                        <div>
                            <label class="f-label">Пользователь</label>
                            <select name="user_id" class="f-input" required>
                                <option value="">— выберите —</option>
                                <?php foreach ($allUsers as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= ($editItem['user_id']??0)==$u['id']?'selected':'' ?>>
                                        <?= htmlspecialchars($u['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="f-label">Мастер-класс</label>
                            <select name="workshop_id" class="f-input" required>
                                <option value="">— выберите —</option>
                                <?php foreach ($allWorkshops as $ws): ?>
                                    <option value="<?= $ws['id'] ?>" <?= ($editItem['workshop_id']??0)==$ws['id']?'selected':'' ?>>
                                        <?= htmlspecialchars($ws['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="f-row">
                        <div>
                            <label class="f-label">Оценка</label>
                            <select name="rating" class="f-input" required>
                                <?php foreach ([5,4,3,2,1] as $r): ?>
                                    <option value="<?= $r ?>" <?= ($editItem['rating']??5)==$r?'selected':'' ?>><?= $r ?> — <?= ['','Ужасно','Плохо','Нормально','Хорошо','Отлично'][$r] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="f-label">Дата</label>
                            <input type="date" name="created_at" class="f-input" value="<?= isset($editItem['created_at']) ? date('Y-m-d', strtotime($editItem['created_at'])) : date('Y-m-d') ?>">
                        </div>
                    </div>
                    <label class="f-label">Текст отзыва</label>
                    <textarea name="text" class="f-input" rows="3" required><?= htmlspecialchars($editItem['text'] ?? '') ?></textarea>
                    <div class="f-btns">
                        <button type="submit" class="btn btn-save">Сохранить</button>
                        <?php if ($editItem): ?><a href="admin.php?tab=reviews" class="btn btn-cancel">Отмена</a><?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Автор</th><th>Мастер-класс</th><th>Оценка</th><th>Отзыв</th><th>Дата</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['user_name']) ?></td>
                                <td><?= htmlspecialchars($row['workshop_title']) ?></td>
                                <td><span class="stars"><?= str_repeat('★', $row['rating']) ?><?= str_repeat('☆', 5-$row['rating']) ?></span></td>
                                <td class="td-trunc"><?= htmlspecialchars($row['text']) ?></td>
                                <td><?= date('d.m.Y', strtotime($row['created_at'])) ?></td>
                                <td class="act">
                                    <a href="admin.php?tab=reviews&edit=<?= $row['id'] ?>" class="btn-sm btn-edit">Изменить</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="entity" value="reviews">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button class="btn-sm btn-del">Удалить</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'view1'): ?>
            <h1 class="a-title">По типу</h1>
            <p class="a-subtitle">Запрос 1 — мастер-классы, отфильтрованные по типу</p>

            <div class="view-filter">
                <a href="admin.php?tab=view1" class="<?= empty($_GET['type'])?'active':'' ?>">Все</a>
                <?php foreach ($types as $t): ?>
                    <a href="admin.php?tab=view1&type=<?= urlencode($t) ?>" class="<?= ($_GET['type']??'')===$t?'active':'' ?>"><?= htmlspecialchars($t) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Название</th><th>Тип</th><th>Описание</th><th>Цена</th><th>Длит.</th><th>Мастер</th><th>Мест</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['title']) ?></td>
                                <td><?= htmlspecialchars($row['type']) ?></td>
                                <td class="td-trunc"><?= htmlspecialchars($row['description']) ?></td>
                                <td><?= number_format($row['price'],0,'.','&nbsp;') ?> ₽</td>
                                <td><?= $row['duration'] ?> мин</td>
                                <td><?= htmlspecialchars($row['master']) ?></td>
                                <td><?= $row['max_participants'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'view2'): ?>
            <h1 class="a-title">Популярные</h1>
            <p class="a-subtitle">Запрос 2 — мастер-классы по количеству записей</p>
            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>Место</th><th>Название</th><th>Тип</th><th>Цена</th><th>Мастер</th><th>Записей</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $i => $row): ?>
                            <tr>
                                <td><?= $i+1 ?></td>
                                <td><?= htmlspecialchars($row['title']) ?></td>
                                <td><?= htmlspecialchars($row['type']) ?></td>
                                <td><?= number_format($row['price'],0,'.','&nbsp;') ?> ₽</td>
                                <td><?= htmlspecialchars($row['master']) ?></td>
                                <td><strong><?= $row['bookings_count'] ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'view3'): ?>
            <h1 class="a-title">Расписание+</h1>
            <p class="a-subtitle">Запрос 3 — расписание с деталями мастер-классов</p>
            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>Дата</th><th>Время</th><th>Мастер-класс</th><th>Тип</th><th>Мастер</th><th>Мест</th><th>Цена</th><th>Записей</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><?= $row['date'] ?></td>
                                <td><?= substr($row['time'],0,5) ?></td>
                                <td><?= htmlspecialchars($row['workshop_title']) ?></td>
                                <td><?= htmlspecialchars($row['type']) ?></td>
                                <td><?= htmlspecialchars($row['master']) ?></td>
                                <td><?= $row['seats_left'] ?></td>
                                <td><?= number_format($row['price'],0,'.','&nbsp;') ?> ₽</td>
                                <td><?= $row['booked_seats'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'view4'): ?>
            <h1 class="a-title">Активные клиенты</h1>
            <p class="a-subtitle">Запрос 4 — клиенты с подтверждёнными записями</p>
            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Телефон</th><th>Всего записей</th><th>Последняя запись</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td><?= htmlspecialchars($row['phone'] ?? '—') ?></td>
                                <td><?= $row['total_bookings'] ?></td>
                                <td><?= date('d.m.Y', strtotime($row['last_booking'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php ?>
        <?php elseif ($tab === 'view5'): ?>
            <h1 class="a-title">Отзывы+</h1>
            <p class="a-subtitle">Запрос 5 — отзывы с данными автора и мастер-класса</p>
            <div class="tbl-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Автор</th><th>Email</th><th>Мастер-класс</th><th>Оценка</th><th>Отзыв</th><th>Дата</th></tr></thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($row['user_name']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td><?= htmlspecialchars($row['workshop_title']) ?></td>
                                <td><span class="stars"><?= str_repeat('★', $row['rating']) ?><?= str_repeat('☆', 5-$row['rating']) ?></span></td>
                                <td class="td-trunc"><?= htmlspecialchars($row['text']) ?></td>
                                <td><?= date('d.m.Y', strtotime($row['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </main>
</div>

</body>
</html>