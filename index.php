<?php
require __DIR__ . '/lib.php';
$d = load();
$t = fn(string $k): string => e($d['texts'][$k] ?? '');
$shown = array_column(array_filter($d['order'], fn($s) => $s['show']), 'id');
$has = fn(string $id): bool => in_array($id, $shown, true);
$img = fn(string $k): string => e($d['photos'][$k] ?? '');
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $t('page_title') ?></title>
  <meta name="description" content="<?= $t('page_desc') ?>">
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
  <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>" defer></script>
</head>
<body>
<header class="header">
  <a class="logo" href="#top"><?= $t('name') ?></a>
  <button class="burger" aria-label="Меню" aria-expanded="false"><span></span><span></span></button>
  <nav class="nav">
    <?php foreach ($shown as $id): if (in_array($id, ['about', 'results', 'formats', 'education', 'contact'], true) && $t('nav_' . $id) !== ''): ?>
    <a href="#<?= e($id) ?>"><?= $t('nav_' . $id) ?></a>
    <?php endif; endforeach; ?>
    <?php if ($has('contact')): ?><a class="btn btn-small" href="#contact"><?= $t('nav_button') ?></a><?php endif; ?>
  </nav>
</header>

<main id="top">
<?php foreach ($shown as $id): switch ($id): case 'hero': ?>
  <section class="hero wrap">
    <div>
      <h1><span class="script"><?= $t('hero_script') ?></span> <?= $t('hero_title') ?></h1>
      <p class="lead"><?= $t('hero_lead') ?></p>
      <?php if ($has('contact')): ?><a class="btn" href="#contact"><?= $t('hero_button') ?></a><?php endif; ?>
    </div>
    <div class="hero-art"><figure class="photo blob"><img src="<?= $img('hero') ?>" fetchpriority="high" alt="<?= $t('name') ?>"></figure></div>
  </section>
<?php break; case 'about': ?>
  <section id="about" class="wrap split warm reveal">
    <figure class="photo arch"><img src="<?= $img('about') ?>" alt="<?= $t('name') ?>" loading="lazy" decoding="async"></figure>
    <div>
      <h2><?= $t('about_title') ?></h2>
      <p><?= nl2br($t('about_text')) ?></p>
      <p class="script quote"><?= $t('about_quote') ?></p>
    </div>
  </section>
<?php break; case 'results': ?>
  <section id="results" class="wrap split reveal">
    <div>
      <h2><?= $t('results_title') ?></h2>
      <details name="info" open><summary><?= $t('acc1_title') ?></summary><p><?= nl2br($t('acc1_text')) ?></p></details>
      <details name="info"><summary><?= $t('acc2_title') ?></summary><p><?= nl2br($t('acc2_text')) ?></p></details>
    </div>
    <figure class="quote-card">
      <div class="photo"><img src="<?= $img('practice') ?>" alt="Практика йоги" loading="lazy" decoding="async"></div>
      <blockquote class="script"><?= $t('quote_text') ?></blockquote>
      <figcaption><?= $t('quote_author') ?></figcaption>
    </figure>
  </section>
<?php break; case 'formats': ?>
  <section id="formats" class="wrap reveal">
    <h2><?= $t('formats_title') ?></h2>
    <div class="plans">
      <?php foreach ($d['plans'] as $p): ?>
      <article class="plan"><h3><?= e($p['title']) ?></h3><p><?= nl2br(e($p['text'])) ?></p><p class="price"><?= e($p['price']) ?></p><?php if ($has('contact')): ?><a class="btn" href="#contact" data-format="<?= e($p['title']) ?>">Выбрать формат</a><?php endif; ?></article>
      <?php endforeach; ?>
    </div>
  </section>
<?php break; case 'education': ?>
  <section id="education" class="wrap warm reveal">
    <h2><?= $t('education_title') ?></h2>
    <p class="hint"><?= $t('education_hint') ?></p>
    <div class="gallery">
      <?php foreach ($d['certs'] as $c): ?>
      <button class="cert"><span class="photo"><?php if ($c['img']): ?><img src="<?= e($c['img']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></span><span><?= e($c['caption']) ?></span></button>
      <?php endforeach; ?>
    </div>
  </section>
<?php break; case 'contact': ?>
  <section id="contact" class="wrap split reveal">
    <div>
      <h2><?= $t('contact_title') ?></h2>
      <p><?= nl2br($t('contact_text')) ?></p>
      <?php if ($t('telegram')): ?><a class="btn wide btn-accent" href="https://t.me/<?= $t('telegram') ?>" target="_blank" rel="noopener">Написать в Telegram</a><?php endif; ?>
      <?php if ($t('whatsapp')): ?><a class="btn wide" href="https://wa.me/<?= $t('whatsapp') ?>" target="_blank" rel="noopener">Написать в WhatsApp</a><?php endif; ?>
      <?php if ($t('instagram')): ?>
      <a class="btn wide btn-soft" href="https://instagram.com/<?= $t('instagram') ?>" target="_blank" rel="noopener">Instagram* @<?= $t('instagram') ?></a>
      <small>* Instagram принадлежит компании Meta, признанной экстремистской и запрещённой в РФ.</small>
      <?php endif; ?>
    </div>
    <form id="form" class="card">
      <label>Имя <input name="name" required autocomplete="name"></label>
      <label>Телефон или Telegram <input name="contact" required></label>
      <label>Формат
        <select name="format">
          <?php foreach ($d['plans'] as $p): ?><option><?= e($p['title']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="check"><input type="checkbox" name="consent" required> <span>Даю <a href="consent.php" target="_blank">согласие на обработку персональных данных</a> и ознакомлен(а) с <a href="privacy.php" target="_blank">Политикой</a></span></label>
      <label class="check"><input type="checkbox" name="news"> <span>Хочу получать новости о занятиях и событиях (необязательно)</span></label>
      <input class="trap" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <button class="btn submit" type="submit">Отправить заявку</button>
    </form>
  </section>
<?php break; endswitch; endforeach; ?>
</main>

<footer class="footer">
  <p>© <?= $t('year') ?> <?= $t('fio') ?></p>
  <p><?= nl2br($t('legal')) ?></p>
  <a href="privacy.php">Политика конфиденциальности</a>
</footer>

<dialog id="lightbox"><button class="close" aria-label="Закрыть">×</button><div></div><p></p></dialog>
<dialog id="popup"><p></p><button class="btn close">Хорошо</button></dialog>
<div class="cookie" hidden><p>Сайт использует файлы cookie и локальное хранилище. <a href="privacy.php">Подробнее</a></p><button class="btn btn-small">Принять</button></div>
</body>
</html>
