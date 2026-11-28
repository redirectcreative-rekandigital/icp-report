<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    ChevronRight,
    Download,
    Lock,
    Printer,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import ResponsiveDialog from '@/components/app/ResponsiveDialog.vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import type { Paper } from '@/composables/usePrintPdf';
import { printTipsSeen } from '@/composables/usePrintPdf';
import { cn } from '@/lib/utils';

/**
 * Confirmation before printing or a bulk download: class, period, how many reports, Final/Draft
 * status, paper (and PDF/ZIP for downloads). Draft classes get a warning and a "Finalkan dulu" shortcut.
 */
const props = defineProps<{
    action: 'print' | 'download';
    classroom: {
        id: number;
        name: string;
        status: 'draft' | 'final';
        term: string;
    };
    count: number;
    /** Students left out because their scores are incomplete or they are inactive. */
    skipped?: number;
    /** Set for a single student's report. */
    studentName?: string | null;
}>();

const open = defineModel<boolean>('open', { required: true });
const paper = defineModel<Paper>('paper', { required: true });
const mode = defineModel<'merged' | 'zip'>('mode', { default: 'merged' });
const emit = defineEmits<{ confirm: [] }>();

const isPrint = computed(() => props.action === 'print');
const isDraft = computed(() => props.classroom.status === 'draft');
const bulk = computed(() => !props.studentName);
const tipsOpen = ref(false);

watch(open, (v) => v && (tipsOpen.value = !printTipsSeen.value));

const title = computed(() => {
    const what = props.studentName
        ? `rapor ${props.studentName}`
        : `rapor kelas ${props.classroom.name}`;

    return `${isPrint.value ? 'Cetak' : 'Unduh'} ${what}?`;
});

const confirmLabel = computed(() => {
    const n = bulk.value ? ` ${props.count} rapor` : ' rapor';

    if (isPrint.value) {
        return (isDraft.value ? 'Tetap cetak' : 'Cetak') + n;
    }

    return (isDraft.value ? 'Tetap unduh' : 'Unduh') + n;
});

function confirm(): void {
    if (isPrint.value) {
        printTipsSeen.value = true;
    }

    open.value = false;
    emit('confirm');
}

const papers = [
    { value: 'f4', label: 'F4 / Folio' },
    { value: 'a4', label: 'A4' },
] as const;
const modes = [
    { value: 'merged', label: 'Satu file PDF' },
    { value: 'zip', label: 'ZIP (per siswa)' },
] as const;
const segment = (on: boolean) =>
    cn(
        'rounded-md px-3 py-1.5 text-sm font-semibold',
        on ? 'bg-primary text-primary-foreground' : 'text-muted-foreground',
    );
</script>

<template>
    <ResponsiveDialog v-model:open="open" :title="title" size="wide">
        <div class="grid gap-4 text-sm" data-testid="print-confirm">
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                <dt class="text-muted-foreground">Periode</dt>
                <dd>{{ classroom.term }}</dd>
                <dt class="text-muted-foreground">Siswa</dt>
                <dd>
                    <template v-if="studentName">{{ studentName }}</template>
                    <template v-else>
                        <strong>{{ count }} siswa</strong>
                        <span v-if="skipped" class="text-muted-foreground">
                            ({{ skipped }} dilewati: belum lengkap/nonaktif)
                        </span>
                    </template>
                </dd>
                <dt class="text-muted-foreground">Status</dt>
                <dd>
                    <span
                        v-if="!isDraft"
                        class="inline-flex items-center gap-1 font-semibold text-secondary"
                        ><CheckCircle2 class="size-4" /> Final</span
                    >
                    <span
                        v-else
                        class="inline-flex items-center gap-1 font-semibold text-status-incomplete-fg"
                        ><AlertTriangle class="size-4" /> Draft</span
                    >
                </dd>
            </dl>

            <div
                v-if="isDraft"
                class="rounded-lg border border-gold/50 bg-tag px-3 py-2 text-tag-foreground"
                data-testid="draft-warning"
            >
                Kelas belum final: rapor
                {{ isPrint ? 'tercetak' : 'terunduh' }} dengan tanda
                <strong>DRAFT</strong>. Finalkan dulu untuk rapor resmi.
            </div>

            <div class="grid gap-1.5">
                <span class="font-medium">Ukuran kertas</span>
                <div
                    class="flex w-fit items-center rounded-lg border bg-card p-0.5"
                    role="radiogroup"
                    aria-label="Ukuran kertas"
                >
                    <button
                        v-for="p in papers"
                        :key="p.value"
                        type="button"
                        role="radio"
                        :aria-checked="paper === p.value"
                        :class="segment(paper === p.value)"
                        @click="paper = p.value"
                    >
                        {{ p.label }}
                    </button>
                </div>
            </div>

            <div v-if="!isPrint && bulk" class="grid gap-1.5">
                <span class="font-medium">Format</span>
                <div
                    class="flex w-fit items-center rounded-lg border bg-card p-0.5"
                    role="radiogroup"
                    aria-label="Format unduhan"
                >
                    <button
                        v-for="m in modes"
                        :key="m.value"
                        type="button"
                        role="radio"
                        :aria-checked="mode === m.value"
                        :class="segment(mode === m.value)"
                        @click="mode = m.value"
                    >
                        {{ m.label }}
                    </button>
                </div>
            </div>

            <Collapsible v-if="isPrint" v-model:open="tipsOpen">
                <CollapsibleTrigger
                    class="group flex items-center gap-1 font-medium text-primary hover:underline"
                >
                    <ChevronRight
                        class="size-4 transition-transform group-data-[state=open]:rotate-90"
                    />
                    Petunjuk cetak
                </CollapsibleTrigger>
                <CollapsibleContent>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li>
                            Pilih ukuran kertas
                            <strong>{{
                                paper === 'f4' ? 'F4 / Folio' : 'A4'
                            }}</strong>
                            di dialog cetak.
                            <span
                                v-if="paper === 'f4'"
                                class="text-muted-foreground"
                            >
                                Bila printer tidak punya F4, tambahkan ukuran
                                kustom 215 × 330 mm atau gunakan A4.
                            </span>
                        </li>
                        <li>
                            Skala <strong>100% / Actual size</strong> (jangan
                            "Fit to page").
                        </li>
                        <li>
                            Matikan <strong>header & footer</strong> browser.
                        </li>
                    </ul>
                </CollapsibleContent>
            </Collapsible>
        </div>

        <template #footer>
            <Button variant="outline" @click="open = false">Batal</Button>
            <Button v-if="isDraft" variant="outline" as-child>
                <Link :href="`/kelas/${classroom.id}/nilai?finalkan=1`"
                    ><Lock /> Finalkan dulu</Link
                >
            </Button>
            <Button data-testid="print-confirm-submit" @click="confirm">
                <Printer v-if="isPrint" /><Download v-else />
                {{ confirmLabel }}
            </Button>
        </template>
    </ResponsiveDialog>
</template>
