const DB_NAME = 'fieldservice';
const STORE = 'photo-queue';

function openDb() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, 1);
        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains(STORE)) {
                db.createObjectStore(STORE, { keyPath: 'id' });
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

function withStore(mode, callback) {
    return openDb().then((db) => new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, mode);
        const store = tx.objectStore(STORE);
        const result = callback(store);
        tx.oncomplete = () => resolve(result);
        tx.onerror = () => reject(tx.error);
    }));
}

function addRecord(record) {
    return withStore('readwrite', (store) => store.put(record));
}

function deleteRecord(id) {
    return withStore('readwrite', (store) => store.delete(id));
}

function allRecords() {
    return openDb().then((db) => new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, 'readonly');
        const request = tx.objectStore(STORE).getAll();
        request.onsuccess = () => resolve(request.result || []);
        request.onerror = () => reject(request.error);
    }));
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

async function compress(file) {
    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, 1600 / bitmap.width);
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const context = canvas.getContext('2d');
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await new Promise((resolve) => {
            canvas.toBlob((result) => resolve(result), 'image/jpeg', 0.7);
        });

        return blob || file;
    } catch (error) {
        return file;
    }
}

async function updatePendingLabels() {
    const labels = document.querySelectorAll('[data-photo-pending]');
    if (!labels.length) {
        return;
    }

    const records = await allRecords();
    labels.forEach((el) => {
        const ticketId = el.getAttribute('data-photo-pending');
        const count = records.filter((record) => String(record.ticketId) === String(ticketId)).length;
        el.textContent = count ? `Ждёт отправки: ${count}` : '';
    });
}

async function flushQueue() {
    if (!navigator.onLine) {
        return;
    }

    const records = await allRecords();

    for (const record of records) {
        const body = new FormData();
        body.append('kind', record.kind);
        body.append('photo', record.blob, record.filename || 'photo.jpg');

        try {
            const response = await fetch(`/tickets/${record.ticketId}/photos`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
                credentials: 'same-origin',
            });

            if (response.status === 403) {
                const data = await response.json().catch(() => ({}));
                if (data.message === 'Заявка переназначена') {
                    await deleteRecord(record.id);
                    alert('Заявка переназначена');
                    continue;
                }
            }

            if (response.ok) {
                await deleteRecord(record.id);
            }
        } catch (error) {
            // Keep the record if the request did not complete.
        }
    }

    await updatePendingLabels();
}

function requestSync() {
    if (!('serviceWorker' in navigator) || !('sync' in window.ServiceWorkerRegistration.prototype)) {
        return;
    }

    navigator.serviceWorker.ready.then((registration) => {
        registration.sync.register('photo-queue').catch(() => {});
    });
}

document.querySelectorAll('form[data-photo-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        if (navigator.onLine) {
            return;
        }

        event.preventDefault();

        const file = form.querySelector('[name="photo"]')?.files?.[0];
        const kind = form.querySelector('[name="kind"]')?.value;
        const ticketId = form.getAttribute('data-ticket-id');

        if (!file || !kind || !ticketId) {
            return;
        }

        const blob = await compress(file);
        await addRecord({
            id: crypto.randomUUID(),
            ticketId,
            kind,
            blob,
            filename: 'photo.jpg',
            createdAt: Date.now(),
        });
        form.reset();
        await updatePendingLabels();
        requestSync();
    });
});

window.addEventListener('online', () => {
    flushQueue();
});

window.addEventListener('load', () => {
    updatePendingLabels();
    if (navigator.onLine) {
        flushQueue();
    }
});

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', (event) => {
        if (event.data?.type === 'flush-photo-queue') {
            flushQueue();
        }
    });
}
