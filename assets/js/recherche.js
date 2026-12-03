// Suggestions de médicaments issues du catalogue Pharmageo.
(function () {
    'use strict';
    window.PHARMA_GEO_AUTOCOMPLETE_API = true;
    document.addEventListener('DOMContentLoaded', function () {
        const configs = [
            { input: document.getElementById('rgqSimple'), list: document.getElementById('rgSuggest'), home: false },
            { input: document.querySelector('#heroSearchForm input[name="q"]'), list: null, home: true }
        ];

        configs.forEach(function (config, number) {
            const input = config.input;
            if (!input) return;
            const form = input.form;
            const list = config.list || document.createElement('ul');
            list.hidden = true;
            if (!config.list) {
                list.className = 'med-suggest';
                list.id = 'medSuggestHome';
                list.setAttribute('role', 'listbox');
                input.setAttribute('aria-autocomplete', 'list');
                input.setAttribute('aria-controls', list.id);
                form.appendChild(list);
            }
            input.setAttribute('aria-autocomplete', 'list');
            input.setAttribute('aria-controls', list.id || 'rgSuggest');
            let rows = [], active = -1, timer, request = 0;

            function close() { list.hidden = true; list.replaceChildren(); rows = []; active = -1; input.removeAttribute('aria-activedescendant'); }
            function render(items, query) {
                list.replaceChildren(); rows = items; active = -1;
                if (!items.length) {
                    const empty = document.createElement(config.home ? 'div' : 'li');
                    empty.className = config.home ? 'med-suggest__empty' : 'rg-suggest__item';
                    empty.textContent = 'Aucun médicament correspondant';
                    if (config.home) list.appendChild(empty); else { empty.setAttribute('role', 'option'); list.appendChild(empty); }
                    list.hidden = false; return;
                }
                items.forEach(function (med, i) {
                    const item = document.createElement(config.home ? 'button' : 'li');
                    item.type = config.home ? 'button' : undefined;
                    item.className = config.home ? 'med-suggest__item' : 'rg-suggest__item';
                    item.id = 'med-suggest-' + number + '-' + i;
                    item.setAttribute('role', 'option'); item.setAttribute('aria-selected', 'false');
                    const title = document.createElement('strong'); title.textContent = med.Nom_commercial || '';
                    item.appendChild(title);
                    const detail = [med.Dosage, med.Forme].filter(Boolean).join(' · ');
                    if (detail) { const small = document.createElement('small'); small.textContent = detail; item.appendChild(small); }
                    if (med.DCI) { const dci = document.createElement('small'); dci.className = 'med-suggest__dci'; dci.textContent = 'DCI : ' + med.DCI; item.appendChild(dci); }
                    item.addEventListener('mousedown', function (event) { event.preventDefault(); select(i); });
                    list.appendChild(item);
                });
                list.hidden = false;
            }
            function termInfo() {
                if (config.home) return { before: '', term: input.value };
                const parts = input.value.split(','); const term = parts.pop();
                return { before: parts.length ? parts.join(',') + ', ' : '', term: term };
            }
            function select(i) {
                const med = rows[i]; if (!med) return;
                const info = termInfo(); input.value = info.before + med.Nom_commercial;
                close(); input.focus();
                if (config.home) form.requestSubmit();
            }
            function update() {
                clearTimeout(timer);
                const current = ++request;
                const info = termInfo(), query = info.term.trim();
                if (query.length < 2) { close(); return; }
                timer = setTimeout(function () {
                    fetch((window.BASE_URL || '/') + 'api/recherche_api.php?q=' + encodeURIComponent(query), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                        .then(function (response) { if (!response.ok) throw new Error('Recherche indisponible'); return response.json(); })
                        .then(function (data) { if (current === request && input.value.indexOf(info.term) !== -1) render(Array.isArray(data) ? data : [], query); })
                        .catch(function () { if (current === request) close(); });
                }, 220);
            }
            input.addEventListener('input', update);
            input.addEventListener('keydown', function (event) {
                if (list.hidden) return;
                const options = Array.prototype.slice.call(list.querySelectorAll('[role="option"]'));
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    if (!options.length) return;
                    event.preventDefault(); active = (active + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
                    options.forEach(function (option, i) { option.setAttribute('aria-selected', i === active ? 'true' : 'false'); option.classList.toggle('is-active', i === active); });
                    input.setAttribute('aria-activedescendant', options[active].id);
                } else if (event.key === 'Enter' && active >= 0) { event.preventDefault(); select(active); }
                else if (event.key === 'Escape') close();
            });
            input.addEventListener('blur', function () { setTimeout(close, 150); });
            document.addEventListener('click', function (event) { if (!input.contains(event.target) && !list.contains(event.target)) close(); });
        });

        // Conserver les filtres historiques utilisés sur les pages qui les exposent.
        [['filtre-categorie', 'categorie'], ['filtre-distance', 'distance']].forEach(function (pair) {
            const filter = document.getElementById(pair[0]);
            if (!filter) return;
            filter.addEventListener('change', function () {
                const url = new URL(window.location.href);
                if (this.value) url.searchParams.set(pair[1], this.value);
                else url.searchParams.delete(pair[1]);
                window.location.href = url.toString();
            });
        });
    });
})();

// API historique de transmission de la position (conservée pour compatibilité).
function getLocationForSearch() {
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition(function (position) {
        fetch((window.BASE_URL || '/') + 'api/geoloc_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ latitude: position.coords.latitude, longitude: position.coords.longitude })
        });
    }, function (error) { console.warn('Géolocalisation non disponible:', error); });
}
if (!document.getElementById('heroSearchForm')) getLocationForSearch();
