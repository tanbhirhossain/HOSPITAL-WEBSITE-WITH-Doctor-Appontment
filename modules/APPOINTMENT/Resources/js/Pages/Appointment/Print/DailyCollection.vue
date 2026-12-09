<script setup>
import PrintLayout from '../../../../../../CORE/Resources/js/Layouts/PrintLayout.vue'
import { Head } from '@inertiajs/vue3'

defineProps({
  from: { type: String, required: true },
  to: { type: String, required: true },
  summary: { type: Object, required: true },
  days: { type: Array, default: () => [] },
})

function taka(value) {
  return `৳${Number(value || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })}`
}
</script>

<template>
  <PrintLayout>
    <Head title="Daily collection summary" />
    <p class="text-xs uppercase tracking-widest text-neutral-500">AMZ Hospital Ltd.</p>
    <h1 class="mt-1 text-2xl font-semibold">Daily collection summary</h1>
    <p class="text-sm text-neutral-600">{{ from }}{{ from !== to ? ` – ${to}` : '' }} · Net {{ taka(summary.net) }}</p>
    <table class="mt-4 w-full border-collapse text-sm">
      <thead>
        <tr class="border-b text-left">
          <th class="py-2">Date</th>
          <th class="py-2">Receipts</th>
          <th class="py-2">Visiting</th>
          <th class="py-2">Reporting</th>
          <th class="py-2">Net</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in days" :key="row.day" class="border-b">
          <td class="py-2">{{ row.day_human }}</td>
          <td class="py-2">{{ row.receipts }}</td>
          <td class="py-2">{{ taka(row.visiting_total) }}</td>
          <td class="py-2">{{ taka(row.reporting_total) }}</td>
          <td class="py-2 font-semibold">{{ taka(row.net) }}</td>
        </tr>
      </tbody>
    </table>
  </PrintLayout>
</template>
