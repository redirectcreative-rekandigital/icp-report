// @vitest-environment jsdom
import { flushPromises, mount } from '@vue/test-utils';
import { TooltipProvider } from 'reka-ui';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick } from 'vue';
import type { ReportStudent } from './types';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { flash: {} } }),
    router: { on: () => () => undefined, visit: vi.fn() },
    Link: defineComponent({
        props: ['href'],
        setup:
            (props, { slots }) =>
            () =>
                h('a', { href: props.href }, slots.default?.()),
    }),
}));

const printPdf = vi.fn();
const downloadPdf = vi.fn();
vi.mock('@/composables/usePrintPdf', async (orig) => ({
    ...(await orig<Record<string, unknown>>()),
    printPdf: (url: string) => printPdf(url),
    downloadPdf: (url: string) => downloadPdf(url),
}));

Object.defineProperty(window, 'matchMedia', {
    value: (q: string) => ({
        matches: q.includes('min-width'),
        media: q,
        addEventListener() {},
        removeEventListener() {},
        addListener() {},
        removeListener() {},
    }),
});
globalThis.ResizeObserver ??= class {
    observe() {}
    unobserve() {}
    disconnect() {}
} as never;

const { default: PrintConfirmDialog } =
    await import('./PrintConfirmDialog.vue');
const { default: ReportTab } = await import('./ReportTab.vue');

const classroom = (status: 'draft' | 'final') => ({
    id: 7,
    name: '5A',
    status,
    term: '2026/2027 • Semester 1',
});

const body = () => document.body.textContent ?? '';
const button = (label: string) =>
    [...document.body.querySelectorAll('button')].find((b) =>
        b.textContent?.includes(label),
    )!;

afterEach(() => {
    document.body.innerHTML = '';
    printPdf.mockReset();
});

describe('PrintConfirmDialog', () => {
    it('summarises a final class and confirms the print', async () => {
        const w = mount(PrintConfirmDialog, {
            attachTo: document.body,
            props: {
                open: true,
                paper: 'f4',
                action: 'print',
                classroom: classroom('final'),
                count: 18,
                skipped: 2,
            },
        });
        await flushPromises();

        expect(body()).toContain('Cetak rapor kelas 5A?');
        expect(body()).toContain('18 siswa');
        expect(body()).toContain('2 dilewati');
        expect(body()).toContain('Final');
        expect(body()).not.toContain('DRAFT');

        button('Cetak 18 rapor').click();
        await nextTick();

        expect(w.emitted('confirm')).toHaveLength(1);
        expect(w.emitted('update:open')?.at(-1)).toEqual([false]);
        w.unmount();
    });

    it('warns about DRAFT and offers "Finalkan dulu"', async () => {
        const w = mount(PrintConfirmDialog, {
            attachTo: document.body,
            props: {
                open: true,
                paper: 'a4',
                action: 'download',
                classroom: classroom('draft'),
                count: 5,
            },
        });
        await flushPromises();

        expect(body()).toContain('DRAFT');
        expect(body()).toContain('ZIP (per siswa)');
        expect(button('Tetap unduh 5 rapor')).toBeTruthy();
        expect(
            document.body.querySelector('a[href="/kelas/7/nilai?finalkan=1"]'),
        ).not.toBeNull();

        button('A4').click();
        button('F4 / Folio').click();
        await nextTick();
        expect(w.emitted('update:paper')?.at(-1)).toEqual(['f4']);
        w.unmount();
    });
});

describe('ReportTab printing', () => {
    const students: ReportStudent[] = [
        {
            enrollment_id: 1,
            roll_no: 1,
            name: 'Kevin Wijaya',
            nipd: '5001',
            is_active: true,
            overall_level: 'Intermediate',
            total: 70,
            printable: true,
        },
    ];

    it('asks before printing one student and prints only after confirming', async () => {
        const w = mount(
            defineComponent(
                () => () =>
                    h(TooltipProvider, () =>
                        h(ReportTab, {
                            classroom: classroom('final'),
                            students,
                            paperDefault: 'f4',
                            runningBatch: null,
                        }),
                    ),
            ),
            { attachTo: document.body },
        );

        await w
            .find('button[aria-label="Cetak Kevin Wijaya"]')
            .trigger('click');
        await flushPromises();

        expect(printPdf).not.toHaveBeenCalled();
        expect(body()).toContain('Cetak rapor Kevin Wijaya?');

        button('Cetak rapor').click();
        await flushPromises();

        expect(printPdf).toHaveBeenCalledWith(
            expect.stringContaining('/kelas/7/rapor/1/pdf'),
        );
        w.unmount();
    });

    it('spins the clicked button until the download / print is done', async () => {
        let saved!: () => void;
        let printed!: () => void;
        downloadPdf.mockReturnValueOnce(new Promise<void>((r) => (saved = r)));
        printPdf.mockReturnValueOnce(new Promise<void>((r) => (printed = r)));

        const w = mount(
            defineComponent(
                () => () =>
                    h(TooltipProvider, () =>
                        h(ReportTab, {
                            classroom: classroom('final'),
                            students,
                            paperDefault: 'f4',
                            runningBatch: null,
                        }),
                    ),
            ),
            { attachTo: document.body },
        );
        const dl = () => w.find('button[aria-label="Unduh PDF Kevin Wijaya"]');
        const pr = () => w.find('button[aria-label="Cetak Kevin Wijaya"]');

        await dl().trigger('click');
        await flushPromises();
        expect(dl().attributes('disabled')).toBeDefined();
        expect(dl().attributes('aria-busy')).toBe('true');
        expect(pr().attributes('disabled')).toBeUndefined(); // other buttons stay usable

        saved();
        await flushPromises();
        expect(dl().attributes('disabled')).toBeUndefined();

        // Print: no spinner while the confirmation is open, only after confirming.
        await pr().trigger('click');
        await flushPromises();
        expect(pr().attributes('aria-busy')).not.toBe('true');

        button('Cetak rapor').click();
        await flushPromises();
        expect(pr().attributes('aria-busy')).toBe('true');

        printed();
        await flushPromises();
        expect(pr().attributes('disabled')).toBeUndefined();
        w.unmount();
    });
});
