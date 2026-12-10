<?php
$stamp = date('Ymd-His');

/* ---- 1. controller: pass the doc's hero sub-line through ---------------- */
$f = 'modules/FRONTEND/Http/Controllers/FrontCentreController.php';
copy($f, $f.'.bak-centre-'.$stamp);
$c = file_get_contents($f);
$c = str_replace(
  "                'link_label' => Localized::pick(\$centre->link_label, \$centre->translations, 'link_label'),\n                'url' => \$centre->slug ? route('centres.show', \$centre->slug, false) : null,\n            ],\n            'identity' => \$own['identity'],",
  "                'link_label' => Localized::pick(\$centre->link_label, \$centre->translations, 'link_label'),\n                'url' => \$centre->slug ? route('centres.show', \$centre->slug, false) : null,\n                // The centre's hero sub-line lives in the row's payload so the\n                // same `description` keeps working in lists and meta tags.\n                'subline' => is_array(\$centre->payload) ? (\$centre->payload['subline'] ?? null) : null,\n            ],\n            'identity' => \$own['identity'],",
  $c, $n1);
echo "controller: $n1\n";
file_put_contents($f, $c);

/* ---- 2. single centre view: lead reads the sub-line --------------------- */
$v = 'modules/FRONTEND/Resources/js/Pages/Centre/Single.vue';
copy($v, $v.'.bak-centre-'.$stamp);
$c = file_get_contents($v);
$c = str_replace(
  "const lead = computed(() => props.centre?.description || '')",
  "const lead = computed(() => props.centre?.subline || props.centre?.description || '')",
  $c, $n2);
echo "single view: $n2\n";
file_put_contents($v, $c);

/* ---- 3. hub listing: card line comes from the doc's card copy ---------- */
$r = 'modules/FRONTEND/Repositories/CentreRepository.php';
copy($r, $r.'.bak-centre-'.$stamp);
$c = file_get_contents($r);
$c = str_replace(
  "                    'title' => \$title,",
  "                    'title' => \$title,\n                    // `card_line` is the hub wording; `description` stays the\n                    // longer paragraph used on the centre's own page.\n                    'card_line' => is_array(\$centre->payload) ? (\$centre->payload['card_line'] ?? null) : null,",
  $c, $n3);
echo "repository: $n3\n";
file_put_contents($r, $c);

$v2 = 'modules/FRONTEND/Resources/js/Pages/Centre/Centres.vue';
copy($v2, $v2.'.bak-centre-'.$stamp);
$c = file_get_contents($v2);
$c = str_replace(
  '<p v-if="featured.description" class="text-sm leading-6 text-neutral-500">',
  '<p v-if="featured.card_line || featured.description" class="text-sm leading-6 text-neutral-500">',
  $c, $n4);
$c = str_replace("                  {{ featured.description }}\n", "                  {{ featured.card_line || featured.description }}\n", $c, $n5);
$c = str_replace(
  '<span v-if="centre.description" class="line-clamp-2 text-sm leading-5 text-neutral-500">',
  '<span v-if="centre.card_line || centre.description" class="line-clamp-2 text-sm leading-5 text-neutral-500">',
  $c, $n6);
$c = str_replace("                    {{ centre.description }}\n", "                    {{ centre.card_line || centre.description }}\n", $c, $n7);
echo "hub view: $n4/$n5/$n6/$n7\n";
file_put_contents($v2, $c);
