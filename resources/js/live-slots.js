// Live numbers: every few seconds the page asks the server for fresh counts
const INTERVAL = 5000;

let timer = null;
let failures = 0;

const dashboardUrl = () => document.querySelector('[data-live-dashboard]')?.dataset.liveDashboard;

const eventIds = () => [...new Set(
    [...document.querySelectorAll('[data-live-event]')].map((el) => el.dataset.liveEvent)
)].slice(0, 60);

function setText(el, value) {
    const text = String(value);

    if (el.textContent === text) return;

    el.textContent = text;
    el.classList.remove('live-flash');
    void el.offsetWidth; // restarts the highlight
    el.classList.add('live-flash');
}

function setOnline(ok) {
    document.querySelectorAll('[data-live-indicator]').forEach((el) => {
        el.classList.toggle('is-offline', !ok);

        const label = el.querySelector('[data-live-label]');
        if (label) label.textContent = ok ? 'Live' : 'Reconnecting';
    });
}

function applyCategory(id, cat) {
    document.querySelectorAll(`[data-live-cat="${id}"]`).forEach((label) => {
        label.querySelectorAll('[data-live-cat-state]').forEach((el) => {
            el.hidden = el.dataset.liveCatState !== cat.state;
        });

        label.querySelectorAll('[data-live-cat-left]').forEach((el) => setText(el, cat.left));

        const unavailable = cat.state !== 'open';
        label.classList.toggle('is-disabled', unavailable);

        const input = label.querySelector('input');

        if (input) {
            if (unavailable && input.checked) {
                input.checked = false;
                document.querySelectorAll('[data-live-notice]').forEach((notice) => { notice.hidden = false; });
            }

            input.disabled = unavailable;
        }
    });
}

function applyEvent(id, info) {
    document.querySelectorAll(`[data-live-event="${id}"]`).forEach((el) => {
        const { liveText, liveState } = el.dataset;

        if (liveText && liveText in info) setText(el, info[liveText]);
        if ('liveBar' in el.dataset) el.style.width = `${info.percent}%`;
        if ('liveProgress' in el.dataset) el.setAttribute('aria-valuenow', info.percent);
        if (liveState) el.hidden = !liveState.split(' ').includes(info.state);
    });

    Object.entries(info.categories || {}).forEach(([catId, cat]) => applyCategory(catId, cat));
}

// ---- Organizer dashboard ----

function node(tag, className, text) {
    const element = document.createElement(tag);

    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;

    return element;
}

// Text is always set with textContent, so names can never inject HTML
function renderRecent(rows) {
    const box = document.querySelector('[data-live-recent]');

    if (!box) return;

    const key = rows.map((row) => `${row.id}:${row.ago}`).join('|');

    if (box.dataset.liveKey === key) return;

    box.dataset.liveKey = key;

    const known = new Set((box.dataset.liveIds || '').split(',').filter(Boolean));
    box.dataset.liveIds = rows.map((row) => row.id).join(',');

    box.replaceChildren();

    if (!rows.length) {
        box.append(node('p', 'text-sm text-gray-700 py-3', 'No registrations yet.'));
        return;
    }

    rows.forEach((row) => {
        const item = node('div', 'py-3 flex justify-between gap-3 text-sm');
        const who = node('div');

        who.append(
            node('p', 'font-medium', row.name),
            node('p', 'text-gray-700', row.category ? `${row.event} | ${row.category}` : row.event),
        );

        item.append(who, node('span', 'text-xs text-gray-700 whitespace-nowrap', row.ago));

        if (!known.has(String(row.id))) item.classList.add('live-flash');

        box.append(item);
    });
}

function applyDashboard(data) {
    document.querySelectorAll('[data-live-total]').forEach((el) => {
        const key = el.dataset.liveTotal;

        if (data.totals && key in data.totals) setText(el, data.totals[key]);
    });

    Object.entries(data.events || {}).forEach(([id, info]) => applyEvent(id, info));

    renderRecent(data.recent || []);
}

// ---- Asking the server ----

async function refresh() {
    const dashboard = dashboardUrl();
    const ids = eventIds();

    if (!dashboard && !ids.length) return;

    try {
        const response = await fetch(dashboard || `/slots?ids=${ids.join(',')}`, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });

        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const data = await response.json();

        if (dashboard) {
            applyDashboard(data);
        } else {
            Object.entries(data).forEach(([id, info]) => applyEvent(id, info));
        }

        failures = 0;
        setOnline(true);
    } catch (error) {
        failures += 1;
        setOnline(false);
    }
}

// Asks every 5 seconds, waits longer after errors, and pauses when the tab is hidden
function loop() {
    clearTimeout(timer);

    const delay = Math.min(INTERVAL * 2 ** Math.min(failures, 4), 60000);

    timer = setTimeout(async () => {
        if (!document.hidden) await refresh();
        loop();
    }, delay);
}

export function startLiveSlots() {
    if (!document.querySelector('[data-live-event], [data-live-dashboard]')) return;

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh().then(loop);
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) refresh().then(loop);
    });

    loop();
}