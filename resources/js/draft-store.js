const DB_NAME = 'kai-sarpras';
const STORE = 'drafts';
const VERSION = 1;

function openDb() {
    return new Promise((resolve, reject) => {
        if (!('indexedDB' in window)) {
            reject(new Error('IndexedDB tidak tersedia'));
            return;
        }

        const request = indexedDB.open(DB_NAME, VERSION);

        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains(STORE)) {
                db.createObjectStore(STORE);
            }
        };

        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

function tx(db, mode) {
    return db.transaction(STORE, mode).objectStore(STORE);
}

function localStorageKey(key) {
    return 'idb.' + key;
}

export async function saveDraftRecord(key, record) {
    try {
        const db = await openDb();
        await new Promise((resolve, reject) => {
            const request = tx(db, 'readwrite').put(record, key);
            request.onsuccess = () => resolve();
            request.onerror = () => reject(request.error);
        });
        db.close();
    } catch (e) {
        // IndexedDB gagal: simpan ringkasan (tanpa foto) di localStorage
    }

    try {
        const { photos, ...meta } = record;
        localStorage.setItem(localStorageKey(key), JSON.stringify(meta));
    } catch (e) {
        // penyimpanan penuh, abaikan
    }
}

export async function loadDraftRecord(key) {
    try {
        const db = await openDb();
        const record = await new Promise((resolve, reject) => {
            const request = tx(db, 'readonly').get(key);
            request.onsuccess = () => resolve(request.result ?? null);
            request.onerror = () => reject(request.error);
        });
        db.close();

        if (record) {
            return record;
        }
    } catch (e) {
        // lanjut ke fallback localStorage
    }

    try {
        const raw = localStorage.getItem(localStorageKey(key));
        return raw ? JSON.parse(raw) : null;
    } catch (e) {
        return null;
    }
}

export async function removeDraftRecord(key) {
    try {
        const db = await openDb();
        await new Promise((resolve, reject) => {
            const request = tx(db, 'readwrite').delete(key);
            request.onsuccess = () => resolve();
            request.onerror = () => reject(request.error);
        });
        db.close();
    } catch (e) {
        // abaikan
    }

    try {
        localStorage.removeItem(localStorageKey(key));
    } catch (e) {
        // abaikan
    }
}
