import { toast } from 'vue-sonner';

/**
 * One place for the four notification kinds and how long each stays.
 * Every toast closes by itself (success 3 s, info 4 s, warning 5 s, error 7 s), has a × button,
 * and shows a shrinking countdown bar (AppFeedback CSS) that pauses while the toasts are hovered.
 */
export const TOAST_DURATION = {
    success: 3000,
    info: 4000,
    warning: 5000,
    error: 7000,
} as const;

export type FlashKind = keyof typeof TOAST_DURATION;
export const FLASH_KINDS: FlashKind[] = ['success', 'info', 'warning', 'error'];

const show = (kind: FlashKind) => (message: string) =>
    toast[kind](message, {
        duration: TOAST_DURATION[kind],
        closeButton: true,
        style: { '--toast-duration': `${TOAST_DURATION[kind]}ms` },
    });

export const notify: Record<FlashKind, (message: string) => string | number> = {
    success: show('success'),
    info: show('info'),
    warning: show('warning'),
    error: show('error'),
};
