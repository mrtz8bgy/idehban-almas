/* ایده‌بان الماس — JS خالص (بدون فریم‌ورک) */
(function () {
    'use strict';

    /* ---------- Sidebar (mobile) ---------- */
    const toggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    function closeSidebar() {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('show');
    }

    toggle?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        overlay?.classList.toggle('show');
    });
    overlay?.addEventListener('click', closeSidebar);
    document.querySelectorAll('.sidebar .ni').forEach(el => {
        if (window.innerWidth <= 860) el.addEventListener('click', closeSidebar);
    });

    /* ---------- Dropdown ---------- */
    document.querySelectorAll('[data-dropdown]').forEach(menu => {
        const btn = menu.querySelector('[data-dropdown-toggle]');
        const panel = menu.querySelector('[data-dropdown-panel]');
        btn?.addEventListener('click', (e) => {
            e.stopPropagation();
            panel?.classList.toggle('open');
        });
        document.addEventListener('click', (e) => {
            if (!menu.contains(e.target)) panel?.classList.remove('open');
        });
    });

    /* ---------- Toast auto-dismiss ---------- */
    document.querySelectorAll('[data-toast]').forEach(t => {
        setTimeout(() => {
            t.style.transition = 'opacity .4s';
            t.style.opacity = '0';
            setTimeout(() => t.remove(), 400);
        }, 4500);
    });
    document.querySelectorAll('[data-toast-close]').forEach(btn => {
        btn.addEventListener('click', () => btn.closest('[data-toast]')?.remove());
    });

    /* ---------- Confirm on forms ---------- */
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', (e) => {
            const msg = form.getAttribute('data-confirm') || 'مطمئنید؟';
            if (!window.confirm(msg)) e.preventDefault();
        });
    });

    /* ---------- Tabs ---------- */
    document.querySelectorAll('[data-tabs]').forEach(wrap => {
        wrap.querySelectorAll('[data-tab-btn]').forEach(btn => {
            btn.addEventListener('click', () => {
                wrap.querySelectorAll('[data-tab-btn]').forEach(b => b.classList.remove('on'));
                btn.classList.add('on');
                document.querySelectorAll('[data-tab-panel]').forEach(p => {
                    p.classList.toggle('hidden', p.id !== btn.dataset.tabBtn);
                });
            });
        });
    });

    /* ---------- Modals ---------- */
    document.querySelectorAll('[data-modal-open]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById(btn.dataset.modalOpen);
            modal?.classList.add('open');
        });
    });
    document.querySelectorAll('[data-modal-close]').forEach(btn => {
        btn.addEventListener('click', () => btn.closest('[data-modal]')?.classList.remove('open'));
    });
    document.querySelectorAll('[data-modal]').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.remove('open');
        });
    });

    /* ---------- Persian digits inside mobile fields ---------- */
    document.querySelectorAll('input[name="mobile"]').forEach(inp => {
        inp.addEventListener('blur', () => {
            const fa = '۰۱۲۳۴۵۶۷۸۹';
            inp.value = inp.value.replace(/[۰-۹]/g, d => String(fa.indexOf(d)));
        });
    });
})();
