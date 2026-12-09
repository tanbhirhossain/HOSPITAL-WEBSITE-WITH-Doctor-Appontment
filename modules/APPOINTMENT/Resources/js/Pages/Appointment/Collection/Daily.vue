<script setup lang="ts">
import Button from '../../../../../../CORE/Resources/js/Components/ui/Button.vue';
import PageHeader from '../../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import AdminLayout from '../../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

interface DayRow {
    day: string;
    day_human: string;
    receipts: number;
    visiting_total: number;
    reporting_total: number;
    discount_total: number;
    cash: number;
    net: number;
}

const props = defineProps<{
    from: string;
    to: string;
    summary: { days: number; receipts: number; net: number; voided: number };
    days: DayRow[];
}>();

const filters = reactive({ from: props.from, to: props.to });

function taka(value: number): string {
    return `৳${Number(value).toLocaleString('en-BD', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`;
}

function apply(): void {
    router.get('/admin/appointments/collections/daily', { from: filters.from, to: filters.to }, { preserveState: true, replace: true });
}

const printHref = computed(() => `/admin/appointments/collections/daily?print=1&from=${filters.from}&to=${filters.to}`);

function openPrintView(): void {
    window.open(printHref.value, '_blank', 'noopener,noreferrer');
}

function printNow(): void {
    window.print();
}
</script>

<template>
    <AdminLayout>
        <Head title="Daily collection summary" />

        <div class="print:hidden">
            <PageHeader
                title="Daily collection summary"
                description="Net fees taken at the desk, one row per calendar day."
                :breadcrumbs="[{ title: 'APPOINTMENT' }, { title: 'Daily collection' }]"
            >
                <template #actions>
                    <Button variant="outline" @click="openPrintView">
                        <Printer class="size-4" />
                        HTML / PDF
                    </Button>
                    <Button @click="printNow">Print</Button>
                </template>
            </PageHeader>
        </div>

        <form class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4 print:hidden" @submit.prevent="apply">
            <label class="flex flex-col gap-1 text-xs font-medium text-muted-foreground">
                From
                <input v-model="filters.from" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm" />
            </label>
            <label class="flex flex-col gap-1 text-xs font-medium text-muted-foreground">
                To
                <input v-model="filters.to" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm" />
            </label>
            <Button type="submit">Show summary</Button>
        </form>

        <div class="mb-6 grid gap-3 sm:grid-cols-4">
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase text-muted-foreground">Days</p>
                <p class="mt-1 text-2xl font-semibold">{{ summary.days }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase text-muted-foreground">Receipts</p>
                <p class="mt-1 text-2xl font-semibold">{{ summary.receipts }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase text-muted-foreground">Net</p>
                <p class="mt-1 text-2xl font-semibold">{{ taka(summary.net) }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs uppercase text-muted-foreground">Voided</p>
                <p class="mt-1 text-2xl font-semibold">{{ summary.voided }}</p>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border bg-card">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2">Date</th>
                        <th class="px-4 py-2">Receipts</th>
                        <th class="px-4 py-2">Visiting</th>
                        <th class="px-4 py-2">Reporting</th>
                        <th class="px-4 py-2">Cash</th>
                        <th class="px-4 py-2">Discount</th>
                        <th class="px-4 py-2">Net</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="row in days" :key="row.day">
                        <td class="px-4 py-2 font-medium">{{ row.day_human }}</td>
                        <td class="px-4 py-2">{{ row.receipts }}</td>
                        <td class="px-4 py-2">{{ taka(row.visiting_total) }}</td>
                        <td class="px-4 py-2">{{ taka(row.reporting_total) }}</td>
                        <td class="px-4 py-2">{{ taka(row.cash) }}</td>
                        <td class="px-4 py-2">{{ taka(row.discount_total) }}</td>
                        <td class="px-4 py-2 font-semibold">{{ taka(row.net) }}</td>
                    </tr>
                    <tr v-if="!days.length">
                        <td colspan="7" class="px-4 py-8 text-center text-muted-foreground">No collections in this range.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AdminLayout>
</template>
