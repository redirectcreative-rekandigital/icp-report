import type { PendingVisit } from '@inertiajs/core';
import { describe, expect, it } from 'vitest';
import {
    isBackground,
    kindFor,
    LOADING_LABELS,
    messageForStatus,
} from '@/lib/loading';
import { TOAST_DURATION } from '@/lib/notify';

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

    it('tells loading, saving and deleting apart', () => {
        expect(kindFor(visit({}))).toBe('page');
        expect(kindFor(visit({ method: 'post' }))).toBe('save');
        expect(kindFor(visit({ method: 'patch' }))).toBe('save');
        expect(kindFor(visit({ method: 'delete' }))).toBe('delete');
        expect(LOADING_LABELS.page).toBe('Memuat halaman…');
        expect(LOADING_LABELS.upload).toBe('Mengunggah…');
    });

    it('turns HTTP statuses into readable messages', () => {
        expect(messageForStatus(404)).toBe(
            'Halaman atau data tidak ditemukan.',
        );
        expect(messageForStatus(502)).toContain('kesalahan di server');
        expect(messageForStatus(418)).toBe('Terjadi kesalahan. Coba lagi.');
    });
});

describe('toasts', () => {
    it('closes every toast kind by itself, errors last longest', () => {
        expect(TOAST_DURATION).toEqual({
            success: 3000,
            info: 4000,
            warning: 5000,
            error: 7000,
        });
        expect(
            Object.values(TOAST_DURATION).every((d) => Number.isFinite(d)),
        ).toBe(true);
    });
});
