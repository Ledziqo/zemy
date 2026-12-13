(() => {
    const flash = document.querySelector('[data-flash]');
    if (flash) setTimeout(() => flash.remove(), 5500);

    // Leave AJAX handlers, downloads and the clicked submit button's value alone.
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.method !== 'post' || form.target ||
            !form.closest('.dashboard-main, #guest-room-home, #demo, .review-page, .guest-menu')) return;
        if (form.dataset.sending) {
            event.preventDefault();
            return;
        }
        const button = event.submitter;
        form.dataset.sending = 'true';
        form.setAttribute('aria-busy','true');
        if (button) button.dataset.sending = 'true';
        const reset = () => {
            delete form.dataset.sending;
            form.removeAttribute('aria-busy');
            if (button) delete button.dataset.sending;
            window.removeEventListener('pageshow', reset);
        };
        window.addEventListener('pageshow', reset);
        setTimeout(reset, 12000);
    });

    const nav = document.querySelector('.dashboard-nav');
    if (nav) {
        try {
            nav.scrollTop = Number(sessionStorage.getItem('zt-nav')) || 0;
            window.addEventListener('pagehide', () => {
                if (nav.clientHeight) sessionStorage.setItem('zt-nav', nav.scrollTop);
            });
        } catch {}
    }
    for (const image of document.querySelectorAll('.guest-item-card img,.hotel-thumb[src]')) {
        if (!image.complete) {
            image.classList.add('image-pending');
            const done = () => image.classList.remove('image-pending');
            image.addEventListener('load',done,{once:true});
            image.addEventListener('error',done,{once:true});
        }
    }
})();
