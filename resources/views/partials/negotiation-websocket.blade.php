@if(! empty($negotiationPublicId))
<script>
(function () {
    const channelName = @json('private-negotiations.'.$negotiationPublicId);
    const appKey = @json((string) config('reverb.apps.apps.0.key', env('REVERB_APP_KEY', '')));
    const wsPort = @json((int) config('reverb.apps.apps.0.options.port', env('REVERB_PORT', 8080)));
    const wsScheme = @json((string) config('reverb.apps.apps.0.options.scheme', env('REVERB_SCHEME', 'http'))) === 'https' ? 'wss' : 'ws';
    if (!appKey) { return; }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let socket = null;
    let retryMs = 2000;
    let refreshing = false;

    async function refreshPanel() {
        if (refreshing) { return; }
        refreshing = true;
        try {
            const root = document.getElementById('negotiation-live-root');
            if (!root) { return; }
            const activeInput = root.querySelector('input[name="body"]');
            const draft = activeInput ? activeInput.value : '';
            const wasFocused = activeInput && document.activeElement === activeInput;

            const res = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) { return; }
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const freshRoot = doc.getElementById('negotiation-live-root');
            if (freshRoot) {
                root.replaceWith(freshRoot);
                const newInput = freshRoot.querySelector('input[name="body"]');
                if (newInput && draft) {
                    newInput.value = draft;
                    if (wasFocused) { newInput.focus(); }
                }
            }
        } catch (_) {
            // Ignore transient refresh errors
        } finally {
            refreshing = false;
        }
    }

    async function subscribePrivate(socketId) {
        try {
            const res = await fetch('/broadcasting/auth', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    socket_id: socketId,
                    channel_name: channelName,
                }),
            });
            if (!res.ok) { return; }
            const data = await res.json();
            if (data.auth && socket && socket.readyState === WebSocket.OPEN) {
                socket.send(JSON.stringify({
                    event: 'pusher:subscribe',
                    data: { channel: channelName, auth: data.auth },
                }));
            }
        } catch (_) {}
    }

    function connect() {
        const wsUrl = `${wsScheme}://${window.location.hostname}:${wsPort}/app/${appKey}?protocol=7&client=web&version=1.0`;
        try {
            socket = new WebSocket(wsUrl);
        } catch (_) {
            return;
        }

        socket.onmessage = function (ev) {
            try {
                const frame = JSON.parse(ev.data);
                if (frame.event === 'pusher:ping') {
                    socket.send(JSON.stringify({ event: 'pusher:pong', data: {} }));
                    return;
                }
                if (frame.event === 'pusher:connection_established') {
                    const inner = typeof frame.data === 'string' ? JSON.parse(frame.data) : (frame.data || {});
                    if (inner.socket_id) {
                        retryMs = 2000;
                        subscribePrivate(inner.socket_id);
                    }
                    return;
                }
                if (frame.channel === channelName && !String(frame.event || '').startsWith('pusher')) {
                    refreshPanel();
                }
            } catch (_) {}
        };

        socket.onclose = function () {
            setTimeout(connect, retryMs);
            retryMs = Math.min(retryMs * 2, 30000);
        };
    }

    connect();
})();
</script>
@endif
