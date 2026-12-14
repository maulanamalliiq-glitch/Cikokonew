(() => {
    const bank = document.querySelector('[data-cs-bank]');
    const services = document.querySelector('[data-cs-services]');
    const safeUrl = (value) => {
        try {
            const url = new URL(value);
            return url.protocol === 'https:' ? url.href : null;
        } catch {
            return null;
        }
    };
    const read = async (endpoint) => {
        const url = new URL(endpoint, location.href);
        if (url.origin !== location.origin) throw new Error('Invalid endpoint');
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 12000);
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {Accept: 'application/json'},
                signal: controller.signal,
            });
            if (!response.ok) throw new Error('Request failed');
            const body = await response.json();
            if (body?.ok !== true) throw new Error('Invalid response');
            return body;
        } finally {
            clearTimeout(timer);
        }
    };

    if (bank) {
        const status = bank.querySelector('[data-cs-bank-status]');
        const values = bank.querySelector('.cs-bank-values');
        const format = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 3});
        read(bank.dataset.csBank).then(({totals, year}) => {
            const amounts = [totals?.weight_kg, totals?.amount_rp, totals?.entries];
            if (!Number.isInteger(year) || amounts.some(value =>
                !['string', 'number'].includes(typeof value) || value === '' ||
                !Number.isFinite(Number(value)))) throw new Error('Invalid totals');
            const rows = [
                ['Berat', format.format(Number(amounts[0])) + ' kg'],
                ['Nilai', 'Rp ' + format.format(Number(amounts[1]))],
                ['Setoran', format.format(Number(amounts[2]))],
            ];
            values.replaceChildren(...rows.map(([label, value]) => {
                const cell = document.createElement('div');
                const term = document.createElement('dt');
                const detail = document.createElement('dd');
                term.textContent = label;
                detail.textContent = value;
                cell.append(term, detail);
                return cell;
            }));
            status.textContent = 'Rekap terbit tahun ' + year;
            values.hidden = false;
        }).catch(() => { status.textContent = 'Rekap tahunan belum tersedia.'; });
    }

    if (services) {
        read(services.dataset.csServices).then(({items}) => {
            if (!Array.isArray(items)) throw new Error('Invalid services');
            const cards = items.filter(item => item && item.active !== false &&
                typeof item.title === 'string' && item.title.trim()).slice(0, 12).map(item => {
                const href = safeUrl(item.url);
                const card = document.createElement(href ? 'a' : 'article');
                card.className = 'cs-service';
                if (href) card.href = href;
                const icon = document.createElement('span');
                icon.className = 'cs-service-icon';
                icon.setAttribute('aria-hidden', 'true');
                const logo = safeUrl(item.logo_url);
                if (logo) {
                    const image = document.createElement('img');
                    image.src = logo;
                    image.alt = '';
                    image.loading = 'lazy';
                    image.addEventListener('error', () => { icon.textContent = '▦'; }, {once: true});
                    icon.append(image);
                } else {
                    icon.textContent = '▦';
                }
                const title = document.createElement('strong');
                title.textContent = item.title;
                card.append(icon, title);
                return card;
            });
            if (cards.length) services.replaceChildren(...cards);
        }).catch(() => {
            // Leave the server-rendered local service catalog available.
        });
    }
})();
