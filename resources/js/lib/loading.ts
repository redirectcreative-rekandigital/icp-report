import type { PendingVisit } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import { notify } from '@/lib/notify';

/**
 * Global on-screen loading (replaces the thin top bar) and automatic error toasts for Inertia visits.
 *
 * - Page changes and form submits block the screen with a centred, blurred card; it shows after 300 ms so fast
 *   visits don't flash. The card's icon and text tell the kinds apart: memuat, menyimpan, menghapus, mengunggah.
 * - Background visits don't: partial reloads (`only`), filters/search kept on the same page (GET + preserveState),
 *   router.reload(), async/prefetch visits, or anything sent with `showProgress: false`.
 * - Validation errors → warning toast (fields still show their own message); network/server failures → error toast.
 */
export type LoadingKind = 'page' | 'save' | 'delete' | 'upload';

export const LOADING_LABELS: Record<LoadingKind, string> = {
    page: 'Memuat halaman…',
    save: 'Menyimpan…',
    delete: 'Menghapus…',
    upload: 'Mengunggah…',
};

export const loading = reactive({
    kind: 'page' as LoadingKind,
    /** A blocking visit is running: clicks are swallowed even before the overlay shows. */
    active: false,
    /** The overlay card is visible (after the delay). */
    visible: false,
    /** Upload progress 0–100 while files are sent, else null. */
    percent: null as number | null,
    /** The visit is taking long (> 15 s). */
    slow: false,
});

const SHOW_DELAY = 300;
const SLOW_AFTER = 15000;

let running = 0;
let showTimer: ReturnType<typeof setTimeout> | undefined;
let slowTimer: ReturnType<typeof setTimeout> | undefined;

export function isBackground(visit: PendingVisit): boolean {
    return (
        visit.async ||
        visit.prefetch ||
        visit.showProgress === false ||
        visit.only.length > 0 ||
        (visit.method === 'get' && visit.preserveState === true)
    );
}

export function kindFor(visit: PendingVisit): LoadingKind {
    if (visit.method === 'get') {
        return 'page';
    }

    return visit.method === 'delete' ? 'delete' : 'save';
}

function begin(visit: PendingVisit): void {
    running++;
    loading.active = true;
    loading.kind = kindFor(visit);
    loading.percent = null;
    loading.slow = false;
    clearTimeout(showTimer);
    clearTimeout(slowTimer);
    showTimer = setTimeout(() => (loading.visible = true), SHOW_DELAY);
    slowTimer = setTimeout(() => (loading.slow = true), SLOW_AFTER);
}

function end(): void {
    running = Math.max(0, running - 1);

    if (running === 0) {
        clearTimeout(showTimer);
        clearTimeout(slowTimer);
        loading.active = false;
        loading.visible = false;
        loading.percent = null;
        loading.slow = false;
    }
}

/** Pages where a wrong entry is already shown in place (PIN, recovery code): no extra toast. */
const QUIET_VALIDATION = /^\/(pin|kode-pemulihan|setup)(\/|$)/;

const STATUS_MESSAGES: Record<number, string> = {
    403: 'Aksi ini tidak diizinkan.',
    404: 'Halaman atau data tidak ditemukan.',
    413: 'File terlalu besar.',
    419: 'Halaman kedaluwarsa. Silakan ulangi tindakan Anda.',
    429: 'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
    503: 'Aplikasi sedang dalam pemeliharaan.',
};

export function messageForStatus(status: number): string {
    return (
        STATUS_MESSAGES[status] ??
        (status >= 500
            ? 'Terjadi kesalahan di server. Coba lagi. Bila berulang, hubungi admin.'
            : 'Terjadi kesalahan. Coba lagi.')
    );
}

let installed = false;

export function installVisitFeedback(): void {
    if (installed) {
        return;
    }

    installed = true;

    router.on('start', (e) => {
        if (!isBackground(e.detail.visit)) {
            begin(e.detail.visit);
        }
    });

    router.on('progress', (e) => {
        const pct = e.detail.progress?.percentage;

        if (loading.active && pct !== undefined) {
            loading.kind = 'upload';
            loading.percent = Math.round(pct);
        }
    });

    router.on('finish', (e) => {
        if (!isBackground(e.detail.visit)) {
            end();
        }
    });

    router.on('error', (e) => {
        const keys = Object.keys(e.detail.errors);

        // A lone "pin" error opens the PIN dialog instead.
        if (
            keys.length === 0 ||
            (keys.length === 1 && keys[0] === 'pin') ||
            QUIET_VALIDATION.test(window.location.pathname)
        ) {
            return;
        }

        notify.warning(
            keys.length === 1
                ? `Periksa kembali isian: ${e.detail.errors[keys[0]]}`
                : `Periksa kembali isian (${keys.length} kesalahan).`,
        );
    });

    // A response that is not an Inertia page (e.g. a debug error page). In development keep Inertia's modal.
    router.on('invalid', (e) => {
        if (import.meta.env.DEV) {
            return;
        }

        e.preventDefault();
        notify.error(messageForStatus(e.detail.response.status));
    });

    // No response at all: offline or the server is unreachable.
    router.on('exception', (e) => {
        e.preventDefault();
        console.error(e.detail.exception);
        notify.error(
            navigator.onLine
                ? 'Tidak dapat terhubung ke server. Coba lagi.'
                : 'Perangkat sedang offline. Periksa koneksi lalu coba lagi.',
        );
    });
}
