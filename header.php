<?php 
require_once 'config.php'; 
require_once 'functions.php'; 
$user = getCurrentUser();

// ── Погода (OpenWeatherMap) ─────────────────────────────────────────────
function getWeatherWidget($city = 'Москва') {
    $apiKey = '7521ebef3174db31a54f67a53e7783ad';
    $cacheFile = __DIR__ . '/weather_cache.json';
    $cacheTime = 1800; // 30 минут

    if (file_exists($cacheFile) && time() - filemtime($cacheFile) < $cacheTime) {
        $data = json_decode(file_get_contents($cacheFile), true);
        if ($data && isset($data['main'])) return $data;
    }

    $url = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($city) .
           "&appid={$apiKey}&units=metric&lang=ru";

    $context = stream_context_create(['http' => ['timeout' => 3]]);
    $response = @file_get_contents($url, false, $context);
    if ($response === false) return null;
    $data = json_decode($response, true);
    if ($data['cod'] != 200) return null;

    file_put_contents($cacheFile, json_encode($data));
    return $data;
}

$weather = getWeatherWidget('Москва'); // ← измените город, если нужно
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ceramo</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Погодный виджет внутри nav-buttons */
        .weather-widget {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: rgba(255,255,255,0.15);
            border-radius: 24px;
            color: #fff;
            font-size: 14px;
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.2);
            transition: 0.3s;
            white-space: nowrap;
            text-decoration: none;
            line-height: 1;
        }
        .weather-widget:hover {
            background: rgba(255,255,255,0.25);
            border-color: rgba(255,255,255,0.4);
        }
        .weather-icon {
            width: 30px;
            height: 30px;
        }
        .weather-temp {
            font-weight: 500;
            font-size: 16px;
        }
        .weather-desc {
            font-size: 12px;
            opacity: 0.85;
        }
        @media (max-width: 768px) {
            .weather-desc {
                display: none;
            }
            .weather-widget {
                padding: 5px 8px;
                gap: 4px;
            }
        }
        @media (max-width: 600px) {
            .weather-widget {
                display: none; /* полностью скрыть на очень узких экранах */
            }
        }
    </style>
</head>
<body>

<header class="header">
    <div class="logo">Ceramo</div>
    
    <nav class="nav">
        <a href="index.php">Главная</a>
        <a href="schedule.php">Расписание</a>
        <a href="prices.php">Цены</a>
        <a href="gallery.php">Галерея</a>
        <a href="workshops.php">Мастер-классы</a>
        <a href="reviews.php">Отзывы</a>
        <a href="contacts.php">Контакты</a>
    </nav>

    <div class="nav-buttons">
        <?php if ($weather): ?>
        <span class="weather-widget" title="Погода в студии">
            <img class="weather-icon"
                 src="https://openweathermap.org/img/wn/<?= $weather['weather'][0]['icon'] ?>@2x.png"
                 alt="<?= htmlspecialchars($weather['weather'][0]['description']) ?>">
            <span class="weather-temp"><?= round($weather['main']['temp']) ?>°C</span>
            <span class="weather-desc"><?= htmlspecialchars(mb_ucfirst($weather['weather'][0]['description'])) ?></span>
        </span>
        <?php endif; ?>

        <?php if ($user): ?>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="admin.php" class="btn btn-outline">Админ-панель</a>
            <?php endif; ?>
            <a href="profile.php" class="btn btn-outline">👤 <?= explode(' ', $user['name'])[0] ?></a>
            <a href="logout.php" class="btn">Выйти</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-outline">Войти</a>
            <a href="register.php" class="btn">Регистрация</a>
        <?php endif; ?>
    </div>
</header>

<?php
function mb_ucfirst($str) {
    return mb_strtoupper(mb_substr($str, 0, 1)) . mb_substr($str, 1);
}
?>