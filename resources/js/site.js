const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

// Menu on small screens
const toggle = $('[data-menu]');
toggle?.addEventListener('click', () => {
    const open = toggle.getAttribute('aria-expanded') !== 'true';
    toggle.setAttribute('aria-expanded', open);
    document.body.classList.toggle('menu-open', open);
});

// 3D is extra. The page is complete without it, and it is only downloaded
// where it will run well.
const canFly = () => {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData) return false;
    try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; }
};

// The 3D resort map: loaded when it is close to the screen
const map = $('[data-map]');
if (map && canFly()) {
    new IntersectionObserver((entries, watcher) => {
        if (!entries.some((e) => e.isIntersecting)) return;
        watcher.disconnect();
        import('./map/index.js').then(({ startMap }) => startMap(map)).catch(() => map.classList.remove('is-live'));
    }, { rootMargin: '600px' }).observe(map);
}

// Pictures behind the headline change slowly, with a button to stop them
const slides = $('[data-slides]');
if (slides && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const pictures = $$('img', slides);
    const pause = $('[data-pause]');
    let at = 0;
    let paused = false;
    pause.hidden = false;
    pause.addEventListener('click', () => { paused = !paused; pause.textContent = paused ? 'Play pictures' : 'Pause pictures'; });
    setInterval(() => {
        if (paused || document.hidden) return;
        pictures[at].classList.remove('is-on');
        at = (at + 1) % pictures.length;
        pictures[at].classList.add('is-on');
    }, 6500);
}

// Room list on the home page: choosing a room changes the picture beside it
$$('[data-switch]').forEach((list) => {
    const show = (button) => $$('[data-panel]', list).forEach((panel) => { panel.hidden = panel.dataset.panel !== button.dataset.show; })
        || $$('[data-show]', list).forEach((b) => b.setAttribute('aria-pressed', b === button));
    $$('[data-show]', list).forEach((button) => button.addEventListener('click', () => show(button)));
});

// "Book this" buttons fill in the form lower on the page
$$('[data-choose]').forEach((link) => link.addEventListener('click', () => {
    const field = $(link.dataset.field);
    if (field) { field.value = link.dataset.choose; field.dispatchEvent(new Event('change', { bubbles: true })); }
}));

const iso = (y, m, d) => `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
const nextDay = (day) => { const d = new Date(`${day}T12:00:00Z`); d.setUTCDate(d.getUTCDate() + 1); return d.toISOString().slice(0, 10); };

$$('form[data-booking]').forEach((form) => {
    const start = form.elements.starts_on;
    const end = form.elements.ends_on;
    const item = form.elements[form.dataset.booking === 'room' ? 'room' : 'space'];
    const box = $('[data-price]', form);
    let timer;
    let latest = 0;

    if (end) start.addEventListener('change', () => {
        if (start.value) { end.min = nextDay(start.value); if (!end.value || end.value <= start.value) end.value = nextDay(start.value); }
    });

    async function price() {
        if (!start.value || (end && !end.value)) return;
        const ask = new URLSearchParams();
        for (const name of ['room', 'space', 'starts_on', 'ends_on', 'days', 'guests', 'food', 'promo_code', 'member_number', 'guest_email']) {
            const value = form.elements[name]?.value;
            // The discount needs both the number and the email.
            if (value && !(name === 'member_number' && !form.elements.guest_email.value)) ask.set(name, value);
        }
        const mine = ++latest;
        const response = await fetch(`${form.dataset.priceUrl}?${ask}`, { headers: { Accept: 'application/json' } }).catch(() => null);
        if (!response || mine !== latest) return;
        const data = await response.json().catch(() => null);
        if (!data) return;
        const row = (label, amount, tag = 'div') => { const el = document.createElement(tag); el.append(Object.assign(document.createElement('span'), { textContent: label }), Object.assign(document.createElement('span'), { textContent: amount })); return el; };
        box.replaceChildren();
        if (response.status === 422) {
            box.append(Object.assign(document.createElement('p'), { className: 'price-note bad', textContent: Object.values(data.errors)[0][0] }));
        } else if (response.ok) {
            data.lines.forEach((l) => box.append(row(l.label, l.amount)));
            if (data.discount) box.append(row(data.discount.label, data.discount.amount));
            const total = row('Total', data.total);
            total.className = 'price-total';
            box.append(total, Object.assign(document.createElement('p'), { className: `price-note ${data.available ? 'good' : 'bad'}`, textContent: data.available ? 'These dates are free.' : 'These dates are taken. Please choose others.' }));
        }
    }
    form.addEventListener('change', () => { clearTimeout(timer); timer = setTimeout(price, 200); });

    // Month view with free days
    const calendar = $('[data-calendar]', form);
    let month = (start.value || start.min).slice(0, 7);
    async function draw() {
        const response = await fetch(`${calendar.dataset.calendar}/${item.value}?month=${month}`, { headers: { Accept: 'application/json' } }).catch(() => null);
        if (!response?.ok) { calendar.hidden = true; return; }
        const { today, days } = await response.json();
        calendar.hidden = false;
        const [y, m] = month.split('-').map(Number);
        const step = (n) => { const d = new Date(Date.UTC(y, m - 1 + n, 1)); month = d.toISOString().slice(0, 7); draw(); };
        const button = (text, name, click, off) => { const b = Object.assign(document.createElement('button'), { type: 'button', textContent: text, disabled: off }); b.setAttribute('aria-label', name); b.addEventListener('click', click); return b; };
        const head = document.createElement('div');
        head.className = 'cal-head';
        head.append(button('←', 'Month before', () => step(-1), month <= today.slice(0, 7)), Object.assign(document.createElement('strong'), { textContent: new Date(Date.UTC(y, m - 1, 1)).toLocaleDateString('en-GB', { month: 'long', year: 'numeric', timeZone: 'UTC' }) }), button('→', 'Next month', () => step(1), false));
        const grid = document.createElement('div');
        grid.className = 'cal-grid';
        'Mo Tu We Th Fr Sa Su'.split(' ').forEach((d) => grid.append(Object.assign(document.createElement('span'), { textContent: d })));
        Object.entries(days).forEach(([day, free], i) => {
            const b = button(+day.slice(8), `${day}, ${free ? 'free' : 'taken'}`, () => {
                // Second click on a later day sets the leaving date.
                if (end && start.value && day > start.value && !(end.value && end.dataset.picked)) { end.value = day; end.dataset.picked = 1; } else { start.value = day; if (end) { end.value = nextDay(day); end.min = end.value; delete end.dataset.picked; } }
                form.dispatchEvent(new Event('change', { bubbles: true }));
                mark();
            }, day < today || (!free && !end));
            if (!free) b.classList.add('taken');
            b.dataset.day = day;
            if (i === 0) b.style.gridColumnStart = ((new Date(Date.UTC(y, m - 1, 1)).getUTCDay() + 6) % 7) + 1;
            grid.append(b);
        });
        calendar.replaceChildren(head, grid);
        mark();
    }
    const mark = () => $$('[data-day]', calendar).forEach((b) => {
        const last = end ? end.value : start.value;
        b.classList.toggle('picked', b.dataset.day === start.value || b.dataset.day === last);
        b.classList.toggle('between', b.dataset.day > start.value && b.dataset.day < last);
    });
    item.addEventListener('change', draw);
    start.addEventListener('change', () => { if (start.value && start.value.slice(0, 7) !== month) { month = start.value.slice(0, 7); draw(); } else mark(); });
    end?.addEventListener('change', mark);
    draw();
    price();
});

// One press is enough
$$('form[method="post" i]').forEach((form) => form.addEventListener('submit', () => {
    const button = $('button[type="submit"]', form);
    if (button) setTimeout(() => { button.disabled = true; }, 0);
}));
addEventListener('pageshow', () => $$('button[type="submit"]').forEach((b) => { b.disabled = false; }));

// The header is see-through over the opening pictures and solid after them
const after = $('[data-after-tour]');
if (after) {
    const paint = () => document.body.classList.toggle('past-tour', after.getBoundingClientRect().top < 90);
    addEventListener('scroll', paint, { passive: true });
    paint();
}
