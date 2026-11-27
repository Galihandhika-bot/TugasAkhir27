import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const key = document.querySelector('meta[name="reverb-key"]')?.content;

if (key) {
    window.Pusher = Pusher;
    window.BookPlayEcho = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: window.location.hostname || document.querySelector('meta[name="reverb-host"]')?.content,
        wsPort: Number(document.querySelector('meta[name="reverb-port"]')?.content || 8080),
        wssPort: Number(document.querySelector('meta[name="reverb-port"]')?.content || 8080),
        forceTLS: document.querySelector('meta[name="reverb-scheme"]')?.content === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}

/* --------------------------------------------------------------------------
 | Toast feedback
 | ------------------------------------------------------------------------ */
const toastRoot = document.getElementById('toast-root');

const toastIcons = {
    success: '<path d="M20 6 9 17l-5-5"/>',
    error: '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
};

function dismissToast(element) {
    if (!element || element.dataset.dismissed === 'true') return;
    element.dataset.dismissed = 'true';
    element.classList.remove('animate-toast-in');
    element.classList.add('animate-toast-out');
    window.setTimeout(() => element.remove(), 200);
}

function showToast(message, type = 'success') {
    if (!toastRoot || !message) return;

    const success = type === 'success';
    const wrapper = document.createElement('div');
    wrapper.className = `pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border bg-white p-4 shadow-lg animate-toast-in ${success ? 'border-emerald-200' : 'border-red-200'}`;
    wrapper.setAttribute('role', 'status');

    const iconWrap = document.createElement('span');
    iconWrap.className = `mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full ${success ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600'}`;
    iconWrap.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4">${toastIcons[success ? 'success' : 'error']}</svg>`;

    const text = document.createElement('p');
    text.className = 'flex-1 text-sm text-slate-700';
    text.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'rounded p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
    close.setAttribute('aria-label', 'Dismiss');
    close.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';
    close.addEventListener('click', () => dismissToast(wrapper));

    wrapper.append(iconWrap, text, close);
    toastRoot.appendChild(wrapper);

    window.setTimeout(() => dismissToast(wrapper), 5000);
}

window.PlayBookToast = { show: showToast };

if (window.__playbookFlash?.message) {
    showToast(window.__playbookFlash.message, window.__playbookFlash.type || 'success');
}

/* --------------------------------------------------------------------------
 | Loading state for submit buttons
 | ------------------------------------------------------------------------ */
document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"], button[data-submit]');
        if (!button || button.dataset.loading === 'true') return;

        button.dataset.loading = 'true';
        button.setAttribute('disabled', 'disabled');
        button.setAttribute('aria-busy', 'true');

        const spinner = button.querySelector('[data-btn-spinner]');
        if (spinner) spinner.classList.remove('hidden');
    });
});

/* --------------------------------------------------------------------------
 | Responsive sidebar
 | ------------------------------------------------------------------------ */
const sidebar = document.getElementById('admin-sidebar');
const sidebarOverlay = document.getElementById('sidebar-overlay');

if (sidebar && sidebarOverlay) {
    const openSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        sidebarOverlay.classList.remove('hidden');
    };
    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        sidebarOverlay.classList.add('hidden');
    };

    document.querySelectorAll('[data-sidebar-open]').forEach((button) => button.addEventListener('click', openSidebar));
    document.querySelectorAll('[data-sidebar-close]').forEach((button) => button.addEventListener('click', closeSidebar));
}
