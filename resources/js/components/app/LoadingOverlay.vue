<script setup lang="ts">
import { Loader2, Save, Trash2, Upload } from 'lucide-vue-next';
import { LOADING_LABELS, loading } from '@/lib/loading';

/** Centred, blurred loading card; the icon and text tell loading, saving, deleting and uploading apart. */
const icons = { page: Loader2, save: Save, delete: Trash2, upload: Upload };
</script>

<template>
    <Teleport to="body">
        <!-- Swallow clicks at once; the dimmed card appears after a short delay. -->
        <div
            v-if="loading.active"
            class="fixed inset-0 z-[90] flex cursor-wait items-center justify-center transition-colors duration-200"
            :class="loading.visible ? 'bg-black/25 backdrop-blur-[1px]' : ''"
            data-testid="loading-overlay"
        >
            <Transition
                enter-from-class="opacity-0 scale-95"
                enter-active-class="transition duration-150 ease-out"
            >
                <div
                    v-if="loading.visible"
                    role="status"
                    aria-live="polite"
                    class="flex min-w-48 flex-col items-center gap-2 rounded-xl border bg-card px-6 py-5 text-card-foreground shadow-xl"
                    :data-kind="loading.kind"
                >
                    <div class="flex items-center gap-3">
                        <component
                            :is="icons[loading.kind]"
                            class="size-6"
                            :class="[
                                loading.kind === 'delete'
                                    ? 'text-destructive'
                                    : 'text-primary',
                                loading.kind === 'page'
                                    ? 'motion-safe:animate-spin'
                                    : 'motion-safe:animate-pulse',
                            ]"
                            aria-hidden="true"
                        />
                        <span class="text-sm font-semibold">
                            {{ LOADING_LABELS[loading.kind] }}
                            <template v-if="loading.percent !== null"
                                >{{ loading.percent }}%</template
                            >
                        </span>
                    </div>
                    <div
                        v-if="loading.percent !== null"
                        class="h-1.5 w-full overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            class="h-full bg-primary transition-[width]"
                            :style="{ width: `${loading.percent}%` }"
                        />
                    </div>
                    <p
                        v-if="loading.slow"
                        class="text-xs text-muted-foreground"
                    >
                        Masih memproses, mohon tunggu…
                    </p>
                </div>
            </Transition>
        </div>
    </Teleport>
</template>
