const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];

// Убираем «битые» картинки, чтобы осталась заглушка
$$('.photo img').forEach(img => {
  if (img.complete && !img.naturalWidth) img.remove();
  else img.addEventListener('error', () => img.remove());
});

// Бургер-меню
const burger = $('.burger'), nav = $('.nav');
const setMenu = open => {
  nav?.classList.toggle('open', open);
  burger?.setAttribute('aria-expanded', open);
};
burger?.addEventListener('click', () => setMenu(!nav.classList.contains('open')));
$$('a[href^="#"]').forEach(a => a.addEventListener('click', () => setMenu(false)));

// Выбор формата из карточки тарифа (скролл делает сама ссылка)
$$('[data-format]').forEach(a => a.addEventListener('click', () => {
  $('select[name="format"]').value = a.dataset.format;
}));

// Появление при скролле: без JS всё видно по умолчанию
if ('IntersectionObserver' in window) {
  const io = new IntersectionObserver(entries => entries.forEach(e => {
    if (e.isIntersecting) { e.target.classList.remove('pre'); io.unobserve(e.target); }
  }), { rootMargin: '0px 0px -60px' });
  $$('.reveal').forEach(el => {
    if (el.getBoundingClientRect().top > innerHeight) { el.classList.add('pre'); io.observe(el); }
  });
}

// Лайтбокс
const box = $('#lightbox');
$$('.cert').forEach(card => card.addEventListener('click', () => {
  if (!box.showModal) return;
  const img = $('img', card), title = card.textContent.trim();
  const full = img ? Object.assign(new Image(), { src: img.src, alt: title }) : 'Изображение пока не добавлено';
  $('div', box).replaceChildren(full);
  $('p', box).textContent = title;
  box.showModal();
}));

// Закрытие окон: кнопкой или щелчком по фону
$$('dialog').forEach(d => d.addEventListener('click', e => {
  if (e.target === d || e.target.closest('.close')) d.close();
}));

// Форма
const form = $('#form');
const notify = text => {
  const popup = $('#popup');
  if (!popup.showModal) return alert(text);
  $('p', popup).textContent = text;
  popup.showModal();
};
form?.addEventListener('submit', async e => {
  e.preventDefault();
  const button = $('button', form);
  button.disabled = true;
  const abort = window.AbortController ? new AbortController() : null;
  const timer = setTimeout(() => abort && abort.abort(), 15000);
  try {
    const res = await fetch('send.php', {
      method: 'POST',
      body: new FormData(form),
      signal: abort ? abort.signal : undefined
    });
    const answer = await res.json();
    if (!res.ok || !answer.ok) throw new Error(res.status);
    form.reset();
    notify('Заявка отправлена. Я скоро свяжусь с вами!');
  } catch {
    notify('Не получилось отправить заявку. Пожалуйста, напишите напрямую в мессенджер выше.');
  } finally {
    clearTimeout(timer);
    button.disabled = false;
  }
});

// Cookie-плашка
const cookie = $('.cookie');
if (cookie) {
  let ok = false;
  try { ok = localStorage.getItem('cookieOk') === '1'; } catch {}
  cookie.hidden = ok;
  $('button', cookie).addEventListener('click', () => {
    cookie.hidden = true;
    try { localStorage.setItem('cookieOk', '1'); } catch {}
  });
}
