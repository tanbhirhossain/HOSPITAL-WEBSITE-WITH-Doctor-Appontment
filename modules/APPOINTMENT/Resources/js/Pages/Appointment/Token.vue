<script setup lang="ts">
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import { Head } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';

const props = defineProps<{
    appointment: {
        id: number;
        reference: string;
        name: string;
        phone: string;
        doctor: string | null;
        department: string | null;
        specialty: string | null;
        hospital: string;
        date_human: string | null;
        slot_label: string | null;
        serial: number | null;
        consultation_type: string;
        status: string;
    };
}>();

function printToken(): void {
    window.print();
}
</script>

<template>
    <Head :title="`Token ${appointment.serial ?? appointment.reference}`" />

    <div class="min-h-screen bg-neutral-100 p-6 text-neutral-950">
        <div class="mx-auto flex max-w-md flex-col gap-4">
            <div class="flex justify-end gap-2 print:hidden">
                <Button variant="outline" href="/admin/appointments">Back</Button>
                <Button @click="printToken">
                    <Printer class="size-4" />
                    Print
                </Button>
            </div>

            <article class="rounded-2xl border border-neutral-300 bg-white p-6 shadow-sm">
                <p class="text-center text-[10px] font-semibold uppercase tracking-[0.3em] text-neutral-500">
                    {{ appointment.hospital }}
                </p>
                <h1 class="mt-2 text-center text-lg font-semibold">Appointment token</h1>

                <p class="mt-6 text-center text-xs uppercase tracking-widest text-neutral-500">Serial</p>
                <p class="text-center font-mono text-6xl font-bold leading-none">
                    {{ appointment.serial ?? '—' }}
                </p>

                <dl class="mt-6 space-y-2 text-sm">
                    <div class="flex justify-between gap-4 border-t border-dashed pt-2">
                        <dt class="text-neutral-500">Patient</dt>
                        <dd class="font-medium">{{ appointment.name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Phone</dt>
                        <dd>{{ appointment.phone }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Doctor</dt>
                        <dd class="text-right">{{ appointment.doctor ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-neutral-500">When</dt>
                        <dd class="text-right">{{ appointment.date_human }} · {{ appointment.slot_label }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Visit</dt>
                        <dd>{{ appointment.consultation_type === 'online' ? 'Online' : 'In person' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-dashed pt-2">
                        <dt class="text-neutral-500">Reference</dt>
                        <dd class="font-mono">{{ appointment.reference }}</dd>
                    </div>
                </dl>

                <p class="mt-6 text-center text-xs text-neutral-500">
                    Please arrive a little early. Keep this token until you see the doctor.
                </p>
            </article>
        </div>
    </div>
</template>
