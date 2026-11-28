<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, LogOut } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import { Button } from '@/components/ui/button';
import GuestLayout from '@/layouts/GuestLayout.vue';

/** /hasil after a successful lookup: the final CEFR result of one period (same data as the report). */
type Skill = {
    key: string;
    label: string;
    score: string;
    raw: number | null;
    max: string;
    level: string;
    bg: string;
    fg: string;
    can_do: string | null;
    next_step: string | null;
};

const props = defineProps<{
    student: {
        name: string;
        nisn: string | null;
        nipd: string;
        class: string;
        grade: number;
        homeroom: string | null;
    };
    periods: { enrollment_id: number; term: string; class: string }[];
    selected: number;
    result: {
        term: string;
        overall: {
            total: string;
            max: string;
            level: string;
            bg: string;
            fg: string;
        };
        skills: Skill[];
        natgeo: {
            level: string;
            sub: string | null;
            name: string;
            bg: string;
            fg: string;
        } | null;
        chart: string | null;
        comment: string | null;
    };
}>();

const period = ref(String(props.selected));
watch(period, (id) =>
    router.get('/hasil', { periode: id }, { preserveScroll: true }),
);

const hasCanDo = computed(() => props.result.skills.some((s) => s.can_do));
const pct = (s: Skill) =>
    s.raw === null ? 0 : Math.min(100, (s.raw / Number(s.max)) * 100);

function leave(): void {
    router.post('/hasil/keluar');
}
</script>

<template>
    <Head title="Hasil CEFR Siswa" />
    <GuestLayout wide>
        <div class="grid gap-6">
            <!-- Identity -->
            <header>
                <h1 class="text-xl leading-tight font-bold">
                    {{ student.name }}
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Kelas {{ student.class }} · NIPD {{ student.nipd
                    }}<template v-if="student.nisn">
                        · NISN {{ student.nisn }}</template
                    >
                </p>
                <p
                    v-if="student.homeroom"
                    class="text-sm text-muted-foreground"
                >
                    Wali kelas: {{ student.homeroom }}
                </p>
            </header>

            <div class="grid gap-1.5">
                <label for="periode" class="text-sm font-medium">Periode</label>
                <NativeSelect
                    v-if="periods.length > 1"
                    id="periode"
                    v-model="period"
                >
                    <option
                        v-for="p in periods"
                        :key="p.enrollment_id"
                        :value="String(p.enrollment_id)"
                    >
                        {{ p.term }} · Kelas {{ p.class }}
                    </option>
                </NativeSelect>
                <p v-else id="periode" class="text-sm">{{ result.term }}</p>
            </div>

            <!-- Overall level -->
            <section class="grid gap-3 sm:grid-cols-2">
                <div
                    class="rounded-xl p-4 text-center"
                    :style="{
                        background: result.overall.bg,
                        color: result.overall.fg,
                    }"
                >
                    <p class="text-xs font-semibold tracking-wider uppercase">
                        Level keseluruhan
                    </p>
                    <p class="mt-1 text-3xl font-bold">
                        {{ result.overall.level }}
                    </p>
                    <p class="text-sm tabular-nums">
                        Total {{ result.overall.total }} /
                        {{ result.overall.max }}
                    </p>
                </div>
                <div
                    v-if="result.natgeo"
                    class="rounded-xl p-4 text-center"
                    :style="{
                        background: result.natgeo.bg,
                        color: result.natgeo.fg,
                    }"
                >
                    <p class="text-xs font-semibold tracking-wider uppercase">
                        National Geographic
                    </p>
                    <p class="mt-1 text-3xl font-bold">
                        {{ result.natgeo.sub ?? result.natgeo.level }}
                    </p>
                    <p class="text-sm">{{ result.natgeo.name }}</p>
                </div>
            </section>

            <!-- Skills -->
            <section>
                <h2 class="mb-2 text-sm font-bold">Nilai per skill</h2>
                <ul class="grid gap-2.5">
                    <li v-for="s in result.skills" :key="s.key">
                        <div
                            class="mb-1 flex items-center justify-between gap-2 text-sm"
                        >
                            <span class="font-medium">{{ s.label }}</span>
                            <span class="flex items-center gap-2">
                                <span class="tabular-nums"
                                    >{{ s.score }} / {{ s.max }}</span
                                >
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                    :style="{ background: s.bg, color: s.fg }"
                                    >{{ s.level }}</span
                                >
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full"
                                :style="{
                                    width: `${pct(s)}%`,
                                    background: s.bg,
                                }"
                            />
                        </div>
                    </li>
                </ul>
            </section>

            <!-- Chart (same image as the report) -->
            <section v-if="result.chart">
                <h2 class="mb-2 text-sm font-bold">Profil kemampuan</h2>
                <img
                    :src="result.chart"
                    alt="Grafik nilai Listening, Reading, Writing, Speaking"
                    class="w-full rounded-lg border"
                />
            </section>

            <!-- Can-do -->
            <section v-if="hasCanDo">
                <h2 class="mb-2 text-sm font-bold">
                    Yang sudah dapat dilakukan
                </h2>
                <dl class="grid gap-3 text-sm">
                    <div
                        v-for="s in result.skills.filter((x) => x.can_do)"
                        :key="s.key"
                        class="rounded-lg border p-3"
                    >
                        <dt class="font-semibold">{{ s.label }}</dt>
                        <dd class="mt-0.5">{{ s.can_do }}</dd>
                        <dd
                            v-if="s.next_step"
                            class="mt-1 text-muted-foreground"
                        >
                            Langkah berikutnya: {{ s.next_step }}
                        </dd>
                    </div>
                </dl>
            </section>

            <!-- Teacher comment -->
            <section v-if="result.comment">
                <h2 class="mb-2 text-sm font-bold">Komentar guru</h2>
                <p
                    class="rounded-lg border-l-4 border-l-gold bg-muted/50 p-3 text-sm whitespace-pre-line"
                >
                    {{ result.comment }}
                </p>
            </section>

            <div class="grid gap-2 sm:grid-cols-2">
                <Button as-child class="h-11">
                    <a :href="`/hasil/rapor/${selected}`"
                        ><Download /> Unduh Rapor PDF</a
                    >
                </Button>
                <Button variant="outline" class="h-11" @click="leave">
                    <LogOut /> Cari siswa lain
                </Button>
            </div>
        </div>
    </GuestLayout>
</template>
