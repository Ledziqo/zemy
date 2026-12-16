(() => {
    const config = document.currentScript.dataset;
    if (!window.Pusher || window.zemtabLive) return;
    let connected = false;
    let timer;
    function refresh() {
        clearTimeout(timer);
        timer = setTimeout(() => window.dispatchEvent(new Event('zemtab:refresh')), 100);
    }
    function state(value) {
        if (value === connected) return;
        connected = value;
        window.zemtabLive.connected = value;
        refresh(); // Catch up on changes missed during reconnect or switch to fallback.
    }
    window.zemtabLive = { connected: false };
    const client = new Pusher(config.key, {
        cluster: config.cluster, forceTLS: true, enabledTransports: ['ws', 'wss'],
        channelAuthorization: {
            endpoint: config.auth, transport: 'ajax',
            headers: { 'X-CSRF-TOKEN': config.token, 'Accept': 'application/json' }
        }
    });
    const channel = client.subscribe(config.channel);
    channel.bind('pusher:subscription_succeeded', () => state(true));
    channel.bind('pusher:subscription_error', () => state(false));
    channel.bind('board.changed', refresh);
    client.connection.bind('state_change', ({current}) => {
        if (current !== 'connected') state(false);
    });
    window.addEventListener('pagehide', () => client.disconnect());
    window.addEventListener('pageshow', event => { if (event.persisted) client.connect(); });
})();
