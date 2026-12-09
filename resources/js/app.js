/**
 * Клієнтські сценарії застосунку «Затишно».
 * Уся критична перевірка даних виконується на сервері; JavaScript лише
 * покращує зручність інтерфейсу (меню, галерея, підрахунок вартості тощо).
 */

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

const formatMoney = (value) =>
    new Intl.NumberFormat('uk-UA', { maximumFractionDigits: 0 }).format(value) + ' ₴';

const toDate = (value) => (value ? new Date(`${value}T00:00:00`) : null);
const toIso = (date) => {
    const offset = date.getTimezoneOffset() * 60000;
    return new Date(date.getTime() - offset).toISOString().slice(0, 10);
};
const addDays = (date, days) => {
    const copy = new Date(date);
    copy.setDate(copy.getDate() + days);
    return copy;
};

/* ---------- Мобільне меню та випадні списки ---------- */
function initMenus() {
    $$('[data-toggle]').forEach((button) => {
        const target = document.getElementById(button.dataset.toggle);
        if (!target) return;
        button.addEventListener('click', (event) => {
            event.stopPropagation();
            const hidden = target.hasAttribute('hidden');
            $$('[data-dropdown]').forEach((el) => el !== target && el.setAttribute('hidden', ''));
            hidden ? target.removeAttribute('hidden') : target.setAttribute('hidden', '');
            button.setAttribute('aria-expanded', String(hidden));
        });
    });

    // Бічна панель адмінки на мобільних пристроях.
    $$('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.stopPropagation();
            $('#admin-sidebar')?.classList.toggle('max-lg:hidden');
        });
    });

    document.addEventListener('click', (event) => {
        const sidebar = $('#admin-sidebar');
        if (sidebar && !sidebar.contains(event.target) && window.innerWidth < 1024) {
            sidebar.classList.add('max-lg:hidden');
        }
        $$('[data-dropdown]').forEach((el) => {
            if (!el.contains(event.target)) el.setAttribute('hidden', '');
        });
    });
}

/* ---------- Флеш-повідомлення ---------- */
function initFlash() {
    $$('[data-flash]').forEach((el) => {
        $('[data-flash-close]', el)?.addEventListener('click', () => el.remove());
        if (el.dataset.flash === 'success') {
            setTimeout(() => {
                el.classList.add('opacity-0', 'translate-y-[-6px]');
                setTimeout(() => el.remove(), 300);
            }, 6000);
        }
    });
}

/* ---------- Пара полів «заїзд — виїзд» ---------- */
function initDateRanges() {
    $$('[data-date-range]').forEach((root) => {
        const checkIn = $('[data-check-in]', root);
        const checkOut = $('[data-check-out]', root);
        if (!checkIn || !checkOut) return;

        const sync = () => {
            const start = toDate(checkIn.value);
            if (!start) return;
            const minOut = toIso(addDays(start, 1));
            checkOut.min = minOut;
            if (!checkOut.value || checkOut.value <= checkIn.value) {
                checkOut.value = minOut;
            }
            checkOut.dispatchEvent(new Event('change', { bubbles: true }));
        };

        checkIn.addEventListener('change', sync);
    });
}

/* ---------- Галерея на детальній сторінці ---------- */
function initGallery() {
    const gallery = $('[data-gallery]');
    if (!gallery) return;
    const main = $('[data-gallery-main]', gallery);
    const thumbs = $$('[data-gallery-thumb]', gallery);
    const counter = $('[data-gallery-counter]', gallery);
    let index = 0;

    const show = (i) => {
        index = (i + thumbs.length) % thumbs.length;
        main.src = thumbs[index].dataset.full;
        main.alt = thumbs[index].dataset.alt || main.alt;
        thumbs.forEach((t, k) => {
            t.classList.toggle('ring-2', k === index);
            t.classList.toggle('ring-brand-500', k === index);
            t.classList.toggle('opacity-70', k !== index);
        });
        if (counter) counter.textContent = `${index + 1} / ${thumbs.length}`;
    };

    thumbs.forEach((thumb, i) => thumb.addEventListener('click', () => show(i)));
    $('[data-gallery-prev]', gallery)?.addEventListener('click', () => show(index - 1));
    $('[data-gallery-next]', gallery)?.addEventListener('click', () => show(index + 1));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') show(index - 1);
        if (event.key === 'ArrowRight') show(index + 1);
    });
    if (thumbs.length) show(0);
}

/* ---------- Попередній розрахунок вартості бронювання ---------- */
function initBookingForm() {
    const form = $('[data-booking-form]');
    if (!form) return;
    const checkIn = $('[data-check-in]', form);
    const checkOut = $('[data-check-out]', form);
    const guests = $('[name="guests"]', form);
    const summary = $('[data-booking-summary]', form);
    const submit = $('[type="submit"]', form);

    const update = () => {
        const room = $('[name="room_id"]:checked', form);
        const start = toDate(checkIn.value);
        const end = toDate(checkOut.value);
        const nights = start && end ? Math.round((end - start) / 86400000) : 0;

        $$('[data-room-option]', form).forEach((option) => {
            const input = $('input', option);
            const max = Number(option.dataset.maxGuests);
            const tooSmall = Number(guests.value) > max;
            option.classList.toggle('opacity-50', tooSmall || option.dataset.free === '0');
            option.classList.toggle('ring-2', input.checked);
            option.classList.toggle('ring-brand-500', input.checked);
            option.classList.toggle('border-brand-300', input.checked);
        });

        if (!room || nights <= 0) {
            summary.innerHTML = '<p class="text-sm text-slate-500">Оберіть дати та тип номера, щоб побачити вартість.</p>';
            return;
        }

        const price = Number(room.dataset.price);
        const word = nights % 10 === 1 && nights % 100 !== 11 ? 'ніч'
            : [2, 3, 4].includes(nights % 10) && ![12, 13, 14].includes(nights % 100) ? 'ночі' : 'ночей';
        summary.innerHTML = `
            <div class="flex justify-between text-sm text-slate-600"><span>${formatMoney(price)} × ${nights} ${word}</span><span>${formatMoney(price * nights)}</span></div>
            <div class="mt-3 flex justify-between border-t border-slate-200 pt-3 text-base font-bold text-slate-900"><span>Разом</span><span>${formatMoney(price * nights)}</span></div>
            <p class="mt-2 text-xs text-slate-500">Остаточну вартість і наявність номерів перевіряє сервер під час підтвердження.</p>`;
        if (submit) submit.disabled = false;
    };

    form.addEventListener('change', update);
    form.addEventListener('input', update);
    update();

    // Кнопка «Перевірити доступність» перезавантажує сторінку з новими датами.
    $('[data-check-availability]', form)?.addEventListener('click', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('check_in', checkIn.value);
        url.searchParams.set('check_out', checkOut.value);
        url.searchParams.set('guests', guests.value);
        url.hash = 'booking';
        window.location.href = url.toString();
    });
}

/* ---------- Модальне вікно підтвердження дій ---------- */
function initConfirm() {
    const modal = $('#confirm-modal');
    if (!modal) return;
    const title = $('[data-confirm-title]', modal);
    const text = $('[data-confirm-text]', modal);
    const ok = $('[data-confirm-ok]', modal);
    let pendingForm = null;

    const close = () => {
        modal.setAttribute('hidden', '');
        pendingForm = null;
    };

    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1') return;
            event.preventDefault();
            pendingForm = form;
            title.textContent = form.dataset.confirmTitle || 'Підтвердьте дію';
            text.textContent = form.dataset.confirm;
            ok.textContent = form.dataset.confirmButton || 'Підтвердити';
            modal.removeAttribute('hidden');
            ok.focus();
        });
    });

    ok.addEventListener('click', () => {
        if (!pendingForm) return;
        pendingForm.dataset.confirmed = '1';
        pendingForm.requestSubmit ? pendingForm.requestSubmit() : pendingForm.submit();
        close();
    });
    $$('[data-confirm-cancel]', modal).forEach((btn) => btn.addEventListener('click', close));
    document.addEventListener('keydown', (event) => event.key === 'Escape' && close());
}

/* ---------- Адмін: динамічний список типів номерів ---------- */
function initRoomsRepeater() {
    const root = $('[data-rooms]');
    if (!root) return;
    const list = $('[data-rooms-list]', root);
    const template = $('#room-template');
    const capacity = $('[data-capacity]');

    const renumber = () => {
        $$('[data-room-row]', list).forEach((row, i) => {
            $$('[data-name]', row).forEach((input) => {
                input.name = `rooms[${i}][${input.dataset.name}]`;
            });
            $('[data-room-number]', row).textContent = i + 1;
        });
        const total = $$('[data-name="quantity"]', list).reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        if (capacity) capacity.textContent = total;
    };

    $('[data-room-add]', root).addEventListener('click', () => {
        list.appendChild(template.content.cloneNode(true));
        renumber();
    });

    list.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-room-remove]');
        if (!remove) return;
        if ($$('[data-room-row]', list).length <= 1) {
            alertInline(root, 'Готель повинен мати щонайменше один тип номера.');
            return;
        }
        remove.closest('[data-room-row]').remove();
        renumber();
    });

    list.addEventListener('input', renumber);
    renumber();
}

function alertInline(root, message) {
    const box = $('[data-rooms-alert]', root);
    if (!box) return;
    box.textContent = message;
    box.removeAttribute('hidden');
    setTimeout(() => box.setAttribute('hidden', ''), 3500);
}

/* ---------- Адмін: попередній перегляд зображень ---------- */
function initImagePreview() {
    $$('[data-image-input]').forEach((input) => {
        const preview = document.getElementById(input.dataset.imageInput);
        input.addEventListener('change', () => {
            if (!preview) return;
            preview.innerHTML = '';
            Array.from(input.files).forEach((file) => {
                const wrapper = document.createElement('div');
                wrapper.className = 'relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50';
                const tooBig = file.size > 2 * 1024 * 1024;
                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.className = 'aspect-[4/3] w-full object-cover';
                    wrapper.appendChild(img);
                }
                const caption = document.createElement('p');
                caption.className = `truncate px-2 py-1 text-xs ${tooBig ? 'text-rose-600 font-semibold' : 'text-slate-500'}`;
                caption.textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(2)} МБ${tooBig ? ' — більше 2 МБ' : ''}`;
                wrapper.appendChild(caption);
                preview.appendChild(wrapper);
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initMenus();
    initFlash();
    initDateRanges();
    initGallery();
    initBookingForm();
    initConfirm();
    initRoomsRepeater();
    initImagePreview();
});
