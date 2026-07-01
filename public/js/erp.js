document.addEventListener('DOMContentLoaded', () => {
    bootErpUi();
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        window.location.reload();
        return;
    }

    bootErpUi();
});

function bootErpUi() {
    initLucide();
    initTheme();
    initSidebar();
}

function initLucide() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

function initTheme() {
    const themeToggle = document.getElementById('erp-theme-toggle');
    const html = document.documentElement;
    const savedTheme = localStorage.getItem('erp-theme') || 'light';

    html.setAttribute('data-bs-theme', savedTheme);
    updateThemeIcon(savedTheme);

    if (themeToggle && themeToggle.dataset.bound !== 'true') {
        themeToggle.dataset.bound = 'true';
        themeToggle.addEventListener('click', () => {
            const next = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-bs-theme', next);
            localStorage.setItem('erp-theme', next);
            updateThemeIcon(next);
        });
    }
}

function updateThemeIcon(theme) {
    const btn = document.getElementById('erp-theme-toggle');
    if (! btn) {
        return;
    }

    btn.innerHTML = theme === 'dark'
        ? '<i data-lucide="sun" style="width:18px;height:18px"></i>'
        : '<i data-lucide="moon" style="width:18px;height:18px"></i>';

    initLucide();
}

function initSidebar() {
    const sidebarToggle = document.getElementById('erp-sidebar-toggle');
    const sidebar = document.getElementById('erp-sidebar');
    const overlay = document.getElementById('erp-sidebar-overlay');

    if (sidebarToggle && sidebarToggle.dataset.bound !== 'true') {
        sidebarToggle.dataset.bound = 'true';
        sidebarToggle.addEventListener('click', () => {
            sidebar?.classList.toggle('show');
            overlay?.classList.toggle('show');
        });
    }

    if (overlay && overlay.dataset.bound !== 'true') {
        overlay.dataset.bound = 'true';
        overlay.addEventListener('click', () => {
            sidebar?.classList.remove('show');
            overlay?.classList.remove('show');
        });
    }
}
