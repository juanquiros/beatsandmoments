import './stimulus_bootstrap.js';

const $ = (id) => document.getElementById(id);
const reduced = matchMedia('(prefers-reduced-motion:reduce)').matches;

/* ---------- Menú y botón flotante ---------- */
const top = $('top');
const menu = $('menu');
const setMenu = (open) => {
    top.classList.toggle('open', open);
    menu.setAttribute('aria-expanded', open);
    menu.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
};
menu.addEventListener('click', () => setMenu(!top.classList.contains('open')));
$('nav').addEventListener('click', () => setMenu(false));
addEventListener('keydown', (event) => event.key === 'Escape' && setMenu(false));

const onScroll = () => {
    top.classList.toggle('on', scrollY > 40);
    $('fl')?.classList.toggle('on', scrollY > innerHeight * 0.7);
};
addEventListener('scroll', onScroll, { passive: true });
onScroll();

/* ---------- Videos: se reproducen solo mientras se ven ---------- */
const pause = $('pause');
if (pause) {
    const videos = [...document.querySelectorAll('video')];
    const visible = new Set();
    let play = !reduced;
    const run = () => {
        videos.forEach((video) => (play && visible.has(video) ? video.play().catch(() => {}) : video.pause()));
        pause.textContent = play ? 'Pausar videos' : 'Ver en movimiento';
    };
    const watch = new IntersectionObserver((entries) => {
        entries.forEach(({ target, isIntersecting }) => (isIntersecting ? visible.add(target) : visible.delete(target)));
        run();
    });
    videos.forEach((video) => {
        video.muted = true;
        watch.observe(video);
    });
    pause.addEventListener('click', () => {
        play = !play;
        run();
    });
}

/* ---------- Carrusel de Instagram ---------- */
const reels = $('reels');
if (reels) {
    const move = (direction) => reels.scrollBy({ left: direction * 306, behavior: reduced ? 'auto' : 'smooth' });
    $('prev').addEventListener('click', () => move(-1));
    $('next').addEventListener('click', () => move(1));
    reels.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            event.preventDefault();
            move(event.key === 'ArrowRight' ? 1 : -1);
        }
    });
}

/* ---------- Pedido de presupuesto: arma el mensaje de WhatsApp ---------- */
const form = $('form');
if (form) {
    const value = (id) => $(id).value.trim();
    const update = () => {
        const lines = ['Hola Beats! Quiero pedir un presupuesto.'];
        if (value('tipo')) lines.push('Evento: ' + value('tipo'));
        if (value('fecha')) lines.push('Fecha: ' + value('fecha').split('-').reverse().join('/'));
        if (value('zona')) lines.push('Zona o salón: ' + value('zona'));
        if (value('inv')) lines.push('Invitados: ' + value('inv'));
        const services = [...form.querySelectorAll('.ch :checked')].map((input) => input.value);
        if (services.length) lines.push('Me interesa: ' + services.join(', '));
        $('send').href = form.dataset.wa + '?text=' + encodeURIComponent(lines.join('\n'));

        const missing = [['fecha', 'la fecha'], ['zona', 'la zona'], ['inv', 'los invitados']].filter(([id]) => !value(id)).map(([, label]) => label);
        const text = missing.length
            ? 'Para cotizarte mejor, sumá ' + missing.join(', ').replace(/, ([^,]*)$/, ' y $1') + '.'
            : 'Listo: se abre WhatsApp con el mensaje armado.';
        if ($('msg').textContent !== text) $('msg').textContent = text;
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        $('send').click();
    });
    update();
}

/* ---------- Efectos de scroll, al bajar y al subir ---------- */
const sections = [...document.querySelectorAll('main>section')];
if (!reduced && sections.length > 1) {
    const root = document.documentElement;
    const clamp = (number) => Math.min(1, Math.max(0, number));
    const set = (element, name, number) => {
        const next = number.toFixed(3);
        if (element.style.getPropertyValue(name) !== next) element.style.setProperty(name, next);
    };
    root.classList.add('fx');

    // Cada sección se fija cuando se vio entera: las más altas que la pantalla, al llegar a su final.
    const measure = () => {
        const height = root.clientHeight;
        const tops = sections.map((section) => Math.min(0, height - section.offsetHeight));
        sections.forEach((section, index) => section.style.setProperty('--top', tops[index] + 'px'));
        update();
    };

    let queued = false;
    const update = () => {
        queued = false;
        const height = root.clientHeight;
        const rects = sections.map((section) => section.getBoundingClientRect());
        sections.forEach((section, index) => {
            const next = rects[index + 1];
            const covered = next ? clamp((Math.min(rects[index].bottom, height) - next.top) / Math.min(rects[index].height, height)) : 0;
            set(section, '--out', covered);
            set(section, '--in', clamp(1 - rects[index].top / height));
            // Al subir, lo tapado vuelve a entrar desde arriba
            if (covered > 0.95) section.classList.add('cov');
            else if (covered < 0.7) section.classList.remove('cov');
        });
    };
    const queue = () => {
        if (!queued) {
            queued = true;
            requestAnimationFrame(update);
        }
    };

    const items = [...document.querySelectorAll('main .r')];
    items.forEach((item) => {
        const siblings = [...item.parentElement.children].filter((child) => child.classList.contains('r'));
        item.style.setProperty('--d', Math.min(siblings.indexOf(item), 5) * 70 + 'ms');
        if (item.getBoundingClientRect().top > innerHeight) item.classList.add('below');
    });
    const reveal = new IntersectionObserver((entries) => {
        entries.forEach(({ target, isIntersecting, boundingClientRect }) => {
            target.classList.toggle('below', !isIntersecting && boundingClientRect.top > innerHeight / 2);
            target.classList.toggle('above', !isIntersecting && boundingClientRect.top <= innerHeight / 2);
        });
    }, { rootMargin: '0px 0px -6% 0px' });
    items.forEach((item) => reveal.observe(item));

    // Con teclado se puede llegar a un enlace que quedó tapado: se lo trae a la vista.
    document.addEventListener('focusin', ({ target }) => {
        const index = sections.findIndex((section) => section.contains(target));
        const next = sections[index + 1];
        if (index < 0 || !next || target.getBoundingClientRect().bottom <= next.getBoundingClientRect().top) return;
        const start = sections.slice(0, index).reduce((sum, section) => sum + section.offsetHeight, 0);
        const inside = target.getBoundingClientRect().top - sections[index].getBoundingClientRect().top;
        scrollTo({ top: start + inside - 160 });
    });

    addEventListener('scroll', queue, { passive: true });
    addEventListener('resize', measure);
    const resized = new ResizeObserver(measure);
    sections.forEach((section) => resized.observe(section));
    measure();
}
