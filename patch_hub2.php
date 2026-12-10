<?php
$v = 'modules/FRONTEND/Resources/js/Pages/Centre/Centres.vue';
copy($v, $v.'.bak-hubcopy-'.date('Ymd-His'));
$c = file_get_contents($v);
$edits = [
  // section 2 eyebrow + intro come from CMS, not a frozen literal
  ["            <p class=\"text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600\">\n              A clearer care model\n            </p>\n            <h2 id=\"difference-heading\" class=\"mt-3 max-w-[720px] text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]\">\n              What Makes a Center of Excellence Different?\n            </h2>\n            <p class=\"mt-4 max-w-[640px] text-lg leading-8 text-neutral-500\">\n              A Center of Excellence brings focused expertise and coordinated care together around a specific area of healthcare.\n            </p>",
   "            <p class=\"text-xs font-semibold uppercase leading-4 tracking-[4.80px] text-red-600\">\n              {{ differenceBlock.badge }}\n            </p>\n            <h2 id=\"difference-heading\" class=\"mt-3 max-w-[720px] text-4xl font-semibold leading-10 text-neutral-950 lg:text-5xl lg:leading-[48px]\">\n              {{ differenceBlock.title }}\n            </h2>\n            <p class=\"mt-4 max-w-[640px] text-lg leading-8 text-neutral-500\">\n              {{ differenceBlock.subtitle }}\n            </p>"],
];
$ok = 0;
foreach ($edits as [$from, $to]) {
    $n = 0; $c = str_replace($from, $to, $c, $n);
    if ($n) $ok++; else echo "  MISS: ".substr(str_replace("\n",' ',$from),0,70)."\n";
}
file_put_contents($v, $c);
echo "hub edits applied: $ok/".count($edits)."\n";
