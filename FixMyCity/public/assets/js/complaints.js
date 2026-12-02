/**
 * FixMyCity — Formulaires de signalement et cartes :
 * prévisualisation des photos, glisser-déposer, sélection de position,
 * cartes des points de collecte, choix rapide des montants de dons.
 *
 * Les cartes utilisent Leaflet (OpenStreetMap) si la bibliothèque est chargée ;
 * sans connexion Internet, un message de repli reste affiché.
 */
(function () {
    'use strict';

    const FMC = window.FMC || {};

    /* ---------- Prévisualisation des images ---------- */
    document.querySelectorAll('[data-upload-zone]').forEach((zone) => {
        const input = zone.querySelector('input[type=file]');
        const preview = zone.querySelector('.upload-preview');
        const show = (file) => {
            if (!file) return;
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                FMC.toast && FMC.toast('error', 'Format non autorisé. Formats acceptés : JPG, PNG, WEBP.');
                input.value = '';
                return;
            }
            if (file.size > (FMC.maxUpload || 3145728)) {
                FMC.toast && FMC.toast('error', 'Le fichier est trop volumineux (3 Mo maximum).');
                input.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                preview.src = e.target.result;
                preview.hidden = false;
                zone.classList.add('has-preview');
            };
            reader.readAsDataURL(file);
        };
        input.addEventListener('change', () => show(input.files[0]));
        ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.add('dragover'); }));
        ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.remove('dragover')));
        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            if (e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                show(e.dataTransfer.files[0]);
            }
        });
    });

    /* ---------- Cartes Leaflet (OpenStreetMap) ----------
     * Leaflet n'est chargé que si la page contient une carte, de façon asynchrone :
     * sans connexion Internet, le reste de la page fonctionne normalement et
     * un message de repli reste affiché à la place de la carte. */
    const LEAFLET = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet';
    const loadLeaflet = () => new Promise((resolve, reject) => {
        if (window.L) { resolve(); return; }
        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = LEAFLET + '.css';
        document.head.appendChild(css);
        const script = document.createElement('script');
        script.src = LEAFLET + '.js';
        script.async = true;
        script.onload = () => resolve();
        script.onerror = () => reject(new Error('Leaflet indisponible'));
        document.head.appendChild(script);
    });

    const initMaps = () => {
        const tiles = (map) => window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; contributeurs OpenStreetMap'
        }).addTo(map);
        const greenIcon = () => window.L.divIcon({
            className: 'fmc-marker',
            html: '<svg viewBox="0 0 24 24" width="34" height="34"><path fill="#20A875" stroke="#fff" stroke-width="1.5" d="M12 2C7.6 2 4 5.4 4 9.7 4 15.5 12 22 12 22s8-6.5 8-12.3C20 5.4 16.4 2 12 2z"/><circle cx="12" cy="9.5" r="3" fill="#fff"/></svg>',
            iconSize: [34, 34],
            iconAnchor: [17, 32],
            popupAnchor: [0, -28]
        });

        // Sélection d'une position (formulaires de signalement)
        const picker = document.querySelector('[data-map-picker]');
        if (picker) {
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const lat = parseFloat(picker.dataset.lat);
            const lng = parseFloat(picker.dataset.lng);
            const hasPoint = !isNaN(lat) && !isNaN(lng);
            const map = window.L.map(picker).setView(hasPoint ? [lat, lng] : [FMC.map.lat, FMC.map.lng], hasPoint ? 16 : FMC.map.zoom);
            tiles(map);
            let marker = hasPoint ? window.L.marker([lat, lng], { icon: greenIcon() }).addTo(map) : null;
            const place = (latlng) => {
                if (marker) marker.setLatLng(latlng); else marker = window.L.marker(latlng, { icon: greenIcon() }).addTo(map);
                latInput.value = latlng.lat.toFixed(7);
                lngInput.value = latlng.lng.toFixed(7);
            };
            map.on('click', (e) => place(e.latlng));
            const geo = document.querySelector('[data-geolocate]');
            if (geo) {
                geo.addEventListener('click', () => {
                    if (!navigator.geolocation) { FMC.toast('error', 'La géolocalisation n’est pas disponible sur cet appareil.'); return; }
                    geo.classList.add('is-loading');
                    navigator.geolocation.getCurrentPosition((pos) => {
                        geo.classList.remove('is-loading');
                        const latlng = window.L.latLng(pos.coords.latitude, pos.coords.longitude);
                        place(latlng);
                        map.setView(latlng, 17);
                    }, () => {
                        geo.classList.remove('is-loading');
                        FMC.toast('error', 'Impossible d’obtenir votre position. Placez le repère manuellement.');
                    }, { enableHighAccuracy: true, timeout: 10000 });
                });
            }
        }

        // Carte en lecture seule (détail d'un signalement)
        document.querySelectorAll('[data-map-view]').forEach((el) => {
            const lat = parseFloat(el.dataset.lat);
            const lng = parseFloat(el.dataset.lng);
            if (isNaN(lat) || isNaN(lng)) return;
            const map = window.L.map(el, { scrollWheelZoom: false }).setView([lat, lng], 16);
            tiles(map);
            window.L.marker([lat, lng], { icon: greenIcon() }).addTo(map).bindPopup(el.dataset.label || '');
        });

        // Carte des points de collecte
        const pointsMap = document.querySelector('[data-points-map]');
        if (pointsMap) {
            let points = [];
            try { points = JSON.parse(pointsMap.dataset.points || '[]'); } catch (e) { points = []; }
            const map = window.L.map(pointsMap).setView([FMC.map.lat, FMC.map.lng], FMC.map.zoom);
            tiles(map);
            const markers = {};
            const bounds = [];
            points.forEach((p) => {
                if (p.lat === null || p.lng === null) return;
                const popup = document.createElement('div');
                const title = document.createElement('strong');
                title.textContent = p.name;
                const addr = document.createElement('div');
                addr.textContent = p.address;
                const hours = document.createElement('small');
                hours.textContent = p.hours;
                popup.append(title, addr, hours);
                markers[p.id] = window.L.marker([p.lat, p.lng], { icon: greenIcon() }).addTo(map).bindPopup(popup);
                bounds.push([p.lat, p.lng]);
            });
            if (bounds.length > 1) map.fitBounds(bounds, { padding: [30, 30] });
            document.querySelectorAll('[data-point-id]').forEach((card) => {
                card.addEventListener('click', () => {
                    const m = markers[card.dataset.pointId];
                    document.querySelectorAll('[data-point-id]').forEach((c) => c.classList.toggle('active', c === card));
                    if (m) { map.setView(m.getLatLng(), 16); m.openPopup(); }
                });
            });
        }
    };

    if (document.querySelector('[data-map-picker], [data-map-view], [data-points-map]')) {
        loadLeaflet().then(initMaps).catch(() => {
            const geo = document.querySelector('[data-geolocate]');
            if (geo) geo.hidden = true;
        });
    }

    /* ---------- Choix rapide d'un montant de don ---------- */
    document.querySelectorAll('[data-amount]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById('amount');
            if (!input) return;
            input.value = btn.dataset.amount;
            document.querySelectorAll('[data-amount]').forEach((b) => b.classList.toggle('active', b === btn));
            input.dispatchEvent(new Event('input'));
        });
    });

    /* ---------- Champs dépendants (statut → date / compte rendu) ---------- */
    document.querySelectorAll('[data-status-select]').forEach((select) => {
        const form = select.closest('form');
        const refresh = () => {
            form.querySelectorAll('[data-show-for]').forEach((el) => {
                const statuses = el.dataset.showFor.split(',');
                el.hidden = !statuses.includes(select.value);
            });
        };
        select.addEventListener('change', refresh);
        refresh();
    });
})();
