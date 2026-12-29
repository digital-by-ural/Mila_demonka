<?php
require __DIR__ . '/config.php';
require __DIR__ . '/lib.php';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

const SECTIONS = ['hero' => 'Первый экран', 'about' => 'Моё намерение', 'results' => 'Что вы получите',
    'formats' => 'Форматы занятий', 'education' => 'Образование', 'contact' => 'Запись'];
const GROUPS = [
    'Шапка и поисковики' => ['name' => 'Имя в шапке', 'page_title' => 'Заголовок вкладки', 'page_desc' => 'Описание для поиска',
        'nav_about' => 'Меню: о практике', 'nav_results' => 'Меню: результаты', 'nav_formats' => 'Меню: форматы (пусто = нет пункта)', 'nav_education' => 'Меню: образование', 'nav_contact' => 'Меню: запись', 'nav_button' => 'Кнопка в меню'],
    'Первый экран' => ['hero_script' => 'Приветствие', 'hero_title' => 'Заголовок', 'hero_lead' => 'Подзаголовок', 'hero_button' => 'Кнопка'],
    'Моё намерение' => ['about_title' => 'Заголовок', 'about_text' => 'Текст', 'about_quote' => 'Фраза'],
    'Что вы получите' => ['results_title' => 'Заголовок', 'acc1_title' => 'Карточка 1: название', 'acc1_text' => 'Карточка 1: текст',
        'acc2_title' => 'Карточка 2: название', 'acc2_text' => 'Карточка 2: текст', 'quote_text' => 'Цитата', 'quote_author' => 'Автор цитаты'],
    'Заголовки блоков' => ['formats_title' => 'Форматы', 'education_title' => 'Образование', 'education_hint' => 'Подсказка к сертификатам'],
    'Запись и контакты' => ['contact_title' => 'Заголовок', 'contact_text' => 'Текст', 'telegram' => 'Telegram (username без @)',
        'whatsapp' => 'WhatsApp (только цифры)', 'instagram' => 'Instagram (username без @)'],
    'Подвал' => ['fio' => 'ФИО', 'year' => 'Год', 'legal' => 'ИНН и юридические данные', 'domain' => 'Домен сайта (без https://)', 'email' => 'Email оператора'],
];
const LONG = ['page_desc', 'hero_lead', 'about_text', 'acc1_text', 'acc2_text', 'contact_text', 'legal'];
const PHOTOS = ['hero' => 'Фото на первом экране', 'about' => 'Фото «Моё намерение»', 'practice' => 'Фото практики'];

function text($value, int $max = 2000): string {
    $value = is_string($value) ? trim($value) : '';
    preg_match('/^.{0,' . $max . '}/us', $value, $m);
    return $m[0] ?? '';
}

// Одна строка без двойных пробелов: так же send.php читает формат из формы
function line($value): string {
    return text(preg_replace('/\s+/u', ' ', is_string($value) ? $value : ''), 100);
}

// Проверяет, уменьшает до 1600px и пересохраняет фото в JPEG
function upload(array $f): ?string {
    if ($f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('Фото не загрузилось: возможно, файл слишком большой для хостинга.');
    }
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($types[$info[2]])) throw new RuntimeException('Нужно фото в формате JPG, PNG или WebP.');
    [$w, $h] = $info;
    if ($w * $h > 50000000) throw new RuntimeException('Фото больше 50 мегапикселей, уменьшите его.');
    @ini_set('memory_limit', '512M');
    $src = @$types[$info[2]]($f['tmp_name']);
    if (!$src) throw new RuntimeException('Не удалось прочитать фото.');

    $k = min(1, 1600 / max($w, $h));
    $nw = max(1, (int) round($w * $k));
    $nh = max(1, (int) round($h * $k));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    unset($src);

    // Поворот фото со смартфона по EXIF
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = @exif_read_data($f['tmp_name'])['Orientation'] ?? 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($angle) $dst = imagerotate($dst, $angle, 0);
    }
    $dir = __DIR__ . '/' . UPLOADS;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Не удалось создать assets/uploads.');
    $path = UPLOADS . 'img_' . bin2hex(random_bytes(8)) . '.jpg';
    if (!imagejpeg($dst, __DIR__ . '/' . $path, 82)) throw new RuntimeException('Не удалось сохранить фото.');
    return $path;
}

function go(string $message, string $anchor = ''): void {
    $_SESSION['flash'] = $message;
    header('Location: admin.php' . ($anchor ? "#$anchor" : ''));
    exit;
}

$error = '';
$hash = '';
$auth = !empty($_SESSION['auth']) && $_SESSION['auth'] === md5(PASSWORD_HASH);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = is_string($_POST['do'] ?? null) ? $_POST['do'] : 'save';
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        // Пустой POST бывает, когда фото превысили post_max_size
        $error = empty($_POST) ? 'Файлы слишком большие. Загружайте по одному фото.' : 'Сессия устарела. Обновите страницу.';
    } elseif (PASSWORD_HASH === '') {
        $hash = password_hash((string) ($_POST['password'] ?? ''), PASSWORD_DEFAULT);
    } elseif ($do === 'login') {
        if (password_verify((string) ($_POST['password'] ?? ''), PASSWORD_HASH)) {
            session_regenerate_id(true);
            $_SESSION['auth'] = md5(PASSWORD_HASH);
            go('Вы вошли.');
        }
        sleep(2); // замедляет подбор пароля
        $error = 'Неверный пароль.';
    } elseif ($auth) {
        if ($do === 'logout') { $_SESSION = []; session_destroy(); header('Location: admin.php'); exit; }
        try {
            if (($_POST['version'] ?? '') !== md5_file(DATA)) {
                throw new RuntimeException('Данные изменились в другой вкладке. Обновите страницу и повторите.');
            }
            if ($do === 'undo') {
                if (!is_file(BACKUP)) throw new RuntimeException('Отменять пока нечего.');
                $current = file_get_contents(DATA);
                write_atomic(DATA, file_get_contents(BACKUP));
                write_atomic(BACKUP, $current); // повторное нажатие вернёт изменения
                go('Последнее изменение отменено.');
            }
            $d = load();
            foreach (GROUPS as $fields) {
                foreach ($fields as $k => $_) $d['texts'][$k] = text($_POST['texts'][$k] ?? '');
            }
            $d['texts']['domain'] = trim(preg_replace('~^https?://~i', '', $d['texts']['domain']), '/');
            if ($d['texts']['email'] !== '' && !filter_var($d['texts']['email'], FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Проверьте email оператора.');
            }
            // Что именно нажали: нужно до проверки полей
            [$act, $list, $i] = array_pad(explode(':', $do), 3, 0);
            $i = (int) $i;
            foreach (['telegram', 'instagram'] as $k) $d['texts'][$k] = ltrim($d['texts'][$k], '@');
            $d['texts']['whatsapp'] = preg_replace('/\D/', '', $d['texts']['whatsapp']);
            foreach ($d['order'] as &$s) $s['show'] = !empty($_POST['show'][$s['id']]);
            unset($s);
            foreach ($d['plans'] as $n => &$p) {
                $in = $_POST['plans'][$n] ?? [];
                $old = $p['title'];
                $p = ['title' => line($in['title'] ?? ''), 'text' => text($in['text'] ?? ''), 'price' => text($in['price'] ?? '', 100)];
                if ($p['title'] === '') {
                    // Удалению и перемещению пустое поле не мешает: остаётся прежнее название
                    if (!in_array($act, ['del', 'up', 'down'], true)) throw new RuntimeException('У каждого тарифа должно быть название.');
                    $p['title'] = $old;
                }
            }
            unset($p);
            foreach ($d['certs'] as $n => &$c) {
                $c['caption'] = text($_POST['certs'][$n] ?? '', 200);
                if ($do === "del:certs:$n") continue; // фото удаляемой карточки не обрабатываем
                if (isset($_FILES["cert_$n"])) $c['img'] = upload($_FILES["cert_$n"]) ?? $c['img'];
            }
            unset($c);
            foreach (PHOTOS as $k => $_) {
                if (isset($_FILES["photo_$k"])) $d['photos'][$k] = upload($_FILES["photo_$k"]) ?? $d['photos'][$k];
            }

            if (in_array($list, ['order', 'plans', 'certs'], true)) {
                $j = $act === 'up' ? $i - 1 : $i + 1;
                if (($act === 'up' || $act === 'down') && isset($d[$list][$i], $d[$list][$j])) {
                    [$d[$list][$i], $d[$list][$j]] = [$d[$list][$j], $d[$list][$i]];
                }
                if ($act === 'del' && $list !== 'order' && isset($d[$list][$i])) {
                    if ($list === 'plans' && count($d['plans']) === 1) throw new RuntimeException('Нужен хотя бы один тариф.');
                    array_splice($d[$list], $i, 1);
                }
                if ($act === 'add' && $list === 'plans') {
                    $d['plans'][] = ['title' => 'Новый тариф ' . (count($d['plans']) + 1), 'text' => '', 'price' => ''];
                }
            }
            $new = isset($_FILES['newcert']) ? upload($_FILES['newcert']) : null;
            if ($new || $do === 'add:certs') {
                $d['certs'][] = ['img' => $new ?? '', 'caption' => text($_POST['newcaption'] ?? '', 200)];
            }
            save($d);
            go('Сохранено.', in_array($list, ['order', 'plans', 'certs'], true) ? $list : '');
        } catch (Throwable $ex) {
            $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Не удалось сохранить изменения.';
        }
    }
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

function buttons(string $list, int $i, bool $delete = true): void {
    echo "<div class='tools'><button formnovalidate name='do' value='up:$list:$i' title='Выше'>↑</button><button formnovalidate name='do' value='down:$list:$i' title='Ниже'>↓</button>";
    if ($delete) echo "<button formnovalidate name='do' value='del:$list:$i' onclick=\"return confirm('Удалить?')\">Удалить</button>";
    echo '</div>';
}
function file_input(string $name): void {
    echo "<input type='file' name='$name' accept='image/jpeg,image/png,image/webp'>";
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Управление сайтом</title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
  <style>
    main{max-width:720px;margin:auto;padding:24px 16px 110px}
    fieldset{border:0;background:var(--sand);border-radius:24px;padding:20px;margin-bottom:20px;display:grid;gap:12px;min-width:0}
    legend{float:left;width:100%;font-weight:600;font-size:1.15rem}
    legend+*{clear:both}
    textarea{width:100%;min-height:96px;padding:12px 16px;border:0;border-radius:16px;background:var(--bg);font:inherit;color:inherit;font-size:16px}
    .item{display:grid;gap:8px;border-top:1px solid #2c2e2d22;padding-top:12px}
    .tools{display:flex;gap:8px}
    .tools button{min-width:44px;min-height:40px;padding:0 14px;border:0;border-radius:20px;background:var(--bg);cursor:pointer}
    img.thumb{max-width:140px;max-height:140px;border-radius:12px}
    .bar{position:fixed;left:0;right:0;bottom:0;display:flex;gap:10px;justify-content:center;padding:12px;background:var(--bg)}
    .msg{padding:14px 20px;border-radius:16px;background:var(--sand);font-weight:600}
  </style>
</head>
<body>
<main>
  <h2>Управление сайтом</h2>
  <?php if ($error || $flash): ?><p class="msg" role="status"><?= e($error ?: $flash) ?></p><?php endif; ?>

<?php if (PASSWORD_HASH === '' || !$auth): ?>
  <form method="post" class="card">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <label><?= PASSWORD_HASH === '' ? 'Придумайте пароль (от 12 символов)' : 'Пароль' ?>
      <input type="password" name="password" required <?= PASSWORD_HASH === '' ? 'minlength="12"' : '' ?>></label>
    <button class="btn submit" name="do" value="login"><?= PASSWORD_HASH === '' ? 'Получить хеш' : 'Войти' ?></button>
    <?php if ($hash): ?><label>Вставьте эту строку в config.php в PASSWORD_HASH<input readonly value="<?= e($hash) ?>"></label><?php endif; ?>
  </form>
<?php else: $d = load(); ?>
  <p><a href="index.php" target="_blank">Открыть сайт</a></p>
  <?php
    $demo = json_decode(<<<'JSON'
{"telegram":"milademihova_example","whatsapp":"79000000000","domain":"mila-yoga.example","email":"hello@mila-yoga.example","legal":"Самозанятая (плательщик НПД). ИНН 000000000000"}
JSON, true);
    $left = array_filter(array_keys($demo), fn($k) => ($d['texts'][$k] ?? '') === $demo[$k]);
    if ($left): ?><p class="msg">Замените примеры перед запуском: <?= e(implode(', ', $left)) ?>. Проверьте также цены и подписи сертификатов.</p><?php endif; ?>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="version" value="<?= md5_file(DATA) ?>">
    <button name="do" value="save" hidden></button><!-- Enter = сохранить -->

    <fieldset id="order"><legend>Порядок и видимость блоков</legend>
      <?php foreach ($d['order'] as $i => $s): ?>
      <div class="item">
        <label class="check"><input type="checkbox" name="show[<?= e($s['id']) ?>]" <?= $s['show'] ? 'checked' : '' ?>> <span>Показывать: <?= e(SECTIONS[$s['id']] ?? $s['id']) ?></span></label>
        <?php buttons('order', $i, false); ?>
      </div>
      <?php endforeach; ?>
    </fieldset>

    <?php foreach (GROUPS as $title => $fields): ?>
    <fieldset><legend><?= e($title) ?></legend>
      <?php foreach ($fields as $k => $label): $v = e($d['texts'][$k] ?? ''); ?>
      <label><?= e($label) ?>
        <?php if (in_array($k, LONG, true)): ?><textarea name="texts[<?= $k ?>]"><?= $v ?></textarea>
        <?php else: ?><input name="texts[<?= $k ?>]" value="<?= $v ?>"><?php endif; ?>
      </label>
      <?php endforeach; ?>
    </fieldset>
    <?php endforeach; ?>

    <fieldset id="plans"><legend>Тарифы</legend>
      <?php foreach ($d['plans'] as $i => $p): ?>
      <div class="item">
        <label>Название<input name="plans[<?= $i ?>][title]" value="<?= e($p['title']) ?>" maxlength="100" required></label>
        <label>Описание<textarea name="plans[<?= $i ?>][text]"><?= e($p['text']) ?></textarea></label>
        <label>Цена<input name="plans[<?= $i ?>][price]" value="<?= e($p['price']) ?>"></label>
        <?php buttons('plans', $i); ?>
      </div>
      <?php endforeach; ?>
      <button class="btn btn-small" name="do" value="add:plans">+ Добавить тариф</button>
    </fieldset>

    <fieldset id="certs"><legend>Сертификаты</legend>
      <?php foreach ($d['certs'] as $i => $c): ?>
      <div class="item">
        <?php if ($c['img']): ?><img class="thumb" src="<?= e($c['img']) ?>" alt="Фото ещё не загружено"><?php endif; ?>
        <label>Подпись<input name="certs[<?= $i ?>]" value="<?= e($c['caption']) ?>"></label>
        <label>Заменить фото<?php file_input("cert_$i"); ?></label>
        <?php buttons('certs', $i); ?>
      </div>
      <?php endforeach; ?>
      <div class="item">
        <label>Подпись нового сертификата<input name="newcaption"></label>
        <label>Фото<?php file_input('newcert'); ?></label>
        <button class="btn btn-small" name="do" value="add:certs">+ Добавить сертификат</button>
      </div>
    </fieldset>

    <fieldset><legend>Основные фото</legend>
      <?php foreach (PHOTOS as $k => $label): ?>
      <div class="item">
        <img class="thumb" src="<?= e($d['photos'][$k]) ?>" alt="Фото ещё не загружено">
        <label><?= e($label) ?><?php file_input("photo_$k"); ?></label>
      </div>
      <?php endforeach; ?>
    </fieldset>

    <div class="bar">
      <button class="btn btn-small" name="do" value="save">Сохранить</button>
      <button class="btn btn-small btn-soft" name="do" value="undo" formnovalidate onclick="return confirm('Отменить последнее изменение?')">Отменить последнее</button>
      <button class="btn btn-small btn-soft" name="do" value="logout" formnovalidate>Выйти</button>
    </div>
  </form>
<?php endif; ?>
</main>
</body>
</html>
