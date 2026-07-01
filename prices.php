<?php
require_once 'config.php';
require_once 'functions.php';

// Получаем все мастер-классы из БД, сортируем по цене
$stmt = $pdo->query("SELECT * FROM workshops ORDER BY price ASC");
$workshops = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Минимальная и максимальная цена для отображения диапазона
$priceMin = !empty($workshops) ? min(array_column($workshops, 'price')) : 0;
$priceMax = !empty($workshops) ? max(array_column($workshops, 'price')) : 0;
?>
<?php require_once 'header.php'; ?>

<div class="page-header">
    <h1>Стоимость занятий</h1>
    <p>
        Выберите удобный формат обучения —
        от разового мастер-класса до индивидуального сопровождения.
    </p>
</div>

<!-- ТАРИФЫ ИЗ БД -->
<section class="section">

    <div class="section-title">
        <h2>Наши мастер-классы</h2>
    </div>

    <div class="pricing-grid">
        <?php foreach ($workshops as $ws): ?>
            <div class="price-card">
                <h2><?= htmlspecialchars($ws['title']) ?></h2>
                <h3><?= number_format($ws['price'], 0, '.', ' ') ?> ₽</h3>
                <p><?= htmlspecialchars($ws['description']) ?></p>
                <p>⏱ Длительность: <?= (int)$ws['duration'] ?> мин</p>
                <p>👥 До <?= (int)$ws['max_participants'] ?> участников</p>
                <p>👩‍🏫 <?= htmlspecialchars($ws['master']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>

</section>

<!-- ДОПОЛНИТЕЛЬНЫЕ УСЛУГИ (статика) -->
<section class="section">

    <div class="section-title">
        <h2>Дополнительные услуги</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Индивидуальное занятие</h3>
            <p>Полностью персональный урок с мастером.</p>
            <p>Стоимость: 4000 ₽</p>
        </div>

        <div class="card">
            <h3>Семейный мастер-класс</h3>
            <p>Для родителей и детей.</p>
            <p>Стоимость: 6000 ₽</p>
        </div>

        <div class="card">
            <h3>Корпоративное мероприятие</h3>
            <p>Творческий тимбилдинг для компаний.</p>
            <p>От 15000 ₽</p>
        </div>

        <div class="card">
            <h3>Подарочный сертификат</h3>
            <p>Идеальный подарок для любителей творчества.</p>
            <p>От <?= number_format($priceMin, 0, '.', ' ') ?> ₽</p>
        </div>

    </div>

</section>

<!-- ЧТО ВХОДИТ (статика) -->
<section class="section">

    <div class="section-title">
        <h2>Что входит в стоимость</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Материалы</h3>
            <p>Качественная глина, инструменты и расходные материалы.</p>
        </div>

        <div class="card">
            <h3>Глазури</h3>
            <p>Большой выбор цветов и декоративных покрытий.</p>
        </div>

        <div class="card">
            <h3>Обжиг изделий</h3>
            <p>Все изделия проходят профессиональный обжиг.</p>
        </div>

        <div class="card">
            <h3>Помощь мастера</h3>
            <p>Поддержка на каждом этапе создания изделия.</p>
        </div>

    </div>

</section>

<!-- FAQ (статика) -->
<section class="section">

    <div class="section-title">
        <h2>Часто задаваемые вопросы</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Есть ли скрытые платежи?</h3>
            <p>Нет, все основные материалы и обжиг уже включены в стоимость.</p>
        </div>

        <div class="card">
            <h3>Можно ли отменить запись?</h3>
            <p>Да, не позднее чем за 24 часа до начала занятия.</p>
        </div>

        <div class="card">
            <h3>Есть ли скидки?</h3>
            <p>Для постоянных учеников действуют специальные предложения.</p>
        </div>

    </div>

</section>

<!-- CTA -->
<section class="section">

    <div class="cta-box">
        <h2>Начните своё знакомство с керамикой уже сегодня</h2>
        <p>Запишитесь на первое занятие и получите скидку 20%.</p>
        <?php if ($user): ?>
            <a href="profile.php" class="btn">Перейти в личный кабинет</a>
        <?php else: ?>
            <a href="register.php" class="btn">Записаться</a>
        <?php endif; ?>
    </div>

</section>

<?php require_once 'footer.php'; ?>