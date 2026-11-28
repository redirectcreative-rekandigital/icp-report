<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { cn } from '@/lib/utils';

/** Class card: name, teacher, completion bar, status (PRD-04 §3, PRD-08 §4.3). */
const props = defineProps<{
    id: number;
    name: string;
    homeroomTeacher: string | null;
    status: 'draft' | 'final';
    complete: number;
    total: number;
}>();

const pct = computed(() =>
    props.total ? Math.round((props.complete / props.total) * 100) : 0,
);
const tone = computed(() =>
    props.status === 'final' || pct.value >= 100
        ? 'secondary'
        : pct.value >= 50
          ? 'gold'
          : 'muted',
);
const barColor = computed(
    () =>
        ({
            secondary: 'bg-secondary',
            gold: 'bg-gold',
            muted: 'bg-muted-foreground/40',
        })[tone.value],
);
const accentColor = computed(
    () =>
        ({
            secondary: 'border-l-secondary',
            gold: 'border-l-gold',
            muted: 'border-l-muted-foreground/30',
        })[tone.value],
);
</script>

<template>
    <Link
        :href="`/kelas/${id}`"
        data-tour="kelas-card"
        :class="
            cn(
                'group flex min-h-16 flex-col rounded-xl border border-l-4 bg-card p-4 shadow-sm transition-all duration-150 hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-2 focus-visible:outline-ring',
                accentColor,
            )
        "
    >
        <div class="flex items-start justify-between gap-2">
            <p class="min-w-0 truncate text-2xl leading-none font-bold">
                {{ name }}
            </p>
            <span
                class="shrink-0 text-2xl leading-none font-bold tabular-nums"
                :class="pct ? 'text-foreground' : 'text-muted-foreground'"
                >{{ pct }}%</span
            >
        </div>
        <div class="mt-2 flex items-center justify-between gap-2">
            <p class="min-w-0 truncate text-sm text-muted-foreground">
                {{ homeroomTeacher || 'Wali kelas belum diisi' }}
            </p>
            <StatusBadge :status="status" data-tour="kelas-status" />
        </div>
        <div class="mt-4" data-tour="kelas-progress">
            <div
                class="h-2 overflow-hidden rounded-full bg-muted"
                role="progressbar"
                :aria-valuenow="pct"
                aria-valuemin="0"
                aria-valuemax="100"
                :aria-label="`${complete} dari ${total} siswa lengkap`"
            >
                <div
                    :class="
                        cn(
                            'h-full rounded-full transition-[width] duration-300',
                            barColor,
                        )
                    "
                    :style="{ width: `${pct}%` }"
                />
            </div>
            <p class="mt-1 text-xs text-muted-foreground tabular-nums">
                {{ complete }} / {{ total }} siswa lengkap
            </p>
        </div>
        <p
            class="mt-auto pt-3 text-sm font-semibold text-primary group-hover:underline"
        >
            {{
                status === 'final'
                    ? 'Rapor'
                    : total
                      ? 'Isi Nilai'
                      : 'Lihat kelas'
            }}
            →
        </p>
    </Link>
</template>
