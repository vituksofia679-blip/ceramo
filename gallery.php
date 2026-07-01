<?php
require_once 'config.php';
require_once 'functions.php';
?>
<?php require_once 'header.php'; ?>

<div class="page-header">
    <h1>Галерея работ</h1>
    <p>
        Здесь собраны работы наших учеников и мастеров.
        Каждое изделие создаётся вручную и обладает уникальным характером.
    </p>
</div>

<!-- КОЛЛЕКЦИИ -->
<section class="section">

    <div class="section-title">
        <h2>Наши коллекции</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Посуда</h3>
            <p>Кружки, тарелки, миски и сервировочные наборы для повседневного использования.</p>
        </div>

        <div class="card">
            <h3>Декор</h3>
            <p>Подсвечники, интерьерные композиции и декоративные элементы.</p>
        </div>

        <div class="card">
            <h3>Авторские изделия</h3>
            <p>Эксклюзивные работы, созданные в единственном экземпляре.</p>
        </div>

    </div>

</section>

<!-- ГАЛЕРЕЯ -->
<section class="gallery-full section">

    <div class="gallery-card">
        <div class="gallery-img-wrap">
            <img src="img/index1ph.jpg" alt="Керамическая кружка">
        </div>
        <h3>Авторская кружка</h3>
        <p>Работа ученика курса по гончарному кругу.</p>
    </div>

    <div class="gallery-card">
        <div class="gallery-img-wrap">
            <img src="img/index2ph.jpg" alt="Тарелки">
        </div>
        <h3>Авторские тарелки</h3>
        <p>Ручная лепка и натуральная глазурь.</p>
    </div>

    <div class="gallery-card">
        <div class="gallery-img-wrap">
            <img src="img/gal3ph.jpg" alt="Посуда">
        </div>
        <h3>Коллекция посуды</h3>
        <p>Комплект для сервировки стола.</p>
    </div>

    <div class="gallery-card">
        <div class="gallery-img-wrap">
            <img src="img/gal4ph.jpg" alt="Подставка">
        </div>
        <h3>Подставка для украшений</h3>
        <p>Минималистичный интерьерный декор.</p>
    </div>

    <div class="gallery-card">
        <div class="gallery-img-wrap">
            <img src="img/gal5ph.jpg" alt="Чайный сервиз">
        </div>
        <h3>Маленький чайный сервиз</h3>
        <p>Создан на мастер-классе для начинающих.</p>
    </div>

    <div class="gallery-card">
        <div class="gallery-img-wrap">
            <img src="img/gal6ph.jpg" alt="Керамика">
        </div>
        <h3>Авторская серия</h3>
        <p>Уникальные изделия ручной работы.</p>
    </div>

</section>

<!-- ТЕХНИКИ -->
<section class="section">

    <div class="section-title">
        <h2>Техники, которые мы используем</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Гончарный круг</h3>
            <p>Традиционная техника создания симметричных изделий из глины.</p>
        </div>

        <div class="card">
            <h3>Ручная лепка</h3>
            <p>Свободная работа с материалом для создания уникальных форм.</p>
        </div>

        <div class="card">
            <h3>Глазурование</h3>
            <p>Покрытие изделий декоративными и защитными глазурями.</p>
        </div>

    </div>

</section>

<!-- СТАТИСТИКА -->
<section class="stats section">

    <div class="stat-box">
        <h2>500+</h2>
        <p>готовых изделий</p>
    </div>

    <div class="stat-box">
        <h2>100+</h2>
        <p>учеников</p>
    </div>

    <div class="stat-box">
        <h2>50+</h2>
        <p>авторских проектов</p>
    </div>

    <div class="stat-box">
        <h2>6+</h2>
        <p>направлений обучения</p>
    </div>

</section>

<!-- CTA -->
<section class="section">

    <div class="cta-box">
        <h2>Создайте свою первую работу вместе с Ceramo</h2>
        <p>Запишитесь на мастер-класс и воплотите собственную идею в керамике.</p>
        <?php if ($user): ?>
            <a href="profile.php" class="btn">Перейти в личный кабинет</a>
        <?php else: ?>
            <a href="register.php" class="btn">Записаться</a>
        <?php endif; ?>
    </div>

</section>

<?php require_once 'footer.php'; ?>