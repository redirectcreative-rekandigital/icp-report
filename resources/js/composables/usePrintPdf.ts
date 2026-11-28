import { useStorage } from '@vueuse/core';
import { ref } from 'vue';
import { notify } from '@/lib/notify';

export type Paper = 'f4' | 'a4';

/** One paper choice per device, shared by the Rapor tab, the preview and the print/download confirmation. */
export function useReportPaper(fallback: Paper) {
    return useStorage<Paper>('report.paper.v2', fallback);
}

/** Paper/scale tips start expanded in the confirmation until the first print. */
export const printTipsSeen = useStorage('print.tipsSeen', false);

/** Give up waiting for the print dialog after this long (the spinner must never spin forever). */
const PRINT_TIMEOUT = 60_000;

/**
 * Printing always goes through the PDF so paper output equals the download (PRD-05 §7.3):
 * load the PDF in a hidden iframe and call print(); if the browser blocks that, open it in a
 * new tab with a "Ctrl+P" hint. Callers confirm first (PrintConfirmDialog).
 * Resolves once the print dialog (or the new tab) is open, so buttons can show a spinner until then.
 */
export function printPdf(url: string): Promise<void> {
    return new Promise((resolve) => {
        document.getElementById('pdf-print-frame')?.remove();

        const fallback = () => {
            const win = window.open(url, '_blank', 'noopener');
            notify.info(
                win
                    ? 'PDF dibuka di tab baru. Tekan Ctrl+P untuk mencetak.'
                    : 'Izinkan pop-up untuk situs ini, lalu coba lagi.',
            );
            resolve();
        };

        // Phones / Safari often cannot print a PDF from an iframe.
        if (/iPhone|iPad|Android/i.test(navigator.userAgent)) {
            fallback();

            return;
        }

        const frame = document.createElement('iframe');
        frame.id = 'pdf-print-frame';
        frame.style.cssText =
            'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden';
        frame.src = url;

        const timer = setTimeout(resolve, PRINT_TIMEOUT);
        frame.onload = () => {
            clearTimeout(timer);

            try {
                frame.contentWindow?.focus();
                frame.contentWindow?.print();
                notify.success('Dialog cetak dibuka.');
                resolve();
            } catch {
                fallback();
            }
        };

        document.body.appendChild(frame);
    });
}

/**
 * Downloads one PDF in the background (so the button can spin until the file is saved),
 * keeping the server's file name. Throws with a readable message when the server refuses.
 */
export async function downloadPdf(url: string): Promise<string> {
    const res = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/pdf' },
    });

    if (!res.ok || !res.headers.get('Content-Type')?.includes('pdf')) {
        throw new Error(
            res.status === 401 || res.redirected
                ? 'Sesi berakhir. Masukkan PIN lalu coba lagi.'
                : 'Rapor gagal diunduh. Coba lagi.',
        );
    }

    const name =
        /filename="([^"]+)"/.exec(
            res.headers.get('Content-Disposition') ?? '',
        )?.[1] ?? 'rapor.pdf';
    const href = URL.createObjectURL(await res.blob());
    const a = document.createElement('a');
    a.href = href;
    a.download = name;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(href), 10_000);

    return name;
}

/** Per-button busy flags for row actions: only the clicked button spins and locks. */
export function useBusyKeys() {
    const busy = ref<Record<string, boolean>>({});

    async function run(key: string, task: () => Promise<unknown>) {
        if (busy.value[key]) {
            return;
        }

        busy.value = { ...busy.value, [key]: true };

        try {
            await task();
        } finally {
            const rest = { ...busy.value };
            delete rest[key];
            busy.value = rest;
        }
    }

    return { busy, run };
}
