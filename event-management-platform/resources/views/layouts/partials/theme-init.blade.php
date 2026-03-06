<script>
    (function () {
        var saved = localStorage.getItem('theme');
        var theme = saved === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', theme);
    })();

    window.toggleTheme = function () {
        var current = document.documentElement.getAttribute('data-theme') || 'light';
        var next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        window.applyThemeToggleLabel();
    };

    window.applyThemeToggleLabel = function () {
        var current = document.documentElement.getAttribute('data-theme') || 'light';
        var labels = document.querySelectorAll('.js-theme-label');
        labels.forEach(function (label) {
            label.textContent = current === 'dark' ? 'Light' : 'Dark';
        });
    };

    document.addEventListener('DOMContentLoaded', window.applyThemeToggleLabel);
</script>

<style>
    :root {
        --bg-main: #f3f7fb;
        --bg-surface: #ffffff;
        --bg-muted: #e9f3ff;
        --text-strong: #0b2239;
        --text-body: #254462;
        --text-muted: #5f7892;
        --border: #cfe0f5;
        --ring: rgba(14, 116, 144, 0.32);
        --link: #0369a1;
        --brand-primary: #0f4c81;
        --brand-secondary: #0ea5a6;
        --brand-accent: #f59e0b;
        --shadow-soft: 0 12px 32px rgba(15, 76, 129, 0.12);
    }

    html[data-theme="dark"] {
        --bg-main: #4c5a6b;
        --bg-surface: #5c697a;
        --bg-muted: #667489;
        --text-strong: #f8fafc;
        --text-body: #e6eef7;
        --text-muted: #ccdae7;
        --border: #8595a8;
        --ring: rgba(125, 211, 252, 0.35);
        --link: #d2ecff;
        --brand-primary: #9ed0ff;
        --brand-secondary: #85e3d8;
        --brand-accent: #f6c96a;
        --shadow-soft: 0 14px 28px rgba(30, 41, 59, 0.3);
    }

    html, body {
        transition: background-color .25s ease, color .25s ease, border-color .25s ease;
    }

    body {
        background-color: var(--bg-main) !important;
        color: var(--text-body) !important;
        position: relative;
        overflow-x: hidden;
    }

    body::before,
    body::after {
        content: "";
        position: fixed;
        pointer-events: none;
        z-index: -1;
        filter: blur(4px);
    }

    body::before {
        top: -140px;
        left: -120px;
        width: 420px;
        height: 420px;
        background: radial-gradient(circle at center, rgba(14, 165, 166, 0.18), transparent 68%);
        animation: driftA 14s ease-in-out infinite;
    }

    body::after {
        right: -150px;
        bottom: -180px;
        width: 500px;
        height: 500px;
        background: radial-gradient(circle at center, rgba(15, 76, 129, 0.18), transparent 70%);
        animation: driftB 18s ease-in-out infinite;
    }

    @keyframes driftA {
        0%, 100% { transform: translate3d(0, 0, 0); }
        50% { transform: translate3d(18px, 12px, 0); }
    }

    @keyframes driftB {
        0%, 100% { transform: translate3d(0, 0, 0); }
        50% { transform: translate3d(-16px, -14px, 0); }
    }

    nav,
    footer,
    .bg-white {
        background-color: var(--bg-surface) !important;
    }

    .bg-gray-50,
    .bg-gray-100,
    .bg-slate-50,
    .bg-slate-100 {
        background-color: var(--bg-muted) !important;
    }

    .text-gray-900,
    .text-gray-800,
    .text-slate-900,
    .text-slate-800 {
        color: var(--text-strong) !important;
    }

    .text-gray-700,
    .text-gray-600,
    .text-slate-700,
    .text-slate-600 {
        color: var(--text-body) !important;
    }

    .text-gray-500,
    .text-gray-400,
    .text-slate-500,
    .text-slate-400 {
        color: var(--text-muted) !important;
    }

    a:not(.bg-blue-600):not(.bg-slate-900):not(.bg-white) {
        color: var(--link);
    }

    a:hover {
        color: color-mix(in srgb, var(--link) 82%, var(--brand-secondary));
    }

    .border-gray-200,
    .border-gray-300,
    .border-slate-200,
    .border-slate-300 {
        border-color: var(--border) !important;
    }

    input,
    select,
    textarea {
        background-color: var(--bg-surface) !important;
        color: var(--text-body) !important;
        border-color: var(--border) !important;
    }

    input:focus,
    select:focus,
    textarea:focus {
        outline: none;
        box-shadow: 0 0 0 3px var(--ring) !important;
    }

    .shadow-sm,
    .shadow-lg {
        box-shadow: var(--shadow-soft) !important;
    }

    .event-gradient-title {
        background: linear-gradient(120deg, var(--brand-primary), var(--brand-secondary), var(--brand-accent));
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent !important;
    }

    .event-glass {
        background: color-mix(in srgb, var(--bg-surface) 86%, transparent);
        backdrop-filter: blur(8px);
        border: 1px solid color-mix(in srgb, var(--border) 82%, transparent);
        box-shadow: var(--shadow-soft);
    }

    html[data-theme="dark"] .hero-gradient {
        filter: saturate(0.92) brightness(0.92);
    }

    /* Stronger dark-surface coverage so the whole UI theme changes, not just fields */
    html[data-theme="dark"] body {
        background-image: radial-gradient(circle at top right, rgba(203, 213, 225, 0.08), transparent 45%);
    }

    html[data-theme="dark"] main,
    html[data-theme="dark"] section,
    html[data-theme="dark"] article,
    html[data-theme="dark"] aside,
    html[data-theme="dark"] .card,
    html[data-theme="dark"] .rounded-lg.bg-white,
    html[data-theme="dark"] .rounded-xl.bg-white,
    html[data-theme="dark"] .list-group-item,
    html[data-theme="dark"] .dropdown-menu {
        background-color: var(--bg-surface) !important;
        border-color: var(--border) !important;
    }

    html[data-theme="dark"] table,
    html[data-theme="dark"] thead,
    html[data-theme="dark"] tbody,
    html[data-theme="dark"] tr,
    html[data-theme="dark"] th,
    html[data-theme="dark"] td {
        background-color: transparent !important;
        border-color: var(--border) !important;
        color: var(--text-body) !important;
    }

    html[data-theme="dark"] thead th {
        color: var(--text-muted) !important;
    }

    html[data-theme="dark"] .bg-gray-50 thead,
    html[data-theme="dark"] .bg-slate-50 thead {
        background-color: #707887 !important;
    }

    html[data-theme="dark"] .hover\:bg-gray-50:hover,
    html[data-theme="dark"] .hover\:bg-slate-50:hover {
        background-color: #7a8392 !important;
    }

    html[data-theme="dark"] .bg-gradient-to-r.from-blue-600.to-purple-600,
    html[data-theme="dark"] .bg-gradient-to-r.from-green-500.to-teal-500,
    html[data-theme="dark"] .bg-gradient-to-r.from-purple-500.to-pink-500,
    html[data-theme="dark"] .bg-gradient-to-r.from-orange-500.to-red-500 {
        filter: brightness(0.9) saturate(0.9);
    }

    html[data-theme="dark"] ::placeholder {
        color: var(--text-muted) !important;
        opacity: 1;
    }
</style>
