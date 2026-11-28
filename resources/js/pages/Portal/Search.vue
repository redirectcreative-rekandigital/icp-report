<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Lock, Search } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import GuestLayout from '@/layouts/GuestLayout.vue';

/** /hasil — parent portal lookup by NISN or NIPD. */
defineProps<{ closed: boolean }>();

const form = useForm({ number: '' });

function submit(): void {
    form.post('/hasil', { preserveScroll: true });
}
</script>

<template>
    <Head title="Hasil CEFR Siswa" />
    <GuestLayout>
        <template v-if="closed">
            <div class="flex flex-col items-center gap-3 py-4 text-center">
                <Lock class="size-8 text-muted-foreground" />
                <h1 class="text-xl font-bold">Portal sedang ditutup</h1>
                <p class="text-sm text-muted-foreground">
                    Hasil belum dapat dilihat saat ini. Silakan coba lagi nanti
                    atau hubungi wali kelas.
                </p>
            </div>
        </template>

        <template v-else>
            <h1 class="mb-1 text-xl font-bold">Lihat Hasil CEFR Ananda</h1>
            <p class="mb-5 text-sm text-muted-foreground">
                Masukkan NISN atau NIPD siswa untuk melihat hasil yang sudah
                difinalkan.
            </p>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-1.5">
                    <Label for="number">NISN / NIPD</Label>
                    <Input
                        id="number"
                        v-model="form.number"
                        inputmode="numeric"
                        autocomplete="off"
                        maxlength="30"
                        placeholder="Contoh: 0141234567"
                        class="h-11 text-base tracking-wider"
                        :aria-invalid="!!form.errors.number"
                        autofocus
                    />
                    <InputError :message="form.errors.number" />
                </div>
                <Button
                    type="submit"
                    class="h-11"
                    :disabled="form.processing || !form.number.trim()"
                >
                    <Spinner v-if="form.processing" /><Search v-else />
                    {{ form.processing ? 'Mencari…' : 'Lihat Hasil' }}
                </Button>
            </form>
        </template>
    </GuestLayout>
</template>
