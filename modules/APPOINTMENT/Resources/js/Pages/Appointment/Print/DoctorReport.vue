<script setup>
import PrintLayout from '../../../../../../CORE/Resources/js/Layouts/PrintLayout.vue'
import { Head } from '@inertiajs/vue3'

const props = defineProps({
  doctor: { type: Object, default: null },
  from: { type: String, required: true },
  to: { type: String, required: true },
  summary: { type: Object, required: true },
  rows: { type: Array, default: () => [] },
})

function money(value) {
  if (value === null || value === undefined) return '—'
  return `৳${Number(value).toLocaleString('en-BD')}`
}
</script>

<template>
  <PrintLayout>
    <Head :title="`Doctor report ${from}`" />
    <p class="text-xs uppercase tracking-widest text-neutral-500">AMZ Hospital Ltd. · Doctor result</p>
    <h1 class="mt-1 text-2xl font-semibold">Daily serial sheet</h1>
    <p v-if="doctor" class="mt-1 text-sm">{{ doctor.name }} · {{ doctor.department || doctor.specialty || '—' }}</p>
    <p class="text-sm text-neutral-600">{{ from }}{{ from !== to ? ` – ${to}` : '' }}</p>

    <div v-if="!doctor" class="mt-8 text-sm">Pick a doctor on the report screen first.</div>
    <template v-else>
      <p class="mt-4 text-sm">Total {{ summary.total }} · Confirmed {{ summary.confirmed }} · Expected {{ money(summary.expected_collection) }}</p>
      <table class="mt-4 w-full border-collapse text-sm">
        <thead>
          <tr class="border-b text-left">
            <th class="py-2">Serial</th>
            <th class="py-2">Patient</th>
            <th class="py-2">When</th>
            <th class="py-2">Type</th>
            <th class="py-2">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id" class="border-b">
            <td class="py-2 font-mono">{{ row.serial ?? '—' }}</td>
            <td class="py-2">{{ row.name }} <span class="text-neutral-500">{{ row.phone }}</span></td>
            <td class="py-2">{{ row.date_human }} {{ row.slot_label }}</td>
            <td class="py-2">{{ row.consultation_type }}</td>
            <td class="py-2">{{ row.status }}</td>
          </tr>
        </tbody>
      </table>
    </template>
  </PrintLayout>
</template>
