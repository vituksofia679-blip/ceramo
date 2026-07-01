<?php
require_once 'config.php';
require_once 'functions.php';

// Все мастер-классы из БД через представление view_workshops_by_type (сортировка по типу)
$stmt = $pdo->query("SELECT * FROM view_workshops_by_type ORDER BY type ASC, title ASC");
$workshops = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Уникальные типы для фильтра
$typesStmt = $pdo->query("SELECT DISTINCT type FROM workshops ORDER BY type ASC");
$types = $typesStmt->fetchAll(PDO::FETCH_COLUMN);

// Фильтр по типу
$filterType = isset($_GET['type']) ? $_GET['type'] : '';
if ($filterType) {
    $stmt = $pdo->prepare("SELECT * FROM view_workshops_by_type WHERE type = ? ORDER BY title ASC");
    $stmt->execute([$filterType]);
    $workshops = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<?php require_once 'header.php'; ?>

<div class="page-header">
    <h1>Мастер-классы</h1>
    <p>
        Изучайте искусство керамики вместе с опытными мастерами.
        Все программы подходят как новичкам, так и тем,
        кто уже знаком с работой с глиной.
    </p>
</div>

<!-- ФИЛЬТР -->
<section class="section">
    <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 40px;">
        <a href="workshops.php" class="btn <?= $filterType === '' ? '' : 'btn-outline' ?>">Все</a>
        <?php foreach ($types as $type): ?>
            <a href="workshops.php?type=<?= urlencode($type) ?>"
               class="btn <?= $filterType === $type ? '' : 'btn-outline' ?>">
                <?= htmlspecialchars($type) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- КАРТОЧКИ МАСТЕР-КЛАССОВ ИЗ БД -->
    <div class="workshop-grid">

        <?php if (empty($workshops)): ?>
            <div class="workshop-card" style="grid-column: 1/-1; text-align:center; opacity:.6;">
                <h2>Мастер-классов не найдено</h2>
                <p>Попробуйте выбрать другой тип.</p>
            </div>
        <?php else: ?>
            <?php foreach ($workshops as $ws): ?>
                <div class="workshop-card">
                    <h2><?= htmlspecialchars($ws['title']) ?></h2>
                    <p><?= htmlspecialchars($ws['description']) ?></p>
                    <p><strong>Длительность:</strong> <?= (int)$ws['duration'] ?> мин</p>
                    <p><strong>Тип:</strong> <?= htmlspecialchars($ws['type']) ?></p>
                    <p><strong>Мастер:</strong> <?= htmlspecialchars($ws['master']) ?></p>
                    <p><strong>Группа:</strong> до <?= (int)$ws['max_participants'] ?> человек</p>
                    <p style="margin-top: 14px;">
                        <strong style="font-size: 20px;"><?= number_format($ws['price'], 0, '.', ' ') ?> ₽</strong>
                    </p>
                    <?php if ($user): ?>
                        <a href="profile.php" class="btn" style="margin-top: 16px; display: inline-block;">Записаться</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline" style="margin-top: 16px; display: inline-block;">Войти для записи</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>
</section>

<!-- ЧТО ВЫ ПОЛУЧИТЕ -->
<section class="section">

    <div class="section-title">
        <h2>Что вы получите</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Практический опыт</h3>
            <p>Работа с настоящей керамикой и профессиональными инструментами.</p>
        </div>

        <div class="card">
            <h3>Собственное изделие</h3>
            <p>После обжига вы сможете забрать свою работу домой.</p>
        </div>

        <div class="card">
            <h3>Поддержка мастера</h3>
            <p>Помощь и рекомендации на всех этапах создания изделия.</p>
        </div>

    </div>

</section>

<!-- ПОЧЕМУ МЫ -->
<section class="section">

    <div class="section-title">
        <h2>Почему наши мастер-классы особенные</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Маленькие группы</h3>
            <p>До 8 человек для комфортного обучения.</p>
        </div>

        <div class="card">
            <h3>Все материалы включены</h3>
            <p>Вам не нужно ничего покупать дополнительно.</p>
        </div>

        <div class="card">
            <h3>Уютная атмосфера</h3>
            <p>Светлое пространство и творческое окружение.</p>
        </div>

    </div>

</section>

<!-- FAQ -->
<section class="section">

    <div class="section-title">
        <h2>Часто задаваемые вопросы</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Можно ли без опыта?</h3>
            <p>Да, большинство мастер-классов рассчитаны на новичков.</p>
        </div>

        <div class="card">
            <h3>Когда можно забрать изделие?</h3>
            <p>Обычно через 2–3 недели после обжига.</p>
        </div>

        <div class="card">
            <h3>Что нужно взять с собой?</h3>
            <p>Только хорошее настроение.</p>
        </div>

    </div>

</section>

<!-- CTA -->
<section class="section">

    <div class="cta-box">
        <h2>Готовы создать своё первое изделие?</h2>
        <p>Выберите мастер-класс и начните знакомство с керамикой уже сегодня.</p>
        <?php if ($user): ?>
            <a href="profile.php" class="btn">Перейти в личный кабинет</a>
        <?php else: ?>
            <a href="register.php" class="btn">Записаться</a>
        <?php endif; ?>
    </div>

</section>

<?php require_once 'footer.php'; ?>