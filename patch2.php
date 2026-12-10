<?php
$f = 'modules/FRONTEND/Resources/js/Pages/Department/Single.vue';
copy($f, $f.'.bak-copy-'.date('Ymd-His'));
$c = file_get_contents($f);
$edits = [
  // hero chips (template item 1)
  ["<span>Available<br />Specialists</span>", "<span>Experienced<br />Specialists</span>"],
  ["<span>Advanced<br />Diagnostics</span>", "<span>Tests<br />In-house</span>"],
  // hero side card (template item 1)
  ["<span>Diagnosis</span>\n                      <span>treatment</span>\n                      <span>Prevention</span>",
   "<span>Diagnosis</span>\n                      <span>Treatment</span>\n                      <span>Follow-up</span>"],
  // 03 conditions intro (template item 2)
  ["If you're experiencing or seeking care for any of the following concerns, this department may be a place to start.",
   "If you have any of these problems, this department is a good place to start."],
  // 07 specialists intro (template item 6)
  ["Connect with experienced specialists providing care through this department.",
   "Meet the specialists who see patients in this department."],
  // 08 guided discovery intro (template item 7)
  ["Tell us what type of care you are looking for and explore specialists within this department.",
   "Tell us what you need and we will suggest a specialist."],
  // 09 what to expect (template item 8)
  ["title: 'Choose Your Specialist', body: 'Explore care options and find a profile that fits your next step.'",
   "title: 'Choose Your Specialist', body: 'See profiles and chamber times for this department.'"],
  ["title: 'Book Your Appointment', body: 'Choose an available appointment path through AMZ.'",
   "title: 'Book Your Appointment', body: 'Book online, or call 10699 for a serial.'"],
  ["title: 'Consultation & Evaluation', body: 'Share your concerns and discuss appropriate next steps.'",
   "title: 'Consultation & Evaluation', body: 'Share your problem; tests may be advised.'"],
  ["title: 'Follow-up Care', body: 'Continue with a care plan shaped around your needs.'",
   "title: 'Follow-up Care', body: 'Continue your plan, with reports kept together at AMZ.'"],
  // 10 before you visit checklist (template item 9)
  ["'Previous Medical Reports'", "'Old prescriptions and reports'"],
  ["'Current Medication List'", "'List of medicines you take now'"],
  ["'Relevant Test Results'", "'X-ray, CT or MRI films / CDs'"],
  ["'Identification Documents'", "'NID or birth certificate'"],
  ["'Appointment Confirmation'", "'Appointment SMS'"],
  ["'Comfortable Clothing'", "'Come 15 minutes early'"],
];
$ok = 0; $miss = [];
foreach ($edits as [$from, $to]) {
    $n = 0; $c = str_replace($from, $to, $c, $n);
    if ($n > 0) { $ok++; } else { $miss[] = substr($from, 0, 60); }
}
file_put_contents($f, $c);
echo "applied $ok / ".count($edits)."\n";
foreach ($miss as $m) echo "  MISS: $m\n";
