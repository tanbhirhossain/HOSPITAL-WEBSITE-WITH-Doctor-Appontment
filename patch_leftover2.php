<?php
$stamp = date('Ymd-His');

/* doctor profile: drop rows whose value is now empty */
$f = 'modules/FRONTEND/Resources/js/Pages/Doctor/Doctor-profile.vue';
copy($f, $f.'.bak-filter-'.$stamp);
$c = file_get_contents($f);
$c = str_replace(
  "          ]\"\n          :key=\"card.label\"",
  "          ].filter((card) => card.value)\"\n          :key=\"card.label\"",
  $c, $n1);
$c = str_replace(
  "                    ]\"\n                    :key=\"row.label\"",
  "                    ].filter((row) => row.value)\"\n                    :key=\"row.label\"",
  $c, $n2);
file_put_contents($f, $c);
echo "row filters: $n1 / $n2\n";

/* department hub: hardcoded city instead of the real address */
$f = 'modules/FRONTEND/Resources/js/Pages/Department/Department.vue';
copy($f, $f.'.bak-addr-'.$stamp);
$c = file_get_contents($f);
$lines = explode("\n", $c);
$hit = 0;
foreach ($lines as $i => $l) {
    if (trim($l) === 'Dhaka, Bangladesh') {
        // keep the indentation and swap in the CMS address
        $lines[$i] = str_replace('Dhaka, Bangladesh', '{{ contact?.address || \'Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212\' }}', $l);
        $hit++;
    }
}
file_put_contents($f, implode("\n", $lines));
echo "department hub address: $hit\n";
