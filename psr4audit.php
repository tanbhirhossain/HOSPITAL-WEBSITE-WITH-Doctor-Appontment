<?php
$files = [];
exec('git ls-files "*.php"', $files);
$bad = [];
foreach ($files as $f) {
    if (strpos($f, 'vendor/') === 0) continue;
    $c = @file_get_contents($f);
    if ($c === false) continue;
    // find the primary class/interface/trait/enum declaration
    if (! preg_match('/^(?:final\s+|abstract\s+)?(?:class|interface|trait|enum)\s+([A-Za-z_][A-Za-z0-9_]*)/m', $c, $m)) continue;
    $class = $m[1];
    $base  = basename($f, '.php');
    if ($class !== $base) {
        $bad[] = [$f, $class, $base];
    }
}
echo "PSR-4 filename/class mismatches: ".count($bad)."\n";
foreach ($bad as [$f, $class, $base]) {
    echo "  $f\n     declares class $class, filename says $base\n";
}
