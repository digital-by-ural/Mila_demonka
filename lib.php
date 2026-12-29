<?php
// Общие функции: чтение, сохранение, экранирование
const DATA = __DIR__ . '/data.json';
const BACKUP = __DIR__ . '/data.backup.json';
const UPLOADS = 'assets/uploads/';

function load(): array {
    $data = json_decode((string) @file_get_contents(DATA), true);
    if (!is_array($data)) { http_response_code(500); exit('Ошибка чтения data.json'); }
    return $data;
}

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function write_atomic(string $file, string $content): void {
    $tmp = DATA . '.tmp';
    if (file_put_contents($tmp, $content, LOCK_EX) === false || !rename($tmp, $file)) {
        throw new RuntimeException('Нет прав на запись. Проверьте права на папку сайта.');
    }
}

// Удаляет загруженные фото, которых нет ни в текущих данных, ни в бэкапе
function cleanup(): void {
    $used = str_replace('\/', '/', @file_get_contents(DATA) . @file_get_contents(BACKUP));
    foreach (glob(__DIR__ . '/' . UPLOADS . 'img_*.jpg') ?: [] as $file) {
        if (strpos($used, basename($file)) === false) unlink($file);
    }
}

function save(array $data): void {
    $new = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $old = (string) file_get_contents(DATA);
    if ($new === $old) return; // без изменений бэкап не перезаписываем
    write_atomic(BACKUP, $old);
    write_atomic(DATA, $new);
    cleanup();
}
