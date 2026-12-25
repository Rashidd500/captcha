<?php
declare(strict_types=1);

session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Создаём случайный код из символов, которые легко различить на картинке.
function createCaptchaCode(int $length = 5): string
{
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $lastIndex = strlen($characters) - 1;
    $code = '';

    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[random_int(0, $lastIndex)];
    }

    return $code;
}

// При первом открытии страницы или обновлении картинки создаём новый код.
if (!isset($_SESSION['captcha_code']) || isset($_GET['refresh'])) {
    $_SESSION['captcha_code'] = createCaptchaCode();
}

$message = '';
$messageType = '';

// Проверяем строку, которую пользователь отправил через форму.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedValue = $_POST['captcha'] ?? '';
    $enteredCode = is_string($postedValue) ? strtoupper(trim($postedValue)) : '';
    $savedCode = (string)($_SESSION['captcha_code'] ?? '');

    if ($savedCode !== '' && hash_equals($savedCode, $enteredCode)) {
        $message = 'Верно! Вы правильно ввели символы с картинки.';
        $messageType = 'success';
    } else {
        $message = 'Неверно. Попробуйте ещё раз.';
        $messageType = 'error';
    }

    // После каждой проверки создаём новый код, чтобы старый нельзя было использовать повторно.
    $_SESSION['captcha_code'] = createCaptchaCode();
}

// Уникальная строка в адресе не позволяет браузеру показать старую картинку из кеша.
$imageVersion = bin2hex(random_bytes(6));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Проверка CAPTCHA</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f3f5f8;
            color: #202632;
            font-family: Arial, sans-serif;
        }
        .card {
            width: min(100%, 430px);
            padding: 28px;
            border: 1px solid #e1e5eb;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 8px 26px rgba(20, 35, 55, .08);
        }
        h1 { margin: 0 0 10px; font-size: 25px; }
        p { line-height: 1.5; }
        .captcha-image {
            display: block;
            width: 210px;
            max-width: 100%;
            height: 39px;
            margin: 18px 0 8px;
            border: 1px solid #cbd2dc;
        }
        .refresh { display: inline-block; margin-bottom: 18px; color: #2459a6; }
        label { display: block; margin-bottom: 7px; font-weight: 600; }
        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #bcc5d1;
            border-radius: 8px;
            font-size: 17px;
            text-transform: uppercase;
        }
        button {
            width: 100%;
            margin-top: 14px;
            padding: 12px;
            border: 0;
            border-radius: 8px;
            background: #2459a6;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover { background: #194783; }
        .message { margin: 16px 0 0; font-weight: 600; }
        .success { color: #187044; }
        .error { color: #b42318; }
        .hint { margin-bottom: 0; color: #657084; font-size: 13px; }
    </style>
</head>
<body>
<main class="card">
    <h1>Проверка CAPTCHA</h1>
    <p>Посмотрите на картинку и введите показанные на ней пять символов.</p>

    <img
        class="captcha-image"
        src="captcha.php?v=<?= htmlspecialchars($imageVersion, ENT_QUOTES, 'UTF-8') ?>"
        alt="Изображение с кодом CAPTCHA"
        width="210"
        height="39"
    >
    <a class="refresh" href="?refresh=1">Обновить картинку</a>

    <form method="post" action="">
        <label for="captcha">Введите символы с картинки</label>
        <input
            type="text"
            id="captcha"
            name="captcha"
            maxlength="5"
            minlength="5"
            pattern="[A-Za-z0-9]{5}"
            autocomplete="off"
            autocapitalize="characters"
            spellcheck="false"
            required
        >
        <button type="submit">Проверить</button>
    </form>

    <?php if ($message !== ''): ?>
        <p class="message <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>" role="status">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <p class="hint">Код хранится в пользовательской сессии PHP и не передаётся в форме.</p>
</main>
</body>
</html>
