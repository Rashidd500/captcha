<?php
declare(strict_types=1);

session_start();

// Проверяем, что на сервере доступна библиотека GD с поддержкой JPEG и TrueType.
if (
    !function_exists('imagecreatefromjpeg') ||
    !function_exists('imagettftext') ||
    !function_exists('imagejpeg')
) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Для создания CAPTCHA необходимо включить расширение GD с поддержкой JPEG и TrueType.');
}

$backgroundPath = __DIR__ . '/noise.jpg';
$fontPath = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';

if (!is_readable($backgroundPath) || !is_readable($fontPath)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Не найден файл noise.jpg или файл шрифта.');
}

$code = (string)($_SESSION['captcha_code'] ?? '');
if (!preg_match('/^[A-HJ-NP-Z2-9]{5}$/', $code)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Сначала откройте главную страницу CAPTCHA.');
}

$image = imagecreatefromjpeg($backgroundPath);
if ($image === false) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Не удалось открыть фоновое изображение.');
}

imageantialias($image, true);

// Добавляем несколько линий, чтобы усложнить автоматическое распознавание.
$width = imagesx($image);
$height = imagesy($image);
for ($i = 0; $i < 5; $i++) {
    $lineColor = imagecolorallocate(
        $image,
        random_int(70, 180),
        random_int(70, 180),
        random_int(70, 180)
    );

    imageline(
        $image,
        random_int(0, $width - 1),
        random_int(0, $height - 1),
        random_int(0, $width - 1),
        random_int(0, $height - 1),
        $lineColor
    );
}

// Рисуем каждый символ отдельно со случайным наклоном и оттенком.
$fontSize = 18; // Размер шрифта задаётся в пунктах.
$startX = 8;
$stepX = 40;
$baseY = 30;

for ($i = 0; $i < strlen($code); $i++) {
    $textColor = imagecolorallocate(
        $image,
        random_int(0, 90),
        random_int(0, 90),
        random_int(0, 90)
    );

    $angle = random_int(-9, 9);
    $x = $startX + ($i * $stepX);
    $y = $baseY + random_int(-2, 2);

    $result = imagettftext($image, $fontSize, $angle, $x, $y, $textColor, $fontPath, $code[$i]);
    if ($result === false) {
        imagedestroy($image);
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Не удалось нарисовать символ CAPTCHA.');
    }
}

header('Content-Type: image/jpeg');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
imagejpeg($image, null, 92);
imagedestroy($image);
