<?php
require_once 'config.php';
require_once 'functions.php';

// Обработка формы отправки отзыва
$formSuccess = false;
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $workshopId = (int)$_POST['workshop_id'];
    $rating     = (int)$_POST['rating'];
    $text       = trim($_POST['text']);

    if (!$workshopId || !$rating || !$text) {
        $formError = 'Пожалуйста, заполните все поля.';
    } elseif ($rating < 1 || $rating > 5) {
        $formError = 'Оценка должна быть от 1 до 5.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO reviews (user_id, workshop_id, rating, text, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$user['id'], $workshopId, $rating, $text]);
        $formSuccess = true;
    }
}

// Отзывы из представления view_reviews_with_users
$stmt = $pdo->query("SELECT * FROM view_reviews_with_users ORDER BY created_at DESC");
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Средний рейтинг
$avgRating = 0;
if (!empty($reviews)) {
    $avgRating = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
}

// Мастер-классы для выпадающего списка в форме
$workshopsStmt = $pdo->query("SELECT id, title FROM workshops ORDER BY title ASC");
$workshopsList = $workshopsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require_once 'header.php'; ?>

<div class="page-header">
    <h1>Отзывы наших гостей</h1>
    <p>
        Более 100 учеников уже познакомились с миром керамики в Ceramo.
        Мы гордимся атмосферой студии и результатами наших участников.
    </p>
</div>

<!-- СТАТИСТИКА ИЗ БД -->
<section class="stats section">

    <div class="stat-box">
        <h2><?= $avgRating > 0 ? $avgRating : '—' ?></h2>
        <p>средний рейтинг</p>
    </div>

    <div class="stat-box">
        <h2>100+</h2>
        <p>учеников</p>
    </div>

    <div class="stat-box">
        <h2>500+</h2>
        <p>изделий создано</p>
    </div>

    <div class="stat-box">
        <h2><?= count($reviews) ?></h2>
        <p>отзывов</p>
    </div>

</section>

<!-- ОТЗЫВЫ ИЗ БД -->
<section class="section">

    <div class="section-title">
        <h2>Отзывы участников</h2>
    </div>

    <div class="reviews-grid">

        <?php if (empty($reviews)): ?>
            <div class="review-card" style="grid-column:1/-1; text-align:center; opacity:.6;">
                <p>Пока отзывов нет. Будьте первым!</p>
            </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <div class="review-card">
                    <p>«<?= htmlspecialchars($review['text']) ?>»</p>
                    <h4><?= str_repeat('★', (int)$review['rating']) ?><?= str_repeat('☆', 5 - (int)$review['rating']) ?></h4>
                    <span>— <?= htmlspecialchars($review['user_name']) ?></span>
                    <small style="display:block; opacity:.5; margin-top:6px; font-size:12px;">
                        <?= htmlspecialchars($review['workshop_title']) ?> · <?= date('d.m.Y', strtotime($review['created_at'])) ?>
                    </small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>

</section>

<!-- ПОЧЕМУ НАС ВЫБИРАЮТ -->
<section class="section">

    <div class="section-title">
        <h2>Почему нас выбирают</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Уютная атмосфера</h3>
            <p>Светлое пространство, натуральные материалы и вдохновляющий интерьер.</p>
        </div>

        <div class="card">
            <h3>Профессиональные мастера</h3>
            <p>Опытные преподаватели сопровождают участников на каждом этапе.</p>
        </div>

        <div class="card">
            <h3>Результат с первого занятия</h3>
            <p>Каждый участник создаёт собственное изделие уже на первом мастер-классе.</p>
        </div>

    </div>

</section>

<!-- ИСТОРИИ УЧЕНИКОВ -->
<section class="section">

    <div class="section-title">
        <h2>Истории наших учеников</h2>
    </div>

    <div class="about-grid">

        <div class="card">
            <h3>Алина</h3>
            <p>Начала с разового мастер-класса и через полгода создала собственную коллекцию посуды.</p>
        </div>

        <div class="card">
            <h3>Егор</h3>
            <p>Пришёл попробовать что-то новое и теперь регулярно занимается керамикой по выходным.</p>
        </div>

        <div class="card">
            <h3>Мария</h3>
            <p>Использует керамику как способ расслабиться после рабочего дня.</p>
        </div>

    </div>

</section>

<!-- ФОРМА ОТЗЫВА -->
<section class="section">

    <div class="section-title">
        <h2>Оставить отзыв</h2>
    </div>

    <div class="card" style="max-width:700px; margin:auto;">

        <?php if ($formSuccess): ?>
            <div style="background:#e0f5e9; border-radius:16px; padding:20px 24px; color:#1a7a3c; margin-bottom:24px; font-size:15px;">
                ✅ Спасибо! Ваш отзыв успешно добавлен.
            </div>
        <?php endif; ?>

        <?php if ($formError): ?>
            <div style="background:#ffe0e0; border-radius:16px; padding:20px 24px; color:#b00; margin-bottom:24px; font-size:15px;">
                ⚠️ <?= htmlspecialchars($formError) ?>
            </div>
        <?php endif; ?>

        <?php if ($user): ?>
            <form method="POST" action="reviews.php">

                <label style="display:block; font-size:13px; font-weight:600; opacity:.65; margin-bottom:8px; text-transform:uppercase; letter-spacing:1px;">
                    Мастер-класс
                </label>
                <select name="workshop_id" class="form-input" required style="width:100%; margin-bottom:16px;">
                    <option value="">— Выберите мастер-класс —</option>
                    <?php foreach ($workshopsList as $ws): ?>
                        <option value="<?= $ws['id'] ?>"><?= htmlspecialchars($ws['title']) ?></option>
                    <?php endforeach; ?>
                </select>

                <label style="display:block; font-size:13px; font-weight:600; opacity:.65; margin-bottom:8px; text-transform:uppercase; letter-spacing:1px;">
                    Оценка
                </label>
                <select name="rating" class="form-input" required style="width:100%; margin-bottom:16px;">
                    <option value="">— Выберите оценку —</option>
                    <option value="5">★★★★★ — Отлично</option>
                    <option value="4">★★★★☆ — Хорошо</option>
                    <option value="3">★★★☆☆ — Нормально</option>
                    <option value="2">★★☆☆☆ — Плохо</option>
                    <option value="1">★☆☆☆☆ — Ужасно</option>
                </select>

                <label style="display:block; font-size:13px; font-weight:600; opacity:.65; margin-bottom:8px; text-transform:uppercase; letter-spacing:1px;">
                    Ваш отзыв
                </label>
                <textarea
                    name="text"
                    placeholder="Поделитесь своими впечатлениями"
                    class="form-input"
                    rows="5"
                    required
                    style="width:100%; margin-bottom:20px;"
                ></textarea>

                <button type="submit" class="btn">Отправить отзыв</button>

            </form>
        <?php else: ?>
            <div style="text-align:center; padding:20px 0;">
                <p style="opacity:.7; margin-bottom:20px;">Чтобы оставить отзыв, необходимо войти в аккаунт.</p>
                <a href="login.php" class="btn btn-outline" style="margin-right:12px;">Войти</a>
                <a href="register.php" class="btn">Зарегистрироваться</a>
            </div>
        <?php endif; ?>

    </div>

</section>

<!-- CTA -->
<section class="section">

    <div class="cta-box">
        <h2>Станьте частью сообщества Ceramo</h2>
        <p>Запишитесь на первое занятие и создайте своё уникальное изделие.</p>
        <?php if ($user): ?>
            <a href="profile.php" class="btn">Перейти в личный кабинет</a>
        <?php else: ?>
            <a href="register.php" class="btn">Записаться</a>
        <?php endif; ?>
    </div>

</section>

<?php require_once 'footer.php'; ?>