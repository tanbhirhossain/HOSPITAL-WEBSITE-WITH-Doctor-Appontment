<?php
$f = 'modules/FRONTEND/Resources/js/Pages/Department/Department.vue';
$c = file_get_contents($f);
$from = "{{ contact?.address || 'Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212' }}";
$to   = "{{ props.contact?.address || 'Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212' }}";
$n = 0; $c = str_replace($from, $to, $c, $n);
file_put_contents($f, $c);
echo "fixed: $n\n";
