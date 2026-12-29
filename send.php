<?php
// Приём заявки с сайта и отправка в Telegram
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/config.php';
require __DIR__ . '/lib.php';

function reply(int $code, bool $ok): void {
    http_response_code($code);
    echo json_encode(['ok' => $ok]);
    exit;
}

function field(string $name): string {
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) return '';
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    preg_match('/^.{0,100}/u', $value, $m); // не длиннее 100 символов
    return $m[0] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405, false);
if (field('website') !== '') reply(400, false); // ловушка для спам-ботов

$name    = field('name');
$contact = field('contact');
$format  = field('format');
$formats = array_column(load()['plans'], 'title'); // названия тарифов из админки

if ($name === '' || $contact === '' || !in_array($format, $formats, true) || empty($_POST['consent'])) {
    reply(422, false);
}
if (BOT_TOKEN === '' || CHAT_ID === '') reply(500, false);

$text = "Новая заявка\nИмя: $name\nКонтакт: $contact\nФормат: $format\nНовости: "
      . (empty($_POST['news']) ? 'нет' : 'да');

$ch = curl_init('https://api.telegram.org/bot' . BOT_TOKEN . '/sendMessage');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => ['chat_id' => CHAT_ID, 'text' => $text],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 10,
]);
$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$sent = $response !== false && $status === 200;
reply($sent ? 200 : 502, $sent);
