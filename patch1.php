<?php
$stamp = date('Ymd-His');
$files = [
  'modules/FRONTEND/Models/DepartmentContent.php',
  'modules/FRONTEND/Services/DepartmentPageService.php',
  'modules/FRONTEND/Resources/js/Pages/Department/Single.vue',
];
foreach ($files as $f) {
  $bak = $f.'.bak-tech-'.$stamp;
  copy($f, $bak);
  echo "backup -> $bak (".filesize($bak)." bytes)\n";
}
// 1) model: new content type
$m = 'modules/FRONTEND/Models/DepartmentContent.php';
$c = file_get_contents($m);
$c = str_replace(
  "    public const PACKAGE = 'package';\n    public const FAQ = 'faq';\n\n    public const TYPES = [self::SERVICE, self::CONDITION, self::PACKAGE, self::FAQ];",
  "    public const PACKAGE = 'package';\n    public const FAQ = 'faq';\n    public const TECHNOLOGY = 'technology';\n\n    public const TYPES = [self::SERVICE, self::CONDITION, self::PACKAGE, self::FAQ, self::TECHNOLOGY];",
  $c, $n1);
echo "model replaced: $n1\n";
file_put_contents($m, $c);

// 2) service: expose the list
$s = 'modules/FRONTEND/Services/DepartmentPageService.php';
$c = file_get_contents($s);
$c = str_replace(
  "            'conditions' => \$this->content(\$department->id, DepartmentContent::CONDITION),",
  "            'conditions' => \$this->content(\$department->id, DepartmentContent::CONDITION),\n            'technology' => \$this->content(\$department->id, DepartmentContent::TECHNOLOGY),",
  $c, $n2);
echo "service replaced: $n2\n";
file_put_contents($s, $c);

// 3) view: read the new prop
$v = 'modules/FRONTEND/Resources/js/Pages/Department/Single.vue';
$c = file_get_contents($v);
$c = str_replace(
  "  conditions: { type: Array, default: () => [] },",
  "  conditions: { type: Array, default: () => [] },\n  technology: { type: Array, default: () => [] },",
  $c, $n3);
$c = str_replace(
  "const techItems = computed(() => props.services.filter((item) => item.body).slice(0, 3))",
  "const techItems = computed(() => props.technology.slice(0, 6))",
  $c, $n4);
echo "view replaced: $n3 / $n4\n";
file_put_contents($v, $c);
