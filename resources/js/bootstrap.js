import axios from 'axios';
import { installAxiosSessionExpiryInterceptor } from './lib/sessionExpiry';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;
window.axios.defaults.xsrfCookieName = 'XSRF-TOKEN';
window.axios.defaults.xsrfHeaderName = 'X-XSRF-TOKEN';

installAxiosSessionExpiryInterceptor(window.axios);

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

// Herd: PHP talks to Reverb on localhost:8080; browser uses site TLS proxy (.test:443 → 8080).
const reverbScheme = import.meta.env.VITE_REVERB_SCHEME ?? 'http';
const useTLS = reverbScheme === 'https';
const reverbHost = import.meta.env.VITE_REVERB_HOST || (typeof window !== 'undefined' ? window.location.hostname : 'localhost');
const reverbPort = Number(import.meta.env.VITE_REVERB_PORT ?? (useTLS ? 443 : 8080));

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: reverbHost,
    wsPort: reverbPort,
    wssPort: reverbPort,
    forceTLS: useTLS,
    enabledTransports: useTLS ? ['wss'] : ['ws', 'wss'],
    disableStats: true,
});
