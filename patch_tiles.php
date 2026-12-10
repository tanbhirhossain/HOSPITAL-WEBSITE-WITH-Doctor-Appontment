<?php
$f = 'modules/FRONTEND/Resources/js/Pages/Index.vue';
copy($f, $f.'.bak-tile-'.date('Ymd-His'));
$c = file_get_contents($f);
$from = '<a v-for="action in quickActions" :key="action.id" class="quick-action-card min-w-0" :href="action.url">';
$to   = '<a
                v-for="action in quickActions"
                :key="action.id"
                class="quick-action-card min-w-0"
                :href="action.url"
                :target="/^https?:/i.test(action.url) ? \'_blank\' : null"
                :rel="/^https?:/i.test(action.url) ? \'noopener noreferrer\' : null"
              >';
$n = 0; $c = str_replace($from, $to, $c, $n);
file_put_contents($f, $c);
echo "tile anchor patched: $n\n";
