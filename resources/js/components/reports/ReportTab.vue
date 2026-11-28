<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    Eye,
    Info,
    Lock,
    Printer,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import LevelBadge from '@/components/app/LevelBadge.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import BatchProgressDialog from '@/components/reports/BatchProgressDialog.vue';
import PrintConfirmDialog from '@/components/reports/PrintConfirmDialog.vue';
import type { BatchState, ReportStudent } from '@/components/reports/types';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Spinner } from '@/components/ui/spinner';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import {
    downloadPdf,
    printPdf,
    useBusyKeys,
    useReportPaper,
} from '@/composables/usePrintPdf';
import { formatScore } from '@/lib/cefr';
import { notify } from '@/lib/notify';
import { cn } from '@/lib/utils';

/** Tab "Rapor & Cetak" (PRD-05 §3, PRD-08 §5.4). */
const props = defineProps<{
    classroom: {
        id: number;
        name: string;
        status: 'draft' | 'final';
        term: string;
    };
    students: ReportStudent[];
    paperDefault: 'f4' | 'a4';
    runningBatch: BatchState | null;
}>();

// Last choice remembered per device; school default otherwise (PRD-05 §3.1).
const paper = useReportPaper(props.paperDefault);
const selected = ref<number[]>([]);
const printable = computed(() => props.students.filter((s) => s.printable));
const skipped = computed(() => props.students.length - printable.value.length);
const allChecked = computed(
    () =>
        printable.value.length > 0 &&
        printable.value.every((s) => selected.value.includes(s.enrollment_id)),
);

function toggle(id: number, on: boolean): void {
    selected.value = on
        ? [...new Set([...selected.value, id])]
        : selected.value.filter((x) => x !== id);
}

const pdfUrl = (id: number, inline = false) =>
    `/kelas/${props.classroom.id}/rapor/${id}/pdf?paper=${paper.value}${inline ? '&inline=1' : ''}`;

const batchOpen = ref(false);
const batchRequest = ref<{
    paper: 'f4' | 'a4';
    mode: 'merged' | 'zip';
    ids: number[] | null;
    print: boolean;
} | null>(null);
const resume = ref<BatchState | null>(null);
const resumeBanner = ref(props.runningBatch);

function runBatch(mode: 'merged' | 'zip', print: boolean): void {
    resume.value = null;
    batchRequest.value = {
        paper: paper.value,
        mode,
        ids: selected.value.length ? selected.value : null,
        print,
    };
    batchOpen.value = true;
}

/* ---------- confirmation before printing / bulk downloads ---------- */
const confirmOpen = ref(false);
const confirmAction = ref<'print' | 'download'>('print');
const confirmStudent = ref<ReportStudent | null>(null);
const downloadMode = ref<'merged' | 'zip'>('merged');
const bulkCount = computed(() =>
    selected.value.length ? selected.value.length : printable.value.length,
);

function askBulk(action: 'print' | 'download'): void {
    confirmAction.value = action;
    confirmStudent.value = null;
    confirmOpen.value = true;
}

function askPrint(s: ReportStudent): void {
    confirmAction.value = 'print';
    confirmStudent.value = s;
    confirmOpen.value = true;
}

/* ---------- per-student download / print: only the clicked button spins ---------- */
const { busy, run } = useBusyKeys();

function download(s: ReportStudent): void {
    void run(`dl:${s.enrollment_id}`, async () => {
        try {
            await downloadPdf(pdfUrl(s.enrollment_id));
            notify.success(`Rapor ${s.name} diunduh.`);
        } catch (e) {
            notify.error((e as Error).message);
        }
    });
}

function confirmed(): void {
    const s = confirmStudent.value;

    if (s) {
        // The spinner starts only now, after the teacher confirmed.
        void run(`pr:${s.enrollment_id}`, () =>
            printPdf(pdfUrl(s.enrollment_id, true)),
        );
    } else if (confirmAction.value === 'print') {
        runBatch('merged', true);
    } else {
        runBatch(downloadMode.value, false);
    }
}

function continueBatch(): void {
    resume.value = resumeBanner.value;
    batchRequest.value = null;
    resumeBanner.value = null;
    batchOpen.value = true;
}
</script>

<template>
    <!-- Resume an unfinished batch (PRD-05 §7.2) -->
    <div
        v-if="resumeBanner"
        class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-gold/50 bg-tag px-4 py-3 text-sm text-tag-foreground"
    >
        <Info class="size-4" />
        Ada proses yang belum selesai ({{ resumeBanner.done }}/{{
            resumeBanner.total
        }}).
        <span class="ml-auto flex gap-2">
            <Button size="sm" @click="continueBatch">Lanjutkan</Button>
            <Button size="sm" variant="ghost" @click="resumeBanner = null"
                >Abaikan</Button
            >
        </span>
    </div>

    <!-- Class status banner -->
    <div
        v-if="classroom.status === 'final'"
        class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-secondary/40 bg-status-above px-4 py-3 text-sm text-status-above-fg"
        data-testid="report-status"
    >
        <CheckCircle2 class="size-4" />
        <strong>Final</strong> • {{ printable.length }} dari
        {{ students.length }} siswa siap cetak.
    </div>
    <div
        v-else
        class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-gold/50 bg-tag px-4 py-3 text-sm text-tag-foreground"
        data-testid="report-status"
    >
        <AlertTriangle class="size-4" />
        <span
            ><strong>Draft</strong> • rapor bertanda DRAFT.
            {{ printable.length }} dari {{ students.length }} siswa sudah
            lengkap.</span
        >
        <Button size="sm" variant="outline" class="ml-auto" as-child>
            <Link :href="`/kelas/${classroom.id}/nilai?finalkan=1`"
                ><Lock /> Finalkan dulu</Link
            >
        </Button>
    </div>

    <!-- Action bar -->
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <div
            data-tour="paper-select"
            class="flex items-center rounded-lg border bg-card p-0.5"
            role="radiogroup"
            aria-label="Ukuran kertas"
        >
            <button
                v-for="p in ['a4', 'f4'] as const"
                :key="p"
                type="button"
                role="radio"
                :aria-checked="paper === p"
                :class="
                    cn(
                        'rounded-md px-3 py-1.5 text-sm font-semibold',
                        paper === p
                            ? 'bg-primary text-primary-foreground'
                            : 'text-muted-foreground',
                    )
                "
                @click="paper = p"
            >
                {{ p.toUpperCase() }}
            </button>
        </div>
        <div class="ml-auto flex flex-wrap gap-2">
            <Button
                variant="outline"
                data-tour="report-download-all"
                :disabled="!printable.length"
                @click="askBulk('download')"
            >
                <Download />
                {{
                    selected.length
                        ? `Unduh terpilih (${selected.length})`
                        : 'Unduh semua PDF'
                }}
            </Button>
            <Button
                data-tour="report-print-all"
                :disabled="!printable.length"
                @click="askBulk('print')"
            >
                <Printer />
                {{
                    selected.length
                        ? `Cetak terpilih (${selected.length})`
                        : 'Cetak semua'
                }}
            </Button>
        </div>
    </div>

    <!-- Selection bar: bulk actions apply to the ticked students only -->
    <div
        v-if="selected.length"
        class="mb-3 flex items-center gap-2 rounded-lg border border-primary/30 bg-accent px-3 py-2 text-sm"
        data-testid="selection-bar"
    >
        <strong class="tabular-nums">{{ selected.length }} dipilih</strong>
        <span class="text-muted-foreground"
            >• Unduh & Cetak hanya untuk siswa terpilih</span
        >
        <Button variant="ghost" size="sm" class="ml-auto" @click="selected = []"
            ><X /> Batal pilih</Button
        >
    </div>

    <p v-if="skipped" class="mb-3 text-sm text-muted-foreground">
        {{ skipped }} siswa belum lengkap/nonaktif tidak ikut di "semua siswa".
    </p>

    <!-- Desktop/tablet table -->
    <Card class="hidden overflow-hidden p-0 md:block">
        <table class="w-full text-sm">
            <thead
                class="bg-muted/60 text-xs font-semibold text-muted-foreground"
            >
                <tr>
                    <th
                        data-tour="report-select"
                        class="w-10 px-3 py-2 text-left"
                    >
                        <Checkbox
                            :model-value="allChecked"
                            aria-label="Pilih semua"
                            @update:model-value="
                                (v) =>
                                    (selected = v
                                        ? printable.map((s) => s.enrollment_id)
                                        : [])
                            "
                        />
                    </th>
                    <th class="w-12 px-2 py-2 text-left">No</th>
                    <th class="px-2 py-2 text-left">Nama</th>
                    <th class="w-28 px-2 py-2">Level</th>
                    <th class="w-24 px-2 py-2">Total</th>
                    <th class="w-40 px-2 py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="s in students"
                    :key="s.enrollment_id"
                    class="border-t"
                    :class="!s.printable && 'text-muted-foreground'"
                >
                    <td class="px-3 py-2">
                        <Checkbox
                            :disabled="!s.printable"
                            :model-value="selected.includes(s.enrollment_id)"
                            :aria-label="`Pilih ${s.name}`"
                            @update:model-value="
                                (v) => toggle(s.enrollment_id, !!v)
                            "
                        />
                    </td>
                    <td class="px-2 py-2 tabular-nums">{{ s.roll_no }}</td>
                    <td class="px-2 py-2 font-medium">
                        {{ s.name
                        }}<span v-if="!s.is_active" class="ml-1 text-xs"
                            >(nonaktif)</span
                        >
                    </td>
                    <td class="px-2 py-2 text-center">
                        <LevelBadge
                            :level="s.printable ? s.overall_level : null"
                        />
                    </td>
                    <td class="px-2 py-2 text-center">
                        <span v-if="s.printable" class="tabular-nums">{{
                            formatScore(s.total)
                        }}</span>
                        <StatusBadge v-else status="incomplete" size="sm" />
                    </td>
                    <td class="px-2 py-2">
                        <div
                            v-if="s.printable"
                            data-tour="report-actions"
                            class="flex justify-end gap-1"
                        >
                            <Button
                                variant="ghost"
                                size="icon"
                                as-child
                                :aria-label="`Pratinjau ${s.name}`"
                            >
                                <Link
                                    :href="`/kelas/${classroom.id}/rapor/${s.enrollment_id}`"
                                    ><Eye
                                /></Link>
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                :aria-label="`Unduh PDF ${s.name}`"
                                :aria-busy="busy[`dl:${s.enrollment_id}`]"
                                :disabled="busy[`dl:${s.enrollment_id}`]"
                                @click="download(s)"
                                ><Spinner
                                    v-if="
                                        busy[`dl:${s.enrollment_id}`]
                                    " /><Download v-else
                            /></Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                :aria-label="`Cetak ${s.name}`"
                                :aria-busy="busy[`pr:${s.enrollment_id}`]"
                                :disabled="busy[`pr:${s.enrollment_id}`]"
                                @click="askPrint(s)"
                                ><Spinner
                                    v-if="
                                        busy[`pr:${s.enrollment_id}`]
                                    " /><Printer v-else
                            /></Button>
                        </div>
                        <Tooltip v-else>
                            <TooltipTrigger as-child
                                ><span class="block text-right text-xs"
                                    >Nilai belum lengkap</span
                                ></TooltipTrigger
                            >
                            <TooltipContent
                                >Lengkapi keempat nilai di tab Input
                                Nilai.</TooltipContent
                            >
                        </Tooltip>
                    </td>
                </tr>
            </tbody>
        </table>
    </Card>

    <!-- Phone cards -->
    <ul class="grid gap-2 md:hidden">
        <li
            data-tour="report-row"
            v-for="s in students"
            :key="s.enrollment_id"
            class="rounded-xl border bg-card p-3"
            :class="!s.printable && 'opacity-60'"
        >
            <div class="flex items-center gap-2">
                <Checkbox
                    :disabled="!s.printable"
                    :model-value="selected.includes(s.enrollment_id)"
                    :aria-label="`Pilih ${s.name}`"
                    @update:model-value="(v) => toggle(s.enrollment_id, !!v)"
                />
                <span class="min-w-0 flex-1 truncate font-semibold">{{
                    s.name
                }}</span>
                <LevelBadge v-if="s.printable" :level="s.overall_level" />
                <StatusBadge v-else status="incomplete" size="sm" />
            </div>
            <div v-if="s.printable" class="mt-2 grid grid-cols-3 gap-2">
                <Button size="sm" variant="outline" as-child
                    ><Link
                        :href="`/kelas/${classroom.id}/rapor/${s.enrollment_id}`"
                        ><Eye /> Lihat</Link
                    ></Button
                >
                <Button
                    size="sm"
                    variant="outline"
                    :disabled="busy[`dl:${s.enrollment_id}`]"
                    @click="download(s)"
                    ><Spinner v-if="busy[`dl:${s.enrollment_id}`]" /><Download
                        v-else
                    />
                    PDF</Button
                >
                <Button
                    size="sm"
                    variant="outline"
                    :disabled="busy[`pr:${s.enrollment_id}`]"
                    @click="askPrint(s)"
                    ><Spinner v-if="busy[`pr:${s.enrollment_id}`]" /><Printer
                        v-else
                    />
                    Cetak</Button
                >
            </div>
        </li>
    </ul>

    <BatchProgressDialog
        v-model:open="batchOpen"
        :classroom-id="classroom.id"
        :request="batchRequest"
        :resume="resume"
        @finished="selected = []"
    />
    <PrintConfirmDialog
        v-model:open="confirmOpen"
        v-model:paper="paper"
        v-model:mode="downloadMode"
        :action="confirmAction"
        :classroom="classroom"
        :count="confirmStudent ? 1 : bulkCount"
        :skipped="confirmStudent || selected.length ? 0 : skipped"
        :student-name="confirmStudent?.name ?? null"
        @confirm="confirmed"
    />
</template>
