<?php
// does the department hub receive `contact`?
$l = file('modules/FRONTEND/Resources/js/Pages/Department/Department.vue');
echo "=== props ===\n";
foreach ($l as $i=>$x) if (preg_match('/defineProps|contact/', $x)) { echo "  ".($i+1).": ".trim($x)."\n"; if ($i>40) break; }
echo "\n=== changed line context ===\n";
foreach ($l as $i=>$x) if (strpos($x,'Cha-80/3') !== false) {
  echo implode('', array_slice($l, max(0,$i-6), 10));
}
