<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

$NOTE = "\n\nThis information is for general awareness only. It does not replace a doctor's advice.";
$n = 0;
foreach (DB::table("articles")->where("kind","news")->where("is_active",1)->get() as $a) {
    if (str_ends_with(rtrim((string) $a->body), trim($NOTE))) {
        DB::table("articles")->where("id", $a->id)->update([
            "body" => rtrim(str_replace($NOTE, "", $a->body)),
            "updated_at" => now(),
        ]);
        $n++;
    }
}
echo "bodies trimmed: $n\n";

// the article page's own note box carries the doc's standard wording already,
// but check for the older template sentence and replace it there too.
$files = glob('modules/FRONTEND/Resources/js/Pages/Article/*.vue');
foreach ($files as $f) {
    $c = file_get_contents($f);
    if (strpos($c, 'This content is for educational purposes and should not replace professional medical advice.') !== false) {
        copy($f, $f.'.bak-note-'.date('Ymd-His'));
        $c = str_replace(
            'This content is for educational purposes and should not replace professional medical advice.',
            "This information is for general awareness only. It does not replace a doctor's advice.",
            $c
        );
        file_put_contents($f, $c);
        echo "note fixed in $f\n";
    }
}
Cache::flush();
