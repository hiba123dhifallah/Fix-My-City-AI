/**
 * FixMyCity — Interactions communes (JavaScript natif, sans dépendance).
 * Animations d'apparition, menus, modales, notifications, compteurs,
 * validation côté client (complémentaire à la validation serveur), filtres.
 */
(function () {
    'use strict';

    const $ = (sel, ctx = document) => ctx.querySelector(sel);
    const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
    window.FMC = window.FMC || {};

    /* ---------- Chargement de la page ---------- */
    // Le script est chargé en fin de page : le DOM est prêt, on retire le voile de chargement.
    document.body.classList.add('loaded');
    // Réaffiche l'indicateur lors d'une navigation lente (> 400 ms) vers une autre page.
    window.addEventListener('beforeunload', () => {
        setTimeout(() => document.body.classList.remove('loaded'), 400);
    });
    window.addEventListener('pageshow', (e) => { if (e.persisted) document.body.classList.add('loaded'); });

    /* ---------- Apparition des sections au défilement ---------- */
    const onVisible = (elements, callback, options = { threshold: 0.12 }) => {
        if (!('IntersectionObserver' in window)) { elements.forEach(callback); return; }
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) { callback(entry.target); observer.unobserve(entry.target); }
            });
        }, options);
        elements.forEach((el) => observer.observe(el));
    };
    FMC.onVisible = onVisible;

    onVisible($$('.reveal'), (el) => {
        const delay = parseInt(el.dataset.delay || '0', 10);
        setTimeout(() => el.classList.add('visible'), delay);
    });

    /* ---------- Compteurs animés ---------- */
    const formatNumber = (n) => Math.round(n).toLocaleString('fr-FR');
    onVisible($$('[data-count]'), (el) => {
        const target = parseFloat(el.dataset.count) || 0;
        const duration = 1400;
        const start = performance.now();
        const tick = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = formatNumber(target * eased);
            if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });

    /* ---------- Barres de progression et graphiques ---------- */
    onVisible($$('[data-width]'), (el) => { requestAnimationFrame(() => { el.style.width = el.dataset.width; }); });
    onVisible($$('[data-height]'), (el) => { requestAnimationFrame(() => { el.style.height = el.dataset.height; }); });

    /* ---------- Barre de navigation ---------- */
    const navbar = $('#navbar');
    if (navbar) {
        const onScroll = () => navbar.classList.toggle('scrolled', window.scrollY > 10);
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
        const toggle = $('.nav-toggle', navbar);
        const menu = $('#nav-menu');
        if (toggle && menu) {
            toggle.addEventListener('click', () => {
                const open = menu.classList.toggle('open');
                toggle.setAttribute('aria-expanded', String(open));
            });
            $$('a', menu).forEach((a) => a.addEventListener('click', () => {
                menu.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            }));
        }
    }

    /* ---------- Menus déroulants ---------- */
    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('.dropdown-toggle');
        $$('.dropdown.open').forEach((d) => {
            if (!toggle || d !== toggle.closest('.dropdown')) {
                if (!e.target.closest('.dropdown-menu') || !d.contains(e.target)) {
                    d.classList.remove('open');
                    const t = $('.dropdown-toggle', d);
                    if (t) t.setAttribute('aria-expanded', 'false');
                }
            }
        });
        if (toggle) {
            const dropdown = toggle.closest('.dropdown');
            const open = dropdown.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
        }
    });

    /* ---------- Notifications toast ---------- */
    const dismissToast = (toast) => {
        if (!toast || toast.classList.contains('leaving')) return;
        toast.classList.add('leaving');
        setTimeout(() => toast.remove(), 350);
    };
    $$('.toast').forEach((toast, i) => setTimeout(() => dismissToast(toast), 5500 + i * 600));
    document.addEventListener('click', (e) => {
        const close = e.target.closest('.toast-close');
        if (close) dismissToast(close.closest('.toast'));
    });
    FMC.toast = (type, message) => {
        const container = $('#toasts');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.setAttribute('role', 'status');
        const p = document.createElement('p');
        p.textContent = message;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Fermer');
        close.textContent = '×';
        toast.append(p, close);
        container.appendChild(toast);
        setTimeout(() => dismissToast(toast), 5000);
    };

    /* ---------- Modales ---------- */
    let lastFocus = null;
    const openModal = (modal) => {
        if (!modal) return;
        lastFocus = document.activeElement;
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        const focusable = modal.querySelector('input:not([type=hidden]), select, textarea, button');
        if (focusable) setTimeout(() => focusable.focus(), 50);
    };
    const closeModal = (modal) => {
        if (!modal) return;
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        if (!$('.modal.open')) document.body.classList.remove('modal-open');
        if (lastFocus) lastFocus.focus();
    };
    FMC.openModal = openModal;
    FMC.closeModal = closeModal;

    /**
     * Ouverture d'une modale avec pré-remplissage optionnel :
     * <button data-modal-open="id" data-fill='{"name":"..."}' data-title="Modifier">
     */
    document.addEventListener('click', (e) => {
        const opener = e.target.closest('[data-modal-open]');
        if (opener) {
            e.preventDefault();
            const modal = document.getElementById(opener.dataset.modalOpen);
            if (!modal) return;
            const form = $('form', modal);
            if (form && opener.dataset.formAction) form.action = opener.dataset.formAction;
            if (form && opener.hasAttribute('data-fill')) {
                form.reset();
                $$('input[name="id"]', form).forEach((i) => { i.value = ''; });
                try {
                    const values = JSON.parse(opener.dataset.fill || '{}');
                    Object.entries(values).forEach(([name, value]) => {
                        $$('[name="' + name + '"]', form).forEach((field) => {
                            if (field.type === 'checkbox') field.checked = Boolean(Number(value)) || value === true;
                            else field.value = value === null ? '' : value;
                        });
                    });
                } catch (err) { /* JSON invalide : formulaire vide */ }
            }
            if (opener.dataset.title) {
                const title = $('.modal-header h3', modal);
                if (title) title.textContent = opener.dataset.title;
            }
            openModal(modal);
            return;
        }
        if (e.target.closest('[data-modal-close]')) closeModal(e.target.closest('.modal'));
        else if (e.target.classList && e.target.classList.contains('modal')) closeModal(e.target);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            $$('.modal.open').forEach(closeModal);
            $$('.dropdown.open').forEach((d) => d.classList.remove('open'));
            const lb = $('.lightbox');
            if (lb) lb.remove();
        }
    });
    // Rouvre automatiquement une modale après une erreur de validation serveur
    $$('.modal[data-autoopen]').forEach(openModal);

    /* ---------- Confirmation avant action irréversible ---------- */
    const confirmModal = $('#confirm-modal');
    let pendingForm = null;
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.dataset.confirm && !form.dataset.confirmed && confirmModal) {
            e.preventDefault();
            pendingForm = form;
            $('#confirm-message', confirmModal).textContent = form.dataset.confirm;
            const okBtn = $('#confirm-ok', confirmModal);
            okBtn.textContent = form.dataset.confirmLabel || 'Confirmer';
            okBtn.className = 'btn ' + (form.dataset.confirmStyle === 'primary' ? 'btn-primary' : 'btn-danger');
            openModal(confirmModal);
        }
    }, true);
    if (confirmModal) {
        $('#confirm-ok', confirmModal).addEventListener('click', () => {
            if (!pendingForm) return;
            pendingForm.dataset.confirmed = '1';
            closeModal(confirmModal);
            if (typeof pendingForm.requestSubmit === 'function') pendingForm.requestSubmit(); else pendingForm.submit();
            pendingForm = null;
        });
    }

    /* ---------- Validation côté client ---------- */
    const showError = (field, message) => {
        field.classList.add('is-invalid');
        const group = field.closest('.form-group') || field.parentElement;
        let error = group.querySelector('.field-error.js-error');
        if (!error) {
            error = document.createElement('span');
            error.className = 'field-error js-error';
            group.appendChild(error);
        }
        error.textContent = message;
    };
    const clearError = (field) => {
        field.classList.remove('is-invalid');
        const group = field.closest('.form-group') || field.parentElement;
        const error = group && group.querySelector('.field-error.js-error');
        if (error) error.remove();
    };
    const validateField = (field, form) => {
        const value = field.type === 'checkbox' ? field.checked : field.value.trim();
        if (field.required && (field.type === 'checkbox' ? !value : value === '')) {
            return field.type === 'checkbox' ? 'Cette case doit être cochée.' : 'Ce champ est obligatoire.';
        }
        if (field.type === 'checkbox' || value === '') return null;
        if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) return "L'adresse e-mail n'est pas valide.";
        if (field.minLength > 0 && value.length < field.minLength) return 'Au moins ' + field.minLength + ' caractères.';
        if (field.pattern && !new RegExp('^(?:' + field.pattern + ')$').test(value)) return "Le format n'est pas valide.";
        if (field.type === 'number') {
            const n = parseFloat(value);
            if (field.min !== '' && n < parseFloat(field.min)) return 'Valeur minimale : ' + field.min + '.';
            if (field.max !== '' && n > parseFloat(field.max)) return 'Valeur maximale : ' + field.max + '.';
        }
        if (field.dataset.match) {
            const other = form.querySelector('[name="' + field.dataset.match + '"]');
            if (other && other.value !== field.value) return 'Les mots de passe ne correspondent pas.';
        }
        if (field.dataset.strength !== undefined && !(/[A-Z]/.test(value) && /[a-z]/.test(value) && /\d/.test(value) && value.length >= 8)) {
            return 'Au moins 8 caractères, une majuscule, une minuscule et un chiffre.';
        }
        return null;
    };
    $$('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            let firstInvalid = null;
            $$('input, select, textarea', form).forEach((field) => {
                if (field.type === 'hidden' || field.disabled) return;
                const error = validateField(field, form);
                if (error) { showError(field, error); firstInvalid = firstInvalid || field; } else { clearError(field); }
            });
            if (firstInvalid) {
                e.preventDefault();
                e.stopImmediatePropagation();
                firstInvalid.focus();
            }
        });
        form.addEventListener('input', (e) => { if (e.target.classList.contains('is-invalid')) clearError(e.target); });
        form.addEventListener('change', (e) => { if (e.target.classList.contains('is-invalid')) clearError(e.target); });
    });

    /* ---------- Indicateur de chargement des formulaires ---------- */
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (e.defaultPrevented || !form.matches('form[data-loading], form[method="post"]')) return;
        const button = e.submitter || form.querySelector('button[type="submit"]');
        if (button && !form.dataset.confirm) {
            button.classList.add('is-loading');
            setTimeout(() => button.classList.remove('is-loading'), 8000);
        } else if (button && form.dataset.confirmed) {
            button.classList.add('is-loading');
        }
    });

    /* ---------- Affichage / masquage du mot de passe ---------- */
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-toggle-password]');
        if (!btn) return;
        const input = btn.parentElement.querySelector('input');
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        btn.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
        btn.classList.toggle('active', !visible);
    });

    /* ---------- Filtres dynamiques (soumission automatique) ---------- */
    $$('form[data-auto-submit]').forEach((form) => {
        let timer = null;
        const submit = () => {
            const page = form.querySelector('input[name="page"]');
            if (page) page.value = '1';
            form.requestSubmit ? form.requestSubmit() : form.submit();
        };
        $$('select', form).forEach((s) => s.addEventListener('change', submit));
        $$('input[type="search"], input[type="text"]', form).forEach((input) => {
            input.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(submit, 550);
            });
        });
        // Replacer le curseur dans le champ de recherche après rechargement
        const search = form.querySelector('input[type="search"]');
        if (search && search.value) {
            search.focus();
            const len = search.value.length;
            search.setSelectionRange(len, len);
        }
    });

    /* ---------- Recherche instantanée dans un tableau / une liste ---------- */
    $$('[data-live-search]').forEach((input) => {
        const target = document.getElementById(input.dataset.liveSearch);
        if (!target) return;
        const items = $$('[data-search-item]', target);
        const empty = document.getElementById(input.dataset.liveSearch + '-empty');
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            let visible = 0;
            items.forEach((item) => {
                const match = item.textContent.toLowerCase().includes(q);
                item.hidden = !match;
                if (match) visible++;
            });
            if (empty) empty.hidden = visible > 0;
        });
    });

    /* ---------- Onglets ---------- */
    $$('[data-tabs]').forEach((container) => {
        const tabs = $$('.tab', container);
        const activate = (id, updateHash) => {
            tabs.forEach((t) => t.classList.toggle('active', t.dataset.tab === id));
            $$('.tab-panel').forEach((p) => {
                if (tabs.some((t) => t.dataset.tab === p.id)) p.classList.toggle('active', p.id === id);
            });
            if (updateHash) history.replaceState(null, '', '#' + id);
        };
        tabs.forEach((t) => t.addEventListener('click', () => activate(t.dataset.tab, true)));
        const hash = location.hash.replace('#', '');
        if (hash && tabs.some((t) => t.dataset.tab === hash)) activate(hash, false);
    });

    /* ---------- Visionneuse d'images ---------- */
    document.addEventListener('click', (e) => {
        const link = e.target.closest('[data-lightbox]');
        if (link) {
            e.preventDefault();
            const box = document.createElement('div');
            box.className = 'lightbox';
            const img = document.createElement('img');
            img.src = link.getAttribute('href');
            img.alt = 'Photo agrandie';
            box.appendChild(img);
            box.addEventListener('click', () => box.remove());
            document.body.appendChild(box);
        }
    });

    /* ---------- Impression ---------- */
    document.addEventListener('click', (e) => { if (e.target.closest('[data-print]')) window.print(); });

    /* ---------- Compteur de caractères ---------- */
    $$('textarea[maxlength][data-counter]').forEach((ta) => {
        const counter = document.createElement('span');
        counter.className = 'char-counter';
        const label = ta.closest('.form-group') && ta.closest('.form-group').querySelector('.form-label');
        (label || ta.parentElement).appendChild(counter);
        const update = () => { counter.textContent = ta.value.length + ' / ' + ta.maxLength; };
        ta.addEventListener('input', update);
        update();
    });
})();
