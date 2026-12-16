(() => {
    const config = document.currentScript.dataset;
    if (window.zemtabLive) return;
    window.zemtabLive = { connected: false, status: 'Connecting' };
    let timer;
    let retry;
    function refresh() {
        clearTimeout(timer);
        timer = setTimeout(() => window.dispatchEvent(new Event('zemtab:refresh')), 100);
    }
    function state(connected, status = '') {
        const changed = window.zemtabLive.connected !== connected;
        Object.assign(window.zemtabLive, { connected, status });
        window.dispatchEvent(new Event('zemtab:status'));
        if (changed) refresh();
    }
    if (!window.Pusher) return state(false, 'Live client failed to load');
    window.dispatchEvent(new Event('zemtab:status'));
    const client = new Pusher(config.key, {
        cluster: config.cluster, forceTLS: true, enabledTransports: ['ws', 'wss'],
        channelAuthorization: {
            endpoint: config.auth, transport: 'ajax',
            headers: { 'X-CSRF-TOKEN': config.token, 'Accept': 'application/json' }
        }
    });
    const channel = client.subscribe(config.channel);
    channel.bind('pusher:subscription_succeeded', () => {
        clearTimeout(retry);
        state(true);
    });
    channel.bind('pusher:subscription_error', error => {
        const code = Number(error?.status);
        state(false, 'Live authorization failed' + (code ? ' (' + code + ')' : ''));
        clearTimeout(retry);
        retry = setTimeout(() => {
            if (!window.zemtabLive.connected && client.connection.state === 'connected') client.subscribe(config.channel);
        }, 30000);
    });
    channel.bind('board.changed', refresh);
    client.connection.bind('state_change', ({current}) => {
        if (current !== 'connected') state(false, 'Live connection unavailable');
        else state(false, 'Authorizing live updates');
    });
    window.addEventListener('pagehide', () => { clearTimeout(retry); client.disconnect(); });
    window.addEventListener('pageshow', event => { if (event.persisted) client.connect(); });
})();
