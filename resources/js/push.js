// The app on the home screen: the service worker (offline page, push) for every page, the
// switch in the profile that turns push on or off for this device, and the install assistant on
// the start page (Livewire Dashboard\InstallApp).
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {}));
}

// The browser's own install offer (Chrome, Edge, Samsung Internet), kept for the install assistant's button
let installPrompt = null;
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    window.dispatchEvent(new CustomEvent('openwehr-install-available'));
});

const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
// iPadOS presents itself as a Mac, but with touch
const isIos = () => /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1);
const pushSupported = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

// "Ausblenden" is remembered per device; without storage (private mode) the card simply comes back
const remembered = (key) => {
    try {
        return window.localStorage.getItem(key) !== null;
    } catch {
        return false;
    }
};
const remember = (key) => {
    try {
        window.localStorage.setItem(key, String(Date.now()));
    } catch {
        // nothing to keep
    }
};

const base64ToBytes = (base64) => {
    const padded = (base64 + '='.repeat((4 - (base64.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    return Uint8Array.from(atob(padded), (c) => c.charCodeAt(0));
};

document.addEventListener('alpine:init', () => {
    window.Alpine.data('installAssistant', (publicKey, installed) => ({
        // null (nothing to show) | install | installed | push | pushed
        mode: null,
        canPrompt: installPrompt !== null,
        ios: isIos(),
        mobile: isIos() || /Android|Mobile/.test(navigator.userAgent),
        busy: false,
        denied: false,

        async init() {
            if (isStandalone()) {
                // The installed app: tell the server once, then offer push on this device
                if (!installed) this.$wire.markInstalled();
                if (await this.pushOpen()) this.mode = 'push';
                return;
            }
            window.addEventListener('openwehr-install-available', () => {
                this.canPrompt = true;
                this.decide();
            });
            window.addEventListener('appinstalled', () => {
                this.$wire.markInstalled();
                this.mode = 'installed';
            });
            this.decide();
        },

        // In the browser: until the app is installed (on any device) and unless hidden here; on a
        // computer only when the browser itself offers to install
        decide() {
            if (this.mode === 'installed') return;
            this.mode = !installed && !remembered('openwehr.install.hidden') && (this.canPrompt || this.mobile) ? 'install' : null;
        },

        async pushOpen() {
            if (!pushSupported() || Notification.permission === 'denied' || remembered('openwehr.push.hidden')) return false;
            try {
                const registration = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
                return (await registration.pushManager.getSubscription()) === null;
            } catch {
                return false;
            }
        },

        async install() {
            if (!installPrompt) return;
            const prompt = installPrompt;
            installPrompt = null;
            this.canPrompt = false;
            prompt.prompt();
            const { outcome } = await prompt.userChoice;
            if (outcome === 'accepted') {
                this.$wire.markInstalled();
                this.mode = 'installed';
            } else {
                this.decide();
            }
        },

        async enablePush() {
            if (this.busy || !pushSupported()) return;
            this.busy = true;
            try {
                const permission = await Notification.requestPermission();
                this.denied = permission === 'denied';
                if (permission !== 'granted') return;
                const registration = await navigator.serviceWorker.ready;
                const subscription = (await registration.pushManager.getSubscription())
                    ?? (await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: base64ToBytes(publicKey) }));
                if (await this.$wire.subscribe(subscription.toJSON(), navigator.userAgent)) this.mode = 'pushed';
            } catch (e) {
                console.error(e);
            } finally {
                this.busy = false;
            }
        },

        hide() {
            if (this.mode === 'install') remember('openwehr.install.hidden');
            if (this.mode === 'push') remember('openwehr.push.hidden');
            this.mode = null;
        },
    }));

    window.Alpine.data('pushSettings', (publicKey) => ({
        supported: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
        standalone: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
        ios: /iPhone|iPad|iPod/.test(navigator.userAgent),
        enabled: false,
        denied: typeof Notification !== 'undefined' && Notification.permission === 'denied',
        busy: false,

        async init() {
            if (!this.supported) return;
            const registration = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
            const subscription = await registration.pushManager.getSubscription();
            this.enabled = subscription !== null;
            // Known to the browser but not (any more) to the server: register it again
            if (subscription) this.$wire.subscribe(subscription.toJSON(), navigator.userAgent);
        },

        async toggle() {
            if (this.busy || !this.supported) return;
            this.busy = true;
            try {
                const registration = await navigator.serviceWorker.ready;
                const current = await registration.pushManager.getSubscription();
                if (current) {
                    await this.$wire.unsubscribe(current.endpoint);
                    await current.unsubscribe();
                    this.enabled = false;
                } else {
                    const permission = await Notification.requestPermission();
                    this.denied = permission === 'denied';
                    if (permission !== 'granted') return;
                    const subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: base64ToBytes(publicKey) });
                    await this.$wire.subscribe(subscription.toJSON(), navigator.userAgent);
                    this.enabled = true;
                }
            } catch (e) {
                console.error(e);
            } finally {
                this.busy = false;
            }
        },
    }));
});
