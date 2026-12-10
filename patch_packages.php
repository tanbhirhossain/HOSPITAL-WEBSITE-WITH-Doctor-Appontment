<?php
$stamp = date('Ymd-His');

/* ---------------------------------------------- hub: drop the period tab */
$f = 'modules/FRONTEND/Resources/js/Pages/HealthPackage/Index.vue';
copy($f, $f.'.bak-pkg-'.$stamp);
$c = file_get_contents($f);
$edits = [
  // no more Weekly / Monthly / Yearly switch
  ["import { ref } from 'vue'\n\n", ""],
  ["const period = ref('monthly')\nconst periods = ['weekly', 'monthly', 'yearly']\n", ""],
  ["        <div v-if=\"packages.length\" class=\"mt-8 inline-flex overflow-hidden\" role=\"tablist\" aria-label=\"Health package schedule\">\n          <button\n            v-for=\"item in periods\"\n            :key=\"item\"\n            class=\"package-tab capitalize\"\n            type=\"button\"\n            :data-active=\"period === item\"\n            role=\"tab\"\n            :aria-selected=\"period === item\"\n            @click=\"period = item\"\n          >\n            {{ item }}\n          </button>\n        </div>\n\n", ""],
  [":period=\"period\"", ""],
  // doc 7.1 hero copy
  ["Choose the checkup that fits your year.", "Choose the Check-up That Fits You."],
  ["            Screening packages assembled by AMZ clinicians. Switch the billing period, then open a package for the full price list.",
   "            Find problems early, before they become serious. Simple check-ups, clear reports and a doctor's review, mostly in one visit."],
];
$ok = 0;
foreach ($edits as [$from,$to]) {
    $n = 0; $c = str_replace($from, $to, $c, $n);
    if ($n) $ok++; else echo "  MISS: ".substr(str_replace("\n",' ',$from),0,60)."\n";
}
file_put_contents($f, $c);
echo "hub edits: $ok/".count($edits)."\n";

/* ------------------------------------- card: one price + the price note */
$f = 'modules/FRONTEND/Resources/js/Components/PackageCard.vue';
copy($f, $f.'.bak-pkg-'.$stamp);
$c = file_get_contents($f);
$c = str_replace("  period: { type: String, default: 'monthly' },\n", "", $c, $n1);
$c = str_replace(
  "    <strong v-if=\"formatPrice(package.prices?.[period])\">{{ formatPrice(package.prices?.[period]) }}</strong>",
  "    <strong v-if=\"formatPrice(price)\">{{ formatPrice(price) }}</strong>\n    <small v-else class=\"package-price-note\">Price on request</small>",
  $c, $n2);
$c = str_replace(
  "function formatPrice(value) {",
  "// One price per package now: the doc removed the weekly / monthly / yearly\n// switch, and prices are pending confirmation, so an empty price falls back\n// to a plain note instead of a made-up figure.\nconst price = computed(() =>\n  props.package.prices?.monthly || props.package.prices?.yearly || props.package.prices?.weekly || null,\n)\n\nfunction formatPrice(value) {",
  $c, $n3);
$c = str_replace("import UiIcon from './UiIcon.vue'", "import { computed } from 'vue'\nimport UiIcon from './UiIcon.vue'", $c, $n4);
file_put_contents($f, $c);
echo "card edits: $n1/$n2/$n3/$n4\n";

/* ---------------------------------------- detail: single price, no rows */
$f = 'modules/FRONTEND/Resources/js/Pages/HealthPackage/Show.vue';
copy($f, $f.'.bak-pkg-'.$stamp);
$c = file_get_contents($f);
$old = <<<'VUE'
const rows = computed(() => {
  const prices = props.package.prices || {}
  return [
    { period: 'Weekly', amount: prices.weekly },
    { period: 'Monthly', amount: prices.monthly },
    { period: 'Yearly', amount: prices.yearly },
  ].filter((row) => row.amount !== null && row.amount !== undefined && row.amount !== '')
})
VUE;
$new = <<<'VUE'
// Doc 7.2: one price per package. Weekly / Monthly / Yearly is gone.
const price = computed(() => {
  const prices = props.package.prices || {}
  return prices.monthly || prices.yearly || prices.weekly || null
})
VUE;
$c = str_replace($old, $new, $c, $n5);
$oldTable = <<<'VUE'
        <dl v-if="rows.length" class="mt-10 divide-y divide-neutral-100 overflow-hidden rounded-2xl border border-neutral-200">
          <div v-for="row in rows" :key="row.period" class="flex items-center justify-between gap-4 px-5 py-4">
            <dt class="text-sm font-medium text-neutral-600">{{ row.period }}</dt>
            <dd class="text-lg font-semibold tabular-nums text-neutral-950">{{ formatPrice(row.amount) }}</dd>
          </div>
        </dl>
VUE;
$newTable = <<<'VUE'
        <dl class="mt-10 divide-y divide-neutral-100 overflow-hidden rounded-2xl border border-neutral-200">
          <div class="flex items-center justify-between gap-4 px-5 py-4">
            <dt class="text-sm font-medium text-neutral-600">Price</dt>
            <dd class="text-lg font-semibold tabular-nums text-neutral-950">
              {{ price ? formatPrice(price) : 'On request' }}
            </dd>
          </div>
          <div class="flex items-center justify-between gap-4 px-5 py-4">
            <dt class="text-sm font-medium text-neutral-600">Preparation</dt>
            <dd class="text-right text-sm text-neutral-600">Come fasting for 8–12 hours. Water is allowed. Bring old reports.</dd>
          </div>
        </dl>
        <p class="mt-3 text-sm leading-6 text-neutral-500">
          Prices are in Taka (BDT) and may change. Please confirm at the counter or call 10699 before your visit.
        </p>
VUE;
$c = str_replace($oldTable, $newTable, $c, $n6);
file_put_contents($f, $c);
echo "detail edits: $n5/$n6\n";
