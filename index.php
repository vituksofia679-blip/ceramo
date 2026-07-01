<?php 
require_once 'config.php'; 
require_once 'functions.php'; 
?>

<?php include 'header.php'; ?>

    <!-- HERO -->
    <section class="hero">
        <div class="hero-content">
            <h1>Тепло глины.<br>Искусство руками.</h1>
            <p>Современная студия керамики в минималистичной эстетике.<br>
               Создавайте чашки, вазы и уникальные изделия вместе с Ceramo.</p>
            <a href="workshops.php" class="btn">Записаться</a>
        </div>
    </section>

    <!-- О студии -->
    <section class="section">
        <div class="section-title">
            <h2>О студии</h2>
        </div>
        <div class="about-grid">
            <div class="card">
                <h3>Творческое пространство</h3>
                <p>Просторная студия с профессиональными кругами, печами и атмосферой спокойствия.</p>
            </div>
            <div class="card">
                <h3>Для начинающих</h3>
                <p>Мы обучаем с нуля и сопровождаем на каждом этапе.</p>
            </div>
            <div class="card">
                <h3>Авторские изделия</h3>
                <p>Создавайте уникальную керамику для себя или в подарок.</p>
            </div>
        </div>
    </section>

    <!-- Почему выбирают -->
    <section class="section">
        <div class="section-title">
            <h2>Почему выбирают Ceramo</h2>
        </div>
        <div class="about-grid">
            <div class="card">
                <h3>Небольшие группы</h3>
                <p>До 8 человек в группе. Мастер успевает уделить внимание каждому участнику.</p>
            </div>
            <div class="card">
                <h3>Материалы включены</h3>
                <p>Глина, инструменты, глазури и обжиг уже входят в стоимость занятий.</p>
            </div>
            <div class="card">
                <h3>Профессиональное оборудование</h3>
                <p>Современные гончарные круги, печи для обжига и качественные материалы.</p>
            </div>
        </div>
    </section>

    <!-- Статистика -->
    <section class="stats section">
        <div class="stat-box">
            <h2>100+</h2>
            <p>учеников</p>
        </div>
        <div class="stat-box">
            <h2>500+</h2>
            <p>изделий создано</p>
        </div>
        <div class="stat-box">
            <h2>6+</h2>
            <p>мастер-классов</p>
        </div>
        <div class="stat-box">
            <h2>1</h2>
            <p>год работы</p>
        </div>
    </section>

    <!-- Наши работы -->
    <section class="gallery-preview section">
        <div class="section-title">
            <h2>Наши работы</h2>
        </div>
        <div class="gallery-grid">
            <div class="gallery-card">
                <img src="img/index1ph.jpg" alt="">
                <h3>Авторская кружка</h3>
                <p>Работа ученика курса по гончарному кругу.</p>
            </div>
            <div class="gallery-card">
                <img src="img/index2ph.jpg" alt="">
                <h3>Авторские тарелки</h3>
                <p>Ручная лепка и натуральная глазурь.</p>
            </div>
            <div class="gallery-card">
                <img src="img/index3ph.jpg" alt="">
                <h3>Ваза</h3>
                <p>Интересный вариант для интерьера.</p>
            </div>
            <div class="gallery-card">
                <img src="img/index4ph.jpg" alt="">
                <h3>Подсвечник</h3>
                <p>Минималистичный интерьерный декор.</p>
            </div>
        </div>
    </section>

    <!-- Цитата -->
    <section class="section">
        <div class="cta-box">
            <h2>Керамика помогает замедлиться, почувствовать материал и создать вещь, которая будет радовать долгие годы.</h2>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta section">
        <div class="cta-box">
            <h2>Начните создавать уже сегодня</h2>
            <p>Первый мастер-класс для новых участников со скидкой 20%</p>
            <a href="workshops.php" class="btn">Стать участником</a>
        </div>
    </section>

    <!-- История студии -->
    <section class="section">
        <div class="section-title">
            <h2>История студии</h2>
        </div>
        <div class="card">
            <p>
                Ceramo появилась как небольшая творческая мастерская для людей, 
                которые хотели отвлечься от повседневной суеты и попробовать себя 
                в керамике. Сегодня студия объединяет начинающих мастеров, 
                художников и всех, кто ценит ручной труд и эстетику авторских изделий.
            </p>
            <br>
            <p>
                Мы верим, что работа с глиной помогает раскрывать творческий потенциал, 
                развивать внимание к деталям и получать удовольствие от процесса создания.
            </p>
        </div>
    </section>

<?php include 'footer.php'; ?>