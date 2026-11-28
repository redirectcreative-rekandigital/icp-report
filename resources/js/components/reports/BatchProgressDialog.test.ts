// @vitest-environment jsdom
import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import type { BatchState } from './types';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { flash: {} } }),
    router: { on: () => () => undefined },
}));

const post = vi.fn();
vi.mock('@/lib/http', () => ({
    http: { post: (...a: unknown[]) => post(...a), delete: vi.fn() },
    ApiError: class extends Error {},
}));
vi.mock('@/composables/usePrintPdf', () => ({ printPdf: vi.fn() }));
vi.mock('@/lib/notify', () => ({
    notify: { success: vi.fn(), info: vi.fn() },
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
Object.defineProperty(window, 'location', {
    value: { href: '' },
    writable: true,
});

const { default: BatchProgressDialog } =
    await import('./BatchProgressDialog.vue');

const batch = (id: string, o: Partial<BatchState>): BatchState => ({
    id,
    status: 'running',
    total: 3,
    done: 0,
    failed: [],
    current: null,
    mode: 'merged',
    paper: 'f4',
    download_url: null,
    ...o,
});

const text = () => document.body.textContent ?? '';
const request = {
    paper: 'f4' as const,
    mode: 'merged' as const,
    ids: null,
    print: false,
};

describe('BatchProgressDialog', () => {
    it('shows "Membuat rapor 1 dari 3" again for a second batch without a reload', async () => {
        // First batch: starts and completes at once.
        post.mockResolvedValueOnce(batch('a', {}));
        post.mockResolvedValueOnce(
            batch('a', {
                status: 'completed',
                done: 3,
                download_url: '/rapor/batch/a/download',
            }),
        );

        const w = mount(BatchProgressDialog, {
            attachTo: document.body,
            props: { open: false, classroomId: 7, request, resume: null },
        });
        await w.setProps({ open: true });
        await flushPromises();
        expect(text()).toContain('3 rapor berhasil');

        await w.setProps({ open: false });
        await flushPromises();

        // Second batch: the server answers the start (and the first /next) only when released.
        let start!: (b: BatchState) => void;
        let next!: (b: BatchState) => void;
        post.mockReturnValueOnce(new Promise((r) => (start = r)));
        post.mockReturnValueOnce(new Promise((r) => (next = r)));

        await w.setProps({ open: true });
        await flushPromises();
        // Never the previous batch's result while the new one starts.
        expect(text()).toContain('Memulai');
        expect(text()).not.toContain('rapor berhasil');

        start(batch('b', {}));
        await flushPromises();
        expect(text()).toContain('Membuat rapor 1 dari 3');

        next(batch('b', { done: 1 }));
        w.unmount();
    });
});
