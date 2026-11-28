/**
 * Footer layout shared by every dialog. Buttons are written with the main action last.
 * Phone: two buttons sit side by side at the same width (e.g. Batal | Hapus). With three or more,
 * the main action goes full width on top and the others two per row below
 * (a single leftover button takes the whole row). From `sm`: one row, right aligned.
 * Long labels wrap to a second line inside the button instead of spilling out of it.
 */
export const DIALOG_FOOTER = [
    'flex flex-row flex-wrap gap-2',
    '*:min-w-0 *:flex-1 *:basis-[calc(50%-0.25rem)]',
    '*:h-auto *:min-h-9 *:py-2 *:text-center *:leading-snug *:whitespace-normal',
    '[&>*:last-child:nth-child(n+3)]:order-first [&>*:last-child:nth-child(n+3)]:basis-full',
    'sm:flex-nowrap sm:justify-end sm:*:flex-none sm:*:basis-auto sm:[&>*:last-child:nth-child(n+3)]:order-none',
].join(' ');

/** Alert dialogs: never taller than the screen; header + content scroll, the buttons stay visible. */
export const ALERT_CONTENT =
    'flex max-h-[calc(100dvh-2rem)] flex-col overflow-hidden';
export const ALERT_BODY =
    'grid min-h-0 flex-1 gap-4 overflow-y-auto overscroll-contain';
