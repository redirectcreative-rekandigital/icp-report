import { toast } from 'vue-sonner';

/**
 * One place for the four notification kinds and how long each stays:
 * success 3 s, info 4 s, warning 6 s (closable), error until closed.
 */
export const notify = {
    success: (message: string) => toast.success(message, { duration: 3000 }),
    info: (message: string) => toast.info(message, { duration: 4000 }),
    warning: (message: string) =>
        toast.warning(message, { duration: 6000, closeButton: true }),
    error: (message: string) =>
        toast.error(message, { duration: Infinity, closeButton: true }),
};

export type FlashKind = keyof typeof notify;
export const FLASH_KINDS: FlashKind[] = ['success', 'info', 'warning', 'error'];
