(() => {
    const list = document.getElementById('payment-methods');
    if (!list) return;
    const urls = new WeakMap();
    list.addEventListener('input', event => {
        if (!event.target.matches('[data-image-size]')) return;
        const row = event.target.closest('[data-payment-method]');
        const size = `${event.target.value}px`;
        Object.assign(row.querySelector('[data-image-preview]').style, {width: size, height: size});
        row.querySelector('[data-image-size-label]').textContent = `${event.target.value} px`;
    });
    list.addEventListener('change', event => {
        const row = event.target.closest('[data-payment-method]');
        if (!row) return;
        const image = row.querySelector('[data-image-preview]');
        const panel = row.querySelector('[data-image-preview-panel]');
        const input = row.querySelector('input[type=file]');
        const remove = row.querySelector('[data-remove-image]');
        if (event.target !== input && event.target !== remove) return;
        if (urls.has(row)) { URL.revokeObjectURL(urls.get(row)); urls.delete(row); }
        const file = input.files[0];
        if (file) {
            const src = URL.createObjectURL(file);
            urls.set(row, src);
            image.src = src;
            panel.hidden = false;
        } else {
            const src = remove?.checked ? '' : image.dataset.savedSrc;
            if (src) image.src = src; else image.removeAttribute('src');
            panel.hidden = !src;
        }
    });
})();
