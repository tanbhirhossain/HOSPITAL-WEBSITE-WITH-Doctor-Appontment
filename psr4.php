<?php
$files = [];
exec('git ls-files', $files);
$hits = [];
foreach ($files as $f) {
    if (! preg_match('/\.(php)$/', $f)) continue;
    $c = @file_get_contents($f);
    if ($c === false) continue;
    if (preg_match('/Models\\\\SeoMetaData/i', $c, $m)) $hits[$f] = $m[0];
}
echo "files referencing the SEO model:\n";
foreach ($hits as $f => $m) echo "  $f  ->  $m\n";
echo "\ntracked SEO model file(s):\n";
foreach ($files as $f) if (preg_match('/SEO|Seo/i', $f) && preg_match('/Models/', $f)) echo "  $f\n";
