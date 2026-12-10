<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

$now = now();
$ADDRESS = "Cha-80/3, Shadhinota Sarani, Progati Sarani Road, Uttar Badda, Dhaka-1212";

// Doc 5.2 item 10 / 8.2: "Address shows only 'Dhaka, Bangladesh'".
// The setting was null, so every page fell back to the placeholder.
foreach (['address','map_embed'] as $key) {
    $val = $key === 'address' ? $ADDRESS : null;
    if ($key === 'map_embed') continue;
    $n = DB::table('site_settings')->where('key', $key)->update(['value' => $val, 'updated_at' => $now]);
    echo "setting $key -> $n row(s): $val\n";
}

// About hero badge: the doc replaces "Trusted by 300K+ patients" with a
// verified figure, and that figure is still unconfirmed. The badge is now
// derived from site_stats, so stop the unverified count rendering.
$r = DB::table('page_sections')->where('section_key','about.hero')->first();
$payload = $r && $r->payload ? json_decode($r->payload, true) : [];
if (! is_array($payload)) $payload = [];
$payload['hide_trust_badge'] = true;
DB::table('page_sections')->where('section_key','about.hero')->update([
    'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
    'updated_at' => $now,
]);
echo "about.hero badge flag set\n";

Cache::flush();
