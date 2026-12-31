// AquaFlow — validation en ligne et graphiques Chart.js.
(() => {
    const isValidDate = value => {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
        if (!match) return false;
        const year = Number(match[1]), month = Number(match[2]), day = Number(match[3]);
        const date = new Date(Date.UTC(year, month - 1, day));
        return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day;
    };
    const today = () => {
        const date = new Date();
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    };

    document.querySelectorAll('form[data-check]').forEach(form => {
        const touched = new Set();
        let submitted = false;
        const field = name => form.elements.namedItem(name);
        const value = name => (field(name)?.value ?? '').trim();

        const messageFor = name => {
            if (name === 'numero_serie' && field(name)) {
                const current = value(name);
                if (!/^[A-Za-z0-9-]{3,30}$/.test(current)) return 'Le numéro de série doit contenir entre 3 et 30 caractères (lettres, chiffres ou tirets).';
            }
            if (name === 'id_user' && field(name) && !value(name)) return 'Veuillez choisir un citoyen.';
            if (name === 'adresse' && field(name)) {
                if (!value(name)) return 'Veuillez saisir une adresse.';
                if (value(name).length > 200) return 'L’adresse ne doit pas dépasser 200 caractères.';
            }
            if (name === 'ville' && field(name) && !value(name)) return 'Veuillez choisir un gouvernorat.';
            if (name === 'date_installation' && field(name)) {
                const date = value(name);
                if (!isValidDate(date)) return 'Veuillez saisir une date d’installation valide.';
                if (date > today()) return 'La date d’installation ne peut pas être dans le futur.';
            }
            if (name === 'statut' && field(name) && !['ACTIF', 'EN_PANNE', 'REMPLACE'].includes(value(name))) return 'Veuillez choisir un statut valide.';
            if (name === 'motif' && field(name)) {
                if (!value(name)) return 'Veuillez saisir le motif.';
                if (value(name).length > 250) return 'Le motif ne doit pas dépasser 250 caractères.';
            }
            if (name === 'id_compteur' && field(name) && !value(name)) return 'Veuillez choisir un compteur.';
            if (name === 'date_releve' && field(name) && !isValidDate(value(name))) return 'Veuillez saisir une date de relevé valide.';
            if (name === 'valeur_index' && field(name)) {
                const raw = value(name);
                if (raw === '' || !Number.isFinite(Number(raw)) || Number(raw) < 0) return 'L’index relevé doit être un nombre supérieur ou égal à zéro.';
                const select = field('id_compteur');
                const previousRaw = select?.selectedOptions?.[0]?.dataset?.previousIndex ?? '';
                if (previousRaw !== '' && Number(raw) < Number(previousRaw)) {
                    return `L’index doit être supérieur ou égal au dernier index (${Number(previousRaw).toLocaleString('fr-FR')} m³).`;
                }
            }
            if (name === 'observation' && field(name) && value(name).length > 250) return 'L’observation ne doit pas dépasser 250 caractères.';
            return '';
        };

        const renderField = name => {
            const input = field(name);
            if (!input) return;
            const label = input.closest('label');
            if (!label) return;
            let error = label.querySelector('.field-error');
            const message = messageFor(name);
            if (message && (submitted || touched.has(name))) {
                if (!error) {
                    error = document.createElement('small');
                    error.className = 'field-error';
                    error.setAttribute('role', 'alert');
                    label.appendChild(error);
                }
                error.textContent = message;
                input.classList.add('is-invalid');
                input.setAttribute('aria-invalid', 'true');
            } else {
                error?.remove();
                input.classList.remove('is-invalid');
                input.removeAttribute('aria-invalid');
            }
        };

        const names = ['numero_serie', 'id_user', 'adresse', 'ville', 'date_installation', 'statut', 'motif', 'id_compteur', 'date_releve', 'valeur_index', 'observation'];
        names.forEach(name => {
            const input = field(name);
            if (!input) return;
            input.addEventListener('blur', () => { touched.add(name); renderField(name); });
            input.addEventListener('input', () => { if (touched.has(name) || submitted) renderField(name); });
            input.addEventListener('change', () => {
                if (touched.has(name) || submitted) renderField(name);
                if (name === 'id_compteur' && (touched.has('valeur_index') || submitted)) renderField('valeur_index');
            });
        });

        form.addEventListener('submit', event => {
            submitted = true;
            let firstInvalid = null;
            names.forEach(name => {
                if (!field(name)) return;
                renderField(name);
                if (messageFor(name) && !firstInvalid) firstInvalid = field(name);
            });
            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });
    });

    if (!window.Chart) return;

    // Stabilise les graphiques dans la console admin : les transitions
    // Chart.js peuvent donner l'impression d'un zoom au premier affichage.
    const isAdminConsole = document.body.classList.contains('admin-console');

    const trendNode = document.getElementById('monthly-trend-data');
    const trendCanvas = document.getElementById('monthlyTrendChart');
    if (trendNode && trendCanvas) {
        const data = JSON.parse(trendNode.textContent || '{}');
        new Chart(trendCanvas, {
            type: 'line',
            data: { labels: data.labels || [], datasets: [{
                label: 'Consommation (m³)', data: data.values || [],
                borderColor: '#078b87', backgroundColor: 'rgba(7,139,135,.13)',
                pointBackgroundColor: '#078b87', pointRadius: 3, tension: .28, fill: true, borderWidth: 2
            }] },
            options: {
                animation: isAdminConsole ? false : undefined,
                responsive: true, maintainAspectRatio: true,
                plugins: { legend: { display: true, position: 'bottom' } },
                scales: { y: { beginAtZero: true, title: { display: true, text: 'm³' } } }
            }
        });
    }

    const governorateNode = document.getElementById('governorate-data');
    const governorateCanvas = document.getElementById('governorateChart');
    if (governorateNode && governorateCanvas) {
        const data = JSON.parse(governorateNode.textContent || '{}');
        new Chart(governorateCanvas, {
            type: 'bar',
            data: { labels: data.labels || [], datasets: [{
                label: 'Consommation (m³)', data: data.values || [],
                backgroundColor: 'rgba(8,169,159,.72)', borderColor: '#087f7d', borderWidth: 1, borderRadius: 6
            }] },
            options: {
                animation: isAdminConsole ? false : undefined,
                indexAxis: 'y', responsive: true, maintainAspectRatio: true,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, title: { display: true, text: 'm³' } } }
            }
        });
    }

    const statusNode = document.getElementById('meter-status-data');
    const statusCanvas = document.getElementById('meterStatusChart');
    if (statusNode && statusCanvas) {
        const data = JSON.parse(statusNode.textContent || '{}');
        new Chart(statusCanvas, {
            type: 'pie',
            data: { labels: data.labels || [], datasets: [{
                label: 'Nombre de compteurs', data: data.values || [],
                backgroundColor: ['#16a36a', '#dc4545', '#94a3b8'],
                borderColor: '#ffffff', borderWidth: 2
            }] },
            options: { animation: isAdminConsole ? false : undefined, responsive: true, maintainAspectRatio: true, plugins: { legend: { display: true, position: 'bottom' } } }
        });
    }
})();
