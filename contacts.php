<?php
require_once 'config.php';
require_once 'functions.php';

// Обработка формы обратной связи
$formSuccess = false;
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$name || !$email || !$message) {
        $formError = 'Пожалуйста, заполните все поля.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Введите корректный email.';
    } else {
        // Форма отправлена — в реальном проекте здесь можно добавить mail() или сохранение в БД
        $formSuccess = true;
    }
}
?>
<?php require_once 'header.php'; ?>

<div class="page-header">
    <h1>Контакты</h1>
    <p>
        Будем рады видеть вас в нашей студии.
        Свяжитесь с нами любым удобным способом или приходите на экскурсию.
    </p>
</div>

<!-- КОНТАКТНЫЕ КАРТОЧКИ -->
<section class="section contacts-wrapper">

    <div class="contact-card">
        <h2>Адрес</h2>
        <p>Москва, ул. Арбат, 24</p>
    </div>

    <div class="contact-card">
        <h2>Телефон</h2>
        <p><a href="tel:+79991234567" style="color:inherit; text-decoration:none;">+7 (999) 123-45-67</a></p>
    </div>

    <div class="contact-card">
        <h2>Email</h2>
        <p><a href="mailto:hello@ceramo.ru" style="color:inherit; text-decoration:none;">hello@ceramo.ru</a></p>
    </div>

    <div class="contact-card">
        <h2>Режим работы</h2>
        <p>Пн–Пт: 10:00–21:00<br>Сб–Вс: 11:00–20:00</p>
    </div>

</section>

<!-- КАК НАС НАЙТИ -->
<section class="section">

    <div class="section-title">
        <h2>Как нас найти</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>На метро</h3>
            <p>5 минут пешком от станции метро «Арбатская».</p>
        </div>

        <div class="card">
            <h3>На автомобиле</h3>
            <p>Рядом расположены городские парковки.</p>
        </div>

        <div class="card">
            <h3>Для гостей</h3>
            <p>Перед первым посещением рекомендуем записаться заранее.</p>
        </div>

    </div>

</section>

<!-- КАРТА -->
<section class="section">

    <div class="section-title">
        <h2>Мы на карте</h2>
    </div>

    <div class="card" style="padding: 0; overflow: hidden;">
        <iframe
            src="https://maps.google.com/maps?q=Арбат%2024%20Москва&t=&z=15&ie=UTF8&iwloc=&output=embed"
            width="100%"
            height="450"
            style="border:0; border-radius:24px; display:block;"
            allowfullscreen=""
            loading="lazy">
        </iframe>
    </div>

</section>

<!-- СОЦСЕТИ -->
<section class="section">

    <div class="section-title">
        <h2>Социальные сети</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Telegram</h3>
            <p>Новости студии, расписание и специальные предложения.</p>
            <a href="#" class="btn btn-outline" style="margin-top:16px; display:inline-block;">Перейти</a>
        </div>

        <div class="card">
            <h3>Instagram</h3>
            <p>Фотографии работ учеников и закулисье мастерской.</p>
            <a href="#" class="btn btn-outline" style="margin-top:16px; display:inline-block;">Перейти</a>
        </div>

        <div class="card">
            <h3>VK</h3>
            <p>Анонсы мероприятий и отзывы участников.</p>
            <a href="#" class="btn btn-outline" style="margin-top:16px; display:inline-block;">Перейти</a>
        </div>

    </div>

</section>

<!-- ФОРМА ОБРАТНОЙ СВЯЗИ -->
<section class="section">

    <div class="section-title">
        <h2>Напишите нам</h2>
    </div>

    <div class="card" style="max-width:700px; margin:auto;">

        <?php if ($formSuccess): ?>
            <div style="background:#e0f5e9; border-radius:16px; padding:20px 24px; color:#1a7a3c; margin-bottom:24px; font-size:15px;">
                ✅ Сообщение отправлено! Мы свяжемся с вами в ближайшее время.
            </div>
        <?php endif; ?>

        <?php if ($formError): ?>
            <div style="background:#ffe0e0; border-radius:16px; padding:20px 24px; color:#b00; margin-bottom:24px; font-size:15px;">
                ⚠️ <?= htmlspecialchars($formError) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="contacts.php">

            <input
                type="text"
                name="name"
                placeholder="Ваше имя"
                class="form-input"
                value="<?= htmlspecialchars($_POST['name'] ?? ($user ? $user['name'] : '')) ?>"
                required
            >

            <input
                type="email"
                name="email"
                placeholder="Ваш Email"
                class="form-input"
                value="<?= htmlspecialchars($_POST['email'] ?? ($user ? $user['email'] : '')) ?>"
                required
            >

            <textarea
                name="message"
                rows="6"
                placeholder="Ваше сообщение"
                class="form-input"
                required
            ><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>

            <button class="btn" type="submit">Отправить сообщение</button>

        </form>

    </div>

</section>

<!-- FAQ -->
<section class="section">

    <div class="section-title">
        <h2>Часто задаваемые вопросы</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Нужно ли записываться заранее?</h3>
            <p>Да, количество мест на мастер-классах ограничено.</p>
        </div>

        <div class="card">
            <h3>Есть ли парковка рядом?</h3>
            <p>Да, возле студии находятся платные городские парковки.</p>
        </div>

        <div class="card">
            <h3>Можно ли прийти без опыта?</h3>
            <p>Конечно, большинство занятий рассчитаны на новичков.</p>
        </div>

    </div>

</section>

<!-- CTA -->
<section class="section">

    <div class="cta-box">
        <h2>Готовы познакомиться с миром керамики?</h2>
        <p>Запишитесь на первое занятие прямо сейчас.</p>
        <?php if ($user): ?>
            <a href="profile.php" class="btn">Перейти в личный кабинет</a>
        <?php else: ?>
            <a href="register.php" class="btn">Записаться</a>
        <?php endif; ?>
    </div>

</section>

<?php require_once 'footer.php'; ?>