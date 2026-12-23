import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

let instance = null;

/** Lazily connects to Reverb using the settings shared by HandleInertiaRequests. */
export function useEcho(reverb) {
    if (instance || !reverb?.key) return instance;
    window.Pusher = Pusher;
    try {
        instance = new Echo({
            broadcaster: 'reverb',
            key: reverb.key,
            wsHost: reverb.host,
            wsPort: reverb.port,
            wssPort: reverb.port,
            forceTLS: reverb.scheme === 'https',
            enabledTransports: ['ws', 'wss'],
        });
    } catch (e) {
        console.warn('Realtime unavailable', e);
        instance = null;
    }
    return instance;
}
