(() => {
    const root = document.querySelector('[data-bank-admin]');
    if (!root) return;

    const find = name => root.querySelector('[data-bank-' + name + ']');
    const register = find('register');
    const link = find('link');
    const resident = find('resident');
    const owner = find('owner');
    const source = find('source');
    const year = find('year');
    const confirmed = find('confirm');
    const loadStatus = find('load-status');
    const registerButton = register.querySelector('button');
    const linkButton = link.querySelector('button');
    let accounts = [];
    let archive = [];
    let requestNumber = 0;
    let saving = false;

    async function request(action, params = {}, body = null) {
        const url = new URL(root.dataset.api, location.href);
        if (url.origin !== location.origin) throw new Error('Alamat layanan tidak valid.');
        url.searchParams.set('action', action);
        for (const [key, value] of Object.entries(params)) url.searchParams.set(key, value);
        const headers = {Accept: 'application/json'};
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            headers['X-Cikoko-CSRF'] = root.dataset.csrf;
        }
        const response = await fetch(url, {
            credentials: 'same-origin',
            method: body === null ? 'GET' : 'POST',
            headers,
            body: body === null ? undefined : JSON.stringify(body),
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || data?.ok !== true) {
            throw new Error(typeof data?.error === 'string' ? data.error : 'Layanan belum dapat diakses.');
        }
        return data;
    }

    function options(select, rows, label, filter, placeholder) {
        const previous = select.value;
        const query = filter.trim().toLocaleLowerCase('id-ID');
        const visible = rows.filter(row => label(row).toLocaleLowerCase('id-ID').includes(query));
        select.replaceChildren(new Option(visible.length ? placeholder : 'Tidak ada pilihan', ''));
        for (const row of visible) select.add(new Option(label(row), String(row.id)));
        if (visible.some(row => String(row.id) === previous)) select.value = previous;
        select.disabled = saving || !visible.length;
    }

    function syncButtons() {
        registerButton.disabled = saving || !resident.value;
        linkButton.disabled = saving || !source.value || !owner.value || !confirmed.checked;
    }

    function render() {
        const accountLabel = row => row.name + ' · ' + (row.username || row.role);
        options(resident, accounts.filter(row => row.role === 'warga' && row.is_member !== true),
            accountLabel, find('resident-search').value, 'Pilih akun warga');
        options(owner, accounts, accountLabel, find('owner-search').value, 'Pilih akun tujuan');
        options(source, archive, row => row.id + ' · ' + row.entries + ' catatan',
            find('source-search').value, 'Pilih nama pada arsip');
        syncButtons();
    }

    async function refresh() {
        const current = ++requestNumber;
        const selectedYear = year.value;
        archive = [];
        render();
        loadStatus.textContent = 'Memuat anggota dan arsip…';
        try {
            const [members, history] = await Promise.all([
                request('bank_members'),
                request(selectedYear === '2026' ? 'bank_archive_2026' : 'bank_archive_historical',
                    {year: selectedYear}),
            ]);
            if (current !== requestNumber) return;
            accounts = (Array.isArray(members.items) ? members.items : [])
                .filter(row => row?.active === true && typeof row.name === 'string'
                    && ['warga', 'pjlp', 'pppk'].includes(row.role));
            const rows = selectedYear === '2026' ? history.member_mapping : history.names;
            archive = (Array.isArray(rows) ? rows : [])
                .filter(row => row && !(row.matched_user_id ?? row.user_id)
                    && typeof row.source_member_name === 'string')
                .map(row => ({id: row.source_member_name, entries: row.total_rows ?? row.entries ?? 0}));
            render();
            loadStatus.textContent = archive.length
                ? archive.length + ' nama pada arsip ' + selectedYear + ' belum terhubung.'
                : 'Tidak ada nama yang belum terhubung pada arsip ' + selectedYear + '.';
        } catch (error) {
            if (current === requestNumber) loadStatus.textContent = error.message;
        }
    }

    async function save(action, payload, status, form) {
        if (saving) return;
        saving = true;
        render();
        status.textContent = 'Menyimpan…';
        try {
            const result = await request(action, {}, payload);
            form.reset();
            if (form === link) year.value = String(payload.year);
            status.textContent = result.message || 'Perubahan tersimpan.';
            await refresh();
        } catch (error) {
            status.textContent = error.message;
        } finally {
            saving = false;
            render();
        }
    }

    year.addEventListener('change', () => {
        confirmed.checked = false;
        refresh();
    });
    for (const name of ['resident-search', 'source-search', 'owner-search']) {
        find(name).addEventListener('input', () => {
            if (name !== 'resident-search') confirmed.checked = false;
            render();
        });
    }
    for (const field of [source, owner, resident, confirmed]) {
        field.addEventListener('change', () => {
            if (field === source || field === owner) confirmed.checked = false;
            syncButtons();
        });
    }
    register.addEventListener('submit', event => {
        event.preventDefault();
        if (resident.value) save('bank_member_set', {user_id: resident.value, active: true},
            find('register-status'), register);
    });
    link.addEventListener('submit', event => {
        event.preventDefault();
        if (source.value && owner.value && confirmed.checked) save('bank_archive_link',
            {source_member_name: source.value, member_user_id: owner.value, year: Number(year.value)},
            find('link-status'), link);
    });
    refresh();
})();
