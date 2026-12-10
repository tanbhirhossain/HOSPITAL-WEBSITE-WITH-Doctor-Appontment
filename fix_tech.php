<?php
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

// the 52 rows written a moment ago carried a body and a 9xx sort order
$n = DB::table('department_contents')
    ->where('type','service')->where('sort_order','>=',900)
    ->update(['type'=>'technology']);
echo "moved to technology: $n\n";

// tidy the doc's lowercase list items so they read as proper test names
$fix = [
  'blood sugar'         => 'Blood sugar',
  'lipid profile'       => 'Lipid profile',
  'liver and kidney function' => 'Liver and kidney function',
  'urine R/E'           => 'Urine R/E',
  'chest X-ray'         => 'Chest X-ray',
  'ECG'                 => 'ECG',
  'ultrasound'          => 'Ultrasound',
  'kidney function'     => 'Kidney function',
  'thyroid'             => 'Thyroid tests',
  'thyroid ultrasound'  => 'Thyroid ultrasound',
  'hormone tests'       => 'Hormone tests',
  'blood tests'         => 'Blood tests',
  'blood group'         => 'Blood group',
  'urine for albumin'   => 'Urine for albumin',
];
foreach ($fix as $from => $to) {
    $c = DB::table('department_contents')->where('type','technology')->where('title',$from)
        ->update(['title'=>$to, 'updated_at'=>now()]);
    if ($c) echo "  renamed '$from' -> '$to'\n";
}

echo "\n--- counts by type ---\n";
foreach (DB::select("SELECT type, COUNT(*) c FROM department_contents GROUP BY type ORDER BY type") as $r) {
    echo "  {$r->type} = {$r->c}\n";
}
echo "\n--- departments with technology rows ---\n";
foreach (DB::select("SELECT d.title, COUNT(*) c FROM department_contents dc JOIN departments d ON d.id=dc.department_id WHERE dc.type='technology' GROUP BY d.title") as $r) {
    echo "  {$r->title}: {$r->c}\n";
}
Cache::flush();
