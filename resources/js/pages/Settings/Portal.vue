<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Copy, Download, ExternalLink } from 'lucide-vue-next';
import QRCode from 'qrcode';
import { onMounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { notify } from '@/lib/notify';

/** Pengaturan → Portal Orang Tua: open/close /hasil, copy its link, QR code. */
const props = defineProps<{ enabled: boolean; url: string }>();

const on = ref(props.enabled);
const saving = ref(false);
const qr = ref('');

onMounted(async () => {
    qr.value = await QRCode.toDataURL(props.url, { width: 512, margin: 2 });
});

function toggle(value: boolean): void {
    on.value = value;
    saving.value = true;
    router.put(
        '/pengaturan/portal',
        { enabled: value },
        {
            preserveScroll: true,
            onError: () => (on.value = !value),
            onFinish: () => (saving.value = false),
        },
    );
}

async function copy(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.url);
        notify.success('Link portal disalin.');
    } catch {
        notify.error('Gagal menyalin. Salin link secara manual.');
    }
}
</script>

<template>
    <Head title="Pengaturan Portal Orang Tua" />
    <SettingsLayout title="Portal Orang Tua">
        <div class="grid max-w-3xl gap-6">
            <Card>
                <CardHeader>
                    <CardTitle>Status portal</CardTitle>
                    <CardDescription>
                        Saat dibuka, orang tua dapat melihat hasil CEFR siswa
                        dengan NISN atau NIPD. Hanya kelas yang sudah Final yang
                        tampil.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <label class="flex items-center gap-3 text-sm font-medium">
                        <Switch
                            :model-value="on"
                            :disabled="saving"
                            @update:model-value="toggle"
                        />
                        {{
                            on
                                ? 'Portal dibuka'
                                : 'Portal ditutup (orang tua melihat "Portal sedang ditutup")'
                        }}
                    </label>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Bagikan ke orang tua</CardTitle>
                    <CardDescription>
                        Kirim link lewat WhatsApp atau cetak QR code di
                        undangan/rapor.
                    </CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-[1fr_auto]">
                    <div class="grid content-start gap-3">
                        <div class="flex gap-2">
                            <Input :model-value="url" readonly />
                            <Button variant="outline" @click="copy"
                                ><Copy /> Salin</Button
                            >
                        </div>
                        <Button variant="ghost" class="justify-start" as-child>
                            <a :href="url" target="_blank" rel="noopener"
                                ><ExternalLink /> Buka portal</a
                            >
                        </Button>
                    </div>
                    <div v-if="qr" class="grid justify-items-center gap-2">
                        <img
                            :src="qr"
                            alt="QR code link portal orang tua"
                            class="size-40 rounded-lg border"
                        />
                        <Button variant="outline" size="sm" as-child>
                            <a :href="qr" download="QR-Portal-Orang-Tua.png"
                                ><Download /> Unduh QR</a
                            >
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </SettingsLayout>
</template>
