<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import LoadingOverlay from '@/components/app/LoadingOverlay.vue';
import { Toaster } from '@/components/ui/sonner';
import { FLASH_KINDS, notify } from '@/lib/notify';

/** Toasts + loading overlay, shared by the app and guest layouts. Flash messages from the server become toasts. */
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
    <Toaster position="top-center" rich-colors />
</template>
