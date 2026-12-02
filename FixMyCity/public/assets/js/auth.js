/**
 * FixMyCity — Pages d'authentification : robustesse du mot de passe,
 * remplissage des comptes de démonstration (mode développement).
 */
(function () {
    'use strict';

    const labels = ['Trop court', 'Faible', 'Moyen', 'Bon', 'Excellent'];

    document.querySelectorAll('input[data-strength]').forEach((input) => {
        const group = input.closest('.form-group');
        const meter = group.querySelector('.strength');
        const label = group.querySelector('.strength-label');
        input.addEventListener('input', () => {
            const v = input.value;
            let score = 0;
            if (v.length >= 8) score++;
            if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
            if (/\d/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score++;
            if (v.length < 8) score = Math.min(score, 1);
            if (meter) meter.dataset.level = v ? String(Math.max(1, score)) : '0';
            if (label) label.textContent = v ? 'Robustesse : ' + labels[score] : 'Majuscule, minuscule et chiffre requis.';
        });
    });

    document.querySelectorAll('[data-demo-login]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const email = document.getElementById('email');
            const password = document.getElementById('password');
            if (email && password) {
                email.value = btn.dataset.demoLogin;
                password.value = btn.dataset.demoPass;
                email.dispatchEvent(new Event('input'));
                password.focus();
            }
        });
    });
})();
