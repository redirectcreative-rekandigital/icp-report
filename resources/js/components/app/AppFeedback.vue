<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import LoadingOverlay from '@/components/app/LoadingOverlay.vue';
import { Toaster } from '@/components/ui/sonner';
import { FLASH_KINDS, notify } from '@/lib/notify';

/** Toasts + loading feedback, shared by the app and guest layouts. Flash messages from the server become toasts. */
const page = usePage();

watch(
    () => page.props.flash,
    (flash) => {
        for (const kind of FLASH_KINDS) {
            const message = flash?.[kind];

            if (message) {
                notify[kind](message);
            }
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <LoadingOverlay />
    <Toaster position="top-right" rich-colors close-button />
</template>

<style>
/*
 * Countdown bar along the bottom of every toast, drawn as a background layer
 * (Sonner already uses ::before/::after). It pauses with Sonner's timer while the toasts are hovered.
 * The selector outranks Sonner's rich-colors `background` shorthand; swipe-out keeps its own animation.
 */
[data-sonner-toaster]
    [data-sonner-toast][data-mounted='true'][data-type]:not(
        [data-swipe-out='true']
    ) {
    background-image: linear-gradient(
        color-mix(in srgb, currentColor 45%, transparent),
        color-mix(in srgb, currentColor 45%, transparent)
    );
    background-repeat: no-repeat;
    background-position: left bottom;
    background-size: 100% 3px;
    animation: toast-countdown var(--toast-duration, 4000ms) linear forwards;
}

[data-sonner-toaster]
    [data-sonner-toast][data-mounted='true'][data-type][data-expanded='true']:not(
        [data-swipe-out='true']
    ) {
    animation-play-state: paused;
}

@keyframes toast-countdown {
    from {
        background-size: 100% 3px;
    }
    to {
        background-size: 0% 3px;
    }
}

@media (prefers-reduced-motion: reduce) {
    [data-sonner-toaster] [data-sonner-toast][data-mounted='true'][data-type] {
        animation: none;
        background-image: none;
    }
}
</style>
