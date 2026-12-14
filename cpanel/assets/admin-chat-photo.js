(() => {
    const dialog = document.querySelector('#cikoko-chat-image-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const preview = dialog.querySelector('[data-chat-preview]');
    const share = dialog.querySelector('[data-chat-share]');
    const download = dialog.querySelector('[data-chat-download]');
    const status = dialog.querySelector('[data-chat-image-status]');
    const extensions = new Map([
        ['image/jpeg', 'jpg'],
        ['image/png', 'png'],
        ['image/webp', 'webp'],
    ]);
    let pending;
    let imageFile;

    document.querySelectorAll('[data-chat-image]').forEach(link => {
        link.addEventListener('click', async event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const request = new AbortController();
            pending?.abort();
            pending = request;
            imageFile = null;
            share.disabled = true;
            preview.src = link.href;
            const downloadUrl = new URL(link.href);
            downloadUrl.searchParams.set('download', '1');
            download.href = downloadUrl.href;
            status.textContent = 'Memuat foto…';
            if (!dialog.open) dialog.showModal();

            try {
                const response = await fetch(link.href, {
                    credentials: 'same-origin',
                    redirect: 'error',
                    signal: request.signal,
                });
                const mime = response.headers.get('Content-Type')?.split(';')[0];
                if (!response.ok || !extensions.has(mime)) throw new Error('Invalid image');
                const blob = await response.blob();
                if (pending !== request || !dialog.open) return;
                if (blob.size === 0 || blob.size > 4 * 1024 * 1024) throw new Error('Invalid size');
                imageFile = new File([blob], link.dataset.imageName + '.' + extensions.get(mime), {
                    type: mime,
                });
                share.disabled = !(navigator.share && navigator.canShare?.({files: [imageFile]}));
                status.textContent = share.disabled
                    ? 'Simpan gambar, lalu lampirkan di WhatsApp.'
                    : 'Pilih WhatsApp dari menu berbagi perangkat.';
            } catch {
                if (pending === request && dialog.open && !request.signal.aborted) {
                    status.textContent = 'Foto belum dapat dibuka. Periksa sesi lalu coba lagi.';
                }
            }
        });
    });

    share.addEventListener('click', async () => {
        if (!imageFile) return;
        const current = imageFile;
        try {
            await navigator.share({files: [current]});
        } catch (error) {
            if (error.name !== 'AbortError' && dialog.open && imageFile === current) {
                status.textContent = 'Berbagi gagal. Simpan gambar, lalu lampirkan di WhatsApp.';
            }
        }
    });

    dialog.addEventListener('close', () => {
        pending?.abort();
        pending = null;
        imageFile = null;
        preview.removeAttribute('src');
        download.removeAttribute('href');
    });
})();
