import type { PendingVisit } from '@inertiajs/core';
import { describe, expect, it } from 'vitest';
import { isBackground, labelFor, messageForStatus } from '@/lib/loading';

const visit = (o: Partial<PendingVisit>): PendingVisit =>
    ({
        method: 'get',
        only: [],
        async: false,
        prefetch: false,
        showProgress: true,
        preserveState: false,
        ...o,
    }) as PendingVisit;

describe('global loading rules', () => {
    it('blocks the screen for page changes and form submits', () => {
        expect(isBackground(visit({}))).toBe(false);
        expect(isBackground(visit({ method: 'post' }))).toBe(false);
        // A submit that keeps its form state is still a submit.
        expect(
            isBackground(visit({ method: 'put', preserveState: true })),
        ).toBe(false);
    });

    it('leaves background visits alone: filters, partial reloads, async, prefetch, opt-out', () => {
        expect(isBackground(visit({ preserveState: true }))).toBe(true);
        expect(isBackground(visit({ only: ['students'] }))).toBe(true);
        expect(isBackground(visit({ async: true }))).toBe(true);
        expect(isBackground(visit({ prefetch: true }))).toBe(true);
        expect(
            isBackground(visit({ method: 'post', showProgress: false })),
        ).toBe(true);
    });

    it('labels the overlay by action', () => {
        expect(labelFor(visit({}))).toBe('Memuat…');
        expect(labelFor(visit({ method: 'post' }))).toBe('Menyimpan…');
        expect(labelFor(visit({ method: 'patch' }))).toBe('Menyimpan…');
        expect(labelFor(visit({ method: 'delete' }))).toBe('Menghapus…');
    });

    it('turns HTTP statuses into readable messages', () => {
        expect(messageForStatus(404)).toBe(
            'Halaman atau data tidak ditemukan.',
        );
        expect(messageForStatus(502)).toContain('kesalahan di server');
        expect(messageForStatus(418)).toBe('Terjadi kesalahan. Coba lagi.');
    });
});
