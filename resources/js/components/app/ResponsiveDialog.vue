<script setup lang="ts">
import TourIconButton from '@/components/app/TourIconButton.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    isTourActive,
    isTourEvent,
    useDialogTour,
} from '@/composables/useTour';
import { DIALOG_FOOTER } from '@/lib/dialog';
import type { TourId } from '@/tours/types';

/**
 * Centred card on every screen size (phones too: no bottom sheet). Title and buttons stay
 * visible; only the body scrolls, so long lists never push the buttons off screen.
 */
const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        dismissible?: boolean;
        /** Flow tutorial: "?" next to the title + auto-start once (PRD-TUTOR D5). */
        tour?: TourId;
        /** False while the dialog content is still loading: the tutorial waits for it. */
        tourReady?: boolean;
        /** "wide" (560 px) for dense dialogs; default 448 px. Phones: full width minus margin. */
        size?: 'default' | 'wide';
    }>(),
    { tourReady: true, size: 'default' },
);

const open = defineModel<boolean>('open', { required: true });

useDialogTour(
    () => props.tour,
    () => open.value && props.tourReady,
);

/** Clicks on the tutorial popover must not close the dialog; nor may Esc meant for the tour. */
function onOutside(e: Event) {
    if (props.dismissible === false || isTourEvent(e)) {
        e.preventDefault();
    }
}

function onEscape(e: Event) {
    if (props.dismissible === false || isTourActive()) {
        e.preventDefault();
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="flex max-h-[calc(100dvh-2rem)] flex-col gap-0 overflow-hidden p-0"
            :class="size === 'wide' ? 'sm:max-w-[560px]' : 'sm:max-w-md'"
            :show-close-button="dismissible !== false"
            @interact-outside="onOutside"
            @escape-key-down="onEscape"
        >
            <DialogHeader class="shrink-0 px-5 pt-5 pb-3 sm:px-6 sm:pt-6">
                <div class="flex items-center gap-1 pr-6">
                    <DialogTitle>{{ title }}</DialogTitle>
                    <TourIconButton v-if="tour" :tour="tour" class="-my-1" />
                </div>
                <DialogDescription v-if="description">{{
                    description
                }}</DialogDescription>
            </DialogHeader>
            <div
                class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pb-4 sm:px-6"
                data-slot="dialog-body"
            >
                <slot />
            </div>
            <DialogFooter
                v-if="$slots.footer"
                :class="['shrink-0 border-t px-5 py-3 sm:px-6', DIALOG_FOOTER]"
            >
                <slot name="footer" />
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
