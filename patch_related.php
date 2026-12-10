<?php
$v = 'modules/FRONTEND/Resources/js/Pages/Centre/Single.vue';
copy($v, $v.'.bak-related-'.date('Ymd-His'));
$c = file_get_contents($v);
$from = "              Looking for Specialized Care?\n";
$n = 0;
// only the related-centres heading uses the bare literal on its own line
if (substr_count($c, "Looking for Specialized Care?") === 1) {
    $c = str_replace($from, "              Other Centers of Excellence\n", $c, $n);
} else {
    // replace the occurrence inside the related section only
    $pos = strrpos($c, "Looking for Specialized Care?");
    $c = substr_replace($c, "Other Centers of Excellence", $pos, strlen("Looking for Specialized Care?"));
    $n = 1;
}
file_put_contents($v, $c);
echo "replaced: $n\n";
