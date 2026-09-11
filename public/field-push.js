(function () {
    const root = document.querySelector('[data-push-root]');
    if (!root || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        return;
    }

    const enableButton = root.querySelector('[data-push-enable]');
    const enabledLabel = root.querySelector('[data-push-on]');
    const vapid = root.getAttribute('data-vapid');
    const subscribeUrl = root.getAttribute('data-subscribe-url');

    function showEnabled() {
        enableButton.classList.add('hidden');
        enabledLabel.classList.remove('hidden');
    }

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const raw = atob(base64);
        const output = new Uint8Array(raw.length);
        for (let i = 0; i < raw.length; i += 1) {
            output[i] = raw.charCodeAt(i);
        }
        return output;
    }

    async function saveSubscription() {
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            throw new Error('permission denied');
        }
        const registration = await navigator.serviceWorker.ready;
        const subscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: urlBase64ToUint8Array(vapid),
        });
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        const response = await fetch(subscribeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(subscription),
        });
        if (!response.ok) {
            throw new Error('subscribe failed');
        }
        showEnabled();
    }

    if (Notification.permission === 'granted') {
        saveSubscription().catch(() => {});
    }

    enableButton.addEventListener('click', () => {
        saveSubscription().catch(() => {
            enableButton.textContent = 'Не удалось включить уведомления';
        });
    });
})();
