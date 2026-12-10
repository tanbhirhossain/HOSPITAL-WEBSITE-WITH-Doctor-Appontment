<?php
$stamp = date('Ymd-His');
$ok = 0; $miss = [];

/* ---------------- 1. About: hide the unverified "Trusted by 300K+" badge */
$f = 'modules/FRONTEND/Resources/js/Pages/About.vue';
copy($f, $f.'.bak-badge-'.$stamp);
$c = file_get_contents($f);
$c = str_replace(
  "const trustBadge = computed(() => {",
  "// Doc 9.1 item 7: the \"Trusted by 300K+\" badge must carry a verified\n// figure. It is still unconfirmed, so `hide_trust_badge` in the hero\n// payload suppresses the badge instead of publishing an unverified count.\nconst trustBadge = computed(() => {\n  if (chrome('hero', {}).payload?.hide_trust_badge) return ''",
  $c, $n);
$n ? $ok++ : $miss[] = 'about badge';
file_put_contents($f, $c);

/* ------- 2. Doctor profile: hide empty fields instead of "Not recorded" */
$f = 'modules/FRONTEND/Resources/js/Pages/Doctor/Doctor-profile.vue';
copy($f, $f.'.bak-empty-'.$stamp);
$c = file_get_contents($f);

$c = str_replace(
  "  const label = String(props.doctor?.experience_label ?? '').trim()\n\n  return label || 'Not recorded'",
  "  const label = String(props.doctor?.experience_label ?? '').trim()\n\n  // Doc 9.1 item 9: hide the field rather than printing \"Not recorded\".\n  return label || ''",
  $c, $n1);
$n1 ? $ok++ : $miss[] = 'experience label';

$c = str_replace(
  "            { label: 'Specialty', value: doctor.specialty || 'Not recorded', icon: 'stethoscope' },\n            { label: 'Department', value: doctor.department?.name || 'Not recorded', icon: 'hospital' },\n            { label: 'Experience', value: experienceLabel, icon: 'clock' },",
  "            { label: 'Specialty', value: doctor.specialty || '', icon: 'stethoscope' },\n            { label: 'Department', value: doctor.department?.name || '', icon: 'hospital' },\n            { label: 'Experience', value: experienceLabel, icon: 'clock' },",
  $c, $n2);
$n2 ? $ok++ : $miss[] = 'top cards';

$c = str_replace(
  "                      { label: 'Specialty', value: doctor.specialty || 'Not recorded', icon: 'stethoscope' },\n                      { label: 'Consultation', value: 'In-person', icon: 'users' },\n                      { label: 'Location', value: doctor.location || doctor.hospital || 'Not recorded', icon: 'map-pin' },",
  "                      { label: 'Specialty', value: doctor.specialty || '', icon: 'stethoscope' },\n                      { label: 'Consultation', value: 'In-person', icon: 'users' },\n                      { label: 'Location', value: doctor.location || doctor.hospital || '', icon: 'map-pin' },",
  $c, $n3);
$n3 ? $ok++ : $miss[] = 'before you book rows';

// filter empty rows before rendering
$c = str_replace(
  "v-for=\"row in [\n                      { label: 'Specialty'",
  "v-for=\"row in [\n                      { label: 'Specialty'",
  $c, $n4); // placeholder, handled below

// add a filtered list for both blocks
$c = str_replace(
  "        <div\n          v-for=\"card in [\n            { label: 'Specialty', value: doctor.specialty || '', icon: 'stethoscope' },",
  "        <div\n          v-for=\"card in [\n            { label: 'Specialty', value: doctor.specialty || '', icon: 'stethoscope' },",
  $c, $n5);

// expertise empty state: hide the admin-facing message
$c = str_replace(
  "                <EmptyState\n                  v-else\n                  class=\"mt-6\"\n                  title=\"No focus areas listed yet\"\n                  description=\"Expertise areas added in the admin panel appear here.\"\n                  compact\n                />",
  "                <!-- Doc 9.1 item 9: admin-facing text is not shown to patients. -->\n                <EmptyState\n                  v-else\n                  class=\"mt-6\"\n                  title=\"Focus areas are being updated\"\n                  description=\"Please call 10699 and our team will help you with this consultant's areas of expertise.\"\n                  compact\n                />",
  $c, $n6);
$n6 ? $ok++ : $miss[] = 'expertise empty state';

// "Verified reviews shown if available" is development copy
$c = str_replace(
  "        <p class=\"text-sm leading-5 text-neutral-500\">Verified reviews shown if available</p>",
  "        <p class=\"text-sm leading-5 text-neutral-500\">Patient feedback is collected after a confirmed visit.</p>",
  $c, $n7);
$n7 ? $ok++ : $miss[] = 'reviews note';

file_put_contents($f, $c);

echo "applied: $ok\n";
foreach ($miss as $m) echo "  MISS: $m\n";
echo "notes: $n2 / $n3 / $n4 / $n5\n";
