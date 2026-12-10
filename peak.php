<?php
$targets = [
  'modules/FRONTEND/Services/DepartmentPageService.php' => ['short_description','description','About','specialty'],
  'modules/FRONTEND/Resources/js/Pages/Department/Single.vue' => ['specialty','department.name','About','hero'],
];
foreach ($targets as $f => $pats) {
  echo "=== $f\n";
  if (!file_exists($f)) { echo "  MISSING\n"; continue; }
  foreach (file($f) as $i => $l) {
    foreach ($pats as $p) {
      if (stripos($l, $p) !== false) { echo "  ".($i+1).": ".trim($l)."\n"; break; }
    }
  }
}
