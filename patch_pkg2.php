<?php
$f = 'modules/FRONTEND/Resources/js/Pages/HealthPackage/Index.vue';
copy($f, $f.'.bak-pkg2-'.date('Ymd-His'));
$c = file_get_contents($f);
$from = "        </header>\n";
$to = <<<'VUE'
        </header>

        <p class="mt-6 max-w-[760px] text-sm leading-6 text-neutral-600">
          How it works: choose a package · book or call 10699 · come fasting (8–12 hours) in the morning · tests in one visit · a doctor reviews your reports.
        </p>
VUE;
$c = str_replace($from, $to, $c, $n1);
$fromGrid = "        <p v-else class=\"mt-10 text-sm text-neutral-500\">Packages will appear here once they are published.</p>\n";
$toGrid = "        <p v-else class=\"mt-10 text-sm text-neutral-500\">Packages will appear here once they are published.</p>\n\n        <p class=\"mt-8 text-sm leading-6 text-neutral-500\">\n          Prices are in Taka (BDT) and may change. Please confirm at the counter or call 10699 before your visit.\n        </p>\n";
$c = str_replace($fromGrid, $toGrid, $c, $n2);
file_put_contents($f, $c);
echo "edits: $n1 / $n2\n";
