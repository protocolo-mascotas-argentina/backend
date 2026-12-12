if ('serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
        try {
            const reg = await navigator.serviceWorker.register('/seguimiento/sw.js', {
                scope: '/seguimiento/',
            });

            reg.addEventListener('updatefound', () => {
                const installing = reg.installing;
                if (!installing) return;
                installing.addEventListener('statechange', () => {
                    if (installing.state === 'installed' && navigator.serviceWorker.controller) {
                        window.dispatchEvent(new CustomEvent('seg:update-available', { detail: { reg } }));
                    }
                });
            });

            navigator.serviceWorker.addEventListener('controllerchange', () => {
                window.dispatchEvent(new CustomEvent('seg:controller-changed'));
            });

            navigator.serviceWorker.addEventListener('message', (event) => {
                if (event.data?.type === 'NAVIGATE' && event.data.url) {
                    window.location.hash = event.data.url.split('#')[1] || '';
                }
            });

            if ('periodicSync' in reg) {
                try {
                    const status = await navigator.permissions?.query({ name: 'periodic-background-sync' });
                    if (!status || status.state === 'granted') {
                        await reg.periodicSync.register('seg-poll', {
                            minInterval: 6 * 60 * 60 * 1000,
                        });
                    }
                } catch (e) {
                    // not supported — relies on foreground polling
                }
            }
        } catch (e) {
            console.warn('SW register failed', e);
        }
    });
}

let deferredInstallPrompt = null;
window.__segInstallAvailable = false;
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    window.__segInstallAvailable = true;
    window.dispatchEvent(new CustomEvent('seg:install-available'));
});

window.__segInstallPrompt = async () => {
    if (!deferredInstallPrompt) return false;
    deferredInstallPrompt.prompt();
    const choice = await deferredInstallPrompt.userChoice;
    deferredInstallPrompt = null;
    window.__segInstallAvailable = false;
    return choice.outcome === 'accepted';
};
