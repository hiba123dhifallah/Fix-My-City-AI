/**
 * FixMyCity — Tableau de bord : barre latérale mobile, notifications (AJAX).
 */
(function () {
    'use strict';

    const sidebar = document.getElementById('sidebar');
    const toggleSidebar = (open) => {
        if (!sidebar) return;
        sidebar.classList.toggle('open', open);
        document.body.classList.toggle('modal-open', open && window.innerWidth <= 1024);
    };
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-sidebar-toggle]')) toggleSidebar(!sidebar.classList.contains('open'));
        if (e.target.closest('[data-sidebar-close]')) toggleSidebar(false);
    });
    window.addEventListener('resize', () => { if (window.innerWidth > 1024) toggleSidebar(false); });

    /** Requête POST protégée par le jeton CSRF. */
    const post = (url) => fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-Token': window.FMC.csrf, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        credentials: 'same-origin'
    }).then((r) => r.json());

    const updateCount = (count) => {
        document.querySelectorAll('[data-notif-count]').forEach((el) => {
            el.textContent = count > 9 ? '9+' : String(count);
            el.classList.toggle('hidden', count <= 0);
        });
        document.querySelectorAll('.sidebar-badge').forEach((el) => {
            if (count <= 0) el.remove(); else el.textContent = String(count);
        });
    };

    // « Tout marquer comme lu » sans rechargement
    document.querySelectorAll('form[data-ajax-mark-all]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            post(form.action).then((data) => {
                if (!data.ok) return;
                updateCount(0);
                document.querySelectorAll('.notif-item.unread').forEach((el) => el.classList.remove('unread'));
                form.remove();
                window.FMC.toast('success', 'Toutes les notifications ont été marquées comme lues.');
            }).catch(() => form.submit());
        });
    });
})();
