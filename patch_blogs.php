<?php
$f = 'modules/FRONTEND/Resources/js/Pages/Article/Blogs.vue';
copy($f, $f.'.bak-blogs-'.date('Ymd-His'));
$c = file_get_contents($f);
$edits = [
  // 7.4 section 1 - hero
  ["                Essential Health Blogs\n", "                Health Guides You Can Trust\n"],
  ["                Explore practical, easy-to-understand guides designed to help patients and families make informed health decisions.\n",
   "                Simple, practical guides from AMZ doctors to help you and your family make informed health decisions.\n"],
  // 7.4 section 3 - Watch & Learn intro
  ["                Short, clear videos that help patients understand conditions, treatments, and hospital services.\n",
   "                Short videos from AMZ doctors on common problems, treatments and hospital services.\n"],
  // 7.4 section 4 - trust strip text + chips
  ["                  All health library content is reviewed by qualified healthcare professionals to help you learn with confidence and clarity.\n",
   "                  Every article is reviewed by an AMZ doctor before it is published.\n"],
  ["<span class=\"text-base font-medium text-neutral-950\">Medically Reviewed</span>",
   "<span class=\"text-base font-medium text-neutral-950\">Doctor Reviewed</span>"],
  ["<span class=\"text-base font-medium text-neutral-950\">Expert Contributors</span>",
   "<span class=\"text-base font-medium text-neutral-950\">Written by AMZ Specialists</span>"],
  ["<span class=\"text-base font-medium text-neutral-950\">Patient-Focused Information</span>",
   "<span class=\"text-base font-medium text-neutral-950\">Easy to Understand</span>"],
  // 7.4 standard health information note
  ["                  This content is for educational purposes and should not replace professional medical advice.\n",
   "                  This information is for general awareness only. It does not replace a doctor's advice.\n"],
];
$ok = 0;
foreach ($edits as $pair) {
    $n = 0; $c = str_replace($pair[0], $pair[1], $c, $n);
    if ($n) $ok++; else echo "  MISS: ".substr(trim($pair[0]),0,66)."\n";
}
file_put_contents($f, $c);
echo "blogs edits: $ok/".count($edits)."\n";
