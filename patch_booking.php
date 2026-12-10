<?php
$f = 'modules/FRONTEND/Resources/js/Pages/Appointment/Booking.vue';
copy($f, $f.'.bak-book2-'.date('Ymd-His'));
$c = file_get_contents($f);
$edits = [
  ["'Schedule your consultation with our experienced specialists in just a few simple steps.'",
   "'Choose your department, doctor and time, and get your serial in a few simple steps.'"],
  ['{{ dept.doctors_count ?? 0 }} consultants',
   '{{ dept.doctors_count === 1 ? \'1 consultant\' : `${dept.doctors_count ?? 0} consultants` }}'],
  ["Your appointment has been successfully scheduled. We've sent your confirmation details and our team is ready to support you.",
   "Thank you. Your appointment request is received. You will get an SMS with your serial. For changes, call 10699."],
  ["Your appointment has been successfully scheduled. We'v",
   "Thank you. Your appointment request is received. We'v"],
  ["<span class=\"text-neutral-500\">Need help? </span>\n            <a href=\"tel:10699\" class=\"text-red-600\">Contact Patient Care →</a>",
   "<span class=\"text-neutral-500\">Prefer to talk? Call </span>\n            <a href=\"tel:10699\" class=\"text-red-600\">10699 for a serial →</a>"],
];
$ok = 0;
foreach ($edits as $pair) {
    $from = $pair[0]; $to = $pair[1];
    $n = 0; $c = str_replace($from, $to, $c, $n);
    if ($n) $ok++; else echo "  MISS: ".substr(str_replace("\n",' ',$from),0,64)."\n";
}
file_put_contents($f, $c);
echo "booking edits: $ok/".count($edits)."\n";
