<?php
require_once 'config.php';
require_once 'functions.php';

// Получаем расписание из представления view_full_schedule
$stmt = $pdo->query("SELECT * FROM view_full_schedule ORDER BY date ASC, time ASC");
$schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем уникальные типы для фильтра
$typesStmt = $pdo->query("SELECT DISTINCT type FROM view_full_schedule ORDER BY type");
$types = $typesStmt->fetchAll(PDO::FETCH_COLUMN);

// Фильтр по типу (если выбран)
$filterType = isset($_GET['type']) ? $_GET['type'] : '';
if ($filterType) {
    $stmt = $pdo->prepare("SELECT * FROM view_full_schedule WHERE type = ? ORDER BY date ASC, time ASC");
    $stmt->execute([$filterType]);
    $schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ближайшие занятия — берём из view_full_schedule, только будущие, по 3 штуки
$upcomingStmt = $pdo->query("
    SELECT * FROM view_full_schedule 
    WHERE date >= CURDATE() 
    ORDER BY date ASC, time ASC 
    LIMIT 3
");
$upcoming = $upcomingStmt->fetchAll(PDO::FETCH_ASSOC);

// Функция: форматируем дату красиво
function formatDate($dateStr) {
    $months = [
        1=>'января',2=>'февраля',3=>'марта',4=>'апреля',
        5=>'мая',6=>'июня',7=>'июля',8=>'августа',
        9=>'сентября',10=>'октября',11=>'ноября',12=>'декабря'
    ];
    $days = ['Вс','Пн','Вт','Ср','Чт','Пт','Сб'];
    $ts = strtotime($dateStr);
    $d = (int)date('j', $ts);
    $m = (int)date('n', $ts);
    $dow = (int)date('w', $ts);
    return $days[$dow] . ', ' . $d . ' ' . $months[$m];
}

// Форматируем время (убираем секунды если есть)
function formatTime($timeStr) {
    return substr($timeStr, 0, 5);
}
?>
<?php require_once 'header.php'; ?>

<div class="page-header">
    <h1>Расписание занятий</h1>
    <p>
        Выберите удобное время и направление.
        Все занятия подходят как новичкам, так и тем,
        кто уже имеет опыт работы с керамикой.
    </p>
</div>

<!-- ФИЛЬТР ПО ТИПУ -->
<section class="section">
    <div class="section-title">
        <h2>Все занятия</h2>
    </div>

    <form method="GET" class="schedule-filter" style="margin-bottom: 30px; display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
        <a href="schedule.php" class="btn <?= $filterType === '' ? '' : 'btn-outline' ?>">Все типы</a>
        <?php foreach ($types as $type): ?>
            <a href="schedule.php?type=<?= urlencode($type) ?>" 
               class="btn <?= $filterType === $type ? '' : 'btn-outline' ?>">
                <?= htmlspecialchars($type) ?>
            </a>
        <?php endforeach; ?>
    </form>

    <!-- ТАБЛИЦА РАСПИСАНИЯ ИЗ БД -->
    <div class="schedule-table">

        <div class="schedule-row header-row">
            <span>Дата</span>
            <span>Время</span>
            <span>Направление</span>
            <span>Мастер</span>
            <span>Мест</span>
            <span>Цена</span>
            <span></span>
        </div>

        <?php if (empty($schedule)): ?>
            <div class="schedule-row" style="justify-content: center; opacity: .6;">
                <span>Занятий по выбранному фильтру не найдено</span>
            </div>
        <?php else: ?>
            <?php foreach ($schedule as $row): ?>
                <?php
                    $seatsLeft = (int)$row['seats_left'];
                    $isFull = $seatsLeft <= 0;
                    $isPast = strtotime($row['date']) < strtotime(date('Y-m-d'));
                ?>
                <div class="schedule-row <?= $isPast ? 'schedule-row--past' : '' ?>">
                    <span><?= formatDate($row['date']) ?></span>
                    <span><?= formatTime($row['time']) ?></span>
                    <span>
                        <strong><?= htmlspecialchars($row['workshop_title']) ?></strong>
                        <small style="display:block; opacity:.6; font-size:12px;"><?= htmlspecialchars($row['type']) ?></small>
                    </span>
                    <span><?= htmlspecialchars($row['master']) ?></span>
                    <span>
                        <?php if ($isFull): ?>
                            <span style="color:#b00; font-weight:500;">Мест нет</span>
                        <?php elseif ($seatsLeft <= 3): ?>
                            <span style="color:#c87a00; font-weight:500;">Осталось <?= $seatsLeft ?></span>
                        <?php else: ?>
                            <span style="color:#1a7a3c;"><?= $seatsLeft ?> мест</span>
                        <?php endif; ?>
                    </span>
                    <span><?= number_format($row['price'], 0, '.', ' ') ?> ₽</span>
                    <span>
                        <?php if (!$isPast && !$isFull): ?>
                            <?php if ($user): ?>
                                <a href="profile.php" class="btn" style="padding: 8px 18px; font-size: 13px;">Записаться</a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-outline" style="padding: 8px 18px; font-size: 13px;">Войти</a>
                            <?php endif; ?>
                        <?php elseif ($isPast): ?>
                            <span style="opacity:.4; font-size:13px;">Прошло</span>
                        <?php else: ?>
                            <span style="opacity:.4; font-size:13px;">Занято</span>
                        <?php endif; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>
</section>

<!-- БЛИЖАЙШИЕ ЗАНЯТИЯ ИЗ БД -->
<section class="section">

    <div class="section-title">
        <h2>Ближайшие занятия</h2>
    </div>

    <div class="about-grid">

        <?php if (empty($upcoming)): ?>
            <div class="card">
                <h3>Нет предстоящих занятий</h3>
                <p>Следите за обновлениями расписания.</p>
            </div>
        <?php else: ?>
            <?php foreach ($upcoming as $row): ?>
                <div class="card">
                    <h3><?= htmlspecialchars($row['workshop_title']) ?></h3>
                    <p>📅 <?= formatDate($row['date']) ?> в <?= formatTime($row['time']) ?></p>
                    <p>👩‍🏫 <?= htmlspecialchars($row['master']) ?></p>
                    <p>⏱ <?= htmlspecialchars($row['type']) ?></p>
                    <p style="margin-top: 10px;">
                        <strong><?= number_format($row['price'], 0, '.', ' ') ?> ₽</strong>
                        &nbsp;·&nbsp;
                        <?php if ((int)$row['seats_left'] > 0): ?>
                            <span style="color:#1a7a3c;">Есть места</span>
                        <?php else: ?>
                            <span style="color:#b00;">Мест нет</span>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>

</section>

<!-- ИНФОРМАЦИЯ ДЛЯ УЧАСТНИКОВ (статика) -->
<section class="section">

    <div class="section-title">
        <h2>Информация для участников</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Для новичков</h3>
            <p>Все занятия рассчитаны на участников без опыта.</p>
        </div>

        <div class="card">
            <h3>Материалы включены</h3>
            <p>Глина, инструменты, глазури и обжиг входят в стоимость.</p>
        </div>

        <div class="card">
            <h3>Небольшие группы</h3>
            <p>До 8 человек в группе для комфортного обучения.</p>
        </div>

        <div class="card">
            <h3>Готовое изделие</h3>
            <p>Через 2–3 недели вы сможете забрать свою работу.</p>
        </div>

    </div>

</section>

<!-- ВОПРОСЫ (статика) -->
<section class="section">

    <div class="section-title">
        <h2>Часто задаваемые вопросы</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Можно ли без опыта?</h3>
            <p>Да, большинство учеников начинают с нуля.</p>
        </div>

        <div class="card">
            <h3>Что взять с собой?</h3>
            <p>Только хорошее настроение — всё остальное уже есть в студии.</p>
        </div>

        <div class="card">
            <h3>Можно прийти компанией?</h3>
            <p>Да, мы проводим групповые и корпоративные мастер-классы.</p>
        </div>

    </div>

</section>

<!-- CTA -->
<section class="section">

    <div class="cta-box">

        <h2>Готовы попробовать себя в керамике?</h2>

        <p>Запишитесь на ближайшее занятие и создайте своё первое изделие.</p>

        <?php if ($user): ?>
            <a href="profile.php" class="btn">Перейти в личный кабинет</a>
        <?php else: ?>
            <a href="register.php" class="btn">Записаться</a>
        <?php endif; ?>

    </div>

</section>

<!-- Доп. стили для таблицы расписания -->
<style>
.schedule-row {
    display: grid;
    grid-template-columns: 1.4fr 0.8fr 2fr 1.5fr 0.8fr 0.9fr 1fr;
    gap: 10px;
    align-items: center;
    padding: 16px 24px;
    border-bottom: 1px solid rgba(0,0,0,.07);
    transition: background .2s;
}
.schedule-row:hover:not(.header-row) {
    background: rgba(255,255,255,.35);
}
.header-row {
    background: var(--brown);
    color: white;
    border-radius: 20px 20px 0 0;
    font-weight: 500;
    font-size: 14px;
}
.schedule-table {
    background: rgba(255,255,255,.25);
    border: 1px solid rgba(255,255,255,.4);
    border-radius: 20px;
    overflow: hidden;
}
.schedule-row:last-child {
    border-bottom: none;
    border-radius: 0 0 20px 20px;
}
.schedule-row--past {
    opacity: .5;
}
@media(max-width: 768px) {
    .schedule-row {
        grid-template-columns: 1fr 1fr;
        font-size: 13px;
    }
    .header-row span:nth-child(n+4) { display: none; }
}
</style>

<?php require_once 'footer.php'; ?>