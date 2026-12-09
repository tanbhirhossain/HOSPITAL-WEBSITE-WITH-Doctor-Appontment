<script setup lang="ts">
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import { Head, router } from '@inertiajs/vue3';
import { usePermission } from '../../../../../CORE/Resources/js/Composables/usePermission';
import { Printer } from 'lucide-vue-next';

const props = defineProps<{
    receipt: {
        id: number;
        receipt_no: string | null;
        hospital: string;
        doctor: string | null;
        department: string | null;
        specialty: string | null;
        patient_name: string;
        phone: string;
        serial: number | null;
        fee_type_label: string;
        amount: number;
        discount: number;
        paid: number;
        method_label: string;
        status: string;
        collected_at_human: string | null;
        collected_by: string | null;
        notes: string | null;
        voided_at_human: string | null;
        void_reason: string | null;
    };
}>();

const { can } = usePermission();

function taka(value: number): string {
    return `৳${Number(value).toLocaleString('en-BD', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function printReceipt(): void {
    window.print();
}

function voidReceipt(): void {
    if (!confirm('Void this receipt? The appointment can be collected again.')) {
        return;
    }

    router.patch(`/admin/appointments/collections/${props.receipt.id}/void`);
}
</script>

<template>
    <Head :title="`Receipt ${receipt.receipt_no ?? receipt.id}`" />

    <div class="min-h-screen bg-neutral-100 p-6 text-neutral-950">
        <div class="mx-auto flex max-w-md flex-col gap-4">
            <div class="flex justify-end gap-2 print:hidden">
                <Button variant="outline" href="/admin/appointments/collections">Till</Button>
                <Button variant="outline" href="/admin/appointments">Appointments</Button>
                <Button
                    v-if="receipt.status === 'paid' && can('fee.void')"
                    variant="danger"
                    @click="voidReceipt"
                >
                    Void
                </Button>
                <Button @click="printReceipt">
                    <Printer class="size-4" />
                    Print
                </Button>
            </div>

            <article class="rounded-2xl border border-neutral-300 bg-white p-6 shadow-sm">
                <p class="text-center text-[10px] font-semibold uppercase tracking-[0.3em] text-neutral-500">
                    {{ receipt.hospital }}
                </p>
                <h1 class="mt-2 text-center text-lg font-semibold">Money receipt</h1>
                <p class="mt-1 text-center font-mono text-sm text-neutral-600">{{ receipt.receipt_no }}</p>

                <p
                    v-if="receipt.status === 'voided'"
                    class="mt-3 rounded-md border border-red-200 bg-red-50 py-1 text-center text-xs font-semibold uppercase tracking-widest text-red-700"
                >
                    Voided
                </p>

                <dl class="mt-6 space-y-2 text-sm">
                    <div class="flex justify-between gap-4 border-t border-dashed pt-2">
                        <dt class="text-neutral-500">Patient</dt>
                        <dd class="font-medium">{{ receipt.patient_name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Phone</dt>
                        <dd>{{ receipt.phone }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Doctor</dt>
                        <dd class="text-right">{{ receipt.doctor ?? '—' }}</dd>
                    </div>
                    <div v-if="receipt.department" class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Department</dt>
                        <dd class="text-right">{{ receipt.department }}</dd>
                    </div>
                    <div v-if="receipt.serial" class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Serial</dt>
                        <dd class="font-mono font-semibold">#{{ receipt.serial }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-dashed pt-2">
                        <dt class="text-neutral-500">{{ receipt.fee_type_label }}</dt>
                        <dd>{{ taka(receipt.amount) }}</dd>
                    </div>
                    <div v-if="receipt.discount > 0" class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Discount</dt>
                        <dd>− {{ taka(receipt.discount) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 text-base font-semibold">
                        <dt>Paid</dt>
                        <dd>{{ taka(receipt.paid) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Method</dt>
                        <dd>{{ receipt.method_label }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-dashed pt-2">
                        <dt class="text-neutral-500">Collected</dt>
                        <dd class="text-right">{{ receipt.collected_at_human }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-neutral-500">By</dt>
                        <dd>{{ receipt.collected_by ?? '—' }}</dd>
                    </div>
                    <div v-if="receipt.notes" class="flex justify-between gap-4">
                        <dt class="text-neutral-500">Notes</dt>
                        <dd class="text-right">{{ receipt.notes }}</dd>
                    </div>
                    <div v-if="receipt.voided_at_human" class="flex justify-between gap-4 text-red-700">
                        <dt>Voided</dt>
                        <dd class="text-right">{{ receipt.voided_at_human }}</dd>
                    </div>
                </dl>

                <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs text-neutral-500">
                    <div>
                        <div class="mb-8 border-b border-neutral-300" />
                        Received by
                    </div>
                    <div>
                        <div class="mb-8 border-b border-neutral-300" />
                        Patient / attendant
                    </div>
                </div>

                <p class="mt-6 text-center text-xs text-neutral-500">
                    Please keep this receipt. Fees are for this visit only.
                </p>
            </article>
        </div>
    </div>
</template>
